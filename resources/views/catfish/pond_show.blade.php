@extends('layouts.app')

@section('title', $pond->name)

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $num = fn ($v) => number_format((int) $v, 0, ',', '.');
        $kg = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',').' kg';
        $today = now()->toDateString();
        $usable = $pond->isActive();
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

    <a href="{{ route('catfish.ponds.index') }}" class="text-sm underline">{{ __('Kembali ke daftar') }}</a>

    <div class="mt-3 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="font-serif text-xl font-semibold">{{ $pond->name }}</h2>
            <span class="font-mono text-xs text-muted">{{ $pond->pond_code }}</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $usable ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $pond->statusLabel() }}</span>
        </div>

        <div class="mt-4 grid gap-4 text-sm sm:grid-cols-3">
            <div>
                <p class="text-xs text-muted">{{ __('Populasi') }} @if ($isEstimate)<span class="rounded-full border border-line px-1.5 py-0.5 text-xs">{{ __('estimasi') }}</span>@endif</p>
                <p class="font-serif text-2xl font-semibold">{{ $num($population) }} {{ __('ekor') }}</p>
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Kapasitas') }}</p>
                <p class="font-medium">{{ $pond->capacity_count ? $num($pond->capacity_count).' '.__('ekor') : '—' }}</p>
                @if ($pond->capacity_count && $population > $pond->capacity_count)
                    <p class="text-xs text-red-800">{{ __('Populasi melebihi kapasitas kolam.') }}</p>
                @endif
            </div>
            <div>
                <p class="text-xs text-muted">{{ __('Lokasi') }}</p>
                <p class="font-medium">{{ $pond->location?->name ?? '—' }}</p>
            </div>
        </div>
        @if ($pond->notes)
            <p class="mt-3 text-xs text-muted">{{ $pond->notes }}</p>
        @endif
        <p class="mt-3 text-xs text-muted">{{ __('Populasi lele berupa estimasi. Setiap perubahan tercatat di riwayat, bukan menimpa angka.') }}</p>
    </div>

    @can('catfish.create')
        @if ($usable)
            <div x-data="{ open: null }" class="mt-4">
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="open = open === 'stock' ? null : 'stock'" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Catat tebar') }}</button>
                    <button type="button" @click="open = open === 'observe' ? null : 'observe'" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Catat observasi') }}</button>
                    <button type="button" @click="open = open === 'mortality' ? null : 'mortality'" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Catat kematian') }}</button>
                    <button type="button" @click="open = open === 'harvest' ? null : 'harvest'" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Catat panen') }}</button>
                </div>

                {{-- Tebar --}}
                <form method="POST" action="{{ route('catfish.ponds.stock', $pond) }}" x-show="open === 'stock'" x-cloak class="mt-3 rounded-2xl border border-line bg-surface p-5">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $keys['stock'] }}">
                    <h3 class="text-sm font-semibold">{{ __('Catat tebar') }}</h3>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium">{{ __('Tanggal') }}</label>
                            <input name="stocked_on" type="date" required max="{{ $today }}" value="{{ $today }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="text-sm font-medium">{{ __('Jumlah ekor') }}</label>
                            <input name="initial_count" type="number" required min="1" step="1" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="text-sm font-medium">{{ __('Sumber bibit') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                            <input name="seed_source" type="text" maxlength="150" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="text-sm font-medium">{{ __('Bobot rata-rata (gram)') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                            <input name="avg_weight_g" type="number" min="0.01" step="0.01" class="{{ $field }}">
                        </div>
                    </div>
                    <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="is_estimate" value="1"> {{ __('Jumlah berupa estimasi') }}</label>
                    <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                </form>

                {{-- Observasi --}}
                <form method="POST" action="{{ route('catfish.ponds.observe', $pond) }}" x-show="open === 'observe'" x-cloak class="mt-3 rounded-2xl border border-line bg-surface p-5">
                    @csrf
                    <h3 class="text-sm font-semibold">{{ __('Catat observasi') }}</h3>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium">{{ __('Tanggal') }}</label>
                            <input name="observed_on" type="date" required max="{{ $today }}" value="{{ $today }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="text-sm font-medium">{{ __('Estimasi populasi (ekor)') }}</label>
                            <input name="estimated_population" type="number" required min="0" step="1" value="{{ $population }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="text-sm font-medium">{{ __('Bobot rata-rata (gram)') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                            <input name="avg_weight_g" type="number" min="0.01" step="0.01" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                            <input name="notes" type="text" maxlength="500" class="{{ $field }}">
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-muted">{{ __('Bila estimasi berbeda dari populasi tercatat, selisihnya dicatat sebagai penyesuaian di riwayat populasi.') }}</p>
                    <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                </form>

                {{-- Kematian --}}
                <form method="POST" action="{{ route('catfish.ponds.mortality', $pond) }}" x-show="open === 'mortality'" x-cloak class="mt-3 rounded-2xl border border-line bg-surface p-5">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $keys['mortality'] }}">
                    <h3 class="text-sm font-semibold">{{ __('Catat kematian') }}</h3>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium">{{ __('Tanggal') }}</label>
                            <input name="occurred_on" type="date" required max="{{ $today }}" value="{{ $today }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="text-sm font-medium">{{ __('Jumlah ekor') }}</label>
                            <input name="dead_count" type="number" required min="1" step="1" class="{{ $field }}">
                        </div>
                    </div>
                    <div class="mt-4">
                        <label class="text-sm font-medium">{{ __('Alasan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                        <input name="reason" type="text" required maxlength="500" class="{{ $field }}">
                    </div>
                    <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="is_estimate" value="1"> {{ __('Jumlah berupa estimasi') }}</label>
                    <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                </form>

                {{-- Panen --}}
                <form method="POST" action="{{ route('catfish.ponds.harvest', $pond) }}" x-show="open === 'harvest'" x-cloak class="mt-3 rounded-2xl border border-line bg-surface p-5">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $keys['harvest'] }}">
                    <h3 class="text-sm font-semibold">{{ __('Catat panen') }}</h3>
                    <div class="mt-3 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="text-sm font-medium">{{ __('Tanggal') }}</label>
                            <input name="harvested_on" type="date" required max="{{ $today }}" value="{{ $today }}" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="text-sm font-medium">{{ __('Jumlah ekor') }}</label>
                            <input name="harvest_count" type="number" required min="1" step="1" class="{{ $field }}">
                        </div>
                        <div>
                            <label class="text-sm font-medium">{{ __('Berat (kg)') }}</label>
                            <input name="weight_kg" type="number" required min="0.001" step="0.001" class="{{ $field }}">
                        </div>
                    </div>
                    <label class="mt-3 flex items-center gap-2 text-sm"><input type="checkbox" name="is_estimate" value="1"> {{ __('Jumlah ekor berupa estimasi') }}</label>
                    <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                </form>
            </div>
        @else
            <p class="mt-4 rounded-xl border border-line bg-surface px-4 py-3 text-sm text-muted">{{ __('Kolam nonaktif tidak menerima pencatatan baru.') }}</p>
        @endif
    @endcan

    @foreach ([
        ['title' => __('Riwayat tebar'), 'rows' => $stockings, 'route' => 'catfish.stockings.reverse', 'type' => 'stocking'],
        ['title' => __('Riwayat kematian'), 'rows' => $mortalities, 'route' => 'catfish.mortalities.reverse', 'type' => 'mortality'],
        ['title' => __('Riwayat panen'), 'rows' => $harvests, 'route' => 'catfish.harvests.reverse', 'type' => 'harvest'],
    ] as $section)
        <h3 class="mb-2 mt-6 text-sm font-semibold">{{ $section['title'] }}</h3>

        @if ($section['rows']->isEmpty())
            <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada catatan.') }}</div>
        @else
            <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-4 py-3">{{ __('Kode') }}</th>
                            <th class="px-4 py-3">{{ __('Tanggal') }}</th>
                            <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                            <th class="px-4 py-3">{{ __('Petugas') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($section['rows'] as $r)
                            @php
                                $type = $section['type'];
                                $code = $type === 'stocking' ? $r->stocking_code : ($type === 'mortality' ? $r->mortality_code : $r->harvest_code);
                                $date = $type === 'stocking' ? $r->stocked_on : ($type === 'mortality' ? $r->occurred_on : $r->harvested_on);
                                $count = $type === 'stocking' ? $r->initial_count : ($type === 'mortality' ? $r->dead_count : $r->harvest_count);
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs">{{ $code }}</td>
                                <td class="px-4 py-3 text-xs">{{ $date->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 font-medium">
                                    {{ $num($count) }} {{ __('ekor') }}@if ($r->is_estimate) <span class="text-xs font-normal text-muted">({{ __('estimasi') }})</span>@endif
                                    @if ($type === 'harvest')
                                        <p class="text-xs font-normal text-muted">{{ $kg($r->weight_kg) }}</p>
                                    @elseif ($type === 'mortality')
                                        <p class="text-xs font-normal text-muted">{{ $r->reason }}</p>
                                    @elseif ($r->seed_source)
                                        <p class="text-xs font-normal text-muted">{{ $r->seed_source }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-muted">{{ $r->operator?->name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs {{ $r->status === 'recorded' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $r->statusLabel() }}</span>
                                    @if ($r->reverse_reason)
                                        <p class="mt-1 text-xs text-muted">{{ $r->reverse_reason }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($r->status === 'recorded')
                                        @can('catfish.reverse')
                                            <div x-data="{ open: false }">
                                                <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Reversal') }}</button>
                                                <form method="POST" action="{{ route($section['route'], [$pond, $r]) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                                      onsubmit="return confirm(@js(__('Reversal pencatatan ini? Populasi kolam akan disesuaikan.')))">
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
    @endforeach

    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat pakan maggot') }}</h3>

    @if ($feeds->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada catatan.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode') }}</th>
                        <th class="px-4 py-3">{{ __('Tanggal') }}</th>
                        <th class="px-4 py-3">{{ __('Sumber stok') }}</th>
                        <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($feeds as $f)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $f->out_code }}</td>
                            <td class="px-4 py-3 text-xs">{{ $f->occurred_on->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $f->batch->batch_code }} · {{ $f->product->name }}</td>
                            <td class="px-4 py-3 font-medium">{{ $kg($f->quantity) }}</td>
                            <td class="px-4 py-3 text-xs">{{ $f->statusLabel() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Observasi terakhir') }}</h3>

    @if ($observations->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada catatan.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode') }}</th>
                        <th class="px-4 py-3">{{ __('Tanggal') }}</th>
                        <th class="px-4 py-3">{{ __('Populasi sebelumnya') }}</th>
                        <th class="px-4 py-3">{{ __('Estimasi populasi') }}</th>
                        <th class="px-4 py-3">{{ __('Bobot rata-rata (gram)') }}</th>
                        <th class="px-4 py-3">{{ __('Catatan') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($observations as $o)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $o->observation_code }}</td>
                            <td class="px-4 py-3 text-xs">{{ $o->observed_on->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $num($o->population_before) }}</td>
                            <td class="px-4 py-3 font-medium">{{ $num($o->estimated_population) }}</td>
                            <td class="px-4 py-3 text-xs">{{ $o->avg_weight_g !== null ? rtrim(rtrim(number_format((float) $o->avg_weight_g, 2, ',', '.'), '0'), ',') : '—' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $o->notes ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h3 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat populasi') }}</h3>

    @if ($movements->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada catatan.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Waktu') }}</th>
                        <th class="px-4 py-3">{{ __('Jenis') }}</th>
                        <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                        <th class="px-4 py-3">{{ __('Populasi setelahnya') }}</th>
                        <th class="px-4 py-3">{{ __('Keterangan') }}</th>
                        <th class="px-4 py-3">{{ __('Petugas') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($movements as $m)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $m->occurred_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-xs">{{ $m->typeLabel() }}</td>
                            <td class="px-4 py-3 font-medium">{{ $m->direction === 'in' ? '+' : '−' }} {{ $num($m->count) }}@if ($m->is_estimate) <span class="text-xs font-normal text-muted">({{ __('estimasi') }})</span>@endif</td>
                            <td class="px-4 py-3">{{ $num($m->balance_after) }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $m->reason ?: '—' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $m->actor?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
