@extends('layouts.app')

@section('title', __('Catat pemakaian atau susut'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $qty = fn ($value, $unit = 'kg') => \App\Modules\OrganicMaggot\Models\MaggotBatchMovement::formatQuantity($value, $unit);
    @endphp

    @include('maggot._tabs')

    <form method="POST" action="{{ route('maggot.stockouts.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5"
          x-data="{ kind: @js(old('kind', 'feed_usage')) }">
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
                    <label for="kind" class="text-sm font-medium">{{ __('Jenis') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <select id="kind" name="kind" x-model="kind" required class="{{ $field }}">
                        <option value="feed_usage">{{ __('Pakan lele') }}</option>
                        <option value="loss">{{ __('Susut') }}</option>
                        <option value="damaged">{{ __('Rusak') }}</option>
                        <option value="expired">{{ __('Kedaluwarsa') }}</option>
                    </select>
                </div>
                <div>
                    <label for="occurred_on" class="text-sm font-medium">{{ __('Tanggal') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="occurred_on" name="occurred_on" type="date" required max="{{ now()->toDateString() }}" value="{{ old('occurred_on', now()->toDateString()) }}" class="{{ $field }}">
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

            <div class="mt-4">
                <label for="quantity" class="text-sm font-medium">{{ __('Jumlah (kg)') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="quantity" name="quantity" type="number" required min="0.001" step="0.001" inputmode="decimal" value="{{ old('quantity') }}" class="{{ $field }}">
            </div>

            <div class="mt-4" x-show="kind === 'feed_usage'">
                <label for="pond_id" class="text-sm font-medium">{{ __('Kolam lele') }}</label>
                <select id="pond_id" name="pond_id" class="{{ $field }}">
                    <option value="">—</option>
                    @foreach ($ponds as $pond)
                        <option value="{{ $pond->id }}" @selected((int) old('pond_id') === $pond->id)>{{ $pond->pond_code }} — {{ $pond->name }}</option>
                    @endforeach
                </select>

                <label for="destination" class="mt-3 block text-sm font-medium">{{ __('Atau tujuan lain') }}</label>
                <input id="destination" name="destination" type="text" maxlength="150" value="{{ old('destination') }}" class="{{ $field }}">
                <p class="mt-1 text-xs text-muted">{{ __('Pilih kolam, atau isi tujuan lain bila bukan kolam lele.') }}</p>
            </div>

            <div class="mt-4" x-show="kind !== 'feed_usage'" x-cloak>
                <label for="reason" class="text-sm font-medium">{{ __('Alasan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="reason" name="reason" type="text" maxlength="500" value="{{ old('reason') }}" class="{{ $field }}">
            </div>

            <div class="mt-6 flex gap-2">
                <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                <a href="{{ route('maggot.stockouts.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
            </div>
        @endif
    </form>
@endsection
