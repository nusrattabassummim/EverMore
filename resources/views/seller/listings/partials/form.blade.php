@php
    $isEdit = isset($listing) && $listing->exists;
    $existingImageCount = $isEdit ? $listing->images->count() : 0;
    $remainingSlots = max(0, \App\Models\Listing::MAX_IMAGES - $existingImageCount);
@endphp

<!-- Section 1: Basic Product Information -->
<section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="border-b border-gray-100 pb-4">
        <h3 class="text-base font-semibold text-gray-900">Product Information</h3>
        <p class="mt-1 text-sm text-gray-500">Provide clear and accurate details so buyers know exactly what you are selling.</p>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
        <!-- Title -->
        <div class="sm:col-span-2">
            <label for="title" class="block text-sm font-medium text-gray-700">
                Product Title <span class="text-red-500">*</span>
            </label>
            <input
                type="text"
                id="title"
                name="title"
                value="{{ old('title', $isEdit ? $listing->title : '') }}"
                required
                maxlength="255"
                placeholder="e.g., Samsung Galaxy A52 128GB (Black)"
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            />
            <x-input-error :messages="$errors->get('title')" class="mt-1.5" />
        </div>

        <!-- Category -->
        <div>
            <label for="category_id" class="block text-sm font-medium text-gray-700">
                Category <span class="text-red-500">*</span>
            </label>
            <select
                id="category_id"
                name="category_id"
                required
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            >
                <option value="">Select a category</option>
                @foreach ($categories as $category)
                    <option
                        value="{{ $category->id }}"
                        @selected((string) old('category_id', $isEdit ? $listing->category_id : '') === (string) $category->id)
                    >
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('category_id')" class="mt-1.5" />
        </div>

        <!-- Brand -->
        <div>
            <label for="brand" class="block text-sm font-medium text-gray-700">
                Brand <span class="text-gray-400 font-normal">(optional)</span>
            </label>
            <input
                type="text"
                id="brand"
                name="brand"
                value="{{ old('brand', $isEdit ? $listing->brand : '') }}"
                maxlength="100"
                placeholder="e.g., Samsung, Apple, Walton"
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            />
            <x-input-error :messages="$errors->get('brand')" class="mt-1.5" />
        </div>

        <!-- Price -->
        @php $priceValue = old('price', $isEdit ? $listing->price : ''); @endphp
        <div
            class="sm:col-span-2 sm:max-w-xs"
            x-data="{ price: @js((string) $priceValue), free: @js(is_numeric($priceValue) && (float) $priceValue === 0.0) }"
        >
            <label for="price" class="block text-sm font-medium text-gray-700">
                Asking Price (BDT) <span class="text-red-500">*</span>
            </label>
            <div class="relative mt-1.5">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-semibold text-gray-500">৳</span>
                <input
                    type="number"
                    id="price"
                    name="price"
                    value="{{ $priceValue }}"
                    x-model="price"
                    :readonly="free"
                    :class="free && 'bg-gray-100 text-gray-500'"
                    required
                    min="0"
                    max="9999999999.99"
                    step="0.01"
                    placeholder="0.00"
                    class="block w-full rounded-lg border-gray-300 pl-8 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
                />
            </div>
            <label class="mt-2 flex items-center gap-2 text-sm text-gray-700">
                <input
                    type="checkbox"
                    x-model="free"
                    @change="price = free ? '0' : ''"
                    class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                />
                Give this item away for free
            </label>
            <p class="mt-1 text-xs text-gray-500">
                Enter 0 to list this item for free. Items up to ৳ {{ \App\Models\Listing::LOW_COST_MAX }} are shown as low-cost. Maximum 2 decimal places.
            </p>
            <x-input-error :messages="$errors->get('price')" class="mt-1.5" />
        </div>

        <!-- Description -->
        <div class="sm:col-span-2">
            <label for="description" class="block text-sm font-medium text-gray-700">
                Description <span class="text-red-500">*</span>
            </label>
            <textarea
                id="description"
                name="description"
                rows="4"
                required
                maxlength="5000"
                placeholder="Describe the item, what is included (box, charger, accessories), and reason for selling."
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            >{{ old('description', $isEdit ? $listing->description : '') }}</textarea>
            <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
        </div>
    </div>
</section>

<!-- Section 2: Product Condition & Functionality Disclosure (F3) -->
<section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="border-b border-gray-100 pb-4">
        <div class="flex items-center gap-2">
            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">✓</span>
            <h3 class="text-base font-semibold text-gray-900">Condition &amp; Functionality Disclosure</h3>
        </div>
        <p class="mt-1 text-sm text-gray-500">Honest disclosure builds buyer trust and helps prevent misunderstandings.</p>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
        <!-- Condition -->
        <div>
            <label for="condition" class="block text-sm font-medium text-gray-700">
                Overall Condition <span class="text-red-500">*</span>
            </label>
            <select
                id="condition"
                name="condition"
                required
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            >
                <option value="">Select condition</option>
                @foreach ($conditions as $value => $label)
                    <option
                        value="{{ $value }}"
                        @selected(old('condition', $isEdit ? $listing->condition : '') === $value)
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <ul class="mt-2 space-y-1 text-xs text-gray-500">
                @foreach ($conditionDescriptions as $value => $desc)
                    <li><span class="font-medium text-gray-700">{{ $conditions[$value] }}:</span> {{ $desc }}</li>
                @endforeach
            </ul>
            <x-input-error :messages="$errors->get('condition')" class="mt-1.5" />
        </div>

        <!-- Functionality -->
        <div>
            <label for="functionality" class="block text-sm font-medium text-gray-700">
                Functionality Status <span class="text-red-500">*</span>
            </label>
            <select
                id="functionality"
                name="functionality"
                required
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            >
                <option value="">Select functionality</option>
                @foreach ($functionalityOptions as $value => $label)
                    <option
                        value="{{ $value }}"
                        @selected(old('functionality', $isEdit ? $listing->functionality : '') === $value)
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <ul class="mt-2 space-y-1 text-xs text-gray-500">
                @foreach ($functionalityDescriptions as $value => $desc)
                    <li><span class="font-medium text-gray-700">{{ $functionalityOptions[$value] }}:</span> {{ $desc }}</li>
                @endforeach
            </ul>
            <x-input-error :messages="$errors->get('functionality')" class="mt-1.5" />
        </div>

        <!-- Visible Wear -->
        <div class="sm:col-span-2">
            <label for="visible_wear" class="block text-sm font-medium text-gray-700">
                Visible Wear <span class="text-gray-400 font-normal">(optional)</span>
            </label>
            <textarea
                id="visible_wear"
                name="visible_wear"
                rows="2"
                maxlength="2000"
                placeholder="e.g., Minor scratches on the back panel, light fading on corners."
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            >{{ old('visible_wear', $isEdit ? $listing->visible_wear : '') }}</textarea>
            <x-input-error :messages="$errors->get('visible_wear')" class="mt-1.5" />
        </div>

        <!-- Defects -->
        <div class="sm:col-span-2">
            <label for="defects" class="block text-sm font-medium text-gray-700">
                Known Defects or Issues <span class="text-gray-400 font-normal">(optional)</span>
            </label>
            <textarea
                id="defects"
                name="defects"
                rows="2"
                maxlength="2000"
                placeholder="e.g., Battery drains faster than new, volume down button feels stiff, or write 'None'."
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            >{{ old('defects', $isEdit ? $listing->defects : '') }}</textarea>
            <x-input-error :messages="$errors->get('defects')" class="mt-1.5" />
        </div>

        <!-- Maintenance History -->
        <div class="sm:col-span-2">
            <label for="maintenance_history" class="block text-sm font-medium text-gray-700">
                Maintenance &amp; Repair History <span class="text-gray-400 font-normal">(optional)</span>
            </label>
            <textarea
                id="maintenance_history"
                name="maintenance_history"
                rows="2"
                maxlength="2000"
                placeholder="e.g., Battery replaced at authorized service center in Jan 2026; never water-damaged."
                class="mt-1.5 block w-full rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:text-sm"
            >{{ old('maintenance_history', $isEdit ? $listing->maintenance_history : '') }}</textarea>
            <x-input-error :messages="$errors->get('maintenance_history')" class="mt-1.5" />
        </div>
    </div>
</section>

<!-- Section 3: Product Images Upload & Preview -->
<section
    class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm"
    x-data="{
        previews: [],
        maxAllowed: {{ $remainingSlots }},
        handleFiles(event) {
            this.previews.forEach(p => URL.revokeObjectURL(p.url));
            this.previews = [];
            const files = Array.from(event.target.files || []);
            files.forEach(file => {
                if (file.type.startsWith('image/')) {
                    this.previews.push({
                        name: file.name,
                        size: (file.size / 1024 / 1024).toFixed(2) + ' MB',
                        url: URL.createObjectURL(file)
                    });
                }
            });
        }
    }"
>
    <div class="border-b border-gray-100 pb-4">
        <h3 class="text-base font-semibold text-gray-900">
            {{ $isEdit ? 'Add More Product Images' : 'Product Images' }}
        </h3>
        <p class="mt-1 text-sm text-gray-500">
            JPEG, JPG, PNG, or WebP. Max 4 MB per image. Up to {{ \App\Models\Listing::MAX_IMAGES }} images total per listing.
            @if ($isEdit)
                <span class="font-medium text-emerald-700">({{ $remainingSlots }} slot(s) remaining)</span>
            @endif
        </p>
    </div>

    <div class="mt-5">
        @if ($isEdit && $remainingSlots === 0)
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                You have reached the maximum of {{ \App\Models\Listing::MAX_IMAGES }} images. Remove an existing image below to upload a new one.
            </div>
        @else
            <label
                for="images"
                class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 px-6 py-8 text-center transition hover:border-emerald-400 hover:bg-emerald-50/40"
            >
                <svg class="h-10 w-10 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                </svg>
                <span class="mt-2 text-sm font-semibold text-gray-800">Click to select product photos</span>
                <span class="mt-1 text-xs text-gray-500">You can select multiple files at once (up to {{ $remainingSlots }})</span>
                <input
                    id="images"
                    name="images[]"
                    type="file"
                    multiple
                    accept="image/jpeg,image/png,image/webp"
                    @change="handleFiles($event)"
                    class="sr-only"
                />
            </label>
        @endif

        <x-input-error :messages="$errors->get('images')" class="mt-2" />
        @foreach ($errors->get('images.*') as $imageErrors)
            <x-input-error :messages="$imageErrors" class="mt-1" />
        @endforeach

        <!-- Client-side Preview Grid -->
        <template x-if="previews.length > 0">
            <div class="mt-5">
                <p class="mb-2 text-xs font-medium text-gray-600">
                    Selected to upload (<span x-text="previews.length"></span>)
                    <template x-if="previews.length > maxAllowed">
                        <span class="text-red-600 font-semibold"> — exceeds remaining slots (<span x-text="maxAllowed"></span>)!</span>
                    </template>
                </p>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-6">
                    <template x-for="(preview, index) in previews" :key="index">
                        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                            <div class="aspect-square bg-gray-100">
                                <img :src="preview.url" :alt="preview.name" class="h-full w-full object-cover" />
                            </div>
                            <div class="p-1.5">
                                <p class="truncate text-[11px] font-medium text-gray-700" x-text="preview.name"></p>
                                <p class="text-[10px] text-gray-400" x-text="preview.size"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</section>
