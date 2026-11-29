@extends('layouts.app')

@section('title', __('Log Harian'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $badge = ['berjalan' => 'border-line text-muted', 'selesai' => 'border-line', 'terkendala' => 'border-red-300 bg-red-50 text-red-800'];
    @endphp

    @include('operations.logs._tabs')
    @include('operations._errors')

    <form method="GET" action="{{ route('oplog.index') }}" class="mb-4 grid gap-3 sm:grid-cols-6">
        <div class="sm:col-span-2">
            <label for="q" class="text-sm font-medium">{{ __('Cari') }}</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="{{ __('Kode, kegiatan, deskripsi, atau kendala') }}" class="{{ $field }}">
        </div>
        <div>
            <label for="module" class="text-sm font-medium">{{ __('Modul') }}</label>
            <select id="module" name="module" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Operations\Models\OperationalLog::moduleLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($module === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
            <select id="status" name="status" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Operations\Models\OperationalLog::statusLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($status === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="text-sm font-medium">{{ __('Dari tanggal') }}</label>
            <input id="from" name="from" type="date" value="{{ $from }}" class="{{ $field }}">
        </div>
        <div>
            <label for="to" class="text-sm font-medium">{{ __('Sampai tanggal') }}</label>
            <input id="to" name="to" type="date" value="{{ $to }}" class="{{ $field }}">
        </div>
        <div class="sm:col-span-6">
            <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button>
        </div>
    </form>

    @if ($logs->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada catatan.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Waktu') }}</th>
                        <th class="px-4 py-3">{{ __('Kegiatan') }}</th>
                        <th class="px-4 py-3">{{ __('Modul') }}</th>
                        <th class="px-4 py-3">{{ __('PIC') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($logs as $l)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $l->activity_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('oplog.show', $l) }}" class="font-medium underline">{{ $l->activity }}</a>
                                <p class="font-mono text-xs text-muted">{{ $l->activity_code }}@if ($l->attachments_count) · {{ __(':n lampiran', ['n' => $l->attachments_count]) }}@endif</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $l->moduleLabel() }}</td>
                            <td class="px-4 py-3 text-xs">{{ $l->pic?->name ?? '—' }}</td>
                            <td class="px-4 py-3"><span class="rounded-full border px-2 py-0.5 text-xs {{ $badge[$l->status] ?? 'border-line' }}">{{ $l->statusLabel() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
@endsection
