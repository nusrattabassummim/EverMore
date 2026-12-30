<?php

namespace App\Policies;

use App\Models\ListingBatch;
use App\Models\User;

class ListingBatchPolicy
{
    public function manage(User $user, ListingBatch $batch): bool
    {
        return $user->id === $batch->user_id;
    }
}
