<?php

namespace App\Modules\Reports\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Menyusun tabel laporan. Satu pintu untuk tampilan dan ekspor, jadi isi ekspor
 * selalu sama dengan yang tampil di layar dan mengikuti izin pengguna.
 *
 * Bentuk satu tabel: ['title', 'columns' => [['label', 'type']], 'rows' => [[...]], 'total' => [...]|null]
 * Jenis kolom: text, int, dec (2 desimal), rp.
 */
class ReportBuilder
{
    public const GROUPS = ['day', 'week', 'month', 'year'];

    public const MAX_DAYS = 1830;

    /** @return array<string, array{label:string, permission:string, description:string}> */
    public function catalog(): array
    {
        return [
            'sorting' => ['label' => __('Pemilahan'), 'permission' => 'sorting.view', 'description' => __('Penerimaan sampah, berat, dan nilai per periode dan per kategori.')],
            'waste_bank' => ['label' => __('Bank Sampah'), 'permission' => 'waste_bank.view', 'description' => __('Setoran terkonfirmasi dan penarikan yang sudah dibayar.')],
            'maggot' => ['label' => __('Maggot'), 'permission' => 'maggot.view', 'description' => __('Panen, pemakaian, dan penjualan maggot.')],
            'catfish' => ['label' => __('Budidaya Lele'), 'permission' => 'catfish.view', 'description' => __('Panen, penjualan, dan kematian lele, termasuk per kolam.')],
            'residue' => ['label' => __('Residu'), 'permission' => 'residue.view', 'description' => __('Residu yang diterima dan yang dibuang atau diserahkan.')],
            'finance' => ['label' => __('Keuangan'), 'permission' => 'finance.view', 'description' => __('Kas masuk dan keluar per periode dan kategori, serta saldo tiap rekening kas.')],
            'partnership' => ['label' => __('Kemitraan'), 'permission' => 'partnership.view', 'description' => __('Dukungan mitra yang diterima, per mitra dan per modul.')],
            'funds' => ['label' => __('Dana mitra'), 'permission' => 'finance.view', 'description' => __('Dana terikat per sumber dan mitra, alokasi dan pemakaian per modul.')],
            'inventory' => ['label' => __('Inventaris'), 'permission' => 'inventory.view', 'description' => __('Stok saat ini, pergerakan stok, dan pembelian pengadaan.')],
            'audit' => ['label' => __('Log audit'), 'permission' => 'audit.view', 'description' => __('Ringkasan aktivitas sistem per periode, modul, dan jenis aksi.')],
        ];
    }

    /** @return array<string, array{label:string, permission:string, description:string}> */
    public function allowed(User $user): array
    {
        if (! $user->hasPermission('reports.view')) {
            return [];
        }

        return array_filter($this->catalog(), fn ($r) => $user->hasPermission($r['permission']));
    }

    /**
     * @return array{title:string, tables:list<array<string, mixed>>}
     */
    public function build(string $key, Carbon $from, Carbon $to, string $group): array
    {
        $tables = match ($key) {
            'sorting' => $this->sorting($from, $to, $group),
            'waste_bank' => $this->wasteBank($from, $to, $group),
            'maggot' => $this->maggot($from, $to, $group),
            'catfish' => $this->catfish($from, $to, $group),
            'residue' => $this->residue($from, $to, $group),
            'finance' => $this->finance($from, $to, $group),
            'partnership' => $this->partnership($from, $to, $group),
            'funds' => $this->funds($from, $to, $group),
            'inventory' => $this->inventory($from, $to, $group),
            'audit' => $this->audit($from, $to, $group),
            default => [],
        };

        return ['title' => $this->catalog()[$key]['label'] ?? $key, 'tables' => $tables];
    }

    // ---------------------------------------------------------------- laporan

    private function sorting(Carbon $from, Carbon $to, string $group): array
    {
        $intakes = DB::table('waste_intakes')->where('status', 'confirmed');
        $this->range($intakes, 'received_at', $from, $to, true);

        $items = DB::table('waste_intake_items as i')->join('waste_intakes as t', 't.id', '=', 'i.waste_intake_id')->where('t.status', 'confirmed');
        $this->range($items, 't.received_at', $from, $to, true);

        $itemsB = clone $items;
        $byCategory = (clone $items)->join('waste_categories as c', 'c.id', '=', 'i.waste_category_id')
            ->selectRaw('c.name as n, SUM(i.weight) as w, SUM(i.calculated_value) as v')->groupBy('c.id', 'c.name')->orderByDesc('w')->get();

        return [
            $this->timeTable(__('Per periode'), $group, [
                [__('Penerimaan'), 'int', $this->by($intakes, 'received_at', $group, 'COUNT(*)')],
                [__('Berat (kg)'), 'dec', $this->by($itemsB, 't.received_at', $group, 'SUM(i.weight)')],
                [__('Nilai (Rp)'), 'rp', $this->by(clone $items, 't.received_at', $group, 'SUM(i.calculated_value)')],
            ]),
            $this->listTable(__('Per kategori sampah'), [[__('Kategori'), 'text'], [__('Berat (kg)'), 'dec'], [__('Nilai (Rp)'), 'rp']],
                $byCategory->map(fn ($r) => [$r->n, (float) $r->w, (float) $r->v])->all(), [1, 2]),
        ];
    }

    private function wasteBank(Carbon $from, Carbon $to, string $group): array
    {
        $deposits = DB::table('bank_deposits')->where('status', 'confirmed');
        $this->range($deposits, 'confirmed_at', $from, $to, true);

        $withdrawals = DB::table('bank_withdrawal_requests')->where('status', 'paid');
        $this->range($withdrawals, 'paid_at', $from, $to, true);

        return [
            $this->timeTable(__('Per periode'), $group, [
                [__('Setoran'), 'int', $this->by($deposits, 'confirmed_at', $group, 'COUNT(*)')],
                [__('Nilai setoran (Rp)'), 'rp', $this->by(clone $deposits, 'confirmed_at', $group, 'SUM(amount)')],
                [__('Penarikan dibayar'), 'int', $this->by($withdrawals, 'paid_at', $group, 'COUNT(*)')],
                [__('Nilai penarikan (Rp)'), 'rp', $this->by(clone $withdrawals, 'paid_at', $group, 'SUM(amount)')],
            ]),
        ];
    }

    private function maggot(Carbon $from, Carbon $to, string $group): array
    {
        $harvest = DB::table('maggot_harvests as h')->where('h.status', 'recorded');
        $this->range($harvest, 'h.harvested_at', $from, $to, false);

        $outs = DB::table('maggot_stock_outs')->where('status', 'recorded');
        $this->range($outs, 'occurred_on', $from, $to, false);

        $sales = DB::table('maggot_sales')->where('status', 'recorded');
        $this->range($sales, 'sold_at', $from, $to, false);

        $byProduct = (clone $harvest)->join('maggot_products as p', 'p.id', '=', 'h.product_id')
            ->selectRaw('p.name as n, SUM(h.quantity) as q')->groupBy('p.id', 'p.name')->orderByDesc('q')->get();

        return [
            $this->timeTable(__('Per periode'), $group, [
                [__('Panen'), 'dec', $this->by(clone $harvest, 'h.harvested_at', $group, 'SUM(h.quantity)')],
                [__('Pemakaian dan keluar stok'), 'dec', $this->by($outs, 'occurred_on', $group, 'SUM(quantity)')],
                [__('Penjualan (jumlah)'), 'dec', $this->by($sales, 'sold_at', $group, 'SUM(quantity)')],
                [__('Penjualan (Rp)'), 'rp', $this->by(clone $sales, 'sold_at', $group, 'SUM(total_amount)')],
            ]),
            $this->listTable(__('Panen per produk'), [[__('Produk'), 'text'], [__('Jumlah'), 'dec']],
                $byProduct->map(fn ($r) => [$r->n, (float) $r->q])->all(), [1]),
        ];
    }

    private function catfish(Carbon $from, Carbon $to, string $group): array
    {
        $harvest = DB::table('fish_harvests')->where('status', 'recorded');
        $this->range($harvest, 'harvested_on', $from, $to, false);

        $sales = DB::table('fish_sales')->where('status', 'recorded');
        $this->range($sales, 'sold_at', $from, $to, false);

        $dead = DB::table('fish_mortalities')->where('status', 'recorded');
        $this->range($dead, 'occurred_on', $from, $to, false);

        $pondHarvest = (clone $harvest)->selectRaw('pond_id, SUM(harvest_count) as c, SUM(weight_kg) as w')->groupBy('pond_id')->get()->keyBy('pond_id');
        $pondDead = (clone $dead)->selectRaw('pond_id, SUM(dead_count) as c')->groupBy('pond_id')->pluck('c', 'pond_id');
        $ponds = DB::table('fish_ponds')->orderBy('pond_code')->get();

        $pondRows = [];

        foreach ($ponds as $p) {
            $h = $pondHarvest[$p->id] ?? null;
            $d = (float) ($pondDead[$p->id] ?? 0);

            if (! $h && $d == 0.0) {
                continue;
            }

            $pondRows[] = [$p->pond_code.' — '.$p->name, (float) ($h->c ?? 0), (float) ($h->w ?? 0), $d];
        }

        return [
            $this->timeTable(__('Per periode'), $group, [
                [__('Panen (ekor)'), 'int', $this->by(clone $harvest, 'harvested_on', $group, 'SUM(harvest_count)')],
                [__('Panen (kg)'), 'dec', $this->by(clone $harvest, 'harvested_on', $group, 'SUM(weight_kg)')],
                [__('Penjualan (kg)'), 'dec', $this->by(clone $sales, 'sold_at', $group, 'SUM(weight_kg)')],
                [__('Penjualan (Rp)'), 'rp', $this->by(clone $sales, 'sold_at', $group, 'SUM(total_amount)')],
                [__('Kematian (ekor)'), 'int', $this->by($dead, 'occurred_on', $group, 'SUM(dead_count)')],
            ]),
            $this->listTable(__('Per kolam'), [[__('Kolam'), 'text'], [__('Panen (ekor)'), 'int'], [__('Panen (kg)'), 'dec'], [__('Kematian (ekor)'), 'int']], $pondRows, [1, 2, 3]),
        ];
    }

    private function residue(Carbon $from, Carbon $to, string $group): array
    {
        $received = DB::table('residual_records as r')->where('r.status', 'confirmed');
        $this->range($received, 'r.received_at', $from, $to, true);

        $disposed = DB::table('residual_disposals')->where('status', 'recorded');
        $this->range($disposed, 'disposal_date', $from, $to, false);

        $byCategory = (clone $received)->join('waste_categories as c', 'c.id', '=', 'r.waste_category_id')
            ->selectRaw('c.name as n, SUM(r.accepted_weight) as w')->groupBy('c.id', 'c.name')->orderByDesc('w')->get();

        return [
            $this->timeTable(__('Per periode'), $group, [
                [__('Diterima (kg)'), 'dec', $this->by(clone $received, 'r.received_at', $group, 'SUM(r.accepted_weight)')],
                [__('Dibuang atau diserahkan'), 'dec', $this->by($disposed, 'disposal_date', $group, 'SUM(quantity)')],
            ]),
            $this->listTable(__('Diterima per kategori'), [[__('Kategori'), 'text'], [__('Berat (kg)'), 'dec']],
                $byCategory->map(fn ($r) => [$r->n, (float) $r->w])->all(), [1]),
        ];
    }

    private function finance(Carbon $from, Carbon $to, string $group): array
    {
        $tx = DB::table('cash_transactions as t')->where('t.status', 'posted');
        $this->range($tx, 't.occurred_on', $from, $to, false);

        $in = (clone $tx)->where('t.direction', 'in');
        $out = (clone $tx)->where('t.direction', 'out');

        $byCategory = (clone $tx)->join('finance_categories as c', 'c.id', '=', 't.category_id')
            ->selectRaw('c.name as n, t.direction as d, COUNT(*) as c, SUM(t.amount) as v')->groupBy('c.id', 'c.name', 't.direction')->orderBy('t.direction')->orderByDesc('v')->get();

        $balances = [];
        $end = $to->copy()->endOfDay();

        foreach (DB::table('cash_accounts')->where('is_active', true)->orderBy('code')->get() as $a) {
            $balance = DB::table('cash_ledger')->where('cash_account_id', $a->id)->where('occurred_at', '<=', $end)->orderByDesc('id')->value('balance_after');
            $balances[] = [$a->code.' — '.$a->name, (float) ($balance ?? 0)];
        }

        $time = $this->timeTable(__('Per periode'), $group, [
            [__('Kas masuk (Rp)'), 'rp', $this->by($in, 't.occurred_on', $group, 'SUM(t.amount)')],
            [__('Kas keluar (Rp)'), 'rp', $this->by($out, 't.occurred_on', $group, 'SUM(t.amount)')],
        ]);

        // Selisih bersih per baris dan total.
        $time['columns'][] = ['label' => __('Selisih (Rp)'), 'type' => 'rp'];

        foreach ($time['rows'] as $i => $row) {
            $time['rows'][$i][] = $row[1] - $row[2];
        }

        if ($time['total']) {
            $time['total'][] = $time['total'][1] - $time['total'][2];
        }

        return [
            $time,
            $this->listTable(__('Per kategori'), [[__('Kategori'), 'text'], [__('Arah'), 'text'], [__('Transaksi'), 'int'], [__('Nilai (Rp)'), 'rp']],
                $byCategory->map(fn ($r) => [$r->n, $r->d === 'in' ? __('Masuk') : __('Keluar'), (float) $r->c, (float) $r->v])->all(), [2]),
            $this->listTable(__('Saldo kas per :date', ['date' => $to->format('d/m/Y')]), [[__('Rekening'), 'text'], [__('Saldo (Rp)'), 'rp']], $balances, [1]),
        ];
    }

    private function partnership(Carbon $from, Carbon $to, string $group): array
    {
        $base = DB::table('partner_supports as s')->join('partnerships as p', 'p.id', '=', 's.partnership_id')
            ->join('partners as pr', 'pr.id', '=', 'p.partner_id')->where('s.status', 'recorded');
        $this->range($base, 's.received_on', $from, $to, false);

        $money = (clone $base)->where('s.kind', 'money');
        $goods = (clone $base)->where('s.kind', 'goods');

        $byPartner = (clone $base)->selectRaw("pr.partner_code as code, pr.name as n, SUM(CASE WHEN s.kind = 'money' THEN s.amount ELSE 0 END) as m, SUM(CASE WHEN s.kind = 'goods' THEN 1 ELSE 0 END) as g")
            ->groupBy('pr.id', 'pr.partner_code', 'pr.name')->orderByDesc('m')->get();

        $byModule = (clone $base)->selectRaw("s.module as mod_, SUM(CASE WHEN s.kind = 'money' THEN s.amount ELSE 0 END) as m, SUM(CASE WHEN s.kind = 'goods' THEN 1 ELSE 0 END) as g")
            ->groupBy('s.module')->orderByDesc('m')->get();

        return [
            $this->timeTable(__('Per periode'), $group, [
                [__('Dukungan uang (Rp)'), 'rp', $this->by($money, 's.received_on', $group, 'SUM(s.amount)')],
                [__('Dukungan barang (catatan)'), 'int', $this->by($goods, 's.received_on', $group, 'COUNT(*)')],
            ]),
            $this->listTable(__('Per mitra'), [[__('Mitra'), 'text'], [__('Dukungan uang (Rp)'), 'rp'], [__('Dukungan barang (catatan)'), 'int']],
                $byPartner->map(fn ($r) => [$r->code.' — '.$r->n, (float) $r->m, (float) $r->g])->all(), [1, 2]),
            $this->listTable(__('Per modul'), [[__('Modul'), 'text'], [__('Dukungan uang (Rp)'), 'rp'], [__('Dukungan barang (catatan)'), 'int']],
                $byModule->map(fn ($r) => [$this->moduleLabel((string) $r->mod_), (float) $r->m, (float) $r->g])->all(), [1, 2]),
        ];
    }

    private function funds(Carbon $from, Carbon $to, string $group): array
    {
        $allocated = DB::table('fund_allocations')->where('status', 'active')->selectRaw('fund_source_id, module, id, amount')->get();
        $used = DB::table('fund_usages')->where('status', 'recorded')->selectRaw('allocation_id, SUM(amount) as v')->groupBy('allocation_id')->pluck('v', 'allocation_id');
        $in = DB::table('fund_transfers')->where('status', 'approved')->selectRaw('to_allocation_id, SUM(amount) as v')->groupBy('to_allocation_id')->pluck('v', 'to_allocation_id');
        $out = DB::table('fund_transfers')->where('status', 'approved')->selectRaw('from_allocation_id, SUM(amount) as v')->groupBy('from_allocation_id')->pluck('v', 'from_allocation_id');

        $perModule = [];
        $perSource = [];

        foreach ($allocated as $a) {
            $total = (float) $a->amount + (float) ($in[$a->id] ?? 0) - (float) ($out[$a->id] ?? 0);
            $u = (float) ($used[$a->id] ?? 0);

            $perModule[$a->module] ??= [0.0, 0.0];
            $perModule[$a->module][0] += $total;
            $perModule[$a->module][1] += $u;

            $perSource[$a->fund_source_id] ??= [0.0, 0.0];
            $perSource[$a->fund_source_id][0] += (float) $a->amount;
            $perSource[$a->fund_source_id][1] += $u;
        }

        $sources = DB::table('fund_sources as f')->join('partner_supports as s', 's.id', '=', 'f.partner_support_id')
            ->join('partnerships as p', 'p.id', '=', 's.partnership_id')->join('partners as pr', 'pr.id', '=', 'p.partner_id')
            ->where('f.status', 'active')->selectRaw('f.id, f.source_code, f.name, f.total_amount, pr.name as partner')->orderBy('f.source_code')->get();

        $sourceRows = $sources->map(fn ($f) => [
            $f->source_code.' — '.$f->name, $f->partner, (float) $f->total_amount, $perSource[$f->id][0] ?? 0.0, $perSource[$f->id][1] ?? 0.0,
        ])->all();

        $moduleRows = [];

        foreach ($perModule as $module => [$total, $u]) {
            $moduleRows[] = [$this->moduleLabel((string) $module), $total, $u, $total - $u];
        }

        $usage = DB::table('fund_usages as u')->join('cash_transactions as t', 't.id', '=', 'u.cash_transaction_id')->where('u.status', 'recorded');
        $this->range($usage, 't.occurred_on', $from, $to, false);

        $table3 = $this->timeTable(__('Pemakaian dana per periode'), $group, [
            [__('Dipakai (Rp)'), 'rp', $this->by($usage, 't.occurred_on', $group, 'SUM(u.amount)')],
        ]);

        return [
            $this->listTable(__('Dana per sumber dan mitra (posisi saat ini)'), [[__('Sumber dana'), 'text'], [__('Mitra'), 'text'], [__('Diterima (Rp)'), 'rp'], [__('Dialokasikan (Rp)'), 'rp'], [__('Dipakai (Rp)'), 'rp']], $sourceRows, [2, 3, 4]),
            $this->listTable(__('Alokasi per modul (posisi saat ini)'), [[__('Modul'), 'text'], [__('Alokasi (Rp)'), 'rp'], [__('Dipakai (Rp)'), 'rp'], [__('Sisa (Rp)'), 'rp']], $moduleRows, [1, 2, 3]),
            $table3,
        ];
    }

    private function inventory(Carbon $from, Carbon $to, string $group): array
    {
        $items = DB::table('inventory_items as i')->leftJoin('inventory_stocks as s', 's.item_id', '=', 'i.id')->leftJoin('inventory_categories as c', 'c.id', '=', 'i.category_id')
            ->where('i.is_active', true)->groupBy('i.id', 'i.item_code', 'i.name', 'i.unit', 'i.min_stock', 'c.name')
            ->selectRaw('i.item_code, i.name, i.unit, i.min_stock, c.name as cat, COALESCE(SUM(s.quantity), 0) as stock')->orderBy('i.item_code')->get();

        $stockRows = $items->map(fn ($r) => [
            $r->item_code.' — '.$r->name, (string) $r->cat, (string) $r->unit, (float) $r->stock, (float) $r->min_stock,
            ((float) $r->min_stock > 0 && (float) $r->stock < (float) $r->min_stock) ? __('Menipis') : __('Aman'),
        ])->all();

        $mv = DB::table('inventory_movements');
        $this->range($mv, 'occurred_at', $from, $to, true);

        $kind = fn (array $types) => (clone $mv)->whereIn('movement_type', $types);

        $purchases = DB::table('purchases')->where('status', 'recorded');
        $this->range($purchases, 'purchased_on', $from, $to, false);

        return [
            $this->listTable(__('Stok saat ini'), [[__('Barang'), 'text'], [__('Kategori'), 'text'], [__('Satuan'), 'text'], [__('Stok'), 'dec'], [__('Minimum'), 'dec'], [__('Status'), 'text']], $stockRows, []),
            $this->timeTable(__('Pergerakan stok per periode (jumlah catatan)'), $group, [
                [__('Masuk'), 'int', $this->by($kind(['in', 'adjust_in']), 'occurred_at', $group, 'COUNT(*)')],
                [__('Keluar'), 'int', $this->by($kind(['out', 'damaged', 'lost', 'adjust_out']), 'occurred_at', $group, 'COUNT(*)')],
                [__('Pindah lokasi'), 'int', $this->by($kind(['transfer']), 'occurred_at', $group, 'COUNT(*)')],
                [__('Reversal'), 'int', $this->by($kind(['reversal']), 'occurred_at', $group, 'COUNT(*)')],
            ]),
            $this->timeTable(__('Pembelian pengadaan per periode'), $group, [
                [__('Pembelian'), 'int', $this->by($purchases, 'purchased_on', $group, 'COUNT(*)')],
                [__('Nilai (Rp)'), 'rp', $this->by(clone $purchases, 'purchased_on', $group, 'SUM(total_amount)')],
            ]),
        ];
    }

    private function audit(Carbon $from, Carbon $to, string $group): array
    {
        $log = DB::table('audit_logs');
        $this->range($log, 'created_at', $from, $to, true);

        $byModule = (clone $log)->selectRaw('module as m, COUNT(*) as c')->groupBy('module')->orderByDesc('c')->get();
        $byAction = (clone $log)->selectRaw('action as a, COUNT(*) as c')->groupBy('action')->orderByDesc('c')->limit(20)->get();

        return [
            $this->timeTable(__('Per periode'), $group, [[__('Aktivitas'), 'int', $this->by($log, 'created_at', $group, 'COUNT(*)')]]),
            $this->listTable(__('Per modul'), [[__('Modul'), 'text'], [__('Aktivitas'), 'int']], $byModule->map(fn ($r) => [$this->moduleLabel((string) $r->m), (float) $r->c])->all(), [1]),
            $this->listTable(__('20 aksi terbanyak'), [[__('Aksi'), 'text'], [__('Jumlah'), 'int']], $byAction->map(fn ($r) => [str_replace(['.', '_'], ' ', (string) $r->a), (float) $r->c])->all(), [1]),
        ];
    }

    private function moduleLabel(string $module): string
    {
        return [
            'sorting' => __('Pemilahan'), 'waste_bank' => __('Bank Sampah'), 'maggot' => __('Maggot'), 'catfish' => __('Budidaya Lele'),
            'residue' => __('Residu'), 'finance' => __('Keuangan'), 'partnership' => __('Kemitraan'), 'inventory' => __('Inventaris'),
            'operations' => __('Operasional'), 'general' => __('Umum'), 'archive' => __('Arsip Digital'), 'tickets' => __('Pengaduan'),
        ][$module] ?? ucfirst(str_replace('_', ' ', $module));
    }

    // ---------------------------------------------------------------- bantu

    /** Batasi kolom waktu ke rentang tanggal (inklusif). */
    private function range(Builder $q, string $column, Carbon $from, Carbon $to, bool $dateTime): void
    {
        if ($dateTime) {
            $q->where($column, '>=', $from->copy()->startOfDay())->where($column, '<=', $to->copy()->endOfDay());
        } else {
            $q->where($column, '>=', $from->toDateString())->where($column, '<=', $to->toDateString());
        }
    }

    private function bucketSql(string $column, string $group): string
    {
        return match ($group) {
            'week' => "DATE_FORMAT($column, '%x-W%v')",
            'month' => "DATE_FORMAT($column, '%Y-%m')",
            'year' => "DATE_FORMAT($column, '%Y')",
            default => "DATE_FORMAT($column, '%Y-%m-%d')",
        };
    }

    /** @return array<string, float> */
    private function by(Builder $q, string $column, string $group, string $aggregate): array
    {
        return (clone $q)->selectRaw($this->bucketSql($column, $group).' as b, '.$aggregate.' as v')
            ->groupBy('b')->pluck('v', 'b')->map(fn ($v) => (float) $v)->all();
    }

    private function bucketLabel(string $bucket, string $group): string
    {
        try {
            return match ($group) {
                'day' => Carbon::createFromFormat('Y-m-d', $bucket)->format('d/m/Y'),
                'month' => Carbon::createFromFormat('Y-m-d', $bucket.'-01')->translatedFormat('F Y'),
                'week' => str_replace('-W', ' · '.__('Minggu').' ', $bucket),
                default => $bucket,
            };
        } catch (\Throwable) {
            return $bucket;
        }
    }

    /**
     * @param  list<array{0:string,1:string,2:array<string,float>}>  $metrics
     * @return array<string, mixed>
     */
    private function timeTable(string $title, string $group, array $metrics): array
    {
        $buckets = [];

        foreach ($metrics as [, , $series]) {
            $buckets = array_merge($buckets, array_keys($series));
        }

        $buckets = array_values(array_unique($buckets));
        sort($buckets);

        $columns = [['label' => match ($group) {'week' => __('Minggu'), 'month' => __('Bulan'), 'year' => __('Tahun'), default => __('Tanggal')}, 'type' => 'text']];

        foreach ($metrics as [$label, $type]) {
            $columns[] = ['label' => $label, 'type' => $type];
        }

        $rows = [];
        $total = array_fill(0, count($metrics), 0.0);

        foreach ($buckets as $b) {
            $row = [$this->bucketLabel((string) $b, $group)];

            foreach ($metrics as $i => [, , $series]) {
                $v = (float) ($series[$b] ?? 0);
                $row[] = $v;
                $total[$i] += $v;
            }

            $rows[] = $row;
        }

        return ['title' => $title, 'columns' => $columns, 'rows' => $rows, 'total' => $rows === [] ? null : array_merge([__('Total')], $total)];
    }

    /**
     * @param  list<array{0:string,1:string}>  $cols
     * @param  list<list<mixed>>  $rows
     * @param  list<int>  $sumColumns  indeks kolom yang dijumlahkan di baris total
     * @return array<string, mixed>
     */
    private function listTable(string $title, array $cols, array $rows, array $sumColumns): array
    {
        $total = null;

        if ($rows !== []) {
            $total = array_fill(0, count($cols), null);
            $total[0] = __('Total');

            foreach ($sumColumns as $i) {
                $total[$i] = array_sum(array_column($rows, $i));
            }
        }

        return [
            'title' => $title,
            'columns' => array_map(fn ($c) => ['label' => $c[0], 'type' => $c[1]], $cols),
            'rows' => $rows,
            'total' => $total,
        ];
    }

    public static function format(string $type, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return match ($type) {
            'int' => number_format((float) $value, 0, ',', '.'),
            'dec' => number_format((float) $value, 2, ',', '.'),
            'rp' => 'Rp '.number_format((float) $value, 0, ',', '.'),
            default => (string) $value,
        };
    }
}
