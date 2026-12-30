@php
    $shown = max(3, collect(old('items', []))->keys()->map(fn ($k) => $k + 1)->max() ?? 0);
    $field = 'block w-full rounded-lg border-gray-300 text-sm';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-900">Bulk listing · Household declutter</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4">
            <x-flash-message />

            @if ($batches->isNotEmpty())
                <div class="mb-6 rounded-2xl border border-gray-200 bg-white p-4 text-sm">
                    <p class="font-semibold text-gray-900">Your earlier batches</p>
                    @foreach ($batches as $batch)
                        <a href="{{ route('bulk.show', $batch) }}" class="block text-emerald-700">{{ $batch->title }} ({{ $batch->listings_count }})</a>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('bulk.store') }}" enctype="multipart/form-data" x-data="{ rows: {{ $shown }} }" class="space-y-4">
                @csrf
                <input name="title" value="{{ old('title') }}" required maxlength="100" placeholder="Batch name, e.g. Moving house" aria-label="Batch name" class="{{ $field }}">
                <p class="text-xs text-gray-500">Fill one box per item; empty boxes are ignored. Add one photo here and more later with Edit. Keep the photos small (under 8 MB in total on a default PHP setup). If there is an error, choose the photos again.</p>

                @for ($i = 0; $i < \App\Models\ListingBatch::MAX_ITEMS; $i++)
                    <fieldset x-show="rows > {{ $i }}" @if ($i >= $shown) x-cloak style="display: none" @endif class="grid gap-3 rounded-2xl border border-gray-200 bg-white p-4 sm:grid-cols-2">
                        <legend class="px-1 text-sm font-semibold text-gray-700">Item {{ $i + 1 }}</legend>
                        <input name="items[{{ $i }}][title]" value="{{ old("items.$i.title") }}" placeholder="Title" aria-label="Title" maxlength="255" class="{{ $field }}">
                        <input name="items[{{ $i }}][price]" value="{{ old("items.$i.price") }}" type="number" min="0" step="0.01" placeholder="Price (৳)" aria-label="Price" class="{{ $field }}">
                        <select name="items[{{ $i }}][category_id]" aria-label="Category" class="{{ $field }}">
                            <option value="">Category…</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old("items.$i.category_id") == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <input name="items[{{ $i }}][brand]" value="{{ old("items.$i.brand") }}" placeholder="Brand (optional)" aria-label="Brand" maxlength="100" class="{{ $field }}">
                        <select name="items[{{ $i }}][condition]" aria-label="Condition" class="{{ $field }}">
                            <option value="">Condition…</option>
                            @foreach ($conditions as $value => $label)
                                <option value="{{ $value }}" @selected(old("items.$i.condition") === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="items[{{ $i }}][functionality]" aria-label="Functionality" class="{{ $field }}">
                            <option value="">Functionality…</option>
                            @foreach ($functionalityOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old("items.$i.functionality") === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <textarea name="items[{{ $i }}][description]" rows="2" maxlength="5000" placeholder="Description" aria-label="Description" class="{{ $field }} sm:col-span-2">{{ old("items.$i.description") }}</textarea>
                        <input name="items[{{ $i }}][defects]" value="{{ old("items.$i.defects") }}" placeholder="Defects (optional)" aria-label="Defects" maxlength="2000" class="{{ $field }}">
                        <input name="items[{{ $i }}][photo]" type="file" accept="image/jpeg,image/png,image/webp" aria-label="Photo" class="text-sm">
                    </fieldset>
                @endfor

                <button type="button" x-on:click="rows++" x-show="rows < {{ \App\Models\ListingBatch::MAX_ITEMS }}" class="text-sm font-semibold text-emerald-700">+ Add another item</button>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" name="publish" value="0" class="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700">Save as hidden drafts</button>
                    <button type="submit" name="publish" value="1" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white">Publish all</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
