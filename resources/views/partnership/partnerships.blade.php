@extends('layouts.app')

@section('title', __('Kemitraan'))

@section('content')
    @include('partnership._tabs')
    @include('partnership._errors')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('partnership.partnerships.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode, nomor perjanjian, atau mitra') }}"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua status') }}</option>
                @foreach (\App\Modules\Partnership\Models\Partnership::statuses() as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </form>

        @can('partnership.create')
            <a href="{{ route('partnership.partnerships.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Tambah perjanjian') }}</a>
        @endcan
    </div>

    @if ($partnerships->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada perjanjian yang cocok.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Perjanjian') }}</th>
                        <th class="px-4 py-3">{{ __('Mitra') }}</th>
                        <th class="px-4 py-3">{{ __('Modul dan dukungan') }}</th>
                        <th class="px-4 py-3">{{ __('Masa berlaku') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($partnerships as $k)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">{{ $k->partnership_code }}</p>
                                @if ($k->agreement_number)<p class="text-xs text-muted">{{ $k->agreement_number }}</p>@endif
                            </td>
                            <td class="px-4 py-3 font-medium">{{ $k->partner->name }}</td>
                            <td class="px-4 py-3 text-xs">{{ $k->moduleLabel() }} · {{ $k->supportTypeLabel() }}<br><span class="text-muted">{{ __(':count dukungan tercatat', ['count' => $k->supports_count]) }}</span></td>
                            <td class="px-4 py-3 text-xs">{{ $k->start_date->format('d/m/Y') }} – {{ $k->end_date ? $k->end_date->format('d/m/Y') : __('tanpa batas') }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $k->status === 'active' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $k->statusLabel() }}</span></td>
                            <td class="px-4 py-3">
                                @can('partnership.edit')
                                    <a href="{{ route('partnership.partnerships.edit', $k) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah') }}</a>
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $partnerships->links() }}</div>
    @endif
@endsection
