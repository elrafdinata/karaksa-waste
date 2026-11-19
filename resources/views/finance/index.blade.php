@extends('layouts.app')

@section('title', __('Keuangan'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
    @endphp

    @include('finance._tabs')

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($accounts as $a)
            <div class="rounded-2xl border border-line bg-surface p-5">
                <p class="text-xs uppercase tracking-wide text-muted">{{ $a->name }}</p>
                <p class="mt-2 font-serif text-xl font-semibold">{{ $money($a->balance) }}</p>
                <p class="mt-1 text-xs text-muted">{{ __('Saldo kas dihitung dari buku kas, bukan saldo nasabah atau kredit maggot.') }}</p>
            </div>
        @endforeach

        <div class="rounded-2xl border border-line bg-surface p-5">
            <p class="text-xs uppercase tracking-wide text-muted">{{ __('Perlu tindakan') }}</p>
            <p class="mt-2 text-sm">
                <a href="{{ route('finance.transactions.index', ['status' => 'pending']) }}" class="underline">{{ __(':count transaksi menunggu persetujuan', ['count' => $pendingCount]) }}</a>
            </p>
            <p class="mt-1 text-sm">
                <a href="{{ route('finance.unrecorded') }}" class="underline">{{ __(':count sumber belum dicatat ke kas', ['count' => $unrecordedCount]) }}</a>
            </p>
        </div>
    </div>

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Transaksi kas terbaru') }}</h2>

    @if ($recent->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada transaksi yang masuk ke kas.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode') }}</th>
                        <th class="px-4 py-3">{{ __('Keterangan') }}</th>
                        <th class="px-4 py-3">{{ __('Nominal') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($recent as $t)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">{{ $t->transaction_code }}</p>
                                <p class="text-xs text-muted">{{ $t->occurred_on->format('d/m/Y') }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $t->description }}</p>
                                <p class="text-xs text-muted">{{ $t->category->name }}</p>
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $t->direction === 'in' ? '+' : '−' }} {{ $money($t->amount) }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $t->status === 'posted' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $t->statusLabel() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
