<?php

namespace App\Modules\Operations\Services;

use App\Models\User;
use App\Modules\Archive\Models\Document;
use App\Modules\Archive\Models\DocumentCategory;
use App\Modules\Archive\Services\DocumentManager;
use Illuminate\Http\UploadedFile;

/** Lampiran log dan pengumuman disimpan sebagai dokumen arsip lewat DocumentManager (satu pintu). */
class AttachmentUploader
{
    public function __construct(private DocumentManager $documents)
    {
    }

    public function upload(User $actor, UploadedFile $file, string $title, string $categoryCode, string $categoryName): Document
    {
        $category = DocumentCategory::firstOrCreate(['code' => $categoryCode], ['name' => $categoryName, 'is_active' => true]);

        return $this->documents->create($actor, [
            'title' => mb_substr($title, 0, 200),
            'category_id' => $category->id,
            'document_date' => now()->toDateString(),
            'description' => null,
            'access_scope' => Document::SCOPE_STAFF,
        ], $file);
    }
}
