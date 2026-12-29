<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-900">Delivery tracking · Order #{{ $order->id }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4">
            <x-flash-message />

            <section class="rounded-2xl border border-gray-200 bg-white p-6 text-sm shadow-sm">
                <p class="text-lg font-bold text-gray-900">{{ $order->item_title }}</p>
                <p class="text-gray-600">{{ $shipment->provider->name }} · <span class="font-mono">{{ $shipment->provider_reference }}</span></p>
                <p class="mt-2">Current status: <strong>{{ $shipment->statusLabel() }}</strong></p>

                <ol class="mt-4 space-y-3 border-l-2 border-emerald-200 pl-4">
                    @foreach ($shipment->events as $event)
                        <li>
                            <p class="font-medium text-gray-900">{{ $event->statusLabel() }}</p>
                            <p class="text-xs text-gray-500">{{ \App\Support\LocalTime::format($event->created_at) }}</p>
                            @if ($event->note)
                                <p class="text-gray-600">{{ $event->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>

                @if ($canRefresh)
                    <form method="POST" action="{{ route('tracking.refresh', $order) }}" class="mt-5">
                        @csrf
                        <button type="submit" class="rounded-lg border border-gray-300 px-4 py-2 font-semibold text-gray-700 hover:bg-gray-50">Get courier update (demo)</button>
                    </form>
                @endif

                @if ($canConfirmReceipt)
                    <form method="POST" action="{{ route('tracking.received', $order) }}" class="mt-3" onsubmit="return confirm('Confirm that you received the parcel?');">
                        @csrf
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700">I received this parcel</button>
                    </form>
                @endif

                @if ($sellerChoices !== [])
                    <form method="POST" action="{{ route('tracking.update', $order) }}" class="mt-5 space-y-2">
                        @csrf
                        <select name="status" aria-label="New status" class="block w-full rounded-lg border-gray-300">
                            @foreach ($sellerChoices as $choice)
                                <option value="{{ $choice }}">{{ \App\Models\Shipment::STATUSES[$choice] }}</option>
                            @endforeach
                        </select>
                        <input name="note" maxlength="255" placeholder="Note (optional)" aria-label="Note" class="block w-full rounded-lg border-gray-300">
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700">Record update</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
