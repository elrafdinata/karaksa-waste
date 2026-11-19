<?php

namespace App\Modules\Residue\Services;

use App\Models\User;
use App\Modules\Inventory\Models\StockLocation;
use App\Modules\Residue\Models\ResidualDisposal;
use App\Modules\Residue\Models\ResidualRecord;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Modules\WasteSorting\Models\WasteIntake;
use App\Support\CodeSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan residu (Spesifikasi 4.6): tanpa saldo/kredit nasabah. Stok residu =
 * berat diterima dikurangi pembuangan; tidak boleh negatif. Tidak ada fitur pembakaran/tungku
 * (persyaratan legal masih TBD; B3, elektronik, baterai, dan PVC tidak boleh dibakar).
 */
class ResidueManager
{
    public function __construct(
        private CodeSequence $codes,
        private AuditLogger $audit,
    ) {
    }

    /**
     * Dipanggil di dalam transaksi konfirmasi intake. Item intake sudah dimuat.
     *
     * @return list<string>
     */
    public function createForIntake(User $actor, WasteIntake $intake): array
    {
        $codes = [];

        foreach ($intake->items as $item) {
            if ($item->destination_module !== 'residu') {
                continue;
            }

            $record = ResidualRecord::create([
                'record_code' => $this->codes->next('RSD', 6),
                'waste_intake_item_id' => $item->id,
                'waste_category_id' => $item->waste_category_id,
                'weight' => $item->weight,
                'received_at' => $intake->received_at,
                'status' => 'pending',
            ]);

            $this->audit->record('residual_record.created', 'residue', [
                'actor' => $actor,
                'entity_type' => 'residual_record',
                'entity_id' => $record->id,
                'after' => $this->snapshot($record->refresh(), $intake->intake_code),
            ]);

            $codes[] = $record->record_code;
        }

        return $codes;
    }

    /** @param array{accepted_weight: string|float, location_id: int|string, handling_method: string, evidence_note?: ?string} $data */
    public function confirm(User $actor, ResidualRecord $record, array $data): ResidualRecord
    {
        return DB::transaction(function () use ($actor, $record, $data) {
            $record = ResidualRecord::whereKey($record->id)->lockForUpdate()->firstOrFail();

            if ($record->status !== 'pending') {
                $this->fail(__('Hanya catatan residu yang menunggu verifikasi yang dapat dikonfirmasi.'));
            }

            $accepted = $this->milli($data['accepted_weight']);

            if ($accepted <= 0) {
                $this->fail(__('Berat diterima harus lebih dari nol.'));
            }

            if ($accepted > $this->milli($record->weight)) {
                $this->fail(__('Berat diterima tidak boleh melebihi berat yang ditimbang saat intake.'));
            }

            if (! StockLocation::where('id', $data['location_id'])->where('is_active', true)->exists()) {
                $this->fail(__('Lokasi tidak valid.'));
            }

            $before = $this->snapshot($record);

            $record->fill([
                'accepted_weight' => number_format($accepted / 1000, 3, '.', ''),
                'location_id' => $data['location_id'],
                'handling_method' => $data['handling_method'],
                'evidence_note' => $data['evidence_note'] ?? null,
                'status' => 'stored',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ])->save();

            $this->audit->record('residual_record.confirmed', 'residue', [
                'actor' => $actor,
                'entity_type' => 'residual_record',
                'entity_id' => $record->id,
                'before' => $before,
                'after' => $this->snapshot($record->refresh()),
            ]);

            return $record;
        });
    }

    /** Sisa residu yang belum dibuang (string "0.000"). */
    public function remaining(ResidualRecord $record): string
    {
        if ($record->accepted_weight === null) {
            return '0.000';
        }

        $disposed = $record->disposals()->where('status', 'recorded')->sum('quantity');

        return number_format(($this->milli($record->accepted_weight) - $this->milli($disposed)) / 1000, 3, '.', '');
    }

    /** @param array{disposal_date: string, destination: string, quantity: string|float, document_reference?: ?string} $data */
    public function recordDisposal(User $actor, ResidualRecord $record, array $data, string $key): ResidualDisposal
    {
        if ($existing = ResidualDisposal::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $record, $data, $key) {
                $record = ResidualRecord::whereKey($record->id)->lockForUpdate()->firstOrFail();

                if ($record->status !== 'stored') {
                    $this->fail(__('Pembuangan hanya dapat dicatat untuk residu yang sudah tersimpan.'));
                }

                if ($record->received_at->toDateString() > $data['disposal_date']) {
                    $this->fail(__('Tanggal pembuangan tidak boleh sebelum tanggal terima residu.'));
                }

                if ($this->milli($data['quantity']) > $this->milli($this->remaining($record))) {
                    $this->fail(__('Jumlah melebihi sisa residu (:remaining).', ['remaining' => ResidualRecord::formatWeight($this->remaining($record))]));
                }

                $disposal = ResidualDisposal::create([
                    'disposal_code' => $this->codes->next('DSP', 6),
                    'record_id' => $record->id,
                    'disposal_date' => $data['disposal_date'],
                    'destination' => $data['destination'],
                    'quantity' => $data['quantity'],
                    'document_reference' => $data['document_reference'] ?? null,
                    'status' => 'recorded',
                    'idempotency_key' => $key,
                    'created_by' => $actor->id,
                ]);

                $this->audit->record('residual_disposal.created', 'residue', [
                    'actor' => $actor,
                    'entity_type' => 'residual_disposal',
                    'entity_id' => $disposal->id,
                    'after' => $this->disposalSnapshot($disposal->refresh(), $record) + ['remaining_after' => $this->remaining($record)],
                ]);

                return $disposal;
            });
        } catch (UniqueConstraintViolationException) {
            return ResidualDisposal::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function reverseDisposal(User $actor, ResidualDisposal $disposal, string $reason): ResidualDisposal
    {
        return DB::transaction(function () use ($actor, $disposal, $reason) {
            $record = ResidualRecord::whereKey($disposal->record_id)->lockForUpdate()->firstOrFail();
            $disposal = ResidualDisposal::whereKey($disposal->id)->lockForUpdate()->firstOrFail();

            if ($disposal->status !== 'recorded') {
                $this->fail(__('Hanya pembuangan yang tercatat yang dapat di-reversal.'));
            }

            $before = $this->disposalSnapshot($disposal, $record);

            $disposal->fill(['status' => 'reversed', 'reverse_reason' => $reason])->save();

            $this->audit->record('residual_disposal.reversed', 'residue', [
                'actor' => $actor,
                'entity_type' => 'residual_disposal',
                'entity_id' => $disposal->id,
                'before' => $before,
                'after' => $this->disposalSnapshot($disposal->refresh(), $record) + ['remaining_after' => $this->remaining($record)],
                'reason' => $reason,
            ]);

            return $disposal;
        });
    }

    /**
     * Dipanggil di dalam transaksi pembatalan intake. Residu yang sudah punya pembuangan tercatat
     * harus di-reversal dulu; yang lain ikut dibatalkan.
     */
    public function cancelForIntake(User $actor, WasteIntake $intake, string $reason): void
    {
        $itemIds = $intake->items()->pluck('id');

        $records = ResidualRecord::whereIn('waste_intake_item_id', $itemIds)->lockForUpdate()->get();

        foreach ($records as $record) {
            if ($record->disposals()->where('status', 'recorded')->exists()) {
                throw ValidationException::withMessages([
                    'intake' => [__('Intake ini punya residu yang sudah dibuang atau diserahkan. Lakukan reversal pembuangan terlebih dahulu sebelum membatalkan intake.')],
                ]);
            }
        }

        foreach ($records->whereIn('status', ['pending', 'stored']) as $record) {
            $before = $this->snapshot($record);

            $record->fill(['status' => 'cancelled', 'cancel_reason' => $reason])->save();

            $this->audit->record('residual_record.cancelled', 'residue', [
                'actor' => $actor,
                'entity_type' => 'residual_record',
                'entity_id' => $record->id,
                'before' => $before,
                'after' => $this->snapshot($record->refresh()),
                'reason' => $reason,
            ]);
        }
    }

    private function milli(string|float $value): int
    {
        return (int) round(((float) $value) * 1000);
    }

    /** @return array<string, mixed> */
    private function snapshot(ResidualRecord $record, ?string $intakeCode = null): array
    {
        return array_filter([
            'record_code' => $record->record_code,
            'intake_code' => $intakeCode,
            'waste_intake_item_id' => (int) $record->waste_intake_item_id,
            'weight' => (string) $record->weight,
            'accepted_weight' => $record->accepted_weight !== null ? (string) $record->accepted_weight : null,
            'location_id' => $record->location_id ? (int) $record->location_id : null,
            'handling_method' => $record->handling_method,
            'status' => $record->status,
        ], fn ($v) => $v !== null);
    }

    /** @return array<string, mixed> */
    private function disposalSnapshot(ResidualDisposal $disposal, ResidualRecord $record): array
    {
        return array_filter([
            'disposal_code' => $disposal->disposal_code,
            'record_code' => $record->record_code,
            'disposal_date' => $disposal->disposal_date?->toDateString(),
            'destination' => $disposal->destination,
            'quantity' => (string) $disposal->quantity,
            'document_reference' => $disposal->document_reference,
            'status' => $disposal->status,
        ], fn ($v) => $v !== null);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['residue' => [$message]]);
    }
}
