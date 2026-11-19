<?php

namespace App\Modules\Catfish\Services;

use App\Models\User;
use App\Modules\Catfish\Models\FishHarvest;
use App\Modules\Catfish\Models\FishMortality;
use App\Modules\Catfish\Models\FishObservation;
use App\Modules\Catfish\Models\FishPond;
use App\Modules\Catfish\Models\FishStocking;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Tebar, observasi, kematian, dan panen lele (Spesifikasi 4.5). Semuanya memperbarui populasi lewat
 * buku populasi dengan riwayat; koreksi lewat reversal beralasan, bukan menimpa tanpa jejak.
 */
class CatfishManager
{
    public function __construct(
        private CodeSequence $codes,
        private PopulationLedger $population,
        private AuditLogger $audit,
    ) {
    }

    /** @param array{stocked_on: string, seed_source?: ?string, initial_count: int|string, avg_weight_g?: string|float|null, is_estimate?: bool} $data */
    public function stock(User $actor, FishPond $pond, array $data, string $key): FishStocking
    {
        if ($existing = FishStocking::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        return $this->guarded(fn () => DB::transaction(function () use ($actor, $pond, $data, $key) {
            $pond = $this->activePond($pond);

            $stocking = FishStocking::create([
                'stocking_code' => $this->codes->next('TBR', 6),
                'pond_id' => $pond->id,
                'stocked_on' => $data['stocked_on'],
                'seed_source' => $data['seed_source'] ?? null,
                'initial_count' => (int) $data['initial_count'],
                'avg_weight_g' => $data['avg_weight_g'] ?? null,
                'is_estimate' => (bool) ($data['is_estimate'] ?? false),
                'status' => 'recorded',
                'idempotency_key' => $key,
                'operator_id' => $actor->id,
            ]);

            $movement = $this->population->post($pond, 'stocking', 'in', (int) $stocking->initial_count, $actor, (bool) $stocking->is_estimate, 'fish_stocking', $stocking->id);

            $this->audit->record('catfish_stocking.recorded', 'catfish', [
                'actor' => $actor,
                'entity_type' => 'fish_stocking',
                'entity_id' => $stocking->id,
                'after' => [
                    'stocking_code' => $stocking->stocking_code,
                    'pond_code' => $pond->pond_code,
                    'initial_count' => (int) $stocking->initial_count,
                    'is_estimate' => (bool) $stocking->is_estimate,
                    'population_after' => (int) $movement->balance_after,
                ],
            ]);

            return $stocking;
        }), fn () => FishStocking::where('idempotency_key', $key)->firstOrFail());
    }

    /** @param array{observed_on: string, estimated_population: int|string, avg_weight_g?: string|float|null, notes?: ?string} $data */
    public function observe(User $actor, FishPond $pond, array $data): FishObservation
    {
        return DB::transaction(function () use ($actor, $pond, $data) {
            $pond = $this->activePond($pond);

            $before = $this->population->population($pond);
            $estimate = (int) $data['estimated_population'];

            $observation = FishObservation::create([
                'observation_code' => $this->codes->next('OBS', 6),
                'pond_id' => $pond->id,
                'observed_on' => $data['observed_on'],
                'population_before' => $before,
                'estimated_population' => $estimate,
                'avg_weight_g' => $data['avg_weight_g'] ?? null,
                'notes' => $data['notes'] ?? null,
                'operator_id' => $actor->id,
            ]);

            // Selisih dicatat sebagai penyesuaian beralasan (estimasi), bukan menimpa angka populasi.
            if ($estimate !== $before) {
                $delta = abs($estimate - $before);
                $this->population->post(
                    $pond,
                    'adjustment',
                    $estimate > $before ? 'in' : 'out',
                    $delta,
                    $actor,
                    true,
                    'fish_observation',
                    $observation->id,
                    __('Penyesuaian dari observasi :code', ['code' => $observation->observation_code]),
                );
            }

            $this->audit->record('catfish_observation.recorded', 'catfish', [
                'actor' => $actor,
                'entity_type' => 'fish_observation',
                'entity_id' => $observation->id,
                'after' => [
                    'observation_code' => $observation->observation_code,
                    'pond_code' => $pond->pond_code,
                    'population_before' => $before,
                    'estimated_population' => $estimate,
                    'avg_weight_g' => $observation->avg_weight_g !== null ? (string) $observation->avg_weight_g : null,
                ],
            ]);

            return $observation;
        });
    }

    /** @param array{occurred_on: string, dead_count: int|string, reason: string, is_estimate?: bool} $data */
    public function mortality(User $actor, FishPond $pond, array $data, string $key): FishMortality
    {
        if ($existing = FishMortality::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        return $this->guarded(fn () => DB::transaction(function () use ($actor, $pond, $data, $key) {
            $pond = $this->activePond($pond);

            $mortality = FishMortality::create([
                'mortality_code' => $this->codes->next('MTL', 6),
                'pond_id' => $pond->id,
                'occurred_on' => $data['occurred_on'],
                'dead_count' => (int) $data['dead_count'],
                'reason' => $data['reason'],
                'is_estimate' => (bool) ($data['is_estimate'] ?? false),
                'status' => 'recorded',
                'idempotency_key' => $key,
                'operator_id' => $actor->id,
            ]);

            $movement = $this->population->post($pond, 'mortality', 'out', (int) $mortality->dead_count, $actor, (bool) $mortality->is_estimate, 'fish_mortality', $mortality->id, $mortality->reason);

            $this->audit->record('catfish_mortality.recorded', 'catfish', [
                'actor' => $actor,
                'entity_type' => 'fish_mortality',
                'entity_id' => $mortality->id,
                'after' => [
                    'mortality_code' => $mortality->mortality_code,
                    'pond_code' => $pond->pond_code,
                    'dead_count' => (int) $mortality->dead_count,
                    'is_estimate' => (bool) $mortality->is_estimate,
                    'population_after' => (int) $movement->balance_after,
                ],
                'reason' => $mortality->reason,
            ]);

            return $mortality;
        }), fn () => FishMortality::where('idempotency_key', $key)->firstOrFail());
    }

    /** @param array{harvested_on: string, harvest_count: int|string, weight_kg: string|float, is_estimate?: bool} $data */
    public function harvest(User $actor, FishPond $pond, array $data, string $key): FishHarvest
    {
        if ($existing = FishHarvest::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        return $this->guarded(fn () => DB::transaction(function () use ($actor, $pond, $data, $key) {
            $pond = $this->activePond($pond);

            $harvest = FishHarvest::create([
                'harvest_code' => $this->codes->next('PNL', 6),
                'pond_id' => $pond->id,
                'harvested_on' => $data['harvested_on'],
                'harvest_count' => (int) $data['harvest_count'],
                'weight_kg' => $data['weight_kg'],
                'is_estimate' => (bool) ($data['is_estimate'] ?? false),
                'status' => 'recorded',
                'idempotency_key' => $key,
                'operator_id' => $actor->id,
            ]);

            $movement = $this->population->post($pond, 'harvest', 'out', (int) $harvest->harvest_count, $actor, (bool) $harvest->is_estimate, 'fish_harvest', $harvest->id);

            $this->audit->record('catfish_harvest.recorded', 'catfish', [
                'actor' => $actor,
                'entity_type' => 'fish_harvest',
                'entity_id' => $harvest->id,
                'after' => [
                    'harvest_code' => $harvest->harvest_code,
                    'pond_code' => $pond->pond_code,
                    'harvest_count' => (int) $harvest->harvest_count,
                    'weight_kg' => (string) $harvest->weight_kg,
                    'is_estimate' => (bool) $harvest->is_estimate,
                    'population_after' => (int) $movement->balance_after,
                ],
            ]);

            return $harvest;
        }), fn () => FishHarvest::where('idempotency_key', $key)->firstOrFail());
    }

    public function reverseStocking(User $actor, FishStocking $stocking, string $reason): FishStocking
    {
        return $this->reverse($actor, $stocking, FishStocking::class, 'fish_stocking', 'catfish_stocking.reversed', 'out', (int) $stocking->initial_count, $reason);
    }

    public function reverseMortality(User $actor, FishMortality $mortality, string $reason): FishMortality
    {
        return $this->reverse($actor, $mortality, FishMortality::class, 'fish_mortality', 'catfish_mortality.reversed', 'in', (int) $mortality->dead_count, $reason);
    }

    public function reverseHarvest(User $actor, FishHarvest $harvest, string $reason): FishHarvest
    {
        return DB::transaction(function () use ($actor, $harvest, $reason) {
            // Kunci panen lebih dulu (urutan sama dengan pencatatan penjualan) agar tidak berebut.
            $locked = FishHarvest::whereKey($harvest->id)->lockForUpdate()->firstOrFail();

            if ($locked->sales()->where('status', 'recorded')->exists()) {
                $this->fail(__('Panen ini sudah punya penjualan yang tercatat. Reversal penjualan terlebih dahulu.'));
            }

            return $this->reverseRecord($actor, $harvest, $reason);
        });
    }

    private function reverseRecord(User $actor, FishHarvest $harvest, string $reason): FishHarvest
    {
        return $this->reverse($actor, $harvest, FishHarvest::class, 'fish_harvest', 'catfish_harvest.reversed', 'in', (int) $harvest->harvest_count, $reason);
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  T  $record
     * @param  class-string<T>  $class
     * @return T
     */
    private function reverse(User $actor, $record, string $class, string $refType, string $action, string $direction, int $count, string $reason)
    {
        return DB::transaction(function () use ($actor, $record, $class, $refType, $action, $direction, $count, $reason) {
            $pond = FishPond::whereKey($record->pond_id)->lockForUpdate()->firstOrFail();
            $record = $class::whereKey($record->id)->lockForUpdate()->firstOrFail();

            if ($record->status !== 'recorded') {
                $this->fail(__('Hanya pencatatan yang berstatus tercatat yang dapat di-reversal.'));
            }

            // Gagal (rollback) bila populasi tidak cukup untuk membatalkan penambahan (mis. reversal tebar).
            $movement = $this->population->post($pond, 'reversal', $direction, $count, $actor, (bool) ($record->is_estimate ?? false), $refType, $record->id, $reason);

            $record->fill(['status' => 'reversed', 'reverse_reason' => $reason])->save();

            $this->audit->record($action, 'catfish', [
                'actor' => $actor,
                'entity_type' => $refType,
                'entity_id' => $record->id,
                'after' => [
                    'pond_code' => $pond->pond_code,
                    'count' => $count,
                    'status' => 'reversed',
                    'population_after' => (int) $movement->balance_after,
                ],
                'reason' => $reason,
            ]);

            return $record;
        });
    }

    private function activePond(FishPond $pond): FishPond
    {
        $pond = FishPond::whereKey($pond->id)->lockForUpdate()->firstOrFail();

        if (! $pond->isActive()) {
            $this->fail(__('Kolam nonaktif tidak menerima pencatatan baru.'));
        }

        return $pond;
    }

    /** Jalankan blok; bila kunci idempotensi bentrok, kembalikan baris yang sudah ada. */
    private function guarded(\Closure $run, \Closure $existing)
    {
        try {
            return $run();
        } catch (UniqueConstraintViolationException) {
            return $existing();
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['pond' => [$message]]);
    }
}
