<?php

namespace App\Http\Controllers;

use App\Exceptions\ShipmentException;
use App\Http\Requests\CourierWebhookRequest;
use App\Models\CourierProvider;
use App\Models\DeliveryEvent;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function __construct(private readonly ShipmentService $shipmentService)
    {
    }

    public function show(Request $request, Order $order): View
    {
        Gate::authorize('track', $order);

        $shipment = $order->shipment()->with(['provider', 'events'])->firstOrFail();
        $isSeller = $request->user()->id === $order->seller_id;

        return view('shipments.tracking', [
            'order' => $order,
            'shipment' => $shipment,
            'sellerChoices' => $isSeller ? $shipment->sellerChoices() : [],
            'canConfirmReceipt' => ! $isSeller && $shipment->canBeConfirmedReceived(),
            'canRefresh' => $this->shipmentService->canRefresh($shipment),
        ]);
    }

    /**
     * The seller records progress for a courier without an API.
     */
    public function update(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('updateFulfilment', $order);

        $shipment = $order->shipment()->firstOrFail();
        $data = $request->validate([
            'status' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->run(function () use ($shipment, $data): void {
            if (! in_array($data['status'], $shipment->sellerChoices(), true)) {
                throw new ShipmentException('You cannot set that delivery status.');
            }

            $this->shipmentService->record($shipment, $data['status'], DeliveryEvent::SOURCE_SELLER, $data['note'] ?? null);
        });
    }

    public function confirmReceipt(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('confirm', $order);

        $shipment = $order->shipment()->firstOrFail();

        return $this->run(function () use ($shipment): void {
            if (! $shipment->canBeConfirmedReceived()) {
                throw new ShipmentException('This parcel cannot be marked as received now.');
            }

            $this->shipmentService->record($shipment, Shipment::STATUS_DELIVERED, DeliveryEvent::SOURCE_BUYER, 'Receipt confirmed by the buyer.');
        });
    }

    public function refresh(Order $order): RedirectResponse
    {
        Gate::authorize('track', $order);

        $shipment = $order->shipment()->firstOrFail();

        return $this->run(fn () => $this->shipmentService->refresh($shipment));
    }

    /**
     * Status pushed by the courier service itself.
     */
    public function webhook(CourierWebhookRequest $request, CourierProvider $provider): JsonResponse
    {
        $data = $request->validated();

        $shipment = Shipment::query()
            ->where('courier_provider_id', $provider->id)
            ->where('provider_reference', $data['reference'])
            ->firstOrFail();

        try {
            $this->shipmentService->record($shipment, $data['status'], DeliveryEvent::SOURCE_COURIER, $data['note'] ?? null);
        } catch (ShipmentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['status' => $shipment->fresh()->status]);
    }

    private function run(callable $action): RedirectResponse
    {
        try {
            $action();
        } catch (ShipmentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Delivery status updated.');
    }
}
