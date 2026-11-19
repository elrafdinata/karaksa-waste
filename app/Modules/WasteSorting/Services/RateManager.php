<?php

namespace App\Modules\WasteSorting\Services;

use App\Models\User;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Modules\WasteSorting\Models\WasteCategory;
use App\Modules\WasteSorting\Models\WasteRate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan versi tarif. Aturan inti (Spesifikasi 7.2 dan 16):
 * - tarif tidak pernah ditimpa; tarif baru = baris baru dengan tanggal berlaku baru;
 * - draft harus disetujui dulu sebelum berlaku;
 * - saat disetujui, versi sebelumnya otomatis berakhir sehari sebelum versi baru mulai;
 * - tanggal berlaku tidak boleh di masa lalu dan harus setelah versi sebelumnya.
 */
class RateManager
{
    public function __construct(private AuditLogger $audit)
    {
    }

    /** @param array{rate: numeric-string|float|int, effective_from: string} $data */
    public function createDraft(User $actor, WasteCategory $category, array $data): WasteRate
    {
        if (! $category->is_active) {
            $this->fail(__('Kategori nonaktif tidak dapat diberi tarif baru.'));
        }

        return DB::transaction(function () use ($actor, $category, $data) {
            $rate = WasteRate::create([
                'waste_category_id' => $category->id,
                'rate' => $data['rate'],
                'effective_from' => $data['effective_from'],
                'status' => 'draft',
                'created_by' => $actor->id,
            ]);

            $this->audit->record('waste_rate.drafted', 'waste_rates', [
                'actor' => $actor,
                'entity_type' => 'waste_rate',
                'entity_id' => $rate->id,
                'after' => $this->snapshot($category, $rate->refresh()),
            ]);

            return $rate;
        });
    }

    public function approve(User $actor, WasteRate $rate): WasteRate
    {
        return DB::transaction(function () use ($actor, $rate) {
            // Kunci kategori dan tarif agar dua persetujuan bersamaan tidak saling menimpa.
            $category = WasteCategory::whereKey($rate->waste_category_id)->lockForUpdate()->firstOrFail();
            $rate = WasteRate::whereKey($rate->id)->lockForUpdate()->firstOrFail();

            if ($rate->status !== 'draft') {
                $this->fail(__('Hanya draft yang dapat disetujui.'));
            }

            if ($rate->effective_from->lt(today())) {
                $this->fail(__('Tanggal berlaku sudah lewat. Batalkan draft ini lalu buat draft baru.'));
            }

            $previous = WasteRate::where('waste_category_id', $category->id)
                ->where('status', 'approved')
                ->orderByDesc('effective_from')
                ->first();

            if ($previous && $rate->effective_from->lte($previous->effective_from)) {
                $this->fail(__('Tanggal berlaku harus setelah versi sebelumnya (mulai :date).', [
                    'date' => $previous->effective_from->format('d/m/Y'),
                ]));
            }

            $before = $this->snapshot($category, $rate);
            $supersededId = null;

            if ($previous && ($previous->effective_to === null || $previous->effective_to->gte($rate->effective_from))) {
                $previous->effective_to = $rate->effective_from->copy()->subDay();
                $previous->save();
                $supersededId = $previous->id;
            }

            $rate->fill([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ])->save();

            $after = $this->snapshot($category, $rate->refresh());
            $after['superseded_rate_id'] = $supersededId;

            $this->audit->record('waste_rate.approved', 'waste_rates', [
                'actor' => $actor,
                'entity_type' => 'waste_rate',
                'entity_id' => $rate->id,
                'before' => $before,
                'after' => $after,
            ]);

            return $rate;
        });
    }

    /** Draft yang tidak jadi dipakai ditandai retired (tidak dihapus, riwayat tetap ada). */
    public function discard(User $actor, WasteRate $rate): WasteRate
    {
        return DB::transaction(function () use ($actor, $rate) {
            $category = WasteCategory::whereKey($rate->waste_category_id)->firstOrFail();
            $rate = WasteRate::whereKey($rate->id)->lockForUpdate()->firstOrFail();

            if ($rate->status !== 'draft') {
                $this->fail(__('Hanya draft yang dapat dibatalkan.'));
            }

            $before = $this->snapshot($category, $rate);

            $rate->status = 'retired';
            $rate->save();

            $this->audit->record('waste_rate.discarded', 'waste_rates', [
                'actor' => $actor,
                'entity_type' => 'waste_rate',
                'entity_id' => $rate->id,
                'before' => $before,
                'after' => $this->snapshot($category, $rate->refresh()),
            ]);

            return $rate;
        });
    }

    /** @param array{code:string,name:string,classification:string,unit:string} $data */
    public function createCategory(User $actor, array $data): WasteCategory
    {
        return DB::transaction(function () use ($actor, $data) {
            $category = WasteCategory::create([
                'code' => $data['code'],
                'name' => $data['name'],
                'classification' => $data['classification'],
                'unit' => $data['unit'],
                'is_active' => true,
            ]);

            $this->audit->record('waste_category.created', 'waste_categories', [
                'actor' => $actor,
                'entity_type' => 'waste_category',
                'entity_id' => $category->id,
                'after' => [
                    'code' => $category->code,
                    'name' => $category->name,
                    'classification' => $category->classification,
                    'unit' => $category->unit,
                    'is_active' => true,
                ],
            ]);

            return $category;
        });
    }

    /** Hanya nama dan status aktif yang boleh diubah; kode, klasifikasi, dan satuan dikunci. */
    public function updateCategory(User $actor, WasteCategory $category, array $data): WasteCategory
    {
        return DB::transaction(function () use ($actor, $category, $data) {
            $before = ['name' => $category->name, 'is_active' => (bool) $category->is_active];

            $category->fill([
                'name' => $data['name'],
                'is_active' => (bool) $data['is_active'],
            ])->save();

            $after = ['name' => $category->name, 'is_active' => (bool) $category->is_active];

            if ($before !== $after) {
                $this->audit->record('waste_category.updated', 'waste_categories', [
                    'actor' => $actor,
                    'entity_type' => 'waste_category',
                    'entity_id' => $category->id,
                    'before' => $before,
                    'after' => $after,
                ]);
            }

            return $category;
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(WasteCategory $category, WasteRate $rate): array
    {
        return [
            'category_code' => $category->code,
            'rate' => (string) $rate->rate,
            'effective_from' => $rate->effective_from?->toDateString(),
            'effective_to' => $rate->effective_to?->toDateString(),
            'status' => $rate->status,
        ];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['rate' => [$message]]);
    }
}
