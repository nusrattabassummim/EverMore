<?php

namespace App\Services;

use App\Exceptions\ModerationException;
use App\Models\Listing;
use App\Models\ListingReport;
use App\Models\ModerationAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Rules for reports and moderation. Rows are locked listing first, like orders and auctions.
 */
class ModerationService
{
    public function __construct(
        private readonly AuctionService $auctionService,
        private readonly OrderService $orderService,
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * @param  array{reason: string, details?: ?string}  $data
     */
    public function report(User $reporter, Listing $listing, array $data): ListingReport
    {
        return DB::transaction(function () use ($reporter, $listing, $data): ListingReport {
            // The lock stops a double click from creating two reports.
            Listing::query()->lockForUpdate()->findOrFail($listing->id);

            $alreadyOpen = ListingReport::query()
                ->where('listing_id', $listing->id)
                ->where('reporter_id', $reporter->id)
                ->where('status', ListingReport::STATUS_OPEN)
                ->exists();

            if ($alreadyOpen) {
                throw new ModerationException('You have already reported this item. A moderator will review it.');
            }

            return ListingReport::create([
                'listing_id' => $listing->id,
                'reporter_id' => $reporter->id,
                'reason' => $data['reason'],
                'details' => $data['details'] ?? null,
                'status' => ListingReport::STATUS_OPEN,
            ]);
        }, 3);
    }

    public function decide(ListingReport $report, User $moderator, string $action, ?string $note): void
    {
        DB::transaction(function () use ($report, $moderator, $action, $note): void {
            $listing = Listing::query()->lockForUpdate()->findOrFail($report->listing_id);
            $report = ListingReport::query()->lockForUpdate()->findOrFail($report->id);

            if (! $report->isOpen()) {
                throw new ModerationException('This report has already been handled.');
            }

            $this->refuseOwnListing($listing, $moderator);

            if ($action === ModerationAction::REMOVE) {
                $this->removeListing($listing);
            }

            ModerationAction::create([
                'listing_id' => $listing->id,
                'listing_report_id' => $report->id,
                'moderator_id' => $moderator->id,
                'action' => $action,
                'note' => $note,
            ]);

            // Removing the item answers every open report about it, not only this one.
            $handled = $action === ModerationAction::REMOVE
                ? ListingReport::query()->where('listing_id', $listing->id)->where('status', ListingReport::STATUS_OPEN)->get()
                : collect([$report]);

            foreach ($handled as $item) {
                $item->update([
                    'status' => $action === ModerationAction::DISMISS ? ListingReport::STATUS_DISMISSED : ListingReport::STATUS_RESOLVED,
                ]);

                $this->notifications->reportReviewed($item, $listing);
            }

            if ($action !== ModerationAction::DISMISS) {
                $this->notifications->listingModerated($listing, $action, $note);
            }
        }, 3);
    }

    /**
     * Undo a removal. The item comes back hidden, so the seller decides when to publish it.
     */
    public function restore(Listing $listing, User $moderator): void
    {
        DB::transaction(function () use ($listing, $moderator): void {
            $listing = Listing::query()->lockForUpdate()->findOrFail($listing->id);

            if (! $listing->isRemoved()) {
                throw new ModerationException('This listing is not removed.');
            }

            $this->refuseOwnListing($listing, $moderator);

            $listing->update(['status' => Listing::STATUS_INACTIVE]);

            ModerationAction::create([
                'listing_id' => $listing->id,
                'moderator_id' => $moderator->id,
                'action' => ModerationAction::RESTORE,
            ]);

            $this->notifications->listingModerated($listing, ModerationAction::RESTORE, null);
        }, 3);
    }

    /**
     * Call this only while the listing is locked.
     */
    private function removeListing(Listing $listing): void
    {
        if ($listing->isRemoved()) {
            return;
        }

        if ($listing->isReserved() || $listing->isSold()) {
            throw new ModerationException('This item already belongs to an order, so it cannot be removed. You can warn the seller instead.');
        }

        $this->orderService->cancelPendingRequests($listing, 'The item was removed by a moderator.');

        if ($listing->hasOpenAuction()) {
            $this->auctionService->stopForModeration($listing);
        }

        $listing->update(['status' => Listing::STATUS_REMOVED]);
    }

    private function refuseOwnListing(Listing $listing, User $moderator): void
    {
        if ($listing->user_id === $moderator->id) {
            throw new ModerationException('You cannot moderate your own listing. Please ask another moderator.');
        }
    }
}
