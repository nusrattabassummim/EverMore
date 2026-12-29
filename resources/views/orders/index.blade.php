<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-900 leading-tight">My Orders</h2>
            <p class="mt-0.5 text-sm text-gray-500">Items you requested or bought, with their current status.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash-message />

            @if ($orders->isEmpty())
                <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900">No orders yet</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">When you request an item, it will appear here.</p>
                    <a
                        href="{{ route('catalog.index') }}"
                        class="mt-6 inline-flex items-center rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                    >
                        Browse the marketplace
                    </a>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($orders as $order)
                        <a
                            href="{{ route('orders.show', $order) }}"
                            class="flex items-center gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm hover:border-emerald-300 hover:shadow-md transition"
                        >
                            <x-order-item-image :order="$order" class="h-20 w-20" />
                            <div class="min-w-0 flex-1">
                                <p class="text-xs text-gray-500">Order #{{ $order->id }} · {{ \App\Support\LocalTime::format($order->created_at) }}</p>
                                <h3 class="mt-0.5 truncate text-base font-semibold text-gray-900">{{ $order->item_title }}</h3>
                                <p class="text-sm text-gray-500">Seller: {{ $order->seller->name }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-3">
                                    <span class="text-lg font-extrabold text-gray-900">{{ $order->formattedPrice() }}</span>
                                    <x-order-status-badge :order="$order" />
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($orders->hasPages())
                    <div class="mt-8">
                        {{ $orders->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
