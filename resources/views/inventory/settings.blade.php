@extends('layouts.app')

@section('title', __('Inventaris'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('inventory._tabs')
    @include('inventory._errors')

    <h2 class="mb-2 text-sm font-semibold">{{ __('Kategori barang') }}</h2>
    <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr><th class="px-4 py-3">{{ __('Kategori') }}</th><th class="px-4 py-3">{{ __('Status') }}</th><th class="px-4 py-3">{{ __('Aksi') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($categories as $c)
                    <tr>
                        <td class="px-4 py-3"><p class="font-medium">{{ $c->name }}</p><p class="font-mono text-xs text-muted">{{ $c->code }}</p></td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $c->is_active ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $c->is_active ? __('Aktif') : __('Nonaktif') }}</span></td>
                        <td class="px-4 py-3">
                            @can('inventory.edit')
                                <form method="POST" action="{{ route('inventory.categories.toggle', $c) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ $c->is_active ? __('Nonaktifkan') : __('Aktifkan') }}</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @can('inventory.edit')
        <form method="POST" action="{{ route('inventory.categories.store') }}" class="mt-4 max-w-2xl rounded-2xl border border-line bg-surface p-5">
            @csrf
            <p class="text-sm font-semibold">{{ __('Tambah kategori') }}</p>
            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="c_code" class="text-sm font-medium">{{ __('Kode') }}</label>
                    <input id="c_code" name="code" type="text" required maxlength="6" placeholder="ABC" value="{{ old('code') }}" class="{{ $field }}">
                </div>
                <div class="sm:col-span-2">
                    <label for="c_name" class="text-sm font-medium">{{ __('Nama') }}</label>
                    <input id="c_name" name="name" type="text" required maxlength="100" value="{{ old('name') }}" class="{{ $field }}">
                </div>
            </div>
            <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
        </form>
    @endcan

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Lokasi stok') }}</h2>
    <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr><th class="px-4 py-3">{{ __('Lokasi') }}</th><th class="px-4 py-3">{{ __('Barang berstok') }}</th><th class="px-4 py-3">{{ __('Status') }}</th><th class="px-4 py-3">{{ __('Aksi') }}</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($locations as $l)
                    <tr>
                        <td class="px-4 py-3"><p class="font-medium">{{ $l->name }}</p><p class="font-mono text-xs text-muted">{{ $l->code }}</p></td>
                        <td class="px-4 py-3 text-xs">{{ (int) ($stockByLocation[$l->id] ?? 0) }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $l->is_active ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $l->is_active ? __('Aktif') : __('Nonaktif') }}</span></td>
                        <td class="px-4 py-3">
                            @can('inventory.edit')
                                <form method="POST" action="{{ route('inventory.locations.toggle', $l) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ $l->is_active ? __('Nonaktifkan') : __('Aktifkan') }}</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @can('inventory.edit')
        <form method="POST" action="{{ route('inventory.locations.store') }}" class="mt-4 max-w-2xl rounded-2xl border border-line bg-surface p-5">
            @csrf
            <p class="text-sm font-semibold">{{ __('Tambah lokasi') }}</p>
            <div class="mt-3">
                <label for="l_name" class="text-sm font-medium">{{ __('Nama lokasi') }}</label>
                <input id="l_name" name="name" type="text" required maxlength="100" value="{{ old('name') }}" class="{{ $field }}">
            </div>
            <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan') }}</button>
        </form>
    @endcan
@endsection
