<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('oplog.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('oplog.index', 'oplog.show', 'oplog.edit') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Catatan') }}</a>
    @can('daily_logs.create')
        <a href="{{ route('oplog.create') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('oplog.create') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Catatan baru') }}</a>
    @endcan
</div>
