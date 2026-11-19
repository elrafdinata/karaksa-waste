@extends('layouts.app')

@section('title', __('Ajukan transaksi kas'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('finance._tabs')

    <form method="POST" action="{{ route('finance.transactions.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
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

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="cash_account_id" class="text-sm font-medium">{{ __('Rekening kas') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="cash_account_id" name="cash_account_id" required class="{{ $field }}">
                    @foreach ($accounts as $a)
                        <option value="{{ $a->id }}" @selected((int) old('cash_account_id') === $a->id)>{{ $a->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="category_id" class="text-sm font-medium">{{ __('Kategori') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="category_id" name="category_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected((int) old('category_id') === $c->id)>{{ $c->name }} ({{ $c->directionLabel() }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="amount" class="text-sm font-medium">{{ __('Nominal (Rp)') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="amount" name="amount" type="number" required min="0.01" step="0.01" inputmode="decimal" value="{{ old('amount') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="occurred_on" class="text-sm font-medium">{{ __('Tanggal transaksi') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="occurred_on" name="occurred_on" type="date" required max="{{ now()->toDateString() }}" value="{{ old('occurred_on', now()->toDateString()) }}" class="{{ $field }}">
            </div>
        </div>

        <div class="mt-4">
            <label for="description" class="text-sm font-medium">{{ __('Keterangan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="description" name="description" type="text" required maxlength="255" value="{{ old('description') }}" class="{{ $field }}">
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="counterparty" class="text-sm font-medium">{{ __('Pihak terkait') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="counterparty" name="counterparty" type="text" maxlength="150" value="{{ old('counterparty') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="payment_reference" class="text-sm font-medium">{{ __('Referensi pembayaran') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="payment_reference" name="payment_reference" type="text" maxlength="100" value="{{ old('payment_reference') }}" class="{{ $field }}">
            </div>
        </div>

        <p class="mt-3 text-xs text-muted">{{ __('Transaksi manual harus disetujui orang lain sebelum masuk ke kas. Kas keluar tidak boleh membuat saldo negatif. Pencatatan penjualan dan pembayaran Bank Sampah dilakukan lewat tab Belum Dicatat ke Kas.') }}</p>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Ajukan') }}</button>
            <a href="{{ route('finance.transactions.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
