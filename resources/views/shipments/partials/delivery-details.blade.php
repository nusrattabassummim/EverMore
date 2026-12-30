{{-- Shown to the buyer on the order page. --}}
@if ($order->canEditDeliveryDetails())
    <section class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        <h3 class="text-base font-semibold text-gray-900">Delivery details</h3>
        <p class="text-sm text-gray-500">The seller needs these to book a courier.</p>
        <form method="POST" action="{{ route('orders.delivery-details', $order) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
            @csrf
            @method('PATCH')
            <input name="delivery_name" value="{{ old('delivery_name', $order->delivery_name ?? auth()->user()->name) }}" placeholder="Recipient name" aria-label="Recipient name" required maxlength="100" class="rounded-lg border-gray-300">
            <input name="delivery_phone" value="{{ old('delivery_phone', $order->delivery_phone) }}" placeholder="01XXXXXXXXX" aria-label="Phone" required class="rounded-lg border-gray-300">
            <textarea name="delivery_address" placeholder="Delivery address" aria-label="Delivery address" required maxlength="500" rows="2" class="rounded-lg border-gray-300 sm:col-span-2">{{ old('delivery_address', $order->delivery_address) }}</textarea>
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 sm:col-span-2">Save delivery details</button>
        </form>
    </section>
@endif
