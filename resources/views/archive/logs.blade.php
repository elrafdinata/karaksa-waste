@extends('layouts.app')

@section('title', __('Log akses arsip'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('archive._tabs')

    <form method="GET" action="{{ route('archive.logs') }}" class="mb-4 grid gap-3 sm:grid-cols-4">
        <div class="sm:col-span-2">
            <label for="q" class="text-sm font-medium">{{ __('Cari') }}</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="{{ __('Kode, judul, atau nama pengguna') }}" class="{{ $field }}">
        </div>
        <div>
            <label for="action" class="text-sm font-medium">{{ __('Aksi') }}</label>
            <select id="action" name="action" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Archive\Models\DocumentAccessLog::actionLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($action === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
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
                        <th class="px-4 py-3">{{ __('Pengguna') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                        <th class="px-4 py-3">{{ __('Dokumen') }}</th>
                        <th class="px-4 py-3">{{ __('Alamat IP') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($logs as $log)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $log->user?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $log->actionLabel() }}@if ($log->version) · {{ __('Versi :v', ['v' => $log->version->version_number]) }}@endif</td>
                            <td class="px-4 py-3 text-xs"><a href="{{ route('archive.show', $log->document_id) }}" class="underline">{{ $log->document->title }}</a><p class="font-mono text-muted">{{ $log->document->document_code }}</p></td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $log->ip_address }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
@endsection
