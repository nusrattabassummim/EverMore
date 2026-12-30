{{-- F19: feedback on the buyer's order page and the seller's sale page, after completion. --}}
@can('review', $order)
    @php
        $mine = $order->reviews->firstWhere('reviewer_id', auth()->id());
        $theirs = $order->reviews->firstWhere('reviewee_id', auth()->id());
        $other = auth()->id() === $order->buyer_id ? 'seller' : 'buyer';
    @endphp
    <section class="mt-6 rounded-2xl border border-gray-200 bg-white p-6 text-sm shadow-sm">
        <h3 class="text-base font-semibold text-gray-900">Feedback</h3>

        @if ($mine)
            <p class="mt-3 text-gray-700">Your review of the {{ $other }}: <span class="text-amber-500">{{ $mine->stars() }}</span></p>
            @if ($mine->comment)
                <p class="mt-1 whitespace-pre-line text-gray-600">{{ $mine->comment }}</p>
            @endif
        @else
            <form method="POST" action="{{ route('reviews.store', $order) }}" class="mt-4 max-w-lg space-y-3">
                @csrf
                <div>
                    <label for="rating" class="block font-medium text-gray-700">How was your experience with the {{ $other }}?</label>
                    <select id="rating" name="rating" required class="mt-1.5 block w-full rounded-lg border-gray-300 text-sm">
                        <option value="">Choose a rating</option>
                        @foreach (\App\Models\Review::RATINGS as $value => $label)
                            <option value="{{ $value }}" @selected((int) old('rating') === $value)>{{ $value }} – {{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="comment" class="block font-medium text-gray-700">Comment <span class="font-normal text-gray-400">(optional, public)</span></label>
                    <textarea id="comment" name="comment" rows="3" maxlength="1000" class="mt-1.5 block w-full rounded-lg border-gray-300 text-sm">{{ old('comment') }}</textarea>
                </div>
                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 transition">Send feedback</button>
                <p class="text-xs text-gray-500">Feedback cannot be changed after it is sent.</p>
            </form>
        @endif

        @if ($theirs)
            <p class="mt-4 border-t border-gray-100 pt-4 text-gray-700">The {{ $other }}&rsquo;s review of you: <span class="text-amber-500">{{ $theirs->stars() }}</span></p>
            @if ($theirs->comment)
                <p class="mt-1 whitespace-pre-line text-gray-600">{{ $theirs->comment }}</p>
            @endif
        @endif
    </section>
@endcan
