@extends('layouts.app')

@section('title', __('Catat penjualan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $qty = fn ($value, $unit = 'kg') => \App\Modules\OrganicMaggot\Models\MaggotBatchMovement::formatQuantity($value, $unit);
    @endphp

    @include('maggot._tabs')

    <form method="POST" action="{{ route('maggot.sales.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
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

        @if ($stockOptions->isEmpty())
            <p class="text-sm text-muted">{{ __('Belum ada stok maggot yang tersedia. Catat panen terlebih dahulu.') }}</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="buyer_name" class="text-sm font-medium">{{ __('Nama pembeli') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="buyer_name" name="buyer_name" type="text" required maxlength="150" value="{{ old('buyer_name') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="sold_at" class="text-sm font-medium">{{ __('Tanggal penjualan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="sold_at" name="sold_at" type="date" required max="{{ now()->toDateString() }}" value="{{ old('sold_at', now()->toDateString()) }}" class="{{ $field }}">
                </div>
            </div>

            <div class="mt-4">
                <label for="source" class="text-sm font-medium">{{ __('Sumber stok') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="source" name="source" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($stockOptions as $row)
                        @php $value = $row->batch_id.'-'.$row->product_id; @endphp
                        <option value="{{ $value }}" @selected(old('source') === $value)>{{ $row->batch->batch_code }} — {{ $row->product->name }} ({{ __('tersedia') }} {{ $qty($row->balance_after, $row->unit) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="quantity" class="text-sm font-medium">{{ __('Jumlah (kg)') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="quantity" name="quantity" type="number" required min="0.001" step="0.001" inputmode="decimal" value="{{ old('quantity') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="price_per_unit" class="text-sm font-medium">{{ __('Harga per kg') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="price_per_unit" name="price_per_unit" type="number" required min="0.01" step="0.01" inputmode="decimal" value="{{ old('price_per_unit') }}" class="{{ $field }}">
                </div>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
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
                <a href="{{ route('maggot.sales.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
            </div>
        @endif
    </form>
@endsection
