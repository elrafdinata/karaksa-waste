@extends('layouts.app')

@section('title', __('Ubah kategori'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    <form method="POST" action="{{ route('waste-categories.update', $category) }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        @method('PUT')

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
                <label for="code" class="text-sm font-medium">{{ __('Kode') }}</label>
                <input id="code" type="text" value="{{ $category->code }}" disabled class="{{ $field }} font-mono opacity-70">
            </div>
            <div>
                <label for="classification" class="text-sm font-medium">{{ __('Klasifikasi') }}</label>
                <input id="classification" type="text" value="{{ $category->classificationLabel() }}" disabled class="{{ $field }} opacity-70">
            </div>
        </div>
        <p class="mt-2 text-xs text-muted">{{ __('Kode, klasifikasi, dan satuan dikunci agar data transaksi tetap konsisten.') }}</p>

        <div class="mt-4">
            <label for="name" class="text-sm font-medium">{{ __('Nama kategori') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name', $category->name) }}" class="{{ $field }}">
        </div>

        <label class="mt-4 flex items-start gap-2 rounded-xl border border-line px-3 py-2 text-sm">
            <input type="checkbox" name="is_active" value="1" class="mt-1" @checked(old('is_active', $category->is_active))>
            <span>{{ __('Kategori aktif') }}</span>
        </label>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan perubahan') }}</button>
            <a href="{{ route('waste-rates.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
