<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    public const STATUS_REQUESTED = 'requested';

    public const STATUS_PICKED_UP = 'picked_up';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_OUT_FOR_DELIVERY = 'out_for_delivery';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_FAILED = 'failed';
    public const STATUS_RETURNED = 'returned';

    public const STATUSES = [
        self::STATUS_REQUESTED => 'Pickup requested',
        self::STATUS_PICKED_UP => 'Picked up',
        self::STATUS_IN_TRANSIT => 'In transit',
        self::STATUS_OUT_FOR_DELIVERY => 'Out for delivery',
        self::STATUS_DELIVERED => 'Delivered',
        self::STATUS_FAILED => 'Delivery attempt failed',
        self::STATUS_RETURNED => 'Returned to seller',
    ];

    /**
     * Couriers may skip a step, but can never move backwards or leave a final status.
     */
    public const TRANSITIONS = [
        self::STATUS_REQUESTED => [self::STATUS_PICKED_UP],
        self::STATUS_PICKED_UP => [self::STATUS_IN_TRANSIT, self::STATUS_OUT_FOR_DELIVERY, self::STATUS_DELIVERED, self::STATUS_FAILED],
        self::STATUS_IN_TRANSIT => [self::STATUS_OUT_FOR_DELIVERY, self::STATUS_DELIVERED, self::STATUS_FAILED],
        self::STATUS_OUT_FOR_DELIVERY => [self::STATUS_DELIVERED, self::STATUS_FAILED],
        self::STATUS_FAILED => [self::STATUS_IN_TRANSIT, self::STATUS_OUT_FOR_DELIVERY, self::STATUS_DELIVERED, self::STATUS_RETURNED],
    ];

    protected $fillable = [
        'order_id', 'courier_provider_id', 'provider_reference', 'status', 'pickup_phone', 'pickup_address',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(CourierProvider::class, 'courier_provider_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class)->orderBy('id');
    }

    public function canMoveTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Without a courier API the seller records progress, but never "delivered":
     * only the buyer or the courier can say that.
     *
     * @return array<int, string>
     */
    public function sellerChoices(): array
    {
        if (! $this->provider->isManual()) {
            return [];
        }

        return array_values(array_diff(self::TRANSITIONS[$this->status] ?? [], [self::STATUS_DELIVERED]));
    }

    public function canBeConfirmedReceived(): bool
    {
        return $this->canMoveTo(self::STATUS_DELIVERED);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }
}
