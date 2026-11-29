@extends('layouts.app')

@section('title', __('Catat pergerakan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $types = \App\Modules\Inventory\Models\InventoryMovement::typeLabels();
        unset($types['reversal']);
    @endphp

    @include('inventory._tabs')

    <form method="POST" action="{{ route('inventory.movements.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5"
          x-data="{ type: @js(old('type', '')) }">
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
            <div class="sm:col-span-2">
                <label for="item_id" class="text-sm font-medium">{{ __('Barang') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="item_id" name="item_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($items as $i)
                        <option value="{{ $i->id }}" @selected((int) old('item_id', $selectedItem) === $i->id)>{{ $i->item_code }} — {{ $i->name }} ({{ $i->unit }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="type" class="text-sm font-medium">{{ __('Jenis pergerakan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="type" name="type" required x-model="type" class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($types as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="quantity" class="text-sm font-medium">{{ __('Jumlah') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="quantity" name="quantity" type="number" required min="0.001" step="0.001" inputmode="decimal" value="{{ old('quantity') }}" class="{{ $field }}">
            </div>
            <div x-show="['out','transfer','damaged','lost','adjust_out'].includes(type)" x-cloak>
                <label for="source_location_id" class="text-sm font-medium">{{ __('Lokasi asal') }}</label>
                <select id="source_location_id" name="source_location_id" class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($locations as $l)
                        <option value="{{ $l->id }}" @selected((int) old('source_location_id') === $l->id)>{{ $l->name }}</option>
                    @endforeach
                </select>
            </div>
            <div x-show="['in','transfer','adjust_in'].includes(type)" x-cloak>
                <label for="destination_location_id" class="text-sm font-medium">{{ __('Lokasi tujuan') }}</label>
                <select id="destination_location_id" name="destination_location_id" class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($locations as $l)
                        <option value="{{ $l->id }}" @selected((int) old('destination_location_id') === $l->id)>{{ $l->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4">
            <label for="reason" class="text-sm font-medium">{{ __('Alasan atau keterangan') }} <span class="text-muted" x-text="['damaged','lost','adjust_in','adjust_out'].includes(type) ? @js('('.__('wajib').')') : @js('('.__('opsional').')')"></span></label>
            <input id="reason" name="reason" type="text" maxlength="1000" value="{{ old('reason') }}" class="{{ $field }}">
        </div>
        <p class="mt-3 text-xs text-muted">{{ __('Stok tidak boleh negatif. Pergerakan yang salah dikoreksi lewat reversal beralasan, bukan dihapus.') }}</p>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            <a href="{{ route('inventory.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
