<?php

namespace App\Modules\IdentityAccess\Support;

/**
 * Ringkasan sederhana "Browser di Sistem Operasi" dari user agent.
 * Cukup untuk daftar sesi; bukan pengenal perangkat yang presisi.
 */
class UserAgentSummary
{
    public static function describe(?string $userAgent): string
    {
        if (! $userAgent) {
            return 'Perangkat tidak dikenal';
        }

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') || str_contains($userAgent, 'Opera') => 'Opera',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') || str_contains($userAgent, 'CriOS/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Browser lain',
        };

        $os = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Mac OS X') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'sistem lain',
        };

        return "{$browser} di {$os}";
    }
}
