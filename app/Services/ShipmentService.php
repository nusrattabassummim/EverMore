<?php

namespace App\Services;

use App\Exceptions\ShipmentException;
use App\Models\CourierProvider;
use App\Models\DeliveryEvent;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Courier\CourierGateway;
use App\Services\Courier\ManualCourierGateway;
use App\Services\Courier\SimulatedCourierGateway;
use App\Services\Courier\TrackableCourierGateway;
use Illuminate\Support\Facades\DB;

/**
 * All courier and delivery rules. Rows are locked order first, then shipment.
 */
class ShipmentService
{
    private const GATEWAYS = [
        CourierProvider::GATEWAY_MANUAL => ManualCourierGateway::class,
        CourierProvider::GATEWAY_SIMULATED => SimulatedCourierGateway::class,
    ];

    /**
     * @param  array{pickup_phone: string, pickup_address: string, provider_reference?: ?string}  $data
     */
    public function request(Order $order, CourierProvider $provider, array $data): Shipment
    {
        return DB::transaction(function () use ($order, $provider, $data): Shipment {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->canRequestShipment()) {
                throw new ShipmentException('A courier can be requested once, when the order is ready and the buyer has given delivery details.');
            }

            $reference = $this->gateway($provider)->book($order, $data['provider_reference'] ?? null);

            if (Shipment::where('courier_provider_id', $provider->id)->where('provider_reference', $reference)->exists()) {
                throw new ShipmentException('That tracking reference is already used by another shipment.');
            }

            $shipment = Shipment::create([
                'order_id' => $order->id,
                'courier_provider_id' => $provider->id,
                'provider_reference' => $reference,
                'status' => Shipment::STATUS_REQUESTED,
                'pickup_phone' => $data['pickup_phone'],
                'pickup_address' => $data['pickup_address'],
            ]);

            $shipment->events()->create(['status' => $shipment->status, 'source' => DeliveryEvent::SOURCE_SYSTEM]);

            return $shipment;
        }, 3);
    }

    /**
     * Save one delivery update. Repeating the current status does nothing,
     * because couriers often send the same message twice.
     */
    public function record(Shipment $shipment, string $status, string $source, ?string $note = null): void
    {
        DB::transaction(function () use ($shipment, $status, $source, $note): void {
            $order = Order::query()->lockForUpdate()->findOrFail($shipment->order_id);
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);

            if ($shipment->status === $status) {
                return;
            }

            if (! $shipment->canMoveTo($status)) {
                throw new ShipmentException('The parcel cannot move to that status.');
            }

            $shipment->update(['status' => $status]);
            $shipment->events()->create(['status' => $status, 'source' => $source, 'note' => $note]);

            // Once the courier has the parcel, the order is handed over.
            if ($order->status === Order::STATUS_READY) {
                $order->update(['status' => Order::STATUS_HANDED_OVER, 'handed_over_at' => now()]);
            }
        }, 3);
    }

    public function markPickedUp(Order $order): void
    {
        $shipment = $order->shipment()->first();

        if ($shipment?->status === Shipment::STATUS_REQUESTED) {
            $this->record($shipment, Shipment::STATUS_PICKED_UP, DeliveryEvent::SOURCE_SELLER, 'Seller handed the parcel to the courier.');
        }
    }

    public function canRefresh(Shipment $shipment): bool
    {
        $gateway = $this->gateway($shipment->provider);

        return $gateway instanceof TrackableCourierGateway && $gateway->latestStatus($shipment) !== null;
    }

    public function refresh(Shipment $shipment): void
    {
        if (! $this->canRefresh($shipment)) {
            throw new ShipmentException('There is no newer courier update.');
        }

        $status = $this->gateway($shipment->provider)->latestStatus($shipment);

        $this->record($shipment, $status, DeliveryEvent::SOURCE_COURIER);
    }

    private function gateway(CourierProvider $provider): CourierGateway
    {
        return app(self::GATEWAYS[$provider->gateway]);
    }
}
