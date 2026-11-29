<?php

namespace App\Modules\Archive\Http\Controllers;

use App\Modules\Archive\Models\Document;
use App\Modules\Archive\Models\DocumentVersion;
use App\Modules\Archive\Services\DocumentFileSender;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Jalan keluar file arsip untuk pengguna arsip. Tidak ada URL publik ke disk privat.
 */
class DocumentFileController
{
    public function __construct(private DocumentFileSender $sender)
    {
    }

    public function current(Request $request, Document $document): Response
    {
        abort_unless($document->canBeSeenBy($request->user()), 404);

        $version = $document->currentVersion;
        abort_if($version === null, 404);

        return $this->sender->send($request, $document, $version);
    }

    public function version(Request $request, Document $document, DocumentVersion $version): Response
    {
        abort_unless($document->canBeSeenBy($request->user()), 404);
        abort_unless((int) $version->document_id === (int) $document->id, 404);

        return $this->sender->send($request, $document, $version);
    }
}
