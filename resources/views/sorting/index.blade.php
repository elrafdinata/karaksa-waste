@extends('layouts.app')

@section('title', __('Pemilahan'))

@section('content')
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('sorting.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode intake, nasabah, atau sumber') }}"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua status') }}</option>
                <option value="draft" @selected($status === 'draft')>{{ __('Draft') }}</option>
                <option value="confirmed" @selected($status === 'confirmed')>{{ __('Terkonfirmasi') }}</option>
                <option value="cancelled" @selected($status === 'cancelled')>{{ __('Dibatalkan') }}</option>
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </form>

        @can('sorting.create')
            <a href="{{ route('sorting.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Catat intake') }}</a>
        @endcan
    </div>

    @if ($intakes->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada intake yang cocok.') }}</div>
    @else
        {{-- Desktop: tabel --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode intake') }}</th>
                        <th class="px-4 py-3">{{ __('Waktu terima') }}</th>
                        <th class="px-4 py-3">{{ __('Sumber') }}</th>
                        <th class="px-4 py-3">{{ __('Item') }}</th>
                        <th class="px-4 py-3">{{ __('Petugas') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($intakes as $intake)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $intake->intake_code }}</td>
                            <td class="px-4 py-3 text-xs">{{ $intake->received_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $intake->sourceDisplayName() }}</p>
                                <p class="text-xs text-muted">{{ $intake->sourceTypeLabel() }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $intake->items_count }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $intake->operator?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $intake->status === 'confirmed' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $intake->statusLabel() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('sorting.show', $intake) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Lihat') }}</a>
                                    @if ($intake->isDraft())
                                        @can('sorting.edit')
                                            <a href="{{ route('sorting.edit', $intake) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah') }}</a>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu --}}
        <div class="space-y-3 md:hidden">
            @foreach ($intakes as $intake)
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $intake->sourceDisplayName() }}</p>
                            <p class="truncate text-xs text-muted">{{ $intake->intake_code }} · {{ $intake->sourceTypeLabel() }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs {{ $intake->status === 'confirmed' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $intake->statusLabel() }}</span>
                    </div>
                    <p class="mt-2 text-xs text-muted">{{ $intake->received_at->format('d/m/Y H:i') }} · {{ $intake->items_count }} {{ __('item') }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('sorting.show', $intake) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Lihat') }}</a>
                        @if ($intake->isDraft())
                            @can('sorting.edit')
                                <a href="{{ route('sorting.edit', $intake) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah') }}</a>
                            @endcan
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4">{{ $intakes->links() }}</div>
    @endif
@endsection
