@extends('layouts.app')

@section('title', __('Stok Maggot'))

@section('content')
    @php
        $qty = fn ($value, $unit = 'kg') => \App\Modules\OrganicMaggot\Models\MaggotBatchMovement::formatQuantity($value, $unit);
    @endphp

    @include('maggot._tabs')

    <p class="mb-4 text-sm text-muted">{{ __('Stok fisik maggot per batch dan bentuk produk. Terpisah dari saldo kredit nasabah.') }}</p>

    @if ($rows->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada stok maggot.') }}</div>
    @else
        <h3 class="mb-2 text-sm font-semibold">{{ __('Total per produk') }}</h3>
        <div class="mb-6 overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Produk') }}</th>
                        <th class="px-4 py-3">{{ __('Total stok') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($totals as $t)
                        <tr>
                            <td class="px-4 py-3">{{ $t['product']->name }}</td>
                            <td class="px-4 py-3 font-medium">{{ $qty($t['total'], $t['product']->unit) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <h3 class="mb-2 text-sm font-semibold">{{ __('Per batch') }}</h3>
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Batch') }}</th>
                        <th class="px-4 py-3">{{ __('Lokasi') }}</th>
                        <th class="px-4 py-3">{{ __('Produk') }}</th>
                        <th class="px-4 py-3">{{ __('Stok') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $r)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('maggot.batches.show', $r->batch) }}" class="font-mono text-xs underline">{{ $r->batch->batch_code }}</a>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $r->batch->location->name }}</td>
                            <td class="px-4 py-3 text-xs">{{ $r->product->name }}</td>
                            <td class="px-4 py-3 font-medium">{{ $qty($r->balance_after, $r->unit) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
