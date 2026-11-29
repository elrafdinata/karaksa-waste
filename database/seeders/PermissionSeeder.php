<?php

namespace Database\Seeders;

use App\Modules\IdentityAccess\Models\Permission;
use App\Modules\IdentityAccess\Models\Role;
use Illuminate\Database\Seeder;
use RuntimeException;

class PermissionSeeder extends Seeder
{
    /**
     * Aman dijalankan berulang kali (idempotent).
     * Izin dan pemetaan role di sini adalah DEFAULT berdasarkan Spesifikasi 3.2 dan 3.3.
     * Izin approve untuk nominal besar (ambang kewenangan) masih TBD (Spesifikasi 16.2),
     * jadi approve hanya diberikan ke Super Admin dan Bendahara.
     */

    private const ACTION_LABELS = [
        'view' => 'Melihat',
        'create' => 'Membuat',
        'edit' => 'Mengubah',
        'submit' => 'Mengajukan',
        'approve' => 'Menyetujui',
        'reject' => 'Menolak',
        'reverse' => 'Membatalkan/mengoreksi (reversal)',
        'export' => 'Mengekspor',
        'manage' => 'Mengelola',
        'administer' => 'Mengadministrasi',
    ];

    /** modul => [label, aksi-aksi] */
    private const CATALOG = [
        'users' => ['Pengguna', ['view', 'create', 'edit', 'manage']],
        'roles' => ['Role dan izin', ['view', 'administer']],
        'sessions' => ['Sesi pengguna', ['view', 'manage']],
        'audit' => ['Log audit', ['view', 'export']],
        'settings' => ['Pengaturan sistem', ['view', 'administer']],
        'backup' => ['Backup dan restore', ['view', 'administer']],
        'customers' => ['Nasabah', ['view', 'create', 'edit', 'export']],
        'sorting' => ['Pemilahan', ['view', 'create', 'edit', 'reverse', 'export']],
        'waste_bank' => ['Bank Sampah', ['view', 'create', 'edit', 'submit', 'approve', 'reject', 'reverse', 'export']],
        'maggot' => ['Maggot', ['view', 'create', 'edit', 'approve', 'reverse', 'export']],
        'catfish' => ['Budidaya Lele', ['view', 'create', 'edit', 'reverse', 'export']],
        'residue' => ['Residu', ['view', 'create', 'edit', 'reverse', 'export']],
        'finance' => ['Keuangan', ['view', 'create', 'edit', 'submit', 'approve', 'reject', 'reverse', 'export']],
        'partnership' => ['Kemitraan', ['view', 'create', 'edit', 'submit', 'approve', 'reject', 'export']],
        'inventory' => ['Inventaris', ['view', 'create', 'edit', 'approve', 'reverse', 'export']],
        'daily_logs' => ['Log operasional harian', ['view', 'create', 'edit']],
        'reports' => ['Laporan', ['view', 'export']],
        'documents' => ['Arsip digital', ['view', 'create', 'edit', 'manage']],
        'tickets' => ['Pengaduan', ['view', 'create', 'edit', 'manage']],
        'announcements' => ['Pengumuman', ['view', 'create', 'edit', 'manage']],
        'help_center' => ['Pusat bantuan', ['view', 'manage']],
        'reviews' => ['Evaluasi dan rating', ['view', 'create', 'manage']],
        'facilities_map' => ['Peta fasilitas', ['view', 'manage']],
        'notifications' => ['Notifikasi', ['view', 'manage']],
    ];

    /** Izin umum untuk semua role (informasi dasar). */
    private const COMMON = [
        'announcements.view', 'help_center.view', 'notifications.view', 'facilities_map.view',
    ];

    public function run(): void
    {
        // Pastikan 10 role ada (RoleSeeder juga idempotent).
        $this->call(RoleSeeder::class);

        $catalog = $this->seedPermissions();

        foreach ($this->roleMap() as $roleCode => $patterns) {
            $role = Role::where('code', $roleCode)->first();

            if (! $role) {
                throw new RuntimeException("Role '{$roleCode}' tidak ditemukan.");
            }

            $codes = $this->expand($patterns, $catalog, $roleCode);
            $role->permissions()->sync(Permission::whereIn('code', $codes)->pluck('id'));
        }
    }

    /** @return list<string> semua kode izin */
    private function seedPermissions(): array
    {
        $codes = [];

        foreach (self::CATALOG as $module => [$label, $actions]) {
            foreach ($actions as $action) {
                $code = "{$module}.{$action}";
                Permission::updateOrCreate(
                    ['code' => $code],
                    [
                        'module' => $module,
                        'action' => $action,
                        'name' => self::ACTION_LABELS[$action].' '.$label,
                    ]
                );
                $codes[] = $code;
            }
        }

        return $codes;
    }

    /** @return array<string, list<string>> */
    private function roleMap(): array
    {
        return [
            'super_admin' => ['*'],

            'admin_operasional' => [
                ...self::COMMON,
                'users.view', 'users.create', 'users.edit',
                'customers.*',
                'sorting.view', 'sorting.export',
                'waste_bank.view', 'waste_bank.export',
                'maggot.view', 'maggot.export',
                'catfish.view', 'catfish.export',
                'residue.view', 'residue.export',
                'finance.view', 'finance.export',
                'partnership.view', 'partnership.export',
                'inventory.view', 'inventory.create', 'inventory.edit', 'inventory.approve', 'inventory.export',
                'daily_logs.*',
                'reports.*',
                'documents.*',
                'tickets.*',
                'announcements.*',
                'help_center.*',
                'reviews.view', 'reviews.create', 'reviews.manage',
                'facilities_map.*',
                'notifications.*',
            ],

            'petugas_pemilahan' => [
                ...self::COMMON,
                'tickets.view', 'tickets.create', 'tickets.edit',
                'sorting.view', 'sorting.create', 'sorting.edit',
                'customers.view',
                'daily_logs.view', 'daily_logs.create',
            ],

            'petugas_bank_sampah' => [
                ...self::COMMON,
                'reviews.create',
                'tickets.view', 'tickets.create', 'tickets.edit',
                'customers.view', 'customers.create', 'customers.edit',
                'waste_bank.view', 'waste_bank.create', 'waste_bank.edit', 'waste_bank.submit',
                'sorting.view',
                'daily_logs.view', 'daily_logs.create',
            ],

            'operator_maggot' => [
                ...self::COMMON,
                'tickets.view', 'tickets.create', 'tickets.edit',
                'maggot.view', 'maggot.create', 'maggot.edit',
                'sorting.view', 'catfish.view', 'inventory.view',
                'daily_logs.view', 'daily_logs.create',
            ],

            'operator_lele' => [
                ...self::COMMON,
                'tickets.view', 'tickets.create', 'tickets.edit',
                'catfish.view', 'catfish.create', 'catfish.edit',
                'maggot.view', 'inventory.view',
                'daily_logs.view', 'daily_logs.create',
            ],

            'petugas_residu' => [
                ...self::COMMON,
                'tickets.view', 'tickets.create', 'tickets.edit',
                'residue.view', 'residue.create', 'residue.edit',
                'sorting.view',
                'daily_logs.view', 'daily_logs.create',
            ],

            'bendahara' => [
                ...self::COMMON,
                'tickets.view', 'tickets.create', 'tickets.edit',
                'finance.*',
                'waste_bank.view', 'waste_bank.approve', 'waste_bank.reject', 'waste_bank.export',
                'partnership.view', 'partnership.export',
                'inventory.view',
                'maggot.view', 'catfish.view', 'customers.view',
                'reports.*',
                'documents.view', 'documents.create',
            ],

            'petugas_kemitraan' => [
                ...self::COMMON,
                'tickets.view', 'tickets.create', 'tickets.edit',
                'partnership.view', 'partnership.create', 'partnership.edit', 'partnership.submit', 'partnership.export',
                'inventory.view',
                'documents.view', 'documents.create', 'documents.edit',
                'reports.view',
            ],

            // Nasabah: data miliknya sendiri dijaga oleh pemeriksaan kepemilikan (Policy), bukan izin modul.
            'nasabah' => [
                ...self::COMMON,
                'tickets.create',
                'reviews.create',
            ],
        ];
    }

    /**
     * Ubah pola ("*", "modul.*", "modul.aksi") menjadi daftar kode izin nyata.
     * Pola yang tidak cocok dengan apa pun dianggap salah ketik dan menghentikan seeder.
     *
     * @param  list<string>  $patterns
     * @param  list<string>  $catalog
     * @return list<string>
     */
    private function expand(array $patterns, array $catalog, string $roleCode): array
    {
        $result = [];

        foreach ($patterns as $pattern) {
            $matched = match (true) {
                $pattern === '*' => $catalog,
                str_ends_with($pattern, '.*') => array_filter(
                    $catalog,
                    fn (string $code) => str_starts_with($code, substr($pattern, 0, -1))
                ),
                default => in_array($pattern, $catalog, true) ? [$pattern] : [],
            };

            if ($matched === []) {
                throw new RuntimeException("Pola izin '{$pattern}' pada role '{$roleCode}' tidak cocok dengan izin mana pun.");
            }

            array_push($result, ...$matched);
        }

        return array_values(array_unique($result));
    }
}
