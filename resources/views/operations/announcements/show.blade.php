@extends('layouts.app')

@section('title', $announcement->title)

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $btn = 'rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft';
        $a = $announcement;
    @endphp

    @include('operations.announcements._tabs')
    @include('operations._errors')
    @include('operations._flash')

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded-full border border-line px-2 py-0.5">{{ \App\Modules\Operations\Models\Announcement::priorityLabels()[$a->priority] ?? $a->priority }}</span>
                    <span class="text-muted">{{ $a->category->name }}</span>
                    @if ($manages)<span class="rounded-full border border-line px-2 py-0.5">{{ $a->phaseLabel() }}</span>@endif
                </div>
                <h2 class="mt-2 text-lg font-semibold">{{ $a->title }}</h2>
                <p class="mt-1 text-xs text-muted">
                    {{ $a->publish_at ? __('Terbit :t', ['t' => $a->publish_at->format('d/m/Y H:i')]) : __('Belum terbit') }}
                    @if ($a->expires_at) · {{ __('berlaku sampai :t', ['t' => $a->expires_at->format('d/m/Y H:i')]) }}@endif
                    · {{ __('oleh :name', ['name' => $a->creator?->name ?? '—']) }}
                </p>
                <p class="text-xs text-muted">
                    {{ __('Sasaran: :s', ['s' => \App\Modules\Operations\Models\Announcement::scopeLabels()[$a->target_scope] ?? $a->target_scope]) }}
                    @if ($customerCategory) · {{ $customerCategory->name }}@endif
                </p>
            </div>
            @can('announcements.edit')
                @if ($a->status !== \App\Modules\Operations\Models\Announcement::STATUS_WITHDRAWN)
                    <a href="{{ route('announcements.edit', $a) }}" class="{{ $btn }}">{{ __('Ubah') }}</a>
                @endif
            @endcan
        </div>

        @if ($a->status === \App\Modules\Operations\Models\Announcement::STATUS_WITHDRAWN)
            <p class="mt-3 rounded-xl border border-line bg-page px-3 py-2 text-sm">{{ __('Ditarik: :reason', ['reason' => $a->withdraw_reason]) }}
                ({{ $a->withdrawn_at?->format('d/m/Y H:i') }}, {{ $a->withdrawer?->name ?? '—' }})</p>
        @endif

        <div class="mt-4 whitespace-pre-line text-sm">{{ $a->body }}</div>

        @if ($a->attachments->isNotEmpty())
            <div class="mt-4 border-t border-line pt-3">
                <p class="text-sm font-medium">{{ __('Lampiran') }}</p>
                <ul class="mt-1 divide-y divide-line text-sm">
                    @foreach ($a->attachments as $att)
                        @php($ver = $att->document?->currentVersion)
                        @if ($ver)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span>{{ $ver->original_name }} <span class="text-xs text-muted">{{ $ver->humanSize() }}</span></span>
                                <span class="flex gap-2">
                                    <a href="{{ route('announcements.attachments.download', [$a, $att]) }}" class="{{ $btn }}">{{ __('Unduh') }}</a>
                                    @if ($ver->canPreview())
                                        <a href="{{ route('announcements.attachments.download', ['announcement' => $a, 'attachment' => $att, 'inline' => 1]) }}" target="_blank" rel="noopener" class="{{ $btn }}">{{ __('Pratinjau') }}</a>
                                    @endif
                                </span>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @can('announcements.manage')
        <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
            <h3 class="text-sm font-semibold">{{ __('Dibaca oleh :n pengguna', ['n' => $readCount]) }}</h3>
            @if ($readers->isNotEmpty())
                <ul class="mt-2 grid gap-1 text-xs sm:grid-cols-2">
                    @foreach ($readers as $r)
                        <li>{{ $r->user?->name ?? '—' }} <span class="text-muted">· {{ $r->read_at?->format('d/m/Y H:i') }}</span></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-2xl border border-line bg-surface p-5">
            @if ($a->status === \App\Modules\Operations\Models\Announcement::STATUS_WITHDRAWN)
                <form method="POST" action="{{ route('announcements.republish', $a) }}" onsubmit="return confirm(@js(__('Terbitkan kembali pengumuman ini?')))">
                    @csrf
                    <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Terbitkan kembali') }}</button>
                </form>
            @elseif ($a->status === \App\Modules\Operations\Models\Announcement::STATUS_PUBLISHED)
                <form method="POST" action="{{ route('announcements.withdraw', $a) }}" class="flex flex-wrap items-end gap-3" onsubmit="return confirm(@js(__('Tarik pengumuman ini? Pengumuman tidak akan tampil lagi.')))">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <label for="reason" class="text-sm font-medium">{{ __('Alasan menarik') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="reason" name="reason" type="text" required maxlength="500" class="{{ $field }}">
                    </div>
                    <button type="submit" class="{{ $btn }} py-2">{{ __('Tarik pengumuman') }}</button>
                </form>
            @endif
        </div>
    @endcan
@endsection
