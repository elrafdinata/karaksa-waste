@extends('layouts.app')

@section('title', __('Inventaris'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
        $meId = (int) auth()->id();
        $mine = (int) $pr->requested_by === $meId;
        $estimateTotal = $pr->items->sum(fn ($l) => (float) $l->quantity * (float) $l->estimated_price);
    @endphp

    @include('inventory._tabs')
    @include('inventory._errors')

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <p class="font-serif text-xl font-semibold">{{ $pr->request_code }}</p>
                <p class="text-xs text-muted">{{ $pr->moduleLabel() }} · {{ $pr->created_at->format('d/m/Y H:i') }} · {{ $pr->requester?->name ?? '—' }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full px-2 py-0.5 text-xs {{ in_array($pr->status, ['approved', 'purchased', 'completed'], true) ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $pr->statusLabel() }}</span>
                <a href="{{ route('inventory.procurement.index') }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Kembali') }}</a>
            </div>
        </div>
        <p class="mt-3 text-sm">{{ $pr->purpose }}</p>
        @if ($pr->cancel_reason)<p class="mt-2 text-xs text-muted">{{ __('Alasan pembatalan') }}: {{ $pr->cancel_reason }}</p>@endif
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3">{{ __('Barang') }}</th>
                    <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                    <th class="px-4 py-3">{{ __('Harga satuan perkiraan (Rp)') }}</th>
                    <th class="px-4 py-3">{{ __('Sisa belum diterima') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($pr->items as $l)
                    <tr>
                        <td class="px-4 py-3"><p class="font-medium">{{ $l->item->name }}</p><p class="font-mono text-xs text-muted">{{ $l->item->item_code }}</p></td>
                        <td class="px-4 py-3">{{ $qty($l->quantity) }} {{ $l->item->unit }}</td>
                        <td class="px-4 py-3">{{ $money($l->estimated_price) }}</td>
                        <td class="px-4 py-3">{{ $activePurchase ? $qty(($remaining[$l->item_id] ?? 0) / 1000).' '.$l->item->unit : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="mt-2 text-xs text-muted">{{ __('Perkiraan total') }}: {{ $money($estimateTotal) }}</p>

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Pemeriksaan anggaran') }} ({{ __('informasi') }})</h2>
    <div class="grid gap-4 rounded-2xl border border-line bg-surface p-5 text-sm sm:grid-cols-4">
        <div><p class="text-xs text-muted">{{ __('Anggaran modul') }} {{ $review['year'] }}</p><p class="font-medium">{{ $review['budget'] === null ? __('Belum diatur') : $money($review['budget']) }}</p></div>
        <div><p class="text-xs text-muted">{{ __('Permintaan lain yang disetujui') }}</p><p class="font-medium">{{ $money($review['committed']) }}</p></div>
        <div><p class="text-xs text-muted">{{ __('Perkiraan permintaan ini') }}</p><p class="font-medium">{{ $money($review['estimate']) }}</p></div>
        <div><p class="text-xs text-muted">{{ __('Sisa anggaran') }}</p><p class="font-medium {{ $review['remaining'] !== null && (float) $review['remaining'] < 0 ? 'text-red-800' : '' }}">{{ $review['remaining'] === null ? '—' : $money($review['remaining']) }}</p></div>
    </div>

    @if ($pr->approvals->isNotEmpty())
        <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Keputusan') }}</h2>
        <ul class="rounded-2xl border border-line bg-surface p-4 text-xs">
            @foreach ($pr->approvals as $a)
                <li>{{ $a->decided_at->format('d/m/Y H:i') }} · {{ $a->approver?->name ?? '—' }} · {{ $a->decision === 'approve' ? __('Menyetujui') : __('Menolak') }}@if ($a->reason) · {{ $a->reason }}@endif</li>
            @endforeach
        </ul>
    @endif

    @if ($pr->status === 'pending')
        <div class="mt-4 flex flex-wrap gap-4">
            @can('inventory.approve')
                @if ($mine)
                    <p class="text-xs text-muted">{{ __('Menunggu persetujuan orang lain.') }}</p>
                @else
                    <form method="POST" action="{{ route('inventory.procurement.approve', $pr) }}"
                          onsubmit="return confirm(@js(__('Setujui permintaan ini? Stok dan kas belum berubah.')))">
                        @csrf
                        <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Setujui') }}</button>
                    </form>
                    <div x-data="{ open: false }">
                        <button type="button" @click="open = !open" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Tolak') }}</button>
                        <form method="POST" action="{{ route('inventory.procurement.reject', $pr) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2">
                            @csrf
                            <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan penolakan (wajib)') }}" class="{{ $input }}">
                            <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                        </form>
                    </div>
                @endif
            @endcan
        </div>
    @endif

    @if (in_array($pr->status, ['pending', 'approved'], true))
        @can('inventory.create')
            <div x-data="{ open: false }" class="mt-4">
                <button type="button" @click="open = !open" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batalkan permintaan') }}</button>
                <form method="POST" action="{{ route('inventory.procurement.cancel', $pr) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2">
                    @csrf
                    <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}" class="{{ $input }}">
                    <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                </form>
            </div>
        @endcan
    @endif

    @if ($pr->status === 'approved')
        @can('inventory.create')
            <form method="POST" action="{{ route('inventory.procurement.purchase', $pr) }}" class="mt-6 max-w-2xl rounded-2xl border border-line bg-surface p-5">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                <p class="text-sm font-semibold">{{ __('Catat pembelian') }}</p>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="vendor" class="text-sm font-medium">{{ __('Penyedia') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="vendor" name="vendor" type="text" required maxlength="150" value="{{ old('vendor') }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="purchased_on" class="text-sm font-medium">{{ __('Tanggal pembelian') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="purchased_on" name="purchased_on" type="date" required max="{{ now()->toDateString() }}" value="{{ old('purchased_on', now()->toDateString()) }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="total_amount" class="text-sm font-medium">{{ __('Total pembelian (Rp)') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="total_amount" name="total_amount" type="number" required min="0.01" step="0.01" inputmode="decimal" value="{{ old('total_amount') }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="evidence_note" class="text-sm font-medium">{{ __('Bukti atau nomor nota') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                        <input id="evidence_note" name="evidence_note" type="text" maxlength="255" value="{{ old('evidence_note') }}" class="{{ $field }}">
                    </div>
                </div>
                <p class="mt-3 text-xs text-muted">{{ __('Pembelian belum menyentuh kas. Catat ke kas dilakukan di menu Keuangan, tab Belum Dicatat ke Kas.') }}</p>
                <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan pembelian') }}</button>
            </form>
        @endcan
    @endif

    @foreach ($purchases as $p)
        <div class="mt-6 rounded-2xl border border-line bg-surface p-5">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <p class="text-sm font-semibold">{{ $p->purchase_code }} · {{ $p->vendor }}</p>
                    <p class="text-xs text-muted">{{ $p->purchased_on->format('d/m/Y') }} · {{ $money($p->total_amount) }}@if ($p->evidence_note) · {{ $p->evidence_note }}@endif</p>
                </div>
                <span class="rounded-full px-2 py-0.5 text-xs {{ $p->status === 'recorded' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $p->status === 'recorded' ? __('Tercatat') : __('Dibatalkan') }}</span>
            </div>
            <p class="mt-2 text-xs text-muted">
                @if ($p->status === 'cancelled')
                    {{ $p->cancel_reason }}
                @elseif ($p->cash_transaction_id)
                    {{ __('Sudah dicatat ke kas.') }}
                @else
                    {{ __('Belum dicatat ke kas.') }}
                @endif
            </p>

            @if ($p->receipts->isNotEmpty())
                <div class="mt-4 overflow-x-auto rounded-xl border border-line">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-3 py-2">{{ __('Penerimaan') }}</th>
                                <th class="px-3 py-2">{{ __('Barang') }}</th>
                                <th class="px-3 py-2">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($p->receipts as $r)
                                <tr>
                                    <td class="px-3 py-2 text-xs"><p class="font-mono">{{ $r->receipt_code }}</p><p class="text-muted">{{ $r->received_on->format('d/m/Y') }} · {{ $r->location->name }} · {{ $r->receiver?->name ?? '—' }}</p></td>
                                    <td class="px-3 py-2 text-xs">@foreach ($r->items as $ri){{ $ri->item->name }}: {{ $qty($ri->quantity_received) }} {{ $ri->item->unit }}@if (! $loop->last), @endif @endforeach</td>
                                    <td class="px-3 py-2">
                                        @if ($r->status === 'reversed')
                                            <span class="rounded-full border border-line px-2 py-0.5 text-xs text-muted">{{ __('Dibatalkan') }}</span>
                                            <p class="mt-1 text-xs text-muted">{{ $r->reverse_reason }}</p>
                                        @else
                                            @can('inventory.reverse')
                                                <div x-data="{ open: false }">
                                                    <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan penerimaan') }}</button>
                                                    <form method="POST" action="{{ route('inventory.procurement.receipt.cancel', $r) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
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

            @if ($p->status === 'recorded')
                @can('inventory.reverse')
                    <div x-data="{ open: false }" class="mt-4">
                        <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan pembelian') }}</button>
                        <form method="POST" action="{{ route('inventory.procurement.purchase.cancel', $p) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                              onsubmit="return confirm(@js(__('Batalkan pembelian ini?')))">
                            @csrf
                            <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}" class="{{ $input }}">
                            <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                        </form>
                    </div>
                @endcan

                @can('inventory.create')
                    @if (collect($remaining)->contains(fn ($m) => $m > 0))
                        <form method="POST" action="{{ route('inventory.procurement.receive', $p) }}" class="mt-5 rounded-xl border border-line p-4">
                            @csrf
                            <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <p class="text-sm font-semibold">{{ __('Terima barang') }}</p>
                            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="location_id_{{ $p->id }}" class="text-sm font-medium">{{ __('Lokasi penyimpanan') }}</label>
                                    <select id="location_id_{{ $p->id }}" name="location_id" required class="{{ $field }}">
                                        <option value="">{{ __('— pilih —') }}</option>
                                        @foreach ($locations as $loc)
                                            <option value="{{ $loc->id }}" @selected((int) old('location_id') === $loc->id)>{{ $loc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="received_on_{{ $p->id }}" class="text-sm font-medium">{{ __('Tanggal penerimaan') }}</label>
                                    <input id="received_on_{{ $p->id }}" name="received_on" type="date" required max="{{ now()->toDateString() }}" value="{{ old('received_on', now()->toDateString()) }}" class="{{ $field }}">
                                </div>
                            </div>
                            <div class="mt-3 space-y-2">
                                @foreach ($pr->items as $l)
                                    @if (($remaining[$l->item_id] ?? 0) > 0)
                                        <div class="flex items-center gap-3 text-sm">
                                            <label for="qty_{{ $p->id }}_{{ $l->item_id }}" class="min-w-0 flex-1">{{ $l->item->name }} <span class="text-xs text-muted">({{ __('sisa') }} {{ $qty(($remaining[$l->item_id]) / 1000) }} {{ $l->item->unit }})</span></label>
                                            <input id="qty_{{ $p->id }}_{{ $l->item_id }}" type="number" min="0" step="0.001" inputmode="decimal" name="qty[{{ $l->item_id }}]" value="{{ old('qty.'.$l->item_id) }}" class="w-32 rounded-xl border border-line bg-page px-2 py-1.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                            <div class="mt-3">
                                <label for="notes_{{ $p->id }}" class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                                <input id="notes_{{ $p->id }}" name="notes" type="text" maxlength="1000" value="{{ old('notes') }}" class="{{ $field }}">
                            </div>
                            <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan penerimaan') }}</button>
                        </form>
                    @endif
                @endcan
            @endif
        </div>
    @endforeach
@endsection
