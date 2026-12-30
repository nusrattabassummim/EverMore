<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-900 leading-tight">Report a Listing</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4">
            <form method="POST" action="{{ route('reports.store', $listing) }}" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 text-sm shadow-sm">
                @csrf
                <p class="text-gray-600">You are reporting <strong class="text-gray-900">{{ $listing->title }}</strong>. The seller will not see your name.</p>

                <div>
                    <label for="reason" class="block font-medium text-gray-700">What is wrong?</label>
                    <select id="reason" name="reason" required class="mt-1.5 block w-full rounded-lg border-gray-300 text-sm">
                        <option value="">Choose a reason</option>
                        @foreach ($reasons as $value => $label)
                            <option value="{{ $value }}" @selected(old('reason') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('reason')" class="mt-1.5" />
                </div>

                <div>
                    <label for="details" class="block font-medium text-gray-700">Details</label>
                    <textarea id="details" name="details" rows="4" maxlength="1000" placeholder="Tell the moderator what you noticed." class="mt-1.5 block w-full rounded-lg border-gray-300 text-sm">{{ old('details') }}</textarea>
                    <x-input-error :messages="$errors->get('details')" class="mt-1.5" />
                </div>

                <div class="flex items-center gap-4">
                    <button type="submit" class="rounded-lg bg-red-600 px-4 py-2.5 font-semibold text-white hover:bg-red-700 transition">Send report</button>
                    <a href="{{ route('listings.show', $listing) }}" class="font-medium text-gray-600 hover:text-gray-900">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
