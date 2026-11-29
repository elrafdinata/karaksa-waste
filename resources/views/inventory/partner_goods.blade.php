@extends('layouts.app')

@section('title', __('Inventaris'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
    @endphp

    @include('inventory._tabs')
    @include('inventory._errors')

    <p class="mb-4 text-sm text-muted">{{ __('Dukungan mitra berupa barang diterima ke stok lewat tombol di sini setelah diperiksa. Penerimaan barang bukan pendapatan dan tidak menyentuh kas.') }}</p>

    <h2 class="mb-2 text-sm font-semibold">{{ __('Menunggu diterima ke stok') }}</h2>
    @if ($pending->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Tidak ada dukungan barang yang menunggu.') }}</div>
    @else
        <div class="space-y-4">
            @foreach ($pending as $s)
                <div class="rounded-2xl border border-line bg-surface p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold">{{ $s->description }}</p>
                            <p class="font-mono text-xs text-muted">{{ $s->support_code }} · {{ $s->partnership->partner->name }} · {{ $s->received_on->format('d/m/Y') }}</p>
                        </div>
                        <div class="text-right text-xs">
                            <p>{{ __('Jumlah dukungan') }}: <span class="font-medium">{{ $qty($s->quantity) }} {{ $s->unit }}</span></p>
                            <p>{{ __('Sisa belum diterima') }}: <span class="font-medium">{{ $qty($s->remaining_milli / 1000) }} {{ $s->unit }}</span></p>
                            @if ($s->item_condition)<p class="text-muted">{{ __('Kondisi dilaporkan') }}: {{ $s->item_condition }}</p>@endif
                        </div>
                    </div>

                    @can('inventory.create')
                        <div x-data="{ open: false }" class="mt-3">
                            <button type="button" @click="open = !open" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Terima ke stok') }}</button>
                            <form method="POST" action="{{ route('inventory.partner_goods.receive', $s) }}" x-show="open" x-cloak class="mt-3 rounded-xl border border-line p-4"
                                  onsubmit="return confirm(@js(__('Terima barang ini ke stok? Stok akan bertambah.')))">
                                @csrf
                                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label for="item_{{ $s->id }}" class="text-sm font-medium">{{ __('Barang di inventaris') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                                        <select id="item_{{ $s->id }}" name="item_id" required class="{{ $field }}">
                                            <option value="">{{ __('— pilih —') }}</option>
                                            @foreach ($items as $i)
                                                <option value="{{ $i->id }}">{{ $i->item_code }} — {{ $i->name }} ({{ $i->unit }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="loc_{{ $s->id }}" class="text-sm font-medium">{{ __('Lokasi penyimpanan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                                        <select id="loc_{{ $s->id }}" name="location_id" required class="{{ $field }}">
                                            <option value="">{{ __('— pilih —') }}</option>
                                            @foreach ($locations as $l)
                                                <option value="{{ $l->id }}">{{ $l->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="qty_{{ $s->id }}" class="text-sm font-medium">{{ __('Jumlah diterima') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                                        <input id="qty_{{ $s->id }}" name="quantity" type="number" required min="0.001" step="0.001" inputmode="decimal" value="{{ $s->remaining_milli / 1000 }}" class="{{ $field }}">
                                        <p class="mt-1 text-xs text-muted">{{ __('Satuan dukungan') }}: {{ $s->unit }}. {{ __('Pastikan sama dengan satuan barang di inventaris.') }}</p>
                                    </div>
                                    <div>
                                        <label for="on_{{ $s->id }}" class="text-sm font-medium">{{ __('Tanggal penerimaan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                                        <input id="on_{{ $s->id }}" name="received_on" type="date" required max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="{{ $field }}">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="cond_{{ $s->id }}" class="text-sm font-medium">{{ __('Hasil pemeriksaan kondisi') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                                        <input id="cond_{{ $s->id }}" name="condition_note" type="text" maxlength="255" class="{{ $field }}">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="notes_{{ $s->id }}" class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                                        <input id="notes_{{ $s->id }}" name="notes" type="text" maxlength="1000" class="{{ $field }}">
                                    </div>
                                </div>
                                <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan penerimaan') }}</button>
                            </form>
                        </div>
                    @endcan
                </div>
            @endforeach
        </div>
    @endif

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat penerimaan') }}</h2>
    @if ($receipts->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada penerimaan.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Penerimaan') }}</th>
                        <th class="px-4 py-3">{{ __('Dukungan') }}</th>
                        <th class="px-4 py-3">{{ __('Barang') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($receipts as $r)
                        <tr>
                            <td class="px-4 py-3 text-xs"><p class="font-mono">{{ $r->receipt_code }}</p><p class="text-muted">{{ $r->received_on->format('d/m/Y') }} · {{ $r->receiver?->name ?? '—' }}</p></td>
                            <td class="px-4 py-3 text-xs">{{ $r->support->description }}<p class="font-mono text-muted">{{ $r->support->support_code }} · {{ $r->support->partnership->partner->name }}</p></td>
                            <td class="px-4 py-3 text-xs">{{ $r->item->name }}: {{ $qty($r->quantity) }} {{ $r->item->unit }} → {{ $r->location->name }}@if ($r->condition_note)<p class="text-muted">{{ $r->condition_note }}</p>@endif</td>
                            <td class="px-4 py-3">
                                @if ($r->status === 'reversed')
                                    <span class="rounded-full border border-line px-2 py-0.5 text-xs text-muted">{{ __('Dibatalkan') }}</span>
                                    <p class="mt-1 text-xs text-muted">{{ $r->reverse_reason }}</p>
                                @else
                                    @can('inventory.reverse')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan penerimaan') }}</button>
                                            <form method="POST" action="{{ route('inventory.partner_goods.cancel', $r) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                                  onsubmit="return confirm(@js(__('Batalkan penerimaan ini? Stok akan dikurangi kembali.')))">
                                                @csrf
                                                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}" class="{{ $input }}">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-muted">—</span>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
