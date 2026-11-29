@extends('layouts.app')

@section('title', __('Dashboard'))

@section('content')
    @php
        $name = $user->name ?: $user->username;
        $tone = ['brand' => 'kw-bar-brand', 'warn' => 'kw-bar-warn'];
        $priorityDot = ['info' => 'bg-brand', 'warning' => 'bg-amber-500', 'critical' => 'bg-red-600'];
    @endphp

    @php
        $hour = (int) now()->format('G');
        $greeting = $hour < 11 ? __('Selamat pagi') : ($hour < 15 ? __('Selamat siang') : ($hour < 19 ? __('Selamat sore') : __('Selamat malam')));
        $taskTotal = collect($tasks ?? [])->sum('count');
    @endphp
    <section class="kw-hero" aria-labelledby="dash-hello">
        <svg class="kw-hero-leaf" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 19c0-8 5-14 14-14 0 9-6 14-14 14z"/><path d="M5 19c3-5 6-8 10-10"/></svg>
        <div class="relative">
            <p class="text-sm opacity-90">{{ $greeting }}</p>
            <h2 id="dash-hello" class="mt-1 font-serif text-2xl font-semibold sm:text-3xl">{{ $name }}</h2>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                @if ($user->primaryRole)
                    <span class="kw-chip">{{ $user->primaryRole->name }}</span>
                @endif
                <span class="kw-chip">{{ now()->translatedFormat('l, d F Y') }}</span>
            </div>
            @if ($taskTotal > 0)
                <p class="mt-4 text-sm opacity-95">{{ __(':count pekerjaan menunggu tindakanmu.', ['count' => $taskTotal]) }}</p>
                <a href="#dash-tasks" class="kw-hero-btn mt-3">{{ __('Lihat pekerjaan') }}
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            @else
                <p class="mt-4 text-sm opacity-95">{{ __('Tidak ada pekerjaan yang menunggu. Terima kasih sudah menjaga lingkungan.') }}</p>
            @endif
        </div>
    </section>

    @if (! empty($tasks))
        <section class="mt-4 rounded-2xl border border-line bg-surface p-5" aria-labelledby="dash-tasks">
            <span class="mr-2 inline-flex h-7 w-7 items-center justify-center rounded-full bg-amber-100 align-middle text-amber-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v5M12 17h.01"/><circle cx="12" cy="12" r="9"/></svg></span>
            <h2 id="dash-tasks" class="inline text-sm font-semibold">{{ __('Perlu tindakan') }}</h2>
            <x-help-tip :text="__('Pekerjaan yang menunggu persetujuan atau penanganan sesuai izinmu. Klik baris untuk membukanya.')" />
            <ul class="mt-2 divide-y divide-line">
                @foreach ($tasks as $t)
                    <li>
                        <a href="{{ $t['url'] ?? '#' }}" class="group flex items-center justify-between gap-3 rounded-xl px-2 py-2.5 text-sm hover:bg-brand-soft">
                            <span>{{ $t['label'] }}</span>
                            <span class="inline-flex items-center gap-2"><span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">{{ $t['count'] }}</span><svg class="h-4 w-4 text-muted transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if (! empty($stats))
        <section class="kw-stagger mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" aria-label="{{ __('Ringkasan') }}">
            @foreach ($stats as $i => $s)
                <a href="{{ $s['url'] ?? '#' }}" style="--i: {{ $i }}" class="kw-stat rounded-2xl border border-line bg-surface p-4 hover:bg-brand-soft">
                    <svg class="kw-stat-arrow h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg>
                    <p class="text-xs font-medium uppercase tracking-wide text-muted">{{ $s['label'] }}</p>
                    <p class="mt-1.5 font-serif text-2xl font-semibold">{{ $s['value'] }}</p>
                    @if ($s['hint'])<p class="text-xs text-muted">{{ $s['hint'] }}</p>@endif
                </a>
            @endforeach
        </section>
    @endif

    @if (! empty($charts))
        <section class="mt-4 grid gap-4 lg:grid-cols-2">
            @foreach ($charts as $c)
                @php
                    $max = max(1, ...array_merge(...array_map(fn ($s) => $s['values'], $c['series'])));
                @endphp
                <div class="rounded-2xl border border-line bg-surface p-5">
                    <h2 class="text-sm font-semibold">{{ $c['title'] }}</h2>
                    <div class="kw-chart mt-4 flex h-44 items-end gap-2" role="img" aria-label="{{ $c['title'] }}">
                        @foreach ($c['labels'] as $i => $label)
                            <div class="flex h-full flex-1 flex-col justify-end">
                                <div class="flex flex-1 items-end justify-center gap-1">
                                    @foreach ($c['series'] as $s)
                                        @php $v = $s['values'][$i] ?? 0; @endphp
                                        <div class="kw-bar w-full max-w-6 rounded-t-lg {{ $tone[$s['tone']] ?? 'kw-bar-brand' }}" style="--i: {{ $i }}; height: {{ max(2, round($v / $max * 100)) }}%" title="{{ $s['name'] }}: {{ number_format($v, 1, ',', '.') }} {{ $c['unit'] }}"></div>
                                    @endforeach
                                </div>
                                <p class="mt-1 text-center text-[11px] text-muted">{{ $label }}</p>
                            </div>
                        @endforeach
                    </div>
                    @if (count($c['series']) > 1)
                        <p class="mt-3 flex gap-4 text-xs text-muted">
                            @foreach ($c['series'] as $s)
                                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full {{ $tone[$s['tone']] ?? 'kw-bar-brand' }}"></span>{{ $s['name'] }}</span>
                            @endforeach
                        </p>
                    @endif
                    <details class="mt-3 text-xs text-muted">
                        <summary class="cursor-pointer">{{ __('Lihat angka') }}</summary>
                        <table class="mt-2 w-full text-left">
                            <thead><tr><th class="py-1 pr-3">{{ __('Periode') }}</th>@foreach ($c['series'] as $s)<th class="py-1 pr-3">{{ $s['name'] }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach ($c['labels'] as $i => $label)
                                    <tr><td class="py-0.5 pr-3">{{ $label }}</td>@foreach ($c['series'] as $s)<td class="py-0.5 pr-3">{{ number_format($s['values'][$i] ?? 0, 1, ',', '.') }}</td>@endforeach</tr>
                                @endforeach
                            </tbody>
                        </table>
                    </details>
                </div>
            @endforeach
        </section>
    @endif

    <section class="mt-4 grid gap-4 lg:grid-cols-2">
        @if ($notifications->isNotEmpty())
            <div class="rounded-2xl border border-line bg-surface p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold">{{ __('Notifikasi belum dibaca') }}</h2>
                    <a href="{{ route('notifications.index') }}" class="text-xs underline">{{ __('Lihat semua') }}</a>
                </div>
                <ul class="mt-2 divide-y divide-line">
                    @foreach ($notifications as $n)
                        <li>
                            <a href="{{ route('notifications.open', $n->id) }}" class="flex gap-2 py-2 text-sm hover:underline">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $priorityDot[$n->priority] ?? 'bg-brand' }}"></span>
                                <span class="min-w-0"><span class="block truncate">{{ $n->title }}</span><span class="block text-xs text-muted">{{ $n->categoryLabel() }} · {{ $n->created_at?->diffForHumans() }}</span></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! empty($low_stock))
            <div class="rounded-2xl border border-line bg-surface p-5">
                <h2 class="inline text-sm font-semibold">{{ __('Stok menipis') }}</h2>
                <x-help-tip :text="__('Barang yang stok totalnya di bawah batas minimum. Angka: stok sekarang / minimum.')" />
                <ul class="mt-2 divide-y divide-line">
                    @foreach ($low_stock as $row)
                        <li class="flex items-center justify-between gap-3 py-2 text-sm">
                            @if ($row['url'])<a href="{{ $row['url'] }}" class="min-w-0 truncate hover:underline">{{ $row['name'] }}</a>@else<span class="min-w-0 truncate">{{ $row['name'] }}</span>@endif
                            <span class="shrink-0 text-xs text-muted">{{ $row['stock'] }} / {{ $row['min'] }} {{ $row['unit'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="rounded-2xl border border-line bg-surface p-5">
            <h2 class="text-sm font-semibold">{{ $recent_scope === 'all' ? __('Aktivitas terbaru') : __('Aktivitasmu terbaru') }}</h2>
            @if ($recent->isEmpty())
                <div class="kw-empty"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 19c0-8 5-14 14-14 0 9-6 14-14 14z"/><path d="M5 19c3-5 6-8 10-10"/></svg><p>{{ __('Belum ada aktivitas.') }}</p></div>
            @else
                <ul class="kw-timeline">
                    @foreach ($recent as $log)
                        <li class="text-sm">
                            <p class="truncate">{{ str_replace(['.', '_'], ' ', $log->action) }}</p>
                            <p class="text-xs text-muted">{{ $log->module }} · {{ $log->created_at?->diffForHumans() }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    @if (empty($stats) && empty($tasks))
        <div class="mt-4 rounded-2xl border border-line bg-surface p-6 text-sm text-muted">{{ __('Ringkasan akan muncul sesuai menu yang bisa kamu akses.') }}</div>
    @endif
@endsection
