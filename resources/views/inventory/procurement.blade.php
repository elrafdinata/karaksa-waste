@extends('layouts.app')

@section('title', __('Inventaris'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $statuses = ['pending' => __('Menunggu persetujuan'), 'approved' => __('Disetujui'), 'purchased' => __('Sudah dibeli'), 'completed' => __('Selesai diterima'), 'rejected' => __('Ditolak'), 'cancelled' => __('Dibatalkan')];
    @endphp

    @include('inventory._tabs')
    @include('inventory._errors')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-muted">{{ __('Permintaan, persetujuan orang lain, pembelian, lalu penerimaan barang. Persetujuan dan pembelian belum menambah stok; stok bertambah saat penerimaan.') }}</p>
        @can('inventory.create')
            <a href="{{ route('inventory.procurement.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Permintaan baru') }}</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('inventory.procurement.index') }}" class="mb-4 flex max-w-md items-end gap-3">
        <div class="min-w-0 flex-1">
            <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
            <select id="status" name="status" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach ($statuses as $code => $label)
                    <option value="{{ $code }}" @selected($status === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button>
    </form>

    @if ($requests->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada permintaan pengadaan.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode') }}</th>
                        <th class="px-4 py-3">{{ __('Modul') }}</th>
                        <th class="px-4 py-3">{{ __('Tujuan') }}</th>
                        <th class="px-4 py-3">{{ __('Barang') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($requests as $r)
                        <tr>
                            <td class="px-4 py-3"><p class="font-mono text-xs">{{ $r->request_code }}</p><p class="text-xs text-muted">{{ $r->created_at->format('d/m/Y') }} · {{ $r->requester?->name ?? '—' }}</p></td>
                            <td class="px-4 py-3 text-xs">{{ $r->moduleLabel() }}</td>
                            <td class="px-4 py-3 text-xs">{{ \Illuminate\Support\Str::limit($r->purpose, 60) }}</td>
                            <td class="px-4 py-3">{{ $r->items_count }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ in_array($r->status, ['approved', 'purchased', 'completed'], true) ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $r->statusLabel() }}</span></td>
                            <td class="px-4 py-3"><a href="{{ route('inventory.procurement.show', $r) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Rincian') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $requests->links() }}</div>
    @endif
@endsection
