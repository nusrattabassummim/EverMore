<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Optional public text a seller writes about themselves. Sales figures are never stored
 * here; they are always counted from the real orders.
 */
class SellerProfile extends Model
{
    protected $fillable = ['location', 'bio'];
}
