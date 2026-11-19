@extends('layouts.app')

@section('title', __('Keuangan'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $meId = (int) auth()->id();
    @endphp

    @include('finance._tabs')

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('finance.transactions.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode, keterangan, atau pihak terkait') }}"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua status') }}</option>
                @foreach (['pending' => 'Menunggu persetujuan', 'posted' => 'Tercatat di kas', 'reversed' => 'Di-reversal', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'] as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ __($label) }}</option>
                @endforeach
            </select>
            <select name="direction" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Masuk dan keluar') }}</option>
                <option value="in" @selected($direction === 'in')>{{ __('Masuk') }}</option>
                <option value="out" @selected($direction === 'out')>{{ __('Keluar') }}</option>
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </form>

        @can('finance.create')
            <a href="{{ route('finance.transactions.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Ajukan transaksi kas') }}</a>
        @endcan
    </div>

    @if ($transactions->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada transaksi yang cocok.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode') }}</th>
                        <th class="px-4 py-3">{{ __('Keterangan') }}</th>
                        <th class="px-4 py-3">{{ __('Nominal') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($transactions as $t)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">{{ $t->transaction_code }}</p>
                                <p class="text-xs text-muted">{{ $t->occurred_on->format('d/m/Y') }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $t->description }}</p>
                                <p class="text-xs text-muted">{{ $t->category->name }} · {{ $t->sourceLabel() }}@if ($t->counterparty) · {{ $t->counterparty }}@endif</p>
                                <p class="text-xs text-muted">{{ __('Dibuat oleh') }} {{ $t->creator?->name ?: $t->creator?->username ?: '—' }}</p>
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $t->direction === 'in' ? '+' : '−' }} {{ $money($t->amount) }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $t->status === 'posted' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $t->statusLabel() }}</span>
                                @if ($t->review_note)
                                    <p class="mt-1 text-xs text-muted">{{ $t->review_note }}</p>
                                @endif
                                @if ($t->reverse_reason)
                                    <p class="mt-1 text-xs text-muted">{{ $t->reverse_reason }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($t->status === 'pending')
                                    @can('finance.approve')
                                        @if ((int) $t->created_by === $meId)
                                            <p class="mb-2 text-xs text-muted">{{ __('Menunggu persetujuan orang lain.') }}</p>
                                        @else
                                            <form method="POST" action="{{ route('finance.transactions.approve', $t) }}" class="mb-2"
                                                  onsubmit="return confirm(@js(__('Setujui transaksi ini? Kas akan berubah.')))">
                                                @csrf
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Setujui') }}</button>
                                            </form>
                                        @endif
                                    @endcan
                                    @can('finance.reject')
                                        <div x-data="{ open: false }" class="mb-2">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Tolak') }}</button>
                                            <form method="POST" action="{{ route('finance.transactions.reject', $t) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2">
                                                @csrf
                                                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan penolakan (wajib)') }}" class="{{ $input }}">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                            </form>
                                        </div>
                                    @endcan
                                    @can('finance.create')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan') }}</button>
                                            <form method="POST" action="{{ route('finance.transactions.cancel', $t) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2">
                                                @csrf
                                                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}" class="{{ $input }}">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                            </form>
                                        </div>
                                    @endcan
                                @elseif ($t->status === 'posted')
                                    @can('finance.reverse')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Reversal') }}</button>
                                            <form method="POST" action="{{ route('finance.transactions.reverse', $t) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                                  onsubmit="return confirm(@js(__('Reversal transaksi ini? Buku kas akan dikoreksi.')))">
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
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $transactions->links() }}</div>
    @endif
@endsection
