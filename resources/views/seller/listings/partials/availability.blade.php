{{-- F11: the choices come from the model, so this view holds no status rules. --}}
@php
    $actions = [
        \App\Models\Listing::STATUS_ACTIVE => 'Put back on sale',
        \App\Models\Listing::STATUS_UNAVAILABLE => 'Mark unavailable',
        \App\Models\Listing::STATUS_WITHDRAWN => 'Withdraw',
        \App\Models\Listing::STATUS_SOLD => 'Mark sold elsewhere',
    ];
@endphp

@foreach ($listing->sellerStatusChoices() as $choice)
    <form method="POST" action="{{ route('seller.listings.status', $listing) }}"
        @if ($choice === \App\Models\Listing::STATUS_SOLD) onsubmit="return confirm('Mark as sold? This cannot be undone.');" @endif>
        @csrf
        @method('PATCH')
        <input type="hidden" name="status" value="{{ $choice }}">
        <button type="submit" class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">
            {{ $actions[$choice] }}
        </button>
    </form>
@endforeach
