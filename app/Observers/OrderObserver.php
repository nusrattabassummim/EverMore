<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\NotificationService;
use App\Services\ShipmentService;

class OrderObserver
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly NotificationService $notifications,
    ) {
    }

    public function created(Order $order): void
    {
        // Only an auction win creates an order that already holds the item.
        if ($order->active_listing_id !== null && $order->isPending()) {
            $this->notifications->auctionWon($order);
        }
    }

    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        $this->notifications->orderStatusChanged($order);

        // The seller used the "handed over" button from F10: show it in tracking too.
        if ($order->status === Order::STATUS_HANDED_OVER) {
            $this->shipmentService->markPickedUp($order);
        }
    }
}
