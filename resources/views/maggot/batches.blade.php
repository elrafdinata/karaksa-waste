@extends('layouts.app')

@section('title', __('Maggot'))

@section('content')
    @include('maggot._tabs')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('maggot.batches.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode batch atau sumber') }}"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua status') }}</option>
                <option value="active" @selected($status === 'active')>{{ __('Aktif') }}</option>
                <option value="closed" @selected($status === 'closed')>{{ __('Ditutup') }}</option>
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </form>

        @can('maggot.create')
            <a href="{{ route('maggot.batches.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Buat batch') }}</a>
        @endcan
    </div>

    @if ($batches->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada batch yang cocok.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode batch') }}</th>
                        <th class="px-4 py-3">{{ __('Sumber') }}</th>
                        <th class="px-4 py-3">{{ __('Mulai') }}</th>
                        <th class="px-4 py-3">{{ __('Lokasi') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($batches as $b)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $b->batch_code }}</td>
                            <td class="px-4 py-3 text-xs">{{ $b->source ?: '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $b->started_at->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $b->location->name }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $b->isActive() ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $b->statusLabel() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('maggot.batches.show', $b) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Lihat') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $batches->links() }}</div>
    @endif
@endsection
