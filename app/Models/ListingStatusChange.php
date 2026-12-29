<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One line of a listing's availability history.
 */
class ListingStatusChange extends Model
{
    protected $fillable = ['listing_id', 'from_status', 'to_status'];
}
