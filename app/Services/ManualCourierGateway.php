<?php

namespace App\Services\Courier;

use App\Exceptions\ShipmentException;
use App\Models\Order;

/**
 * For couriers without an API: the seller books with them and types the reference.
 */
class ManualCourierGateway implements CourierGateway
{
    public function book(Order $order, ?string $typedReference): string
    {
        if ($typedReference === null || trim($typedReference) === '') {
            throw new ShipmentException('Enter the tracking reference given by the courier.');
        }

        return trim($typedReference);
    }
}
