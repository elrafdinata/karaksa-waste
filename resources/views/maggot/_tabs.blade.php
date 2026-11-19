<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('maggot.intakes.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('maggot.intakes.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Intake Organik') }}</a>
    <a href="{{ route('maggot.rules.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('maggot.rules.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Aturan Konversi') }}</a>
    <a href="{{ route('maggot.batches.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('maggot.batches.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Batch') }}</a>
    <a href="{{ route('maggot.stock.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('maggot.stock.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Stok') }}</a>
    <a href="{{ route('maggot.redemptions.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('maggot.redemptions.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Penebusan') }}</a>
    <a href="{{ route('maggot.sales.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('maggot.sales.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Penjualan') }}</a>
    <a href="{{ route('maggot.stockouts.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('maggot.stockouts.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Pakai dan Susut') }}</a>
    <a href="{{ route('maggot.balances.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('maggot.balances.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Saldo Maggot') }}</a>
</div>
