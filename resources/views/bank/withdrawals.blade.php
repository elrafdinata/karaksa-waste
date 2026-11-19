@extends('layouts.app')

@section('title', __('Bank Sampah'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
    @endphp

    @include('bank._tabs')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('bank.withdrawals.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode permintaan atau nasabah') }}"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua status') }}</option>
                <option value="pending" @selected($status === 'pending')>{{ __('Menunggu persetujuan') }}</option>
                <option value="approved" @selected($status === 'approved')>{{ __('Disetujui') }}</option>
                <option value="paid" @selected($status === 'paid')>{{ __('Dibayar') }}</option>
                <option value="rejected" @selected($status === 'rejected')>{{ __('Ditolak') }}</option>
                <option value="cancelled" @selected($status === 'cancelled')>{{ __('Dibatalkan') }}</option>
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </form>

        @can('waste_bank.submit')
            <a href="{{ route('bank.withdrawals.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Catat permintaan') }}</a>
        @endcan
    </div>

    @if ($withdrawals->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada permintaan penarikan yang cocok.') }}</div>
    @else
        {{-- Desktop: tabel --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode permintaan') }}</th>
                        <th class="px-4 py-3">{{ __('Nasabah') }}</th>
                        <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Diminta') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($withdrawals as $w)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $w->request_code }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $w->customer->name }}</p>
                                <p class="font-mono text-xs text-muted">{{ $w->customer->member_code }}</p>
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $money($w->amount) }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $w->status === 'paid' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $w->statusLabel() }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">
                                {{ $w->requested_at->format('d/m/Y H:i') }}<br>{{ $w->requester?->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('bank.withdrawals.show', $w) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Lihat') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu --}}
        <div class="space-y-3 md:hidden">
            @foreach ($withdrawals as $w)
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $w->customer->name }}</p>
                            <p class="truncate font-mono text-xs text-muted">{{ $w->request_code }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs {{ $w->status === 'paid' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $w->statusLabel() }}</span>
                    </div>
                    <p class="mt-2 text-sm font-medium">{{ $money($w->amount) }}</p>
                    <p class="mt-1 text-xs text-muted">{{ $w->requested_at->format('d/m/Y H:i') }} · {{ $w->requester?->name ?? '—' }}</p>
                    <div class="mt-3">
                        <a href="{{ route('bank.withdrawals.show', $w) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Lihat') }}</a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $withdrawals->links() }}</div>
    @endif
@endsection
