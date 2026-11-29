<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('help.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('help.index', 'help.show') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Bantuan') }}</a>
    @can('help_center.manage')
        <a href="{{ route('help.manage') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('help.manage', 'help.articles.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Kelola artikel') }}</a>
        <a href="{{ route('help.categories') }}"
           class="rounded-xl px-3 py-1.5 {{ request()->routeIs('help.categories*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Kategori') }}</a>
    @endcan
</div>
