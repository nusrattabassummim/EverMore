<?php

namespace App\Services\Courier;

use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Support\Str;

/**
 * A stand-in courier for demonstrations. It contacts no outside service.
 */
class SimulatedCourierGateway implements TrackableCourierGateway
{
    public function latestStatus(Shipment $shipment): ?string
    {
        return [
            Shipment::STATUS_REQUESTED => Shipment::STATUS_PICKED_UP,
            Shipment::STATUS_PICKED_UP => Shipment::STATUS_IN_TRANSIT,
            Shipment::STATUS_IN_TRANSIT => Shipment::STATUS_OUT_FOR_DELIVERY,
            Shipment::STATUS_OUT_FOR_DELIVERY => Shipment::STATUS_DELIVERED,
        ][$shipment->status] ?? null;
    }

    public function book(Order $order, ?string $typedReference): string
    {
        return 'DEMO-'.$order->id.'-'.Str::upper(Str::random(6));
    }
}
