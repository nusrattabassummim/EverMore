@props(['auction'])

{{-- Names are masked here because this list is public. --}}
<div {{ $attributes }}>
    <h3 class="text-sm font-semibold text-gray-900">Bid history ({{ $auction->bids->count() }})</h3>

    @if ($auction->bids->isEmpty())
        <p class="mt-2 text-sm text-gray-500">No bids yet.</p>
    @else
        <ul class="mt-2 max-h-72 divide-y divide-gray-100 overflow-y-auto rounded-xl border border-gray-100">
            @foreach ($auction->bids as $bid)
                <li class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm">
                    <div>
                        <span class="font-medium text-gray-900">{{ auth()->id() === $bid->user_id ? 'You' : $bid->bidder->maskedName() }}</span>
                        <span class="block text-xs text-gray-500">{{ \App\Support\LocalTime::format($bid->created_at) }}</span>
                    </div>
                    <div class="text-right">
                        <span class="font-bold text-gray-900">{{ $bid->formattedAmount() }}</span>
                        @if ($bid->id === $auction->highest_bid_id)
                            <span class="block text-xs font-semibold text-emerald-700">Highest</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
