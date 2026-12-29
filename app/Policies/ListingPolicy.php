<?php

namespace App\Policies;

use App\Models\Listing;
use App\Models\User;

class ListingPolicy
{
    /**
     * Determine whether the user can view the listing.
     * Active listings are visible to everyone; non-active listings only to their owner.
     */
    public function view(?User $user, Listing $listing): bool
    {
        if ($listing->isActive()) {
            return true;
        }

        return $user !== null && $user->id === $listing->user_id;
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
     * Reserved and sold listings are locked so the agreed price and details cannot change.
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
     * Determine whether the user can remove an image from the listing.
     */
    public function deleteImage(User $user, Listing $listing): bool
    {
        return $user->id === $listing->user_id && $listing->isEditable();
    }
}
