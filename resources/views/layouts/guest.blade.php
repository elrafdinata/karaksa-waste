<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#5f6b3a">
    <link rel="manifest" href="{{ url('/manifest.webmanifest') }}">
    <title>@yield('title', 'KARAKSA WASTE')</title>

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

    {{-- Halaman galat (mis. 500) harus tetap tampil walau aset belum dibangun --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('css/karaksa.css') }}">
    @endif
</head>
<body class="bg-page font-sans text-ink antialiased">
<div id="kw-progress" aria-hidden="true"></div>

@php
    $features = [
        ['M3 7h18v12H3zM3 11h18M8 15h3', __('Tabungan sampah nasabah yang tercatat rapi dan transparan.')],
        ['M12 21c-4-3-7-6-7-10a7 7 0 0114 0c0 4-3 7-7 10zM12 7v6M9 10h6', __('Sampah organik diolah menjadi maggot yang bernilai.')],
        ['M3 12c3-5 9-6 13-3l3-2v10l-3-2c-4 3-10 2-13-3z', __('Budidaya lele dari pakan hasil olahan sendiri.')],
    ];
@endphp

<div class="grid min-h-screen lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
    {{-- Sisi kiri: suasana bank sampah (tersembunyi di layar sempit) --}}
    <aside class="kw-auth-hero hidden lg:flex" aria-hidden="false">
        <svg class="kw-auth-leaf" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 19c0-8 5-14 14-14 0 9-6 14-14 14z"/><path d="M5 19c3-5 6-8 10-10"/></svg>
        <span class="kw-auth-orb kw-auth-orb-a"></span>
        <span class="kw-auth-orb kw-auth-orb-b"></span>

        <div class="relative z-10 flex h-full w-full flex-col justify-between">
            <div class="flex items-center gap-3">
                <span class="kw-logo kw-logo-img">
                    <img src="{{ asset('images/logo-karaksa-sm.png') }}" srcset="{{ asset('images/logo-karaksa-sm.png') }} 1x, {{ asset('images/logo-karaksa.png') }} 2x" alt="Logo KARAKSA Kelompok 30" width="36" height="36" class="h-9 w-9 rounded-full">
                </span>
                <span class="font-serif text-lg font-semibold tracking-wide">KARAKSA WASTE</span>
            </div>

            <div>
                <h2 class="font-serif text-4xl font-semibold leading-tight xl:text-5xl">{{ __('Pilah sampah, tumbuhkan manfaat') }}</h2>
                <p class="mt-4 max-w-md text-base opacity-90">{{ __('Satu sistem untuk Bank Sampah, Maggot, dan Lele Kelurahan Kadu Agung.') }}</p>
                <ul class="mt-8 space-y-4">
                    @foreach ($features as $i => [$icon, $text])
                        <li class="kw-auth-feature" style="--i: {{ $i }}">
                            <span class="kw-auth-feature-icon">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                            </span>
                            <span class="text-sm leading-snug">{{ $text }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="kw-identity">
                <img src="{{ asset('images/logo-karaksa.png') }}" alt="Logo KARAKSA Kelompok 30" width="72" height="72" class="h-[4.5rem] w-[4.5rem] shrink-0 rounded-full shadow-lg">
                <div class="text-xs leading-relaxed">
                    <p class="text-sm font-semibold tracking-wide">KKN UNTARA · {{ __('Kelompok 30') }} · 2026</p>
                    <p class="opacity-90">Universitas Tangerang Raya</p>
                    <p class="opacity-75">Kadu Agung, Kec. Tigaraksa</p>
                </div>
            </div>
        </div>
    </aside>

    {{-- Sisi kanan: kartu isian --}}
    <div class="relative flex min-h-screen flex-col px-4 py-6 sm:px-8">
        @hasSection('bare')
        @else
            <div class="flex justify-end gap-2" x-data="{ dark: document.documentElement.classList.contains('dark'),
                    toggleTheme() { this.dark = !this.dark; var r = document.documentElement; r.classList.add('kw-theme-anim'); r.classList.toggle('dark', this.dark); setTimeout(function () { r.classList.remove('kw-theme-anim'); }, 350); try { localStorage.setItem('kw-theme', this.dark ? 'dark' : 'light'); } catch (e) {} } }">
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
                <button type="button" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-line hover:bg-brand-soft"
                        @click="toggleTheme()" aria-label="{{ __('Ganti tema terang atau gelap') }}">
                    <svg x-show="!dark" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z"/></svg>
                    <svg x-show="dark" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                </button>
            </div>
        @endif

        <main class="flex flex-1 items-center justify-center py-8">
            <div class="kw-auth-card w-full max-w-md">
                {{-- Merek ringkas untuk layar sempit --}}
                <div class="mb-6 flex items-center gap-3 lg:hidden">
                    <span class="kw-logo kw-logo-img">
                        <img src="{{ asset('images/logo-karaksa-sm.png') }}" srcset="{{ asset('images/logo-karaksa-sm.png') }} 1x, {{ asset('images/logo-karaksa.png') }} 2x" alt="Logo KARAKSA Kelompok 30" width="36" height="36" class="h-9 w-9 rounded-full">
                    </span>
                    <span class="font-serif text-lg font-semibold">KARAKSA WASTE</span>
                </div>

                @yield('content')
            </div>
        </main>

        <p class="text-center text-xs text-muted">© {{ now()->year }} KARAKSA WASTE · KKN UNTARA {{ __('Kelompok 30') }}</p>
    </div>
</div>
</body>
</html>
