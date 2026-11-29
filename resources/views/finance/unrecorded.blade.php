@extends('layouts.app')

@section('title', __('Keuangan'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $labels = ['maggot_sale' => __('Penjualan maggot'), 'fish_sale' => __('Penjualan lele'), 'bank_payout' => __('Pembayaran Bank Sampah'), 'partner_support' => __('Dukungan mitra'), 'purchase' => __('Pembelian pengadaan')];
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

    <p class="mb-4 text-sm text-muted">{{ __('Penjualan dan pembayaran penarikan yang sudah ada namun belum masuk buku kas. Tekan Catat ke kas untuk satu per satu; data lama dapat diisi balik tanpa mengubah catatan aslinya.') }}</p>

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Semua sudah dicatat ke kas.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Sumber') }}</th>
                        <th class="px-4 py-3">{{ __('Pihak terkait') }}</th>
                        <th class="px-4 py-3">{{ __('Nominal') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($items as $i)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">{{ $i['code'] }}</p>
                                <p class="text-xs text-muted">{{ $labels[$i['type']] }} · {{ $i['date']->format('d/m/Y') }}</p>
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $i['party'] }}</td>
                            <td class="px-4 py-3 font-medium">{{ $i['direction'] === 'in' ? '+' : '−' }} {{ $money($i['amount']) }}</td>
                            <td class="px-4 py-3">
                                @can('finance.create')
                                    <form method="POST" action="{{ route('finance.links.store') }}"
                                          onsubmit="return confirm(@js(__('Catat ke kas? Saldo kas akan berubah.')))">
                                        @csrf
                                        <input type="hidden" name="source_type" value="{{ $i['type'] }}">
                                        <input type="hidden" name="source_id" value="{{ $i['id'] }}">
                                        <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Catat ke kas') }}</button>
                                    </form>
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
