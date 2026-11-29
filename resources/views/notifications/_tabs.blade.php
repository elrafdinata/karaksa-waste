<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('notifications.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('notifications.index') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Notifikasi') }}</a>
    <a href="{{ route('notifications.preferences') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('notifications.preferences') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Preferensi') }}</a>
    @can('notifications.manage')
        <a href="{{ route('notifications.broadcast.form') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('notifications.broadcast.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Kirim notifikasi') }}</a>
        <a href="{{ route('notifications.logs') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('notifications.logs') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Log pengiriman') }}</a>
    @endcan
</div>
