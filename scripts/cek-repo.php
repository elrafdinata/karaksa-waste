<?php
// Pemeriksa sebelum commit/push: berkas rahasia, zip/APK/dump, kunci penandatanganan, dan isi yang mencurigakan.
// Pakai: php scripts\cek-repo.php   (hanya membaca; tidak mengubah apa pun)
$root = dirname(__DIR__);
chdir($root);

function sh(string $cmd): array { exec($cmd.' 2>&1', $out, $code); return [$out, $code]; }

[$tracked, $c] = sh('git ls-files');
if ($c !== 0) { fwrite(STDERR, "Bukan repo git.\n"); exit(2); }
[$untracked] = sh('git ls-files --others --exclude-standard');
$files = array_values(array_filter(array_merge($tracked, $untracked)));

$bad = [];
$nameRules = [
    '#(^|/)\.env($|\.)(?!example)#' => 'berkas .env',
    '#\.(zip|tar|gz|7z|rar)$#i' => 'arsip (zip dll.)',
    '#\.(apk|aab)$#i' => 'APK/AAB',
    '#\.(jks|keystore|pem|p12|key)$#i' => 'kunci/sertifikat',
    '#(^|/)key\.properties$#' => 'key.properties (kata sandi keystore)',
    '#(^|/)local\.properties$#' => 'local.properties (path lokal)',
    '#\.(sql|sqlite|sqlite3|bak)$#i' => 'dump database',
    '#(^|/)public/hot$#' => 'public/hot (sisa npm run dev)',
    '#(^|/)(backups?|_to_delete)/(?!\.gitignore$|\.gitkeep$)#' => 'isi folder backup',
];
$contentRules = [
    '/^(DB|MAIL|REDIS)_PASSWORD=.+/m' => 'kata sandi terisi',
    '/^APP_KEY=base64:/m' => 'APP_KEY asli',
    '/-----BEGIN (RSA |EC )?PRIVATE KEY-----/' => 'private key',
    '/(ghp_[A-Za-z0-9]{30,}|AKIA[0-9A-Z]{16})/' => 'token GitHub/AWS',
];

foreach ($files as $f) {
    if (! is_file($f)) { continue; }
    foreach ($nameRules as $re => $why) {
        if (preg_match($re, $f)) { $bad[] = "[$why] $f"; }
    }
    if (filesize($f) < 1_000_000 && ! preg_match('#\.(png|jpe?g|gif|webp|ico|woff2?|ttf|pdf|jar)$#i', $f) && ! str_starts_with($f, 'vendor/')) {
        $txt = file_get_contents($f);
        foreach ($contentRules as $re => $why) {
            if ($f !== 'scripts/cek-repo.php' && $f !== '.env.example' && preg_match($re, $txt)) { $bad[] = "[isi: $why] $f"; }
        }
    }
}

// Riwayat commit: berkas terlarang yang pernah masuk.
[$hist] = sh('git log --all --name-only --pretty=format:');
$seen = [];
foreach (array_unique(array_filter($hist)) as $f) {
    foreach ($nameRules as $re => $why) {
        if (preg_match($re, $f) && ! isset($seen[$f])) { $seen[$f] = true; $bad[] = "[RIWAYAT: $why] $f"; }
    }
}

[$big] = sh('git ls-files -z');
foreach ($tracked as $f) {
    if (is_file($f) && filesize($f) > 5_000_000) { $bad[] = '[besar >5MB] '.$f; }
}

if ($bad) {
    echo "TEMUAN (".count($bad)."):\n - ".implode("\n - ", array_unique($bad))."\n\nPerbaiki dulu sebelum commit/push.\n";
    exit(1);
}
echo "BERSIH: ".count($files)." berkas diperiksa, tidak ada rahasia/arsip/dump yang mencurigakan.\n";
