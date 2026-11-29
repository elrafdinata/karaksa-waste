@extends('layouts.app')

@section('title', __('Inventaris'))

@section('content')
    @php
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
        $meId = (int) auth()->id();
        $mine = (int) $count->created_by === $meId;
    @endphp

    @include('inventory._tabs')
    @include('inventory._errors')

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <p class="font-serif text-xl font-semibold">{{ $count->count_code }}</p>
                <p class="text-xs text-muted">{{ $count->location->name }} · {{ $count->created_at->format('d/m/Y H:i') }} · {{ $count->creator?->name ?? '—' }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full px-2 py-0.5 text-xs {{ $count->status === 'approved' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $count->statusLabel() }}</span>
                <a href="{{ route('inventory.counts.index') }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Kembali') }}</a>
            </div>
        </div>
        @if ($count->notes)<p class="mt-3 text-sm">{{ $count->notes }}</p>@endif
        @if ($count->reviewed_at)
            <p class="mt-3 text-xs text-muted">{{ $count->reviewer?->name ?? '—' }} · {{ $count->reviewed_at->format('d/m/Y H:i') }}@if ($count->review_note) · {{ $count->review_note }}@endif</p>
        @endif
    </div>

    <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3">{{ __('Barang') }}</th>
                    <th class="px-4 py-3">{{ __('Stok sistem') }}</th>
                    <th class="px-4 py-3">{{ __('Hasil hitung') }}</th>
                    <th class="px-4 py-3">{{ __('Selisih') }}</th>
                    <th class="px-4 py-3">{{ __('Alasan') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($count->lines as $l)
                    @php $d = (float) $l->difference; @endphp
                    <tr>
                        <td class="px-4 py-3"><p class="font-medium">{{ $l->item->name }}</p><p class="font-mono text-xs text-muted">{{ $l->item->item_code }}</p></td>
                        <td class="px-4 py-3">{{ $qty($l->system_qty) }} {{ $l->item->unit }}</td>
                        <td class="px-4 py-3">{{ $qty($l->counted_qty) }} {{ $l->item->unit }}</td>
                        <td class="px-4 py-3 font-medium {{ $d != 0 ? 'text-red-800' : '' }}">{{ $d > 0 ? '+' : '' }}{{ $qty($d) }}</td>
                        <td class="px-4 py-3 text-xs">{{ $l->note ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($count->status === 'pending')
        <div class="mt-4 flex flex-wrap gap-4">
            @can('inventory.approve')
                @if ($mine)
                    <p class="text-xs text-muted">{{ __('Menunggu persetujuan orang lain.') }}</p>
                @else
                    <form method="POST" action="{{ route('inventory.counts.approve', $count) }}"
                          onsubmit="return confirm(@js(__('Setujui opname ini? Selisih akan dicatat sebagai koreksi stok.')))">
                        @csrf
                        <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Setujui') }}</button>
                    </form>
                    <div x-data="{ open: false }">
                        <button type="button" @click="open = !open" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Tolak') }}</button>
                        <form method="POST" action="{{ route('inventory.counts.reject', $count) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2">
                            @csrf
                            <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan penolakan (wajib)') }}" class="{{ $input }}">
                            <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                        </form>
                    </div>
                @endif
            @endcan
            @can('inventory.create')
                <div x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batalkan') }}</button>
                    <form method="POST" action="{{ route('inventory.counts.cancel', $count) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2">
                        @csrf
                        <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan pembatalan (wajib)') }}" class="{{ $input }}">
                        <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                    </form>
                </div>
            @endcan
        </div>
    @endif
@endsection
