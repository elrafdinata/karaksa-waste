<div class="mb-4 flex flex-wrap gap-2 text-sm">
    @can('reviews.view')
        <a href="{{ route('reviews.index') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('reviews.index') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Statistik dan ulasan') }}</a>
    @endcan
    @can('reviews.create')
        <a href="{{ route('reviews.create') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('reviews.create') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Catat ulasan') }}</a>
    @endcan
</div>
