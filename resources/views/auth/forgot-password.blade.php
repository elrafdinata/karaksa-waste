@extends('layouts.guest')

@section('title', __('Lupa password').' — KARAKSA WASTE')

@section('content')
    <section class="rounded-3xl border border-line bg-surface p-6 shadow-lg sm:p-8">
        <div class="kw-auth-badge">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7l9 6 9-6M3 6h18v12H3z"/></svg>
        </div>
        <h1 class="mt-4 font-serif text-3xl font-semibold">{{ __('Lupa password') }}</h1>
        <p class="mt-2 text-sm text-muted">{{ __('Masukkan email akunmu. Kami kirim tautan untuk membuat password baru.') }}</p>

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="text-sm font-medium">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autofocus required class="mt-1.5 w-full rounded-xl border border-line bg-surface px-3.5 py-2.5 text-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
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

            <button type="submit" class="w-full rounded-xl bg-brand px-4 py-3 text-sm font-semibold text-on-brand shadow-sm hover:bg-brand-hover">{{ __('Kirim tautan reset') }}</button>
        </form>

        <p class="mt-5 text-center"><a href="{{ route('login') }}" class="text-sm text-muted underline-offset-2 hover:text-ink hover:underline">{{ __('Kembali ke halaman masuk') }}</a></p>
    </section>
@endsection
