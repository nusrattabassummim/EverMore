<?php

namespace App\Observers;

use App\Models\DeliveryEvent;
use App\Services\NotificationService;

class DeliveryEventObserver
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function created(DeliveryEvent $event): void
    {
        $this->notifications->deliveryUpdated($event->shipment, $event);
    }
}
