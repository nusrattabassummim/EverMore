<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Manage Auction</h2>
                <p class="mt-0.5 text-sm text-gray-500">{{ $listing->title }}</p>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('listings.show', $listing) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800 transition">View product page</a>
                <a href="{{ route('seller.listings.index') }}" class="text-sm font-medium text-gray-600 hover:text-emerald-700 transition">&larr; Back to My Listings</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash-message />

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-base font-semibold text-gray-900">Status</h3>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $auction->isLive() ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                            {{ $auction->phaseLabel() }}
                        </span>
                    </div>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-500">{{ $auction->priceLabel() }}</dt>
                            <dd class="text-2xl font-extrabold text-emerald-700">{{ $auction->formattedCurrentPrice() }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-500">Minimum increase</dt>
                            <dd class="font-medium text-gray-900">{{ \App\Support\Money::format($auction->min_increment) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-500">Starts</dt>
                            <dd class="font-medium text-gray-900">{{ \App\Support\LocalTime::format($auction->starts_at) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-gray-500">Ends</dt>
                            <dd class="font-medium text-gray-900">{{ \App\Support\LocalTime::format($auction->ends_at) }}</dd>
                        </div>
                    </dl>

                    @if ($auction->isWon() && $auction->order)
                        <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p>Winner: <strong>{{ $auction->highestBid->bidder->maskedName() }}</strong></p>
                                <x-order-status-badge :order="$auction->order" />
                            </div>

                            @if ($auction->order->isPending())
                                <p class="mt-2">
                                    Waiting for the winner to confirm. You can release the item after
                                    {{ \App\Support\LocalTime::format($auction->order->created_at->copy()->addHours(\App\Models\Auction::CONFIRM_HOURS)) }}.
                                </p>
                            @elseif ($auction->order->isCancelled())
                                <p class="mt-2">{{ $auction->order->cancel_reason }} You can relist this item from My Listings.</p>
                            @else
                                <a href="{{ route('sales.show', $auction->order) }}" class="mt-2 inline-block font-semibold text-emerald-700 hover:text-emerald-800">Open the sale &rarr;</a>
                            @endif
                        </div>
                    @endif

                    @if ($auction->canReleaseWinner())
                        <form method="POST" action="{{ route('auctions.release-winner', $auction) }}" class="mt-4" onsubmit="return confirm('Cancel the winner\'s order and take the item back?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-800 hover:bg-amber-100 transition">
                                Release the item
                            </button>
                        </form>
                    @endif

                    @if ($auction->canBeChanged())
                        <form method="POST" action="{{ route('auctions.cancel', $auction) }}" class="mt-5" onsubmit="return confirm('Cancel this auction?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                                Cancel auction
                            </button>
                        </form>
                    @endif
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <x-bid-history :auction="$auction" />
                </section>
            </div>

            @if ($auction->canBeChanged())
                <form method="POST" action="{{ route('auctions.update', $auction) }}" class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    @csrf
                    @method('PUT')
                    <h3 class="text-base font-semibold text-gray-900">Edit auction</h3>
                    <p class="mb-5 mt-1 text-sm text-gray-500">You can change these settings until the first bid.</p>

                    @include('auctions.partials.fields')

                    <div class="mt-6 flex justify-end">
                        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition">
                            Save changes
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
