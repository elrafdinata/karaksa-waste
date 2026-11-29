@extends('layouts.app')

@section('title', __('Notifikasi'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $badge = ['info' => 'border-line text-muted', 'warning' => 'border-amber-300 bg-amber-50 text-amber-900', 'critical' => 'border-red-300 bg-red-50 text-red-800'];
    @endphp

    @include('notifications._tabs')

    <form method="GET" action="{{ route('notifications.index') }}" class="mb-4 grid gap-3 sm:grid-cols-5">
        <div>
            <label for="category" class="text-sm font-medium">{{ __('Modul') }}</label>
            <select id="category" name="category" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Notifications\Models\UserNotification::categoryLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($category === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="priority" class="text-sm font-medium">{{ __('Prioritas') }}</label>
            <select id="priority" name="priority" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Notifications\Models\UserNotification::priorityLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($priority === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="state" class="text-sm font-medium">{{ __('Status baca') }}</label>
            <select id="state" name="state" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                <option value="unread" @selected($state === 'unread')>{{ __('Belum dibaca') }}</option>
                <option value="read" @selected($state === 'read')>{{ __('Sudah dibaca') }}</option>
            </select>
        </div>
        <div class="flex items-end"><button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button></div>
        <div class="flex items-end justify-end">
            @if ($unread)
                <button type="submit" form="read-all" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Tandai semua dibaca') }}</button>
            @endif
        </div>
    </form>
    <form id="read-all" method="POST" action="{{ route('notifications.read_all') }}">
        @csrf
        <input type="hidden" name="category" value="{{ $category }}">
    </form>

    @if ($notifications->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada notifikasi.') }}</div>
    @else
        <div class="space-y-2">
            @foreach ($notifications as $n)
                <div class="flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-line bg-surface p-4 {{ $n->read_at ? 'opacity-75' : '' }}">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            @unless ($n->read_at)<span class="h-2 w-2 rounded-full bg-brand" aria-label="{{ __('Belum dibaca') }}"></span>@endunless
                            <span class="rounded-full border px-2 py-0.5 text-xs {{ $badge[$n->priority] ?? 'border-line' }}">{{ $n->priorityLabel() }}</span>
                            <span class="text-xs text-muted">{{ $n->categoryLabel() }}</span>
                        </div>
                        <p class="mt-1 text-sm {{ $n->read_at ? '' : 'font-medium' }}">{{ $n->title }}@if ($n->count > 1) <span class="text-muted">({{ $n->count }})</span>@endif</p>
                        @if ($n->body)<p class="text-sm text-muted">{{ $n->body }}</p>@endif
                        <p class="mt-1 text-xs text-muted">{{ $n->created_at?->format('d/m/Y H:i') }}</p>
                    </div>
                    <div class="flex gap-2">
                        @if ($n->safeUrl())
                            <a href="{{ route('notifications.open', $n->id) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Buka') }}</a>
                        @endif
                        @unless ($n->read_at)
                            <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                                @csrf
                                <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Tandai dibaca') }}</button>
                            </form>
                        @endunless
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
@endsection
