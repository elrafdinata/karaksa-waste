<?php

namespace App\Modules\Help\Models;

use App\Modules\Archive\Models\Document;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['article_id', 'position', 'title', 'body', 'document_id'])]
class HelpArticleStep extends Model
{
    public $timestamps = false;

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }
}
