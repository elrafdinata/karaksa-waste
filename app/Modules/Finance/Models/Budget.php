<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['module', 'year', 'amount', 'notes', 'created_by'])]
class Budget extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}
