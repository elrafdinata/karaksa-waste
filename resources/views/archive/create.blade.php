@extends('layouts.app')

@section('title', __('Unggah dokumen'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('archive._tabs')

    <form method="POST" action="{{ route('archive.store') }}" enctype="multipart/form-data" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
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

        <div>
            <label for="title" class="text-sm font-medium">{{ __('Judul') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="title" name="title" type="text" required maxlength="200" value="{{ old('title') }}" class="{{ $field }}">
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="category_id" class="text-sm font-medium">{{ __('Kategori') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="category_id" name="category_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected((int) old('category_id') === $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="document_date" class="text-sm font-medium">{{ __('Tanggal dokumen') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="document_date" name="document_date" type="date" required value="{{ old('document_date', now()->toDateString()) }}" class="{{ $field }}">
            </div>
        </div>
        <div class="mt-4">
            <label for="description" class="text-sm font-medium">{{ __('Keterangan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <textarea id="description" name="description" rows="3" maxlength="2000" class="{{ $field }}">{{ old('description') }}</textarea>
        </div>
        <div class="mt-4">
            <label for="access_scope" class="text-sm font-medium">{{ __('Siapa yang boleh membuka') }}</label>
            <select id="access_scope" name="access_scope" required class="{{ $field }}">
                @foreach (\App\Modules\Archive\Models\Document::scopeLabels() as $value => $label)
                    <option value="{{ $value }}" @selected(old('access_scope', 'staff') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="mt-4">
            <label for="file" class="text-sm font-medium">{{ __('File') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="file" name="file" type="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp" class="{{ $field }}">
            <p class="mt-1 text-xs text-muted">{{ __('PDF, Word, Excel, CSV, atau gambar. Maksimal 10 MB. File yang persis sama dengan yang sudah ada akan ditolak.') }}</p>
        </div>

        <div class="mt-5 flex gap-3">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan dokumen') }}</button>
            <a href="{{ route('archive.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
