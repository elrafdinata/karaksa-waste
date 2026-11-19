@extends('layouts.app')

@section('title', $customer->name)

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value ?? 0);
    @endphp

    @include('bank._tabs')

    <a href="{{ route('bank.balances.index') }}" class="text-sm underline">{{ __('Kembali ke daftar') }}</a>

    <div class="mt-3 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-serif text-xl font-semibold">{{ $customer->name }}</h2>
            <span class="font-mono text-xs text-muted">{{ $customer->member_code }}</span>
            <span class="inline-block rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ $customer->category->name }}</span>
        </div>
        <p class="mt-3 text-sm text-muted">{{ __('Saldo saat ini') }}</p>
        <p class="font-serif text-2xl font-semibold">{{ $money($balance) }}</p>
        <p class="mt-2 text-xs text-muted">{{ __('Saldo tersedia untuk penarikan') }}: {{ $money($available) }}</p>
        @if ($openWithdrawals > 0)
            <p class="mt-1 text-xs text-muted">{{ __('Permintaan penarikan terbuka') }}: {{ $openWithdrawals }}</p>
        @endif
        @if ($pendingCount > 0)
            <p class="mt-2 text-xs text-muted">{{ __('Setoran menunggu verifikasi') }}: {{ $pendingCount }}</p>
        @endif
    </div>

    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat saldo') }}</h3>

    @if ($entries->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada transaksi saldo.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Waktu') }}</th>
                        <th class="px-4 py-3">{{ __('Jenis') }}</th>
                        <th class="px-4 py-3">{{ __('Keterangan') }}</th>
                        <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                        <th class="px-4 py-3">{{ __('Saldo setelahnya') }}</th>
                        <th class="px-4 py-3">{{ __('Petugas') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($entries as $e)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $e->occurred_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $e->typeLabel() }}</td>
                            <td class="px-4 py-3 text-xs text-muted">
                                @if ($e->reference_type === 'bank_deposit')
                                    <span class="font-mono">{{ $depositCodes[$e->reference_id] ?? '—' }}</span>
                                @elseif ($e->reference_type === 'bank_payout')
                                    <span class="font-mono">{{ $payoutCodes[$e->reference_id] ?? '—' }}</span>
                                @endif
                                {{ $e->reason }}
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $e->direction === 'in' ? '+' : '−' }} {{ $money($e->amount) }}</td>
                            <td class="px-4 py-3">{{ $money($e->balance_after) }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $e->actor?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $entries->links() }}</div>
    @endif
@endsection
