<?php

namespace App\Observers;

use App\Models\Listing;

/**
 * Records every status change, whether it comes from the seller, an order or an auction.
 */
class ListingObserver
{
    public function updated(Listing $listing): void
    {
        if ($listing->wasChanged('status')) {
            $listing->statusChanges()->create([
                'from_status' => $listing->getOriginal('status'),
                'to_status' => $listing->status,
            ]);
        }
    }
}
