<?php

namespace App\Services\Courier;

use App\Models\Order;

/**
 * What EverMore needs from any courier. A real courier API is added by writing
 * one more class like this; controllers and views do not change.
 */
interface CourierGateway
{
    /**
     * Book a pickup and return the courier's reference for it.
     */
    public function book(Order $order, ?string $typedReference): string;
}
