<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">
                    Create New Listing
                </h2>
                <p class="mt-0.5 text-sm text-gray-500">Post a secondhand product with honest condition disclosure.</p>
            </div>
            <a href="{{ route('seller.listings.index') }}" class="text-sm font-medium text-gray-600 hover:text-emerald-700 transition">
                &larr; Back to My Listings
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash-message />

            <form
                method="POST"
                action="{{ route('seller.listings.store') }}"
                enctype="multipart/form-data"
                class="space-y-6"
            >
                @csrf

                @include('seller.listings.partials.form')

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('seller.listings.index') }}"
                        class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition"
                    >
                        Cancel
                    </a>
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition"
                    >
                        Publish Listing
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
