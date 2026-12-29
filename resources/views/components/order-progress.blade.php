@props(['order'])

{{-- Shows each step of the order and the Bangladesh time when it happened. --}}
<ol {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @foreach (\App\Models\Order::PROGRESS as $status => $column)
        @php $doneAt = $order->{$column}; @endphp
        <li class="flex items-center gap-3">
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $doneAt ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-400' }}">
                {{ $doneAt ? '✓' : $loop->iteration }}
            </span>
            <div class="flex flex-1 flex-wrap items-center justify-between gap-x-3">
                <span class="text-sm font-medium {{ $doneAt ? 'text-gray-900' : 'text-gray-400' }}">
                    {{ $status === \App\Models\Order::STATUS_PENDING ? 'Requested' : \App\Models\Order::STATUSES[$status] }}
                </span>
                @if ($doneAt)
                    <span class="text-xs text-gray-500">{{ \App\Support\LocalTime::format($doneAt) }}</span>
                @endif
            </div>
        </li>
    @endforeach

    @if ($order->isCancelled())
        <li class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
            <strong>Cancelled</strong> on {{ \App\Support\LocalTime::format($order->cancelled_at) }}.
            {{ $order->cancel_reason }}
        </li>
    @endif
</ol>
