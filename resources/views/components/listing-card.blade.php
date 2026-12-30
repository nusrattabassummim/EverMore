@props(['listing'])

@php
    $coverImage = $listing->images->first();
@endphp

<a
    href="{{ route('listings.show', $listing) }}"
    class="group flex h-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-emerald-500"
>
    <!-- Strict 4:3 image container so portrait photos never stretch card height -->
    <div class="relative aspect-[4/3] w-full shrink-0 overflow-hidden bg-gray-100">
        @if ($coverImage)
            <img
                src="{{ asset('storage/'.$coverImage->image_path) }}"
                alt="{{ $listing->title }}"
                loading="lazy"
                class="absolute inset-0 h-full w-full object-cover transition duration-300 group-hover:scale-105"
            />
        @else
            <div class="absolute inset-0 flex flex-col items-center justify-center text-gray-400">
                <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke-width="1.4" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                </svg>
                <span class="mt-1 text-xs font-medium">No photo</span>
            </div>
        @endif

        @if ($listing->hasOpenAuction())
            <span class="absolute top-2.5 left-2.5 inline-flex items-center rounded-full bg-amber-500 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-white shadow-sm">
                Auction
            </span>
        @endif

        @if ($listing->isFree())
            <span class="absolute top-2.5 right-2.5 inline-flex items-center rounded-full bg-emerald-600 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-white shadow-sm">
                Free
            </span>
        @elseif ($listing->isLowCost())
            <span class="absolute top-2.5 right-2.5 inline-flex items-center rounded-full bg-teal-600 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-white shadow-sm">
                Low cost
            </span>
        @endif
    </div>

    <!-- Compact Card Body -->
    <div class="flex flex-1 flex-col p-4">
        <div class="flex items-center justify-between gap-2 text-xs">
            <span class="truncate font-medium text-emerald-700">{{ $listing->category->name }}</span>
            @if ($listing->brand)
                <span class="shrink-0 max-w-[42%] truncate rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600">
                    {{ $listing->brand }}
                </span>
            @endif
        </div>

        <h3 class="mt-1.5 line-clamp-2 min-h-[2.5rem] text-sm font-semibold leading-5 text-gray-900 group-hover:text-emerald-700 transition">
            {{ $listing->title }}
        </h3>

        <div class="mt-auto pt-3">
            <x-listing-price :listing="$listing" />

            <div class="mt-2.5 flex flex-wrap gap-1.5">
                <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-700">
                    {{ $listing->conditionLabel() }}
                </span>
                <span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                    {{ $listing->functionalityLabel() }}
                </span>
            </div>
        </div>
    </div>
</a>
