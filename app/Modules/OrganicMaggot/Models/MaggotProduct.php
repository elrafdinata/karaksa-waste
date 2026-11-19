<?php

namespace App\Modules\OrganicMaggot\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'form', 'unit', 'is_active'])]
class MaggotProduct extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
