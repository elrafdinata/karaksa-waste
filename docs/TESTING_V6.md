# V6 - Tes render halaman dan penjaga Blade

| Berkas | Isi |
|---|---|
| `tests/Unit/BladeSafetyTest.php` | Cepat, tanpa database. Menjaga pola Blade yang pernah merusak layout: `@php(...)` satu baris yang muncul sebelum blok `@php ... @endphp` (Blade memasangkan keduanya dan menelan `@if`/`@endif` di antaranya), serta keseimbangan direktif di semua tampilan. |
| `tests/Feature/Views/BladeCompileTest.php` | Mengompilasi SEMUA tampilan Blade menjadi PHP dan memeriksa sintaksnya. |
| `tests/Feature/Views/PageRenderTest.php` | Dashboard tiap role tampil (200); semua halaman GET tanpa parameter tidak galat server untuk super admin, admin operasional, bendahara, dan petugas bank sampah; halaman login dan 404 tampil. |

Batas: halaman berparameter (detail, ubah) dan berkas unduhan (PDF/Excel) tidak dibuka; yang berparameter tetap terjaga oleh tes kompilasi.

Perbaikan yang menyertainya: `tickets/show.blade.php` memakai `@php(...)` sebelum blok `@php`; diubah ke bentuk blok.

Jalankan: `php artisan test` (atau `php artisan test --filter=Views`).
