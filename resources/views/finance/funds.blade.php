@extends('layouts.app')

@section('title', __('Keuangan'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('finance._tabs')

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-muted">{{ __('Dana mitra yang sudah masuk buku kas dibagi ke modul tujuan dan dipakai lewat pengeluaran kas. Mutasi sisa dana bukan pendapatan baru.') }}</p>
        @can('finance.create')
            <a href="{{ route('finance.funds.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Jadikan sumber dana') }}</a>
        @endcan
    </div>

    @if ($sources->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada sumber dana.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Sumber dana') }}</th>
                        <th class="px-4 py-3">{{ __('Jenis') }}</th>
                        <th class="px-4 py-3">{{ __('Total') }}</th>
                        <th class="px-4 py-3">{{ __('Belum dialokasikan') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($sources as $s)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $s->name }}</p>
                                <p class="font-mono text-xs text-muted">{{ $s->source_code }} · {{ $s->support->partnership->partner->name }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $s->restricted ? __('Terikat') : __('Bebas') }}@if ($s->restricted) · {{ $s->canTransfer() ? __('mutasi diizinkan') : __('tanpa mutasi') }}@endif</td>
                            <td class="px-4 py-3 font-medium">{{ $money($s->total_amount) }}</td>
                            <td class="px-4 py-3">{{ $money($s->unallocated) }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $s->status === 'active' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $s->status === 'active' ? __('Aktif') : __('Dibatalkan') }}</span></td>
                            <td class="px-4 py-3"><a href="{{ route('finance.funds.show', $s) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Rincian') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Anggaran dan alokasi per modul') }} — {{ $year }}</h2>
    <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3">{{ __('Modul') }}</th>
                    <th class="px-4 py-3">{{ __('Anggaran') }}</th>
                    <th class="px-4 py-3">{{ __('Alokasi dana') }}</th>
                    <th class="px-4 py-3">{{ __('Selisih') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($modules as $code => $label)
                    @php $b = (float) ($budgets[$code] ?? 0); $a = (float) ($allocatedByModule[$code] ?? 0); @endphp
                    @if ($b > 0 || $a > 0)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $label }}</td>
                            <td class="px-4 py-3">{{ $money($b) }}</td>
                            <td class="px-4 py-3">{{ $money($a) }}</td>
                            <td class="px-4 py-3">{{ $money($b - $a) }}</td>
                        </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>

    @can('finance.edit')
        <form method="POST" action="{{ route('finance.funds.budgets.store') }}" class="mt-4 max-w-2xl rounded-2xl border border-line bg-surface p-5">
            @csrf
            <p class="text-sm font-semibold">{{ __('Atur anggaran') }}</p>
            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="b_module" class="text-sm font-medium">{{ __('Modul') }}</label>
                    <select id="b_module" name="module" required class="{{ $field }}">
                        @foreach ($modules as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="b_year" class="text-sm font-medium">{{ __('Tahun') }}</label>
                    <input id="b_year" name="year" type="number" required min="2020" max="2100" value="{{ $year }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="b_amount" class="text-sm font-medium">{{ __('Nominal (Rp)') }}</label>
                    <input id="b_amount" name="amount" type="number" required min="0" step="0.01" inputmode="decimal" class="{{ $field }}">
                </div>
            </div>
            <div class="mt-4">
                <label for="b_notes" class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="b_notes" name="notes" type="text" maxlength="255" class="{{ $field }}">
            </div>
            <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan anggaran') }}</button>
        </form>
    @endcan
@endsection
