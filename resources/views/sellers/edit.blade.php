<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-900 leading-tight">Edit Seller Profile</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4">
            <form method="POST" action="{{ route('sellers.update') }}" class="space-y-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                @csrf
                @method('PUT')
                <p class="text-sm text-gray-500">This is public. Do not write your phone number or home address here.</p>

                <div>
                    <label for="location" class="block text-sm font-medium text-gray-700">Area <span class="font-normal text-gray-400">(optional)</span></label>
                    <input id="location" name="location" value="{{ old('location', $profile?->location) }}" maxlength="100" placeholder="e.g., Mirpur, Dhaka" class="mt-1.5 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                    <x-input-error :messages="$errors->get('location')" class="mt-1.5" />
                </div>

                <div>
                    <label for="bio" class="block text-sm font-medium text-gray-700">About you <span class="font-normal text-gray-400">(optional)</span></label>
                    <textarea id="bio" name="bio" rows="5" maxlength="1000" placeholder="What do you usually sell?" class="mt-1.5 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('bio', $profile?->bio) }}</textarea>
                    <x-input-error :messages="$errors->get('bio')" class="mt-1.5" />
                </div>

                <div class="flex items-center gap-4">
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">Save profile</button>
                    <a href="{{ route('sellers.show', auth()->user()) }}" class="text-sm font-medium text-gray-600 hover:text-emerald-700">View public profile</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
