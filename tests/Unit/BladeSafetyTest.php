<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Penjaga statis untuk cacat Blade yang pernah merusak layout (Fase 12 / U5).
 *
 * Blade mencari "@php ... @endphp" secara berpasangan. Bentuk satu baris "@php(...)" TIDAK punya
 * pasangan "@endphp", jadi bila di bawahnya ada blok "@php ... @endphp" lain, pasangan itu
 * menelan semua baris di antaranya (termasuk @if/@endif) dan halaman gagal dengan ParseError.
 * Tes ini tidak butuh database atau aplikasi, jadi cepat.
 */
class BladeSafetyTest extends TestCase
{
    private const DIRECTIVES = '@(if|elseif|else|endif|can|cannot|endcan|endcannot|canany|endcanany|foreach|endforeach|forelse|endforelse|for|endfor|while|endwhile|auth|endauth|guest|endguest|unless|endunless|isset|endisset|section|endsection|push|endpush|hasSection|sectionMissing|extends|include)\b';

    /** @return list<string> */
    private function views(): array
    {
        $root = dirname(__DIR__, 2).'/resources/views';
        $files = [];

        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php')) {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }

    private function stripComments(string $src): string
    {
        return (string) preg_replace('/\{\{--.*?--\}\}/s', '', $src);
    }

    public function test_ada_cukup_banyak_tampilan_yang_diperiksa(): void
    {
        $this->assertGreaterThan(100, count($this->views()));
    }

    public function test_blok_php_tidak_menelan_direktif_blade(): void
    {
        $bad = [];

        foreach ($this->views() as $path) {
            $src = $this->stripComments((string) file_get_contents($path));

            if (preg_match_all('/(?<!@)@php(.*?)@endphp/s', $src, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[1] as [$body, $offset]) {
                    if (preg_match('/'.self::DIRECTIVES.'/', $body, $hit)) {
                        $line = substr_count($src, "\n", 0, $offset) + 1;
                        $bad[] = basename(dirname($path)).'/'.basename($path)." baris ±{$line}: blok @php memuat @{$hit[1]}";
                    }
                }
            }
        }

        $this->assertSame([], $bad, "Blok @php yang menelan direktif Blade (kemungkinan @php(...) satu baris lalu blok @php lain):\n".implode("\n", $bad));
    }

    public function test_php_satu_baris_tidak_mendahului_blok_php_dalam_berkas_yang_sama(): void
    {
        $bad = [];

        foreach ($this->views() as $path) {
            $src = $this->stripComments((string) file_get_contents($path));

            // Urutan berbahaya: "@php(...)" muncul SEBELUM sebuah blok "@php ... @endphp".
            $inline = preg_match('/(?<!@)@php\s*\(/', $src, $a, PREG_OFFSET_CAPTURE) ? $a[0][1] : null;

            $lastBlock = null;
            if (preg_match_all('/(?<!@)@php(?!\s*\()/', $src, $b, PREG_OFFSET_CAPTURE)) {
                $lastBlock = end($b[0])[1];
            }

            if ($inline !== null && $lastBlock !== null && $inline < $lastBlock) {
                $bad[] = basename(dirname($path)).'/'.basename($path).': @php(...) muncul sebelum blok @php; ubah yang satu baris ke bentuk blok @php ... @endphp';
            }
        }

        $this->assertSame([], $bad, implode("\n", $bad));
    }

    public function test_direktif_pembuka_dan_penutup_seimbang(): void
    {
        $pairs = [
            'if' => 'endif', 'can' => 'endcan', 'canany' => 'endcanany', 'foreach' => 'endforeach',
            'forelse' => 'endforelse', 'auth' => 'endauth', 'guest' => 'endguest', 'unless' => 'endunless',
            'isset' => 'endisset', 'for' => 'endfor', 'while' => 'endwhile',
        ];
        $bad = [];

        foreach ($this->views() as $path) {
            $src = $this->stripComments((string) file_get_contents($path));
            $src = (string) preg_replace('/(?<!@)@php(?!\s*\().*?@endphp/s', '', $src);
            $src = (string) preg_replace('/(?<!@)@php\s*\(.*?\)\s*$/m', '', $src);

            foreach ($pairs as $open => $close) {
                $o = preg_match_all('/(?<![\w@])@'.$open.'\b/', $src);

                // @hasSection dan @sectionMissing ditutup dengan @endif, jadi dihitung sebagai pembuka "if".
                if ($open === 'if') {
                    $o += preg_match_all('/(?<![\w@])@(hasSection|sectionMissing)\b/', $src);
                }
                $c = preg_match_all('/(?<![\w@])@'.$close.'\b/', $src);

                // "@if" sebaris dengan "@endif" di baris yang sama tetap dihitung adil di kedua sisi.
                if ($o !== $c) {
                    $bad[] = basename(dirname($path)).'/'.basename($path).": @{$open}={$o} tetapi @{$close}={$c}";
                }
            }
        }

        $this->assertSame([], $bad, "Direktif Blade tidak seimbang:\n".implode("\n", $bad));
    }
}
