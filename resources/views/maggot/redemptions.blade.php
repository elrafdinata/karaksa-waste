@extends('layouts.app')

@section('title', __('Maggot'))

@section('content')
    @php
        $credit = fn ($value) => \App\Modules\OrganicMaggot\Models\MaggotLedgerEntry::formatCredit($value);
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('maggot._tabs')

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
        <form method="GET" action="{{ route('maggot.redemptions.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode penebusan atau nasabah') }}"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua status') }}</option>
                <option value="recorded" @selected($status === 'recorded')>{{ __('Tercatat') }}</option>
                <option value="reversed" @selected($status === 'reversed')>{{ __('Di-reversal') }}</option>
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </form>

        @can('maggot.create')
            <a href="{{ route('maggot.redemptions.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Catat penebusan') }}</a>
        @endcan
    </div>

    @if ($redemptions->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada penebusan yang cocok.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode penebusan') }}</th>
                        <th class="px-4 py-3">{{ __('Nasabah') }}</th>
                        <th class="px-4 py-3">{{ __('Sumber stok') }}</th>
                        <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($redemptions as $r)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">{{ $r->redemption_code }}</p>
                                <p class="text-xs text-muted">{{ $r->redeemed_at->format('d/m/Y H:i') }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('maggot.balances.show', $r->customer) }}" class="font-medium underline">{{ $r->customer->name }}</a>
                                <p class="font-mono text-xs text-muted">{{ $r->customer->member_code }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <a href="{{ route('maggot.batches.show', $r->batch) }}" class="font-mono underline">{{ $r->batch->batch_code }}</a>
                                · {{ $r->product->name }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ number_format($r->grams, 0, ',', '.') }} {{ __('gram') }}</p>
                                <p class="text-xs text-muted">{{ $credit($r->credit_used) }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $r->status === 'recorded' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $r->statusLabel() }}</span>
                                @if ($r->reverse_reason)
                                    <p class="mt-1 text-xs text-muted">{{ $r->reverse_reason }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($r->status === 'recorded')
                                    @can('maggot.reverse')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Reversal') }}</button>
                                            <form method="POST" action="{{ route('maggot.redemptions.reverse', $r) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                                  onsubmit="return confirm(@js(__('Reversal penebusan ini? Kredit dan stok akan dikembalikan.')))">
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

        <div class="mt-4">{{ $redemptions->links() }}</div>
    @endif
@endsection
