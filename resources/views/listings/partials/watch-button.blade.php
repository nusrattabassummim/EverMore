{{-- F17: save the item, or remove it from the watchlist. Sellers cannot save their own item. --}}
@guest
    <a href="{{ route('login') }}" class="mt-3 inline-flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
        Log in to save this item
    </a>
@else
    @if ($isSaved || auth()->user()->can('watch', $listing))
        <form method="POST" action="{{ $isSaved ? route('watchlist.destroy', $listing) : route('watchlist.store', $listing) }}" class="mt-3">
            @csrf
            @if ($isSaved)
                @method('DELETE')
            @endif
            <button type="submit" class="w-full rounded-lg border px-4 py-2.5 text-sm font-medium transition {{ $isSaved ? 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                {{ $isSaved ? '♥ Saved · Remove from watchlist' : '♡ Save to watchlist' }}
            </button>
        </form>
    @endif
@endguest
