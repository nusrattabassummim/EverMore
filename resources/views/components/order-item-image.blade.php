@props(['order'])

@php
    $coverImage = $order->listing->images->first();
@endphp

<div {{ $attributes->merge(['class' => 'flex shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gray-100']) }}>
    @if ($coverImage)
        <img src="{{ asset('storage/'.$coverImage->image_path) }}" alt="{{ $order->item_title }}" class="h-full w-full object-cover" />
    @else
        <span class="text-xs font-medium text-gray-400">No photo</span>
    @endif
</div>
