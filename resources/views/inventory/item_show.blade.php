@extends('layouts.app')

@section('title', __('Inventaris'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
        $total = (float) $stocks->sum('quantity');
    @endphp

    @include('inventory._tabs')
    @include('inventory._errors')

    <div class="mb-4 rounded-2xl border border-line bg-surface p-5">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <p class="font-serif text-xl font-semibold">{{ $item->name }}</p>
                <p class="font-mono text-xs text-muted">{{ $item->item_code }} · {{ $item->category->name }}@if (! $item->is_active) · {{ __('Nonaktif') }}@endif</p>
            </div>
            <div class="flex gap-2">
                @can('inventory.create')
                    <a href="{{ route('inventory.movements.create', ['item' => $item->id]) }}" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Catat pergerakan') }}</a>
                @endcan
                <a href="{{ route('inventory.index') }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Kembali') }}</a>
            </div>
        </div>
        <div class="mt-4 grid gap-4 text-sm sm:grid-cols-3">
            <div><p class="text-xs text-muted">{{ __('Stok total') }}</p><p class="font-medium">{{ $qty($total) }} {{ $item->unit }}</p></div>
            <div><p class="text-xs text-muted">{{ __('Stok minimum') }}</p><p class="font-medium">{{ (float) $item->min_stock > 0 ? $qty($item->min_stock).' '.$item->unit : '—' }}</p></div>
            <div><p class="text-xs text-muted">{{ __('Satuan') }}</p><p class="font-medium">{{ $item->unit }}</p></div>
            @if ($item->description)<div class="sm:col-span-3"><p class="text-xs text-muted">{{ __('Keterangan') }}</p><p>{{ $item->description }}</p></div>@endif
        </div>
    </div>

    <h2 class="mb-2 text-sm font-semibold">{{ __('Stok per lokasi') }}</h2>
    @if ($stocks->where('quantity', '>', 0)->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada stok di lokasi mana pun.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr><th class="px-4 py-3">{{ __('Lokasi') }}</th><th class="px-4 py-3">{{ __('Stok') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($stocks->where('quantity', '>', 0) as $s)
                        <tr><td class="px-4 py-3">{{ $s->location->name }}</td><td class="px-4 py-3 font-medium">{{ $qty($s->quantity) }} {{ $item->unit }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat pergerakan') }}</h2>
    @if ($movements->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada pergerakan.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Waktu') }}</th>
                        <th class="px-4 py-3">{{ __('Jenis') }}</th>
                        <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                        <th class="px-4 py-3">{{ __('Dari ke') }}</th>
                        <th class="px-4 py-3">{{ __('Petugas') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($movements as $m)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $m->occurred_at->format('d/m/Y H:i') }}<p class="font-mono text-muted">{{ $m->movement_code }}</p></td>
                            <td class="px-4 py-3 text-xs">{{ $m->typeLabel() }}@if ($m->reason)<p class="text-muted">{{ $m->reason }}</p>@endif</td>
                            <td class="px-4 py-3 font-medium">{{ $qty($m->quantity) }} {{ $item->unit }}</td>
                            <td class="px-4 py-3 text-xs">{{ $m->source?->name ?? '—' }} → {{ $m->destination?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $m->actor?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $movements->links() }}</div>
    @endif

    @can('inventory.edit')
        <form method="POST" action="{{ route('inventory.items.update', $item) }}" class="mt-6 max-w-2xl rounded-2xl border border-line bg-surface p-5">
            @csrf
            @method('PATCH')
            <p class="text-sm font-semibold">{{ __('Ubah data barang') }}</p>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="text-sm font-medium">{{ __('Nama barang') }}</label>
                    <input id="name" name="name" type="text" required maxlength="150" value="{{ old('name', $item->name) }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="min_stock" class="text-sm font-medium">{{ __('Stok minimum') }}</label>
                    <input id="min_stock" name="min_stock" type="number" min="0" step="0.001" inputmode="decimal" value="{{ old('min_stock', (float) $item->min_stock) }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="is_active" class="text-sm font-medium">{{ __('Status') }}</label>
                    <select id="is_active" name="is_active" class="{{ $field }}">
                        <option value="1" @selected($item->is_active)>{{ __('Aktif') }}</option>
                        <option value="0" @selected(! $item->is_active)>{{ __('Nonaktif') }}</option>
                    </select>
                </div>
                <div>
                    <label for="description" class="text-sm font-medium">{{ __('Keterangan') }}</label>
                    <input id="description" name="description" type="text" maxlength="2000" value="{{ old('description', $item->description) }}" class="{{ $field }}">
                </div>
            </div>
            <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
        </form>
    @endcan
@endsection
