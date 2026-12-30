<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-900 leading-tight">Feedback for {{ $person->name }}</h2>
            <a href="{{ route('sellers.show', $person) }}" class="text-sm font-medium text-gray-600 hover:text-emerald-700">&larr; Seller profile</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 space-y-4">
            @forelse ($reviews as $review)
                <article class="rounded-2xl border border-gray-200 bg-white p-5 text-sm shadow-sm">
                    <p class="text-lg text-amber-500" aria-label="{{ $review->rating }} out of 5">{{ $review->stars() }}</p>
                    @if ($review->comment)
                        <p class="mt-2 whitespace-pre-line text-gray-800">{{ $review->comment }}</p>
                    @endif
                    <p class="mt-3 text-xs text-gray-500">
                        {{ $review->isFromBuyer() ? 'Buyer' : 'Seller' }} {{ $review->reviewer->maskedName() }}
                        · {{ $review->order->item_title }} · {{ $review->created_at->format('M Y') }}
                    </p>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center text-sm text-gray-500">No feedback yet.</p>
            @endforelse

            {{ $reviews->links() }}
        </div>
    </div>
</x-app-layout>
