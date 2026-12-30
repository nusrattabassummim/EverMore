<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Feedback one side of a completed order leaves about the other side.
 */
class Review extends Model
{
    public const RATINGS = [
        5 => 'Excellent',
        4 => 'Good',
        3 => 'Okay',
        2 => 'Poor',
        1 => 'Very poor',
    ];

    protected $fillable = ['order_id', 'reviewer_id', 'reviewee_id', 'rating', 'comment'];

    protected $casts = ['rating' => 'integer'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * Only reviews written by buyers, which make up a seller's rating.
     */
    public function scopeAboutSeller(Builder $query): Builder
    {
        return $query->whereHas('order', fn (Builder $order) => $order->whereColumn('orders.seller_id', 'reviews.reviewee_id'));
    }

    public function isFromBuyer(): bool
    {
        return $this->reviewer_id === $this->order->buyer_id;
    }

    public function stars(): string
    {
        return str_repeat('★', $this->rating).str_repeat('☆', 5 - $this->rating);
    }
}
