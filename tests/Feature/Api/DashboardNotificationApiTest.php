<?php

namespace Tests\Feature\Api;

use App\Modules\Notifications\Models\UserNotification;

class DashboardNotificationApiTest extends ApiTestCase
{
    private function notify(int $userId, string $title, bool $read = false): UserNotification
    {
        return UserNotification::create([
            'user_id' => $userId,
            'category' => 'system',
            'priority' => 'info',
            'title' => $title,
            'count' => 1,
            'available_at' => now()->subMinute(),
            'read_at' => $read ? now() : null,
        ]);
    }

    public function test_dashboard_dapat_dibuka_dengan_token_penuh(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');

        $this->api('GET', '/api/v1/dashboard', [], $this->fullToken($user))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user', 'generated_at', 'stats', 'tasks', 'charts', 'recent', 'unread_notifications']]);
    }

    public function test_dashboard_bendahara_terbuka_setelah_2fa(): void
    {
        $user = $this->makeUser('bendahara');

        $this->api('GET', '/api/v1/dashboard', [], $this->fullToken($user))->assertOk();
    }

    public function test_notifikasi_hanya_milik_pengguna_sendiri(): void
    {
        $a = $this->makeUser('petugas_bank_sampah');
        $b = $this->makeUser('petugas_bank_sampah');
        $this->notify($a->id, 'Untuk A');
        $this->notify($b->id, 'Untuk B');

        $res = $this->api('GET', '/api/v1/notifications', [], $this->fullToken($a))->assertOk();

        $this->assertStringContainsString('Untuk A', json_encode($res->json()));
        $this->assertStringNotContainsString('Untuk B', json_encode($res->json()));
    }

    public function test_tidak_bisa_menandai_notifikasi_milik_orang_lain(): void
    {
        $a = $this->makeUser('petugas_bank_sampah');
        $b = $this->makeUser('petugas_bank_sampah');
        $milikB = $this->notify($b->id, 'Untuk B');

        $this->api('POST', "/api/v1/notifications/{$milikB->id}/read", [], $this->fullToken($a))
            ->assertStatus(404);

        $this->assertNull($milikB->fresh()->read_at);
    }

    public function test_jumlah_belum_dibaca_dan_tandai_semua_dibaca(): void
    {
        $user = $this->makeUser('petugas_bank_sampah');
        $token = $this->fullToken($user);
        $this->notify($user->id, 'Satu');
        $this->notify($user->id, 'Dua');
        $this->notify($user->id, 'Tiga', true);

        $this->api('GET', '/api/v1/notifications/unread-count', [], $token)
            ->assertOk()->assertJsonPath('data.unread', 2);

        $this->api('POST', '/api/v1/notifications/read-all', [], $token)->assertOk();

        $this->api('GET', '/api/v1/notifications/unread-count', [], $token)
            ->assertOk()->assertJsonPath('data.unread', 0);
    }

    public function test_nasabah_tanpa_izin_notifikasi_ditolak(): void
    {
        $user = $this->makeUser('nasabah');
        // Izin umum role nasabah memuat notifications.view; cabut untuk memastikan server memeriksanya.
        \Illuminate\Support\Facades\DB::table('role_permissions')
            ->whereIn('permission_id', \Illuminate\Support\Facades\DB::table('permissions')->where('code', 'notifications.view')->pluck('id'))
            ->delete();
        $user = $user->fresh();

        $this->api('GET', '/api/v1/notifications', [], $this->fullToken($user))
            ->assertStatus(403)->assertJsonPath('code', 'forbidden');
    }
}
