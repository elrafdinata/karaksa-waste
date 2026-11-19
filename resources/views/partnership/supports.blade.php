@extends('layouts.app')

@section('title', __('Kemitraan'))

@section('content')
    @php
        $money = fn ($value) => \App\Modules\WasteSorting\Models\WasteIntakeItem::money($value);
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('partnership._tabs')
    @include('partnership._errors')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('partnership.supports.index') }}" class="flex flex-1 flex-wrap gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Cari kode, uraian, atau mitra') }}"
                   class="min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            <select name="kind" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua jenis') }}</option>
                <option value="money" @selected($kind === 'money')>{{ __('Uang') }}</option>
                <option value="goods" @selected($kind === 'goods')>{{ __('Barang') }}</option>
                <option value="service" @selected($kind === 'service')>{{ __('Jasa') }}</option>
            </select>
            <select name="status" class="rounded-xl border border-line bg-surface px-3 py-2 text-sm">
                <option value="">{{ __('Semua status') }}</option>
                <option value="recorded" @selected($status === 'recorded')>{{ __('Tercatat') }}</option>
                <option value="cancelled" @selected($status === 'cancelled')>{{ __('Dibatalkan') }}</option>
            </select>
            <button type="submit" class="rounded-xl border border-line px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </form>

        @can('partnership.create')
            <a href="{{ route('partnership.supports.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Catat dukungan') }}</a>
        @endcan
    </div>

    @if ($supports->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada dukungan yang cocok.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode') }}</th>
                        <th class="px-4 py-3">{{ __('Mitra dan uraian') }}</th>
                        <th class="px-4 py-3">{{ __('Nilai') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($supports as $s)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-mono text-xs">{{ $s->support_code }}</p>
                                <p class="text-xs text-muted">{{ $s->received_on->format('d/m/Y') }} · {{ $s->kindLabel() }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ $s->partnership->partner->name }}</p>
                                <p class="text-xs">{{ $s->description }}@if ($s->kind === 'goods') · {{ rtrim(rtrim(number_format((float) $s->quantity, 3, ',', '.'), '0'), ',') }} {{ $s->unit }}@endif</p>
                                <p class="text-xs text-muted">{{ $s->partnership->partnership_code }} · {{ \App\Modules\Partnership\Models\Partnership::modules()[$s->module] ?? $s->module }}</p>
                                @if ($s->purpose)<p class="text-xs text-muted">{{ $s->purpose }}</p>@endif
                            </td>
                            <td class="px-4 py-3 font-medium">
                                {{ $s->amount !== null ? $money($s->amount) : '—' }}
                                @if ($s->kind !== 'money' && $s->amount !== null)<p class="text-xs font-normal text-muted">{{ __('estimasi') }}</p>@endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $s->status === 'recorded' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $s->statusLabel() }}</span>
                                <p class="mt-1 text-xs text-muted">{{ $s->flowLabel() }}</p>
                                @if ($s->cancel_reason)<p class="mt-1 text-xs text-muted">{{ $s->cancel_reason }}</p>@endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($s->status === 'recorded')
                                    @can('partnership.edit')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Batalkan') }}</button>
                                            <form method="POST" action="{{ route('partnership.supports.cancel', $s) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                                  onsubmit="return confirm(@js(__('Batalkan dukungan ini?')))">
                                                @csrf
                                                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}" class="{{ $input }}">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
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

        <div class="mt-4">{{ $supports->links() }}</div>
    @endif
@endsection
