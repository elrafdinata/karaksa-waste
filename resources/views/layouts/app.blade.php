<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
@endphp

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
            document.documentElement.classList.toggle('dark', this.dark);
            try { localStorage.setItem('kw-theme', this.dark ? 'dark' : 'light'); } catch (e) {}
        }
     }"
     @keydown.escape.window="drawer = false">

    {{-- Latar gelap saat drawer mobile terbuka --}}
    <div class="fixed inset-0 z-30 bg-black/40 lg:hidden"
         x-show="drawer" x-cloak
         @click="drawer = false"></div>

    {{-- Sidebar (desktop collapsible, mobile drawer) --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-line bg-surface transition-all duration-200 lg:static lg:translate-x-0"
           :class="[drawer ? 'translate-x-0' : '-translate-x-full', collapsed ? 'lg:w-20' : 'lg:w-64']">
        <div class="flex h-16 items-center gap-3 border-b border-line px-5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand font-serif text-lg font-bold text-on-brand">K</span>
            <span class="font-serif text-lg font-semibold" :class="collapsed ? 'lg:hidden' : ''">KARAKSA WASTE</span>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto p-3">
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('dashboard') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
               :class="collapsed ? 'lg:justify-center' : ''">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
                <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Dashboard') }}</span>
            </a>

            @can('users.view')
                <a href="{{ route('users.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('users.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.5 3.2-5.5 6.5-5.5s6 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 010 7M18 14.8c2 .6 3.2 2.4 3.5 5.2"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Pengguna') }}</span>
                </a>
            @endcan

            @can('sorting.view')
                <a href="{{ route('sorting.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('sorting.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 13l2.5-7h13L21 13v6H3z"/><path d="M3 13h5l1 2h6l1-2h5"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Pemilahan') }}</span>
                </a>
            @endcan

            @can('customers.view')
                <a href="{{ route('customers.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('customers.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 1.7-2.2 3-2.2s2.5.7 3 2.2M14 10h4M14 14h3"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Nasabah') }}</span>
                </a>
            @endcan

            @can('waste_bank.view')
                <a href="{{ route('bank.deposits.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('bank.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1.2"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Bank Sampah') }}</span>
                </a>
            @endcan

            @can('waste_bank.view')
                <a href="{{ route('waste-rates.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('waste-rates.*', 'waste-categories.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h8l9.5 9.5a1.5 1.5 0 010 2.1l-5 5a1.5 1.5 0 01-2.1 0L3.9 11.1z"/><circle cx="7.5" cy="8.5" r="1.3"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Tarif Sampah') }}</span>
                </a>
            @endcan

            @can('maggot.view')
                <a href="{{ route('maggot.intakes.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('maggot.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21c-4-3-7-6-7-10a7 7 0 0114 0c0 4-3 7-7 10z"/><path d="M12 7v6M9 10h6"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Maggot') }}</span>
                </a>
            @endcan

            @can('residue.view')
                <a href="{{ route('residue.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('residue.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Residu') }}</span>
                </a>
            @endcan

            @can('catfish.view')
                <a href="{{ route('catfish.ponds.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('catfish.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12c3-5 9-6 13-3l3-2v10l-3-2c-4 3-10 2-13-3z"/><circle cx="14" cy="11" r=".8"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Lele') }}</span>
                </a>
            @endcan

            @can('finance.view')
                <a href="{{ route('finance.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('finance.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Keuangan') }}</span>
                </a>
            @endcan

            @can('partnership.view')
                <a href="{{ route('partnership.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('partnership.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12l4-4 4 3 4-3 6 5"/><path d="M7 8l-4 4 6 6 3-1 4 3 5-4"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Kemitraan') }}</span>
                </a>
            @endcan

            @can('audit.view')
                <a href="{{ route('audit.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm {{ request()->routeIs('audit.*') ? 'bg-brand-soft font-medium' : 'hover:bg-brand-soft' }}"
                   :class="collapsed ? 'lg:justify-center' : ''">
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 4h6a1 1 0 011 1v1H8V5a1 1 0 011-1z"/><path d="M8 6H6a1 1 0 00-1 1v13a1 1 0 001 1h12a1 1 0 001-1V7a1 1 0 00-1-1h-2"/><path d="M9 12h6M9 16h4"/></svg>
                    <span :class="collapsed ? 'lg:hidden' : ''">{{ __('Log Audit') }}</span>
                </a>
            @endcan
        </nav>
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

            {{-- Ganti bahasa Indonesia / English --}}
            <form method="POST" action="{{ route('locale.update') }}"
                  class="flex items-center rounded-xl border border-line p-0.5 text-xs font-semibold"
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
                    <a href="{{ route('password.change') }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Ganti password') }}</a>
                    <a href="{{ route('sessions.index') }}" class="block rounded-xl px-3 py-2 text-sm hover:bg-brand-soft">{{ __('Sesi aktif') }}</a>
                    <form method="POST" action="{{ url('/logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-xl px-3 py-2 text-left text-sm hover:bg-brand-soft">{{ __('Keluar') }}</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6">
            @if (session('success'))
                <div class="mb-4 rounded-xl border border-line bg-brand-soft px-4 py-3 text-sm" role="status">{{ session('success') }}</div>
            @endif

            @yield('content')
        </main>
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
</body>
</html>
