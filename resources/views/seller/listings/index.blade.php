<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">
                    My Listings
                </h2>
                <p class="mt-0.5 text-sm text-gray-500">
                    Manage your secondhand products, pricing, condition disclosures, and availability.
                </p>
            </div>
            <a href="{{ route('bulk.create') }}" class="text-sm font-semibold text-emerald-700 sm:ms-auto">Bulk listing</a>
            <a
                href="{{ route('seller.listings.create') }}"
                class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition"
            >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                </svg>
                Create Listing
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash-message />

            <!-- Summary Stats -->
            <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Total Listings</p>
                    <p class="mt-1.5 text-2xl font-bold text-gray-900">{{ $totalCount }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-emerald-600">Active</p>
                    <p class="mt-1.5 text-2xl font-bold text-emerald-700">{{ $activeCount }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Not for sale</p>
                    <p class="mt-1.5 text-2xl font-bold text-gray-700">{{ $inactiveCount }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Reserved / Sold</p>
                    <p class="mt-1.5 text-2xl font-bold text-gray-700">{{ $soldCount }}</p>
                </div>
            </div>

            @if ($listings->isEmpty())
                <!-- Empty State -->
                <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center shadow-sm">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                        </svg>
                    </div>
                    <h3 class="mt-4 text-lg font-semibold text-gray-900">No listings yet</h3>
                    <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">
                        Start selling on EverMore by posting your first secondhand item with clear photos and honest condition details.
                    </p>
                    <a
                        href="{{ route('seller.listings.create') }}"
                        class="mt-6 inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                    >
                        + Create Your First Listing
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($listings as $listing)
                        @php
                            $coverImage = $listing->images->first();
                        @endphp
                        <article class="flex h-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition hover:shadow-md">
                            <!-- Strict 4:3 thumbnail container so portrait photos never stretch cards -->
                            <div class="relative aspect-[4/3] w-full shrink-0 overflow-hidden bg-gray-100">
                                @if ($coverImage)
                                    <img
                                        src="{{ asset('storage/'.$coverImage->image_path) }}"
                                        alt="{{ $listing->title }}"
                                        class="absolute inset-0 h-full w-full object-cover"
                                    />
                                @else
                                    <div class="absolute inset-0 flex flex-col items-center justify-center text-gray-400">
                                        <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                        </svg>
                                        <span class="mt-1 text-xs font-medium">No photo</span>
                                    </div>
                                @endif

                                <!-- Status badge -->
                                <span class="absolute top-3 left-3 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold shadow-sm {{ $listing->isActive() ? 'bg-emerald-600 text-white' : 'bg-gray-800/85 text-white' }}">
                                    {{ $listing->statusLabel() }}
                                </span>

                                @if ($listing->isFree())
                                    <span class="absolute top-3 right-3 inline-flex items-center rounded-full bg-white/95 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 shadow-sm">
                                        Free
                                    </span>
                                @endif
                            </div>

                            <!-- Details -->
                            <div class="flex flex-1 flex-col p-5">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-xs font-medium text-emerald-700">{{ $listing->category->name }}</p>
                                    <span class="text-xs text-gray-500">{{ $listing->images->count() }} {{ Str::plural('photo', $listing->images->count()) }}</span>
                                </div>

                                <h3 class="mt-1 line-clamp-1 text-base font-semibold text-gray-900">
                                    {{ $listing->title }}
                                </h3>

                                <x-listing-price :listing="$listing" class="mt-1" />

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700">
                                        {{ $listing->conditionLabel() }}
                                    </span>
                                    <span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">
                                        {{ $listing->functionalityLabel() }}
                                    </span>
                                </div>

                                <!-- Actions -->
                                <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-gray-100 pt-4 mt-5">
                                    <a
                                        href="{{ route('listings.show', $listing) }}"
                                        class="inline-flex flex-1 items-center justify-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition"
                                    >
                                        View
                                    </a>

                                    @can('update', $listing)
                                        <a
                                            href="{{ route('seller.listings.edit', $listing) }}"
                                            class="inline-flex flex-1 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition"
                                        >
                                            Edit
                                        </a>
                                    @endcan

                                    @include('seller.listings.partials.availability')

                                    @can('startAuction', $listing)
                                        <a
                                            href="{{ route('auctions.create', $listing) }}"
                                            class="inline-flex flex-1 items-center justify-center whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition"
                                        >
                                            Sell by auction
                                        </a>
                                    @endcan

                                    @if ($listing->isAuction() && $listing->latestAuction)
                                        <a
                                            href="{{ route('auctions.show', $listing->latestAuction) }}"
                                            class="inline-flex flex-1 items-center justify-center whitespace-nowrap rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition"
                                        >
                                            Manage auction
                                        </a>
                                    @endif

                                    @if ($listing->canToggleStatus())
                                        <form
                                            method="POST"
                                            action="{{ route('seller.listings.toggle-status', $listing) }}"
                                            class="flex-1"
                                            onsubmit="return confirm('{{ $listing->isActive() ? 'Deactivate this listing? It will be hidden from public view.' : 'Reactivate this listing? It will be visible publicly again.' }}');"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="w-full rounded-lg px-3 py-2 text-xs font-semibold transition {{ $listing->isActive() ? 'border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}"
                                            >
                                                {{ $listing->isActive() ? 'Deactivate' : 'Reactivate' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($listings->hasPages())
                    <div class="mt-8">
                        {{ $listings->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
