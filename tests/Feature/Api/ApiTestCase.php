<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use CreatesUsers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    /** Token penuh langsung (tanpa lewat login). */
    protected function fullToken(User $user): string
    {
        return $user->createToken('tes', ['*'], now()->addDay())->plainTextToken;
    }

    /**
     * Sanctum menyimpan pengguna di memori antar-request dalam satu tes,
     * jadi guard dilupakan dulu agar tiap request benar-benar memeriksa token barunya.
     */
    protected function api(string $method, string $uri, array $data = [], ?string $token = null)
    {
        $this->app['auth']->forgetGuards();

        $headers = ['Accept' => 'application/json'];
        if ($token !== null) {
            $headers['Authorization'] = 'Bearer '.$token;
        }

        return $this->json($method, $uri, $data, $headers);
    }

    protected function login(string $login, string $password = self::PASSWORD)
    {
        return $this->api('POST', '/api/v1/auth/login', [
            'login' => $login, 'password' => $password, 'device_name' => 'tes-hp',
        ]);
    }

    /** Ganti kode OTP terbaru dengan kode yang diketahui tes (kode asli hanya ada di email). */
    protected function setKnownOtp(User $user, string $code = '123456'): void
    {
        DB::table('two_factor_challenges')
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['code_hash' => hash_hmac('sha256', $code, (string) config('app.key')), 'attempts' => 0]);
    }
}
