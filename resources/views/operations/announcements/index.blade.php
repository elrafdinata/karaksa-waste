@extends('layouts.app')

@section('title', __('Pengumuman'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $prio = ['normal' => 'border-line text-muted', 'penting' => 'border-amber-300 bg-amber-50 text-amber-900', 'mendesak' => 'border-red-300 bg-red-50 text-red-800'];
    @endphp

    @include('operations.announcements._tabs')
    @include('operations._errors')

    <form method="GET" action="{{ route('announcements.index') }}" class="mb-4 grid gap-3 sm:grid-cols-4">
        <div>
            <label for="category" class="text-sm font-medium">{{ __('Kategori') }}</label>
            <select id="category" name="category" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected($categoryId === (int) $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        @if ($manages)
            <div>
                <label for="phase" class="text-sm font-medium">{{ __('Tahap') }}</label>
                <select id="phase" name="phase" class="{{ $field }}">
                    <option value="">{{ __('Semua') }}</option>
                    @foreach (\App\Modules\Operations\Models\Announcement::phaseLabels() as $code => $label)
                        <option value="{{ $code }}" @selected($phase === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="flex items-end">
            <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button>
        </div>
    </form>

    @if ($announcements->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada pengumuman.') }}</div>
    @else
        <div class="space-y-3">
            @foreach ($announcements as $a)
                @php($unread = $a->isActive() && ! in_array($a->id, $readIds, true))
                <a href="{{ route('announcements.show', $a) }}" class="block rounded-2xl border border-line bg-surface p-4 hover:bg-brand-soft">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($unread)<span class="rounded-full bg-brand px-2 py-0.5 text-xs font-medium text-on-brand">{{ __('Baru') }}</span>@endif
                        <span class="rounded-full border px-2 py-0.5 text-xs {{ $prio[$a->priority] ?? 'border-line' }}">{{ \App\Modules\Operations\Models\Announcement::priorityLabels()[$a->priority] ?? $a->priority }}</span>
                        <span class="text-xs text-muted">{{ $a->category->name }}</span>
                        @if ($manages)<span class="rounded-full border border-line px-2 py-0.5 text-xs">{{ $a->phaseLabel() }}</span>@endif
                    </div>
                    <p class="mt-2 font-medium">{{ $a->title }}</p>
                    <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $a->body }}</p>
                    <p class="mt-2 text-xs text-muted">
                        {{ $a->publish_at ? $a->publish_at->format('d/m/Y H:i') : __('Belum terbit') }}
                        @if ($a->expires_at) · {{ __('berlaku sampai :t', ['t' => $a->expires_at->format('d/m/Y H:i')]) }}@endif
                        @if ($manages) · {{ __('dibaca :n pengguna', ['n' => $a->reads_count]) }}@endif
                    </p>
                </a>
            @endforeach
        </div>
        <div class="mt-4">{{ $announcements->links() }}</div>
    @endif
@endsection
