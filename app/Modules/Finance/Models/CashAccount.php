<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'type', 'is_active', 'notes'])]
class CashAccount extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
