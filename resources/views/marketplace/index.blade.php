<x-app-layout>
    <!-- Compact Promotional Hero -->
    @if (($pageMode ?? 'home') === 'home' && ! $hasActiveFilters)
        <section class="border-b border-emerald-100 bg-gradient-to-br from-emerald-700 via-emerald-600 to-teal-600 text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
                <div class="max-w-2xl">
                    <span class="inline-flex items-center rounded-full bg-white/15 px-3 py-1 text-xs font-medium tracking-wide text-emerald-50 backdrop-blur-sm">
                        Bangladesh&rsquo;s Peer-to-Peer Secondhand Marketplace
                    </span>
                    <h1 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-4xl">
                        Good things deserve a second life.
                    </h1>
                    <p class="mt-2 text-sm text-emerald-50 sm:text-base">
                        Discover affordable pre-owned products from local sellers.
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2 text-sm font-semibold">
                        <a href="{{ route('catalog.index', ['offer' => 'free']) }}" class="rounded-lg bg-white px-4 py-2 text-emerald-700 hover:bg-emerald-50 transition">Free items</a>
                        <a href="{{ route('catalog.index', ['offer' => 'low_cost']) }}" class="rounded-lg bg-white/15 px-4 py-2 text-white hover:bg-white/25 transition">Low-cost items</a>
                    </div>
                </div>
            </div>
        </section>
    @else
        <section class="border-b border-gray-200 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5">
                <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">
                    @if ($activeCategory)
                        {{ $activeCategory->name }}
                    @elseif ($filters['offer'] !== null && $filters['q'] === '')
                        {{ $offerOptions[$filters['offer']] }}
                    @elseif ($filters['q'] !== '')
                        Search results for &ldquo;{{ $filters['q'] }}&rdquo;
                    @else
                        Marketplace Catalog
                    @endif
                </h1>
                @if ($activeCategory && $activeCategory->description)
                    <p class="mt-1 text-sm text-gray-500">{{ $activeCategory->description }}</p>
                @endif
            </div>
        </section>
    @endif

    <!-- Category Navigation Strip -->
    @if ($categories->isNotEmpty())
        <nav aria-label="Product categories" class="border-b border-gray-200 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex gap-2 overflow-x-auto py-3">
                    <a
                        href="{{ route('catalog.index', array_filter(['q' => $filters['q'] ?: null, 'brand' => $filters['brand'], 'min_price' => $filters['min_price'], 'max_price' => $filters['max_price'], 'offer' => $filters['offer'], 'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null], fn ($v) => $v !== null && $v !== '')) }}"
                        class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $activeCategory === null ? 'bg-emerald-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-emerald-50 hover:text-emerald-700' }}"
                    >
                        All Categories
                    </a>
                    @foreach ($categories as $category)
                        @php
                            $isSelectedCategory = $activeCategory && $activeCategory->id === $category->id;
                            $categoryParams = array_filter([
                                'q' => $filters['q'] ?: null,
                                'brand' => $filters['brand'],
                                'min_price' => $filters['min_price'],
                                'max_price' => $filters['max_price'],
                                'offer' => $filters['offer'],
                                'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
                            ], fn ($v) => $v !== null && $v !== '');
                        @endphp
                        <a
                            href="{{ route('categories.show', array_merge(['category' => $category->slug], $categoryParams)) }}"
                            class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition {{ $isSelectedCategory ? 'bg-emerald-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-emerald-50 hover:text-emerald-700' }}"
                        >
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        </nav>
    @endif

    <!-- Main Marketplace Area -->
    <div class="py-6 sm:py-8" x-data="{ mobileFiltersOpen: false }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Graceful GET Validation Messages -->
            @if (! empty($filterErrors))
                <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 shadow-sm">
                    <ul class="list-disc space-y-1 ps-5">
                        @foreach ($filterErrors as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex flex-col gap-6 lg:flex-row lg:items-start">
                <!-- Desktop Sidebar / Mobile Collapsible Filters -->
                <aside class="w-full lg:w-64 lg:shrink-0 lg:sticky lg:top-20">
                    <!-- Mobile Filter Toggle -->
                    <button
                        type="button"
                        @click="mobileFiltersOpen = !mobileFiltersOpen"
                        :aria-expanded="mobileFiltersOpen.toString()"
                        aria-controls="catalog-filters-panel"
                        class="flex w-full items-center justify-between rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-800 shadow-sm lg:hidden"
                    >
                        <span class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                            </svg>
                            Filters
                        </span>
                        <span class="text-xs font-medium text-emerald-700" x-text="mobileFiltersOpen ? 'Hide' : 'Show'"></span>
                    </button>

                    <!-- Filter Form (submits to catalog.index so users can always switch/clear category cleanly) -->
                    <div
                        id="catalog-filters-panel"
                        :class="mobileFiltersOpen ? 'block' : 'hidden'"
                        class="mt-3 hidden rounded-2xl border border-gray-200 bg-white p-5 shadow-sm lg:mt-0 lg:block"
                    >
                        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                            <h2 class="text-sm font-semibold text-gray-900">Filter Listings</h2>
                            @if ($hasActiveFilters)
                                <a href="{{ route('catalog.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">
                                    Reset
                                </a>
                            @endif
                        </div>

                        <form method="GET" action="{{ route('catalog.index') }}" class="mt-4 space-y-4">
                            <!-- Preserve current search & sort when applying filters -->
                            @if ($filters['q'] !== '')
                                <input type="hidden" name="q" value="{{ $filters['q'] }}" />
                            @endif
                            @if ($filters['sort'] !== 'newest')
                                <input type="hidden" name="sort" value="{{ $filters['sort'] }}" />
                            @endif

                            <!-- Category Filter -->
                            <div>
                                <label for="filter-category" class="block text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Category
                                </label>
                                <select
                                    id="filter-category"
                                    name="category"
                                    class="mt-1.5 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="">All Categories</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->slug }}" @selected($filters['category'] === $category->slug)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Brand Filter -->
                            <div>
                                <label for="filter-brand" class="block text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Brand
                                </label>
                                <select
                                    id="filter-brand"
                                    name="brand"
                                    class="mt-1.5 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="">All Brands</option>
                                    @foreach ($brands as $brand)
                                        <option value="{{ $brand }}" @selected($filters['brand'] === $brand)>
                                            {{ $brand }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Price Range -->
                            <div>
                                <span class="block text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Price Range (৳)
                                </span>
                                <div class="mt-1.5 grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="filter-min-price" class="sr-only">Minimum price</label>
                                        <input
                                            type="number"
                                            id="filter-min-price"
                                            name="min_price"
                                            value="{{ $filters['min_price'] ?? '' }}"
                                            min="0"
                                            step="0.01"
                                            placeholder="Min ৳"
                                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                        />
                                    </div>
                                    <div>
                                        <label for="filter-max-price" class="sr-only">Maximum price</label>
                                        <input
                                            type="number"
                                            id="filter-max-price"
                                            name="max_price"
                                            value="{{ $filters['max_price'] ?? '' }}"
                                            min="0"
                                            step="0.01"
                                            placeholder="Max ৳"
                                            class="block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Free or Low-Cost Filter (F16) -->
                            <div>
                                <label for="filter-offer" class="block text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Free &amp; Low-Cost
                                </label>
                                <select
                                    id="filter-offer"
                                    name="offer"
                                    class="mt-1.5 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                >
                                    <option value="">All Items</option>
                                    @foreach ($offerOptions as $offerValue => $offerLabel)
                                        <option value="{{ $offerValue }}" @selected($filters['offer'] === $offerValue)>
                                            {{ $offerLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex flex-col gap-2 pt-2">
                                <button
                                    type="submit"
                                    class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition"
                                >
                                    Apply Filters
                                </button>
                                <a
                                    href="{{ route('catalog.index') }}"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-50 transition"
                                >
                                    Reset Filters
                                </a>
                            </div>
                        </form>
                    </div>
                </aside>

                <!-- Results Column -->
                <div class="min-w-0 flex-1">
                    <!-- Results Toolbar -->
                    <div class="mb-5 flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white px-4 py-3.5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
                            <span>
                                <strong class="font-semibold text-gray-900">{{ number_format($listings->total()) }}</strong>
                                {{ Str::plural('product', $listings->total()) }} found
                            </span>

                            @if ($filters['q'] !== '')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800">
                                    &ldquo;{{ $filters['q'] }}&rdquo;
                                    <a
                                        href="{{ route('catalog.index', array_filter(['category' => $filters['category'], 'brand' => $filters['brand'], 'min_price' => $filters['min_price'], 'max_price' => $filters['max_price'], 'offer' => $filters['offer'], 'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null], fn ($v) => $v !== null && $v !== '')) }}"
                                        class="font-bold text-emerald-700 hover:text-emerald-900"
                                        title="Clear search"
                                    >
                                        Clear search &times;
                                    </a>
                                </span>
                            @endif
                        </div>

                        <!-- Sort Dropdown -->
                        <form method="GET" action="{{ route('catalog.index') }}" class="flex items-center gap-2">
                            @if ($filters['q'] !== '')
                                <input type="hidden" name="q" value="{{ $filters['q'] }}" />
                            @endif
                            @if ($filters['category'] !== null)
                                <input type="hidden" name="category" value="{{ $filters['category'] }}" />
                            @endif
                            @if ($filters['brand'] !== null)
                                <input type="hidden" name="brand" value="{{ $filters['brand'] }}" />
                            @endif
                            @if ($filters['min_price'] !== null)
                                <input type="hidden" name="min_price" value="{{ $filters['min_price'] }}" />
                            @endif
                            @if ($filters['max_price'] !== null)
                                <input type="hidden" name="max_price" value="{{ $filters['max_price'] }}" />
                            @endif
                            @if ($filters['offer'] !== null)
                                <input type="hidden" name="offer" value="{{ $filters['offer'] }}" />
                            @endif

                            <label for="sort-select" class="text-xs font-medium text-gray-500 whitespace-nowrap">Sort by</label>
                            <select
                                id="sort-select"
                                name="sort"
                                onchange="this.form.submit()"
                                class="rounded-lg border-gray-300 py-1.5 pl-3 pr-8 text-xs font-medium text-gray-700 shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                            >
                                @foreach ($sortOptions as $sortValue => $sortLabel)
                                    <option value="{{ $sortValue }}" @selected($filters['sort'] === $sortValue)>
                                        {{ $sortLabel }}
                                    </option>
                                @endforeach
                            </select>
                            <noscript>
                                <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white">Go</button>
                            </noscript>
                        </form>
                    </div>

                    <!-- Product Grid or Empty State -->
                    @if ($listings->isEmpty())
                        <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-16 text-center shadow-sm">
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                </svg>
                            </div>
                            @if ($hasActiveFilters)
                                <h3 class="mt-4 text-lg font-semibold text-gray-900">No matching products found</h3>
                                <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">
                                    Try adjusting your search keywords, changing the category, or widening your price range.
                                </p>
                                <a
                                    href="{{ route('catalog.index') }}"
                                    class="mt-6 inline-flex items-center rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                                >
                                    Reset Filters
                                </a>
                            @else
                                <h3 class="mt-4 text-lg font-semibold text-gray-900">No products listed yet</h3>
                                <p class="mx-auto mt-1 max-w-md text-sm text-gray-500">
                                    Be the first to give a pre-owned item a second life on EverMore.
                                </p>
                                <a
                                    href="{{ route('seller.listings.create') }}"
                                    class="mt-6 inline-flex items-center rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 transition"
                                >
                                    + Sell an Item
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($listings as $listing)
                                <x-listing-card :listing="$listing" />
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
        </div>
    </div>

    <!-- Minimal Footer -->
    <footer class="mt-12 border-t border-gray-200 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between text-xs text-gray-500">
            <div class="flex items-center gap-2">
                <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-emerald-600 text-white font-bold text-xs">E</span>
                <span class="font-semibold text-gray-800">EVERMORE</span>
                <span>&mdash; Peer-to-peer secondhand marketplace for Bangladesh.</span>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('home') }}" class="hover:text-emerald-700 transition">Home</a>
                <a href="{{ route('catalog.index') }}" class="hover:text-emerald-700 transition">Catalog</a>
                <a href="{{ route('seller.listings.create') }}" class="hover:text-emerald-700 transition">Sell Item</a>
            </div>
        </div>
    </footer>
</x-app-layout>
