@extends('layouts.app')

@section('title', __('Catat dukungan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('partnership._tabs')

    <form method="POST" action="{{ route('partnership.supports.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5"
          x-data="{ kind: @js(old('kind', 'money')) }">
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

        @if ($partnerships->isEmpty())
            <p class="text-sm text-muted">{{ __('Belum ada perjanjian yang berjalan. Tambahkan mitra dan perjanjian terlebih dahulu.') }}</p>
        @else
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="partnership_id" class="text-sm font-medium">{{ __('Perjanjian') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <select id="partnership_id" name="partnership_id" required class="{{ $field }}">
                        <option value="">{{ __('— pilih —') }}</option>
                        @foreach ($partnerships as $k)
                            <option value="{{ $k->id }}" @selected((int) old('partnership_id') === $k->id)>{{ $k->partner->name }} — {{ $k->partnership_code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kind" class="text-sm font-medium">{{ __('Jenis dukungan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <select id="kind" name="kind" required x-model="kind" class="{{ $field }}">
                        <option value="money">{{ __('Uang') }}</option>
                        <option value="goods">{{ __('Barang') }}</option>
                        <option value="service">{{ __('Jasa') }}</option>
                    </select>
                </div>
            </div>

            <div class="mt-4">
                <label for="description" class="text-sm font-medium">{{ __('Uraian dukungan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="description" name="description" type="text" required maxlength="255" value="{{ old('description') }}" class="{{ $field }}">
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="amount" class="text-sm font-medium">
                        <span x-show="kind === 'money'">{{ __('Nominal dana (Rp)') }} <span class="text-muted">({{ __('wajib') }})</span></span>
                        <span x-show="kind !== 'money'" x-cloak>{{ __('Nilai estimasi (Rp)') }} <span class="text-muted">({{ __('opsional') }})</span></span>
                    </label>
                    <input id="amount" name="amount" type="number" min="0.01" step="0.01" inputmode="decimal" value="{{ old('amount') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="received_on" class="text-sm font-medium">{{ __('Tanggal diterima') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="received_on" name="received_on" type="date" required max="{{ now()->toDateString() }}" value="{{ old('received_on', now()->toDateString()) }}" class="{{ $field }}">
                </div>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-3" x-show="kind === 'goods'" x-cloak>
                <div>
                    <label for="quantity" class="text-sm font-medium">{{ __('Jumlah barang') }}</label>
                    <input id="quantity" name="quantity" type="number" min="0.001" step="0.001" inputmode="decimal" value="{{ old('quantity') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="unit" class="text-sm font-medium">{{ __('Satuan') }}</label>
                    <input id="unit" name="unit" type="text" maxlength="20" value="{{ old('unit') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="item_condition" class="text-sm font-medium">{{ __('Kondisi') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                    <input id="item_condition" name="item_condition" type="text" maxlength="100" value="{{ old('item_condition') }}" class="{{ $field }}">
                </div>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="module" class="text-sm font-medium">{{ __('Modul tujuan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                    <select id="module" name="module" class="{{ $field }}">
                        <option value="">{{ __('Ikuti perjanjian') }}</option>
                        @foreach (\App\Modules\Partnership\Models\Partnership::modules() as $value => $label)
                            <option value="{{ $value }}" @selected(old('module') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="evidence_note" class="text-sm font-medium">{{ __('Referensi bukti') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                    <input id="evidence_note" name="evidence_note" type="text" maxlength="255" value="{{ old('evidence_note') }}" class="{{ $field }}">
                </div>
            </div>

            <div class="mt-4">
                <label for="purpose" class="text-sm font-medium">{{ __('Tujuan penggunaan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="purpose" name="purpose" type="text" maxlength="500" value="{{ old('purpose') }}" class="{{ $field }}">
            </div>

            <p class="mt-3 text-xs text-muted" x-show="kind === 'money'">{{ __('Dana masuk buku kas setelah dicatat lewat menu Keuangan, tab Belum Dicatat ke Kas.') }}</p>
            <p class="mt-3 text-xs text-muted" x-show="kind === 'goods'" x-cloak>{{ __('Barang bukan pendapatan kas. Barang masuk stok lewat menu Inventaris, tab Barang Mitra, setelah diperiksa.') }}</p>
            <p class="mt-3 text-xs text-muted" x-show="kind === 'service'" x-cloak>{{ __('Jasa hanya dicatat sebagai nilai estimasi, bukan kas.') }}</p>

            <div class="mt-6 flex gap-2">
                <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan dukungan') }}</button>
                <a href="{{ route('partnership.supports.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
            </div>
        @endif
    </form>
@endsection
