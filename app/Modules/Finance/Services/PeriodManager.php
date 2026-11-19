<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Models\FinancePeriod;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tutup periode bulanan (Spesifikasi 17.12, keputusan 4):
 * - hanya bulan yang sudah berakhir yang dapat ditutup;
 * - tidak boleh ada transaksi kas yang masih menunggu persetujuan pada bulan itu;
 * - rekonsiliasi empat buku harus bersih;
 * - membuka kembali hanya oleh Super Admin dengan alasan, dan tercatat di audit.
 */
class PeriodManager
{
    public function __construct(
        private Reconciliation $reconciliation,
        private AuditLogger $audit,
    ) {
    }

    /** Ringkasan transaksi kas tercatat per periode: [period => ['in' => cents, 'out' => cents, 'count' => n, 'pending' => n]]. */
    public function summaries(): array
    {
        $out = [];

        $rows = CashTransaction::query()
            ->where('status', 'posted')
            ->selectRaw("DATE_FORMAT(occurred_on, '%Y-%m') AS p, direction, SUM(amount) AS total, COUNT(*) AS n")
            ->groupBy('p', 'direction')
            ->get();

        foreach ($rows as $r) {
            $out[$r->p] ??= ['in' => 0, 'out' => 0, 'count' => 0, 'pending' => 0];
            $out[$r->p][$r->direction] = (int) round(((float) $r->total) * 100);
            $out[$r->p]['count'] += (int) $r->n;
        }

        $pending = CashTransaction::query()
            ->where('status', 'pending')
            ->selectRaw("DATE_FORMAT(occurred_on, '%Y-%m') AS p, COUNT(*) AS n")
            ->groupBy('p')
            ->get();

        foreach ($pending as $r) {
            $out[$r->p] ??= ['in' => 0, 'out' => 0, 'count' => 0, 'pending' => 0];
            $out[$r->p]['pending'] = (int) $r->n;
        }

        return $out;
    }

    public function close(User $actor, string $period, ?string $note): FinancePeriod
    {
        $start = $this->parse($period);

        return DB::transaction(function () use ($actor, $period, $note, $start) {
            $row = FinancePeriod::where('period', $period)->lockForUpdate()->first();

            if ($row && $row->status === 'closed') {
                $this->fail(__('Periode :period sudah ditutup.', ['period' => $period]));
            }

            if (! $start->copy()->endOfMonth()->lt(now()->startOfDay())) {
                $this->fail(__('Periode :period belum berakhir sehingga belum dapat ditutup.', ['period' => $period]));
            }

            $summary = $this->summaries()[$period] ?? ['in' => 0, 'out' => 0, 'count' => 0, 'pending' => 0];

            if ($summary['pending'] > 0) {
                $this->fail(__('Masih ada :count transaksi kas yang menunggu persetujuan pada periode :period. Setujui, tolak, atau batalkan dahulu.', ['count' => $summary['pending'], 'period' => $period]));
            }

            $result = $this->reconciliation->run();

            if (! $result['ok']) {
                $this->fail(__('Rekonsiliasi belum bersih. Periksa halaman Rekonsiliasi sebelum menutup periode.'));
            }

            $snapshot = [
                'total_in' => number_format($summary['in'] / 100, 2, '.', ''),
                'total_out' => number_format($summary['out'] / 100, 2, '.', ''),
                'transactions' => $summary['count'],
                'cash_balance' => $result['cash']['figure'],
                'customer_balance' => $result['bank']['figure'],
                'maggot_credit' => $result['maggot']['figure'],
                'maggot_stock' => $result['stock']['figure'],
                'reconciliation_ok' => true,
            ];

            $before = $row ? ['status' => $row->status] : null;

            $row = FinancePeriod::updateOrCreate(['period' => $period], [
                'status' => 'closed',
                'closed_by' => $actor->id,
                'closed_at' => now(),
                'close_note' => $note,
                'snapshot' => $snapshot,
            ]);

            $this->audit->record('finance_period.closed', 'finance', [
                'actor' => $actor,
                'entity_type' => 'finance_period',
                'entity_id' => $row->id,
                'before' => $before,
                'after' => ['period' => $period, 'status' => 'closed'] + $snapshot,
                'reason' => $note,
            ]);

            return $row;
        });
    }

    public function reopen(User $actor, string $period, string $reason): FinancePeriod
    {
        $this->parse($period);

        return DB::transaction(function () use ($actor, $period, $reason) {
            $row = FinancePeriod::where('period', $period)->lockForUpdate()->first();

            if (! $row || $row->status !== 'closed') {
                $this->fail(__('Hanya periode yang sudah ditutup yang dapat dibuka kembali.'));
            }

            $row->fill([
                'status' => 'open',
                'reopened_by' => $actor->id,
                'reopened_at' => now(),
                'reopen_reason' => $reason,
            ])->save();

            $this->audit->record('finance_period.reopened', 'finance', [
                'actor' => $actor,
                'entity_type' => 'finance_period',
                'entity_id' => $row->id,
                'before' => ['status' => 'closed'],
                'after' => ['period' => $period, 'status' => 'open'],
                'reason' => $reason,
            ]);

            return $row;
        });
    }

    private function parse(string $period): Carbon
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            $this->fail(__('Format periode tidak valid.'));
        }

        return Carbon::parse($period.'-01')->startOfMonth();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['period' => [$message]]);
    }
}
