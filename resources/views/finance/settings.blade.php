@extends('layouts.app')

@section('title', __('Keuangan'))

@section('content')
    @php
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

    <h2 class="mb-2 text-sm font-semibold">{{ __('Rekening kas') }}</h2>
    <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3">{{ __('Kode') }}</th>
                    <th class="px-4 py-3">{{ __('Nama') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($accounts as $a)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $a->code }}</td>
                        <td class="px-4 py-3 font-medium">{{ $a->name }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $a->is_active ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $a->is_active ? __('Aktif') : __('Nonaktif') }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h2 class="mb-2 mt-6 text-sm font-semibold">{{ __('Kategori keuangan') }}</h2>
    <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3">{{ __('Nama') }}</th>
                    <th class="px-4 py-3">{{ __('Arah') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Aksi') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($categories as $c)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $c->name }}</p>
                            <p class="font-mono text-xs text-muted">{{ $c->code }}@if ($c->is_system) · {{ __('Kategori sistem') }}@endif</p>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ $c->directionLabel() }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs {{ $c->is_active ? 'bg-brand-soft' : 'border border-line text-muted' }}">{{ $c->is_active ? __('Aktif') : __('Nonaktif') }}</span></td>
                        <td class="px-4 py-3">
                            @if (! $c->is_system)
                                @can('finance.edit')
                                    <form method="POST" action="{{ route('finance.categories.toggle', $c) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ $c->is_active ? __('Nonaktifkan') : __('Aktifkan') }}</button>
                                    </form>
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

    @can('finance.edit')
        <form method="POST" action="{{ route('finance.categories.store') }}" class="mt-4 max-w-2xl rounded-2xl border border-line bg-surface p-5">
            @csrf
            <p class="text-sm font-semibold">{{ __('Tambah kategori') }}</p>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="text-sm font-medium">{{ __('Nama kategori') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <input id="name" name="name" type="text" required maxlength="120" value="{{ old('name') }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="direction" class="text-sm font-medium">{{ __('Arah') }} <span class="text-muted">({{ __('wajib') }})</span></label>
                    <select id="direction" name="direction" required class="{{ $field }}">
                        <option value="in" @selected(old('direction') === 'in')>{{ __('Masuk') }}</option>
                        <option value="out" @selected(old('direction') === 'out')>{{ __('Keluar') }}</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="mt-4 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Simpan kategori') }}</button>
        </form>
    @endcan
@endsection
