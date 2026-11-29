@extends('layouts.app')

@section('title', $log ? __('Ubah catatan') : __('Catatan baru'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $v = fn ($key, $default = null) => old($key, $log?->{$key} ?? $default);
    @endphp

    @include('operations.logs._tabs')

    <form method="POST" action="{{ $log ? route('oplog.update', $log) : route('oplog.store') }}" @unless ($log) enctype="multipart/form-data" @endunless class="max-w-3xl rounded-2xl border border-line bg-surface p-5">
        @csrf
        @if ($log) @method('PATCH') @endif

        @include('operations._errors')

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="activity" class="text-sm font-medium">{{ __('Kegiatan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="activity" name="activity" type="text" required maxlength="200" value="{{ $v('activity') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="activity_at" class="text-sm font-medium">{{ __('Waktu kegiatan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="activity_at" name="activity_at" type="datetime-local" required value="{{ old('activity_at', ($log?->activity_at ?? now())->format('Y-m-d\TH:i')) }}" class="{{ $field }}">
            </div>
            <div>
                <label for="module" class="text-sm font-medium">{{ __('Modul') }}</label>
                <select id="module" name="module" required class="{{ $field }}">
                    @foreach (\App\Modules\Operations\Models\OperationalLog::moduleLabels() as $code => $label)
                        <option value="{{ $code }}" @selected($v('module', 'general') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="pic_id" class="text-sm font-medium">{{ __('PIC') }}</label>
                <select id="pic_id" name="pic_id" required class="{{ $field }}">
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((int) $v('pic_id', auth()->id()) === (int) $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4">
            <label for="description" class="text-sm font-medium">{{ __('Deskripsi') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <textarea id="description" name="description" rows="4" required maxlength="5000" class="{{ $field }}">{{ $v('description') }}</textarea>
        </div>
        <div class="mt-4">
            <label for="result" class="text-sm font-medium">{{ __('Hasil') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <textarea id="result" name="result" rows="2" maxlength="3000" class="{{ $field }}">{{ $v('result') }}</textarea>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div>
                <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
                <select id="status" name="status" required class="{{ $field }}">
                    @foreach (\App\Modules\Operations\Models\OperationalLog::statusLabels() as $code => $label)
                        <option value="{{ $code }}" @selected($v('status', 'berjalan') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="issues" class="text-sm font-medium">{{ __('Kendala') }} <span class="text-muted">({{ __('wajib bila Terkendala') }})</span></label>
                <textarea id="issues" name="issues" rows="2" maxlength="3000" class="{{ $field }}">{{ $v('issues') }}</textarea>
            </div>
        </div>

        <div class="mt-4 rounded-xl border border-line p-3">
            <p class="text-sm font-medium">{{ __('Tautan ke transaksi atau data (opsional)') }}</p>
            <p class="text-xs text-muted">{{ __('Catatan ini tidak menggantikan transaksi resmi. Tautan hanya untuk rujukan.') }}</p>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                <select name="ref_type" class="{{ $field }}" aria-label="{{ __('Jenis data') }}">
                    <option value="">{{ __('— tanpa tautan —') }}</option>
                    @foreach ($linkTargets as $key => $t)
                        <option value="{{ $key }}" @selected($v('ref_type') === $key)>{{ $t['label'] }}</option>
                    @endforeach
                </select>
                <input name="ref_code" type="text" maxlength="50" placeholder="{{ __('Kode data') }}" value="{{ old('ref_code') }}" class="{{ $field }}" aria-label="{{ __('Kode data') }}">
            </div>
            @if ($log?->ref_label)
                <p class="mt-2 text-xs text-muted">{{ __('Tautan saat ini: :label. Kosongkan jenis data untuk melepasnya.', ['label' => $log->ref_label]) }}</p>
            @endif
        </div>

        @unless ($log)
            <div class="mt-4">
                <label for="files" class="text-sm font-medium">{{ __('Foto atau dokumen') }} <span class="text-muted">({{ __('opsional, maksimal 5 file') }})</span></label>
                <input id="files" name="files[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp" class="{{ $field }}">
                <p class="mt-1 text-xs text-muted">{{ __('Maksimal 10 MB per file. Disimpan di Arsip Digital.') }}</p>
            </div>
        @endunless

        <div class="mt-5 flex gap-3">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            <a href="{{ $log ? route('oplog.show', $log) : route('oplog.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
