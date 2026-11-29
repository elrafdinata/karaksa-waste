<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('archive.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('archive.index', 'archive.show') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Dokumen') }}</a>
    @can('documents.create')
        <a href="{{ route('archive.create') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('archive.create') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Unggah dokumen') }}</a>
    @endcan
    @can('documents.manage')
        <a href="{{ route('archive.categories') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('archive.categories*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Kategori') }}</a>
        <a href="{{ route('archive.logs') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('archive.logs') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Log akses') }}</a>
    @endcan
</div>
