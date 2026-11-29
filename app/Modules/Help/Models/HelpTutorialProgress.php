<?php

namespace App\Modules\Help\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'tutorial_key', 'status'])]
class HelpTutorialProgress extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'help_tutorial_progress';
}
