<?php

namespace App\Modules\OrganicMaggot\Services;

use App\Models\User;
use App\Modules\Catfish\Models\FishPond;
use App\Modules\OrganicMaggot\Models\MaggotBatch;
use App\Modules\OrganicMaggot\Models\MaggotProduct;
use App\Modules\OrganicMaggot\Models\MaggotStockOut;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pemakaian pakan lele dan susut/rusak/kedaluwarsa: mengurangi stok batch lewat buku pergerakan stok.
 * Tujuan pakan masih teks bebas sampai modul Lele (Fase 5) tersedia.
 */
class StockOutManager
{
    public const KINDS = ['feed_usage', 'loss', 'damaged', 'expired'];

    public function __construct(
        private CodeSequence $codes,
        private MaggotStock $stock,
        private AuditLogger $audit,
    ) {
    }

    /** @param array{kind: string, quantity: string|float, occurred_on: string, destination?: ?string, pond_id?: int|string|null, reason?: ?string} $data */
    public function record(User $actor, MaggotBatch $batch, MaggotProduct $product, array $data, string $key): MaggotStockOut
    {
        if ($existing = MaggotStockOut::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        $feed = $data['kind'] === 'feed_usage';

        $pond = ($feed && filled($data['pond_id'] ?? null)) ? FishPond::find($data['pond_id']) : null;

        if ($pond && ! $pond->isActive()) {
            $this->fail(__('Kolam nonaktif tidak dapat dipilih sebagai tujuan pakan.'));
        }

        if ($feed && ! $pond && blank($data['destination'] ?? null)) {
            $this->fail(__('Pilih kolam atau isi tujuan pakan.'));
        }

        if (! $feed && blank($data['reason'] ?? null)) {
            $this->fail(__('Alasan wajib diisi untuk susut, rusak, atau kedaluwarsa.'));
        }

        try {
            return DB::transaction(function () use ($actor, $batch, $product, $data, $key, $feed, $pond) {
                $batch = MaggotBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();

                if ($batch->started_at->gt($data['occurred_on'])) {
                    $this->fail(__('Tanggal tidak boleh sebelum tanggal mulai batch.'));
                }

                $out = MaggotStockOut::create([
                    'out_code' => $this->codes->next($feed ? 'FDU' : 'LSS', 6),
                    'kind' => $data['kind'],
                    'batch_id' => $batch->id,
                    'product_id' => $product->id,
                    'quantity' => $data['quantity'],
                    'occurred_on' => $data['occurred_on'],
                    'destination' => $feed ? ($pond ? $pond->name : $data['destination']) : null,
                    'pond_id' => $pond?->id,
                    'reason' => $feed ? ($data['reason'] ?? null) : $data['reason'],
                    'status' => 'recorded',
                    'idempotency_key' => $key,
                    'operator_id' => $actor->id,
                ]);

                // Jenis pergerakan mengikuti jenis pengeluaran: feed_usage, loss, damaged, expired.
                $movement = $this->stock->move(
                    $batch,
                    $product,
                    $data['kind'],
                    'out',
                    $data['quantity'],
                    $actor,
                    'maggot_stock_out',
                    $out->id,
                    $out->reason,
                    $out->destination,
                );

                $this->audit->record('maggot_stock_out.created', 'maggot', [
                    'actor' => $actor,
                    'entity_type' => 'maggot_stock_out',
                    'entity_id' => $out->id,
                    'after' => $this->snapshot($out->refresh(), $batch) + ['stock_balance_after' => (string) $movement->balance_after],
                ]);

                return $out;
            });
        } catch (UniqueConstraintViolationException) {
            return MaggotStockOut::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function reverse(User $actor, MaggotStockOut $out, string $reason): MaggotStockOut
    {
        return DB::transaction(function () use ($actor, $out, $reason) {
            $out = MaggotStockOut::whereKey($out->id)->lockForUpdate()->firstOrFail();

            if ($out->status !== 'recorded') {
                $this->fail(__('Hanya pencatatan yang berstatus tercatat yang dapat di-reversal.'));
            }

            $batch = MaggotBatch::findOrFail($out->batch_id);
            $product = MaggotProduct::findOrFail($out->product_id);
            $before = $this->snapshot($out, $batch);

            $movement = $this->stock->move($batch, $product, 'reversal', 'in', $out->quantity, $actor, 'maggot_stock_out', $out->id, $reason, $out->destination);

            $out->fill(['status' => 'reversed', 'reverse_reason' => $reason])->save();

            $this->audit->record('maggot_stock_out.reversed', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'maggot_stock_out',
                'entity_id' => $out->id,
                'before' => $before,
                'after' => $this->snapshot($out->refresh(), $batch) + ['stock_balance_after' => (string) $movement->balance_after],
                'reason' => $reason,
            ]);

            return $out;
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(MaggotStockOut $out, MaggotBatch $batch): array
    {
        return array_filter([
            'out_code' => $out->out_code,
            'kind' => $out->kind,
            'batch_code' => $batch->batch_code,
            'product_id' => (int) $out->product_id,
            'quantity' => (string) $out->quantity,
            'occurred_on' => $out->occurred_on?->toDateString(),
            'destination' => $out->destination,
            'pond_id' => $out->pond_id ? (int) $out->pond_id : null,
            'status' => $out->status,
        ], fn ($v) => $v !== null);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['stockout' => [$message]]);
    }
}
