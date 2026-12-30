@props(['listing', 'size' => 'normal'])

{{-- One shared price display, so every page shows the same database price. --}}
<div {{ $attributes }}>
    <p class="text-xs font-medium text-gray-500">{{ $listing->priceLabel() }}</p>
    <div class="mt-0.5 flex flex-wrap items-center gap-2">
        <p class="{{ $size === 'large' ? 'text-3xl font-extrabold text-emerald-700' : 'text-lg font-extrabold tracking-tight text-gray-900' }}">
            {{ $listing->formattedPrice() }}
        </p>
        @if ($size === 'large' && $listing->isFree())
            <span class="rounded-full bg-emerald-100 px-3 py-0.5 text-xs font-bold uppercase tracking-wide text-emerald-800">
                Free
            </span>
        @elseif ($size === 'large' && $listing->isLowCost())
            <span class="rounded-full bg-teal-100 px-3 py-0.5 text-xs font-bold uppercase tracking-wide text-teal-800">
                Low cost
            </span>
        @endif
    </div>
</div>
