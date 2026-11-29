<?php

namespace Tests\Feature\Views;

use Illuminate\Support\Facades\Blade;
use ParseError;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Mengompilasi SEMUA tampilan Blade menjadi PHP lalu memeriksa sintaksnya, termasuk halaman yang
 * jarang dibuka. Galat seperti "unexpected end of file, expecting endif" tertangkap di sini,
 * bukan di browser.
 */
class BladeCompileTest extends TestCase
{
    public function test_semua_tampilan_blade_dapat_dikompilasi_menjadi_php_valid(): void
    {
        $root = resource_path('views');
        $bad = [];
        $count = 0;

        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $count++;
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

            try {
                $php = Blade::compileString((string) file_get_contents($file->getPathname()));
                token_get_all($php, TOKEN_PARSE);
            } catch (ParseError $e) {
                $bad[] = "{$relative}: {$e->getMessage()} (baris terkompilasi {$e->getLine()})";
            } catch (\Throwable $e) {
                $bad[] = "{$relative}: gagal dikompilasi - ".$e->getMessage();
            }
        }

        $this->assertGreaterThan(100, $count, 'Daftar tampilan tidak terbaca utuh.');
        $this->assertSame([], $bad, "Tampilan Blade yang gagal dikompilasi:\n".implode("\n", $bad));
    }
}
