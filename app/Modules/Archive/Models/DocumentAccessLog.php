<?php

namespace App\Modules\Archive\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Request;

#[Fillable(['document_id', 'version_id', 'user_id', 'action', 'ip_address', 'user_agent'])]
class DocumentAccessLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTION_UPLOAD = 'upload';

    public const ACTION_NEW_VERSION = 'new_version';

    public const ACTION_VIEW = 'view';

    public const ACTION_DOWNLOAD = 'download';

    public const ACTION_PREVIEW = 'preview';

    /** @return array<string, string> */
    public static function actionLabels(): array
    {
        return [
            self::ACTION_UPLOAD => __('Unggah'),
            self::ACTION_NEW_VERSION => __('Versi baru'),
            self::ACTION_VIEW => __('Buka halaman'),
            self::ACTION_DOWNLOAD => __('Unduh'),
            self::ACTION_PREVIEW => __('Pratinjau'),
        ];
    }

    public static function record(Document $document, ?DocumentVersion $version, ?User $user, string $action): self
    {
        return self::create([
            'document_id' => $document->id,
            'version_id' => $version?->id,
            'user_id' => $user?->id,
            'action' => $action,
            'ip_address' => Request::ip(),
            'user_agent' => mb_substr((string) Request::userAgent(), 0, 255),
        ]);
    }

    public function actionLabel(): string
    {
        return self::actionLabels()[$this->action] ?? $this->action;
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'version_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
