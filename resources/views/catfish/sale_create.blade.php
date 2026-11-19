@extends('layouts.app')

@section('title', __('Catat penjualan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $kg = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',').' kg';
    @endphp

    @include('catfish._tabs')

    <form method="POST" action="{{ route('catfish.sales.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-medium">{{ __('Periksa kembali isian berikut:') }}</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($harvests->isEmpty())
            <p class="text-sm text-muted">{{ __('Belum ada hasil panen yang masih tersisa untuk dijual. Catat panen di halaman kolam terlebih dahulu.') }}</p>
        @else
            <div>
                <label for="harvest_id" class="text-sm font-medium">{{ __('Hasil panen') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="harvest_id" name="harvest_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($harvests as $h)
                        <option value="{{ $h->id }}" @selected((int) old('harvest_id') === $h->id)>{{ $h->harvest_code }} — {{ $h->pond->name }} · {{ $h->harvested_on->format('d/m/Y') }} ({{ __('sisa') }} {{ $kg($h->remaining_kg) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="buyer_name" class="text-sm font-medium">{{ __('Nama pembeli') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="buyer_name" name="buyer_name" type="text" required maxlength="150" value="{{ old('buyer_name') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="sold_at" class="text-sm font-medium">{{ __('Tanggal penjualan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="sold_at" name="sold_at" type="date" required max="{{ now()->toDateString() }}" value="{{ old('sold_at', now()->toDateString()) }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="weight_kg" class="text-sm font-medium">{{ __('Berat (kg)') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="weight_kg" name="weight_kg" type="number" required min="0.001" step="0.001" inputmode="decimal" value="{{ old('weight_kg') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="price_per_kg" class="text-sm font-medium">{{ __('Harga per kg') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="price_per_kg" name="price_per_kg" type="number" required min="0.01" step="0.01" inputmode="decimal" value="{{ old('price_per_kg') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="payment_reference" class="text-sm font-medium">{{ __('Referensi pembayaran') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                    <input id="payment_reference" name="payment_reference" type="text" maxlength="100" value="{{ old('payment_reference') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="notes" class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                    <input id="notes" name="notes" type="text" maxlength="500" value="{{ old('notes') }}" class="{{ $field }}">
                </div>
            </div>

            <p class="mt-3 text-xs text-muted">{{ __('Harga dan total tersimpan sebagai salinan. Penerimaan kas belum terhubung ke buku kas.') }}</p>

            <div class="mt-6 flex gap-2">
                <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan penjualan') }}</button>
                <a href="{{ route('catfish.sales.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
            </div>
        @endif
    </form>
@endsection
