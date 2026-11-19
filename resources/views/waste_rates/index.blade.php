@extends('layouts.app')

@section('title', __('Tarif Sampah'))

@section('content')
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-muted">{{ __('Tarif berlaku per kategori dan per tanggal. Tarif lama tidak pernah ditimpa; tarif baru dibuat sebagai draft lalu disetujui.') }}</p>

        @can('waste_bank.edit')
            <a href="{{ route('waste-categories.create') }}" class="shrink-0 rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Tambah kategori') }}</a>
        @endcan
    </div>

    @if ($categories->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada kategori sampah.') }}</div>
    @else
        {{-- Desktop: tabel --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-surface md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kategori') }}</th>
                        <th class="px-4 py-3">{{ __('Klasifikasi') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Tarif berlaku') }}</th>
                        <th class="px-4 py-3">{{ __('Tarif terjadwal') }}</th>
                        <th class="px-4 py-3">{{ __('Draft') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($categories as $category)
                        @php
                            $current = $category->currentRate();
                            $upcoming = $category->upcomingRate();
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $category->name }}</p>
                                <p class="font-mono text-xs text-muted">{{ $category->code }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-block rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ $category->classificationLabel() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $category->is_active ? 'bg-brand-soft' : 'border border-line text-muted' }}">
                                    {{ $category->is_active ? __('Aktif') : __('Nonaktif') }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($current)
                                    <p class="font-medium">{{ $current->formattedRate() }} / {{ $category->unit }}</p>
                                    <p class="text-xs text-muted">{{ __('sejak') }} {{ $current->effective_from->format('d/m/Y') }}</p>
                                @else
                                    <span class="text-xs text-muted">{{ __('Tarif belum diatur') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($upcoming)
                                    <p class="text-xs">{{ $upcoming->formattedRate() }} / {{ $category->unit }}</p>
                                    <p class="text-xs text-muted">{{ __('mulai') }} {{ $upcoming->effective_from->format('d/m/Y') }}</p>
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $category->draftCount() ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('waste-rates.show', $category) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Kelola tarif') }}</a>
                                    @can('waste_bank.edit')
                                        <a href="{{ route('waste-categories.edit', $category) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah kategori') }}</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile: kartu --}}
        <div class="space-y-3 md:hidden">
            @foreach ($categories as $category)
                @php
                    $current = $category->currentRate();
                    $upcoming = $category->upcomingRate();
                @endphp
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $category->name }}</p>
                            <p class="truncate font-mono text-xs text-muted">{{ $category->code }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs {{ $category->is_active ? 'bg-brand-soft' : 'border border-line text-muted' }}">
                            {{ $category->is_active ? __('Aktif') : __('Nonaktif') }}
                        </span>
                    </div>
                    <div class="mt-2">
                        <span class="inline-block rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ $category->classificationLabel() }}</span>
                    </div>
                    <p class="mt-2 text-sm">
                        @if ($current)
                            <span class="font-medium">{{ $current->formattedRate() }} / {{ $category->unit }}</span>
                            <span class="text-xs text-muted">({{ __('sejak') }} {{ $current->effective_from->format('d/m/Y') }})</span>
                        @else
                            <span class="text-xs text-muted">{{ __('Tarif belum diatur') }}</span>
                        @endif
                    </p>
                    @if ($upcoming)
                        <p class="mt-1 text-xs text-muted">{{ __('Terjadwal') }}: {{ $upcoming->formattedRate() }} {{ __('mulai') }} {{ $upcoming->effective_from->format('d/m/Y') }}</p>
                    @endif
                    @if ($category->draftCount() > 0)
                        <p class="mt-1 text-xs text-muted">{{ __('Draft') }}: {{ $category->draftCount() }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('waste-rates.show', $category) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Kelola tarif') }}</a>
                        @can('waste_bank.edit')
                            <a href="{{ route('waste-categories.edit', $category) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah kategori') }}</a>
                        @endcan
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
