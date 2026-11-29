<?php

namespace App\Modules\Dashboard\Services;

use App\Models\User;
use App\Modules\Notifications\Models\UserNotification;
use App\Modules\SystemAdministration\Models\AuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyusun isi dashboard. Layout tetap; tiap widget hanya muncul bila pengguna
 * punya izin modulnya, jadi dashboard otomatis mengikuti role.
 */
class DashboardService
{
    /** @return array<string, mixed> */
    public function build(User $user): array
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();

        $stats = [];
        $tasks = [];
        $charts = [];

        if ($user->hasPermission('sorting.view')) {
            $stats[] = $this->stat(__('Penerimaan hari ini'), $this->count('waste_intakes', fn ($q) => $q->where('status', 'confirmed')->whereDate('received_at', $now->toDateString())), __('terkonfirmasi'), 'sorting.index');
            $stats[] = $this->stat(__('Sampah bulan ini'), $this->kg($this->monthWeight($monthStart)), null, 'sorting.index');
            $charts[] = $this->sortingChart($now);
        }

        if ($user->hasPermission('waste_bank.view')) {
            $stats[] = $this->stat(__('Setoran bank sampah bulan ini'), $this->rupiah($this->sum('bank_deposits', 'amount', fn ($q) => $q->where('status', 'confirmed')->where('confirmed_at', '>=', $monthStart))), null, 'bank.deposits.index');
        }

        if ($user->hasPermission('maggot.view')) {
            $stats[] = $this->stat(__('Panen maggot bulan ini'), $this->kg($this->sum('maggot_harvests', 'quantity', fn ($q) => $q->where('status', 'recorded')->where('harvested_at', '>=', $monthStart->toDateString()))), null, 'maggot.batches.index');
            $stats[] = $this->stat(__('Batch maggot aktif'), (string) $this->count('maggot_batches', fn ($q) => $q->where('current_status', 'active')), null, 'maggot.batches.index');
        }

        if ($user->hasPermission('catfish.view')) {
            $stats[] = $this->stat(__('Kolam lele aktif'), (string) $this->count('fish_ponds', fn ($q) => $q->where('status', 'active')), null, 'catfish.ponds.index');
            $stats[] = $this->stat(__('Panen lele bulan ini'), $this->kg($this->sum('fish_harvests', 'weight_kg', fn ($q) => $q->where('status', 'recorded')->where('harvested_on', '>=', $monthStart->toDateString()))), null, 'catfish.ponds.index');
        }

        if ($user->hasPermission('residue.view')) {
            $stats[] = $this->stat(__('Residu bulan ini'), $this->kg($this->sum('residual_records', 'accepted_weight', fn ($q) => $q->where('status', 'confirmed')->where('received_at', '>=', $monthStart))), null, 'residue.index');
        }

        if ($user->hasPermission('finance.view')) {
            $stats[] = $this->stat(__('Saldo kas'), $this->rupiah($this->cashBalance()), null, 'finance.index');
            $in = $this->monthCash('in', $monthStart);
            $out = $this->monthCash('out', $monthStart);
            $stats[] = $this->stat(__('Kas masuk bulan ini'), $this->rupiah($in), null, 'finance.transactions.index');
            $stats[] = $this->stat(__('Kas keluar bulan ini'), $this->rupiah($out), null, 'finance.transactions.index');
            $charts[] = $this->cashChart($now);
        }

        if ($user->hasPermission('tickets.view')) {
            $stats[] = $this->stat(__('Tiket terbuka'), (string) $this->count('tickets', fn ($q) => $q->whereIn('status', ['baru', 'diproses', 'menunggu_informasi'])), null, 'tickets.index');
        }

        // Tugas yang menunggu tindakan.
        if ($user->hasPermission('waste_bank.approve')) {
            $this->task($tasks, __('Setoran menunggu konfirmasi'), $this->count('bank_deposits', fn ($q) => $q->where('status', 'pending')), 'bank.deposits.index');
            $this->task($tasks, __('Penarikan menunggu persetujuan'), $this->count('bank_withdrawal_requests', fn ($q) => $q->where('status', 'pending')), 'bank.withdrawals.index');
            $this->task($tasks, __('Penarikan siap dibayar'), $this->count('bank_withdrawal_requests', fn ($q) => $q->where('status', 'approved')), 'bank.withdrawals.index');
        }

        if ($user->hasPermission('maggot.approve')) {
            $this->task($tasks, __('Intake organik menunggu konfirmasi'), $this->count('organic_intakes', fn ($q) => $q->where('status', 'pending')), 'maggot.intakes.index');
        }

        if ($user->hasPermission('finance.approve')) {
            $this->task($tasks, __('Transaksi kas menunggu persetujuan'), $this->count('cash_transactions', fn ($q) => $q->where('status', 'pending')), 'finance.transactions.index');
        }

        if ($user->hasPermission('inventory.approve')) {
            $this->task($tasks, __('Permintaan pengadaan menunggu persetujuan'), $this->count('purchase_requests', fn ($q) => $q->where('status', 'pending')), 'inventory.procurement.index');
            $this->task($tasks, __('Opname menunggu persetujuan'), $this->count('inventory_counts', fn ($q) => $q->where('status', 'pending')), 'inventory.counts.index');
        }

        if ($user->hasPermission('tickets.manage')) {
            $this->task($tasks, __('Tiket baru belum ditangani'), $this->count('tickets', fn ($q) => $q->where('status', 'baru')), 'tickets.index');
        }

        if ($user->hasPermission('tickets.edit')) {
            $this->task($tasks, __('Tiket yang ditugaskan kepadamu'), $this->count('tickets', fn ($q) => $q->where('assigned_to', $user->id)->whereIn('status', ['baru', 'diproses', 'menunggu_informasi'])), 'tickets.index');
        }

        if ($user->hasPermission('reviews.manage')) {
            $this->task($tasks, __('Ulasan rendah perlu tindak lanjut'), $this->lowReviews(), 'reviews.index');
        }

        return [
            'stats' => $stats,
            'tasks' => array_values(array_filter($tasks)),
            'charts' => array_values(array_filter($charts)),
            'low_stock' => $user->hasPermission('inventory.view') ? $this->lowStock() : [],
            'notifications' => $user->hasPermission('notifications.view') ? $this->notifications($user) : collect(),
            'recent' => $this->recent($user),
            'recent_scope' => $user->hasPermission('audit.view') ? 'all' : 'own',
        ];
    }

    private function stat(string $label, string $value, ?string $hint, string $route): array
    {
        return ['label' => $label, 'value' => $value, 'hint' => $hint, 'url' => $this->url($route)];
    }

    private function task(array &$tasks, string $label, int $count, string $route): void
    {
        if ($count > 0) {
            $tasks[] = ['label' => $label, 'count' => $count, 'url' => $this->url($route)];
        }
    }

    private function url(string $route): ?string
    {
        return \Illuminate\Support\Facades\Route::has($route) ? route($route) : null;
    }

    private function has(string $table): bool
    {
        return Schema::hasTable($table);
    }

    private function count(string $table, callable $where): int
    {
        if (! $this->has($table)) {
            return 0;
        }

        $q = DB::table($table);
        $where($q);

        return (int) $q->count();
    }

    private function sum(string $table, string $column, callable $where): float
    {
        if (! $this->has($table)) {
            return 0.0;
        }

        $q = DB::table($table);
        $where($q);

        return (float) $q->sum($column);
    }

    private function monthWeight(Carbon $from): float
    {
        return (float) DB::table('waste_intake_items as i')
            ->join('waste_intakes as t', 't.id', '=', 'i.waste_intake_id')
            ->where('t.status', 'confirmed')->where('t.received_at', '>=', $from)->sum('i.weight');
    }

    private function cashBalance(): float
    {
        $accounts = DB::table('cash_accounts')->where('is_active', true)->pluck('id');

        if ($accounts->isEmpty()) {
            return 0.0;
        }

        $latest = DB::table('cash_ledger')->whereIn('cash_account_id', $accounts)->selectRaw('MAX(id)')->groupBy('cash_account_id');

        return (float) DB::table('cash_ledger')->whereIn('id', $latest)->sum('balance_after');
    }

    private function monthCash(string $direction, Carbon $from): float
    {
        return $this->sum('cash_transactions', 'amount', fn ($q) => $q->where('status', 'posted')->where('direction', $direction)->where('occurred_on', '>=', $from->toDateString()));
    }

    private function lowReviews(): int
    {
        return $this->count('service_reviews', fn ($q) => $q->where('rating', '<=', 2)->where('status', 'published')->whereNull('followed_up_at'));
    }

    /** @return array<string, mixed>|null */
    private function sortingChart(Carbon $now): ?array
    {
        $from = $now->copy()->subDays(6)->startOfDay();

        $rows = DB::table('waste_intake_items as i')
            ->join('waste_intakes as t', 't.id', '=', 'i.waste_intake_id')
            ->where('t.status', 'confirmed')->where('t.received_at', '>=', $from)
            ->selectRaw('DATE(t.received_at) as d, SUM(i.weight) as w')->groupBy('d')->pluck('w', 'd');

        $labels = [];
        $values = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $from->copy()->addDays($i);
            $labels[] = $day->format('d/m');
            $values[] = round((float) ($rows[$day->toDateString()] ?? 0), 1);
        }

        return ['title' => __('Sampah diterima, 7 hari terakhir (kg)'), 'labels' => $labels, 'series' => [['name' => __('Berat (kg)'), 'values' => $values, 'tone' => 'brand']], 'unit' => 'kg'];
    }

    /** @return array<string, mixed>|null */
    private function cashChart(Carbon $now): ?array
    {
        $from = $now->copy()->subMonths(5)->startOfMonth();

        $rows = DB::table('cash_transactions')
            ->where('status', 'posted')->where('occurred_on', '>=', $from->toDateString())
            ->selectRaw("DATE_FORMAT(occurred_on, '%Y-%m') as m, direction, SUM(amount) as total")->groupBy('m', 'direction')->get();

        $in = [];
        $out = [];

        foreach ($rows as $r) {
            if ($r->direction === 'in') {
                $in[$r->m] = (float) $r->total;
            } else {
                $out[$r->m] = (float) $r->total;
            }
        }

        $labels = [];
        $inVals = [];
        $outVals = [];

        for ($i = 0; $i < 6; $i++) {
            $m = $from->copy()->addMonths($i);
            $labels[] = $m->format('m/y');
            $inVals[] = round(($in[$m->format('Y-m')] ?? 0) / 1000, 1);
            $outVals[] = round(($out[$m->format('Y-m')] ?? 0) / 1000, 1);
        }

        return [
            'title' => __('Kas masuk dan keluar, 6 bulan terakhir (ribu rupiah)'), 'labels' => $labels, 'unit' => __('rb'),
            'series' => [['name' => __('Masuk'), 'values' => $inVals, 'tone' => 'brand'], ['name' => __('Keluar'), 'values' => $outVals, 'tone' => 'warn']],
        ];
    }

    /** @return list<array{name:string, stock:string, min:string, unit:string, url:?string}> */
    private function lowStock(): array
    {
        if (! $this->has('inventory_items')) {
            return [];
        }

        $rows = DB::table('inventory_items as i')
            ->leftJoin('inventory_stocks as s', 's.item_id', '=', 'i.id')
            ->where('i.is_active', true)->where('i.min_stock', '>', 0)
            ->groupBy('i.id', 'i.item_code', 'i.name', 'i.unit', 'i.min_stock')
            ->havingRaw('COALESCE(SUM(s.quantity), 0) < i.min_stock')
            ->selectRaw('i.id, i.item_code, i.name, i.unit, i.min_stock, COALESCE(SUM(s.quantity), 0) as stock')
            ->orderByRaw('COALESCE(SUM(s.quantity), 0) / i.min_stock')->limit(5)->get();

        return $rows->map(fn ($r) => [
            'name' => $r->item_code.' — '.$r->name,
            'stock' => rtrim(rtrim(number_format((float) $r->stock, 3, ',', '.'), '0'), ','),
            'min' => rtrim(rtrim(number_format((float) $r->min_stock, 3, ',', '.'), '0'), ','),
            'unit' => (string) $r->unit,
            'url' => \Illuminate\Support\Facades\Route::has('inventory.items.show') ? route('inventory.items.show', $r->id) : null,
        ])->all();
    }

    private function notifications(User $user)
    {
        return UserNotification::where('user_id', $user->id)->visible()->unread()->orderByDesc('id')->limit(5)->get();
    }

    private function recent(User $user)
    {
        $q = AuditLog::query()->orderByDesc('id')->limit(8);

        if (! $user->hasPermission('audit.view')) {
            $q->where('actor_id', $user->id);
        }

        return $q->get();
    }

    private function kg(float $value): string
    {
        return number_format($value, 1, ',', '.').' kg';
    }

    private function rupiah(float $value): string
    {
        return 'Rp '.number_format($value, 0, ',', '.');
    }
}
