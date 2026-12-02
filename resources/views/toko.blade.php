<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Toko KARAKSA WASTE — Lele &amp; Maggot</title>
    <meta name="description" content="Stok lele segar dan maggot KARAKSA WASTE Desa Kadu Agung, diperbarui langsung dari aplikasi.">
    <meta name="theme-color" content="#0b1a10">
    <link rel="icon" href="{{ asset('images/logo-karaksa-sm.png') }}">
    <link rel="stylesheet" href="{{ asset('css/toko.css') }}">
</head>
<body>
<header class="tk-nav">
    <a class="tk-brand" href="{{ url('/') }}"><img src="{{ asset('images/logo-karaksa-sm.png') }}" width="34" height="34" alt="Logo KARAKSA"><span>KARAKSA <b>WASTE</b></span></a>
    <a class="tk-back" href="{{ url('/') }}">← Beranda</a>
</header>

<main class="tk-wrap">
    <p class="tk-kicker">Toko</p>
    <h1>Lele &amp; maggot segar dari Desa Kadu Agung</h1>
    <p class="tk-lead">Stok di bawah dihitung langsung dari catatan aplikasi dan diperbarui otomatis. Pilih jumlah, lalu kirim pesanan lewat WhatsApp pengurus.</p>
    <p class="tk-live"><i></i><span id="tk-status">Stok langsung</span></p>

    <div class="tk-grid" id="tk-grid" data-wa="{{ $wa }}">
        @forelse ($data['items'] as $it)
            @include('toko-card', ['it' => $it, 'wa' => $wa])
        @empty
            <p class="tk-empty">Belum ada produk yang dijual.</p>
        @endforelse
    </div>

    @if ($wa === '')
        <p class="tk-note">Pemesanan sedang disiapkan. Silakan hubungi pengurus KKN Kelompok 30 di desa.</p>
    @endif
</main>
<footer class="tk-foot">KKN UNTARA Kelompok 30 · Desa Kadu Agung</footer>
<script src="{{ asset('js/toko.js') }}" defer></script>
</body>
</html>
