@extends('layouts.app')

@section('title', __('Keuangan'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
    @endphp

    @include('finance._tabs')

    <form method="GET" action="{{ route('finance.ledger') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <select name="account" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
            @foreach ($accounts as $a)
                <option value="{{ $a->id }}" @selected($accountId === $a->id)>{{ $a->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Tampilkan') }}</button>
        <span class="text-sm">{{ __('Saldo saat ini') }}: <span class="font-semibold">{{ $money($balance) }}</span></span>
    </form>

    @if ($entries->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Buku kas masih kosong.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Waktu') }}</th>
                        <th class="px-4 py-3">{{ __('Transaksi') }}</th>
                        <th class="px-4 py-3">{{ __('Jenis') }}</th>
                        <th class="px-4 py-3">{{ __('Nominal') }}</th>
                        <th class="px-4 py-3">{{ __('Saldo setelah') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($entries as $e)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $e->occurred_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">{{ $e->transaction->transaction_code }}</p>
                                <p class="text-xs text-muted">{{ $e->transaction->description }}</p>
                                @if ($e->reason)
                                    <p class="text-xs text-muted">{{ $e->reason }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $e->entry_type === 'reversal' ? __('Reversal') : __('Posting') }}</td>
                            <td class="px-4 py-3 font-medium">{{ $e->direction === 'in' ? '+' : '−' }} {{ $money($e->amount) }}</td>
                            <td class="px-4 py-3 font-medium">{{ $money($e->balance_after) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $entries->links() }}</div>
    @endif
@endsection
