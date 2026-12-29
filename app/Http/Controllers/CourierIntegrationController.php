<?php

namespace App\Http\Controllers;

use App\Exceptions\ShipmentException;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateDeliveryDetailsRequest;
use App\Models\CourierProvider;
use App\Models\Order;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourierIntegrationController extends Controller
{
    public function __construct(private readonly ShipmentService $shipmentService)
    {
    }

    public function updateDeliveryDetails(UpdateDeliveryDetailsRequest $request, Order $order): RedirectResponse
    {
        if (! $order->canEditDeliveryDetails()) {
            return back()->with('error', 'Delivery details can no longer be changed.');
        }

        $order->update($request->validated());

        return back()->with('success', 'Delivery details saved.');
    }

    public function create(Order $order): View|RedirectResponse
    {
        Gate::authorize('updateFulfilment', $order);

        if (! $order->canRequestShipment()) {
            return redirect()->route('sales.show', $order)->with('error', 'A courier cannot be requested for this order now.');
        }

        return view('shipments.request', [
            'order' => $order,
            'providers' => CourierProvider::query()->active()->orderBy('id')->get(),
        ]);
    }

    public function store(StoreShipmentRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();

        try {
            $this->shipmentService->request($order, CourierProvider::findOrFail($data['courier_provider_id']), $data);
        } catch (ShipmentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('sales.show', $order)->with('success', 'Courier pickup requested.');
    }
}
