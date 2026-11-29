@extends('layouts.app')

@section('title', __('Laporan :name', ['name' => $report['title']]))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $today = now();
        $presets = [
            __('Hari ini') => [$today->toDateString(), $today->toDateString(), 'day'],
            __('Minggu ini') => [$today->copy()->startOfWeek()->toDateString(), $today->toDateString(), 'day'],
            __('Bulan ini') => [$today->copy()->startOfMonth()->toDateString(), $today->toDateString(), 'day'],
            __('Tahun ini') => [$today->copy()->startOfYear()->toDateString(), $today->toDateString(), 'month'],
        ];
        $query = ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'group' => $group];
    @endphp

    <p class="mb-3 text-sm"><a href="{{ route('reports.index') }}" class="underline">{{ __('Semua laporan') }}</a></p>

    @if ($errors->any() || $error)
        <div class="mb-4 rounded-2xl border border-red-300 bg-red-50 p-4 text-sm text-red-800" role="alert">
            {{ $error ?? $errors->first() }}
        </div>
    @endif

    <div class="mb-3 flex flex-wrap gap-2 text-sm">
        @foreach ($presets as $label => [$pf, $pt, $pg])
            <a href="{{ route('reports.show', ['report' => $key, 'from' => $pf, 'to' => $pt, 'group' => $pg]) }}" class="rounded-xl border border-line px-3 py-1.5 hover:bg-brand-soft">{{ $label }}</a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('reports.show', $key) }}" class="mb-4 grid gap-3 rounded-2xl border border-line bg-surface p-4 sm:grid-cols-4">
        <div>
            <label for="from" class="text-sm font-medium">{{ __('Dari tanggal') }}</label>
            <input id="from" name="from" type="date" value="{{ $from->toDateString() }}" class="{{ $field }}">
        </div>
        <div>
            <label for="to" class="text-sm font-medium">{{ __('Sampai tanggal') }}</label>
            <input id="to" name="to" type="date" value="{{ $to->toDateString() }}" class="{{ $field }}">
        </div>
        <div>
            <div class="flex items-center">
                <label for="group" class="text-sm font-medium">{{ __('Kelompokkan per') }}</label>
                <x-help-tip :text="__('Menentukan baris tabel per periode: per hari, minggu, bulan, atau tahun. Total di baris bawah tidak berubah.')" />
            </div>
            <select id="group" name="group" class="{{ $field }}">
                <option value="day" @selected($group === 'day')>{{ __('Hari') }}</option>
                <option value="week" @selected($group === 'week')>{{ __('Minggu') }}</option>
                <option value="month" @selected($group === 'month')>{{ __('Bulan') }}</option>
                <option value="year" @selected($group === 'year')>{{ __('Tahun') }}</option>
            </select>
        </div>
        <div class="flex items-end"><button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Tampilkan') }}</button></div>
    </form>

    @can('reports.export')
        @unless ($error)
            <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
                <span class="text-muted">{{ __('Unduh:') }}</span>
                <x-help-tip :text="__('Isi file sama dengan tabel di layar dan mengikuti filter yang dipilih. Setiap unduhan tercatat di log audit.')" />
                @foreach (['pdf' => 'PDF', 'xlsx' => 'Excel', 'csv' => 'CSV'] as $f => $label)
                    @if ($formats[$f])
                        <a href="{{ route('reports.export', ['report' => $key, 'format' => $f] + $query) }}" class="rounded-xl border border-line px-3 py-1.5 hover:bg-brand-soft">{{ $label }}</a>
                    @else
                        <span class="rounded-xl border border-line px-3 py-1.5 text-muted" title="{{ __('Paket belum terpasang') }}">{{ $label }} ({{ __('belum tersedia') }})</span>
                    @endif
                @endforeach
            </div>
        @endunless
    @endcan

    @foreach ($report['tables'] as $t)
        <section class="mb-4 rounded-2xl border border-line bg-surface p-4">
            <h2 class="text-sm font-semibold">{{ $t['title'] }}</h2>
            @if (empty($t['rows']))
                <p class="mt-2 text-sm text-muted">{{ __('Tidak ada data pada periode ini.') }}</p>
            @else
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                            <tr>
                                @foreach ($t['columns'] as $c)
                                    <th class="px-3 py-2 {{ $c['type'] === 'text' ? '' : 'text-right' }}">{{ $c['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($t['rows'] as $row)
                                <tr>
                                    @foreach ($row as $i => $v)
                                        <td class="px-3 py-2 {{ $t['columns'][$i]['type'] === 'text' ? '' : 'text-right tabular-nums' }}">{{ \App\Modules\Reports\Services\ReportBuilder::format($t['columns'][$i]['type'], $v) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        @if ($t['total'])
                            <tfoot class="border-t border-line font-semibold">
                                <tr>
                                    @foreach ($t['total'] as $i => $v)
                                        <td class="px-3 py-2 {{ $t['columns'][$i]['type'] === 'text' ? '' : 'text-right tabular-nums' }}">{{ \App\Modules\Reports\Services\ReportBuilder::format($t['columns'][$i]['type'], $v) }}</td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            @endif
        </section>
    @endforeach
@endsection
