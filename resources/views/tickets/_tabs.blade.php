<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('tickets.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('tickets.index', 'tickets.show') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Daftar tiket') }}</a>
    @can('tickets.create')
        <a href="{{ route('tickets.create') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('tickets.create') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Tiket baru') }}</a>
    @endcan
</div>
