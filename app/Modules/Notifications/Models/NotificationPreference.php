<?php

namespace App\Modules\Notifications\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'category', 'in_app'])]
class NotificationPreference extends Model
{
    protected function casts(): array
    {
        return ['in_app' => 'boolean'];
    }
}
