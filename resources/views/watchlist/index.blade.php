<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-900 leading-tight">My Watchlist</h2>
            <p class="mt-0.5 text-sm text-gray-500">Items you saved, with their latest availability, price and bids.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash-message />

            @if ($items->isEmpty())
                <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900">Nothing saved yet</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">Open a product and choose &ldquo;Save to watchlist&rdquo; to follow it here.</p>
                    <a href="{{ route('catalog.index') }}" class="mt-6 inline-flex rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">Browse products</a>
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($items as $item)
                        @php
                            $listing = $item->listing;
                            $auction = $listing->isAuction() ? $listing->latestAuction : null;
                            $cover = $listing->images->first();
                        @endphp
                        <article class="flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center">
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gray-100 text-xs text-gray-400">
                                @if ($cover)
                                    <img src="{{ asset('storage/'.$cover->image_path) }}" alt="{{ $listing->title }}" class="h-full w-full object-cover" />
                                @else
                                    No photo
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-medium text-emerald-700">{{ $listing->category->name }}</p>
                                <h3 class="truncate text-base font-semibold text-gray-900">{{ $listing->title }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-3 text-sm">
                                    <span class="text-gray-500">{{ $listing->priceLabel() }}</span>
                                    <span class="text-lg font-extrabold text-gray-900">{{ $listing->formattedPrice() }}</span>
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $listing->isActive() ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' }}">
                                        {{ $listing->isActive() ? 'Available' : $listing->statusLabel() }}
                                    </span>
                                </div>
                                @if ($auction)
                                    <p class="mt-1 text-xs text-gray-600">
                                        Auction: {{ $auction->phaseLabel() }} · {{ $auction->bids_count }} {{ Str::plural('bid', $auction->bids_count) }}
                                        @if ($auction->isOpen())
                                            · ends {{ \App\Support\LocalTime::format($auction->ends_at) }}
                                        @endif
                                    </p>
                                @endif
                            </div>

                            <div class="flex shrink-0 gap-2">
                                @can('view', $listing)
                                    <a href="{{ route('listings.show', $listing) }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                                        {{ $auction?->isLive() ? 'View bids' : 'View' }}
                                    </a>
                                @endcan
                                <form method="POST" action="{{ route('watchlist.destroy', $listing) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">Remove</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-8">{{ $items->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
