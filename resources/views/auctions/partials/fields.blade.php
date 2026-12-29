{{-- Shared by the create and edit pages. $auction is null when creating. --}}
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div>
        <label for="starting_price" class="block text-sm font-medium text-gray-700">
            Starting bid (BDT) <span class="text-red-500">*</span>
        </label>
        <input
            type="number"
            id="starting_price"
            name="starting_price"
            value="{{ old('starting_price', $auction?->starting_price ?? $listing->price) }}"
            required
            min="1"
            max="9999999999.99"
            step="0.01"
            class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
        />
        <p class="mt-1 text-xs text-gray-500">The first bid must be at least this amount.</p>
        <x-input-error :messages="$errors->get('starting_price')" class="mt-1.5" />
    </div>

    <div>
        <label for="min_increment" class="block text-sm font-medium text-gray-700">
            Minimum increase (BDT) <span class="text-red-500">*</span>
        </label>
        <input
            type="number"
            id="min_increment"
            name="min_increment"
            value="{{ old('min_increment', $auction?->min_increment) }}"
            required
            min="1"
            max="9999999999.99"
            step="0.01"
            placeholder="e.g., 100"
            class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
        />
        <p class="mt-1 text-xs text-gray-500">Each new bid must be higher by at least this amount.</p>
        <x-input-error :messages="$errors->get('min_increment')" class="mt-1.5" />
    </div>

    @if ($auction?->hasStarted())
        <div>
            <p class="block text-sm font-medium text-gray-700">Start time</p>
            <p class="mt-3 text-sm text-gray-900">{{ \App\Support\LocalTime::format($auction->starts_at) }} (already started)</p>
        </div>
    @else
        <div>
            <label for="starts_at" class="block text-sm font-medium text-gray-700">
                Start time <span class="text-gray-400 font-normal">(optional)</span>
            </label>
            <input
                type="datetime-local"
                id="starts_at"
                name="starts_at"
                value="{{ old('starts_at', \App\Support\LocalTime::toInput($auction?->starts_at)) }}"
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            />
            <p class="mt-1 text-xs text-gray-500">Bangladesh time. {{ $auction ? 'Leave as it is to keep the saved time.' : 'Leave empty to start now.' }}</p>
            <x-input-error :messages="$errors->get('starts_at')" class="mt-1.5" />
        </div>
    @endif

    <div>
        <label for="ends_at" class="block text-sm font-medium text-gray-700">
            End time <span class="text-red-500">*</span>
        </label>
        <input
            type="datetime-local"
            id="ends_at"
            name="ends_at"
            value="{{ old('ends_at', \App\Support\LocalTime::toInput($auction?->ends_at)) }}"
            required
            class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
        />
        <p class="mt-1 text-xs text-gray-500">
            Bangladesh time. Minimum {{ \App\Models\Auction::MIN_DURATION_MINUTES }} minutes, maximum {{ \App\Models\Auction::MAX_DURATION_DAYS }} days.
        </p>
        <x-input-error :messages="$errors->get('ends_at')" class="mt-1.5" />
    </div>
</div>
