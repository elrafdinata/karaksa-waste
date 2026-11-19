{{-- Variabel: $o (OrganicIntake) --}}
@php
    $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
@endphp

@if ($o->status === 'pending')
    @can('maggot.edit')
        @if ($o->rule_missing)
            <p class="mb-2 text-xs text-muted">{{ __('Aturan konversi belum diatur untuk tanggal terima ini, jadi belum dapat dikonfirmasi.') }}</p>
        @else
            <form method="POST" action="{{ route('maggot.intakes.confirm', $o) }}" class="flex flex-wrap items-center gap-2"
                  onsubmit="return confirm(@js(__('Konfirmasi intake organik ini? Kredit maggot nasabah akan bertambah.')))">
                @csrf
                <input type="number" name="accepted_weight" required min="0.001" max="{{ (float) $o->item->weight }}" step="0.001" inputmode="decimal"
                       value="{{ (float) $o->item->weight }}" class="w-24 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30"
                       aria-label="{{ __('Berat diterima') }}">
                <span class="text-xs text-muted">{{ $o->item->unit }}</span>
                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Konfirmasi') }}</button>
            </form>
        @endif

        <div x-data="{ open: false }" class="mt-2">
            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Tolak') }}</button>
            <form method="POST" action="{{ route('maggot.intakes.reject', $o) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2">
                @csrf
                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan penolakan (wajib)') }}" class="{{ $input }}">
                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            </form>
        </div>
    @endcan
@elseif ($o->status === 'confirmed' && $o->credit_amount !== null && (float) $o->credit_amount > 0)
    @can('maggot.reverse')
        <div x-data="{ open: false }">
            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Reversal') }}</button>
            <form method="POST" action="{{ route('maggot.intakes.reverse', $o) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                  onsubmit="return confirm(@js(__('Reversal intake organik ini? Kredit maggot nasabah akan berkurang.')))">
                @csrf
                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan reversal (wajib)') }}" class="{{ $input }}">
                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan reversal') }}</button>
            </form>
        </div>
    @else
        <span class="text-xs text-muted">—</span>
    @endcan
@else
    <span class="text-xs text-muted">—</span>
@endif
