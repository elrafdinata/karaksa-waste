<?php

namespace App\Modules\OrganicMaggot\Services;

use App\Models\User;
use App\Modules\OrganicMaggot\Models\MaggotConversionRule;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Modules\WasteSorting\Models\WasteCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Versi aturan konversi organik -> kredit maggot. Aturannya sama dengan tarif:
 * tidak pernah ditimpa, draft harus disetujui, versi lama berakhir sehari sebelum versi baru mulai,
 * tanggal berlaku tidak di masa lalu dan harus setelah versi sebelumnya.
 */
class ConversionRuleManager
{
    public function __construct(private AuditLogger $audit)
    {
    }

    /** @param array{credit_per_unit: numeric-string|float|int, effective_from: string} $data */
    public function createDraft(User $actor, WasteCategory $category, array $data): MaggotConversionRule
    {
        if (! $category->is_active || $category->classification !== 'organik') {
            $this->fail(__('Aturan konversi hanya untuk kategori organik yang aktif.'));
        }

        return DB::transaction(function () use ($actor, $category, $data) {
            $rule = MaggotConversionRule::create([
                'waste_category_id' => $category->id,
                'credit_per_unit' => $data['credit_per_unit'],
                'effective_from' => $data['effective_from'],
                'status' => 'draft',
                'created_by' => $actor->id,
            ]);

            $this->audit->record('maggot_rule.drafted', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'maggot_conversion_rule',
                'entity_id' => $rule->id,
                'after' => $this->snapshot($category, $rule->refresh()),
            ]);

            return $rule;
        });
    }

    public function approve(User $actor, MaggotConversionRule $rule): MaggotConversionRule
    {
        return DB::transaction(function () use ($actor, $rule) {
            $category = WasteCategory::whereKey($rule->waste_category_id)->lockForUpdate()->firstOrFail();
            $rule = MaggotConversionRule::whereKey($rule->id)->lockForUpdate()->firstOrFail();

            if ($rule->status !== 'draft') {
                $this->fail(__('Hanya draft yang dapat disetujui.'));
            }

            if ($rule->effective_from->lt(today())) {
                $this->fail(__('Tanggal berlaku sudah lewat. Batalkan draft ini lalu buat draft baru.'));
            }

            $previous = MaggotConversionRule::where('waste_category_id', $category->id)
                ->where('status', 'approved')
                ->orderByDesc('effective_from')
                ->first();

            if ($previous && $rule->effective_from->lte($previous->effective_from)) {
                $this->fail(__('Tanggal berlaku harus setelah versi sebelumnya (mulai :date).', [
                    'date' => $previous->effective_from->format('d/m/Y'),
                ]));
            }

            $before = $this->snapshot($category, $rule);
            $supersededId = null;

            if ($previous && ($previous->effective_to === null || $previous->effective_to->gte($rule->effective_from))) {
                $previous->effective_to = $rule->effective_from->copy()->subDay();
                $previous->save();
                $supersededId = $previous->id;
            }

            $rule->fill([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ])->save();

            $after = $this->snapshot($category, $rule->refresh());
            $after['superseded_rule_id'] = $supersededId;

            $this->audit->record('maggot_rule.approved', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'maggot_conversion_rule',
                'entity_id' => $rule->id,
                'before' => $before,
                'after' => $after,
            ]);

            return $rule;
        });
    }

    public function discard(User $actor, MaggotConversionRule $rule): MaggotConversionRule
    {
        return DB::transaction(function () use ($actor, $rule) {
            $category = WasteCategory::whereKey($rule->waste_category_id)->firstOrFail();
            $rule = MaggotConversionRule::whereKey($rule->id)->lockForUpdate()->firstOrFail();

            if ($rule->status !== 'draft') {
                $this->fail(__('Hanya draft yang dapat dibatalkan.'));
            }

            $before = $this->snapshot($category, $rule);

            $rule->status = 'retired';
            $rule->save();

            $this->audit->record('maggot_rule.discarded', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'maggot_conversion_rule',
                'entity_id' => $rule->id,
                'before' => $before,
                'after' => $this->snapshot($category, $rule->refresh()),
            ]);

            return $rule;
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(WasteCategory $category, MaggotConversionRule $rule): array
    {
        return [
            'category_code' => $category->code,
            'credit_per_unit' => (string) $rule->credit_per_unit,
            'effective_from' => $rule->effective_from?->toDateString(),
            'effective_to' => $rule->effective_to?->toDateString(),
            'status' => $rule->status,
        ];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['rule' => [$message]]);
    }
}
