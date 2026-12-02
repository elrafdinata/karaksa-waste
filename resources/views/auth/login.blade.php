@extends('layouts.guest')

@section('title', __('Masuk').' — KARAKSA WASTE')

@section('content')
    <section class="rounded-3xl border border-line bg-surface p-6 shadow-lg sm:p-8">
        <div class="kw-auth-badge">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
        </div>
        <h1 class="mt-4 font-serif text-3xl font-semibold">{{ __('Selamat datang') }}</h1>
        <p class="mt-2 text-sm text-muted">{{ __('Masuk untuk mengelola operasional Bank Sampah, Maggot, dan Lele Kelurahan Kadu Agung.') }}</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="login" class="text-sm font-medium">{{ __('Username atau email') }}</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" autofocus required class="mt-1.5 w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            </div>

            <div x-data="{ show: false, caps: false }">
                <label for="password" class="text-sm font-medium">{{ __('Password') }}</label>
                <div class="relative">
                    <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password" required
                           @keyup="caps = $event.getModifierState && $event.getModifierState('CapsLock')"
                           @blur="caps = false"
                           class="mt-1.5 w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30 pr-11">
                    <button type="button" class="absolute right-1.5 top-1/2 inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-muted hover:bg-brand-soft"
                            @click="show = !show" :aria-label="show ? @js(__('Sembunyikan password')) : @js(__('Tampilkan password'))" :aria-pressed="show">
                        <svg x-show="!show" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg x-show="show" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 6.1A9.8 9.8 0 0112 6c6 0 10 6 10 6a17 17 0 01-3.2 3.7M6.6 6.7A17 17 0 002 12s4 7 10 7a9.7 9.7 0 004.1-.9"/><path d="M9.9 9.9a3 3 0 004.2 4.2"/></svg>
                    </button>
                </div>
                <p class="mt-1.5 text-xs text-amber-700" x-show="caps" x-cloak role="status">{{ __('Caps Lock sedang aktif.') }}</p>
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-line bg-brand-soft px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    @foreach ($errors->all() as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <button type="submit" class="w-full rounded-xl bg-brand px-4 py-3 text-sm font-semibold text-on-brand shadow-sm hover:bg-brand-hover">{{ __('Masuk') }}</button>
        </form>

        <p class="mt-5 text-center"><a href="{{ route('password.request') }}" class="text-sm text-muted underline-offset-2 hover:text-ink hover:underline">{{ __('Lupa password?') }}</a></p>

        {{-- Unduh APK: hanya tampil di browser (bukan di dalam aplikasi) dan bila berkasnya sudah diunggah ke public/unduh --}}
        @if (! str_contains((string) request()->userAgent(), 'KarakasaApp') && file_exists(public_path('unduh/karaksa-waste.apk')))
            <div class="mt-5 border-t border-line pt-5">
                <a href="{{ asset('unduh/karaksa-waste.apk') }}" download class="flex w-full items-center justify-center gap-2 rounded-xl border border-line bg-surface px-4 py-3 text-sm font-semibold hover:bg-brand-soft">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M4 21h16"/></svg>
                    {{ __('Unduh aplikasi Android') }}
                </a>
                <p class="mt-2 text-center text-xs text-muted">{{ __('Berkas APK untuk Android. Izinkan "instal dari sumber ini" saat diminta.') }}</p>
            </div>
        @endif
    </section>
@endsection
