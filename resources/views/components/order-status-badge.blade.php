@props(['order'])

@php
    $colours = match ($order->status) {
        \App\Models\Order::STATUS_PENDING => 'bg-amber-100 text-amber-800',
        \App\Models\Order::STATUS_CANCELLED => 'bg-gray-200 text-gray-700',
        \App\Models\Order::STATUS_HANDED_OVER => 'bg-emerald-600 text-white',
        default => 'bg-emerald-100 text-emerald-800',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold '.$colours]) }}>
    {{ $order->statusLabel() }}
</span>
