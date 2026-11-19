<?php

// Menggabungkan teks baru F1 ke lang/id.json dan lang/en.json. Aman dijalankan ulang:
// hanya menambah kunci yang belum ada, tidak pernah menimpa terjemahan yang sudah ada.
$base = dirname(__DIR__);
$flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT;
$sets = [];

foreach (['id', 'en'] as $loc) {
    $target = "$base/lang/$loc.json";
    $existing = is_file($target) ? json_decode(file_get_contents($target), true, 512, JSON_THROW_ON_ERROR) : [];
    $fragment = json_decode(file_get_contents("$base/lang-fragments/$loc.json"), true, 512, JSON_THROW_ON_ERROR);
    $added = 0;

    foreach ($fragment as $key => $value) {
        if (! array_key_exists($key, $existing)) {
            $existing[$key] = $value;
            $added++;
        }
    }

    file_put_contents($target, json_encode($existing, $flags)."\n");
    $sets[$loc] = array_keys($existing);
    echo "$loc.json: +$added kunci, total ".count($existing)."\n";
}

$diff = array_merge(array_diff($sets['id'], $sets['en']), array_diff($sets['en'], $sets['id']));
echo $diff === [] ? "Himpunan kunci id dan en SAMA.\n" : 'PERHATIAN, kunci tidak sama: '.implode(' | ', $diff)."\n";
