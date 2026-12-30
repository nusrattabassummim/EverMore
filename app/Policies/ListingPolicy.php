<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\Order;
use App\Models\User;

class ListingPolicy
{
    /**
     * Determine whether the user can view the listing.
     * Active listings are visible to everyone; non-active listings only to their owner
     * to the buyer who has an order for the item, to people who bid in its auction and to moderators.
     */
    public function view(?User $user, Listing $listing): bool
    {
        if ($listing->isActive()) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $user->id === $listing->user_id
            || $user->isModerator()
            || $this->hasConfirmedOrder($user, $listing)
            || $this->hasBidInAuction($user, $listing);
    }

    /**
     * Buyers can save any listing they can see, except their own.
     */
    public function watch(User $user, Listing $listing): bool
    {
        return $user->id !== $listing->user_id && $this->view($user, $listing);
    }

    /**
     * Anyone except the seller can report a listing they can see.
     */
    public function report(User $user, Listing $listing): bool
    {
        return $user->id !== $listing->user_id && $this->view($user, $listing);
    }

    /**
     * Determine whether the user can create listings.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the listing.
     * Reserved, sold and auctioned listings are locked so the price and details cannot change.
     */
    public function update(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id && $listing->isEditable();
    }

    /**
     * Determine whether the user can toggle the listing between active and inactive.
     * Future statuses (such as sold or reserved) cannot be toggled here.
     */
    public function toggleStatus(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id && $listing->canToggleStatus();
    }

    /**
     * Only the owner can change availability.
     */
    public function changeStatus(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id;
    }

    /**
     * Determine whether the user can sell the listing by auction.
     */
    public function startAuction(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id && $listing->canStartAuction();
    }

    /**
     * Determine whether the user can remove an image from the listing.
     */
    public function deleteImage(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id && $listing->isEditable();
    }

    private function hasBidInAuction(User $user, Listing $listing): bool
    {
        return $listing->isAuction()
            && $listing->latestAuction !== null
            && $listing->latestAuction->bids()->where('user_id', $user->id)->exists();
    }

    private function hasConfirmedOrder(User $user, Listing $listing): bool
    {
        return $listing->orders()
            ->where('buyer_id', $user->id)
            ->whereNotNull('confirmed_at')
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->exists();
    }
}
