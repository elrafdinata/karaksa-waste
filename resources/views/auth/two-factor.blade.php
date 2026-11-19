@extends('layouts.base')

@section('title', 'Verifikasi — KARAKSA WASTE')

@section('content')
<main class="auth-wrap">
    <section class="card">
        <p class="eyebrow">KARAKSA WASTE</p>
        <h1>Verifikasi dua langkah</h1>
        <p class="muted">Kami mengirim kode 6 angka ke {{ $email }}. Kode berlaku 10 menit.</p>

        <form method="POST" action="{{ route('two-factor.verify') }}" onsubmit="this.querySelector('button').disabled = true;">
            @csrf

            <label for="code">Kode verifikasi</label>
            <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus required>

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

            <button type="submit" class="btn">Verifikasi</button>
        </form>

        <form method="POST" action="{{ route('two-factor.resend') }}" style="margin-top:1rem">
            @csrf
            <button type="submit" class="muted" style="background:none;border:0;padding:0;text-decoration:underline;cursor:pointer">Kirim ulang kode</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" style="margin-top:.5rem">
            @csrf
            <button type="submit" class="muted" style="background:none;border:0;padding:0;text-decoration:underline;cursor:pointer">Batal dan keluar</button>
        </form>
    </section>
</main>
@endsection
