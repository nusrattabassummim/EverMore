<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-900">Notifications</h2>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="text-sm font-medium text-emerald-700">Mark all as read</button>
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 space-y-3">
            <x-flash-message />

            @forelse ($notifications as $notification)
                <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="w-full rounded-xl border p-4 text-left text-sm {{ $notification->read_at ? 'border-gray-200 bg-white' : 'border-emerald-300 bg-emerald-50' }}">
                        <span class="block font-semibold text-gray-900">{{ $notification->data['title'] }}</span>
                        <span class="block text-gray-600">{{ $notification->data['message'] }}</span>
                        <span class="block text-xs text-gray-500">{{ \App\Support\LocalTime::format($notification->created_at) }}</span>
                    </button>
                </form>
            @empty
                <p class="text-center text-gray-500">You have no notifications yet.</p>
            @endforelse

            {{ $notifications->links() }}
        </div>
    </div>
</x-app-layout>
