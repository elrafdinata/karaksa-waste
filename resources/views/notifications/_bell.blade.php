@can('notifications.view')
    @php
        $bellUnread = \App\Modules\Notifications\Models\UserNotification::unreadCountFor(auth()->id());
        $bellLatest = \App\Modules\Notifications\Models\UserNotification::where('user_id', auth()->id())->visible()->orderByDesc('id')->limit(6)->get();
        $bellDot = ['info' => 'bg-brand', 'warning' => 'bg-amber-500', 'critical' => 'bg-red-600'];
        $bellMaxId = (int) (\App\Modules\Notifications\Models\UserNotification::where('user_id', auth()->id())->visible()->max('id') ?? 0);
        $bellSoundVersion = file_exists(public_path('sounds/notif.wav')) ? filemtime(public_path('sounds/notif.wav')) : 1;
        $bellJsVersion = file_exists(public_path('js/kw-notify.js')) ? filemtime(public_path('js/kw-notify.js')) : 1;
    @endphp
    <div class="sm:relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
        <button type="button" class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl hover:bg-brand-soft"
                @click="open = !open" :aria-expanded="open" aria-haspopup="true"
                aria-label="{{ $bellUnread ? __(':n notifikasi belum dibaca', ['n' => $bellUnread]) : __('Notifikasi') }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 1112 0c0 5 2 6 2 6H4s2-1 2-6z"/><path d="M10 19a2 2 0 004 0"/></svg>
            <span data-kw-badge class="absolute right-1 top-1 {{ $bellUnread ? 'flex' : 'hidden' }} min-h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-semibold leading-4 text-white">{{ $bellUnread > 99 ? '99+' : $bellUnread }}</span>
        </button>

        <div class="absolute inset-x-3 top-full z-30 mt-2 rounded-2xl border border-line bg-surface p-2 shadow-lg sm:inset-x-auto sm:right-0 sm:w-80" x-show="open" x-cloak>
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
            <button type="button" data-kw-sound-toggle data-on-text="{{ __('Aktif') }}" data-off-text="{{ __('Mati') }}"
                    class="mt-1 flex w-full items-center justify-between rounded-xl border-t border-line px-3 py-2 text-sm hover:bg-brand-soft" aria-pressed="true">
                <span>{{ __('Suara notifikasi') }}</span>
                <span data-kw-sound-state class="rounded-full bg-brand-soft px-2 py-0.5 text-xs font-medium">{{ __('Aktif') }}</span>
            </button>
        </div>
    </div>
    <span id="kw-bell-sync" hidden
          data-url="{{ route('notifications.summary') }}"
          data-seen="{{ $bellMaxId }}"
          data-unread="{{ $bellUnread }}"
          data-sound="{{ asset('sounds/notif.wav') }}?v={{ $bellSoundVersion }}"></span>
    <script src="{{ asset('js/kw-notify.js') }}?v={{ $bellJsVersion }}" defer></script>
@endcan
