<?php

/*
 * Data contoh DEMO untuk KARAKSA WASTE.
 * Jalankan:  set "DEMO_OK=1" && php artisan tinker scripts\demo-data.php
 *
 * - Idempoten: dijalankan ulang tidak menggandakan data (nasabah dicek lewat nama,
 *   intake lewat catatan "demo-seed:N", kas dan penarikan lewat kunci idempotensi).
 * - Memakai layanan resmi aplikasi (tarif, intake, setoran, kas, penarikan), jadi buku besar,
 *   audit, dan aturan maker-checker tetap berlaku.
 * - Buku besar bersifat hanya-tambah: data ini TIDAK bisa dihapus rapi. Jalankan di database
 *   demo, atau backup dulu (scripts\backup.ps1) dan pulihkan bila ingin kembali bersih.
 * - Tidak membuat akun login baru dan tidak mengubah tarif yang sudah ada.
 */

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\CustomerCategory;
use App\Modules\Customer\Services\CustomerManager;
use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Models\FinanceCategory;
use App\Modules\Finance\Services\CashTransactionManager;
use App\Modules\WasteBank\Models\BankDeposit;
use App\Modules\WasteBank\Models\BankWithdrawal;
use App\Modules\WasteBank\Services\DepositManager;
use App\Modules\WasteBank\Services\WithdrawalManager;
use App\Modules\WasteSorting\Models\WasteCategory;
use App\Modules\WasteSorting\Models\WasteIntake;
use App\Modules\WasteSorting\Models\WasteRate;
use App\Modules\WasteSorting\Services\IntakeManager;
use App\Modules\WasteSorting\Services\RateManager;

if (getenv('DEMO_OK') !== '1') {
    echo "Dibatalkan. Jalankan dengan: set \"DEMO_OK=1\" && php artisan tinker scripts\\demo-data.php\n";

    return;
}

if (app()->environment('production')) {
    echo "Dibatalkan: lingkungan produksi.\n";

    return;
}

$report = [];

// --- Pelaku: pengguna aktif yang sudah ada, dipilih per role dan dibuat berbeda satu sama lain.
$pool = User::where('status', 'active')->with('roles')->get();
$pick = function (array $roles, array $exclude = []) use ($pool) {
    foreach ($roles as $role) {
        $u = $pool->first(fn ($x) => ! in_array($x->id, $exclude, true) && $x->roles->contains('code', $role));
        if ($u) {
            return $u;
        }
    }

    return $pool->first(fn ($x) => ! in_array($x->id, $exclude, true));
};

$sorter = $pick(['petugas_pemilahan', 'admin_operasional', 'super_admin']);
$teller = $pick(['petugas_bank_sampah', 'admin_operasional', 'super_admin'], [$sorter?->id]);
$treasurer = $pick(['bendahara', 'admin_operasional', 'super_admin']);
$approver = $pick(['super_admin', 'admin_operasional', 'bendahara'], [$treasurer?->id, $teller?->id]);

if (! $sorter || ! $teller || ! $treasurer || ! $approver) {
    echo "Dibatalkan: butuh minimal beberapa pengguna aktif yang berbeda (petugas, bendahara, admin). Buat akun dulu.\n";

    return;
}

echo "Pelaku: pemilahan={$sorter->username}, bank={$teller->username}, kas={$treasurer->username}, persetujuan={$approver->username}\n";

// --- 1. Nasabah
$cats = CustomerCategory::pluck('id', 'code');
$people = [
    ['Siti Aminah', 'rumah_tangga', 'Kp. Kadu Agung RT 01/02'],
    ['Budi Santoso', 'rumah_tangga', 'Kp. Kadu Agung RT 02/02'],
    ['Warung Bu Ratna', 'umkm', 'Jl. Raya Kadu Agung'],
    ['Dewi Lestari', 'rumah_tangga', 'Kp. Pasir RT 03/01'],
    ['Ahmad Fauzi', 'rumah_tangga', 'Kp. Pasir RT 01/01'],
    ['Katering Berkah', 'umkm', 'Perum Tigaraksa Asri'],
    ['SDN Kadu Agung 1', 'mitra_lembaga', 'Jl. Pendidikan'],
    ['Rina Marlina', 'rumah_tangga', 'Kp. Sawah RT 04/03'],
];
$customers = [];
$created = 0;
foreach ($people as $i => [$name, $cat, $addr]) {
    $c = Customer::where('name', $name)->first();
    if (! $c) {
        $c = app(CustomerManager::class)->create($sorter, [
            'customer_category_id' => $cats[$cat],
            'name' => $name,
            'phone' => '08123'.str_pad((string) (400100 + $i), 6, '0', STR_PAD_LEFT),
            'address' => $addr.' (data demo)',
            'joined_at' => now()->subDays(30 - $i)->toDateString(),
        ]);
        $created++;
    }
    $customers[] = $c;
}
$report[] = "Nasabah baru: {$created} (total demo: ".count($customers).')';

// --- 2. Tarif: hanya untuk jenis bernilai yang belum punya tarif disetujui
$rates = ['pet' => 3500, 'kardus' => 1500, 'kertas' => 1200, 'logam' => 5000, 'minyak_jelantah' => 6000];
$rateNew = 0;
foreach ($rates as $code => $price) {
    $cat = WasteCategory::where('code', $code)->first();
    if (! $cat || WasteRate::where('waste_category_id', $cat->id)->where('status', 'approved')->exists()) {
        continue;
    }
    try {
        $draft = app(RateManager::class)->createDraft($sorter, $cat, ['rate' => $price, 'effective_from' => today()->toDateString()]);
        app(RateManager::class)->approve($approver, $draft);
        $rateNew++;
    } catch (Throwable $e) {
        $report[] = "Tarif {$code} dilewati: ".$e->getMessage();
    }
}
$report[] = "Tarif baru disetujui: {$rateNew} (tarif yang sudah ada tidak diubah)";

// --- 3. Intake terkonfirmasi + setoran terverifikasi
$catId = WasteCategory::pluck('id', 'code');
$plans = [
    [0, [['pet', 20], ['kardus', 8]]],
    [1, [['kertas', 12], ['kardus', 6]]],
    [2, [['minyak_jelantah', 10], ['kardus', 15]]],
    [3, [['pet', 6], ['logam', 4]]],
    [4, [['kardus', 10], ['kertas', 7]]],
    [5, [['minyak_jelantah', 14], ['pet', 9]]],
    [6, [['kertas', 25], ['kardus', 20], ['pet', 12]]],
    [7, [['logam', 6], ['pet', 5]]],
    [0, [['kertas', 9], ['logam', 3]]],
    [2, [['pet', 11], ['kardus', 9]]],
];
$intakeNew = 0;
$verified = 0;
foreach ($plans as $n => [$ci, $items]) {
    $tag = 'demo-seed:'.($n + 1);
    if (WasteIntake::where('notes', $tag)->exists()) {
        continue;
    }
    try {
        $rows = [];
        foreach ($items as [$code, $kg]) {
            if (! isset($catId[$code])) {
                throw new RuntimeException("jenis {$code} tidak ada");
            }
            $rows[] = ['waste_category_id' => $catId[$code], 'weight' => $kg];
        }
        $im = app(IntakeManager::class);
        $draft = $im->createDraft($sorter, [
            'source_type' => 'customer',
            'customer_id' => $customers[$ci]->id,
            'received_at' => now()->subMinutes(5 * (count($plans) - $n))->toDateTimeString(),
            'notes' => $tag,
            'items' => $rows,
        ]);
        $im->confirm($sorter, $draft);
        $intakeNew++;

        $itemIds = $draft->items()->pluck('id');
        foreach (BankDeposit::whereIn('waste_intake_item_id', $itemIds)->where('status', 'pending')->get() as $dep) {
            app(DepositManager::class)->verify($teller, $dep);
            $verified++;
        }
    } catch (Throwable $e) {
        $report[] = "Intake {$tag} dilewati: ".$e->getMessage();
    }
}
$report[] = "Intake baru: {$intakeNew}, setoran terverifikasi: {$verified}";

// --- 4. Kas (diajukan bendahara, disetujui orang lain)
$account = CashAccount::where('code', 'KAS-UTAMA')->first();
$cashNew = 0;
$cashPlans = [
    ['MASUK_LAIN', 2000000, 'Dana awal kegiatan (demo)', 'Donatur demo'],
    ['OPERASIONAL', 350000, 'Pembelian perlengkapan kebersihan (demo)', 'Toko Sumber Jaya'],
    ['OPERASIONAL', 125000, 'Konsumsi kerja bakti (demo)', null],
];
if ($account) {
    foreach ($cashPlans as $k => [$code, $amount, $desc, $who]) {
        $cat = FinanceCategory::where('code', $code)->first();
        if (! $cat) {
            continue;
        }
        try {
            $cm = app(CashTransactionManager::class);
            $trx = $cm->request($treasurer, [
                'cash_account_id' => $account->id,
                'category_id' => $cat->id,
                'amount' => $amount,
                'occurred_on' => today()->toDateString(),
                'description' => $desc,
                'counterparty' => $who,
            ], 'demo-cash-'.($k + 1));
            if ($trx->status === 'pending') {
                $cm->approve($approver, $trx);
                $cashNew++;
            }
        } catch (Throwable $e) {
            $report[] = 'Kas '.($k + 1).' dilewati: '.$e->getMessage();
        }
    }
} else {
    $report[] = 'Rekening KAS-UTAMA tidak ditemukan; bagian kas dilewati.';
}
$report[] = "Transaksi kas disetujui: {$cashNew}";

// --- 5. Penarikan saldo: satu dibayar, satu menunggu persetujuan
$wdNew = 0;
$wm = app(WithdrawalManager::class);
$wdPlans = [[0, 50000, 'demo-wd-1', 'pay'], [3, 25000, 'demo-wd-2', 'pending']];
foreach ($wdPlans as [$ci, $amount, $key, $mode]) {
    try {
        $existing = BankWithdrawal::where('idempotency_key', $key)->first();
        if ($existing) {
            continue;
        }
        $w = $wm->request($teller, $customers[$ci], $amount, $key, 'Penarikan contoh (demo)');
        if ($mode === 'pay') {
            $w = $wm->approve($approver, $w);
            $wm->pay($approver, $w, 'DEMO-REF-001');
        }
        $wdNew++;
    } catch (Throwable $e) {
        $report[] = "Penarikan {$key} dilewati: ".$e->getMessage();
    }
}
$report[] = "Penarikan baru: {$wdNew}";

echo "\n".implode("\n", $report)."\nSelesai.\n";
