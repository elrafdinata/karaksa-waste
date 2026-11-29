@extends('layouts.app')

@section('title', __('Inventaris'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
    @endphp

    @include('inventory._tabs')
    @include('inventory._errors')

    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-muted">{{ __('Stok persediaan umum per barang. Stok hanya berubah lewat pergerakan yang tercatat.') }}</p>
        <div class="flex flex-wrap gap-2">
            @can('inventory.create')
                <a href="{{ route('inventory.movements.create') }}" class="rounded-xl bg-brand px-4 py-2 text-center text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Catat pergerakan') }}</a>
                <a href="{{ route('inventory.items.create') }}" class="rounded-xl border border-line px-4 py-2 text-center text-sm hover:bg-brand-soft">{{ __('Barang baru') }}</a>
            @endcan
        </div>
    </div>

    @if ($lowCount > 0)
        <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="status">
            {{ __(':count barang di bawah atau sama dengan stok minimum.', ['count' => $lowCount]) }}
            <a href="{{ route('inventory.index', ['low' => 1]) }}" class="underline">{{ __('Lihat') }}</a>
        </div>
    @endif

    <form method="GET" action="{{ route('inventory.index') }}" class="mb-4 grid gap-3 sm:grid-cols-4">
        <div class="sm:col-span-2">
            <label for="q" class="text-sm font-medium">{{ __('Cari') }}</label>
            <input id="q" name="q" type="search" value="{{ $search }}" class="{{ $field }}">
        </div>
        <div>
            <label for="category" class="text-sm font-medium">{{ __('Kategori') }}</label>
            <select id="category" name="category" class="{{ $field }}">
                <option value="0">{{ __('Semua') }}</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected($category === $c->id)>{{ $c->code }} — {{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="low" value="1" @checked($low)> {{ __('Stok rendah') }}</label>
            <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button>
        </div>
    </form>

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada barang.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Barang') }}</th>
                        <th class="px-4 py-3">{{ __('Kategori') }}</th>
                        <th class="px-4 py-3">{{ __('Stok total') }}</th>
                        <th class="px-4 py-3">{{ __('Stok minimum') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($items as $i)
                        @php
                            $total = (float) ($i->total_stock ?? 0);
                            $min = (float) $i->min_stock;
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('inventory.items.show', $i) }}" class="font-medium underline">{{ $i->name }}</a>
                                <p class="font-mono text-xs text-muted">{{ $i->item_code }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $i->category->name }}</td>
                            <td class="px-4 py-3 font-medium">{{ $qty($total) }} {{ $i->unit }}</td>
                            <td class="px-4 py-3 text-xs">{{ $min > 0 ? $qty($min).' '.$i->unit : '—' }}</td>
                            <td class="px-4 py-3">
                                @if (! $i->is_active)
                                    <span class="rounded-full border border-line px-2 py-0.5 text-xs text-muted">{{ __('Nonaktif') }}</span>
                                @elseif ($total <= 0)
                                    <span class="rounded-full border border-red-300 bg-red-50 px-2 py-0.5 text-xs text-red-800">{{ __('Habis') }}</span>
                                @elseif ($min > 0 && $total <= $min)
                                    <span class="rounded-full border border-red-300 bg-red-50 px-2 py-0.5 text-xs text-red-800">{{ __('Rendah') }}</span>
                                @else
                                    <span class="rounded-full bg-brand-soft px-2 py-0.5 text-xs">{{ __('Aman') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
    @endif
@endsection
