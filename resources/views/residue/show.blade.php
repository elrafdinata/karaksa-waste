@extends('layouts.app')

@section('title', $record->record_code)

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $weight = fn ($value) => \App\Modules\Residue\Models\ResidualRecord::formatWeight($value);
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('residue._notice')

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <a href="{{ route('residue.index') }}" class="text-sm underline">{{ __('Kembali ke daftar') }}</a>

    <div class="mt-3 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-serif text-xl font-semibold">{{ $record->record_code }}</h2>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $record->status === 'stored' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $record->statusLabel() }}</span>
        </div>

        <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <p class="text-xs text-muted">{{ __('Sumber') }}</p>
                <p class="font-medium">{{ $record->item->intake->sourceDisplayName() }}</p>
                <p class="text-xs text-muted">{{ $record->item->intake->sourceTypeLabel() }} · {{ $record->item->intake->intake_code }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Waktu terima') }}</p>
                <p class="font-medium">{{ $record->received_at->format('d/m/Y H:i') }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Kategori') }}</p>
                <p class="font-medium">{{ $record->category->name }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Berat ditimbang') }}</p>
                <p class="font-medium">{{ $weight($record->weight) }}</p>
            </div>

            @if ($record->status === 'stored')
                <div>
                    <p class="text-xs text-muted">{{ __('Berat diterima') }}</p>
                    <p class="font-medium">{{ $weight($record->accepted_weight) }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted">{{ __('Sisa residu') }}</p>
                    <p class="font-serif text-xl font-semibold">{{ $weight($remaining) }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted">{{ __('Lokasi') }}</p>
                    <p class="font-medium">{{ $record->location?->name ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted">{{ __('Tindakan penanganan') }}</p>
                    <p class="font-medium">{{ $record->handling_method }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs text-muted">{{ __('Bukti (referensi)') }}</p>
                    <p class="font-medium">{{ $record->evidence_note ?: '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted">{{ __('Dikonfirmasi oleh') }}</p>
                    <p class="font-medium">{{ $record->confirmer?->name ?? '—' }}</p>
                    <p class="text-xs text-muted">{{ $record->confirmed_at?->format('d/m/Y H:i') }}</p>
                </div>
            @endif

            @if ($record->status === 'cancelled')
                <div class="sm:col-span-2">
                    <p class="text-xs text-muted">{{ __('Alasan pembatalan') }}</p>
                    <p class="font-medium">{{ $record->cancel_reason }}</p>
                </div>
            @endif
        </div>
    </div>

    @if ($record->status === 'pending')
        @can('residue.edit')
            <form method="POST" action="{{ route('residue.confirm', $record) }}" class="mt-4 rounded-2xl border border-line bg-surface p-5">
                @csrf
                <h3 class="text-sm font-semibold">{{ __('Verifikasi residu') }}</h3>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="accepted_weight" class="text-sm font-medium">{{ __('Berat diterima') }} (kg) <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="accepted_weight" name="accepted_weight" type="number" required min="0.001" max="{{ (float) $record->weight }}" step="0.001" inputmode="decimal" value="{{ old('accepted_weight', (float) $record->weight) }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="location_id" class="text-sm font-medium">{{ __('Lokasi') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <select id="location_id" name="location_id" required class="{{ $field }}">
                            <option value="">{{ __('— pilih —') }}</option>
                            @foreach ($locations as $location)
                                <option value="{{ $location->id }}" @selected((int) old('location_id') === $location->id)>{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-4">
                    <label for="handling_method" class="text-sm font-medium">{{ __('Tindakan penanganan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="handling_method" name="handling_method" type="text" required maxlength="200" value="{{ old('handling_method') }}" class="{{ $field }}">
                    <p class="mt-1 text-xs text-muted">{{ __('Contoh: dikumpulkan untuk diserahkan ke pengangkut.') }}</p>
                </div>
                <div class="mt-4">
                    <label for="evidence_note" class="text-sm font-medium">{{ __('Bukti (referensi)') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                    <input id="evidence_note" name="evidence_note" type="text" maxlength="1000" value="{{ old('evidence_note') }}" class="{{ $field }}">
                </div>
                <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Konfirmasi') }}</button>
            </form>
        @endcan
    @endif

    @if ($record->status === 'stored')
        @can('residue.create')
            @if ((float) $remaining > 0)
                <form method="POST" action="{{ route('residue.dispose', $record) }}" class="mt-4 rounded-2xl border border-line bg-surface p-5">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">
                    <h3 class="text-sm font-semibold">{{ __('Catat pembuangan atau penyerahan') }}</h3>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="disposal_date" class="text-sm font-medium">{{ __('Tanggal pembuangan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                            <input id="disposal_date" name="disposal_date" type="date" required max="{{ now()->toDateString() }}" value="{{ old('disposal_date', now()->toDateString()) }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label for="quantity" class="text-sm font-medium">{{ __('Jumlah (kg)') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                            <input id="quantity" name="quantity" type="number" required min="0.001" max="{{ (float) $remaining }}" step="0.001" inputmode="decimal" value="{{ old('quantity') }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label for="destination" class="text-sm font-medium">{{ __('Tujuan atau penyedia') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                            <input id="destination" name="destination" type="text" required maxlength="150" value="{{ old('destination') }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label for="document_reference" class="text-sm font-medium">{{ __('Referensi dokumen') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                            <input id="document_reference" name="document_reference" type="text" maxlength="150" value="{{ old('document_reference') }}" class="{{ $field }}">
                        </div>
                    </div>
                    <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan pembuangan') }}</button>
                </form>
            @endif
        @endcan

        <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat pembuangan') }}</h3>

        @if ($disposals->isEmpty())
            <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada pembuangan.') }}</div>
        @else
            <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-4 py-3">{{ __('Kode') }}</th>
                            <th class="px-4 py-3">{{ __('Tanggal pembuangan') }}</th>
                            <th class="px-4 py-3">{{ __('Tujuan atau penyedia') }}</th>
                            <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($disposals as $d)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs">{{ $d->disposal_code }}</td>
                                <td class="px-4 py-3 text-xs">{{ $d->disposal_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-xs">
                                    {{ $d->destination }}
                                    @if ($d->document_reference)
                                        <p class="text-muted">{{ $d->document_reference }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-medium">{{ $weight($d->quantity) }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs {{ $d->status === 'recorded' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $d->statusLabel() }}</span>
                                    @if ($d->reverse_reason)
                                        <p class="mt-1 text-xs text-muted">{{ $d->reverse_reason }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($d->status === 'recorded')
                                        @can('residue.reverse')
                                            <div x-data="{ open: false }">
                                                <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Reversal') }}</button>
                                                <form method="POST" action="{{ route('residue.disposals.reverse', [$record, $d]) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                                      onsubmit="return confirm(@js(__('Reversal pembuangan ini? Sisa residu akan bertambah.')))">
                                                    @csrf
                                                    <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan reversal (wajib)') }}" class="{{ $input }}">
                                                    <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan reversal') }}</button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-xs text-muted">—</span>
                                        @endcan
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
    @endif
@endsection
