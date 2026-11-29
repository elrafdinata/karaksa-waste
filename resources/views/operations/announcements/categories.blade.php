@extends('layouts.app')

@section('title', __('Kategori pengumuman'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('operations.announcements._tabs')
    @include('operations._errors')

    <form method="POST" action="{{ route('announcements.categories.store') }}" class="mb-4 grid max-w-2xl gap-3 rounded-2xl border border-line bg-surface p-5 sm:grid-cols-3">
        @csrf
        <div>
            <label for="code" class="text-sm font-medium">{{ __('Kode') }}</label>
            <input id="code" name="code" type="text" required maxlength="6" placeholder="UMM" value="{{ old('code') }}" class="{{ $field }} uppercase">
        </div>
        <div>
            <label for="name" class="text-sm font-medium">{{ __('Nama kategori') }}</label>
            <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name') }}" class="{{ $field }}">
        </div>
        <div class="flex items-end">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Tambah') }}</button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-2xl border border-line bg-surface">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3">{{ __('Kode') }}</th>
                    <th class="px-4 py-3">{{ __('Nama kategori') }}</th>
                    <th class="px-4 py-3">{{ __('Jumlah pengumuman') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Aksi') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($categories as $c)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $c->code }}</td>
                        <td class="px-4 py-3">{{ $c->name }}</td>
                        <td class="px-4 py-3">{{ $c->announcements_count }}</td>
                        <td class="px-4 py-3 text-xs">{{ $c->is_active ? __('Aktif') : __('Nonaktif') }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('announcements.categories.toggle', $c) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ $c->is_active ? __('Nonaktifkan') : __('Aktifkan') }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
