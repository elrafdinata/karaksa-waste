<?php

namespace Database\Seeders;

use App\Modules\Finance\Models\CashAccount;
use App\Modules\Finance\Models\FinanceCategory;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    /** Aman dijalankan berulang kali (idempotent). Tidak mengubah nama yang sudah diedit pemilik. */
    public function run(): void
    {
        CashAccount::firstOrCreate(
            ['code' => 'KAS-UTAMA'],
            ['name' => 'Kas Utama', 'type' => 'cash', 'is_active' => true],
        );

        $categories = [
            ['PENJ_MAGGOT', 'Penjualan maggot', 'in', true],
            ['PENJ_LELE', 'Penjualan lele', 'in', true],
            ['BANTUAN_MITRA', 'Bantuan dan dukungan mitra (dana)', 'in', true],
            ['PAYOUT_BANK', 'Pembayaran penarikan Bank Sampah', 'out', true],
            ['PENGADAAN', 'Pembelian pengadaan barang', 'out', true],
            ['MASUK_LAIN', 'Penerimaan lain-lain', 'in', false],
            ['OPERASIONAL', 'Biaya operasional', 'out', false],
            ['KELUAR_LAIN', 'Pengeluaran lain-lain', 'out', false],
        ];

        foreach ($categories as [$code, $name, $direction, $system]) {
            FinanceCategory::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'direction' => $direction, 'is_system' => $system, 'is_active' => true],
            );
        }
    }
}
