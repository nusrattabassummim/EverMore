<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2 text-sm text-gray-500">
                <span>{{ $listing->category->name }}</span>
                <span>/</span>
                <span class="truncate font-medium text-gray-800">{{ $listing->title }}</span>
            </div>

            @auth
                @if (auth()->id() === $listing->user_id)
                    <div class="flex items-center gap-3">
                        @can('update', $listing)
                            <a
                                href="{{ route('seller.listings.edit', $listing) }}"
                                class="inline-flex items-center rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition"
                            >
                                Edit Listing
                            </a>
                        @endcan
                        <a href="{{ route('seller.listings.index') }}" class="text-xs font-medium text-gray-600 hover:text-emerald-700 transition">
                            My Listings
                        </a>
                    </div>
                @endif
            @endauth
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-flash-message />

            @if (! $listing->isActive())
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    @if (auth()->id() === $listing->user_id)
                        This listing is currently <strong>{{ $listing->statusLabel() }}</strong> and is hidden from the marketplace.
                    @else
                        This item is <strong>{{ $listing->statusLabel() }}</strong>. You can still see it because you are involved in this sale or you are a moderator.
                    @endif
                </div>
            @endif

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
                <!-- Left Column: Image Gallery -->
                <div
                    class="lg:col-span-7"
                    x-data="{
                        activeImage: @js($listing->images->first() ? asset('storage/'.$listing->images->first()->image_path) : null)
                    }"
                >
                    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                        <div class="aspect-[4/3] w-full bg-gray-100">
                            @if ($listing->images->isNotEmpty())
                                <img
                                    :src="activeImage"
                                    alt="{{ $listing->title }}"
                                    class="h-full w-full object-contain bg-gray-100"
                                />
                            @else
                                <div class="flex h-full w-full flex-col items-center justify-center text-gray-400">
                                    <svg class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke-width="1.3" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                    <span class="mt-2 text-sm font-medium">No product photos uploaded</span>
                                </div>
                            @endif
                        </div>

                        @if ($listing->images->count() > 1)
                            <div class="flex gap-2 overflow-x-auto border-t border-gray-100 bg-gray-50 p-3">
                                @foreach ($listing->images as $image)
                                    @php $url = asset('storage/'.$image->image_path); @endphp
                                    <button
                                        type="button"
                                        @click="activeImage = @js($url)"
                                        :class="activeImage === @js($url) ? 'ring-2 ring-emerald-600 border-emerald-600' : 'border-gray-200 hover:border-emerald-400'"
                                        class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border bg-white transition"
                                    >
                                        <img src="{{ $url }}" alt="Thumbnail {{ $loop->iteration }}" class="h-full w-full object-cover" />
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Right Column: Summary & Seller Info -->
                <div class="lg:col-span-5 space-y-5">
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                                {{ $listing->category->name }}
                            </span>
                            @if ($listing->brand)
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                    {{ $listing->brand }}
                                </span>
                            @endif
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $listing->isActive() ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                                {{ $listing->statusLabel() }}
                            </span>
                        </div>

                        <h1 class="mt-3 text-2xl font-bold tracking-tight text-gray-900">
                            {{ $listing->title }}
                        </h1>

                        @unless ($auction)
                            <x-listing-price :listing="$listing" size="large" class="mt-4" />
                        @endunless

                        @include('listings.partials.purchase-panel')

                        @if ($auction)
                            @include('listings.partials.auction-panel')
                        @endif

                        @include('listings.partials.watch-button')

                        @can('report', $listing)
                            <a href="{{ route('reports.create', $listing) }}" class="mt-3 block text-center text-xs font-medium text-gray-500 hover:text-red-600">Report this listing</a>
                        @endcan

                        <div class="mt-6 border-t border-gray-100 pt-4 text-sm text-gray-600">
                            <div class="flex items-center justify-between">
                                <span class="text-gray-500">Seller</span>
                                <a href="{{ route('sellers.show', $listing->seller) }}" class="font-semibold text-emerald-700 hover:text-emerald-800">{{ $listing->seller->name }}</a>
                            </div>
                            <div class="mt-2 flex items-center justify-between">
                                <span class="text-gray-500">Seller rating</span>
                                <span class="font-medium text-gray-700">{{ $sellerRating ? "★ {$sellerRating} out of 5" : 'No reviews yet' }}</span>
                            </div>
                            <div class="mt-2 flex items-center justify-between">
                                <span class="text-gray-500">Posted</span>
                                <span class="font-medium text-gray-700">{{ $listing->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                        <h2 class="text-base font-semibold text-gray-900">Description</h2>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-700">{{ $listing->description }}</p>
                    </div>
                </div>
            </div>

            <!-- Condition & Functionality Disclosure Card (F3) -->
            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="flex items-center gap-2 border-b border-gray-100 pb-4">
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-700">✓</span>
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Condition &amp; Functionality Disclosure</h2>
                        <p class="text-xs text-gray-500">Information disclosed by the seller about this secondhand item.</p>
                    </div>
                </div>

                <dl class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="rounded-xl border border-gray-100 bg-gray-50 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Overall Condition</dt>
                        <dd class="mt-1.5 text-base font-semibold text-gray-900">{{ $listing->conditionLabel() }}</dd>
                    </div>

                    <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 p-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Functionality</dt>
                        <dd class="mt-1.5 text-base font-semibold text-emerald-900">{{ $listing->functionalityLabel() }}</dd>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Visible Wear</dt>
                        <dd class="mt-1.5 whitespace-pre-line text-sm text-gray-700">
                            {{ $listing->visible_wear ?: 'No visible wear disclosed.' }}
                        </dd>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Defects / Known Issues</dt>
                        <dd class="mt-1.5 whitespace-pre-line text-sm text-gray-700">
                            {{ $listing->defects ?: 'No defects disclosed.' }}
                        </dd>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-gray-50 p-4 sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-500">Maintenance &amp; Repair History</dt>
                        <dd class="mt-1.5 whitespace-pre-line text-sm text-gray-700">
                            {{ $listing->maintenance_history ?: 'No maintenance history disclosed.' }}
                        </dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
</x-app-layout>
