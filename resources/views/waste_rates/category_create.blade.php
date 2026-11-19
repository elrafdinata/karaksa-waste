@extends('layouts.app')

@section('title', __('Tambah kategori'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    <form method="POST" action="{{ route('waste-categories.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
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
                <label for="code" class="text-sm font-medium">{{ __('Kode') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="code" name="code" type="text" required maxlength="30" autocomplete="off" value="{{ old('code') }}" class="{{ $field }} font-mono">
                <p class="mt-1 text-xs text-muted">{{ __('Huruf kecil, angka, garis bawah. Tidak dapat diubah setelah dibuat.') }}</p>
            </div>

            <div>
                <label for="name" class="text-sm font-medium">{{ __('Nama kategori') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name') }}" class="{{ $field }}">
            </div>

            <div>
                <label for="classification" class="text-sm font-medium">{{ __('Klasifikasi') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="classification" name="classification" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach (['bernilai' => __('Bernilai'), 'organik' => __('Organik'), 'residu' => __('Residu'), 'b3_khusus' => __('B3/khusus')] as $value => $label)
                        <option value="{{ $value }}" @selected(old('classification') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted">{{ __('Menentukan tujuan sampah saat intake. Tidak dapat diubah setelah dibuat.') }}</p>
            </div>

            <div>
                <label for="unit" class="text-sm font-medium">{{ __('Satuan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="unit" name="unit" required class="{{ $field }}">
                    <option value="kg" @selected(old('unit', 'kg') === 'kg')>kg</option>
                    <option value="liter" @selected(old('unit') === 'liter')>liter</option>
                </select>
            </div>
        </div>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            <a href="{{ route('waste-rates.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
