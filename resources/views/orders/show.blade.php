<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">
                    {{ $order->isPending() ? 'Review Your Order' : 'Order Details' }}
                </h2>
                <p class="mt-0.5 text-sm text-gray-500">Order #{{ $order->id }}</p>
            </div>
            <a href="{{ route('orders.index') }}" class="text-sm font-medium text-gray-600 hover:text-emerald-700 transition">
                &larr; Back to My Orders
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
                            @can('view', $order->listing)
                                <a href="{{ route('listings.show', $order->listing) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800">View product page</a>
                            @endcan
                        </div>
                    </div>

                    <dl class="mt-6 space-y-3 border-t border-gray-100 pt-4 text-sm">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-500">Seller</dt>
                            <dd><a href="{{ route('sellers.show', $order->seller) }}" class="font-semibold text-emerald-700 hover:text-emerald-800">{{ $order->seller->name }}</a></dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-500">{{ $order->isPending() ? 'Price to confirm' : 'Agreed price' }}</dt>
                            <dd class="text-2xl font-extrabold text-emerald-700">{{ $order->formattedPrice() }}</dd>
                        </div>
                    </dl>

                    @if ($order->isPending())
                        <form method="POST" action="{{ route('orders.confirm', $order) }}" class="mt-6">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="inline-flex w-full items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition"
                            >
                                Confirm order for {{ $order->formattedPrice() }}
                            </button>
                        </form>
                        <p class="mt-2 text-center text-xs text-gray-500">
                            @if ($order->isAuctionOrder())
                                You won this auction. Please confirm within {{ \App\Models\Auction::CONFIRM_HOURS }} hours, or the seller may release the item.
                            @else
                                The item is not held for you until you confirm.
                            @endif
                            EverMore does not take online payment.
                        </p>
                    @endif

                    @if ($order->canBeCancelled())
                        <form
                            method="POST"
                            action="{{ route('orders.cancel', $order) }}"
                            class="mt-3"
                            onsubmit="return confirm('Cancel this order?');"
                        >
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                                Cancel order
                            </button>
                        </form>
                    @endif
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h3 class="text-base font-semibold text-gray-900">Order status</h3>
                    <x-order-progress :order="$order" class="mt-4" />
                </section>
            </div>

            @include('shipments.partials.delivery-details')
            @include('shipments.partials.panel')
            @include('reviews.partials.panel')
        </div>
    </div>
</x-app-layout>
