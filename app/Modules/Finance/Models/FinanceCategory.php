<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'direction', 'is_system', 'is_active'])]
class FinanceCategory extends Model
{
    protected function casts(): array
    {
        return ['is_system' => 'boolean', 'is_active' => 'boolean'];
    }

    public function directionLabel(): string
    {
        return $this->direction === 'in' ? __('Masuk') : __('Keluar');
    }
}
