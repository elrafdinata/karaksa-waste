@extends('layouts.base')

@section('title', __('Masuk').' — KARAKSA WASTE')

@section('content')
<main class="auth-wrap">
    <section class="card">
        <p class="eyebrow">KARAKSA WASTE</p>
        <h1>{{ __('Selamat datang') }}</h1>
        <p class="muted">{{ __('Masuk untuk mengelola operasional Bank Sampah, Maggot, dan Lele Kelurahan Kadu Agung.') }}</p>

        <form method="POST" action="{{ route('login.store') }}" onsubmit="this.querySelector('button').disabled = true;">
            @csrf

            <label for="login">{{ __('Username atau email') }}</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" autofocus required>

            <label for="password">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>

            @if (session('status'))
                <div class="muted" role="status">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert" role="alert">
                    @foreach ($errors->all() as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <button type="submit" class="btn">{{ __('Masuk') }}</button>
        </form>

        <p style="margin-top:1rem"><a href="{{ route('password.request') }}" class="muted">{{ __('Lupa password?') }}</a></p>

        <form method="POST" action="{{ route('locale.update') }}" style="margin-top:.5rem" aria-label="{{ __('Ganti bahasa') }}">
            @csrf
            @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $code => $label)
                <button type="submit" name="locale" value="{{ $code }}" class="muted"
                        style="background:none;border:0;padding:0;margin-right:1rem;cursor:pointer;{{ app()->getLocale() === $code ? 'font-weight:700;' : 'text-decoration:underline;' }}">{{ $label }}</button>
            @endforeach
        </form>
    </section>
</main>
@endsection
