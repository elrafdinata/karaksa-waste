@extends('layouts.base')

@section('title', 'Lupa password — KARAKSA WASTE')

@section('content')
<main class="auth-wrap">
    <section class="card">
        <p class="eyebrow">KARAKSA WASTE</p>
        <h1>Lupa password</h1>
        <p class="muted">Masukkan email akunmu. Kami kirim tautan untuk membuat password baru.</p>

        <form method="POST" action="{{ route('password.email') }}" onsubmit="this.querySelector('button').disabled = true;">
            @csrf

            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" autofocus required>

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

            <button type="submit" class="btn">Kirim tautan reset</button>
        </form>

        <p style="margin-top:1rem"><a href="{{ route('login') }}" class="muted">Kembali ke halaman masuk</a></p>
    </section>
</main>
@endsection
