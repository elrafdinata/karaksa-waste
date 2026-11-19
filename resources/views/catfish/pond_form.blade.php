@extends('layouts.app')

@section('title', $pond ? __('Ubah kolam') : __('Tambah kolam'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    <form method="POST" action="{{ $pond ? route('catfish.ponds.update', $pond) : route('catfish.ponds.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        @if ($pond)
            @method('PUT')
        @endif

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

        @if ($pond)
            <p class="mb-4 font-mono text-sm">{{ $pond->pond_code }}</p>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="text-sm font-medium">{{ __('Nama kolam') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name', $pond->name ?? '') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="capacity_count" class="text-sm font-medium">{{ __('Kapasitas (ekor)') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="capacity_count" name="capacity_count" type="number" min="1" step="1" value="{{ old('capacity_count', $pond->capacity_count ?? '') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="location_id" class="text-sm font-medium">{{ __('Lokasi') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <select id="location_id" name="location_id" class="{{ $field }}">
                    <option value="">—</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((int) old('location_id', $pond->location_id ?? 0) === $location->id)>{{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
            @if ($pond)
                <div>
                    <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
                    <select id="status" name="status" class="{{ $field }}">
                        <option value="active" @selected(old('status', $pond->status) === 'active')>{{ __('Aktif') }}</option>
                        <option value="inactive" @selected(old('status', $pond->status) === 'inactive')>{{ __('Nonaktif') }}</option>
                    </select>
                </div>
            @endif
        </div>

        <div class="mt-4">
            <label for="notes" class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <textarea id="notes" name="notes" rows="2" maxlength="1000" class="{{ $field }}">{{ old('notes', $pond->notes ?? '') }}</textarea>
        </div>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            <a href="{{ $pond ? route('catfish.ponds.show', $pond) : route('catfish.ponds.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
