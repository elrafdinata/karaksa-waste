@can('notifications.view')
    @php
        $bellUnread = \App\Modules\Notifications\Models\UserNotification::unreadCountFor(auth()->id());
        $bellLatest = \App\Modules\Notifications\Models\UserNotification::where('user_id', auth()->id())->visible()->orderByDesc('id')->limit(6)->get();
        $bellDot = ['info' => 'bg-brand', 'warning' => 'bg-amber-500', 'critical' => 'bg-red-600'];
    @endphp
    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
        <button type="button" class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl hover:bg-brand-soft"
                @click="open = !open" :aria-expanded="open" aria-haspopup="true"
                aria-label="{{ $bellUnread ? __(':n notifikasi belum dibaca', ['n' => $bellUnread]) : __('Notifikasi') }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 1112 0c0 5 2 6 2 6H4s2-1 2-6z"/><path d="M10 19a2 2 0 004 0"/></svg>
            @if ($bellUnread)
                <span class="absolute right-1 top-1 flex min-h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-semibold leading-4 text-white">{{ $bellUnread > 99 ? '99+' : $bellUnread }}</span>
            @endif
        </button>

        <div class="absolute right-0 mt-2 w-80 max-w-[90vw] rounded-2xl border border-line bg-surface p-2 shadow-lg" x-show="open" x-cloak>
            <div class="flex items-center justify-between px-3 py-2">
                <p class="text-sm font-semibold">{{ __('Notifikasi') }}</p>
                @if ($bellUnread)
                    <form method="POST" action="{{ route('notifications.read_all') }}">
                        @csrf
                        <button type="submit" class="text-xs underline">{{ __('Tandai semua dibaca') }}</button>
                    </form>
                @endif
            </div>
            @forelse ($bellLatest as $n)
                <a href="{{ route('notifications.open', $n->id) }}" class="flex gap-2 rounded-xl px-3 py-2 text-sm hover:bg-brand-soft {{ $n->read_at ? 'text-muted' : '' }}">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-line' : ($bellDot[$n->priority] ?? 'bg-brand') }}"></span>
                    <span class="min-w-0">
                        <span class="block truncate {{ $n->read_at ? '' : 'font-medium' }}">{{ $n->title }}@if ($n->count > 1) ({{ $n->count }})@endif</span>
                        <span class="block text-xs text-muted">{{ $n->categoryLabel() }} · {{ $n->created_at?->diffForHumans() }}</span>
                    </span>
                </a>
            @empty
                <p class="px-3 py-4 text-center text-sm text-muted">{{ __('Belum ada notifikasi.') }}</p>
            @endforelse
            <a href="{{ route('notifications.index') }}" class="mt-1 block rounded-xl px-3 py-2 text-center text-sm hover:bg-brand-soft">{{ __('Lihat semua') }}</a>
        </div>
    </div>
@endcan
