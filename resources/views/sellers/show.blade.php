<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-900 leading-tight">Seller Profile</h2>
            @if (auth()->id() === $seller->id)
                <a href="{{ route('sellers.edit') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">Edit seller profile</a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-flash-message />

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <h1 class="text-2xl font-bold text-gray-900">{{ $seller->name }}</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Member since {{ $seller->created_at->format('F Y') }}@if ($seller->sellerProfile?->location) · {{ $seller->sellerProfile->location }}@endif
                </p>
                <p class="mt-4 whitespace-pre-line text-sm text-gray-700">{{ $seller->sellerProfile?->bio ?: 'This seller has not written an introduction yet.' }}</p>

                <dl class="mt-6 grid grid-cols-2 gap-4 border-t border-gray-100 pt-5 lg:grid-cols-4">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Active listings</dt>
                        <dd class="mt-1 text-2xl font-bold text-gray-900">{{ $listings->total() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Completed sales</dt>
                        <dd class="mt-1 text-2xl font-bold text-emerald-700">{{ $completedCount }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Seller rating</dt>
                        <dd class="mt-1 text-2xl font-bold text-amber-600">{{ $rating ? "★ {$rating}" : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Feedback</dt>
                        <dd class="mt-1"><a href="{{ route('reviews.index', $seller) }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">Read all feedback ({{ $reviewCount }})</a></dd>
                    </div>
                </dl>
            </section>

            <section>
                <h2 class="mb-4 text-lg font-semibold text-gray-900">Active listings</h2>
                @if ($listings->isEmpty())
                    <p class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-10 text-center text-sm text-gray-500">This seller has nothing on sale right now.</p>
                @else
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($listings as $listing)
                            <x-listing-card :listing="$listing" />
                        @endforeach
                    </div>
                    <div class="mt-6">{{ $listings->links() }}</div>
                @endif
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-semibold text-gray-900">Recent completed sales</h2>
                @forelse ($recentSales as $sale)
                    <p class="mt-3 flex justify-between gap-4 border-t border-gray-100 pt-3 text-sm">
                        <span class="min-w-0 truncate font-medium text-gray-900">{{ $sale->item_title }}</span>
                        <span class="shrink-0 text-gray-500">{{ $sale->handed_over_at?->format('M Y') }}</span>
                    </p>
                @empty
                    <p class="mt-2 text-sm text-gray-500">No completed sales yet.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-app-layout>
