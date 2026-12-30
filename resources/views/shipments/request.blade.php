<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-900">Request courier · Order #{{ $order->id }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4">
            <x-flash-message />

            <div class="mb-4 rounded-2xl border border-gray-200 bg-white p-6 text-sm">
                <p class="font-semibold text-gray-900">Deliver to</p>
                <p class="mt-1 text-gray-700">{{ $order->delivery_name }} · {{ $order->delivery_phone }}</p>
                <p class="text-gray-700">{{ $order->delivery_address }}</p>
            </div>

            <form method="POST" action="{{ route('shipments.store', $order) }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-6">
                @csrf
                <label class="block text-sm font-medium text-gray-700">Courier
                    <select name="courier_provider_id" class="mt-1 block w-full rounded-lg border-gray-300">
                        @foreach ($providers as $provider)
                            <option value="{{ $provider->id }}" @selected(old('courier_provider_id') == $provider->id)>{{ $provider->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-medium text-gray-700">Tracking reference (only for “Other courier”)
                    <input name="provider_reference" value="{{ old('provider_reference') }}" maxlength="100" class="mt-1 block w-full rounded-lg border-gray-300">
                </label>
                <label class="block text-sm font-medium text-gray-700">Your pickup phone
                    <input name="pickup_phone" value="{{ old('pickup_phone') }}" placeholder="01XXXXXXXXX" required class="mt-1 block w-full rounded-lg border-gray-300">
                </label>
                <label class="block text-sm font-medium text-gray-700">Pickup address
                    <textarea name="pickup_address" required maxlength="500" rows="3" class="mt-1 block w-full rounded-lg border-gray-300">{{ old('pickup_address') }}</textarea>
                </label>
                <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Request pickup</button>
            </form>
        </div>
    </div>
</x-app-layout>
