<?php

namespace App\Modules\Catfish\Services;

use App\Models\User;
use App\Modules\Catfish\Models\FishPond;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PondManager
{
    public function __construct(
        private CodeSequence $codes,
        private PopulationLedger $population,
        private AuditLogger $audit,
    ) {
    }

    /** @param array{name: string, capacity_count?: int|string|null, location_id?: int|string|null, notes?: ?string} $data */
    public function create(User $actor, array $data): FishPond
    {
        return DB::transaction(function () use ($actor, $data) {
            $pond = FishPond::create([
                'pond_code' => $this->codes->next('KLM', 4),
                'name' => $data['name'],
                'capacity_count' => $data['capacity_count'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'status' => 'active',
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->audit->record('catfish_pond.created', 'catfish', [
                'actor' => $actor,
                'entity_type' => 'fish_pond',
                'entity_id' => $pond->id,
                'after' => $this->snapshot($pond->refresh()),
            ]);

            return $pond;
        });
    }

    /** @param array{name: string, capacity_count?: int|string|null, location_id?: int|string|null, notes?: ?string, status: string} $data */
    public function update(User $actor, FishPond $pond, array $data): FishPond
    {
        return DB::transaction(function () use ($actor, $pond, $data) {
            $pond = FishPond::whereKey($pond->id)->lockForUpdate()->firstOrFail();

            if ($data['status'] === 'inactive' && $this->population->population($pond) > 0) {
                throw ValidationException::withMessages([
                    'pond' => [__('Kolam yang masih berisi ikan tidak dapat dinonaktifkan. Catat panen atau penyesuaian terlebih dahulu.')],
                ]);
            }

            $before = $this->snapshot($pond);

            $pond->fill([
                'name' => $data['name'],
                'capacity_count' => $data['capacity_count'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
            ])->save();

            $after = $this->snapshot($pond->refresh());

            if ($before != $after) {
                $this->audit->record('catfish_pond.updated', 'catfish', [
                    'actor' => $actor,
                    'entity_type' => 'fish_pond',
                    'entity_id' => $pond->id,
                    'before' => $before,
                    'after' => $after,
                ]);
            }

            return $pond;
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(FishPond $pond): array
    {
        return [
            'pond_code' => $pond->pond_code,
            'name' => $pond->name,
            'capacity_count' => $pond->capacity_count !== null ? (int) $pond->capacity_count : null,
            'location_id' => $pond->location_id ? (int) $pond->location_id : null,
            'status' => $pond->status,
            'notes' => $pond->notes,
        ];
    }
}
