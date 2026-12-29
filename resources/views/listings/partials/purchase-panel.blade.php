{{-- Fixed-price buying options. No price is sent by this form: the server reads it from the database. --}}
@if ($viewerOrder)
    <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm font-semibold text-emerald-900">You have an order for this item</p>
            <x-order-status-badge :order="$viewerOrder" />
        </div>
        <a
            href="{{ route('orders.show', $viewerOrder) }}"
            class="mt-3 inline-flex w-full items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
        >
            {{ $viewerOrder->isPending() ? 'Review and confirm' : 'View your order' }}
        </a>
    </div>
@elseif ($listing->isAvailableToBuy())
    @guest
        <a
            href="{{ route('login') }}"
            class="mt-5 inline-flex w-full items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
        >
            Log in to buy
        </a>
    @else
        @if (auth()->id() !== $listing->user_id)
            <form method="POST" action="{{ route('orders.store', $listing) }}" class="mt-5">
                @csrf
                <button
                    type="submit"
                    class="inline-flex w-full items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition"
                >
                    Request to buy
                </button>
                <p class="mt-2 text-center text-xs text-gray-500">You can review everything before you confirm.</p>
            </form>
        @endif
    @endguest
@endif
