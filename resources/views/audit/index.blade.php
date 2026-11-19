@extends('layouts.app')

@section('title', __('Log Audit'))

@section('content')
@php
    $input = 'w-full rounded-xl border border-line bg-page px-3 py-2 text-sm';
    $actorName = fn ($log) => $log->actor ? ($log->actor->name ?: $log->actor->username).' (@'.$log->actor->username.')' : __('Tidak diketahui / belum login');
@endphp

<form method="GET" action="{{ route('audit.index') }}" class="mb-4 grid gap-3 rounded-2xl border border-line bg-surface p-4 sm:grid-cols-2 lg:grid-cols-6">
    <div>
        <label for="from" class="mb-1 block text-xs text-muted">{{ __('Dari tanggal') }}</label>
        <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="{{ $input }}">
    </div>
    <div>
        <label for="to" class="mb-1 block text-xs text-muted">{{ __('Sampai tanggal') }}</label>
        <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="{{ $input }}">
    </div>
    <div>
        <label for="module" class="mb-1 block text-xs text-muted">{{ __('Modul') }}</label>
        <select id="module" name="module" class="{{ $input }}">
            <option value="">{{ __('Semua') }}</option>
            @foreach ($modules as $module)
                <option value="{{ $module }}" @selected(($filters['module'] ?? '') === $module)>{{ $module }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="action" class="mb-1 block text-xs text-muted">{{ __('Aksi') }}</label>
        <input id="action" name="action" type="text" value="{{ $filters['action'] ?? '' }}" placeholder="auth.login" class="{{ $input }}">
    </div>
    <div>
        <label for="actor" class="mb-1 block text-xs text-muted">{{ __('Aktor') }}</label>
        <input id="actor" name="actor" type="text" value="{{ $filters['actor'] ?? '' }}" placeholder="{{ __('Nama atau username') }}" class="{{ $input }}">
    </div>
    <div class="flex items-end gap-2">
        <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Terapkan') }}</button>
        <a href="{{ route('audit.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Atur ulang') }}</a>
    </div>
</form>

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-line bg-brand-soft px-4 py-3 text-sm" role="alert">
        @foreach ($errors->all() as $message)
            <div>{{ $message }}</div>
        @endforeach
    </div>
@endif

<p class="mb-3 text-sm text-muted">{{ __('Total') }}: {{ number_format($logs->total(), 0, ',', '.') }} {{ __('catatan') }}. {{ __('Catatan audit hanya dapat dibaca, tidak dapat diubah atau dihapus.') }}</p>

@if ($logs->isEmpty())
    <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Tidak ada catatan yang cocok dengan filter.') }}</div>
@else
    {{-- Tabel: desktop --}}
    <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface md:block">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs text-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Waktu') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Aktor') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Aksi') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Modul') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Detail') }}</span></th>
                </tr>
            </thead>
            @foreach ($logs as $log)
                <tbody x-data="{ open: false }" class="border-b border-line last:border-0">
                    <tr class="hover:bg-brand-soft">
                        <td class="whitespace-nowrap px-4 py-3">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td class="px-4 py-3">{{ $actorName($log) }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $log->action }}</td>
                        <td class="px-4 py-3">{{ $log->module }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" class="rounded-lg px-2 py-1 text-xs underline" @click="open = !open" :aria-expanded="open">
                                <span x-show="!open">{{ __('Lihat detail') }}</span>
                                <span x-show="open" x-cloak>{{ __('Tutup') }}</span>
                            </button>
                        </td>
                    </tr>
                    <tr x-show="open" x-cloak>
                        <td colspan="5" class="bg-page px-4 py-4">@include('audit._detail', ['log' => $log])</td>
                    </tr>
                </tbody>
            @endforeach
        </table>
    </div>

    {{-- Kartu: ponsel --}}
    <div class="space-y-3 md:hidden">
        @foreach ($logs as $log)
            <article class="rounded-2xl border border-line bg-surface p-4" x-data="{ open: false }">
                <p class="text-xs text-muted">{{ $log->created_at->format('d/m/Y H:i:s') }} · {{ $log->module }}</p>
                <p class="mt-1 font-mono text-sm">{{ $log->action }}</p>
                <p class="text-sm">{{ $actorName($log) }}</p>
                <button type="button" class="mt-2 text-xs underline" @click="open = !open" :aria-expanded="open">
                    <span x-show="!open">{{ __('Lihat detail') }}</span>
                    <span x-show="open" x-cloak>{{ __('Tutup') }}</span>
                </button>
                <div x-show="open" x-cloak class="mt-3">@include('audit._detail', ['log' => $log])</div>
            </article>
        @endforeach
    </div>

    <nav class="mt-4 flex items-center justify-between text-sm" aria-label="{{ __('Halaman') }}">
        @if ($logs->previousPageUrl())
            <a href="{{ $logs->previousPageUrl() }}" class="rounded-xl border border-line px-4 py-2 hover:bg-brand-soft">&larr; {{ __('Sebelumnya') }}</a>
        @else
            <span></span>
        @endif
        <span class="text-muted">{{ __('Halaman') }} {{ $logs->currentPage() }} / {{ $logs->lastPage() }}</span>
        @if ($logs->nextPageUrl())
            <a href="{{ $logs->nextPageUrl() }}" class="rounded-xl border border-line px-4 py-2 hover:bg-brand-soft">{{ __('Berikutnya') }} &rarr;</a>
        @else
            <span></span>
        @endif
    </nav>
@endif
@endsection
