{{--
    Live auction panel. The server fills in every value first, so it is correct without JavaScript.
    resources/js/auction.js then refreshes the same values every few seconds.
--}}
<div
    class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm"
    x-data="auctionPanel(@js(route('auctions.status', $auction)), @js($auctionState))"
>
    <div class="flex items-center justify-between gap-3">
        <span class="font-semibold text-gray-900">Auction</span>
        <span
            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $auctionState['is_live'] ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700' }}"
            :class="{ 'bg-emerald-600 text-white': state.is_live, 'bg-gray-200 text-gray-700': ! state.is_live }"
            x-text="state.phase"
        >{{ $auctionState['phase'] }}</span>
    </div>

    <div class="mt-3" aria-live="polite">
        <p class="text-xs font-medium text-gray-500" x-text="state.price_label">{{ $auctionState['price_label'] }}</p>
        <p class="mt-0.5 text-3xl font-extrabold text-emerald-700" x-text="state.price">{{ $auctionState['price'] }}</p>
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
        <div class="flex items-center justify-between gap-4" x-show="countdown !== ''" style="display: none;">
            <dt class="text-gray-500" x-text="countdownLabel"></dt>
            <dd class="font-bold tabular-nums text-gray-900" x-text="countdown"></dd>
        </div>
    </dl>

    <p
        class="mt-3 rounded-lg bg-emerald-100 px-3 py-2 font-medium text-emerald-900"
        x-show="state.message !== ''"
        x-text="state.message"
        @if ($auctionState['message'] === '') style="display: none;" @endif
    >{{ $auctionState['message'] }}</p>

    @if (auth()->id() === $listing->user_id)
        <a href="{{ route('auctions.show', $auction) }}" class="mt-3 inline-block font-semibold text-emerald-700 hover:text-emerald-800">Manage auction &rarr;</a>
    @elseif ($auction->isOpen())
        @guest
            <a
                href="{{ route('login') }}"
                class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
            >
                Log in to bid
            </a>
        @else
            <form
                method="POST"
                action="{{ route('bids.store', $auction) }}"
                class="mt-4"
                x-show="state.can_bid"
                @if (! $auctionState['can_bid']) style="display: none;" @endif
            >
                @csrf
                <label for="amount" class="block text-sm font-medium text-gray-700">Your bid (BDT)</label>
                <div class="mt-1.5 flex gap-2">
                    <input
                        type="number"
                        id="amount"
                        name="amount"
                        value="{{ old('amount') }}"
                        required
                        min="{{ $auctionState['minimum_bid'] }}"
                        :min="state.minimum_bid"
                        max="9999999999.99"
                        step="0.01"
                        class="block w-full min-w-0 rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                    />
                    <button
                        type="submit"
                        class="inline-flex shrink-0 items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition"
                    >
                        Place bid
                    </button>
                </div>
                <p class="mt-1 text-xs text-gray-500">
                    Minimum bid: <span x-text="state.minimum_bid_text">{{ $auctionState['minimum_bid_text'] }}</span>. A bid cannot be withdrawn.
                </p>
                <x-input-error :messages="$errors->get('amount')" class="mt-1.5" />
            </form>
        @endguest
    @endif

    <a
        :href="state.order_url"
        x-show="state.order_url && ! initialOrderUrl"
        style="display: none;"
        class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
    >
        Review and confirm your order
    </a>

    <div class="mt-4 border-t border-gray-200 pt-4" x-ref="history">{!! $auctionState['history_html'] !!}</div>
</div>
