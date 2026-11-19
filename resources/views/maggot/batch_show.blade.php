@extends('layouts.app')

@section('title', $batch->batch_code)

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $qty = fn ($value, $unit = 'kg') => \App\Modules\OrganicMaggot\Models\MaggotBatchMovement::formatQuantity($value, $unit);
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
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

    <a href="{{ route('maggot.batches.index') }}" class="text-sm underline">{{ __('Kembali ke daftar') }}</a>

    <div class="mt-3 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-serif text-xl font-semibold">{{ $batch->batch_code }}</h2>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $batch->isActive() ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $batch->statusLabel() }}</span>
        </div>

        <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <p class="text-xs text-muted">{{ __('Sumber') }}</p>
                <p class="font-medium">{{ $batch->source ?: '—' }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Lokasi') }}</p>
                <p class="font-medium">{{ $batch->location->name }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Mulai') }}</p>
                <p class="font-medium">{{ $batch->started_at->format('d/m/Y') }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Dibuat oleh') }}</p>
                <p class="font-medium">{{ $batch->creator?->name ?? '—' }}</p>
            </div>
            <div class="sm:col-span-2">
                <p class="text-xs text-muted">{{ __('Catatan') }}</p>
                <p class="font-medium">{{ $batch->notes ?: '—' }}</p>
            </div>
        </div>

        @if ($batch->isActive())
            @can('maggot.edit')
                <form method="POST" action="{{ route('maggot.batches.close', $batch) }}" class="mt-4"
                      onsubmit="return confirm(@js(__('Tutup batch ini? Batch yang ditutup tidak menerima panen baru, tetapi stoknya tetap bisa dipakai.')))">
                    @csrf
                    <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Tutup batch') }}</button>
                </form>
            @endcan
        @else
            <p class="mt-4 text-xs text-muted">{{ __('Batch ditutup pada') }} {{ $batch->closed_at?->format('d/m/Y H:i') }}.</p>
        @endif
    </div>

    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Stok batch') }}</h3>
    <p class="mb-2 text-xs text-muted">{{ __('Stok fisik per bentuk produk. Terpisah dari saldo kredit nasabah.') }}</p>

    @if ($stock->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada stok di batch ini.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Produk') }}</th>
                        <th class="px-4 py-3">{{ __('Stok') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($stock as $row)
                        <tr>
                            <td class="px-4 py-3">{{ $row->product->name }}</td>
                            <td class="px-4 py-3 font-medium">{{ $qty($row->balance_after, $row->unit) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($batch->isActive())
        @can('maggot.create')
            <form method="POST" action="{{ route('maggot.batches.harvest', $batch) }}" class="mt-4 rounded-2xl border border-line bg-surface p-5">
                @csrf
                <h3 class="text-sm font-semibold">{{ __('Catat panen') }}</h3>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="product_id" class="text-sm font-medium">{{ __('Produk') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <select id="product_id" name="product_id" required class="{{ $field }}">
                            <option value="">{{ __('— pilih —') }}</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected((int) old('product_id') === $product->id)>{{ $product->name }} ({{ $product->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="quantity" class="text-sm font-medium">{{ __('Jumlah') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="quantity" name="quantity" type="number" required min="0.001" step="0.001" inputmode="decimal" value="{{ old('quantity') }}" class="{{ $field }}">
                    </div>
                    <div>
                        <label for="harvested_at" class="text-sm font-medium">{{ __('Tanggal panen') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input id="harvested_at" name="harvested_at" type="date" required max="{{ now()->toDateString() }}" value="{{ old('harvested_at', now()->toDateString()) }}" class="{{ $field }}">
                    </div>
                </div>
                <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan panen') }}</button>
            </form>
        @endcan
    @endif

    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat panen') }}</h3>

    @if ($harvests->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada panen.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Tanggal panen') }}</th>
                        <th class="px-4 py-3">{{ __('Produk') }}</th>
                        <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                        <th class="px-4 py-3">{{ __('Petugas') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($harvests as $h)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $h->harvested_at->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $h->product->name }}</td>
                            <td class="px-4 py-3 font-medium">{{ $qty($h->quantity, $h->product->unit) }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $h->operator?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $h->status === 'recorded' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $h->statusLabel() }}</span>
                                @if ($h->reverse_reason)
                                    <p class="mt-1 text-xs text-muted">{{ $h->reverse_reason }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($h->status === 'recorded')
                                    @can('maggot.reverse')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Reversal') }}</button>
                                            <form method="POST" action="{{ route('maggot.batches.harvests.reverse', [$batch, $h]) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                                  onsubmit="return confirm(@js(__('Reversal panen ini? Stok batch akan berkurang.')))">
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

    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat pergerakan stok') }}</h3>

    @if ($movements->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada pergerakan stok.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Waktu') }}</th>
                        <th class="px-4 py-3">{{ __('Jenis') }}</th>
                        <th class="px-4 py-3">{{ __('Produk') }}</th>
                        <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                        <th class="px-4 py-3">{{ __('Stok setelahnya') }}</th>
                        <th class="px-4 py-3">{{ __('Keterangan') }}</th>
                        <th class="px-4 py-3">{{ __('Petugas') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($movements as $m)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $m->occurred_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $m->typeLabel() }}</td>
                            <td class="px-4 py-3 text-xs">{{ $m->product->name }}</td>
                            <td class="px-4 py-3 font-medium">{{ $m->direction === 'in' ? '+' : '−' }} {{ $qty($m->quantity, $m->unit) }}</td>
                            <td class="px-4 py-3">{{ $qty($m->balance_after, $m->unit) }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $m->reason ?: ($m->counterparty ?: '—') }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $m->actor?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
