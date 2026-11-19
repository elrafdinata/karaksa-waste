@extends('layouts.base')

@section('title', 'Password baru — KARAKSA WASTE')

@section('content')
<main class="auth-wrap">
    <section class="card">
        <p class="eyebrow">KARAKSA WASTE</p>
        <h1>Buat password baru</h1>
        <p class="muted">Minimal 10 karakter, mengandung huruf dan angka.</p>

        <form method="POST" action="{{ route('password.reset.store') }}" onsubmit="this.querySelector('button').disabled = true;">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>

            <label for="password">Password baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" autofocus required>

            <label for="password_confirmation">Ulangi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

            @if ($errors->any())
                <div class="alert" role="alert">
                    @foreach ($errors->all() as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <button type="submit" class="btn">Simpan password</button>
        </form>
    </section>
</main>
@endsection
