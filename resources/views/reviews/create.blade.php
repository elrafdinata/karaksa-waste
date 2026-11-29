@extends('layouts.app')

@section('title', __('Catat ulasan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('reviews._tabs')

    <form method="POST" action="{{ route('reviews.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf

        @include('operations._errors')

        <p class="mb-4 text-xs text-muted">{{ __('Petugas mencatat ulasan atas nama nasabah. Hanya nasabah yang sudah punya riwayat layanan yang bisa diulas. Nasabah belum bisa mengisi sendiri sampai portal nasabah tersedia.') }}</p>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="member_code" class="text-sm font-medium">{{ __('Kode nasabah') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="member_code" name="member_code" type="text" required maxlength="30" placeholder="NSB-2026-0001" value="{{ old('member_code') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="service_category" class="text-sm font-medium">{{ __('Kategori layanan') }}</label>
                <select id="service_category" name="service_category" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach (\App\Modules\Reviews\Models\ServiceReview::categoryLabels() as $code => $label)
                        <option value="{{ $code }}" @selected(old('service_category') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <fieldset class="mt-4">
            <legend class="text-sm font-medium">{{ __('Nilai') }} <span class="text-muted">({{ __('1 = sangat buruk, 5 = sangat baik') }})</span></legend>
            <div class="mt-2 flex gap-3">
                @for ($i = 1; $i <= 5; $i++)
                    <label class="flex items-center gap-1 rounded-xl border border-line px-3 py-2 text-sm">
                        <input type="radio" name="rating" value="{{ $i }}" required @checked((int) old('rating') === $i)> {{ $i }}
                    </label>
                @endfor
            </div>
        </fieldset>

        <div class="mt-4">
            <label for="comment" class="text-sm font-medium">{{ __('Komentar') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <textarea id="comment" name="comment" rows="3" maxlength="2000" class="{{ $field }}">{{ old('comment') }}</textarea>
        </div>
        <div class="mt-4">
            <label for="intake_code" class="text-sm font-medium">{{ __('Kode intake yang dinilai') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <input id="intake_code" name="intake_code" type="text" maxlength="30" placeholder="INT-2026-000001" value="{{ old('intake_code') }}" class="{{ $field }} sm:w-64">
            <p class="mt-1 text-xs text-muted">{{ __('Satu intake hanya bisa diulas sekali. Tanpa kode intake, satu nasabah dibatasi satu ulasan per kategori setiap 7 hari.') }}</p>
        </div>

        <div class="mt-5 flex gap-3">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan ulasan') }}</button>
        </div>
    </form>
@endsection
