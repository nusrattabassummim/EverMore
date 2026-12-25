<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-900 leading-tight">
                    Edit Listing
                </h2>
                <p class="mt-0.5 text-sm text-gray-500">Update details, condition disclosure, or product images.</p>
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('listings.show', $listing) }}" class="text-sm font-medium text-emerald-700 hover:text-emerald-800 transition">
                    View Detail Page
                </a>
                <a href="{{ route('seller.listings.index') }}" class="text-sm font-medium text-gray-600 hover:text-emerald-700 transition">
                    &larr; Back to My Listings
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-flash-message />

            <!-- Status & Quick Actions Bar -->
            <div class="flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="text-sm font-medium text-gray-600">Availability:</span>
                    <span class="inline-flex items-center rounded-full px-3 py-0.5 text-xs font-semibold {{ $listing->isActive() ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' }}">
                        {{ $listing->statusLabel() }}
                    </span>
                </div>

                @if ($listing->canToggleStatus())
                    <form
                        method="POST"
                        action="{{ route('seller.listings.toggle-status', $listing) }}"
                        onsubmit="return confirm('{{ $listing->isActive() ? 'Deactivate this listing? It will be hidden from public view.' : 'Reactivate this listing? It will be visible publicly again.' }}');"
                    >
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-lg px-4 py-2 text-xs font-semibold transition {{ $listing->isActive() ? 'border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'bg-emerald-600 text-white hover:bg-emerald-700' }}"
                        >
                            {{ $listing->isActive() ? 'Deactivate Listing' : 'Reactivate Listing' }}
                        </button>
                    </form>
                @endif
            </div>

            <!-- Main Edit Form -->
            <form
                method="POST"
                action="{{ route('seller.listings.update', $listing) }}"
                enctype="multipart/form-data"
                class="space-y-6"
            >
                @csrf
                @method('PUT')

                @include('seller.listings.partials.form', ['listing' => $listing])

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
                        Save Changes
                    </button>
                </div>
            </form>

            <!-- Existing Images (separate DELETE forms so forms are never nested) -->
            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <div class="border-b border-gray-100 pb-4">
                    <h3 class="text-base font-semibold text-gray-900">
                        Current Images ({{ $listing->images->count() }} / {{ \App\Models\Listing::MAX_IMAGES }})
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">Remove individual images you no longer want displayed.</p>
                </div>

                @if ($listing->images->isEmpty())
                    <p class="mt-4 text-sm text-gray-500">No images uploaded for this listing yet.</p>
                @else
                    <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                        @foreach ($listing->images as $image)
                            <div class="overflow-hidden rounded-xl border border-gray-200 bg-gray-50">
                                <div class="aspect-square bg-gray-100">
                                    <img
                                        src="{{ asset('storage/'.$image->image_path) }}"
                                        alt="Product image {{ $loop->iteration }}"
                                        class="h-full w-full object-cover"
                                    />
                                </div>
                                <div class="p-2">
                                    <form
                                        method="POST"
                                        action="{{ route('seller.listings.images.destroy', [$listing, $image]) }}"
                                        onsubmit="return confirm('Remove this image permanently?');"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="w-full rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 transition"
                                        >
                                            Remove
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
