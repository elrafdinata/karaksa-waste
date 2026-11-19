@extends('layouts.base')

@section('title', $heading.' — KARAKSA WASTE')

@section('content')
<main class="auth-wrap">
    <section class="card">
        <p class="eyebrow">KARAKSA WASTE · {{ $code }}</p>
        <h1>{{ $heading }}</h1>
        <p class="muted">{{ $text }}</p>

        <p style="margin-top:1.5rem">
            @auth
                <a href="{{ route('dashboard') }}" class="btn" style="display:inline-block;text-align:center;text-decoration:none">Kembali ke dasbor</a>
            @else
                <a href="{{ route('login') }}" class="btn" style="display:inline-block;text-align:center;text-decoration:none">Ke halaman masuk</a>
            @endauth
        </p>
    </section>
</main>
@endsection
