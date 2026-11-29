@extends('layouts.app')

@section('title', $announcement ? __('Ubah pengumuman') : __('Buat pengumuman'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $v = fn ($key, $default = null) => old($key, $announcement?->{$key} ?? $default);
        $dt = fn ($key) => old($key, $announcement?->{$key}?->format('Y-m-d\TH:i'));
        $isDraft = ! $announcement || $announcement->status === \App\Modules\Operations\Models\Announcement::STATUS_DRAFT;
    @endphp

    @include('operations.announcements._tabs')
    @include('operations._flash')

    <form method="POST" action="{{ $announcement ? route('announcements.update', $announcement) : route('announcements.store') }}" enctype="multipart/form-data" class="max-w-3xl rounded-2xl border border-line bg-surface p-5"
          x-data="{ scope: @js($v('target_scope', 'all')) }">
        @csrf
        @if ($announcement) @method('PATCH') @endif

        @include('operations._errors')

        <div>
            <label for="title" class="text-sm font-medium">{{ __('Judul') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="title" name="title" type="text" required maxlength="200" value="{{ $v('title') }}" class="{{ $field }}">
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div>
                <label for="category_id" class="text-sm font-medium">{{ __('Kategori') }}</label>
                <select id="category_id" name="category_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected((int) $v('category_id') === (int) $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="priority" class="text-sm font-medium">{{ __('Prioritas') }}</label>
                <select id="priority" name="priority" required class="{{ $field }}">
                    @foreach (\App\Modules\Operations\Models\Announcement::priorityLabels() as $code => $label)
                        <option value="{{ $code }}" @selected($v('priority', 'normal') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="target_scope" class="text-sm font-medium">{{ __('Sasaran') }}</label>
                <select id="target_scope" name="target_scope" required x-model="scope" class="{{ $field }}">
                    @foreach (\App\Modules\Operations\Models\Announcement::scopeLabels() as $code => $label)
                        <option value="{{ $code }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-4" x-show="scope === 'customers'" x-cloak>
            <label for="customer_category_id" class="text-sm font-medium">{{ __('Jenis nasabah') }}</label>
            <select id="customer_category_id" name="customer_category_id" class="{{ $field }}">
                <option value="">{{ __('Semua jenis nasabah') }}</option>
                @foreach ($customerCategories as $cc)
                    <option value="{{ $cc->id }}" @selected((int) $v('customer_category_id') === (int) $cc->id)>{{ $cc->name }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-muted">{{ __('Nasabah akan melihatnya di portal nasabah nanti. Sementara ini hanya petugas yang melihat daftar pengumuman.') }}</p>
        </div>
        <div class="mt-4">
            <label for="body" class="text-sm font-medium">{{ __('Isi pengumuman') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <textarea id="body" name="body" rows="8" required maxlength="10000" class="{{ $field }}">{{ $v('body') }}</textarea>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label for="publish_at" class="text-sm font-medium">{{ __('Waktu terbit') }} <span class="text-muted">({{ __('kosong = sekarang') }})</span></label>
                <input id="publish_at" name="publish_at" type="datetime-local" value="{{ $dt('publish_at') }}" class="{{ $field }}">
            </div>
            <div>
                <label for="expires_at" class="text-sm font-medium">{{ __('Berlaku sampai') }} <span class="text-muted">({{ __('kosong = tanpa batas') }})</span></label>
                <input id="expires_at" name="expires_at" type="datetime-local" value="{{ $dt('expires_at') }}" class="{{ $field }}">
            </div>
        </div>

        @if ($announcement && $announcement->attachments->isNotEmpty())
            <div class="mt-4">
                <p class="text-sm font-medium">{{ __('Lampiran saat ini') }}</p>
                <ul class="mt-1 text-sm">
                    @foreach ($announcement->attachments as $att)
                        <li class="flex items-center justify-between gap-2 py-1">
                            <span>{{ $att->document?->currentVersion?->original_name ?? '—' }}</span>
                            <button type="submit" form="rm-{{ $att->id }}" class="rounded-xl border border-line px-3 py-1 text-xs hover:bg-brand-soft">{{ __('Lepas') }}</button>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="mt-4">
            <label for="files" class="text-sm font-medium">{{ __('Gambar atau dokumen') }} <span class="text-muted">({{ __('opsional, maksimal 5 file') }})</span></label>
            <input id="files" name="files[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp" class="{{ $field }}">
            <p class="mt-1 text-xs text-muted">{{ __('Maksimal 10 MB per file. Disimpan di Arsip Digital.') }}</p>
        </div>

        <div class="mt-5 flex flex-wrap gap-3">
            @if ($isDraft)
                <button type="submit" name="intent" value="draft" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Simpan sebagai draf') }}</button>
                <button type="submit" name="intent" value="publish" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Terbitkan') }}</button>
            @else
                <button type="submit" name="intent" value="publish" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan perubahan') }}</button>
            @endif
            <a href="{{ $announcement ? route('announcements.show', $announcement) : route('announcements.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>

    @if ($announcement)
        @foreach ($announcement->attachments as $att)
            <form id="rm-{{ $att->id }}" method="POST" action="{{ route('announcements.attachments.destroy', [$announcement, $att]) }}" onsubmit="return confirm(@js(__('Lepas lampiran ini?')))">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    @endif
@endsection
