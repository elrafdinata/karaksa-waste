@extends('layouts.app')

@section('title', __('Pencarian'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    <form method="GET" action="{{ route('search.index') }}" class="mb-4 grid gap-3 rounded-2xl border border-line bg-surface p-4 sm:grid-cols-5">
        <div class="sm:col-span-2">
            <label for="q" class="text-sm font-medium">{{ __('Kata kunci') }}</label>
            <input id="q" name="q" type="search" value="{{ $term }}" minlength="2" maxlength="120" autofocus class="{{ $field }}">
        </div>
        <div>
            <label for="group" class="text-sm font-medium">{{ __('Kategori') }}</label>
            <select id="group" name="group" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Search\Services\SearchService::groupLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($group === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="text-sm font-medium">{{ __('Dari tanggal') }}</label>
            <input id="from" name="from" type="date" value="{{ $from }}" class="{{ $field }}">
        </div>
        <div>
            <label for="to" class="text-sm font-medium">{{ __('Sampai tanggal') }}</label>
            <input id="to" name="to" type="date" value="{{ $to }}" class="{{ $field }}">
        </div>
        <div class="sm:col-span-5 flex items-center gap-3">
            <button type="submit" class="rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover">{{ __('Cari') }}</button>
            @if ($from || $to)
                <p class="text-xs text-muted">{{ __('Filter tanggal hanya berlaku untuk Pengaduan, Arsip, Pengumuman, dan Log Harian.') }}</p>
            @endif
        </div>
    </form>

    @if ($term === '')
        <div class="rounded-2xl border border-line bg-surface p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-semibold">{{ __('Pencarian terakhir') }}</p>
                @if ($history->isNotEmpty())
                    <form method="POST" action="{{ route('search.history.clear') }}">
                        @csrf
                        <button type="submit" class="text-xs underline">{{ __('Hapus riwayat') }}</button>
                    </form>
                @endif
            </div>
            @forelse ($history as $h)
                <a href="{{ route('search.index', ['q' => $h]) }}" class="mr-2 mt-2 inline-block rounded-full border border-line px-3 py-1 text-sm hover:bg-brand-soft">{{ $h }}</a>
            @empty
                <p class="mt-2 text-sm text-muted">{{ __('Belum ada riwayat pencarian.') }}</p>
            @endforelse
        </div>
    @elseif ($tooShort)
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Ketik minimal 2 huruf.') }}</div>
    @elseif (empty($results))
        <div class="rounded-2xl border border-line bg-surface p-6 text-center text-sm text-muted">{{ __('Tidak ada hasil untuk ":q".', ['q' => $term]) }}</div>
    @else
        <div class="space-y-4">
            @foreach ($results as $key => $g)
                <section class="rounded-2xl border border-line bg-surface p-4">
                    <h2 class="text-sm font-semibold">{{ $g['label'] }} <span class="font-normal text-muted">({{ count($g['items']) }})</span></h2>
                    <ul class="mt-2 divide-y divide-line">
                        @foreach ($g['items'] as $item)
                            <li>
                                <a href="{{ $item['url'] }}" class="flex flex-wrap items-baseline justify-between gap-2 py-2 text-sm hover:underline">
                                    <span class="min-w-0 truncate">{{ $item['title'] }}</span>
                                    <span class="text-xs text-muted">{{ \Illuminate\Support\Str::limit($item['meta'], 60) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif
@endsection
