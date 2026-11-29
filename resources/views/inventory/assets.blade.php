@extends('layouts.app')

@section('title', __('Inventaris'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $input = 'min-w-0 flex-1 rounded-xl border border-line bg-surface px-3 py-1.5 text-xs focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
        $conditions = \App\Modules\Inventory\Models\InventoryAsset::conditionLabels();
    @endphp

    @include('inventory._tabs')
    @include('inventory._errors')

    <p class="mb-4 text-sm text-muted">{{ __('Aset bertanda dipinjamkan dan dikembalikan dengan kondisi sebelum dan sesudah. Barang yang dipinjam tidak dianggap hilang.') }}</p>

    <form method="GET" action="{{ route('inventory.assets.index') }}" class="mb-4 flex max-w-md items-end gap-3">
        <div class="min-w-0 flex-1">
            <label for="status" class="text-sm font-medium">{{ __('Status') }}</label>
            <select id="status" name="status" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Inventory\Models\InventoryAsset::statusLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($status === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button>
    </form>

    @if ($assets->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada aset.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Aset') }}</th>
                        <th class="px-4 py-3">{{ __('Kondisi') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($assets as $a)
                        @php $loan = $openLoans[$a->id] ?? null; @endphp
                        <tr>
                            <td class="px-4 py-3"><p class="font-medium">{{ $a->item->name }}</p><p class="font-mono text-xs text-muted">{{ $a->asset_tag }}</p>@if ($a->notes)<p class="text-xs text-muted">{{ $a->notes }}</p>@endif</td>
                            <td class="px-4 py-3 text-xs">{{ $a->conditionLabel() }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs {{ $a->status === 'available' ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $a->statusLabel() }}</span>
                                @if ($loan)
                                    <p class="mt-1 text-xs {{ $loan->isOverdue() ? 'text-red-800' : 'text-muted' }}">{{ $loan->borrower_name }} · {{ __('kembali') }} {{ $loan->expected_return_on->format('d/m/Y') }}@if ($loan->isOverdue()) · {{ __('terlambat') }}@endif</p>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @can('inventory.create')
                                    @if ($a->status === 'available')
                                        <div x-data="{ open: false }" class="mb-2">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Pinjamkan') }}</button>
                                            <form method="POST" action="{{ route('inventory.assets.checkout', $a) }}" x-show="open" x-cloak class="mt-2 space-y-2">
                                                @csrf
                                                <input type="text" name="borrower_name" required maxlength="100" placeholder="{{ __('Nama peminjam (wajib)') }}" class="{{ $input }} w-full">
                                                <input type="date" name="expected_return_on" required min="{{ now()->toDateString() }}" aria-label="{{ __('Estimasi kembali') }}" class="{{ $input }} w-full">
                                                <input type="text" name="notes" maxlength="1000" placeholder="{{ __('Catatan (opsional)') }}" class="{{ $input }} w-full">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                            </form>
                                        </div>
                                    @elseif ($loan)
                                        <div x-data="{ open: false }" class="mb-2">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Kembalikan') }}</button>
                                            <form method="POST" action="{{ route('inventory.loans.return', $loan) }}" x-show="open" x-cloak class="mt-2 space-y-2">
                                                @csrf
                                                <select name="condition_after" required aria-label="{{ __('Kondisi saat kembali') }}" class="{{ $input }} w-full">
                                                    @foreach ($conditions as $code => $label)
                                                        <option value="{{ $code }}" @selected($a->condition === $code)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="notes" maxlength="1000" placeholder="{{ __('Catatan (opsional)') }}" class="{{ $input }} w-full">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                            </form>
                                        </div>
                                    @endif
                                @endcan
                                @can('inventory.edit')
                                    @if (in_array($a->status, ['available', 'repair'], true))
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = !open" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah status') }}</button>
                                            <form method="POST" action="{{ route('inventory.assets.status', $a) }}" x-show="open" x-cloak class="mt-2 space-y-2"
                                                  onsubmit="return confirm(@js(__('Ubah status aset ini?')))">
                                                @csrf
                                                <select name="status" required aria-label="{{ __('Status baru') }}" class="{{ $input }} w-full">
                                                    @if ($a->status !== 'available')<option value="available">{{ __('Tersedia') }}</option>@endif
                                                    @if ($a->status !== 'repair')<option value="repair">{{ __('Dalam perbaikan') }}</option>@endif
                                                    <option value="retired">{{ __('Dihapusbukukan') }}</option>
                                                </select>
                                                <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Alasan (wajib)') }}" class="{{ $input }} w-full">
                                                <button type="submit" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
                                            </form>
                                        </div>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $assets->links() }}</div>
    @endif

    @can('inventory.create')
        <form method="POST" action="{{ route('inventory.assets.store') }}" class="mt-6 max-w-2xl rounded-2xl border border-line bg-surface p-5">
            @csrf
            <p class="text-sm font-semibold">{{ __('Daftarkan aset') }}</p>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="a_item" class="text-sm font-medium">{{ __('Barang') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <select id="a_item" name="item_id" required class="{{ $field }}">
                        <option value="">{{ __('— pilih —') }}</option>
                        @foreach ($items as $i)
                            <option value="{{ $i->id }}" @selected((int) old('item_id') === $i->id)>{{ $i->item_code }} — {{ $i->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="a_cond" class="text-sm font-medium">{{ __('Kondisi') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <select id="a_cond" name="condition" required class="{{ $field }}">
                        @foreach ($conditions as $code => $label)
                            <option value="{{ $code }}" @selected(old('condition', 'good') === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-4">
                <label for="a_notes" class="text-sm font-medium">{{ __('Catatan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
                <input id="a_notes" name="notes" type="text" maxlength="1000" value="{{ old('notes') }}" class="{{ $field }}">
            </div>
            <p class="mt-3 text-xs text-muted">{{ __('Satu aset adalah satu unit fisik dengan nomor tanda sendiri. Aset tidak ikut dihitung dalam stok.') }}</p>
            <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
        </form>
    @endcan

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Riwayat peminjaman') }}</h2>
    @if ($loans->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Belum ada peminjaman.') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">{{ __('Kode') }}</th>
                        <th class="px-4 py-3">{{ __('Aset') }}</th>
                        <th class="px-4 py-3">{{ __('Peminjam') }}</th>
                        <th class="px-4 py-3">{{ __('Kondisi') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($loans as $l)
                        <tr>
                            <td class="px-4 py-3 text-xs"><p class="font-mono">{{ $l->loan_code }}</p><p class="text-muted">{{ $l->checkout_at->format('d/m/Y') }}</p></td>
                            <td class="px-4 py-3 text-xs">{{ $l->asset->item->name }}<p class="font-mono text-muted">{{ $l->asset->asset_tag }}</p></td>
                            <td class="px-4 py-3 text-xs">{{ $l->borrower_name }}</td>
                            <td class="px-4 py-3 text-xs">{{ $conditions[$l->condition_before] ?? $l->condition_before }} → {{ $l->condition_after ? ($conditions[$l->condition_after] ?? $l->condition_after) : '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $l->status === 'returned' ? __('Dikembalikan').' '.$l->returned_at->format('d/m/Y') : ($l->isOverdue() ? __('Terlambat') : __('Dipinjam')) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
