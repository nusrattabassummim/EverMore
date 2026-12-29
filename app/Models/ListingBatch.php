<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group of household items listed together.
 */
class ListingBatch extends Model
{
    public const MAX_ITEMS = 10;

    protected $fillable = ['user_id', 'title'];

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class)->orderBy('id');
    }
}
