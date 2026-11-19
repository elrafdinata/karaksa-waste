<?php

namespace App\Modules\Finance\Models;

use App\Modules\Partnership\Models\Partnership;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['allocation_code', 'fund_source_id', 'module', 'amount', 'purpose', 'status', 'cancel_reason', 'idempotency_key', 'created_by'])]
class FundAllocation extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(FundSource::class, 'fund_source_id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(FundUsage::class, 'allocation_id');
    }

    public function moduleLabel(): string
    {
        return Partnership::modules()[$this->module] ?? (string) $this->module;
    }
}
