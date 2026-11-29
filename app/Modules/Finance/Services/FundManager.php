<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Finance\Models\Budget;
use App\Modules\Finance\Models\CashTransaction;
use App\Modules\Finance\Models\FundAllocation;
use App\Modules\Finance\Models\FundSource;
use App\Modules\Finance\Models\FundTransfer;
use App\Modules\Finance\Models\FundUsage;
use App\Modules\Partnership\Models\PartnerSupport;
use App\Modules\Partnership\Models\Partnership;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Dana mitra (Spesifikasi 4.8, invariant 12 dan 13):
 * - sumber dana hanya dari dukungan uang yang sudah masuk buku kas (dananya nyata);
 * - alokasi tidak boleh melebihi dana yang belum dialokasikan; penggunaan tidak boleh melebihi sisa alokasi;
 * - penggunaan menautkan pengeluaran kas yang sudah tercatat (tanpa input uang ulang);
 * - dana terikat tidak dialihkan otomatis: mutasi hanya bila perjanjian mengizinkan, disetujui orang lain,
 *   dan bukan pendapatan baru (kas tidak berubah);
 * - sisa alokasi dihitung (alokasi + mutasi masuk - mutasi keluar - penggunaan), tidak disimpan.
 * Baris sumber dana dikunci pada setiap perubahan. Hitungan memakai sen.
 */
class FundManager
{
    public function __construct(
        private CodeSequence $codes,
        private AuditLogger $audit,
    ) {
    }

    // ---- Hitungan (dalam sen) ----

    public function remainingCents(FundAllocation $a): int
    {
        $in = $this->cents(FundTransfer::where('to_allocation_id', $a->id)->where('status', 'approved')->sum('amount'));
        $out = $this->cents(FundTransfer::where('from_allocation_id', $a->id)->where('status', 'approved')->sum('amount'));
        $used = $this->cents(FundUsage::where('allocation_id', $a->id)->where('status', 'recorded')->sum('amount'));

        return $this->cents($a->amount) + $in - $out - $used;
    }

    public function usedCents(FundAllocation $a): int
    {
        return $this->cents(FundUsage::where('allocation_id', $a->id)->where('status', 'recorded')->sum('amount'));
    }

    /** Sisa alokasi yang belum dipesan mutasi menunggu. */
    public function availableForTransferCents(FundAllocation $a): int
    {
        return $this->remainingCents($a) - $this->cents(FundTransfer::where('from_allocation_id', $a->id)->where('status', 'pending')->sum('amount'));
    }

    public function allocatedCents(FundSource $s): int
    {
        return $this->cents(FundAllocation::where('fund_source_id', $s->id)->where('status', 'active')->sum('amount'));
    }

    public function unallocatedCents(FundSource $s): int
    {
        return $this->cents($s->total_amount) - $this->allocatedCents($s);
    }

    public function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    // ---- Sumber dana ----

    /** @param array{name: string, restricted: bool, restriction_terms?: ?string, transfer_allowed: bool, agreement_number?: ?string} $data */
    public function createSource(User $actor, PartnerSupport $support, array $data): FundSource
    {
        return DB::transaction(function () use ($actor, $support, $data) {
            $support = PartnerSupport::whereKey($support->id)->lockForUpdate()->firstOrFail();

            if ($support->kind !== 'money' || $support->status !== 'recorded' || $support->cash_transaction_id === null) {
                $this->fail(__('Hanya dukungan uang yang sudah masuk buku kas yang dapat dijadikan sumber dana.'));
            }

            $cash = CashTransaction::find($support->cash_transaction_id);

            if (! $cash || $cash->status !== 'posted') {
                $this->fail(__('Transaksi kas dukungan ini belum berstatus tercatat.'));
            }

            if (FundSource::where('partner_support_id', $support->id)->where('status', 'active')->exists()) {
                $this->fail(__('Dukungan ini sudah menjadi sumber dana.'));
            }

            $source = FundSource::create([
                'source_code' => $this->codes->next('DAN', 4),
                'partner_support_id' => $support->id,
                'name' => $data['name'],
                'restricted' => $data['restricted'],
                'restriction_terms' => $data['restriction_terms'] ?? null,
                'transfer_allowed' => $data['restricted'] ? $data['transfer_allowed'] : true,
                'agreement_number' => $data['agreement_number'] ?? null,
                'received_on' => $support->received_on,
                'total_amount' => $support->amount,
                'status' => 'active',
                'created_by' => $actor->id,
            ]);

            $this->audit->record('fund_source.created', 'finance', [
                'actor' => $actor,
                'entity_type' => 'fund_source',
                'entity_id' => $source->id,
                'after' => $this->sourceSnapshot($source),
            ]);

            return $source;
        });
    }

    public function cancelSource(User $actor, FundSource $source, string $reason): FundSource
    {
        return DB::transaction(function () use ($actor, $source, $reason) {
            $source = $this->lockSource($source->id);

            if ($source->status !== 'active') {
                $this->fail(__('Sumber dana ini sudah dibatalkan.'));
            }

            if (FundAllocation::where('fund_source_id', $source->id)->where('status', 'active')->exists()) {
                $this->fail(__('Batalkan semua alokasi aktif terlebih dahulu.'));
            }

            $before = $this->sourceSnapshot($source);
            $source->fill(['status' => 'cancelled', 'cancel_reason' => $reason])->save();

            $this->audit->record('fund_source.cancelled', 'finance', [
                'actor' => $actor,
                'entity_type' => 'fund_source',
                'entity_id' => $source->id,
                'before' => $before,
                'after' => $this->sourceSnapshot($source->refresh()),
                'reason' => $reason,
            ]);

            return $source;
        });
    }

    // ---- Alokasi ----

    public function allocate(User $actor, FundSource $source, string $module, string|float $amount, ?string $purpose, string $key): FundAllocation
    {
        if ($existing = FundAllocation::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $source, $module, $amount, $purpose, $key) {
                $source = $this->lockSource($source->id);

                if ($source->status !== 'active') {
                    $this->fail(__('Sumber dana ini sudah dibatalkan.'));
                }

                if (! array_key_exists($module, Partnership::modules())) {
                    $this->fail(__('Modul tujuan tidak valid.'));
                }

                $cents = $this->cents($amount);

                if ($cents <= 0) {
                    $this->fail(__('Nominal harus lebih dari nol.'));
                }

                $free = $this->unallocatedCents($source);

                if ($cents > $free) {
                    $this->fail(__('Nominal melebihi dana yang belum dialokasikan (Rp :free).', ['free' => number_format(max($free, 0) / 100, 0, ',', '.')]));
                }

                $allocation = FundAllocation::create([
                    'allocation_code' => $this->codes->next('ALK', 4),
                    'fund_source_id' => $source->id,
                    'module' => $module,
                    'amount' => $this->money($cents),
                    'purpose' => $purpose,
                    'status' => 'active',
                    'idempotency_key' => $key,
                    'created_by' => $actor->id,
                ]);

                $this->audit->record('fund_allocation.created', 'finance', [
                    'actor' => $actor,
                    'entity_type' => 'fund_allocation',
                    'entity_id' => $allocation->id,
                    'after' => $this->allocationSnapshot($allocation),
                ]);

                return $allocation;
            });
        } catch (UniqueConstraintViolationException) {
            return FundAllocation::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function cancelAllocation(User $actor, FundAllocation $allocation, string $reason): FundAllocation
    {
        return DB::transaction(function () use ($actor, $allocation, $reason) {
            $this->lockSource($allocation->fund_source_id);
            $allocation = FundAllocation::whereKey($allocation->id)->lockForUpdate()->firstOrFail();

            if ($allocation->status !== 'active') {
                $this->fail(__('Alokasi ini sudah dibatalkan.'));
            }

            $touched = FundUsage::where('allocation_id', $allocation->id)->where('status', 'recorded')->exists()
                || FundTransfer::whereIn('status', ['pending', 'approved'])
                    ->where(fn ($q) => $q->where('from_allocation_id', $allocation->id)->orWhere('to_allocation_id', $allocation->id))
                    ->exists();

            if ($touched) {
                $this->fail(__('Alokasi yang sudah dipakai atau terkena mutasi tidak dapat dibatalkan.'));
            }

            $before = $this->allocationSnapshot($allocation);
            $allocation->fill(['status' => 'cancelled', 'cancel_reason' => $reason])->save();

            $this->audit->record('fund_allocation.cancelled', 'finance', [
                'actor' => $actor,
                'entity_type' => 'fund_allocation',
                'entity_id' => $allocation->id,
                'before' => $before,
                'after' => $this->allocationSnapshot($allocation->refresh()),
                'reason' => $reason,
            ]);

            return $allocation;
        });
    }

    // ---- Penggunaan ----

    public function recordUsage(User $actor, FundAllocation $allocation, CashTransaction $transaction, ?string $purpose, string $key): FundUsage
    {
        if ($existing = FundUsage::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $allocation, $transaction, $purpose, $key) {
                // Urutan kunci: transaksi kas, sumber dana (sama dengan reversal transaksi kas).
                $transaction = CashTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
                $this->lockSource($allocation->fund_source_id);
                $allocation = FundAllocation::whereKey($allocation->id)->lockForUpdate()->firstOrFail();

                if ($allocation->status !== 'active') {
                    $this->fail(__('Alokasi ini sudah dibatalkan.'));
                }

                if ($transaction->direction !== 'out' || $transaction->status !== 'posted' || ! in_array($transaction->source_type, [null, 'purchase'], true)) {
                    $this->fail(__('Hanya pengeluaran kas manual atau pembelian pengadaan yang sudah tercatat yang dapat ditautkan ke dana.'));
                }

                if (FundUsage::where('cash_transaction_id', $transaction->id)->where('status', 'recorded')->exists()) {
                    $this->fail(__('Pengeluaran ini sudah ditautkan ke dana.'));
                }

                $cents = $this->cents($transaction->amount);
                $remaining = $this->remainingCents($allocation);

                if ($cents > $remaining) {
                    $this->fail(__('Pengeluaran melebihi sisa alokasi (Rp :remaining).', ['remaining' => number_format(max($remaining, 0) / 100, 0, ',', '.')]));
                }

                $usage = FundUsage::create([
                    'usage_code' => $this->codes->next('PDN', 6),
                    'allocation_id' => $allocation->id,
                    'cash_transaction_id' => $transaction->id,
                    'amount' => $this->money($cents),
                    'purpose' => $purpose,
                    'status' => 'recorded',
                    'idempotency_key' => $key,
                    'created_by' => $actor->id,
                ]);

                $this->audit->record('fund_usage.created', 'finance', [
                    'actor' => $actor,
                    'entity_type' => 'fund_usage',
                    'entity_id' => $usage->id,
                    'after' => [
                        'usage_code' => $usage->usage_code,
                        'allocation_id' => (int) $allocation->id,
                        'transaction_code' => $transaction->transaction_code,
                        'amount' => (string) $usage->amount,
                        'remaining_after' => $this->money($remaining - $cents),
                    ],
                ]);

                return $usage;
            });
        } catch (UniqueConstraintViolationException) {
            return FundUsage::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function reverseUsage(User $actor, FundUsage $usage, string $reason): FundUsage
    {
        return DB::transaction(function () use ($actor, $usage, $reason) {
            $usage = FundUsage::whereKey($usage->id)->lockForUpdate()->firstOrFail();

            if ($usage->status !== 'recorded') {
                $this->fail(__('Hanya penggunaan yang tercatat yang dapat dibatalkan.'));
            }

            $allocation = FundAllocation::findOrFail($usage->allocation_id);
            $this->lockSource($allocation->fund_source_id);

            $usage->fill(['status' => 'reversed', 'reverse_reason' => $reason])->save();

            $this->audit->record('fund_usage.reversed', 'finance', [
                'actor' => $actor,
                'entity_type' => 'fund_usage',
                'entity_id' => $usage->id,
                'before' => ['status' => 'recorded', 'amount' => (string) $usage->amount],
                'after' => ['status' => 'reversed', 'remaining_after' => $this->money($this->remainingCents($allocation))],
                'reason' => $reason,
            ]);

            return $usage;
        });
    }

    // ---- Mutasi sisa dana ----

    public function requestTransfer(User $actor, FundAllocation $from, FundAllocation $to, string|float $amount, ?string $agreement, string $reason, string $key): FundTransfer
    {
        if ($existing = FundTransfer::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $from, $to, $amount, $agreement, $reason, $key) {
                $source = $this->lockSource($from->fund_source_id);
                $from = FundAllocation::whereKey($from->id)->lockForUpdate()->firstOrFail();
                $to = FundAllocation::whereKey($to->id)->lockForUpdate()->firstOrFail();

                if ($source->status !== 'active') {
                    $this->fail(__('Sumber dana ini sudah dibatalkan.'));
                }

                if ((int) $from->fund_source_id !== (int) $to->fund_source_id) {
                    $this->fail(__('Mutasi hanya antar alokasi pada sumber dana yang sama.'));
                }

                if ($from->id === $to->id) {
                    $this->fail(__('Alokasi asal dan tujuan harus berbeda.'));
                }

                if ($from->status !== 'active' || $to->status !== 'active') {
                    $this->fail(__('Alokasi asal dan tujuan harus aktif.'));
                }

                if (! $source->canTransfer()) {
                    $this->fail(__('Dana terikat ini tidak mengizinkan mutasi sisa dana menurut perjanjian.'));
                }

                if ($source->restricted && ($agreement === null || trim($agreement) === '')) {
                    $this->fail(__('Nomor perjanjian wajib untuk mutasi dana terikat.'));
                }

                $cents = $this->cents($amount);

                if ($cents <= 0) {
                    $this->fail(__('Nominal harus lebih dari nol.'));
                }

                $available = $this->availableForTransferCents($from);

                if ($cents > $available) {
                    $this->fail(__('Nominal melebihi sisa alokasi asal (Rp :available).', ['available' => number_format(max($available, 0) / 100, 0, ',', '.')]));
                }

                $transfer = FundTransfer::create([
                    'transfer_code' => $this->codes->next('MUT', 4),
                    'fund_source_id' => $source->id,
                    'from_allocation_id' => $from->id,
                    'to_allocation_id' => $to->id,
                    'amount' => $this->money($cents),
                    'agreement_number' => $agreement,
                    'reason' => $reason,
                    'status' => 'pending',
                    'idempotency_key' => $key,
                    'requested_by' => $actor->id,
                ]);

                $this->audit->record('fund_transfer.requested', 'finance', [
                    'actor' => $actor,
                    'entity_type' => 'fund_transfer',
                    'entity_id' => $transfer->id,
                    'after' => $this->transferSnapshot($transfer),
                    'reason' => $reason,
                ]);

                return $transfer;
            });
        } catch (UniqueConstraintViolationException) {
            return FundTransfer::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function approveTransfer(User $actor, FundTransfer $transfer): FundTransfer
    {
        return DB::transaction(function () use ($actor, $transfer) {
            $this->lockSource($transfer->fund_source_id);
            $transfer = FundTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($transfer->status !== 'pending') {
                $this->fail(__('Hanya mutasi yang menunggu persetujuan yang dapat disetujui.'));
            }

            if ((int) $transfer->requested_by === (int) $actor->id) {
                $this->fail(__('Pembuat mutasi tidak dapat menyetujui mutasinya sendiri.'));
            }

            $from = FundAllocation::findOrFail($transfer->from_allocation_id);
            $to = FundAllocation::findOrFail($transfer->to_allocation_id);

            if ($from->status !== 'active' || $to->status !== 'active') {
                $this->fail(__('Alokasi asal dan tujuan harus aktif.'));
            }

            if ($this->cents($transfer->amount) > $this->remainingCents($from)) {
                $this->fail(__('Sisa alokasi asal tidak lagi mencukupi untuk mutasi ini.'));
            }

            $before = $this->transferSnapshot($transfer);

            $transfer->fill(['status' => 'approved', 'reviewed_by' => $actor->id, 'reviewed_at' => now()])->save();

            $after = $this->transferSnapshot($transfer->refresh());
            $after['from_remaining_after'] = $this->money($this->remainingCents($from));
            $after['to_remaining_after'] = $this->money($this->remainingCents($to));

            $this->audit->record('fund_transfer.approved', 'finance', [
                'actor' => $actor,
                'entity_type' => 'fund_transfer',
                'entity_id' => $transfer->id,
                'before' => $before,
                'after' => $after,
            ]);

            return $transfer;
        });
    }

    public function rejectTransfer(User $actor, FundTransfer $transfer, string $reason): FundTransfer
    {
        return $this->closeTransfer($actor, $transfer, $reason, 'rejected', 'fund_transfer.rejected', __('Hanya mutasi yang menunggu persetujuan yang dapat ditolak.'));
    }

    public function cancelTransfer(User $actor, FundTransfer $transfer, string $reason): FundTransfer
    {
        return $this->closeTransfer($actor, $transfer, $reason, 'cancelled', 'fund_transfer.cancelled', __('Hanya mutasi yang menunggu persetujuan yang dapat dibatalkan.'));
    }

    private function closeTransfer(User $actor, FundTransfer $transfer, string $reason, string $to, string $action, string $error): FundTransfer
    {
        return DB::transaction(function () use ($actor, $transfer, $reason, $to, $action, $error) {
            $this->lockSource($transfer->fund_source_id);
            $transfer = FundTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if ($transfer->status !== 'pending') {
                $this->fail($error);
            }

            $before = $this->transferSnapshot($transfer);
            $transfer->fill(['status' => $to, 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $reason])->save();

            $this->audit->record($action, 'finance', [
                'actor' => $actor,
                'entity_type' => 'fund_transfer',
                'entity_id' => $transfer->id,
                'before' => $before,
                'after' => $this->transferSnapshot($transfer->refresh()),
                'reason' => $reason,
            ]);

            return $transfer;
        });
    }

    // ---- Anggaran ----

    public function setBudget(User $actor, string $module, int $year, string|float $amount, ?string $notes): Budget
    {
        if (! array_key_exists($module, Partnership::modules())) {
            $this->fail(__('Modul tujuan tidak valid.'));
        }

        return DB::transaction(function () use ($actor, $module, $year, $amount, $notes) {
            $budget = Budget::where('module', $module)->where('year', $year)->lockForUpdate()->first();
            $before = $budget ? ['amount' => (string) $budget->amount] : null;
            $value = $this->money($this->cents($amount));

            if ($budget) {
                $budget->fill(['amount' => $value, 'notes' => $notes])->save();
            } else {
                $budget = Budget::create(['module' => $module, 'year' => $year, 'amount' => $value, 'notes' => $notes, 'created_by' => $actor->id]);
            }

            $this->audit->record('budget.saved', 'finance', [
                'actor' => $actor,
                'entity_type' => 'budget',
                'entity_id' => $budget->id,
                'before' => $before,
                'after' => ['module' => $module, 'year' => $year, 'amount' => $value],
            ]);

            return $budget;
        });
    }

    // ---- Pembantu ----

    private function lockSource(int $id): FundSource
    {
        return FundSource::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    private function cents(string|float|int|null $value): int
    {
        return (int) round(((float) $value) * 100);
    }

    /** @return array<string, mixed> */
    private function sourceSnapshot(FundSource $s): array
    {
        return [
            'source_code' => $s->source_code,
            'partner_support_id' => (int) $s->partner_support_id,
            'restricted' => $s->restricted,
            'transfer_allowed' => $s->transfer_allowed,
            'agreement_number' => $s->agreement_number,
            'total_amount' => (string) $s->total_amount,
            'status' => $s->status,
        ];
    }

    /** @return array<string, mixed> */
    private function allocationSnapshot(FundAllocation $a): array
    {
        return ['allocation_code' => $a->allocation_code, 'fund_source_id' => (int) $a->fund_source_id, 'module' => $a->module, 'amount' => (string) $a->amount, 'status' => $a->status];
    }

    /** @return array<string, mixed> */
    private function transferSnapshot(FundTransfer $t): array
    {
        return array_filter([
            'transfer_code' => $t->transfer_code,
            'from_allocation_id' => (int) $t->from_allocation_id,
            'to_allocation_id' => (int) $t->to_allocation_id,
            'amount' => (string) $t->amount,
            'agreement_number' => $t->agreement_number,
            'status' => $t->status,
        ], fn ($v) => $v !== null);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['fund' => [$message]]);
    }
}
