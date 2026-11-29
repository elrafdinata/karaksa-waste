@extends('layouts.app')

@section('title', __('Permintaan baru'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $cell = 'w-full rounded-xl border border-line bg-page px-2 py-1.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $old = old('items');
        $rows = is_array($old) && count($old) > 0
            ? array_values(array_map(fn ($r) => ['item_id' => (string) ($r['item_id'] ?? ''), 'quantity' => (string) ($r['quantity'] ?? ''), 'estimated_price' => (string) ($r['estimated_price'] ?? '')], $old))
            : [['item_id' => '', 'quantity' => '', 'estimated_price' => '']];
    @endphp

    @include('inventory._tabs')

    <form method="POST" action="{{ route('inventory.procurement.store') }}" class="max-w-3xl rounded-2xl border border-line bg-surface p-5"
          x-data="{ rows: @js($rows) }">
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

        <div>
            <label for="module" class="text-sm font-medium">{{ __('Modul tujuan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <select id="module" name="module" required class="{{ $field }}">
                @foreach ($modules as $code => $label)
                    <option value="{{ $code }}" @selected(old('module') === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="mt-4">
            <label for="purpose" class="text-sm font-medium">{{ __('Tujuan permintaan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="purpose" name="purpose" type="text" required maxlength="2000" value="{{ old('purpose') }}" class="{{ $field }}">
        </div>

        <p class="mb-2 mt-5 text-sm font-semibold">{{ __('Barang yang diminta') }}</p>
        <div class="space-y-3">
            <template x-for="(row, idx) in rows" :key="idx">
                <div class="grid gap-2 rounded-xl border border-line p-3 sm:grid-cols-12">
                    <div class="sm:col-span-6">
                        <select :name="'items[' + idx + '][item_id]'" x-model="row.item_id" class="{{ $cell }}" aria-label="{{ __('Barang') }}">
                            <option value="">{{ __('— pilih —') }}</option>
                            @foreach ($items as $i)
                                <option value="{{ $i->id }}">{{ $i->item_code }} — {{ $i->name }} ({{ $i->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <input type="number" min="0.001" step="0.001" inputmode="decimal" :name="'items[' + idx + '][quantity]'" x-model="row.quantity" placeholder="{{ __('Jumlah') }}" class="{{ $cell }}" aria-label="{{ __('Jumlah') }}">
                    </div>
                    <div class="sm:col-span-3">
                        <input type="number" min="0" step="0.01" inputmode="decimal" :name="'items[' + idx + '][estimated_price]'" x-model="row.estimated_price" placeholder="{{ __('Harga satuan perkiraan (Rp)') }}" class="{{ $cell }}" aria-label="{{ __('Harga satuan perkiraan (Rp)') }}">
                    </div>
                    <div class="sm:col-span-1">
                        <button type="button" @click="rows.length > 1 ? rows.splice(idx, 1) : null" class="w-full rounded-xl border border-line px-2 py-1.5 text-xs hover:bg-brand-soft" aria-label="{{ __('Hapus baris') }}">×</button>
                    </div>
                </div>
            </template>
        </div>
        <button type="button" @click="rows.push({ item_id: '', quantity: '', estimated_price: '' })" class="mt-3 rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Tambah barang') }}</button>

        <p class="mt-4 text-xs text-muted">{{ __('Permintaan harus disetujui orang lain. Pemeriksaan anggaran hanya informasi dan tidak memblokir permintaan.') }}</p>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Ajukan') }}</button>
            <a href="{{ route('inventory.procurement.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
