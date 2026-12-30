<?php

namespace App\Services;

use App\Exceptions\AuctionException;
use App\Models\Auction;
use App\Models\Listing;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Creates, changes and closes auctions. Rows are always locked listing first, then auction.
 */
class AuctionService
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly NotificationService $notifications,
    ) {
    }

    /**
     * Turn a listing into an auction.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(Listing $listing, array $data): Auction
    {
        return DB::transaction(function () use ($listing, $data): Auction {
            $listing = Listing::query()->lockForUpdate()->findOrFail($listing->id);

            if (! $listing->canStartAuction()) {
                throw new AuctionException('An auction cannot be started for this listing.');
            }

            $this->orderService->cancelPendingRequests($listing, 'The seller changed this item to an auction.');

            $auction = Auction::create([
                'listing_id' => $listing->id,
                'original_price' => $listing->price,
                'starting_price' => $data['starting_price'],
                'min_increment' => $data['min_increment'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'status' => Auction::STATUS_OPEN,
            ]);

            $listing->update([
                'sale_type' => Listing::SALE_AUCTION,
                'status' => Listing::STATUS_ACTIVE,
                'price' => $data['starting_price'],
            ]);

            return $auction;
        }, 3);
    }

    /**
     * Change the times or prices, only while nobody has bid.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Auction $auction, array $data): void
    {
        DB::transaction(function () use ($auction, $data): void {
            [$listing, $auction] = $this->lockListingAndAuction($auction);

            if (! $auction->canBeChanged()) {
                throw new AuctionException('This auction can no longer be changed.');
            }

            $auction->update([
                'starting_price' => $data['starting_price'],
                'min_increment' => $data['min_increment'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
            ]);

            $listing->update(['price' => $data['starting_price']]);
        }, 3);
    }

    /**
     * Cancel an auction that has no bids.
     */
    public function cancel(Auction $auction): void
    {
        DB::transaction(function () use ($auction): void {
            [$listing, $auction] = $this->lockListingAndAuction($auction);

            if (! $auction->canBeChanged()) {
                throw new AuctionException('This auction can no longer be cancelled.');
            }

            $auction->update([
                'status' => Auction::STATUS_CANCELLED,
                'closed_at' => now(),
            ]);

            $listing->returnToSeller($auction->original_price);
        }, 3);
    }

    /**
     * Stop an open auction, even with bids, because a moderator is removing the item.
     * Call this only while the listing is locked.
     */
    public function stopForModeration(Listing $listing): void
    {
        $auction = Auction::query()->lockForUpdate()->findOrFail($listing->latestAuction->id);

        $auction->update([
            'status' => Auction::STATUS_CANCELLED,
            'closed_at' => now(),
        ]);

        $listing->returnToSeller($auction->original_price);

        $this->notifications->auctionStopped($listing, $auction);
    }

    /**
     * Close one auction after its end time and decide the result.
     * Calling this twice is safe: the second call finds the auction already closed.
     */
    public function close(Auction $auction): void
    {
        DB::transaction(function () use ($auction): void {
            [$listing, $auction] = $this->lockListingAndAuction($auction);

            if (! $auction->isOpen() || ! $auction->hasEnded()) {
                return;
            }

            $winningBid = $auction->highestBid;

            if ($winningBid === null) {
                $auction->update([
                    'status' => Auction::STATUS_NO_BIDS,
                    'closed_at' => now(),
                ]);

                $listing->returnToSeller($auction->original_price);

                return;
            }

            $order = Order::create([
                'listing_id' => $listing->id,
                'buyer_id' => $winningBid->user_id,
                'seller_id' => $listing->user_id,
                'item_title' => $listing->title,
                'price' => $winningBid->amount,
                'status' => Order::STATUS_PENDING,
                'active_listing_id' => $listing->id,
            ]);

            $auction->update([
                'status' => Auction::STATUS_WON,
                'closed_at' => now(),
                'order_id' => $order->id,
            ]);

            $listing->update(['status' => Listing::STATUS_RESERVED]);
        }, 3);
    }

    /**
     * Close every auction whose end time has passed.
     */
    public function closeEnded(): int
    {
        $ended = Auction::query()
            ->where('status', Auction::STATUS_OPEN)
            ->where('ends_at', '<=', now())
            ->get();

        foreach ($ended as $auction) {
            try {
                $this->close($auction);
            } catch (Throwable $e) {
                // One broken auction must not stop the others or the page.
                report($e);
            }
        }

        return $ended->count();
    }

    /**
     * The winner did not confirm in time, so the seller gets the item back.
     */
    public function releaseWinner(Auction $auction): void
    {
        if (! $auction->canReleaseWinner()) {
            throw new AuctionException('The winner still has time to confirm, or has already confirmed.');
        }

        $this->orderService->cancelUnconfirmed(
            $auction->order,
            'The winner did not confirm within '.Auction::CONFIRM_HOURS.' hours.'
        );
    }

    /**
     * @return array{0: Listing, 1: Auction}
     */
    private function lockListingAndAuction(Auction $auction): array
    {
        $listing = Listing::query()->lockForUpdate()->findOrFail($auction->listing_id);
        $lockedAuction = Auction::query()->lockForUpdate()->findOrFail($auction->id);

        return [$listing, $lockedAuction];
    }
}
