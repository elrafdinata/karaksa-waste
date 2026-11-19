@extends('layouts.app')

@section('title', __('Saldo Nasabah'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value ?? 0);
    @endphp

    @include('bank._tabs')

    <form method="GET" action="{{ route('bank.balances.index') }}" class="mb-4 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari nama atau kode anggota') }}"
               class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
        <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
    </form>

    @if ($customers->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada nasabah yang cocok.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode anggota') }}</th>
                        <th class="px-4 py-3">{{ __('Nama') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Saldo') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($customers as $c)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $c->member_code }}</td>
                            <td class="px-4 py-3 font-medium">{{ $c->name }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $c->status === 'active' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $c->status === 'active' ? __('Aktif') : __('Nonaktif') }}</span>
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $money($c->balance) }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('bank.balances.show', $c) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Riwayat') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $customers->links() }}</div>
    @endif
@endsection
