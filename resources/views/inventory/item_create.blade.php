@extends('layouts.app')

@section('title', __('Barang baru'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('inventory._tabs')

    <form method="POST" action="{{ route('inventory.items.store') }}" class="max-w-2xl rounded-2xl border border-line bg-surface p-5">
        @csrf

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-medium">{{ __('Periksa kembali isian berikut:') }}</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="category_id" class="text-sm font-medium">{{ __('Kategori') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <select id="category_id" name="category_id" required class="{{ $field }}">
                    <option value="">{{ __('— pilih —') }}</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected((int) old('category_id') === $c->id)>{{ $c->code }} — {{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="unit" class="text-sm font-medium">{{ __('Satuan') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                <input id="unit" name="unit" type="text" required maxlength="20" placeholder="kg, pcs, karung" value="{{ old('unit') }}" class="{{ $field }}">
            </div>
        </div>
        <div class="mt-4">
            <label for="name" class="text-sm font-medium">{{ __('Nama barang') }} <span class="text-muted">({{ __('wajib') }})</span></label>
            <input id="name" name="name" type="text" required maxlength="150" value="{{ old('name') }}" class="{{ $field }}">
        </div>
        <div class="mt-4">
            <label for="min_stock" class="text-sm font-medium">{{ __('Stok minimum') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <input id="min_stock" name="min_stock" type="number" min="0" step="0.001" inputmode="decimal" value="{{ old('min_stock') }}" class="{{ $field }}">
            <p class="mt-1 text-xs text-muted">{{ __('Peringatan muncul bila total stok sama dengan atau di bawah angka ini. Kosongkan bila tidak perlu.') }}</p>
        </div>
        <div class="mt-4">
            <label for="description" class="text-sm font-medium">{{ __('Keterangan') }} <span class="text-muted">({{ __('opsional') }})</span></label>
            <input id="description" name="description" type="text" maxlength="2000" value="{{ old('description') }}" class="{{ $field }}">
        </div>
        <p class="mt-3 text-xs text-muted">{{ __('Kode barang dibuat otomatis dari kategori dan tahun. Satuan tidak dapat diubah setelah dibuat. Stok awal dicatat lewat pergerakan Masuk.') }}</p>

        <div class="mt-6 flex gap-2">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
            <a href="{{ route('inventory.index') }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Batal') }}</a>
        </div>
    </form>
@endsection
