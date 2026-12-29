<?php

namespace App\Policies;

use App\Models\Auction;
use App\Models\User;

class AuctionPolicy
{
    /**
     * Only the seller who owns the listing can open or change its auction settings.
     */
    public function manage(User $user, Auction $auction): bool
    {
        return $user->id === $auction->listing->user_id;
    }

    /**
     * Everyone except the seller may bid.
     */
    public function bid(User $user, Auction $auction): bool
    {
        return $user->id !== $auction->listing->user_id;
    }
}
