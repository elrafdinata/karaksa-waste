@extends('layouts.app')

@section('title', $document->title)

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $btn = 'rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft';
        $primary = 'rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover';
        $cur = $document->currentVersion;
    @endphp

    @include('archive._tabs')
    @include('archive._errors')

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-mono text-xs text-muted">{{ $document->document_code }}</p>
                <h2 class="text-lg font-semibold">{{ $document->title }}</h2>
                <p class="mt-1 text-sm text-muted">
                    {{ $document->category->name }} · {{ $document->document_date->format('d/m/Y') }} ·
                    {{ __('diunggah oleh :name', ['name' => $document->uploader?->name ?? '—']) }}
                </p>
                <p class="mt-1 text-xs text-muted">{{ \App\Modules\Archive\Models\Document::scopeLabels()[$document->access_scope] ?? $document->access_scope }}</p>
                @if ($document->description)
                    <p class="mt-3 whitespace-pre-line text-sm">{{ $document->description }}</p>
                @endif
            </div>
            @if ($document->isArchived())
                <span class="rounded-full border border-line px-3 py-1 text-xs text-muted">{{ __('Diarsipkan') }}</span>
            @endif
        </div>

        @if ($document->isArchived())
            <p class="mt-3 text-sm text-muted">{{ __('Alasan diarsipkan: :reason', ['reason' => $document->archive_reason]) }}
                ({{ $document->archived_at->format('d/m/Y H:i') }}, {{ $document->archiver?->name ?? '—' }})</p>
        @endif
    </div>

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <h3 class="text-sm font-semibold">{{ __('File saat ini') }}</h3>
        @if ($cur)
            <p class="mt-2 text-sm">{{ $cur->original_name }}</p>
            <p class="text-xs text-muted">{{ __('Versi :v', ['v' => $cur->version_number]) }} · {{ $cur->humanSize() }} · {{ $cur->mime_type }}</p>
            <p class="break-all font-mono text-xs text-muted">SHA-256: {{ $cur->checksum }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('archive.download', $document) }}" class="{{ $primary }}">{{ __('Unduh') }}</a>
                @if ($cur->canPreview())
                    <a href="{{ route('archive.download', ['document' => $document, 'inline' => 1]) }}" target="_blank" rel="noopener" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Pratinjau') }}</a>
                @endif
            </div>
        @else
            <p class="mt-2 text-sm text-muted">{{ __('Belum ada file.') }}</p>
        @endif
    </div>

    @if ($canModify)
        <div class="mb-4 grid gap-4 lg:grid-cols-2">
            <form method="POST" action="{{ route('archive.update', $document) }}" class="rounded-2xl border border-line bg-surface p-5">
                @csrf
                @method('PATCH')
                <h3 class="text-sm font-semibold">{{ __('Ubah data dokumen') }}</h3>
                <div class="mt-3">
                    <label for="title" class="text-sm font-medium">{{ __('Judul') }}</label>
                    <input id="title" name="title" type="text" required maxlength="200" value="{{ old('title', $document->title) }}" class="{{ $field }}">
                </div>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="category_id" class="text-sm font-medium">{{ __('Kategori') }}</label>
                        <select id="category_id" name="category_id" required class="{{ $field }}">
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected((int) old('category_id', $document->category_id) === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="document_date" class="text-sm font-medium">{{ __('Tanggal dokumen') }}</label>
                        <input id="document_date" name="document_date" type="date" required value="{{ old('document_date', $document->document_date->toDateString()) }}" class="{{ $field }}">
                    </div>
                </div>
                <div class="mt-3">
                    <label for="description" class="text-sm font-medium">{{ __('Keterangan') }}</label>
                    <textarea id="description" name="description" rows="3" maxlength="2000" class="{{ $field }}">{{ old('description', $document->description) }}</textarea>
                </div>
                <div class="mt-3">
                    <label for="access_scope" class="text-sm font-medium">{{ __('Siapa yang boleh membuka') }}</label>
                    <select id="access_scope" name="access_scope" required class="{{ $field }}">
                        @foreach (\App\Modules\Archive\Models\Document::scopeLabels() as $value => $label)
                            <option value="{{ $value }}" @selected(old('access_scope', $document->access_scope) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="mt-4 {{ $primary }}">{{ __('Simpan perubahan') }}</button>
            </form>

            <form method="POST" action="{{ route('archive.versions.store', $document) }}" enctype="multipart/form-data" class="rounded-2xl border border-line bg-surface p-5">
                @csrf
                <h3 class="text-sm font-semibold">{{ __('Unggah versi baru') }}</h3>
                <p class="mt-1 text-xs text-muted">{{ __('Versi lama tetap tersimpan dan bisa diunduh. Maksimal 10 MB.') }}</p>
                <div class="mt-3">
                    <label for="file" class="text-sm font-medium">{{ __('File') }}</label>
                    <input id="file" name="file" type="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp" class="{{ $field }}">
                </div>
                <div class="mt-3">
                    <label for="change_note" class="text-sm font-medium">{{ __('Catatan perubahan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="change_note" name="change_note" type="text" required maxlength="500" value="{{ old('change_note') }}" class="{{ $field }}">
                </div>
                <button type="submit" class="mt-4 {{ $primary }}">{{ __('Unggah versi') }}</button>
            </form>
        </div>
    @endif

    <div class="mb-4 overflow-x-auto rounded-2xl border border-line bg-surface">
        <h3 class="px-5 pt-4 text-sm font-semibold">{{ __('Riwayat versi') }}</h3>
        <table class="mt-2 w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3">{{ __('Versi') }}</th>
                    <th class="px-4 py-3">{{ __('File') }}</th>
                    <th class="px-4 py-3">{{ __('Catatan') }}</th>
                    <th class="px-4 py-3">{{ __('Diunggah') }}</th>
                    <th class="px-4 py-3">{{ __('Aksi') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($document->versions as $v)
                    <tr>
                        <td class="px-4 py-3">{{ $v->version_number }}@if ((int) $v->id === (int) $document->current_version_id) <span class="ml-1 rounded-full border border-line px-2 py-0.5 text-xs text-muted">{{ __('Berlaku') }}</span>@endif</td>
                        <td class="px-4 py-3 text-xs">{{ $v->original_name }}<p class="text-muted">{{ $v->humanSize() }}</p></td>
                        <td class="px-4 py-3 text-xs">{{ $v->change_note ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs">{{ $v->created_at?->format('d/m/Y H:i') }}<p class="text-muted">{{ $v->uploader?->name ?? '—' }}</p></td>
                        <td class="px-4 py-3"><a href="{{ route('archive.versions.download', [$document, $v]) }}" class="{{ $btn }}">{{ __('Unduh') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <h3 class="text-sm font-semibold">{{ __('Tertaut ke data lain') }}</h3>
        @if ($document->links->isEmpty())
            <p class="mt-2 text-sm text-muted">{{ __('Belum ada tautan.') }}</p>
        @else
            <ul class="mt-2 divide-y divide-line text-sm">
                @foreach ($document->links as $l)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span>{{ $l->typeLabel() }}: <span class="font-medium">{{ $l->link_label }}</span>@if ($l->note)<span class="text-xs text-muted"> · {{ $l->note }}</span>@endif</span>
                        @if ($canModify)
                            <form method="POST" action="{{ route('archive.links.destroy', [$document, $l]) }}" onsubmit="return confirm(@js(__('Lepas tautan ini?')))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="{{ $btn }}">{{ __('Lepas') }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canModify)
            <form method="POST" action="{{ route('archive.links.store', $document) }}" class="mt-4 grid gap-3 sm:grid-cols-4">
                @csrf
                <div>
                    <label for="link_type" class="text-sm font-medium">{{ __('Jenis data') }}</label>
                    <select id="link_type" name="link_type" required class="{{ $field }}">
                        @foreach ($linkTargets as $key => $t)
                            <option value="{{ $key }}" @selected(old('link_type') === $key)>{{ $t['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="link_code" class="text-sm font-medium">{{ __('Kode data') }}</label>
                    <input id="link_code" name="link_code" type="text" required maxlength="50" value="{{ old('link_code') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="note" class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                    <input id="note" name="note" type="text" maxlength="300" value="{{ old('note') }}" class="{{ $field }}">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="{{ $primary }}">{{ __('Tautkan') }}</button>
                </div>
            </form>
        @endif
    </div>

    @if ($canManage)
        <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
            <h3 class="text-sm font-semibold">{{ __('Log akses dokumen ini') }}</h3>
            @if ($accessLogs->isEmpty())
                <p class="mt-2 text-sm text-muted">{{ __('Belum ada catatan.') }}</p>
            @else
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <tbody class="divide-y divide-line">
                            @foreach ($accessLogs as $log)
                                <tr>
                                    <td class="py-2 pr-4 text-xs">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                    <td class="py-2 pr-4 text-xs">{{ $log->user?->name ?? '—' }}</td>
                                    <td class="py-2 pr-4 text-xs">{{ $log->actionLabel() }}@if ($log->version) · {{ __('Versi :v', ['v' => $log->version->version_number]) }}@endif</td>
                                    <td class="py-2 text-xs text-muted">{{ $log->ip_address }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-line bg-surface p-5">
            @if ($document->isArchived())
                <form method="POST" action="{{ route('archive.restore', $document) }}" onsubmit="return confirm(@js(__('Pulihkan dokumen ini?')))">
                    @csrf
                    <button type="submit" class="{{ $primary }}">{{ __('Pulihkan dokumen') }}</button>
                </form>
            @else
                <form method="POST" action="{{ route('archive.archive', $document) }}" class="flex flex-wrap items-end gap-3" onsubmit="return confirm(@js(__('Arsipkan dokumen ini? Dokumen disembunyikan dari daftar, file tidak dihapus.')))">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <label for="reason" class="text-sm font-medium">{{ __('Alasan mengarsipkan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="reason" name="reason" type="text" required maxlength="500" class="{{ $field }}">
                    </div>
                    <button type="submit" class="{{ $btn }} py-2">{{ __('Arsipkan') }}</button>
                </form>
            @endif
        </div>
    @endif
@endsection
