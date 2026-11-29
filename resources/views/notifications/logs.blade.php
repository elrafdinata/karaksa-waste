@extends('layouts.app')

@section('title', __('Log pengiriman notifikasi'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('notifications._tabs')

    <form method="GET" action="{{ route('notifications.logs') }}" class="mb-4 grid gap-3 sm:grid-cols-4">
        <div>
            <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
            <select id="status" name="status" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                <option value="delivered" @selected($status === 'delivered')>{{ __('Terkirim') }}</option>
                <option value="suppressed" @selected($status === 'suppressed')>{{ __('Dimatikan pengguna') }}</option>
            </select>
        </div>
        <div>
            <label for="category" class="text-sm font-medium">{{ __('Modul') }}</label>
            <select id="category" name="category" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Notifications\Models\UserNotification::categoryLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($category === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end"><button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button></div>
    </form>

    @if ($logs->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada catatan.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Waktu') }}</th>
                        <th class="px-4 py-3">{{ __('Penerima') }}</th>
                        <th class="px-4 py-3">{{ __('Notifikasi') }}</th>
                        <th class="px-4 py-3">{{ __('Kanal') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($logs as $l)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $l->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $l->user?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $l->title }}<p class="text-muted">{{ \App\Modules\Notifications\Models\UserNotification::categoryLabels()[$l->category] ?? $l->category }} · {{ \App\Modules\Notifications\Models\UserNotification::priorityLabels()[$l->priority] ?? $l->priority }}</p></td>
                            <td class="px-4 py-3 text-xs">{{ __('Dalam aplikasi') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $l->status === 'delivered' ? __('Terkirim') : __('Dimatikan pengguna') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
@endsection
