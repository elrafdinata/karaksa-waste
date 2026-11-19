@extends('layouts.app')

@section('title', $intake->intake_code)

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $totalValue = $intake->items->sum(fn ($item) => (float) $item->calculated_value);
        $showRates = $intake->status !== 'draft';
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

    <a href="{{ route('sorting.index') }}" class="text-sm underline">{{ __('Kembali ke daftar') }}</a>

    <div class="mt-3 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-serif text-xl font-semibold">{{ $intake->intake_code }}</h2>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $intake->status === 'confirmed' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $intake->statusLabel() }}</span>
        </div>

        <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <p class="text-xs text-muted">{{ __('Sumber') }}</p>
                <p class="font-medium">{{ $intake->sourceDisplayName() }}</p>
                <p class="text-xs text-muted">{{ $intake->sourceTypeLabel() }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Waktu terima') }}</p>
                <p class="font-medium">{{ $intake->received_at->format('d/m/Y H:i') }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Petugas') }}</p>
                <p class="font-medium">{{ $intake->operator?->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Catatan') }}</p>
                <p class="font-medium">{{ $intake->notes ?: '—' }}</p>
            </div>

            @if ($intake->confirmed_at)
                <div>
                    <p class="text-xs text-muted">{{ __('Dikonfirmasi oleh') }}</p>
                    <p class="font-medium">{{ $intake->confirmer?->name ?? '—' }}</p>
                    <p class="text-xs text-muted">{{ $intake->confirmed_at->format('d/m/Y H:i') }}</p>
                </div>
            @endif

            @if ($intake->status === 'cancelled')
                <div>
                    <p class="text-xs text-muted">{{ __('Dibatalkan oleh') }}</p>
                    <p class="font-medium">{{ $intake->canceller?->name ?? '—' }}</p>
                    <p class="text-xs text-muted">{{ $intake->cancelled_at?->format('d/m/Y H:i') }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted">{{ __('Alasan pembatalan') }}</p>
                    <p class="font-medium">{{ $intake->cancel_reason }}</p>
                </div>
            @endif
        </div>

        @if ($intake->isDraft())
            @canany(['sorting.edit'])
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <a href="{{ route('sorting.edit', $intake) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah draft') }}</a>

                    <form method="POST" action="{{ route('sorting.confirm', $intake) }}"
                          onsubmit="return confirm(@js(__('Konfirmasi intake ini? Data akan dikunci dan item diarahkan ke modul tujuan.')))">
                        @csrf
                        <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Konfirmasi intake') }}</button>
                    </form>
                </div>
                <p class="mt-2 text-xs text-muted">{{ __('Draft belum dikonfirmasi, jadi belum diarahkan ke modul tujuan.') }}</p>
            @endcanany
        @endif

        @if ($intake->status === 'confirmed')
            @can('sorting.reverse')
                <div x-data="{ open: false }" class="mt-4">
                    <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan intake') }}</button>

                    <form method="POST" action="{{ route('sorting.cancel', $intake) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2">
                        @csrf
                        <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}"
                               class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                        <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan pembatalan') }}</button>
                    </form>
                </div>
            @endcan
        @endif
    </div>

    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Item sampah') }}</h3>

    <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3">{{ __('Kategori') }}</th>
                    <th class="px-4 py-3">{{ __('Berat') }}</th>
                    <th class="px-4 py-3">{{ __('Tujuan') }}</th>
                    @if ($showRates)
                        <th class="px-4 py-3">{{ __('Tarif') }}</th>
                        <th class="px-4 py-3">{{ __('Nilai') }}</th>
                    @endif
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Catatan') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($intake->items as $item)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $item->category->name }}</p>
                            <p class="font-mono text-xs text-muted">{{ $item->category->code }}</p>
                        </td>
                        <td class="px-4 py-3 font-medium">{{ $item->formattedWeight() }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-block rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ $item->destinationLabel() }}</span>
                        </td>
                        @if ($showRates)
                            <td class="px-4 py-3 text-xs">
                                @if ($item->rate_snapshot !== null)
                                    {{ $money($item->rate_snapshot) }} / {{ $item->unit }}
                                @else
                                    <span class="text-muted">{{ __('Tarif belum diatur') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-medium">
                                {{ $item->calculated_value !== null ? $money($item->calculated_value) : '—' }}
                            </td>
                        @endif
                        <td class="px-4 py-3 text-xs text-muted">{{ $item->statusLabel() }}</td>
                        <td class="px-4 py-3 text-xs text-muted">
                            {{ $item->notes ?: '—' }}
                            @if ($item->specialRecord)
                                <p class="mt-1 font-mono">{{ __('Catatan B3') }}: {{ $item->specialRecord->record_code }}</p>
                            @endif
                            @if ($item->residualRecord)
                                <p class="mt-1 font-mono">{{ __('Residu') }}: {{ $item->residualRecord->record_code }}</p>
                            @endif
                            @if ($item->organicIntake)
                                <p class="mt-1 font-mono">{{ __('Organik') }}: {{ $item->organicIntake->organic_code }}</p>
                            @endif
                            @if ($item->deposit)
                                <p class="mt-1 font-mono">{{ __('Setoran') }}: {{ $item->deposit->deposit_code }}</p>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
            @if ($showRates && $totalValue > 0)
                <tfoot class="border-t border-line">
                    <tr>
                        <td class="px-4 py-3 text-sm font-semibold" colspan="4">{{ __('Total nilai') }}</td>
                        <td class="px-4 py-3 text-sm font-semibold" colspan="3">{{ $money($totalValue) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
@endsection
