<?php

namespace App\Modules\Archive\Services;

use App\Modules\Archive\Models\Document;
use App\Modules\Archive\Models\DocumentAccessLog;
use App\Modules\Archive\Models\DocumentVersion;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Satu-satunya cara mengeluarkan isi file arsip ke browser. Pemeriksaan izin dilakukan
 * pemanggil (arsip, log harian, pengumuman) sebelum memanggil send().
 */
class DocumentFileSender
{
    public function __construct(private DocumentManager $manager)
    {
    }

    public function send(Request $request, Document $document, DocumentVersion $version): Response
    {
        $disk = $this->manager->disk();

        try {
            $exists = $disk->exists($version->storage_key);
        } catch (Throwable $e) {
            report($e);
            $exists = false;
        }

        abort_unless($exists, 404, __('File tidak ditemukan di penyimpanan.'));

        $inline = $request->boolean('inline') && $version->canPreview();

        DocumentAccessLog::record($document, $version, $request->user(), $inline ? DocumentAccessLog::ACTION_PREVIEW : DocumentAccessLog::ACTION_DOWNLOAD);

        $headers = [
            'Content-Type' => $version->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        // Nama unduhan memakai kode dokumen dan versi; nama asli tetap tercatat di database.
        $ext = pathinfo($version->storage_key, PATHINFO_EXTENSION);
        $name = $document->document_code.'-v'.$version->version_number.'.'.$ext;

        if ($inline) {
            return $disk->response($version->storage_key, $name, $headers, 'inline');
        }

        return $disk->download($version->storage_key, $name, $headers);
    }
}
