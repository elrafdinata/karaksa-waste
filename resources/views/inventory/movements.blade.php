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

    <form method="GET" action="{{ route('inventory.movements.index') }}" class="mb-4 grid gap-3 sm:grid-cols-4">
        <div class="sm:col-span-2">
            <label for="q" class="text-sm font-medium">{{ __('Cari') }}</label>
            <input id="q" name="q" type="search" value="{{ $search }}" class="{{ $field }}">
        </div>
        <div>
            <label for="type" class="text-sm font-medium">{{ __('Jenis') }}</label>
            <select id="type" name="type" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Inventory\Models\InventoryMovement::typeLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($type === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button>
        </div>
    </form>

    @if ($movements->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada pergerakan.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Waktu') }}</th>
                        <th class="px-4 py-3">{{ __('Barang') }}</th>
                        <th class="px-4 py-3">{{ __('Jenis') }}</th>
                        <th class="px-4 py-3">{{ __('Jumlah') }}</th>
                        <th class="px-4 py-3">{{ __('Dari ke') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($movements as $m)
                        <tr>
                            <td class="px-4 py-3 text-xs">{{ $m->occurred_at->format('d/m/Y H:i') }}<p class="font-mono text-muted">{{ $m->movement_code }}</p><p class="text-muted">{{ $m->actor?->name ?? '—' }}</p></td>
                            <td class="px-4 py-3"><a href="{{ route('inventory.items.show', $m->item_id) }}" class="underline">{{ $m->item->name }}</a><p class="font-mono text-xs text-muted">{{ $m->item->item_code }}</p></td>
                            <td class="px-4 py-3 text-xs">{{ $m->typeLabel() }}@if ($m->reason)<p class="text-muted">{{ $m->reason }}</p>@endif</td>
                            <td class="px-4 py-3 font-medium">{{ $qty($m->quantity) }} {{ $m->item->unit }}</td>
                            <td class="px-4 py-3 text-xs">{{ $m->source?->name ?? '—' }} → {{ $m->destination?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($m->movement_type === 'reversal')
                                    <span class="text-xs text-muted">{{ __('Reversal') }}</span>
                                @elseif (isset($reversed[$m->id]))
                                    <span class="rounded-full border border-line px-2 py-0.5 text-xs text-muted">{{ __('Di-reversal') }}</span>
                                @elseif ($m->reference_type === null)
                                    @can('inventory.reverse')
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Reversal') }}</button>
                                            <form method="POST" action="{{ route('inventory.movements.reverse', $m) }}" x-show="open" x-cloak class="mt-2 flex flex-wrap gap-2"
                                                  onsubmit="return confirm(@js(__('Batalkan pergerakan ini?')))">
                                                @csrf
                                                <input type="text" name="reason" required maxlength="1000" placeholder="{{ __('Alasan reversal (wajib)') }}" class="{{ $input }}">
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
        <div class="mt-4">{{ $movements->links() }}</div>
    @endif
@endsection
