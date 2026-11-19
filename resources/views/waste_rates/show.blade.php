@extends('layouts.app')

@section('title', $category->name)

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $current = $category->currentRate();
    @endphp

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <a href="{{ route('waste-rates.index') }}" class="text-sm underline">{{ __('Kembali ke daftar') }}</a>

    <div class="mt-3 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-serif text-xl font-semibold">{{ $category->name }}</h2>
            <span class="font-mono text-xs text-muted">{{ $category->code }}</span>
            <span class="inline-block rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ $category->classificationLabel() }}</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $category->is_active ? 'bg-brand-soft' : 'border border-line text-muted' }}">
                {{ $category->is_active ? __('Aktif') : __('Nonaktif') }}
            </span>
        </div>
        <p class="mt-3 text-sm">
            {{ __('Tarif berlaku') }}:
            @if ($current)
                <span class="font-medium">{{ $current->formattedRate() }} / {{ $category->unit }}</span>
                <span class="text-xs text-muted">({{ __('sejak') }} {{ $current->effective_from->format('d/m/Y') }})</span>
            @else
                <span class="text-muted">{{ __('Tarif belum diatur') }}</span>
            @endif
        </p>
    </div>

    @can('waste_bank.edit')
        @if ($category->is_active)
            <form method="POST" action="{{ route('waste-rates.store', $category) }}" class="mt-4 rounded-2xl border border-line bg-surface p-5">
                @csrf
                <h3 class="text-sm font-semibold">{{ __('Buat draft tarif baru') }}</h3>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="rate" class="text-sm font-medium">{{ __('Tarif per') }} {{ $category->unit }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="rate" name="rate" type="number" required min="0.01" step="0.01" inputmode="decimal" value="{{ old('rate') }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="effective_from" class="text-sm font-medium">{{ __('Berlaku mulai') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="effective_from" name="effective_from" type="date" required min="{{ now()->toDateString() }}" value="{{ old('effective_from', now()->toDateString()) }}" class="{{ $field }}">
                    </div>
                </div>
                <p class="mt-2 text-xs text-muted">{{ __('Draft belum berlaku. Tarif baru berlaku setelah disetujui, dan versi sebelumnya otomatis berakhir sehari sebelum tanggal mulai.') }}</p>
                <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan draft') }}</button>
            </form>
        @else
            <p class="mt-4 rounded-xl border border-line bg-surface px-4 py-3 text-sm text-muted">{{ __('Kategori nonaktif tidak dapat diberi tarif baru.') }}</p>
        @endif
    @endcan

    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat tarif') }}</h3>

    @if ($category->rates->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada tarif untuk kategori ini.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Berlaku mulai') }}</th>
                        <th class="px-4 py-3">{{ __('Sampai') }}</th>
                        <th class="px-4 py-3">{{ __('Tarif') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Dibuat oleh') }}</th>
                        <th class="px-4 py-3">{{ __('Disetujui oleh') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($category->rates as $rate)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $rate->effective_from->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $rate->effective_to?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-4 py-3 font-medium">{{ $rate->formattedRate() }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ in_array($rate->stateKey(), ['active', 'scheduled'], true) ? 'bg-brand-soft' : 'border border-line text-muted' }}">
                                    {{ $rate->stateLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $rate->creator?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">
                                @if ($rate->approver)
                                    {{ $rate->approver->name }}<br>{{ $rate->approved_at?->format('d/m/Y H:i') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($rate->status === 'draft')
                                    <div class="flex flex-wrap gap-2">
                                        @can('waste_bank.approve')
                                            <form method="POST" action="{{ route('waste-rates.approve', [$category, $rate]) }}"
                                                  onsubmit="return confirm(@js(__('Setujui tarif ini? Tarif akan berlaku mulai tanggal yang tertera.')))">
                                                @csrf
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Setujui') }}</button>
                                            </form>
                                        @endcan
                                        @can('waste_bank.edit')
                                            <form method="POST" action="{{ route('waste-rates.discard', [$category, $rate]) }}"
                                                  onsubmit="return confirm(@js(__('Batalkan draft ini?')))">
                                                @csrf
                                                <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan draft') }}</button>
                                            </form>
                                        @endcan
                                    </div>
                                @else
                                    <span class="text-xs text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
