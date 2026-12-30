@php
    $nextStatus = $order->nextFulfilmentStatus();
    $buttonText = match ($nextStatus) {
        \App\Models\Order::STATUS_PREPARING => 'Start preparing',
        \App\Models\Order::STATUS_READY => 'Mark ready for courier',
        \App\Models\Order::STATUS_HANDED_OVER => 'Mark handed over to courier',
        default => null,
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Sale Details</h2>
                <p class="mt-0.5 text-sm text-gray-500">Order #{{ $order->id }}</p>
            </div>
            <a href="{{ route('sales.index') }}" class="text-sm font-medium text-gray-600 hover:text-emerald-700 transition">
                &larr; Back to My Sales
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash-message />

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <x-order-item-image :order="$order" class="h-24 w-24" />
                        <div class="min-w-0">
                            <x-order-status-badge :order="$order" />
                            <h3 class="mt-2 text-lg font-bold text-gray-900">{{ $order->item_title }}</h3>
                            <a href="{{ route('listings.show', $order->listing) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">View product page</a>
                        </div>
                    </div>

                    <dl class="mt-6 space-y-3 border-t border-gray-100 pt-4 text-sm">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-500">Buyer</dt>
                            <dd class="font-semibold text-gray-900">{{ $order->buyer->name }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-500">Buyer email</dt>
                            <dd class="min-w-0 break-all font-medium text-gray-900">{{ $order->buyer->email }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-500">Agreed price</dt>
                            <dd class="text-2xl font-extrabold text-emerald-700">{{ $order->formattedPrice() }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h3 class="text-base font-semibold text-gray-900">Fulfilment status</h3>
                    <x-order-progress :order="$order" class="mt-4" />

                    @if ($nextStatus)
                        <form
                            method="POST"
                            action="{{ route('sales.update-status', $order) }}"
                            class="mt-6"
                            onsubmit="return confirm('{{ $buttonText }}? This step cannot be undone.');"
                        >
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $nextStatus }}" />
                            <button
                                type="submit"
                                class="inline-flex w-full items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition"
                            >
                                {{ $buttonText }}
                            </button>
                        </form>
                    @endif

                    @if ($order->canBeCancelled())
                        <form
                            method="POST"
                            action="{{ route('sales.cancel', $order) }}"
                            class="mt-3"
                            onsubmit="return confirm('Cancel this sale? The buyer will lose the order.');"
                        >
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                                Cancel sale
                            </button>
                        </form>
                    @endif
                </section>
            </div>

            @include('shipments.partials.panel')
            @include('reviews.partials.panel')
        </div>
    </div>
</x-app-layout>
