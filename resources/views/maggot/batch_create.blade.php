@extends('layouts.app')

@section('title', __('Buat batch'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('maggot._tabs')

    <form method="POST" action="{{ route('maggot.batches.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf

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
                <label for="started_at" class="text-sm font-medium">{{ __('Tanggal mulai') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="started_at" name="started_at" type="date" required max="{{ now()->toDateString() }}" value="{{ old('started_at', now()->toDateString()) }}" class="{{ $field }}">
            </div>

            <div>
                <label for="location_id" class="text-sm font-medium">{{ __('Lokasi') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="location_id" name="location_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((int) old('location_id') === $location->id)>{{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="mt-4">
            <label for="source" class="text-sm font-medium">{{ __('Sumber') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <input id="source" name="source" type="text" maxlength="150" value="{{ old('source') }}" class="{{ $field }}">
            <p class="mt-1 text-xs text-muted">{{ __('Contoh: bahan organik dari intake minggu ini.') }}</p>
        </div>

        <div class="mt-4">
            <label for="notes" class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <textarea id="notes" name="notes" rows="2" maxlength="1000" class="{{ $field }}">{{ old('notes') }}</textarea>
        </div>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            <a href="{{ route('maggot.batches.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
