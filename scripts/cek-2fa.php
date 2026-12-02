<?php

// Mencari sisa pemakaian requires_two_factor di luar berkas yang sudah diperbarui.
$root = dirname(__DIR__);
$known = ['Models/Role.php', 'Services/UserManager.php', 'Services/TwoFactorService.php', 'seeders/RoleSeeder.php'];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/app', FilesystemIterator::SKIP_DOTS));
$found = 0;
foreach ($it as $f) {
    if ($f->getExtension() !== 'php' && ! str_ends_with($f->getFilename(), '.blade.php')) {
        continue;
    }
    $p = str_replace('\\', '/', $f->getPathname());
    if (str_contains(file_get_contents($f->getPathname()), 'requires_two_factor')) {
        $ok = false;
        foreach ($known as $k) {
            $ok = $ok || str_ends_with($p, $k);
        }
        if (! $ok) {
            echo "PERIKSA: {$p}\n";
            $found++;
        }
    }
}
echo $found === 0 ? "Tidak ada pemakaian lain requires_two_factor.\n" : "Kirim daftar di atas ke asisten.\n";
