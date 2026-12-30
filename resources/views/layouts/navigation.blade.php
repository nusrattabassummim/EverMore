@php
    $navSearchValue = is_string(request()->query('q')) ? trim(request()->query('q')) : '';
@endphp

<nav x-data="{ open: false }" class="bg-white border-b border-gray-200 sticky top-0 z-40">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 h-16">
            <!-- Left: Logo & Nav Links -->
            <div class="flex items-center shrink-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2 group">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-600 text-white font-bold text-lg shadow-sm group-hover:bg-emerald-700 transition">
                        E
                    </span>
                    <span class="text-lg font-bold tracking-tight text-gray-900">
                        EVER<span class="text-emerald-600">MORE</span>
                    </span>
                </a>

                <div class="hidden space-x-5 lg:ms-8 lg:flex lg:items-center">
                    <x-nav-link :href="route('catalog.index')" :active="request()->routeIs('home', 'catalog.index', 'categories.show', 'search.index')">
                        {{ __('Marketplace') }}
                    </x-nav-link>
                    @auth
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                            {{ __('Dashboard') }}
                        </x-nav-link>
                        <x-nav-link :href="route('seller.listings.index')" :active="request()->routeIs('seller.listings.index', 'seller.listings.edit')">
                            {{ __('My Listings') }}
                        </x-nav-link>
                    @endauth
                </div>
            </div>

            <!-- Center: Prominent Product Search Bar (Desktop/Tablet) -->
            <form method="GET" action="{{ route('search.index') }}" class="hidden sm:flex flex-1 max-w-md mx-2" role="search">
                @if (is_string(request()->query('category')) && request()->query('category') !== '')
                    <input type="hidden" name="category" value="{{ request()->query('category') }}" />
                @elseif (request()->route('category') instanceof \App\Models\Category)
                    <input type="hidden" name="category" value="{{ request()->route('category')->slug }}" />
                @endif
                @if (is_string(request()->query('brand')) && request()->query('brand') !== '')
                    <input type="hidden" name="brand" value="{{ request()->query('brand') }}" />
                @endif
                @if (is_string(request()->query('min_price')) && request()->query('min_price') !== '')
                    <input type="hidden" name="min_price" value="{{ request()->query('min_price') }}" />
                @endif
                @if (is_string(request()->query('max_price')) && request()->query('max_price') !== '')
                    <input type="hidden" name="max_price" value="{{ request()->query('max_price') }}" />
                @endif
                @if (is_string(request()->query('offer')) && request()->query('offer') !== '')
                    <input type="hidden" name="offer" value="{{ request()->query('offer') }}" />
                @endif
                @if (is_string(request()->query('sort')) && request()->query('sort') !== 'newest' && request()->query('sort') !== '')
                    <input type="hidden" name="sort" value="{{ request()->query('sort') }}" />
                @endif

                <div class="relative w-full">
                    <label for="nav-search-desktop" class="sr-only">Search products</label>
                    <input
                        id="nav-search-desktop"
                        type="search"
                        name="q"
                        value="{{ $navSearchValue }}"
                        maxlength="100"
                        placeholder="Search phones, laptops, books, brands..."
                        class="block w-full rounded-full border-gray-300 bg-gray-50 py-2 pl-4 pr-11 text-sm text-gray-900 placeholder-gray-500 focus:border-emerald-500 focus:bg-white focus:ring-emerald-500 transition"
                    />
                    <button
                        type="submit"
                        aria-label="Search"
                        class="absolute inset-y-1 right-1 inline-flex items-center justify-center rounded-full bg-emerald-600 px-3 text-white hover:bg-emerald-700 transition"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </button>
                </div>
            </form>

            <!-- Right Side -->
            <div class="hidden sm:flex sm:items-center sm:gap-2.5 shrink-0">
                <a
                    href="{{ route('seller.listings.create') }}"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                    </svg>
                    Sell Item
                </a>

                @auth
                    <a href="{{ route('notifications.index') }}" class="rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Alerts
                        @if ($unreadCount > 0)
                            <span class="ms-1 rounded-full bg-emerald-600 px-1.5 text-xs font-bold text-white">{{ $unreadCount }}</span>
                        @endif
                    </a>
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center px-3 py-2 border border-gray-200 text-sm leading-4 font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1 transition">
                                <div>{{ Auth::user()->name }}</div>

                                <div class="ms-1.5">
                                    <svg class="fill-current h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('dashboard')">
                                {{ __('Dashboard') }}
                            </x-dropdown-link>

                            <x-dropdown-link :href="route('seller.listings.index')">
                                {{ __('My Listings') }}
                            </x-dropdown-link>

                            <x-dropdown-link :href="route('orders.index')">
                                {{ __('My Orders') }}
                            </x-dropdown-link>

                            <x-dropdown-link :href="route('sales.index')">
                                {{ __('My Sales') }}
                            </x-dropdown-link>

                            <x-dropdown-link :href="route('watchlist.index')">
                                {{ __('My Watchlist') }}
                            </x-dropdown-link>

                            <x-dropdown-link :href="route('sellers.show', Auth::user())">
                                {{ __('Seller Profile') }}
                            </x-dropdown-link>

                            @can('moderate')
                                <x-dropdown-link :href="route('moderation.index')">
                                    {{ __('Moderation') }}
                                </x-dropdown-link>
                            @endcan

                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Profile') }}
                            </x-dropdown-link>

                            <!-- Authentication -->
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf

                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault();
                                                    this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 hover:text-gray-900 transition"
                    >
                        Log in
                    </a>
                    @if (Route::has('register'))
                        <a
                            href="{{ route('register') }}"
                            class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-100 transition"
                        >
                            Register
                        </a>
                    @endif
                @endauth
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-500 hover:text-gray-700 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 transition">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Search Bar -->
        <form method="GET" action="{{ route('search.index') }}" class="sm:hidden pb-3" role="search">
            <div class="relative w-full">
                <label for="nav-search-mobile" class="sr-only">Search products</label>
                <input
                    id="nav-search-mobile"
                    type="search"
                    name="q"
                    value="{{ $navSearchValue }}"
                    maxlength="100"
                    placeholder="Search EverMore..."
                    class="block w-full rounded-full border-gray-300 bg-gray-50 py-2 pl-4 pr-11 text-sm text-gray-900 placeholder-gray-500 focus:border-emerald-500 focus:bg-white focus:ring-emerald-500"
                />
                <button
                    type="submit"
                    aria-label="Search"
                    class="absolute inset-y-1 right-1 inline-flex items-center justify-center rounded-full bg-emerald-600 px-3 text-white hover:bg-emerald-700 transition"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </button>
            </div>
        </form>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden border-t border-gray-200 bg-white">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('catalog.index')" :active="request()->routeIs('home', 'catalog.index', 'categories.show', 'search.index')">
                {{ __('Marketplace') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('seller.listings.create')" :active="request()->routeIs('seller.listings.create')">
                {{ __('Sell Item') }}
            </x-responsive-nav-link>
            @auth
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    {{ __('Dashboard') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('seller.listings.index')" :active="request()->routeIs('seller.listings.index', 'seller.listings.edit')">
                    {{ __('My Listings') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('orders.index')" :active="request()->routeIs('orders.*')">
                    {{ __('My Orders') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('sales.index')" :active="request()->routeIs('sales.*')">
                    {{ __('My Sales') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('watchlist.index')" :active="request()->routeIs('watchlist.*')">
                    {{ __('My Watchlist') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('sellers.show', Auth::user())" :active="request()->routeIs('sellers.*')">
                    {{ __('Seller Profile') }}
                </x-responsive-nav-link>
                @can('moderate')
                    <x-responsive-nav-link :href="route('moderation.index')" :active="request()->routeIs('moderation.*')">
                        {{ __('Moderation') }}
                    </x-responsive-nav-link>
                @endcan
                <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                    {{ __('Notifications') }} ({{ $unreadCount }})
                </x-responsive-nav-link>
            @endauth
        </div>

        @auth
            <div class="pt-4 pb-2 border-t border-gray-200">
                <div class="px-4">
                    <div class="font-medium text-base text-gray-900">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                </div>

                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('profile.edit')">
                        {{ __('Profile') }}
                    </x-responsive-nav-link>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <x-responsive-nav-link :href="route('logout')"
                                onclick="event.preventDefault();
                                            this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-responsive-nav-link>
                    </form>
                </div>
            </div>
        @else
            <div class="pt-2 pb-3 border-t border-gray-200 space-y-1">
                <x-responsive-nav-link :href="route('login')">
                    {{ __('Log in') }}
                </x-responsive-nav-link>
                @if (Route::has('register'))
                    <x-responsive-nav-link :href="route('register')">
                        {{ __('Register') }}
                    </x-responsive-nav-link>
                @endif
            </div>
        @endauth
    </div>
</nav>
