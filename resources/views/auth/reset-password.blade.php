@extends('layouts.guest')

@section('title', __('Password baru').' — KARAKSA WASTE')

@section('content')
    <section class="rounded-3xl border border-line bg-surface p-6 shadow-lg sm:p-8">
        <div class="kw-auth-badge">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 11V8a6 6 0 0112 0v3M5 11h14v10H5z"/></svg>
        </div>
        <h1 class="mt-4 font-serif text-3xl font-semibold">{{ __('Buat password baru') }}</h1>
        <p class="mt-2 text-sm text-muted">{{ __('Minimal 10 karakter, mengandung huruf dan angka.') }}</p>

        <form method="POST" action="{{ route('password.reset.store') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="text-sm font-medium">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required class="mt-1.5 w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            </div>

            <div>
                <label for="password" class="text-sm font-medium">{{ __('Password baru') }}</label>
                <input id="password" name="password" type="password" autocomplete="new-password" autofocus required class="mt-1.5 w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            </div>

            <div>
                <label for="password_confirmation" class="text-sm font-medium">{{ __('Ulangi password baru') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="mt-1.5 w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
            </div>

            @if ($errors->any())
                <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    @foreach ($errors->all() as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <button type="submit" class="w-full rounded-xl bg-brand px-4 py-3 text-sm font-semibold text-on-brand shadow-sm hover:bg-brand-hover">{{ __('Simpan password') }}</button>
        </form>
    </section>
@endsection
