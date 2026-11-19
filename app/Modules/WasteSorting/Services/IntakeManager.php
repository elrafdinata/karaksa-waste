<?php

namespace App\Modules\WasteSorting\Services;

use App\Models\User;
use App\Modules\OrganicMaggot\Services\OrganicIntakeManager;
use App\Modules\Residue\Services\ResidueManager;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Modules\WasteBank\Services\DepositManager;
use App\Modules\WasteSorting\Models\SpecialWasteRecord;
use App\Modules\WasteSorting\Models\WasteCategory;
use App\Modules\WasteSorting\Models\WasteIntake;
use App\Modules\WasteSorting\Models\WasteIntakeItem;
use App\Modules\WasteSorting\Models\WasteRate;
use App\Support\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Intake pemilahan (Spesifikasi 4.2): draft -> confirmed -> (cancelled).
 * Intake terkonfirmasi tidak diubah atau dihapus; koreksi lewat pembatalan dengan alasan.
 */
class IntakeManager
{
    public function __construct(
        private CodeSequence $codes,
        private AuditLogger $audit,
        private DepositManager $deposits,
        private OrganicIntakeManager $organic,
        private ResidueManager $residue,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function createDraft(User $actor, array $data): WasteIntake
    {
        return DB::transaction(function () use ($actor, $data) {
            $intake = WasteIntake::create([
                'intake_code' => $this->codes->next('INT', 6),
                'customer_id' => $data['source_type'] === 'customer' ? $data['customer_id'] : null,
                'source_type' => $data['source_type'],
                'source_name' => $data['source_type'] === 'customer' ? null : ($data['source_name'] ?? null),
                'received_at' => $data['received_at'],
                'operator_id' => $actor->id,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
            ]);

            $this->replaceItems($intake, $data['items']);

            $this->audit->record('intake.drafted', 'sorting', [
                'actor' => $actor,
                'entity_type' => 'waste_intake',
                'entity_id' => $intake->id,
                'after' => $this->snapshot($intake),
            ]);

            return $intake;
        });
    }

    /** @param array<string, mixed> $data */
    public function updateDraft(User $actor, WasteIntake $intake, array $data): WasteIntake
    {
        return DB::transaction(function () use ($actor, $intake, $data) {
            $intake = WasteIntake::whereKey($intake->id)->lockForUpdate()->firstOrFail();

            if (! $intake->isDraft()) {
                $this->fail(__('Hanya intake draft yang dapat diubah.'));
            }

            $before = $this->snapshot($intake);

            $intake->fill([
                'customer_id' => $data['source_type'] === 'customer' ? $data['customer_id'] : null,
                'source_type' => $data['source_type'],
                'source_name' => $data['source_type'] === 'customer' ? null : ($data['source_name'] ?? null),
                'received_at' => $data['received_at'],
                'notes' => $data['notes'] ?? null,
            ])->save();

            $this->replaceItems($intake, $data['items']);

            $after = $this->snapshot($intake->refresh());

            if ($before != $after) {
                $this->audit->record('intake.updated', 'sorting', [
                    'actor' => $actor,
                    'entity_type' => 'waste_intake',
                    'entity_id' => $intake->id,
                    'before' => $before,
                    'after' => $after,
                ]);
            }

            return $intake;
        });
    }

    /**
     * Konfirmasi: data dikunci, tarif yang berlaku pada tanggal terima dicatat sebagai salinan,
     * nilai dihitung, item ditandai diarahkan ke modul tujuan, dan item B3/khusus otomatis
     * dibuatkan catatan B3. Transaksi di modul tujuan dibuat oleh modul itu nanti (fase berikutnya).
     */
    public function confirm(User $actor, WasteIntake $intake): WasteIntake
    {
        return DB::transaction(function () use ($actor, $intake) {
            $intake = WasteIntake::whereKey($intake->id)->lockForUpdate()->firstOrFail();

            if (! $intake->isDraft()) {
                $this->fail(__('Hanya intake draft yang dapat dikonfirmasi.'));
            }

            $intake->load(['customer', 'items.category']);

            if ($intake->items->isEmpty()) {
                $this->fail(__('Intake tidak punya item.'));
            }

            if ($intake->source_type === 'customer' && (! $intake->customer || $intake->customer->status !== 'active')) {
                $this->fail(__('Nasabah sumber sudah nonaktif. Aktifkan kembali atau ubah sumber draft.'));
            }

            $before = $this->snapshot($intake);
            $date = $intake->received_at->toDateString();
            $recordCodes = [];

            foreach ($intake->items as $item) {
                $rate = $this->rateFor((int) $item->waste_category_id, $date);

                $item->fill([
                    'waste_rate_id' => $rate?->id,
                    'rate_snapshot' => $rate?->rate,
                    'calculated_value' => $rate
                        ? number_format((float) $item->weight * (float) $rate->rate, 2, '.', '')
                        : null,
                    'status' => 'routed',
                ])->save();

                if ($item->destination_module === 'b3_khusus') {
                    $record = SpecialWasteRecord::create([
                        'record_code' => $this->codes->next('B3', 4),
                        'waste_intake_item_id' => $item->id,
                        'waste_category_id' => $item->waste_category_id,
                        'weight' => $item->weight,
                        'unit' => $item->unit,
                        'source_name' => $intake->source_type === 'customer'
                            ? $intake->customer->name
                            : $intake->source_name,
                        'status' => 'recorded',
                        'created_by' => $actor->id,
                    ]);

                    $recordCodes[] = $record->record_code;
                }
            }

            $depositCodes = $this->deposits->createForIntake($actor, $intake);
            $organicCodes = $this->organic->createForIntake($actor, $intake);
            $residueCodes = $this->residue->createForIntake($actor, $intake);

            $intake->fill([
                'status' => 'confirmed',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ])->save();

            $after = $this->snapshot($intake->refresh());
            $after['special_waste_records'] = $recordCodes;
            $after['bank_deposits'] = $depositCodes;
            $after['organic_intakes'] = $organicCodes;
            $after['residual_records'] = $residueCodes;

            $this->audit->record('intake.confirmed', 'sorting', [
                'actor' => $actor,
                'entity_type' => 'waste_intake',
                'entity_id' => $intake->id,
                'before' => $before,
                'after' => $after,
            ]);

            return $intake;
        });
    }

    /** Pembatalan intake terkonfirmasi: wajib alasan; item dan catatan B3 ikut dibatalkan. */
    public function cancel(User $actor, WasteIntake $intake, string $reason): WasteIntake
    {
        return DB::transaction(function () use ($actor, $intake, $reason) {
            $intake = WasteIntake::whereKey($intake->id)->lockForUpdate()->firstOrFail();

            if ($intake->status !== 'confirmed') {
                $this->fail(__('Hanya intake terkonfirmasi yang dapat dibatalkan.'));
            }

            $before = $this->snapshot($intake);

            // Menolak (rollback) bila ada setoran terverifikasi; membatalkan setoran yang masih menunggu.
            $this->deposits->cancelForIntake($actor, $intake, $reason);
            $this->organic->cancelForIntake($actor, $intake, $reason);
            $this->residue->cancelForIntake($actor, $intake, $reason);

            $itemIds = $intake->items()->pluck('id');

            $intake->items()->update(['status' => 'cancelled']);
            SpecialWasteRecord::whereIn('waste_intake_item_id', $itemIds)->update(['status' => 'cancelled']);

            $intake->fill([
                'status' => 'cancelled',
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ])->save();

            $this->audit->record('intake.cancelled', 'sorting', [
                'actor' => $actor,
                'entity_type' => 'waste_intake',
                'entity_id' => $intake->id,
                'before' => $before,
                'after' => $this->snapshot($intake->refresh()),
                'reason' => $reason,
            ]);

            return $intake;
        });
    }

    /** Tarif disetujui yang berlaku pada tanggal tertentu, atau null bila belum diatur. */
    private function rateFor(int $categoryId, string $date): ?WasteRate
    {
        return WasteRate::where('waste_category_id', $categoryId)
            ->where('status', 'approved')
            ->whereDate('effective_from', '<=', $date)
            ->where(function ($query) use ($date) {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date);
            })
            ->orderByDesc('effective_from')
            ->first();
    }

    /**
     * Item draft diganti seluruhnya. Aman karena draft belum dipakai tabel lain
     * (catatan B3 dan salinan tarif baru terhubung saat konfirmasi).
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function replaceItems(WasteIntake $intake, array $rows): void
    {
        $categories = WasteCategory::whereIn('id', collect($rows)->pluck('waste_category_id'))->get()->keyBy('id');

        $intake->items()->delete();

        foreach ($rows as $row) {
            $category = $categories->get((int) $row['waste_category_id']);

            WasteIntakeItem::create([
                'waste_intake_id' => $intake->id,
                'waste_category_id' => $category->id,
                'weight' => $row['weight'],
                'unit' => $category->unit,
                'destination_module' => WasteIntakeItem::destinationFor($category->classification),
                'status' => 'pending',
                'notes' => $row['notes'] ?? null,
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function snapshot(WasteIntake $intake): array
    {
        $intake->load(['items.category']);

        return [
            'intake_code' => $intake->intake_code,
            'source_type' => $intake->source_type,
            'customer_id' => $intake->customer_id ? (int) $intake->customer_id : null,
            'source_name' => $intake->source_name,
            'received_at' => $intake->received_at?->toDateTimeString(),
            'status' => $intake->status,
            'notes' => $intake->notes,
            'items' => $intake->items->sortBy('id')->map(fn (WasteIntakeItem $item) => [
                'category' => $item->category->code,
                'weight' => (string) $item->weight,
                'unit' => $item->unit,
                'destination' => $item->destination_module,
                'status' => $item->status,
                'rate_snapshot' => $item->rate_snapshot !== null ? (string) $item->rate_snapshot : null,
                'calculated_value' => $item->calculated_value !== null ? (string) $item->calculated_value : null,
                'notes' => $item->notes,
            ])->values()->all(),
        ];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['intake' => [$message]]);
    }
}
