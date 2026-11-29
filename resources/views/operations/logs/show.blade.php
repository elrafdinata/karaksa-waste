@extends('layouts.app')

@section('title', $log->activity)

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $btn = 'rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft';
    @endphp

    @include('operations.logs._tabs')
    @include('operations._errors')
    @include('operations._flash')

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="font-mono text-xs text-muted">{{ $log->activity_code }}</p>
                <h2 class="text-lg font-semibold">{{ $log->activity }}</h2>
                <p class="mt-1 text-sm text-muted">{{ $log->moduleLabel() }} · {{ $log->activity_at->format('d/m/Y H:i') }} · {{ __('PIC: :name', ['name' => $log->pic?->name ?? '—']) }}</p>
                <p class="text-xs text-muted">{{ __('Dicatat oleh :name pada :time', ['name' => $log->creator?->name ?? '—', 'time' => $log->created_at->format('d/m/Y H:i')]) }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full border border-line px-3 py-1 text-xs">{{ $log->statusLabel() }}</span>
                @if ($canChange)
                    <a href="{{ route('oplog.edit', $log) }}" class="{{ $btn }}">{{ __('Ubah') }}</a>
                @endif
            </div>
        </div>

        <div class="mt-4 space-y-3 text-sm">
            <div><p class="text-xs font-medium uppercase tracking-wide text-muted">{{ __('Deskripsi') }}</p><p class="whitespace-pre-line">{{ $log->description }}</p></div>
            @if ($log->result)
                <div><p class="text-xs font-medium uppercase tracking-wide text-muted">{{ __('Hasil') }}</p><p class="whitespace-pre-line">{{ $log->result }}</p></div>
            @endif
            @if ($log->issues)
                <div><p class="text-xs font-medium uppercase tracking-wide text-muted">{{ __('Kendala') }}</p><p class="whitespace-pre-line">{{ $log->issues }}</p></div>
            @endif
            @if ($log->ref_label)
                <div><p class="text-xs font-medium uppercase tracking-wide text-muted">{{ __('Tertaut ke') }}</p><p>{{ \App\Modules\Archive\Models\DocumentLink::targets()[$log->ref_type]['label'] ?? $log->ref_type }}: {{ $log->ref_label }}</p></div>
            @endif
        </div>
    </div>

    <div class="rounded-2xl border border-line bg-surface p-5">
        <h3 class="text-sm font-semibold">{{ __('Foto dan dokumen') }}</h3>
        @if ($log->attachments->isEmpty())
            <p class="mt-2 text-sm text-muted">{{ __('Belum ada lampiran.') }}</p>
        @else
            <ul class="mt-2 divide-y divide-line text-sm">
                @foreach ($log->attachments as $a)
                    @php($ver = $a->document?->currentVersion)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span>{{ $ver?->original_name ?? '—' }} <span class="text-xs text-muted">{{ $ver?->humanSize() }} · {{ $a->document?->document_code }}</span></span>
                        <span class="flex gap-2">
                            @if ($ver)
                                <a href="{{ route('oplog.attachments.download', [$log, $a]) }}" class="{{ $btn }}">{{ __('Unduh') }}</a>
                                @if ($ver->canPreview())
                                    <a href="{{ route('oplog.attachments.download', ['log' => $log, 'attachment' => $a, 'inline' => 1]) }}" target="_blank" rel="noopener" class="{{ $btn }}">{{ __('Pratinjau') }}</a>
                                @endif
                            @endif
                            @if ($canChange)
                                <form method="POST" action="{{ route('oplog.attachments.destroy', [$log, $a]) }}" onsubmit="return confirm(@js(__('Lepas lampiran dari catatan ini? File tetap ada di arsip.')))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="{{ $btn }}">{{ __('Lepas') }}</button>
                                </form>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canChange)
            <form method="POST" action="{{ route('oplog.attachments.store', $log) }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-3">
                @csrf
                <div class="sm:col-span-2">
                    <label for="files" class="text-sm font-medium">{{ __('Tambah file') }}</label>
                    <input id="files" name="files[]" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.jpg,.jpeg,.png,.webp" class="{{ $field }}">
                </div>
                <div>
                    <label for="document_code" class="text-sm font-medium">{{ __('Atau kode dokumen arsip') }}</label>
                    <input id="document_code" name="document_code" type="text" maxlength="30" placeholder="DOC-2026-0001" class="{{ $field }}">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Tambahkan') }}</button>
                </div>
            </form>
        @endif
    </div>
@endsection
