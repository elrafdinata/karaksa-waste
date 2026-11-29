@extends('layouts.app')

@section('title', __('Opname baru'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $cell = 'w-full rounded-xl border border-line bg-page px-2 py-1.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
    @endphp

    @include('inventory._tabs')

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

    <form method="GET" action="{{ route('inventory.counts.create') }}" class="mb-4 flex max-w-2xl flex-wrap items-end gap-3 rounded-2xl border border-line bg-surface p-5">
        <div class="min-w-0 flex-1">
            <label for="location" class="text-sm font-medium">{{ __('Lokasi yang dihitung') }}</label>
            <select id="location" name="location" class="{{ $field }}">
                <option value="">{{ __('— pilih —') }}</option>
                @foreach ($locations as $l)
                    <option value="{{ $l->id }}" @selected($location && $location->id === $l->id)>{{ $l->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Tampilkan barang') }}</button>
    </form>

    @if ($location)
        <form method="POST" action="{{ route('inventory.counts.store') }}">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
            <input type="hidden" name="location_id" value="{{ $location->id }}">

            <p class="mb-2 text-sm text-muted">{{ __('Isi hasil hitung hanya untuk barang yang dihitung; baris kosong dilewati. Selisih dari stok sistem wajib diberi alasan.') }}</p>

            <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-4 py-3">{{ __('Barang') }}</th>
                            <th class="px-4 py-3">{{ __('Stok sistem') }}</th>
                            <th class="px-4 py-3">{{ __('Hasil hitung') }}</th>
                            <th class="px-4 py-3">{{ __('Alasan selisih') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($items as $i)
                            <tr>
                                <td class="px-4 py-3"><p class="font-medium">{{ $i->name }}</p><p class="font-mono text-xs text-muted">{{ $i->item_code }}</p></td>
                                <td class="px-4 py-3">{{ $qty($stocks[$i->id] ?? 0) }} {{ $i->unit }}</td>
                                <td class="px-4 py-3"><input type="number" min="0" step="0.001" inputmode="decimal" name="lines[{{ $i->id }}][counted]" value="{{ old('lines.'.$i->id.'.counted') }}" class="{{ $cell }}" aria-label="{{ __('Hasil hitung') }} {{ $i->name }}"></td>
                                <td class="px-4 py-3"><input type="text" maxlength="500" name="lines[{{ $i->id }}][note]" value="{{ old('lines.'.$i->id.'.note') }}" class="{{ $cell }}" aria-label="{{ __('Alasan selisih') }} {{ $i->name }}"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4 max-w-2xl">
                <label for="notes" class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="notes" name="notes" type="text" maxlength="1000" value="{{ old('notes') }}" class="{{ $field }}">
            </div>

            <div class="mt-4 flex gap-2">
                <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Ajukan opname') }}</button>
                <a href="{{ route('inventory.counts.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
            </div>
        </form>
    @endif
@endsection
