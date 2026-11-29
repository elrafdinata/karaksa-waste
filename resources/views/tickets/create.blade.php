@extends('layouts.app')

@section('title', __('Tiket baru'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('tickets._tabs')

    <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" class="max-w-3xl rounded-2xl border border-line bg-surface p-5">
        @csrf

        @include('operations._errors')

        <p class="mb-4 text-xs text-muted">{{ __('Petugas mencatat pengaduan atas nama nasabah. Nasabah belum bisa membuat tiket sendiri sampai portal nasabah tersedia.') }}</p>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="member_code" class="text-sm font-medium">{{ __('Kode nasabah') }} <span class="text-muted">({{ __('bila pelapor nasabah') }})</span></label>
                <input id="member_code" name="member_code" type="text" maxlength="30" placeholder="NSB-2026-0001" value="{{ old('member_code') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="reporter_name" class="text-sm font-medium">{{ __('Atau nama pelapor') }}</label>
                <input id="reporter_name" name="reporter_name" type="text" maxlength="150" value="{{ old('reporter_name') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="category" class="text-sm font-medium">{{ __('Kategori') }}</label>
                <select id="category" name="category" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach (\App\Modules\Tickets\Models\Ticket::categoryLabels() as $code => $label)
                        <option value="{{ $code }}" @selected(old('category') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="module" class="text-sm font-medium">{{ __('Modul terkait') }}</label>
                <select id="module" name="module" required class="{{ $field }}">
                    @foreach (\App\Modules\Tickets\Models\Ticket::moduleLabels() as $code => $label)
                        <option value="{{ $code }}" @selected(old('module', 'general') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4">
            <label for="subject" class="text-sm font-medium">{{ __('Perihal') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="subject" name="subject" type="text" required maxlength="200" value="{{ old('subject') }}" class="{{ $field }}">
        </div>
        <div class="mt-4">
            <label for="description" class="text-sm font-medium">{{ __('Uraian') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <textarea id="description" name="description" rows="5" required maxlength="5000" class="{{ $field }}">{{ old('description') }}</textarea>
        </div>
        <div class="mt-4">
            <label for="files" class="text-sm font-medium">{{ __('Bukti') }} <span class="text-muted">({{ __('opsional, maksimal 5 file') }})</span></label>
            <input id="files" name="files[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp" class="{{ $field }}">
            <p class="mt-1 text-xs text-muted">{{ __('Maksimal 10 MB per file. Disimpan di Arsip Digital.') }}</p>
        </div>

        <div class="mt-5 flex gap-3">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Buat tiket') }}</button>
            <a href="{{ route('tickets.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
