<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-900 leading-tight">Moderation Dashboard</h2>
            <div class="flex gap-2 text-sm font-semibold">
                <a href="{{ route('moderation.index') }}" class="rounded-full px-3.5 py-1.5 {{ $showClosed ? 'bg-gray-100 text-gray-700' : 'bg-emerald-600 text-white' }}">Open ({{ $openCount }})</a>
                <a href="{{ route('moderation.index', ['show' => 'closed']) }}" class="rounded-full px-3.5 py-1.5 {{ $showClosed ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-700' }}">Closed</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <x-flash-message />

            <section class="space-y-4">
                @forelse ($reports as $report)
                    <article class="rounded-2xl border border-gray-200 bg-white p-5 text-sm shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs text-gray-500">Report #{{ $report->id }} · {{ \App\Support\LocalTime::format($report->created_at) }} · by {{ $report->reporter?->name ?? 'a deleted account' }}</p>
                                <h3 class="mt-1 text-base font-semibold text-gray-900">
                                    <a href="{{ route('listings.show', $report->listing) }}" class="hover:text-emerald-700">{{ $report->listing->title }}</a>
                                </h3>
                                <p class="text-gray-600">Seller: {{ $report->listing->seller->name }} · {{ $report->listing->formattedPrice() }} · {{ $report->listing->statusLabel() }}</p>
                            </div>
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">{{ $report->reasonLabel() }}</span>
                        </div>

                        @if ($report->details)
                            <p class="mt-3 whitespace-pre-line rounded-xl bg-gray-50 p-3 text-gray-700">{{ $report->details }}</p>
                        @endif

                        @if ($report->isOpen())
                            <form method="POST" action="{{ route('moderation.decide', $report) }}" class="mt-4 grid gap-3 sm:grid-cols-[14rem_1fr_auto]">
                                @csrf
                                @method('PATCH')
                                <select name="action" required aria-label="Decision" class="rounded-lg border-gray-300 text-sm">
                                    <option value="">Choose a decision</option>
                                    @foreach ($decisions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <input name="note" maxlength="500" placeholder="Reason (sent to the seller for a warning or removal)" aria-label="Reason" class="rounded-lg border-gray-300 text-sm">
                                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 font-semibold text-white hover:bg-emerald-700 transition">Save decision</button>
                            </form>
                        @else
                            <p class="mt-3 text-gray-600">Result: <strong>{{ ucfirst($report->status) }}</strong></p>
                        @endif
                    </article>
                @empty
                    <p class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center text-sm text-gray-500">{{ $showClosed ? 'No closed reports yet.' : 'There are no open reports.' }}</p>
                @endforelse

                {{ $reports->links() }}
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-6 text-sm shadow-sm">
                <h2 class="text-base font-semibold text-gray-900">Recent moderation actions</h2>
                @forelse ($actions as $action)
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-3">
                        <div class="min-w-0">
                            <p class="text-gray-900"><strong>{{ $action->label() }}</strong> · {{ $action->listing->title }}</p>
                            <p class="text-xs text-gray-500">{{ $action->moderator?->name ?? 'A deleted account' }} · {{ \App\Support\LocalTime::format($action->created_at) }}@if ($action->note) · {{ $action->note }}@endif</p>
                        </div>
                        @if ($action->action === \App\Models\ModerationAction::REMOVE && $action->listing->isRemoved())
                            <form method="POST" action="{{ route('moderation.restore', $action->listing) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">Restore listing</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="mt-2 text-gray-500">No actions recorded yet.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-app-layout>
