<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>KARAKSA WASTE — Dari sampah, tumbuh kehidupan</title>
    <meta name="description" content="KARAKSA WASTE: sistem bank sampah, maggot, dan budidaya lele KKN UNTARA Kelompok 30 Desa Kadu Agung. Unduh aplikasi Android.">
    <meta name="theme-color" content="#0b1a10">
    <link rel="icon" href="{{ asset('images/logo-karaksa-sm.png') }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body class="lp">
<div class="lp-bg" aria-hidden="true"></div>
<div id="lp-leaves" aria-hidden="true"></div>

<header class="lp-nav" id="top">
    <a class="lp-brand" href="#top">
        <img src="{{ asset('images/logo-karaksa-sm.png') }}" srcset="{{ asset('images/logo-karaksa-sm.png') }} 1x, {{ asset('images/logo-karaksa.png') }} 2x" width="38" height="38" alt="Logo KARAKSA Kelompok 30">
        <span>KARAKSA <b>WASTE</b></span>
    </a>
    <nav class="lp-links" aria-label="Menu">
        <a href="#tentang">Tentang</a><a href="#alur">Alur</a><a href="#dampak">Dampak</a><a href="#penjualan">Penjualan</a><a href="{{ url('/toko') }}">Toko</a><a href="#fitur">Fitur</a>
    </nav>
    <a class="lp-btn small" href="#unduh">Unduh</a>
</header>

<main>
    {{-- HERO --}}
    <section class="lp-hero">
        <div class="lp-hero-copy">
            <p class="lp-eyebrow reveal"><span class="dot"></span> KKN UNTARA · Kelompok 30 · Desa Kadu Agung</p>
            <h1 class="reveal" style="--d:.08s">Dari <em>sampah</em>,<br>tumbuh <em>kehidupan</em>.</h1>
            <p class="lp-lead reveal" style="--d:.16s">KARAKSA WASTE menyatukan bank sampah, olahan maggot, dan budidaya lele dalam satu aplikasi. Setiap setoran tercatat, setiap hasil bisa ditelusuri.</p>
            <div class="lp-cta reveal" style="--d:.24s">
                @if ($apk['ada'])
                    <a class="lp-btn" href="{{ asset('unduh/karaksa-waste.apk') }}" download>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M4 21h16"/></svg>
                        Unduh aplikasi Android
                    </a>
                @else
                    <span class="lp-btn disabled">Aplikasi segera hadir</span>
                @endif
                <a class="lp-btn ghost" href="#alur">Lihat cara kerjanya</a>
            </div>
            <ul class="lp-badges reveal" style="--d:.32s">
                <li>Android</li><li>Login aman kode email</li>
                @if ($apk['version'] !== '') <li>Versi {{ $apk['version'] }}</li> @endif
            </ul>
        </div>

        <div class="lp-scene reveal" style="--d:.2s" aria-hidden="true">
            <div class="orbit o1"><span class="node n1">♻</span></div>
            <div class="orbit o2"><span class="node n2">🪱</span></div>
            <div class="orbit o3"><span class="node n3">🐟</span></div>
            <svg class="planet" viewBox="0 0 240 240">
                <defs>
                    <radialGradient id="pg" cx="35%" cy="30%" r="80%"><stop offset="0" stop-color="#7fd68a"/><stop offset=".55" stop-color="#2f7d4a"/><stop offset="1" stop-color="#0f3d2b"/></radialGradient>
                    <radialGradient id="glow" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#c8e28a" stop-opacity=".55"/><stop offset="1" stop-color="#c8e28a" stop-opacity="0"/></radialGradient>
                </defs>
                <circle cx="120" cy="120" r="118" fill="url(#glow)" class="pulse"/>
                <circle cx="120" cy="120" r="84" fill="url(#pg)"/>
                <path d="M62 104c18-16 34-4 46-16s26-8 38 4 22 6 34 18M70 150c16-8 28 4 42-4s24 4 38-6" fill="none" stroke="#bfeaa0" stroke-opacity=".28" stroke-width="3" stroke-linecap="round"/>
                <g class="sprout">
                    <path class="stem" d="M120 40V8" fill="none" stroke="#c8e28a" stroke-width="4" stroke-linecap="round"/>
                    <path class="leaf l1" d="M120 22c-2-14-16-20-30-16 2 14 14 20 30 16z" fill="#c8e28a"/>
                    <path class="leaf l2" d="M120 18c2-14 16-20 30-16-2 14-14 20-30 16z" fill="#a4d36b"/>
                </g>
            </svg>
            <div class="chip c1"><b>+1</b> setoran tercatat</div>
            <div class="chip c2"><b>Maggot</b> siap panen</div>
            <div class="chip c3"><b>Lele</b> tumbuh sehat</div>
        </div>
    </section>

    <div class="lp-ribbon" aria-hidden="true">
        <div class="track"><span>Pilah</span><i>✦</i><span>Tabung</span><i>✦</i><span>Olah</span><i>✦</i><span>Panen</span><i>✦</i><span>Berbagi</span><i>✦</i>
            <span>Pilah</span><i>✦</i><span>Tabung</span><i>✦</i><span>Olah</span><i>✦</i><span>Panen</span><i>✦</i><span>Berbagi</span><i>✦</i></div>
    </div>

    {{-- TENTANG --}}
    <section class="lp-sec" id="tentang">
        <div class="lp-wrap two">
            <div>
                <p class="lp-kicker reveal">Tentang program</p>
                <h2 class="reveal" style="--d:.06s">Sampah yang dipilah, bukan dibuang.</h2>
            </div>
            <div class="lp-prose">
                <p class="reveal" style="--d:.1s">KARAKSA WASTE adalah program pengelolaan sampah berbasis warga yang dijalankan mahasiswa KKN Universitas Tangerang Raya, Kelompok 30, di Desa Kadu Agung.</p>
                <p class="reveal" style="--d:.16s">Warga menyetor sampah anorganik ke bank sampah dan mendapat saldo tabungan. Sampah organik diolah menjadi maggot, lalu menjadi pakan lele. Hasilnya kembali ke warga dan kas program, dan semuanya tercatat rapi di aplikasi.</p>
                <div class="lp-pills reveal" style="--d:.22s"><span>Transparan</span><span>Berkelanjutan</span><span>Dikelola bersama</span></div>
            </div>
        </div>
    </section>

    {{-- ALUR --}}
    <section class="lp-sec" id="alur">
        <div class="lp-wrap">
            <p class="lp-kicker reveal">Cara kerja</p>
            <h2 class="reveal" style="--d:.06s">Satu lingkaran, empat langkah.</h2>
            <ol class="lp-flow">
                <li class="reveal" style="--d:.05s"><span class="no">01</span><h3>Pilah &amp; setor</h3><p>Nasabah menyetor sampah terpilah ke Bank Sampah. Petugas menimbang dan mencatat ke saldo.</p></li>
                <li class="reveal" style="--d:.15s"><span class="no">02</span><h3>Olah jadi maggot</h3><p>Sampah organik menjadi pakan maggot. Setiap batch dipantau sampai panen.</p></li>
                <li class="reveal" style="--d:.25s"><span class="no">03</span><h3>Pakan lele</h3><p>Maggot menjadi pakan kolam lele. Pertumbuhan dan panen dicatat berkala.</p></li>
                <li class="reveal" style="--d:.35s"><span class="no">04</span><h3>Hasil kembali</h3><p>Penjualan masuk kas dengan catatan yang bisa ditelusuri oleh pengurus.</p></li>
            </ol>
        </div>
    </section>

    {{-- DAMPAK --}}
    <section class="lp-sec" id="dampak">
        <div class="lp-wrap">
            <p class="lp-kicker reveal">Dampak nyata</p>
            <h2 class="reveal" style="--d:.06s">Angka langsung dari sistem.</h2>
            <div class="lp-stats">
                <div class="stat reveal" style="--d:.05s"><b data-count="{{ $stats['sampah'] }}" data-dec="1" data-live="stats.sampah">0</b><span>kg sampah terkelola</span></div>
                <div class="stat reveal" style="--d:.12s"><b data-count="{{ $stats['nasabah'] }}" data-live="stats.nasabah">0</b><span>nasabah aktif</span></div>
                <div class="stat reveal" style="--d:.19s"><b data-count="{{ $stats['maggot'] }}" data-dec="1" data-live="stats.maggot">0</b><span>kg maggot dipanen</span></div>
                <div class="stat reveal" style="--d:.26s"><b data-count="{{ $stats['lele'] }}" data-dec="1" data-live="stats.lele">0</b><span>kg lele dipanen</span></div>
            </div>
            <p class="lp-note reveal">Angka dihitung dari catatan yang sudah dikonfirmasi petugas dan diperbarui otomatis.</p>
        </div>
    </section>


    {{-- PENJUALAN --}}
    <section class="lp-sec" id="penjualan">
        <div class="lp-wrap">
            <p class="lp-kicker reveal">Penjualan</p>
            <h2 class="reveal" style="--d:.06s">Hasil panen yang sampai ke pembeli.</h2>
            <p class="lp-lead reveal" style="--d:.1s">Penjualan lele dan maggot tercatat di aplikasi. Angka di sini diperbarui otomatis; nama pembeli tidak ditampilkan.</p>
            <p class="reveal" style="--d:.12s"><a class="lp-btn" href="{{ url('/toko') }}">Belanja lele &amp; maggot →</a></p>

            <div class="lp-sales">
                @foreach ([['lele', 'Lele segar', '🐟'], ['maggot', 'Maggot', '🪱']] as [$key, $label, $icon])
                    @php
                        $d = $sales[$key];
                        $max = max(1, max(array_column($d['months'], 'v')));
                    @endphp
                    <article class="sale reveal" style="--d:.08s" data-sale="{{ $key }}">
                        <header><span class="ic">{{ $icon }}</span><h3>{{ $label }}</h3></header>
                        <div class="figs">
                            <div><b data-count="{{ $d['qty'] }}" data-dec="1" data-live="sales.{{ $key }}.qty">0</b><span>kg terjual</span></div>
                            <div><b data-count="{{ $d['trx'] }}" data-live="sales.{{ $key }}.trx">0</b><span>transaksi</span></div>
                            <div><b data-count="{{ $d['avg'] }}" data-prefix="Rp " data-live="sales.{{ $key }}.avg">0</b><span>harga rata-rata/kg</span></div>
                        </div>
                        <div class="bars" role="img" aria-label="Penjualan 6 bulan terakhir">
                            @foreach ($d['months'] as $m)
                                <span style="--h: {{ round($m['v'] / $max * 100) }}%"><i></i><em>{{ $m['l'] }}</em></span>
                            @endforeach
                        </div>
                        @if ($key === 'maggot' && ! empty($d['products']))
                            <ul class="prods">
                                @foreach ($d['products'] as $p)
                                    <li><span>{{ $p['name'] }}</span><b>{{ number_format($p['qty'], 1, ',', '.') }} {{ $p['unit'] }}</b></li>
                                @endforeach
                            </ul>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="lp-recent reveal" style="--d:.12s">
                <h3>Penjualan terbaru</h3>
                <ul id="lp-recent">
                    @forelse ($sales['recent'] as $r)
                        <li><span class="dt">{{ $r['date'] }}</span><span class="it">{{ $r['item'] }}</span><span class="qt">{{ $r['qty'] }}</span><span class="pr">{{ $r['price'] }}</span></li>
                    @empty
                        <li class="empty">Belum ada penjualan tercatat.</li>
                    @endforelse
                </ul>
                <p class="lp-note">Ingin membeli? Hubungi pengurus program KKN Kelompok 30.</p>
            </div>
        </div>
    </section>

    {{-- FITUR --}}
    <section class="lp-sec" id="fitur">
        <div class="lp-wrap two center">
            <div class="lp-phone reveal" aria-hidden="true">
                <div class="screen">
                    <div class="bar"><img src="{{ asset('images/logo-karaksa-sm.png') }}" width="22" height="22" alt=""><span>KARAKSA WASTE</span><i class="bell"></i></div>
                    <div class="card big"><small>Saldo tabungan</small><b>Rp 128.500</b><div class="spark"><span style="--h:30%"></span><span style="--h:55%"></span><span style="--h:40%"></span><span style="--h:78%"></span><span style="--h:62%"></span><span style="--h:92%"></span></div></div>
                    <div class="card row"><span class="ic">♻</span><div><b>Setoran plastik</b><small>2,4 kg · hari ini</small></div></div>
                    <div class="card row"><span class="ic">🪱</span><div><b>Batch maggot #12</b><small>Panen 3 hari lagi</small></div></div>
                    <div class="toast">Notifikasi baru · Setoran dikonfirmasi</div>
                </div>
            </div>
            <div>
                <p class="lp-kicker reveal">Di dalam aplikasi</p>
                <h2 class="reveal" style="--d:.06s">Semua dalam genggaman.</h2>
                <ul class="lp-feats">
                    <li class="reveal" style="--d:.1s"><b>Tabungan transparan</b><span>Saldo dan riwayat setoran selalu bisa dicek.</span></li>
                    <li class="reveal" style="--d:.16s"><b>Notifikasi langsung</b><span>Bunyi dan getar saat ada kabar baru di lonceng.</span></li>
                    <li class="reveal" style="--d:.22s"><b>Akses sesuai peran</b><span>Petugas, bendahara, dan nasabah hanya melihat yang menjadi haknya.</span></li>
                    <li class="reveal" style="--d:.28s"><b>Login aman</b><span>Kode verifikasi dikirim ke email di setiap masuk.</span></li>
                </ul>
            </div>
        </div>
    </section>

    {{-- UNDUH --}}
    <section class="lp-sec" id="unduh">
        <div class="lp-wrap">
            <div class="lp-dl reveal">
                <div>
                    <p class="lp-kicker">Unduh aplikasi</p>
                    <h2>Pasang KARAKSA WASTE di Android.</h2>
                    <p class="lp-lead">Akun dibuat oleh pengurus program. Kalau belum punya akun, hubungi Kelompok 30.</p>
                    @if ($apk['ada'])
                        <a class="lp-btn big" href="{{ asset('unduh/karaksa-waste.apk') }}" download>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M4 21h16"/></svg>
                            Unduh APK
                        </a>
                        <p class="lp-meta">@if ($apk['version'] !== '') Versi {{ $apk['version'] }} · @endif {{ $apk['mb'] }} MB · Android</p>
                    @else
                        <span class="lp-btn big disabled">Segera hadir</span>
                    @endif
                </div>
                <ol class="lp-steps">
                    <li><b>Unduh</b> berkas APK di atas.</li>
                    <li><b>Izinkan</b> pemasangan dari sumber ini saat Android bertanya.</li>
                    <li><b>Buka</b> aplikasi lalu masuk dengan akunmu. Kode verifikasi dikirim ke email.</li>
                </ol>
            </div>
        </div>
    </section>
</main>

<footer class="lp-foot">
    <img src="{{ asset('images/logo-karaksa-sm.png') }}" width="34" height="34" alt="">
    <p><b>KARAKSA WASTE</b><br>KKN UNTARA Kelompok 30 · Desa Kadu Agung</p>
</footer>

<script src="{{ asset('js/landing.js') }}" defer></script>
</body>
</html>
