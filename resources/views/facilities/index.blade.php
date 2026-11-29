@extends('layouts.app')

@section('title', __('Peta Fasilitas'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('operations._errors')

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('facilities.index') }}" class="grid flex-1 gap-3 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <label for="q" class="text-sm font-medium">{{ __('Cari lokasi') }}</label>
                <input id="q" name="q" type="search" value="{{ $search }}" class="{{ $field }}">
            </div>
            <div>
                <label for="type" class="text-sm font-medium">{{ __('Jenis') }}</label>
                <select id="type" name="type" class="{{ $field }}">
                    <option value="">{{ __('Semua') }}</option>
                    @foreach (\App\Modules\Facilities\Models\FacilityLocation::typeLabels() as $code => $label)
                        <option value="{{ $code }}" @selected($type === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end"><button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Terapkan') }}</button></div>
        </form>
        @if ($manage)
            <a href="{{ route('facilities.create') }}" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Tambah lokasi') }}</a>
        @endif
    </div>

    @if ($facilities->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">{{ __('Belum ada lokasi.') }}</div>
    @else
        <div class="space-y-3" x-data="{ open: null }">
            @foreach ($facilities as $f)
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-medium">{{ $f->name }}
                                @unless ($f->is_active)<span class="ml-1 rounded-full border border-line px-2 py-0.5 text-xs text-muted">{{ __('Nonaktif') }}</span>@endunless
                            </p>
                            <p class="text-xs text-muted">{{ $f->typeLabel() }}@if ($f->address) · {{ $f->address }}@endif</p>
                            @if ($f->description)<p class="mt-1 whitespace-pre-line text-sm">{{ $f->description }}</p>@endif
                            <p class="mt-1 font-mono text-xs text-muted">{{ $f->latitude }}, {{ $f->longitude }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="open = open === {{ $f->id }} ? null : {{ $f->id }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Lihat peta') }}</button>
                            <a href="{{ $f->mapUrl() }}" target="_blank" rel="noopener noreferrer" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Buka di tab baru') }}</a>
                            @if ($manage)
                                <a href="{{ route('facilities.edit', $f) }}" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ __('Ubah') }}</a>
                                <form method="POST" action="{{ route('facilities.toggle', $f) }}">
                                    @csrf
                                    <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-brand-soft">{{ $f->is_active ? __('Nonaktifkan') : __('Aktifkan') }}</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <div x-show="open === {{ $f->id }}" x-cloak class="mt-3">
                        <template x-if="open === {{ $f->id }}">
                            <iframe src="{{ $f->embedUrl() }}" title="{{ $f->name }}" loading="lazy" referrerpolicy="no-referrer" class="h-72 w-full rounded-xl border border-line"></iframe>
                        </template>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-xs text-muted">{{ __('Peta ditampilkan oleh OpenStreetMap dan butuh koneksi internet.') }}</p>
    @endif
@endsection
