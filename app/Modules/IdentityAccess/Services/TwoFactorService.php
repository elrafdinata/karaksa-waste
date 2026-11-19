<?php

namespace App\Modules\IdentityAccess\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * 2FA OTP lewat email (Spesifikasi 3.5): kode 6 digit, berlaku 10 menit,
 * sekali pakai, maksimal 5 kali salah. Kode disimpan sebagai hash.
 */
class TwoFactorService
{
    public const CODE_TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    /** Role yang wajib 2FA (Spesifikasi 3.5). */
    private const REQUIRED_ROLE_CODES = ['super_admin', 'admin_operasional', 'bendahara'];

    public function isRequiredFor(User $user): bool
    {
        if ($user->two_factor_enabled) {
            return true;
        }

        // Kolom roles.requires_two_factor adalah sumber utama. Daftar kode tetap
        // dipakai sebagai pengaman: salah satu cocok => 2FA wajib.
        return $user->roles->contains('requires_two_factor', true)
            || $user->roles->pluck('code')->intersect(self::REQUIRED_ROLE_CODES)->isNotEmpty();
    }

    /** Buat kode baru, matikan kode lama, kirim email. Mengembalikan false bila gagal kirim. */
    public function issue(User $user, ?string $ip): bool
    {
        if (blank($user->email)) {
            return false;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($user, $code, $ip) {
            DB::table('two_factor_challenges')
                ->where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now(), 'updated_at' => now()]);

            DB::table('two_factor_challenges')->insert([
                'user_id' => $user->id,
                'channel' => 'email',
                'code_hash' => $this->hash($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
                'ip_address' => $ip,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $minutes = self::CODE_TTL_MINUTES;
        Mail::raw(
            "Kode verifikasi KARAKSA WASTE Anda: {$code}\n\n"
            ."Berlaku {$minutes} menit dan hanya bisa dipakai sekali.\n"
            .'Jangan berikan kode ini kepada siapa pun. Abaikan email ini jika Anda tidak mencoba masuk.',
            fn ($m) => $m->to($user->email)->subject('Kode verifikasi KARAKSA WASTE')
        );

        return true;
    }

    /** @return 'ok'|'invalid'|'expired'|'locked' */
    public function verify(User $user, string $code): string
    {
        return DB::transaction(function () use ($user, $code) {
            $row = DB::table('two_factor_challenges')
                ->where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $row || now()->greaterThan($row->expires_at)) {
                return 'expired';
            }

            if ($row->attempts >= self::MAX_ATTEMPTS) {
                return 'locked';
            }

            if (hash_equals($row->code_hash, $this->hash($code))) {
                DB::table('two_factor_challenges')->where('id', $row->id)
                    ->update(['consumed_at' => now(), 'updated_at' => now()]);

                return 'ok';
            }

            DB::table('two_factor_challenges')->where('id', $row->id)
                ->update(['attempts' => $row->attempts + 1, 'updated_at' => now()]);

            return ($row->attempts + 1) >= self::MAX_ATTEMPTS ? 'locked' : 'invalid';
        });
    }

    public function maskedEmail(User $user): string
    {
        [$name, $domain] = array_pad(explode('@', (string) $user->email, 2), 2, '');

        return substr($name, 0, 2).str_repeat('*', max(strlen($name) - 2, 1)).'@'.$domain;
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
