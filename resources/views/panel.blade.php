{{-- Courier summary on the buyer's order page and the seller's sale page. --}}
@if ($order->shipment)
    <section class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm text-sm">
        <h3 class="text-base font-semibold text-gray-900">Courier</h3>
        <p class="mt-2 text-gray-700">{{ $order->shipment->provider->name }} · <span class="font-mono">{{ $order->shipment->provider_reference }}</span></p>
        <p class="text-gray-700">Status: <strong>{{ $order->shipment->statusLabel() }}</strong></p>
        <a href="{{ route('tracking.show', $order) }}" class="mt-3 inline-block font-semibold text-emerald-700 hover:text-emerald-800">Track delivery &rarr;</a>
    </section>
@elseif (auth()->id() === $order->seller_id && $order->status === \App\Models\Order::STATUS_READY)
    <section class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm text-sm">
        @if ($order->canRequestShipment())
            <a href="{{ route('shipments.create', $order) }}" class="inline-flex rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700">Request courier</a>
        @else
            <p class="text-gray-600">Waiting for the buyer to add delivery details before a courier can be requested.</p>
        @endif
    </section>
@endif
