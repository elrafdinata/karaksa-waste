@extends('layouts.app')

@section('title', __('Lele'))

@section('content')
    @include('catfish._tabs')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('catfish.ponds.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode atau nama kolam') }}"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua status') }}</option>
                <option value="active" @selected($status === 'active')>{{ __('Aktif') }}</option>
                <option value="inactive" @selected($status === 'inactive')>{{ __('Nonaktif') }}</option>
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </form>

        @can('catfish.create')
            <a href="{{ route('catfish.ponds.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Tambah kolam') }}</a>
        @endcan
    </div>

    @if ($ponds->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada kolam yang cocok.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode kolam') }}</th>
                        <th class="px-4 py-3">{{ __('Nama') }}</th>
                        <th class="px-4 py-3">{{ __('Lokasi') }}</th>
                        <th class="px-4 py-3">{{ __('Kapasitas') }}</th>
                        <th class="px-4 py-3">{{ __('Estimasi populasi') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($ponds as $p)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $p->pond_code }}</td>
                            <td class="px-4 py-3 font-medium">{{ $p->name }}</td>
                            <td class="px-4 py-3 text-xs">{{ $p->location?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $p->capacity_count ? number_format($p->capacity_count, 0, ',', '.').' '.__('ekor') : '—' }}</td>
                            <td class="px-4 py-3 font-medium">{{ number_format((int) $p->population, 0, ',', '.') }} {{ __('ekor') }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $p->isActive() ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $p->statusLabel() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('catfish.ponds.show', $p) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Lihat') }}</a>
                                    @can('catfish.edit')
                                        <a href="{{ route('catfish.ponds.edit', $p) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah') }}</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $ponds->links() }}</div>
    @endif
@endsection
