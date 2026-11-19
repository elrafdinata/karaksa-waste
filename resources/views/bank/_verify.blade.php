{{-- Variabel: $d (BankDeposit) --}}
@if ($d->status === 'pending')
    @can('waste_bank.edit')
        @if ($d->amount !== null)
            <form method="POST" action="{{ route('bank.deposits.verify', $d) }}"
                  onsubmit="return confirm(@js(__('Verifikasi setoran ini? Saldo nasabah akan bertambah.')))">
                @csrf
                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Verifikasi') }}</button>
            </form>
        @else
            <span class="text-xs text-muted">{{ __('Tidak dapat diverifikasi') }}</span>
        @endif
    @endcan
@elseif ($d->status === 'verified')
    @can('waste_bank.reverse')
        <div x-data="{ open: false }">
            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Reversal') }}</button>

            <form method="POST" action="{{ route('bank.deposits.reverse', $d) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                  onsubmit="return confirm(@js(__('Reversal setoran ini? Saldo nasabah akan berkurang.')))">
                @csrf
                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan reversal (wajib)') }}"
                       class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan reversal') }}</button>
            </form>
        </div>
    @else
        <span class="text-xs text-muted">—</span>
    @endcan
@else
    <span class="text-xs text-muted">—</span>
@endif
