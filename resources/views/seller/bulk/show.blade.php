<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-900">{{ $batch->title }}</h2>
            <a href="{{ route('bulk.create') }}" class="text-sm font-medium text-emerald-700">New batch</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4">
            <x-flash-message />

            <div class="mb-4 flex gap-3">
                @foreach ([1 => 'Publish all drafts', 0 => 'Hide all'] as $value => $label)
                    <form method="POST" action="{{ route('bulk.visibility', $batch) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="publish" value="{{ $value }}">
                        <button type="submit" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700">{{ $label }}</button>
                    </form>
                @endforeach
            </div>

            <ul class="divide-y divide-gray-100 rounded-2xl border border-gray-200 bg-white">
                @foreach ($batch->listings as $listing)
                    <li class="flex flex-wrap items-center justify-between gap-3 p-4 text-sm">
                        <a href="{{ route('listings.show', $listing) }}" class="font-semibold text-gray-900">{{ $listing->title }}</a>
                        <span class="text-gray-600">{{ $listing->formattedPrice() }} · {{ $listing->statusLabel() }}</span>
                        @can('update', $listing)
                            <a href="{{ route('seller.listings.edit', $listing) }}" class="font-semibold text-emerald-700">Edit</a>
                        @endcan
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-app-layout>
