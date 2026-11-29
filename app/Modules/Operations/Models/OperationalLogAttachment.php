<?php

namespace App\Modules\Operations\Models;

use App\Modules\Archive\Models\Document;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['log_id', 'document_id', 'created_by'])]
class OperationalLogAttachment extends Model
{
    public const UPDATED_AT = null;

    public function log(): BelongsTo
    {
        return $this->belongsTo(OperationalLog::class, 'log_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }
}
