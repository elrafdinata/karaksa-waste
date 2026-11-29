<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('announcements.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('announcements.index', 'announcements.show', 'announcements.edit') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Pengumuman') }}</a>
    @can('announcements.create')
        <a href="{{ route('announcements.create') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('announcements.create') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Buat pengumuman') }}</a>
    @endcan
    @can('announcements.manage')
        <a href="{{ route('announcements.categories') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('announcements.categories*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Kategori') }}</a>
    @endcan
</div>
