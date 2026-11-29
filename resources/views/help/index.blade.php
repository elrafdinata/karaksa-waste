@extends('layouts.app')

@section('title', __('Pusat Bantuan'))

@section('content')
    @php
        $field = 'mt-1 w-full rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30';
    @endphp

    @include('help._tabs')
    @include('operations._errors')

    @if ($tour)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface p-4">
            <div>
                <p class="text-sm font-medium">{{ $tour->title }}</p>
                <p class="text-xs text-muted">
                    @if ($tourStatus === 'completed') {{ __('Sudah kamu selesaikan.') }}
                    @elseif ($tourStatus === 'skipped') {{ __('Kamu melewatinya. Boleh dibuka kapan saja.') }}
                    @else {{ __('Belum kamu ikuti.') }}
                    @endif
                </p>
            </div>
            <a href="{{ route('help.show', $tour) }}" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ $tourStatus ? __('Buka kembali tur') : __('Mulai tur') }}</a>
        </div>
    @endif

    <form method="GET" action="{{ route('help.index') }}" class="mb-4 grid gap-3 sm:grid-cols-4">
        <div class="sm:col-span-2">
            <label for="q" class="text-sm font-medium">{{ __('Cari bantuan') }}</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="{{ __('Ketik kata kunci, mis. unggah, saldo, tiket') }}" class="{{ $field }}">
        </div>
        <div>
            <label for="type" class="text-sm font-medium">{{ __('Jenis') }}</label>
            <select id="type" name="type" class="{{ $field }}">
                <option value="">{{ __('Semua') }}</option>
                @foreach (\App\Modules\Help\Models\HelpArticle::typeLabels() as $code => $label)
                    <option value="{{ $code }}" @selected($type === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="rounded-xl border border-line px-4 py-2 text-sm hover:bg-brand-soft">{{ __('Cari') }}</button>
        </div>
    </form>

    @if ($articles->isEmpty())
        <div class="rounded-2xl border border-line bg-surface p-8 text-center text-sm text-muted">
            {{ $search !== '' ? __('Tidak ada artikel yang cocok.') : __('Belum ada artikel bantuan.') }}
        </div>
    @elseif ($search !== '' || $type !== '')
        <div class="space-y-2">
            @foreach ($articles as $a)
                <a href="{{ route('help.show', $a) }}" class="block rounded-2xl border border-line bg-surface p-4 hover:bg-brand-soft">
                    <p class="font-medium">{{ $a->title }}</p>
                    <p class="text-xs text-muted">{{ $a->typeLabel() }} · {{ $a->category->name }}</p>
                    @if ($a->summary)<p class="mt-1 text-sm text-muted">{{ $a->summary }}</p>@endif
                </a>
            @endforeach
        </div>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($categories as $c)
                @if (isset($grouped[$c->id]))
                    <section class="rounded-2xl border border-line bg-surface p-4">
                        <h2 class="text-sm font-semibold">{{ $c->name }}</h2>
                        <ul class="mt-2 divide-y divide-line text-sm">
                            @foreach ($grouped[$c->id] as $a)
                                <li class="py-2">
                                    <a href="{{ route('help.show', $a) }}" class="underline">{{ $a->title }}</a>
                                    <span class="ml-1 text-xs text-muted">{{ $a->typeLabel() }}</span>
                                    @if ($a->summary)<p class="text-xs text-muted">{{ $a->summary }}</p>@endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            @endforeach
        </div>
    @endif

    @can('tickets.create')
        <p class="mt-6 text-sm text-muted">{{ __('Belum menemukan jawabannya?') }} <a href="{{ route('tickets.create') }}" class="underline">{{ __('Catat sebagai tiket pengaduan') }}</a>.</p>
    @endcan
@endsection
