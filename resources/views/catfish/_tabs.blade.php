<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('catfish.ponds.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('catfish.ponds.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Kolam') }}</a>
    <a href="{{ route('catfish.sales.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('catfish.sales.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Penjualan') }}</a>
</div>
