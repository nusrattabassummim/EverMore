<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">Sell by Auction</h2>
                <p class="mt-0.5 text-sm text-gray-500">{{ $listing->title }}</p>
            </div>
            <a href="{{ route('seller.listings.index') }}" class="text-sm font-medium text-gray-600 hover:text-emerald-700 transition">
                &larr; Back to My Listings
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash-message />

            <form method="POST" action="{{ route('auctions.store', $listing) }}" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                @csrf
                <p class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    During the auction this item cannot be bought at a fixed price, edited or deactivated. Open purchase requests will be cancelled.
                </p>

                @include('auctions.partials.fields', ['auction' => null])

                <div class="mt-6 flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition">
                        Create auction
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
