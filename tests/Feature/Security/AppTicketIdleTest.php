<?php

namespace Tests\Feature\Security;

use App\Modules\IdentityAccess\Http\Middleware\EnforceSessionTimeout;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Feature\Api\ApiTestCase;

class AppTicketIdleTest extends ApiTestCase
{
    public function test_token_baru_boleh_meminta_tiket(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $token = $this->fullToken($user);

        $this->api('POST', '/api/v1/auth/web-ticket', ['path' => '/dashboard'], $token)->assertOk();
    }

    public function test_token_lama_tanpa_aktivitas_ditolak_dan_dicabut(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $token = $this->fullToken($user);
        PersonalAccessToken::query()->update(['created_at' => now()->subHours(5)]);

        $this->api('POST', '/api/v1/auth/web-ticket', ['path' => '/dashboard'], $token)
            ->assertStatus(401)->assertJsonPath('code', 'idle_timeout');

        // Token dicabut: tidak bisa dipakai lagi untuk apa pun.
        $this->api('GET', '/api/v1/me', [], $token)->assertStatus(401);
    }

    public function test_token_lama_tetap_boleh_bila_pengguna_baru_aktif(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $token = $this->fullToken($user);
        PersonalAccessToken::query()->update(['created_at' => now()->subHours(5)]);
        Cache::put(EnforceSessionTimeout::ACTIVE_KEY.$user->id, time() - 60, now()->addDay());

        $this->api('POST', '/api/v1/auth/web-ticket', ['path' => '/dashboard'], $token)->assertOk();
    }

    public function test_aktivitas_yang_sudah_lewat_batas_ditolak(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $token = $this->fullToken($user);
        PersonalAccessToken::query()->update(['created_at' => now()->subHours(5)]);
        Cache::put(EnforceSessionTimeout::ACTIVE_KEY.$user->id, time() - 3600, now()->addDay());

        $this->api('POST', '/api/v1/auth/web-ticket', ['path' => '/dashboard'], $token)
            ->assertStatus(401)->assertJsonPath('code', 'idle_timeout');
    }
}
