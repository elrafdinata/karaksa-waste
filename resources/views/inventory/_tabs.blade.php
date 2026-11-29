<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('inventory.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('inventory.index', 'inventory.items.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Stok') }}</a>
    <a href="{{ route('inventory.movements.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('inventory.movements.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Pergerakan') }}</a>
    <a href="{{ route('inventory.counts.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('inventory.counts.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Opname') }}</a>
    <a href="{{ route('inventory.procurement.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('inventory.procurement.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Pengadaan') }}</a>
    <a href="{{ route('inventory.partner_goods.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('inventory.partner_goods.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Barang Mitra') }}</a>
    <a href="{{ route('inventory.assets.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('inventory.assets.*', 'inventory.loans.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Aset dan Peminjaman') }}</a>
    <a href="{{ route('inventory.settings') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('inventory.settings', 'inventory.categories.*', 'inventory.locations.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Kategori dan Lokasi') }}</a>
</div>
