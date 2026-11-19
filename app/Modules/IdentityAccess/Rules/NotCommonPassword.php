<?php

namespace App\Modules\IdentityAccess\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Menolak password umum/lemah (Spesifikasi 3.5). Daftar dipakai lokal, tanpa
 * layanan luar. Pemeriksaan juga menangkap variasi umum: angka/simbol di
 * belakang ("password123!") dan huruf diganti angka ("p4ssw0rd").
 */
class NotCommonPassword implements ValidationRule
{
    private const SUFFIX_CHARS = '0123456789!@#$%^&*()._-+=';

    private const LEET = ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's', '!' => 'i'];

    private const COMMON = [
        'password', 'passw0rd', 'passwd', 'passpass', 'katasandi', 'kata sandi', 'sandi', 'gantipassword',
        'passwordbaru', 'changeme', 'ganti', 'qwerty', 'qwertyuiop', 'qwertyui', 'asdfghjkl', 'asdfgh', 'asdasd',
        'asdfasdf', 'zxcvbnm', 'zxcvbn', 'qazwsx', 'qazwsxedc', 'abcdef', 'abcdefg', 'abcdefgh', 'abcdefghij',
        'abc', 'abcd', 'iloveyou', 'welcome', 'admin', 'administrator', 'letmein', 'monkey', 'dragon', 'master',
        'login', 'sunshine', 'princess', 'football', 'baseball', 'superman', 'batman', 'trustno', 'trustno1',
        'secret', 'rahasia', 'default', 'guest', 'user', 'username', 'root', 'toor', 'test', 'tester', 'testing',
        'halo', 'hello', 'selamat', 'selamatdatang', 'bismillah', 'sayang', 'sayangku', 'cintaku', 'indonesia',
        'merdeka', 'garuda', 'bangsa', 'jakarta', 'tangerang', 'banten', 'sampah', 'banksampah', 'maggot', 'lele',
        'karaksa', 'karaksawaste', 'kaduagung', 'tigaraksa', 'untara', 'kkn', 'kkn30', 'kelompok30', 'bendahara',
        'superadmin', 'adminoperasional', 'petugas', 'nasabah', 'operator',
    ];

    public function __construct(private ?string $username = null, private ?string $email = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $plain = Str::lower((string) $value);

        if ($this->isWeak($plain)) {
            $fail('Password terlalu umum atau mudah ditebak. Pilih password lain.');
        }
    }

    private function isWeak(string $plain): bool
    {
        // Hanya 1-2 jenis karakter berulang, misalnya "aaaaaaaaaa1".
        if (count(array_unique(mb_str_split($plain))) <= 2) {
            return true;
        }

        $own = array_filter([
            $this->username ? Str::lower($this->username) : null,
            $this->email ? Str::lower(Str::before($this->email, '@')) : null,
        ]);

        foreach ($this->candidates($plain) as $candidate) {
            if ($candidate === '') {
                continue;
            }

            if (in_array($candidate, self::COMMON, true) || in_array($candidate, $own, true)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private function candidates(string $plain): array
    {
        $stripped = rtrim($plain, self::SUFFIX_CHARS);
        $leet = strtr($plain, self::LEET);

        return array_values(array_unique([
            $plain,
            $stripped,
            strtr($stripped, self::LEET),
            $leet,
            rtrim($leet, self::SUFFIX_CHARS),
        ]));
    }
}
