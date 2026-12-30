<?php

namespace App\Models;

use App\Observers\OrderObserver;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ObservedBy(OrderObserver::class)]
class Order extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_READY = 'ready_for_courier';
    public const STATUS_HANDED_OVER = 'handed_over';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending confirmation',
        self::STATUS_CONFIRMED => 'Confirmed',
        self::STATUS_PREPARING => 'Preparing',
        self::STATUS_READY => 'Ready for courier',
        self::STATUS_HANDED_OVER => 'Handed over to courier',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    /**
     * The normal path of an order and the column that records when each step happened.
     */
    public const PROGRESS = [
        self::STATUS_PENDING => 'created_at',
        self::STATUS_CONFIRMED => 'confirmed_at',
        self::STATUS_PREPARING => 'preparing_at',
        self::STATUS_READY => 'ready_at',
        self::STATUS_HANDED_OVER => 'handed_over_at',
    ];

    /**
     * The seller moves a confirmed order forward one step at a time.
     */
    public const FULFILMENT_STEPS = [
        self::STATUS_CONFIRMED => self::STATUS_PREPARING,
        self::STATUS_PREPARING => self::STATUS_READY,
        self::STATUS_READY => self::STATUS_HANDED_OVER,
    ];

    protected $fillable = [
        'listing_id',
        'buyer_id',
        'seller_id',
        'item_title',
        'price',
        'status',
        'active_listing_id',
        'cancel_reason',
        'confirmed_at',
        'preparing_at',
        'ready_at',
        'handed_over_at',
        'cancelled_at',
        'delivery_name',
        'delivery_phone',
        'delivery_address',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'confirmed_at' => 'datetime',
        'preparing_at' => 'datetime',
        'ready_at' => 'datetime',
        'handed_over_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /**
     * The auction this order came from, if it was not a fixed-price purchase.
     */
    public function auction(): HasOne
    {
        return $this->hasOne(Auction::class);
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    /**
     * The buyer may change the address until a courier has been booked.
     */
    public function canEditDeliveryDetails(): bool
    {
        return in_array($this->status, [self::STATUS_CONFIRMED, self::STATUS_PREPARING, self::STATUS_READY], true)
            && ! $this->shipment()->exists();
    }

    public function canRequestShipment(): bool
    {
        return $this->status === self::STATUS_READY
            && $this->delivery_address !== null
            && ! $this->shipment()->exists();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * A sale is complete once the item was handed over and, if a courier was booked
     * through EverMore, the parcel was delivered.
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_HANDED_OVER)
            ->where(fn (Builder $order) => $order
                ->whereDoesntHave('shipment')
                ->orWhereHas('shipment', fn (Builder $shipment) => $shipment->where('status', Shipment::STATUS_DELIVERED)));
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_HANDED_OVER
            && ($this->shipment === null || $this->shipment->status === Shipment::STATUS_DELIVERED);
    }

    public function isAuctionOrder(): bool
    {
        return $this->auction !== null;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * The buyer or seller may cancel only before the seller starts preparing the item.
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_CONFIRMED], true);
    }

    /**
     * The only status the seller may choose next, or null when there is no next step.
     */
    public function nextFulfilmentStatus(): ?string
    {
        return self::FULFILMENT_STEPS[$this->status] ?? null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function formattedPrice(): string
    {
        return Money::format($this->price);
    }
}
