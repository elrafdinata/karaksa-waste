<?php

namespace App\Modules\Catfish\Services;

use App\Models\User;
use App\Modules\Catfish\Models\FishPond;
use App\Modules\Catfish\Models\FishPopulationMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu menulis ke buku populasi lele per kolam. Kolam dikunci saat menulis;
 * populasi tidak pernah negatif. Setiap entri bertanda estimasi atau bukan (Spesifikasi 4.5).
 */
class PopulationLedger
{
    public function post(
        FishPond $pond,
        string $type,
        string $direction,
        int $count,
        ?User $actor,
        bool $isEstimate,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $reason = null,
    ): FishPopulationMovement {
        if ($count <= 0) {
            throw ValidationException::withMessages(['pond' => [__('Jumlah ekor harus lebih dari nol.')]]);
        }

        return DB::transaction(function () use ($pond, $type, $direction, $count, $actor, $isEstimate, $referenceType, $referenceId, $reason) {
            FishPond::whereKey($pond->id)->lockForUpdate()->firstOrFail();

            $balance = $this->population($pond);
            $new = $direction === 'in' ? $balance + $count : $balance - $count;

            if ($new < 0) {
                throw ValidationException::withMessages(['pond' => [__('Populasi kolam tidak mencukupi (:population ekor).', ['population' => $balance])]]);
            }

            return FishPopulationMovement::create([
                'pond_id' => $pond->id,
                'movement_type' => $type,
                'direction' => $direction,
                'count' => $count,
                'balance_after' => $new,
                'is_estimate' => $isEstimate,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'reason' => $reason,
                'actor_id' => $actor?->id,
                'occurred_at' => now(),
            ]);
        });
    }

    /** Populasi tercatat saat ini (ekor). */
    public function population(FishPond|int $pond): int
    {
        $id = $pond instanceof FishPond ? $pond->id : $pond;
        $last = FishPopulationMovement::where('pond_id', $id)->orderByDesc('id')->first();

        return $last ? (int) $last->balance_after : 0;
    }

    /** Apakah ada entri estimasi di riwayat populasi kolam ini. */
    public function isEstimate(FishPond|int $pond): bool
    {
        $id = $pond instanceof FishPond ? $pond->id : $pond;

        return FishPopulationMovement::where('pond_id', $id)->where('is_estimate', true)->exists();
    }
}
