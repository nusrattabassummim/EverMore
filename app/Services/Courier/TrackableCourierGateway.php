<?php

namespace App\Services\Courier;

use App\Models\Shipment;

/**
 * A courier that EverMore can ask for the latest status.
 */
interface TrackableCourierGateway extends CourierGateway
{
    public function latestStatus(Shipment $shipment): ?string;
}
