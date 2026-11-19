<div class="mb-4 flex flex-wrap gap-2 text-sm">
    <a href="{{ route('bank.deposits.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('bank.deposits.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Setoran') }}</a>
    <a href="{{ route('bank.withdrawals.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('bank.withdrawals.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Penarikan') }}</a>
    <a href="{{ route('bank.balances.index') }}"
       class="rounded-xl px-3 py-1.5 {{ request()->routeIs('bank.balances.*') ? 'bg-brand-soft font-medium' : 'border border-line hover:bg-brand-soft' }}">{{ __('Saldo Nasabah') }}</a>
</div>
