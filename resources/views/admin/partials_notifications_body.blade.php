<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('notifications.index') }}" class="shadcn-badge {{ ! $onlyUnread ? 'bg-[#00A859] text-white' : 'bg-white border border-slate-200 text-slate-700' }}">
                All Notifications
            </a>
            <a href="{{ route('notifications.index', ['unread' => 1]) }}" class="shadcn-badge {{ $onlyUnread ? 'bg-[#00A859] text-white' : 'bg-white border border-slate-200 text-slate-700' }}">
                Unread ({{ $unreadCount }})
            </a>
        </div>

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read_all') }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="shadcn-btn shadcn-btn-secondary text-xs">Mark All Read</button>
            </form>
        @endif
    </div>

    <div class="shadcn-card divide-y divide-slate-100 overflow-hidden">
        @forelse ($notifications as $notification)
            @php
                $isUnread = $notification->read_at === null;
                $data = $notification->data ?? [];
            @endphp
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-5 py-4 {{ $isUnread ? 'bg-emerald-50/40' : 'bg-white' }}">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        @if ($isUnread)
                            <span class="h-2 w-2 rounded-full bg-[#00A859] shrink-0"></span>
                        @endif
                        <span class="font-semibold text-sm text-[#191C1E]">{{ $data['title'] ?? 'Platform Notification' }}</span>
                        @if ($notification->organization)
                            <span class="shadcn-badge badge-slate">{{ $notification->organization->name }}</span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-slate-600">{{ $data['body'] ?? '' }}</p>
                    <div class="mt-1.5 flex items-center gap-3 text-[11px] text-slate-400">
                        <span>{{ $notification->created_at?->diffForHumans() }}</span>
                        @if (! empty($data['action_url']))
                            <a href="{{ $data['action_url'] }}" class="font-semibold text-[#006D38] hover:underline">Open Details →</a>
                        @endif
                    </div>
                </div>

                <div class="shrink-0">
                    @if ($isUnread)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="shadcn-btn shadcn-btn-primary text-xs">Mark Read</button>
                        </form>
                    @else
                        <span class="shadcn-badge badge-slate">Read</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="px-5 py-12 text-center text-sm text-slate-500">
                You have no notifications right now.
            </div>
        @endforelse
    </div>

    <div>{{ $notifications->links() }}</div>
</div>
