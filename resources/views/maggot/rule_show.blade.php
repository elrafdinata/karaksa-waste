@extends('layouts.app')

@section('title', $category->name)

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $today = today();
        $current = $rules->first(fn ($r) => $r->isEffectiveOn($today));
    @endphp

    @include('maggot._tabs')

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <a href="{{ route('maggot.rules.index') }}" class="text-sm underline">{{ __('Kembali ke daftar') }}</a>

    <div class="mt-3 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-serif text-xl font-semibold">{{ $category->name }}</h2>
            <span class="font-mono text-xs text-muted">{{ $category->code }}</span>
        </div>
        <p class="mt-3 text-sm">
            {{ __('Aturan berlaku') }}:
            @if ($current)
                <span class="font-medium">{{ $current->formattedRate() }}</span>
                <span class="text-xs text-muted">({{ __('sejak') }} {{ $current->effective_from->format('d/m/Y') }})</span>
            @else
                <span class="text-muted">{{ __('Rasio belum diatur') }}</span>
            @endif
        </p>
    </div>

    @can('maggot.edit')
        <form method="POST" action="{{ route('maggot.rules.store', $category) }}" class="mt-4 rounded-2xl border border-line bg-surface p-5">
            @csrf
            <h3 class="text-sm font-semibold">{{ __('Buat draft aturan konversi baru') }}</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="credit_per_unit" class="text-sm font-medium">{{ __('Kredit per kg') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="credit_per_unit" name="credit_per_unit" type="number" required min="0.001" step="0.001" inputmode="decimal" value="{{ old('credit_per_unit') }}" class="{{ $field }}">
                    <p class="mt-1 text-xs text-muted">{{ __('1 kredit = 1 gram maggot setara.') }}</p>
                </div>
                <div>
                    <label for="effective_from" class="text-sm font-medium">{{ __('Berlaku mulai') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="effective_from" name="effective_from" type="date" required min="{{ now()->toDateString() }}" value="{{ old('effective_from', now()->toDateString()) }}" class="{{ $field }}">
                </div>
            </div>
            <p class="mt-2 text-xs text-muted">{{ __('Draft belum berlaku. Aturan baru berlaku setelah disetujui, dan versi sebelumnya otomatis berakhir sehari sebelum tanggal mulai.') }}</p>
            <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan draft') }}</button>
        </form>
    @endcan

    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat aturan konversi') }}</h3>

    @if ($rules->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada aturan konversi untuk kategori ini.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Berlaku mulai') }}</th>
                        <th class="px-4 py-3">{{ __('Sampai') }}</th>
                        <th class="px-4 py-3">{{ __('Kredit per kg') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Dibuat oleh') }}</th>
                        <th class="px-4 py-3">{{ __('Disetujui oleh') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rules as $rule)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $rule->effective_from->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $rule->effective_to?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-4 py-3 font-medium">{{ $rule->formattedRate() }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ in_array($rule->stateKey(), ['active', 'scheduled'], true) ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $rule->stateLabel() }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $rule->creator?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">
                                @if ($rule->approver)
                                    {{ $rule->approver->name }}<br>{{ $rule->approved_at?->format('d/m/Y H:i') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($rule->status === 'draft')
                                    <div class="flex flex-wrap gap-2">
                                        @can('maggot.approve')
                                            <form method="POST" action="{{ route('maggot.rules.approve', [$category, $rule]) }}"
                                                  onsubmit="return confirm(@js(__('Setujui aturan ini? Aturan akan berlaku mulai tanggal yang tertera.')))">
                                                @csrf
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Setujui') }}</button>
                                            </form>
                                        @endcan
                                        @can('maggot.edit')
                                            <form method="POST" action="{{ route('maggot.rules.discard', [$category, $rule]) }}"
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
