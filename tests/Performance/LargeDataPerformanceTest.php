<?php

namespace Tests\Performance;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\CustomerCategory;
use App\Modules\Finance\Models\CashLedgerEntry;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Services\CashLedger;
use App\Modules\WasteBank\Services\BankLedger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * Uji performa dasar dengan data besar buatan. Dijalankan terpisah (bukan bagian php artisan test):
 *   vendor\bin\phpunit -c phpunit.performance.xml
 * Hanya menyentuh database tes dan semua datanya dibatalkan di akhir.
 *
 * Dua pemeriksaan utama:
 *  1. Jumlah query sebuah halaman TIDAK boleh bertambah saat data membesar (tanda N+1).
 *  2. Waktu halaman dan penulisan buku besar tetap di bawah anggaran.
 */
class LargeDataPerformanceTest extends TestCase
{
    use CreatesUsers;

    private const PAGE_BUDGET_SECONDS = 3.0;

    private const WRITE_BUDGET_SECONDS = 0.5;

    private const EXTRA_QUERIES_ALLOWED = 3;

    private const CUSTOMERS = 5000;

    private const BANK_ENTRIES_PER_CUSTOMER = 12;

    private const CASH_TRANSACTIONS = 6000;

    private const AUDIT_LOGS = 60000;

    private const NOTIFICATIONS = 20000;

    private const INTAKES = 3000;

    private User $admin;

    /** @var list<string> */
    private array $report = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        $this->withoutVite();
        $this->admin = $this->makeUser('super_admin');
    }

    /** @return array<string, string> nama => alamat */
    private function pages(): array
    {
        return [
            'Dashboard' => '/dashboard',
            'Daftar nasabah' => '/customers',
            'Cari nasabah' => '/customers?q=Nasabah+04',
            'Saldo bank sampah' => '/bank-sampah/saldo',
            'Saldo (cari)' => '/bank-sampah/saldo?q=Nasabah+04',
            'Buku kas' => '/keuangan',
            'Pemilahan' => '/sorting',
            'Log audit' => '/audit-logs',
            'Notifikasi' => '/notifikasi',
            'Pencarian global' => '/cari?q=Nasabah',
        ];
    }

    /** @return array{queries: int, seconds: float, status: int} */
    private function measure(string $uri): array
    {
        $request = fn () => $this->actingAs($this->admin)->withSession(['two_factor_verified' => true])->get($uri);

        $request(); // pemanasan: kompilasi tampilan, bukan bagian pengukuran

        Cache::flush(); // ukur tanpa cache agar yang terukur kerja sebenarnya
        DB::flushQueryLog();
        DB::enableQueryLog();
        $start = hrtime(true);
        $response = $request();
        $seconds = (hrtime(true) - $start) / 1e9;
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return ['queries' => $queries, 'seconds' => $seconds, 'status' => $response->getStatusCode()];
    }

    /** @return array{queries: int, seconds: float, status: int} */
    private function measureApi(string $uri): array
    {
        $token = $this->admin->createToken('perf', ['*'], now()->addHour())->plainTextToken;
        $request = function () use ($uri, $token) {
            $this->app['auth']->forgetGuards();

            return $this->getJson($uri, ['Authorization' => 'Bearer '.$token]);
        };

        $request();
        Cache::flush(); // ukur tanpa cache agar yang terukur kerja sebenarnya
        DB::flushQueryLog();
        DB::enableQueryLog();
        $start = hrtime(true);
        $response = $request();
        $seconds = (hrtime(true) - $start) / 1e9;
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return ['queries' => $queries, 'seconds' => $seconds, 'status' => $response->getStatusCode()];
    }

    private function bulk(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 1000) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function seedVolume(): void
    {
        $now = now();
        $stamp = $now->toDateTimeString();
        $category = CustomerCategory::first() ?? CustomerCategory::create(['code' => 'UMUM', 'name' => 'Umum', 'is_active' => true]);

        // Nasabah
        $rows = [];
        for ($i = 1; $i <= self::CUSTOMERS; $i++) {
            $rows[] = [
                'member_code' => 'PF'.str_pad((string) $i, 8, '0', STR_PAD_LEFT),
                'customer_category_id' => $category->id,
                'name' => 'Nasabah '.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'phone' => '0812'.str_pad((string) $i, 8, '0', STR_PAD_LEFT),
                'address' => 'Jalan Contoh '.$i,
                'status' => 'active',
                'joined_at' => $now->toDateString(),
                'created_by' => $this->admin->id,
                'created_at' => $stamp, 'updated_at' => $stamp,
            ];
        }
        $this->bulk('customers', $rows);

        // Buku besar saldo nasabah
        $ids = DB::table('customers')->where('member_code', 'like', 'PF%')->orderBy('id')->pluck('id')->all();
        $rows = [];
        $ref = 1;
        foreach ($ids as $customerId) {
            $balance = 0;
            for ($k = 1; $k <= self::BANK_ENTRIES_PER_CUSTOMER; $k++) {
                $balance += 10000;
                $rows[] = [
                    'customer_id' => $customerId, 'entry_type' => 'credit', 'direction' => 'in',
                    'amount' => '10000.00', 'balance_after' => number_format($balance, 2, '.', ''),
                    'reference_type' => 'bank_deposit', 'reference_id' => $ref++, 'actor_id' => $this->admin->id,
                    'occurred_at' => $stamp, 'created_at' => $stamp, 'updated_at' => $stamp,
                ];
            }
            if (count($rows) >= 5000) {
                $this->bulk('customer_bank_ledger', $rows);
                $rows = [];
            }
        }
        $this->bulk('customer_bank_ledger', $rows);

        // Transaksi kas dan buku besar kas
        $accountId = $this->cashAccountId();
        $categoryId = $this->categoryId('MASUK_LAIN');
        $trx = [];
        for ($i = 1; $i <= self::CASH_TRANSACTIONS; $i++) {
            $trx[] = [
                'transaction_code' => 'PF-'.str_pad((string) $i, 8, '0', STR_PAD_LEFT),
                'cash_account_id' => $accountId, 'category_id' => $categoryId, 'direction' => 'in',
                'amount' => '10000.00', 'occurred_on' => $now->copy()->subDays($i % 300)->toDateString(),
                'description' => 'Transaksi contoh '.$i, 'status' => 'posted',
                'created_by' => $this->admin->id, 'posted_at' => $stamp,
                'created_at' => $stamp, 'updated_at' => $stamp,
            ];
        }
        $this->bulk('cash_transactions', $trx);

        $trxIds = DB::table('cash_transactions')->where('transaction_code', 'like', 'PF-%')->orderBy('id')->pluck('id')->all();
        $rows = [];
        $balance = 0;
        foreach ($trxIds as $trxId) {
            $balance += 10000;
            $rows[] = [
                'cash_account_id' => $accountId, 'cash_transaction_id' => $trxId, 'entry_type' => 'posting',
                'direction' => 'in', 'amount' => '10000.00', 'balance_after' => number_format($balance, 2, '.', ''),
                'actor_id' => $this->admin->id, 'occurred_at' => $stamp, 'created_at' => $stamp, 'updated_at' => $stamp,
            ];
        }
        $this->bulk('cash_ledger', $rows);

        // Log audit
        $modules = ['finance', 'waste_bank', 'identity_access', 'inventory', 'archive', 'tickets', 'maggot', 'catfish'];
        $rows = [];
        for ($i = 1; $i <= self::AUDIT_LOGS; $i++) {
            $rows[] = [
                'actor_id' => $this->admin->id, 'action' => 'perf.seed', 'module' => $modules[$i % count($modules)],
                'entity_type' => 'perf', 'entity_id' => (string) $i,
                'created_at' => $now->copy()->subMinutes($i)->toDateTimeString(),
            ];
        }
        $this->bulk('audit_logs', $rows);

        // Notifikasi
        $rows = [];
        for ($i = 1; $i <= self::NOTIFICATIONS; $i++) {
            $rows[] = [
                'user_id' => $this->admin->id, 'category' => 'system', 'priority' => 'info',
                'title' => 'Notifikasi contoh '.$i, 'count' => 1,
                'available_at' => $now->copy()->subMinute()->toDateTimeString(),
                'read_at' => $i % 10 < 3 ? $stamp : null, 'created_at' => $stamp,
            ];
        }
        $this->bulk('user_notifications', $rows);

        // Penerimaan pemilahan
        $rows = [];
        for ($i = 1; $i <= self::INTAKES; $i++) {
            $rows[] = [
                'intake_code' => 'PF'.str_pad((string) $i, 8, '0', STR_PAD_LEFT), 'source_type' => 'general',
                'source_name' => 'Sumber '.$i, 'received_at' => $now->copy()->subHours($i)->toDateTimeString(),
                'operator_id' => $this->admin->id, 'status' => 'confirmed',
                'created_at' => $stamp, 'updated_at' => $stamp,
            ];
        }
        $this->bulk('waste_intakes', $rows);
    }

    /** @return array{key: ?string, rows: int} */
    private function explain(string $sql, array $bindings = []): array
    {
        $row = DB::select('EXPLAIN '.$sql, $bindings)[0];

        return ['key' => $row->key ?? null, 'rows' => (int) ($row->rows ?? 0)];
    }

    public function test_halaman_dan_penulisan_tetap_cepat_saat_data_besar(): void
    {
        $failures = [];

        // 1) Ukur dengan data kecil
        $small = [];
        foreach ($this->pages() as $name => $uri) {
            $small[$name] = $this->measure($uri);
        }
        $smallApi = [
            'API dashboard' => $this->measureApi('/api/v1/dashboard'),
            'API notifikasi' => $this->measureApi('/api/v1/notifications'),
        ];

        // 2) Isi data besar
        $t = hrtime(true);
        $this->seedVolume();
        $seedSeconds = (hrtime(true) - $t) / 1e9;

        $this->report[] = sprintf(
            "Data uji: %d nasabah, %d baris saldo nasabah, %d transaksi kas, %d log audit, %d notifikasi, %d penerimaan (diisi %.1f detik).\n",
            self::CUSTOMERS, self::CUSTOMERS * self::BANK_ENTRIES_PER_CUSTOMER, self::CASH_TRANSACTIONS,
            self::AUDIT_LOGS, self::NOTIFICATIONS, self::INTAKES, $seedSeconds
        );
        $this->report[] = '| Halaman | Status | Query (kecil → besar) | Detik (besar) | Hasil |';
        $this->report[] = '|---|---|---|---|---|';

        // 3) Ukur lagi dengan data besar
        $large = [];
        foreach ($this->pages() as $name => $uri) {
            $large[$name] = $this->measure($uri);
        }
        $largeApi = [
            'API dashboard' => $this->measureApi('/api/v1/dashboard'),
            'API notifikasi' => $this->measureApi('/api/v1/notifications'),
        ];

        foreach (array_merge($small, $smallApi) as $name => $s) {
            $l = array_merge($large, $largeApi)[$name];
            $problems = [];

            if ($l['status'] !== 200) {
                $problems[] = "status {$l['status']}";
            }
            if ($l['queries'] > $s['queries'] + self::EXTRA_QUERIES_ALLOWED) {
                $problems[] = "query naik {$s['queries']}→{$l['queries']} (kemungkinan N+1)";
            }
            if ($l['seconds'] > self::PAGE_BUDGET_SECONDS) {
                $problems[] = sprintf('lambat %.2f dtk (anggaran %.1f)', $l['seconds'], self::PAGE_BUDGET_SECONDS);
            }

            $this->report[] = sprintf('| %s | %d | %d → %d | %.2f | %s |', $name, $l['status'], $s['queries'], $l['queries'], $l['seconds'], $problems ? 'MASALAH: '.implode('; ', $problems) : 'OK');
            foreach ($problems as $p) {
                $failures[] = "{$name}: {$p}";
            }
        }

        // 4) Penulisan buku besar di atas data besar
        $this->report[] = "\n| Penulisan | Query | Detik | Hasil |\n|---|---|---|---|";

        $customer = Customer::where('member_code', 'PF00000001')->firstOrFail();
        $account = \App\Modules\Finance\Models\CashAccount::where('code', 'KAS-UTAMA')->firstOrFail();
        $cashTrx = CashTransaction::create([
            'transaction_code' => 'PFW-000001', 'cash_account_id' => $account->id,
            'category_id' => $this->categoryId('MASUK_LAIN'), 'direction' => 'in', 'amount' => '1.00',
            'occurred_on' => now()->toDateString(), 'description' => 'Tes tulis', 'status' => 'pending',
        ]);

        $writes = [
            'Saldo nasabah (BankLedger::post)' => fn () => app(BankLedger::class)->post($customer, 'credit', 'in', '5000', $this->admin, 'bank_deposit', 999999991),
            'Kas (CashLedger::post)' => fn () => app(CashLedger::class)->post($account, $cashTrx, 'posting', 'in', '5000', $this->admin),
        ];

        foreach ($writes as $name => $write) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $start = hrtime(true);
            $write();
            $seconds = (hrtime(true) - $start) / 1e9;
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            $problems = [];
            if ($seconds > self::WRITE_BUDGET_SECONDS) {
                $problems[] = sprintf('lambat %.2f dtk', $seconds);
            }
            if ($queries > 10) {
                $problems[] = "{$queries} query";
            }
            $this->report[] = sprintf('| %s | %d | %.3f | %s |', $name, $queries, $seconds, $problems ? 'MASALAH: '.implode('; ', $problems) : 'OK');
            foreach ($problems as $p) {
                $failures[] = "{$name}: {$p}";
            }
        }

        // 5) Indeks: query-query inti harus memakai indeks
        $this->report[] = "\n| Query inti | Indeks dipakai | Perkiraan baris dibaca | Hasil |\n|---|---|---|---|";

        $checks = [
            'Saldo terakhir nasabah' => ['select balance_after from customer_bank_ledger where customer_id = ? order by id desc limit 1', [$customer->id], 50],
            'Saldo terakhir kas' => ['select balance_after from cash_ledger where cash_account_id = ? order by id desc limit 1', [$account->id], 50],
            'Notifikasi belum dibaca' => ['select count(*) from user_notifications where user_id = ? and read_at is null and available_at <= ?', [$this->admin->id, now()->toDateTimeString()], 30000],
            'Log audit terbaru' => ['select * from audit_logs order by id desc limit 15', [], 50],
            'Cari nasabah via kode' => ['select * from customers where member_code = ?', ['PF00000010'], 5],
            'Transaksi kas per tanggal' => ['select * from cash_transactions where occurred_on >= ? order by occurred_on limit 15', [now()->subDays(30)->toDateString()], 10000],
        ];

        foreach ($checks as $name => [$sql, $bindings, $maxRows]) {
            $e = $this->explain($sql, $bindings);
            $problems = [];
            if ($e['key'] === null) {
                $problems[] = 'tanpa indeks (membaca seluruh tabel)';
            }
            if ($e['rows'] > $maxRows) {
                $problems[] = "membaca ±{$e['rows']} baris (batas {$maxRows})";
            }
            $this->report[] = sprintf('| %s | %s | %d | %s |', $name, $e['key'] ?? '-', $e['rows'], $problems ? 'MASALAH: '.implode('; ', $problems) : 'OK');
            foreach ($problems as $p) {
                $failures[] = "{$name}: {$p}";
            }
        }

        $text = "# Laporan performa dasar\n\n".implode("\n", $this->report)."\n";
        @file_put_contents(storage_path('app/performance-report.md'), $text);
        fwrite(STDERR, "\n".$text."\n");

        $this->assertSame([], $failures, "Masalah performa:\n".implode("\n", $failures));
    }
}
