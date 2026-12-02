<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#5f6b3a">
    <link rel="manifest" href="{{ url('/manifest.webmanifest') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-karaksa-sm.png') }}">
    <link rel="apple-touch-icon" href="{{ url('/icons/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="KARAKSA">
    <title>@yield('title', 'Dashboard') — KARAKSA WASTE</title>

    {{-- Terapkan tema tersimpan sebelum halaman digambar agar tidak berkedip --}}
    <script>
        (function () {
            try {
                var t = localStorage.getItem('kw-theme');
                if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-page font-sans text-ink antialiased">
@php
    $user = auth()->user();
    $displayName = $user->name ?: $user->username;
    $initial = mb_strtoupper(mb_substr($displayName, 0, 1));
    $timeoutSeconds = $user->sessionTimeoutMinutes() * 60;
    // Dibuka dari aplikasi Android (WebView): tampilan tetap sama dengan web; hanya tombol Keluar diteruskan ke aplikasi.
    $embedded = str_contains((string) request()->userAgent(), 'KarakasaApp');
@endphp

<div id="kw-progress" aria-hidden="true"></div>

{{-- Toast: pesan sukses/galat dari server dan dari skrip (window.kwToast) --}}
<div class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6"
     x-data aria-live="polite" aria-atomic="false">
    <template x-for="t in $store.toasts.items" :key="t.id">
        <div class="kw-toast pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl border bg-surface p-3 pr-2 text-sm shadow-lg"
             :class="[t.leaving ? 'is-leaving' : '', t.type === 'error' ? 'border-red-300' : (t.type === 'warning' ? 'border-amber-400' : 'border-line')]"
             :role="t.type === 'error' ? 'alert' : 'status'">
            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                  :class="t.type === 'error' ? 'bg-red-100 text-red-700' : (t.type === 'warning' ? 'bg-amber-100 text-amber-700' : 'bg-brand-soft text-brand')"
                  x-text="t.type === 'error' ? '!' : (t.type === 'warning' ? '!' : '✓')" aria-hidden="true"></span>
            <p class="min-w-0 flex-1 break-words py-0.5" x-text="t.message"></p>
            <button type="button" class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-muted hover:bg-brand-soft"
                    @click="$store.toasts.dismiss(t.id)" aria-label="{{ __('Tutup') }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </template>
</div>

<div class="flex min-h-screen"
     x-data="{
        drawer: false,
        collapsed: (function () { try { return localStorage.getItem('kw-collapsed') === '1'; } catch (e) { return false; } })(),
        dark: document.documentElement.classList.contains('dark'),
        toggleCollapsed() {
            this.collapsed = !this.collapsed;
            try { localStorage.setItem('kw-collapsed', this.collapsed ? '1' : '0'); } catch (e) {}
        },
        toggleTheme() {
            this.dark = !this.dark;
            var root = document.documentElement;
            root.classList.add('kw-theme-anim');
            root.classList.toggle('dark', this.dark);
            setTimeout(function () { root.classList.remove('kw-theme-anim'); }, 350);
            try { localStorage.setItem('kw-theme', this.dark ? 'dark' : 'light'); } catch (e) {}
        }
     }"
     x-effect="document.body.style.overflow = drawer ? 'hidden' : ''"
     @keydown.escape.window="drawer = false">

    {{-- Latar gelap saat drawer mobile terbuka --}}
    <div class="fixed inset-0 z-30 bg-black/40 lg:hidden"
         x-show="drawer" x-cloak
         @click="drawer = false"></div>

    {{-- Sidebar (desktop collapsible, mobile drawer) --}}
    <aside x-data="{ x0: null }"
           @touchstart.passive="x0 = $event.touches[0].clientX"
           @touchend.passive="if (x0 !== null && x0 - $event.changedTouches[0].clientX > 60) { drawer = false; } x0 = null"
           class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-line bg-surface transition-all duration-200 lg:static lg:translate-x-0"
           :class="[drawer ? 'translate-x-0' : '-translate-x-full', collapsed ? 'lg:w-20' : 'lg:w-64']">
        <div class="flex h-16 items-center gap-3 border-b border-line px-5">
            <span class="kw-logo kw-logo-img">
                <img src="{{ asset('images/logo-karaksa-sm.png') }}" srcset="{{ asset('images/logo-karaksa-sm.png') }} 1x, {{ asset('images/logo-karaksa.png') }} 2x" alt="Logo KARAKSA Kelompok 30" width="36" height="36" class="h-9 w-9 rounded-full">
            </span>
            <span class="leading-tight" :class="collapsed ? 'lg:hidden' : ''">
                <span class="block font-serif text-base font-semibold">KARAKSA WASTE</span>
                <span class="block text-[11px] text-muted">KKN UNTARA · {{ __('Kelompok 30') }}</span>
            </span>

        </div>

        @php
    $navGroups = [
        'Operasional' => [
            ['sorting.view', 'sorting.index', ['sorting.*'], '<path d="M3 13l2.5-7h13L21 13v6H3z"/><path d="M3 13h5l1 2h6l1-2h5"/>', 'Pemilahan'],
            ['customers.view', 'customers.index', ['customers.*'], '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 1.7-2.2 3-2.2s2.5.7 3 2.2M14 10h4M14 14h3"/>', 'Nasabah'],
            ['waste_bank.view', 'bank.deposits.index', ['bank.*'], '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1.2"/>', 'Bank Sampah'],
            ['waste_bank.view', 'waste-rates.index', ['waste-rates.*', 'waste-categories.*'], '<path d="M3 4h8l9.5 9.5a1.5 1.5 0 010 2.1l-5 5a1.5 1.5 0 01-2.1 0L3.9 11.1z"/><circle cx="7.5" cy="8.5" r="1.3"/>', 'Tarif Sampah'],
            ['maggot.view', 'maggot.intakes.index', ['maggot.*'], '<path d="M12 21c-4-3-7-6-7-10a7 7 0 0114 0c0 4-3 7-7 10z"/><path d="M12 7v6M9 10h6"/>', 'Maggot'],
            ['residue.view', 'residue.index', ['residue.*'], '<path d="M4 7h16M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/>', 'Residu'],
            ['catfish.view', 'catfish.ponds.index', ['catfish.*'], '<path d="M3 12c3-5 9-6 13-3l3-2v10l-3-2c-4 3-10 2-13-3z"/><circle cx="14" cy="11" r=".8"/>', 'Lele'],
        ],
        'Keuangan dan aset' => [
            ['finance.view', 'finance.index', ['finance.*'], '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/>', 'Keuangan'],
            ['partnership.view', 'partnership.index', ['partnership.*'], '<path d="M3 12l4-4 4 3 4-3 6 5"/><path d="M7 8l-4 4 6 6 3-1 4 3 5-4"/>', 'Kemitraan'],
            ['inventory.view', 'inventory.index', ['inventory.*'], '<path d="M3 7l9-4 9 4-9 4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>', 'Inventaris'],
        ],
        'Layanan' => [
            ['tickets.view', 'tickets.index', ['tickets.*'], '<path d="M4 6h16v10H8l-4 4z"/><path d="M8 10h8M8 13h5"/>', 'Pengaduan'],
            ['daily_logs.view', 'oplog.index', ['oplog.*'], '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4v3h6V4"/><path d="M9 12h6M9 16h4"/>', 'Log Harian'],
            ['announcements.view', 'announcements.index', ['announcements.*'], '<path d="M4 10v4h3l6 4V6L7 10z"/><path d="M16 9a4 4 0 010 6"/>', 'Pengumuman'],
            ['documents.view', 'archive.index', ['archive.*'], '<path d="M4 7h16v4H4z"/><path d="M5 11v8a1 1 0 001 1h12a1 1 0 001-1v-8"/><path d="M10 15h4"/>', 'Arsip Digital'],
            ['facilities_map.view', 'facilities.index', ['facilities.*'], '<path d="M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>', 'Peta Fasilitas'],
            ['reviews.view', 'reviews.index', ['reviews.*'], '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>', 'Evaluasi Layanan'],
            ['help_center.view', 'help.index', ['help.*'], '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 114 2c-.8.6-1.5 1-1.5 2"/><path d="M12 17h.01"/>', 'Pusat Bantuan'],
        ],
        'Sistem' => [
            ['users.view', 'users.index', ['users.*'], '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.5 3.2-5.5 6.5-5.5s6 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 010 7M18 14.8c2 .6 3.2 2.4 3.5 5.2"/>', 'Pengguna'],
            ['reports.view', 'reports.index', ['reports.*'], '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', 'Laporan'],
            ['audit.view', 'audit.index', ['audit.*'], '<path d="M9 4h6a1 1 0 011 1v1H8V5a1 1 0 011-1z"/><path d="M8 6H6a1 1 0 00-1 1v13a1 1 0 001 1h12a1 1 0 001-1V7a1 1 0 00-1-1h-2"/><path d="M9 12h6M9 16h4"/>', 'Log Audit'],
        ],
    ];
@endphp
<nav class="flex-1 overflow-y-auto p-3" aria-label="{{ __('Menu utama') }}">
            <a href="{{ route('dashboard') }}" class="kw-navlink {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
               :class="collapsed ? 'lg:justify-center' : ''" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
                <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Dashboard') }}</span>
            </a>

            @foreach ($navGroups as $groupLabel => $groupItems)
                @php
                    $visibleItems = array_values(array_filter($groupItems, fn ($i) => $user->can($i[0])));
                @endphp
                @if (count($visibleItems) > 0)
                    <p class="kw-navgroup" :class="collapsed ? 'lg:hidden' : ''">{{ __($groupLabel) }}</p>
                    <div class="kw-navdivider" :class="collapsed ? 'hidden lg:block' : 'hidden'"></div>
                    @foreach ($visibleItems as [$perm, $routeName, $patterns, $icon, $label])
                        @php $active = request()->routeIs(...$patterns); @endphp
                        <a href="{{ route($routeName) }}" class="kw-navlink {{ $active ? 'is-active' : '' }}"
                           :class="collapsed ? 'lg:justify-center' : ''" title="{{ __($label) }}" @if ($active) aria-current="page" @endif>
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                            <span :class="collapsed ? 'lg:hidden' : ''">{{ __($label) }}</span>
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>
        <div class="kw-sidefoot" :class="collapsed ? 'lg:hidden' : ''">
            <svg class="h-6 w-6 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 19c0-8 5-14 14-14 0 9-6 14-14 14z"/><path d="M5 19c3-5 6-8 10-10"/></svg>
            <p class="text-xs leading-snug"><span class="block font-semibold">KKN UNTARA {{ __('Kelompok 30') }} · 2026</span>{{ __('Bank sampah digital untuk lingkungan yang lebih bersih') }}</p>
        </div>

    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Topbar --}}
        <header class="sticky top-0 z-20 flex h-16 items-center gap-2 border-b border-line bg-surface/90 px-4 backdrop-blur">
            <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-xl hover:bg-brand-soft lg:hidden"
                    @click="drawer = true" aria-label="{{ __('Buka menu') }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <button type="button" class="hidden h-10 w-10 items-center justify-center rounded-xl hover:bg-brand-soft lg:inline-flex"
                    @click="toggleCollapsed()" aria-label="{{ __('Ciutkan atau perluas sidebar') }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h10M4 18h16"/></svg>
            </button>

            <h1 class="min-w-0 flex-1 truncate font-serif text-lg font-semibold">@yield('title', 'Dashboard')</h1>
            @php
                $helpTopics = ['sorting.' => 'pemilahan', 'bank.' => 'bank sampah', 'maggot.' => 'maggot', 'catfish.' => 'lele', 'residue.' => 'residu',
                    'finance.' => 'keuangan', 'inventory.' => 'inventaris', 'partnership.' => 'kemitraan', 'archive.' => 'arsip', 'oplog.' => 'log harian',
                    'announcements.' => 'pengumuman', 'tickets.' => 'pengaduan', 'reports.' => 'laporan', 'notifications.' => 'notifikasi',
                    'search.' => 'pencarian', 'customers.' => 'nasabah', 'dashboard' => 'dashboard'];
                $helpTerm = null;
                foreach ($helpTopics as $prefix => $topic) {
                    if (str_starts_with((string) request()->route()?->getName(), $prefix)) { $helpTerm = $topic; break; }
                }
            @endphp
            @can('help_center.view')
                <a href="{{ $helpTerm ? route('help.index', ['q' => $helpTerm]) : route('help.index') }}"
                   class="hidden h-10 w-10 items-center justify-center rounded-xl hover:bg-brand-soft sm:inline-flex"
                   title="{{ __('Bantuan untuk halaman ini') }}" aria-label="{{ __('Bantuan untuk halaman ini') }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 114 2c-.8.6-1.5 1-1.5 2"/><path d="M12 17h.01"/></svg>
                </a>
            @endcan
            <div class="relative hidden md:block" x-data="{ q: '', items: [], open: false, t: null,
                    fetchItems() { clearTimeout(this.t); if (this.q.trim().length < 2) { this.items = []; this.open = false; return; }
                        this.t = setTimeout(() => fetch('{{ route('search.suggest') }}?q=' + encodeURIComponent(this.q.trim()), { headers: { 'Accept': 'application/json' } })
                            .then(r => r.ok ? r.json() : { items: [] }).then(d => { this.items = d.items || []; this.open = this.items.length > 0; }).catch(() => { this.open = false; }), 250); } }"
                 @click.outside="open = false" @keydown.escape="open = false">
                <form method="GET" action="{{ route('search.index') }}" role="search">
                    <input type="search" name="q" x-model="q" @input="fetchItems()" autocomplete="off" maxlength="120"
                           placeholder="{{ __('Cari di semua modul') }}" aria-label="{{ __('Cari di semua modul') }}"
                           class="w-56 rounded-xl border border-line bg-page px-3 py-2 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30 lg:w-72">
                </form>
                <ul class="absolute right-0 mt-2 w-80 max-w-[90vw] rounded-2xl border border-line bg-surface p-2 text-sm shadow-lg" x-show="open" x-cloak>
                    <template x-for="it in items" :key="it.url + it.title">
                        <li><a :href="it.url" class="block rounded-xl px-3 py-2 hover:bg-brand-soft"><span class="block truncate" x-text="it.title"></span><span class="block text-xs text-muted" x-text="it.group"></span></a></li>
                    </template>
                    <li><a :href="'{{ route('search.index') }}?q=' + encodeURIComponent(q)" class="block rounded-xl px-3 py-2 text-center text-xs underline">{{ __('Lihat semua hasil') }}</a></li>
                </ul>
            </div>
            <a href="{{ route('search.index') }}" class="inline-flex h-10 w-10 items-center justify-center rounded-xl hover:bg-brand-soft md:hidden" aria-label="{{ __('Pencarian') }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </a>
            @include('notifications._bell')

            {{-- Ganti bahasa Indonesia / English --}}
            <form method="POST" action="{{ route('locale.update') }}"
                  class="hidden items-center rounded-xl border border-line p-0.5 text-xs font-semibold sm:flex"
                  role="group" aria-label="{{ __('Ganti bahasa') }}">
                @csrf
                @foreach (['id' => 'ID', 'en' => 'EN'] as $code => $label)
                    <button type="submit" name="locale" value="{{ $code }}"
                            class="rounded-lg px-2 py-1.5 {{ app()->getLocale() === $code ? 'bg-brand text-on-brand' : 'hover:bg-brand-soft' }}"
                            aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
                            title="{{ $code === 'id' ? 'Bahasa Indonesia' : 'English' }}">{{ $label }}</button>
                @endforeach
            </form>

            {{-- Ganti tema terang/gelap --}}
            <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-xl hover:bg-brand-soft"
                    @click="toggleTheme()" aria-label="{{ __('Ganti tema terang atau gelap') }}">
                <svg x-show="!dark" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z"/></svg>
                <svg x-show="dark" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>

            {{-- Menu profil --}}
            <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                <button type="button" class="flex items-center gap-2 rounded-xl p-1 pr-2 hover:bg-brand-soft"
                        @click="open = !open" :aria-expanded="open" aria-haspopup="true">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand text-sm font-semibold text-on-brand">{{ $initial }}</span>
                    <span class="hidden max-w-[10rem] truncate text-sm font-medium sm:inline">{{ $displayName }}</span>
                </button>

                <div class="absolute right-0 mt-2 w-56 rounded-2xl border border-line bg-surface p-2 shadow-lg" x-show="open" x-cloak>
                    <div class="px-3 py-2">
                        <p class="truncate text-sm font-semibold">{{ $displayName }}</p>
                        <p class="truncate text-xs text-muted">{{ '@'.$user->username }}</p>
                    </div>
                    <form method="POST" action="{{ route('locale.update') }}" class="flex gap-1 px-2 pb-2 sm:hidden" role="group" aria-label="{{ __('Ganti bahasa') }}">
                        @csrf
                        @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $code => $label)
                            <button type="submit" name="locale" value="{{ $code }}"
                                    class="flex-1 rounded-lg border border-line px-2 py-1.5 text-xs {{ app()->getLocale() === $code ? 'bg-brand text-on-brand' : 'hover:bg-brand-soft' }}"
                                    aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}">{{ $label }}</button>
                        @endforeach
                    </form>
                    @can('help_center.view')
                        <a href="{{ $helpTerm ? route('help.index', ['q' => $helpTerm]) : route('help.index') }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-brand-soft sm:hidden">{{ __('Bantuan untuk halaman ini') }}</a>
                    @endcan
                    <a href="{{ route('password.change') }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Ganti password') }}</a>
                    <a href="{{ route('sessions.index') }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Sesi aktif') }}</a>
                    <form method="POST" action="{{ url('/logout') }}" @if ($embedded) onsubmit="if (window.KarakasaApp) { event.preventDefault(); var f = this; fetch(f.action, { method: 'POST', body: new FormData(f), credentials: 'same-origin' }).catch(function () {}).then(function () { window.KarakasaApp.postMessage('logout'); }); return false; }" @endif>
                        @csrf
                        <button type="submit" class="w-full rounded-xl px-3 py-2 text-left text-sm hover:bg-brand-soft">{{ __('Keluar') }}</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6">
            @auth
                @can('help_center.view')
                    @if (! session()->has('help_tour'))
                        @php
                            session(['help_tour' => \App\Modules\Help\Models\HelpTutorialProgress::where('user_id', auth()->id())->where('tutorial_key', 'first_use')->exists() ? 'done' : 'pending']);
                        @endphp
                    @endif
                    @if (session('help_tour') === 'pending')
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-brand-soft px-4 py-3 text-sm" role="status">
                            <span>{{ __('Baru menggunakan KARAKSA WASTE? Ikuti tur singkat untuk mengenal menunya.') }}</span>
                            <span class="flex gap-2">
                                <a href="{{ route('help.tour') }}" class="rounded-xl bg-brand px-3 py-1.5 text-xs font-medium text-on-brand hover:bg-brand-hover">{{ __('Mulai tur') }}</a>
                                <form method="POST" action="{{ route('help.tour.skip') }}">
                                    @csrf
                                    <button type="submit" class="rounded-xl border border-line px-3 py-1.5 text-xs hover:bg-surface">{{ __('Lewati') }}</button>
                                </form>
                            </span>
                        </div>
                    @endif
                @endcan
            @endauth

            @if (session('success'))
                {{-- Tampil sebagai toast; tanpa JavaScript tetap terbaca sebagai kotak biasa --}}
                <span data-flash="success" hidden>{{ session('success') }}</span>
                <noscript><div class="mb-4 rounded-xl border border-line bg-brand-soft px-4 py-3 text-sm" role="status">{{ session('success') }}</div></noscript>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- Dialog konfirmasi bertema (menggantikan confirm() bawaan browser) --}}
<div x-data x-show="$store.confirm.open" x-cloak
     x-effect="if ($store.confirm.open) $nextTick(() => $refs.ok && $refs.ok.focus())"
     @keydown.escape.window="$store.confirm.open && $store.confirm.answer(false)"
     class="fixed inset-0 z-[80] flex items-end justify-center p-4 sm:items-center" role="presentation">
    <div class="kw-backdrop absolute inset-0 bg-black/45" @click="$store.confirm.answer(false)"></div>
    <div class="kw-dialog relative w-full max-w-md rounded-3xl border border-line bg-surface p-6 shadow-lg"
         role="alertdialog" aria-modal="true" aria-labelledby="kw-confirm-title" aria-describedby="kw-confirm-text"
         @keydown.tab="$store.confirm.trap($event, $el)">
        <div class="flex items-start gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full"
                  :class="$store.confirm.danger ? 'bg-red-100 text-red-700' : 'bg-brand-soft text-brand'" aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v5M12 17h.01"/><circle cx="12" cy="12" r="9"/></svg>
            </span>
            <div class="min-w-0">
                <h2 id="kw-confirm-title" class="font-serif text-lg font-semibold">{{ __('Konfirmasi') }}</h2>
                <p id="kw-confirm-text" class="mt-1 text-sm text-muted" x-text="$store.confirm.message"></p>
            </div>
        </div>
        <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" class="rounded-xl border border-line px-4 py-2.5 text-sm hover:bg-brand-soft" @click="$store.confirm.answer(false)">{{ __('Batal') }}</button>
            <button type="button" x-ref="ok" data-kw-keep
                    class="rounded-xl px-4 py-2.5 text-sm font-semibold"
                    :class="$store.confirm.danger ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-brand text-on-brand hover:bg-brand-hover'"
                    @click="$store.confirm.answer(true)">{{ __('Ya, lanjutkan') }}</button>
        </div>
    </div>
</div>

{{-- Peringatan sesi hampir habis (Spesifikasi 3.6) --}}
<div x-data="sessionTimer({{ $timeoutSeconds }}, @js(route('dashboard')), @js(route('session.keep-alive')))"
     x-show="warning" x-cloak
     class="fixed bottom-4 right-4 z-50 max-w-sm rounded-2xl border border-line bg-surface p-4 shadow-lg"
     role="alertdialog" aria-live="assertive">
    <p class="text-sm">{{ __('Sesi akan berakhir dalam') }} <span class="font-semibold" x-text="label"></span> {{ __('karena tidak ada aktivitas.') }}</p>
    <button type="button" @click="keepAlive()" :disabled="busy"
            class="mt-3 rounded-xl bg-brand px-4 py-2 text-sm font-medium text-on-brand hover:bg-brand-hover disabled:opacity-60">{{ __('Tetap masuk') }}</button>
</div>
<script>
    // PWA: daftarkan service worker (hanya berkas statis, tanpa data). Pemasangan aplikasi
    // memakai ikon pasang bawaan browser di bilah alamat.
    (function () {
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('{{ url('/sw.js') }}', { scope: '/' }).catch(function () {});
            });
        }
    })();
</script>
</body>
</html>
