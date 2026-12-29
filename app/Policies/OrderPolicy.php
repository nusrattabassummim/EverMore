<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /**
     * Only the buyer can open the buyer's order page.
     */
    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->buyer_id;
    }

    public function confirm(User $user, Order $order): bool
    {
        return $user->id === $order->buyer_id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->id === $order->buyer_id;
    }
}
