@extends('layouts.app')

@section('title', __('Keuangan'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $books = [
            ['cash', __('Kas'), __('Saldo semua rekening kas')],
            ['bank', __('Saldo nasabah (Rp)'), __('Kewajiban kepada nasabah, bukan pendapatan')],
            ['maggot', __('Kredit maggot'), __('Kredit non-tunai nasabah, bukan uang')],
            ['stock', __('Stok maggot'), __('Stok fisik menurut buku pergerakan')],
            ['fund', __('Dana mitra'), __('Sumber dana dikurangi penggunaan; terpisah dari saldo kas')],
            ['inventory', __('Persediaan umum'), __('Stok per lokasi menurut buku pergerakan inventaris')],
        ];
    @endphp

    @include('finance._tabs')

    <p class="mb-4 text-sm text-muted">{{ __('Empat buku dijaga terpisah dan diperiksa masing-masing: jumlah masuk dikurangi keluar harus sama dengan saldo terakhir, tidak ada saldo negatif, dan transaksi serta pembayaran harus sepadan dengan buku besarnya.') }}</p>

    <div class="mb-4 rounded-xl border px-4 py-3 text-sm {{ $result['ok'] ? 'border-line bg-brand-soft' : 'border-red-300 bg-red-50 text-red-800' }}" role="status">
        {{ $result['ok'] ? __('Rekonsiliasi bersih: semua buku cocok.') : __('Ada ketidakcocokan. Periksa rincian di bawah sebelum menutup periode.') }}
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($books as [$key, $title, $hint])
            @php $b = $result[$key]; @endphp
            <div class="rounded-2xl border border-line bg-surface p-5">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-xs uppercase tracking-wide text-muted">{{ $title }}</p>
                    <span class="rounded-full px-2 py-0.5 text-xs {{ $b['ok'] ? 'bg-brand-soft' : 'border border-red-300 bg-red-50 text-red-800' }}">{{ $b['ok'] ? __('Cocok') : __('Perlu diperiksa') }}</span>
                </div>
                <p class="mt-2 font-serif text-xl font-semibold">{{ $b['figure'] }}</p>
                <p class="mt-1 text-xs text-muted">{{ $hint }}</p>

                @if (! empty($b['issues']))
                    <ul class="mt-3 list-disc pl-5 text-xs">
                        @foreach ($b['issues'] as $i)
                            <li>{{ $i['label'] }}: {{ __('seharusnya') }} {{ $i['expected'] }}, {{ __('tercatat') }} {{ $i['actual'] }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>

    <p class="mt-4 text-xs text-muted">{{ __('Informasi: kas dikurangi saldo nasabah') }} = {{ $money($result['coverage']) }}. {{ __('Angka ini hanya untuk gambaran, bukan pemeriksaan lulus atau gagal.') }}</p>
@endsection
