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

    /**
     * Sellers only see their own sales, and only after the buyer has confirmed.
     */
    public function viewSale(User $user, Order $order): bool
    {
        return $user->id === $order->seller_id && $order->confirmed_at !== null;
    }

    /**
     * A seller can end a confirmed sale, for example when the buyer stops replying.
     */
    public function cancelSale(User $user, Order $order): bool
    {
        return $this->viewSale($user, $order);
    }

    /**
     * Delivery progress is shared by the buyer and the seller of a confirmed order.
     */
    public function track(User $user, Order $order): bool
    {
        return $this->view($user, $order) || $this->viewSale($user, $order);
    }

    /**
     * The buyer and the seller may review each other once the transaction is complete.
     */
    public function review(User $user, Order $order): bool
    {
        return $order->isCompleted() && $this->track($user, $order);
    }

    public function updateFulfilment(User $user, Order $order): bool
    {
        return $this->viewSale($user, $order);
    }
}
