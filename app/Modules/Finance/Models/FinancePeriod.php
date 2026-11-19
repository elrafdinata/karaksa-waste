<?php

namespace App\Modules\Finance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'period',
    'status',
    'closed_by',
    'closed_at',
    'close_note',
    'reopened_by',
    'reopened_at',
    'reopen_reason',
    'snapshot',
])]
class FinancePeriod extends Model
{
    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
