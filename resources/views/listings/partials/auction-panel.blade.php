{{-- Auction details for buyers. The fixed-price panel is hidden for auction items. --}}
<div class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm">
    <div class="flex items-center justify-between gap-3">
        <span class="font-semibold text-gray-900">Auction</span>
        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $auction->isLive() ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700' }}">
            {{ $auction->phaseLabel() }}
        </span>
    </div>

    <dl class="mt-3 space-y-2">
        <div class="flex items-center justify-between gap-4">
            <dt class="text-gray-500">Starting bid</dt>
            <dd class="font-medium text-gray-900">{{ \App\Support\Money::format($auction->starting_price) }}</dd>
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

    @if ($auction->isWon())
        <p class="mt-3 rounded-lg bg-emerald-100 px-3 py-2 font-medium text-emerald-900">
            @if (auth()->id() === $auction->highestBid->user_id)
                You won this auction with {{ $auction->formattedCurrentPrice() }}.
            @else
                Won by {{ $auction->highestBid->bidder->maskedName() }} with {{ $auction->formattedCurrentPrice() }}.
            @endif
        </p>
    @endif

    @if (auth()->id() === $listing->user_id)
        <a href="{{ route('auctions.show', $auction) }}" class="mt-3 inline-block font-semibold text-emerald-700 hover:text-emerald-800">Manage auction &rarr;</a>
    @endif

    <x-bid-history :auction="$auction" class="mt-4 border-t border-gray-200 pt-4" />
</div>
