<?php

// Menyiapkan rilis APK baru: php scripts\release-android.php 1.2.0 3 [build_minimum] ["catatan"]
// Mengubah versi di mobile/pubspec.yaml dan mobile/lib/core/config/app_config.dart, lalu menulis
// version.json di folder induk proyek (C:\laragon\www\version.json) untuk diunggah bersama APK.
$version = $argv[1] ?? '';
$build = (int) ($argv[2] ?? 0);
$min = isset($argv[3]) ? (int) $argv[3] : 1;
$notes = $argv[4] ?? '';

if (! preg_match('/^\d+\.\d+\.\d+$/', $version) || $build < 1) {
    fwrite(STDERR, "Pemakaian: php scripts\\release-android.php 1.2.0 3 [build_minimum] [\"catatan\"]\n");
    exit(1);
}
$min = max(0, min($min, $build));

$root = dirname(__DIR__);
$pub = $root.'/mobile/pubspec.yaml';
$cfg = $root.'/mobile/lib/core/config/app_config.dart';
foreach ([$pub, $cfg] as $f) {
    if (! is_file($f)) {
        fwrite(STDERR, "Tidak ditemukan: {$f}\n");
        exit(1);
    }
}

$s = file_get_contents($pub);
$s = preg_replace('/^version:\s*\S+\s*$/m', "version: {$version}+{$build}", $s, 1, $c1);
$t = file_get_contents($cfg);
$t = preg_replace("/static const appVersion = '[^']*';/", "static const appVersion = '{$version}';", $t, 1, $c2);
$t = preg_replace('/static const appBuild = \d+;/', "static const appBuild = {$build};", $t, 1, $c3);
if ($c1 !== 1 || $c2 !== 1 || $c3 !== 1) {
    fwrite(STDERR, "Baris versi tidak ditemukan (pubspec: {$c1}, appVersion: {$c2}, appBuild: {$c3}).\n");
    exit(1);
}
file_put_contents($pub, $s);
file_put_contents($cfg, $t);

$json = json_encode(
    ['version' => $version, 'build' => $build, 'min_build' => $min, 'notes' => $notes],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
)."\n";
$out = dirname($root).'/version.json';
file_put_contents($out, $json);

echo "Versi APK: {$version}+{$build} (minimum build {$min})\n";
echo "Berkas untuk diunggah bersama APK: {$out}\n";
