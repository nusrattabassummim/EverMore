<?php

namespace App\Services;

use App\Exceptions\ListingStatusException;
use App\Models\Listing;
use Illuminate\Support\Facades\DB;

class ListingStatusService
{
    public function __construct(private readonly OrderService $orderService)
    {
    }

    /**
     * Apply a seller's availability change. The row is locked, so a buyer who
     * confirms at the same moment cannot be overwritten.
     */
    public function change(Listing $listing, string $status): void
    {
        DB::transaction(function () use ($listing, $status): void {
            $listing = Listing::query()->lockForUpdate()->findOrFail($listing->id);

            if (! in_array($status, $listing->sellerStatusChoices(), true)) {
                throw new ListingStatusException('This listing cannot be changed to that status now.');
            }

            if ($status !== Listing::STATUS_ACTIVE) {
                $this->orderService->cancelPendingRequests($listing, 'The item is no longer available.');
            }

            $listing->update(['status' => $status]);
        }, 3);
    }
}
