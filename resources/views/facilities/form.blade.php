@extends('layouts.app')

@section('title', $facility ? __('Ubah lokasi') : __('Tambah lokasi'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $v = fn ($key, $default = null) => old($key, $facility?->{$key} ?? $default);
    @endphp

    <form method="POST" action="{{ $facility ? route('facilities.update', $facility) : route('facilities.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        @if ($facility) @method('PATCH') @endif

        @include('operations._errors')

        <div>
            <label for="name" class="text-sm font-medium">{{ __('Nama lokasi') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="name" name="name" type="text" required maxlength="150" value="{{ $v('name') }}" class="{{ $field }}">
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div>
                <label for="type" class="text-sm font-medium">{{ __('Jenis') }}</label>
                <select id="type" name="type" required class="{{ $field }}">
                    @foreach (\App\Modules\Facilities\Models\FacilityLocation::typeLabels() as $code => $label)
                        <option value="{{ $code }}" @selected($v('type', 'tps') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="latitude" class="text-sm font-medium">{{ __('Lintang') }}</label>
                <input id="latitude" name="latitude" type="text" inputmode="decimal" required placeholder="-6.2000000" value="{{ $v('latitude') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="longitude" class="text-sm font-medium">{{ __('Bujur') }}</label>
                <input id="longitude" name="longitude" type="text" inputmode="decimal" required placeholder="106.8166667" value="{{ $v('longitude') }}" class="{{ $field }}">
            </div>
        </div>
        <p class="mt-1 text-xs text-muted">{{ __('Cara cepat: buka lokasi di Google Maps atau OpenStreetMap, klik kanan pada titiknya, lalu salin angka koordinatnya.') }}</p>
        <div class="mt-4">
            <label for="address" class="text-sm font-medium">{{ __('Alamat') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <input id="address" name="address" type="text" maxlength="300" value="{{ $v('address') }}" class="{{ $field }}">
        </div>
        <div class="mt-4">
            <label for="description" class="text-sm font-medium">{{ __('Keterangan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <textarea id="description" name="description" rows="3" maxlength="2000" class="{{ $field }}">{{ $v('description') }}</textarea>
        </div>

        <div class="mt-5 flex gap-3">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            <a href="{{ route('facilities.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
