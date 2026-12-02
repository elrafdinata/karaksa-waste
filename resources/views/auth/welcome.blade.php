@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 11 ? __('Selamat pagi') : ($hour < 15 ? __('Selamat siang') : ($hour < 18 ? __('Selamat sore') : __('Selamat malam')));
    $firstName = \Illuminate\Support\Str::of((string) auth()->user()?->name)->trim()->explode(' ')->first() ?: __('Sahabat KARAKSA');
    $target = url($next);
    $payload = [
        'next' => $target,
        'name' => $firstName,
        'quotes' => [
            __('Setiap kilogram sampah yang kamu pilah hari ini adalah satu langkah kecil menuju Kadu Agung yang lebih bersih.'),
            __('Sampah organik bukan akhir cerita: ia menjadi maggot, lalu pakan lele, lalu kembali menjadi manfaat.'),
            __('Bumi tidak butuh segelintir orang yang sempurna, tetapi banyak orang yang peduli dan konsisten.'),
            __('Memilah itu kecil di tangan, besar di dampak.'),
            __('Kelurahan yang bersih dimulai dari rumah yang memilah.'),
            __('Yang kita rawat hari ini adalah warisan untuk anak cucu kita.'),
        ],
        'status' => [__('Menyiapkan ruang kerjamu…'), __('Memuat data terbaru…'), __('Hampir siap…')],
    ];
    $cssVersion = file_exists(public_path('css/welcome.css')) ? filemtime(public_path('css/welcome.css')) : 1;
    $jsVersion = file_exists(public_path('js/welcome.js')) ? filemtime(public_path('js/welcome.js')) : 1;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f1f14">
    <meta name="robots" content="noindex">
    <title>{{ __('Selamat datang') }} — KARAKSA WASTE</title>
    <link rel="stylesheet" href="{{ asset('css/welcome.css') }}?v={{ $cssVersion }}">
    <link rel="prefetch" href="{{ $target }}">
    <noscript><meta http-equiv="refresh" content="3;url={{ $target }}"></noscript>
</head>
<body class="kw-welcome">
<div class="kw-bg" aria-hidden="true">
    <i class="kw-blob kw-blob-a"></i><i class="kw-blob kw-blob-b"></i><i class="kw-blob kw-blob-c"></i>
    <div class="kw-grain"></div>
</div>
<div class="kw-particles" id="kw-particles" aria-hidden="true"></div>

<main class="kw-stage" id="kw-stage">
    <header class="kw-brand">
        <img src="{{ asset('images/logo-karaksa-sm.png') }}" srcset="{{ asset('images/logo-karaksa-sm.png') }} 1x, {{ asset('images/logo-karaksa.png') }} 2x" alt="Logo KARAKSA Kelompok 30" width="44" height="44">
        <div>
            <strong>KARAKSA WASTE</strong>
            <span>KKN UNTARA · {{ __('Kelompok 30') }} · 2026</span>
        </div>
    </header>

    <section class="kw-hero">
        <div class="kw-art" aria-hidden="true">
            <svg viewBox="0 0 400 400" role="img" focusable="false">
                <defs>
                    <radialGradient id="kwGlow" cx="50%" cy="50%" r="50%">
                        <stop offset="0" stop-color="#c8e28a" stop-opacity=".55"/>
                        <stop offset="1" stop-color="#c8e28a" stop-opacity="0"/>
                    </radialGradient>
                    <radialGradient id="kwOcean" cx="35%" cy="30%" r="80%">
                        <stop offset="0" stop-color="#3f9a8f"/>
                        <stop offset=".6" stop-color="#1f6b66"/>
                        <stop offset="1" stop-color="#12403f"/>
                    </radialGradient>
                    <linearGradient id="kwLand" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#b6d86f"/>
                        <stop offset="1" stop-color="#6fa04a"/>
                    </linearGradient>
                    <linearGradient id="kwLeaf" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#e0f2a3"/>
                        <stop offset="1" stop-color="#8bc34a"/>
                    </linearGradient>
                    <clipPath id="kwEarthClip"><circle cx="200" cy="200" r="105"/></clipPath>
                </defs>

                <circle class="kw-glow" cx="200" cy="200" r="190" fill="url(#kwGlow)"/>

                <g class="kw-ring">
                    <circle cx="200" cy="200" r="178" class="kw-ring-line"/>
                    <circle cx="200" cy="22" r="6" class="kw-ring-dot"/>
                    <circle cx="378" cy="200" r="4" class="kw-ring-dot"/>
                    <circle cx="74" cy="326" r="5" class="kw-ring-dot"/>
                </g>

                <g class="kw-arrows">
                    <path d="M347.7 226.0 A150 150 0 0 1 205.2 349.9" class="kw-arrow-line"/><path d="M192.2 350.4 L205.5 358.9 L204.9 340.9Z" class="kw-arrow-head"/>
                    <path d="M103.6 314.9 A150 150 0 0 1 67.6 129.6" class="kw-arrow-line"/><path d="M73.7 118.1 L59.6 125.4 L75.5 133.8Z" class="kw-arrow-head"/>
                    <path d="M148.7 59.0 A150 150 0 0 1 327.2 120.5" class="kw-arrow-line"/><path d="M334.1 131.5 L334.8 115.7 L319.6 125.3Z" class="kw-arrow-head"/>
                </g>

                <g class="kw-earth">
                    <circle cx="200" cy="200" r="105" fill="url(#kwOcean)"/>
                    <g clip-path="url(#kwEarthClip)">
                        <g class="kw-land">
                            <path d="M120 170 C135 140 170 135 185 155 C200 175 180 195 160 200 C140 205 110 195 120 170Z"/>
                            <path d="M215 215 C240 195 275 205 280 235 C283 262 250 282 228 270 C205 258 198 232 215 215Z"/>
                            <path d="M205 120 C225 112 250 122 248 140 C246 156 222 160 210 150 C198 140 196 126 205 120Z"/>
                            <path d="M110 250 C125 238 150 242 155 258 C160 274 138 286 122 280 C106 274 102 260 110 250Z"/>
                        </g>
                        <ellipse cx="165" cy="150" rx="70" ry="38" fill="#fff" opacity=".10" transform="rotate(-25 165 150)"/>
                    </g>
                    <circle cx="200" cy="200" r="105" fill="none" stroke="#e8f5c8" stroke-opacity=".35" stroke-width="2"/>

                    <path class="kw-stem" d="M200 98 C200 82 196 68 200 46" pathLength="1"/>
                    <path class="kw-leaf kw-leaf-l" d="M199 74 C180 70 166 56 164 42 C182 42 196 54 199 74Z"/>
                    <path class="kw-leaf kw-leaf-r" d="M201 62 C220 58 234 44 236 30 C218 30 204 42 201 62Z"/>
                    <path class="kw-leaf kw-leaf-t" d="M200 48 C194 38 196 28 200 22 C204 28 206 38 200 48Z"/>
                </g>

                <g class="kw-sparks">
                    <circle cx="96" cy="120" r="2.4"/><circle cx="312" cy="96" r="2"/><circle cx="330" cy="290" r="2.6"/>
                    <circle cx="86" cy="276" r="2"/><circle cx="250" cy="352" r="2.2"/><circle cx="150" cy="40" r="1.8"/>
                </g>
            </svg>
        </div>

        <div class="kw-copy">
            <p class="kw-hello">{{ $greeting }},</p>
            <h1 class="kw-name" id="kw-name" aria-label="{{ $firstName }}">{{ $firstName }}</h1>
            <p class="kw-thanks">{{ __('Terima kasih sudah ikut menjaga lingkungan.') }}</p>

            <figure class="kw-quote" aria-live="polite">
                <blockquote id="kw-quote-text"></blockquote>
                <div class="kw-dots" id="kw-dots" aria-hidden="true"></div>
            </figure>

            <ul class="kw-pillars" aria-hidden="true">
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h18v12H3zM3 11h18M8 15h3"/></svg>{{ __('Bank Sampah') }}</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21c-4-3-7-6-7-10a7 7 0 0114 0c0 4-3 7-7 10zM12 7v6M9 10h6"/></svg>{{ __('Maggot') }}</li>
                <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12c3-5 9-6 13-3l3-2v10l-3-2c-4 3-10 2-13-3z"/></svg>{{ __('Lele') }}</li>
            </ul>
        </div>
    </section>

    <footer class="kw-foot">
        <div class="kw-progress" aria-hidden="true"><i></i></div>
        <div class="kw-foot-row">
            <p id="kw-status" role="status">{{ __('Menyiapkan ruang kerjamu…') }}</p>
            <a href="{{ $target }}" id="kw-skip" class="kw-skip" aria-label="{{ __('Lewati sambutan') }}">{{ __('Lewati') }} <span aria-hidden="true">›</span></a>
        </div>
    </footer>
</main>

<script type="application/json" id="kw-welcome-data">{!! json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<script src="{{ asset('js/welcome.js') }}?v={{ $jsVersion }}" defer></script>
</body>
</html>
