<?php

namespace App\Modules\Catfish\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'observation_code',
    'pond_id',
    'observed_on',
    'population_before',
    'estimated_population',
    'avg_weight_g',
    'notes',
    'operator_id',
])]
class FishObservation extends Model
{
    protected function casts(): array
    {
        return [
            'observed_on' => 'date',
            'avg_weight_g' => 'decimal:2',
        ];
    }

    public function pond(): BelongsTo
    {
        return $this->belongsTo(FishPond::class, 'pond_id');
    }
    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id');
    }
}
