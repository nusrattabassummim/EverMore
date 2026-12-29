<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-900 leading-tight">My Sales</h2>
            <p class="mt-0.5 text-sm text-gray-500">Confirmed orders from your buyers. Prepare each item and hand it to the courier.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash-message />

            <!-- Summary Stats -->
            <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">To prepare</p>
                    <p class="mt-1.5 text-2xl font-bold text-amber-700">{{ $toPrepareCount }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">In progress</p>
                    <p class="mt-1.5 text-2xl font-bold text-gray-900">{{ $inProgressCount }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Handed over</p>
                    <p class="mt-1.5 text-2xl font-bold text-emerald-700">{{ $handedOverCount }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Total sales</p>
                    <p class="mt-1.5 text-2xl font-bold text-gray-900">{{ \App\Support\Money::format($salesTotal) }}</p>
                </div>
            </div>

            @if ($sales->isEmpty())
                <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900">No sales yet</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">When a buyer confirms an order for your item, it will appear here.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($sales as $order)
                        <a
                            href="{{ route('sales.show', $order) }}"
                            class="flex items-center gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm hover:border-emerald-300 hover:shadow-md transition"
                        >
                            <x-order-item-image :order="$order" class="h-20 w-20" />
                            <div class="min-w-0 flex-1">
                                <p class="text-xs text-gray-500">Order #{{ $order->id }} · {{ \App\Support\LocalTime::format($order->confirmed_at) }}</p>
                                <h3 class="mt-0.5 truncate text-base font-semibold text-gray-900">{{ $order->item_title }}</h3>
                                <p class="text-sm text-gray-500">Buyer: {{ $order->buyer->name }}</p>
                                <div class="mt-2 flex flex-wrap items-center gap-3">
                                    <span class="text-lg font-extrabold text-gray-900">{{ $order->formattedPrice() }}</span>
                                    <x-order-status-badge :order="$order" />
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if ($sales->hasPages())
                    <div class="mt-8">
                        {{ $sales->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
