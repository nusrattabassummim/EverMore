<?php

namespace App\Models;

use App\Observers\DeliveryEventObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(DeliveryEventObserver::class)]
class DeliveryEvent extends Model
{
    public const SOURCE_SYSTEM = 'system';
    public const SOURCE_SELLER = 'seller';
    public const SOURCE_BUYER = 'buyer';
    public const SOURCE_COURIER = 'courier';

    protected $fillable = ['status', 'source', 'note'];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function statusLabel(): string
    {
        return Shipment::STATUSES[$this->status] ?? $this->status;
    }
}
