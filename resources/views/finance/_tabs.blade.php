<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('finance.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('finance.index') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Ringkasan') }}</a>
    <a href="{{ route('finance.transactions.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('finance.transactions.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Transaksi Kas') }}</a>
    <a href="{{ route('finance.unrecorded') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('finance.unrecorded', 'finance.links.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Belum Dicatat ke Kas') }}</a>
    <a href="{{ route('finance.ledger') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('finance.ledger') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Buku Kas') }}</a>
    <a href="{{ route('finance.funds.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('finance.funds.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Dana') }}</a>
    <a href="{{ route('finance.reconciliation') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('finance.reconciliation') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Rekonsiliasi') }}</a>
    <a href="{{ route('finance.periods.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('finance.periods.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Periode') }}</a>
    <a href="{{ route('finance.settings') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('finance.settings', 'finance.categories.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Rekening dan Kategori') }}</a>
</div>
