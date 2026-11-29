<?php

namespace App\Modules\Archive\Services;

use App\Models\User;
use App\Modules\Archive\Models\Document;
use App\Modules\Archive\Models\DocumentAccessLog;
use App\Modules\Archive\Models\DocumentLink;
use App\Modules\Archive\Models\DocumentVersion;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Satu-satunya pintu untuk membuat dokumen, menambah versi, dan mengubah status arsip.
 * File disimpan di disk privat dengan nama acak. Versi lama tidak pernah ditimpa.
 */
class DocumentManager
{
    public function __construct(private CodeSequence $codes, private AuditLogger $audit)
    {
    }

    /** @param array{title: string, category_id: int, document_date: string, description?: ?string, access_scope: string} $data */
    public function create(User $actor, array $data, UploadedFile $file, ?string $note = null): Document
    {
        $meta = $this->inspect($file);
        $this->assertNotDuplicate($meta['checksum']);
        $key = $this->store($file, $meta['ext']);

        try {
            return DB::transaction(function () use ($actor, $data, $meta, $key, $note) {
                $document = Document::create([
                    'document_code' => $this->codes->next('DOC', 4),
                    'category_id' => $data['category_id'],
                    'title' => trim($data['title']),
                    'document_date' => $data['document_date'],
                    'description' => $this->clean($data['description'] ?? null),
                    'access_scope' => $data['access_scope'],
                    'uploaded_by' => $actor->id,
                ]);

                $version = $this->makeVersion($document, 1, $key, $meta, $actor, $note);
                $document->update(['current_version_id' => $version->id]);

                DocumentAccessLog::record($document, $version, $actor, DocumentAccessLog::ACTION_UPLOAD);

                $this->audit->record('archive.document.created', 'archive', [
                    'actor' => $actor, 'entity_type' => 'document', 'entity_id' => $document->id,
                    'after' => [
                        'document_code' => $document->document_code, 'title' => $document->title,
                        'category_id' => $document->category_id, 'access_scope' => $document->access_scope,
                        'file' => $meta['name'], 'size' => $meta['size'], 'checksum' => $meta['checksum'],
                    ],
                ]);

                return $document;
            });
        } catch (Throwable $e) {
            $this->discard($key);
            throw $e;
        }
    }

    public function addVersion(Document $document, User $actor, UploadedFile $file, ?string $note): DocumentVersion
    {
        $meta = $this->inspect($file);
        $this->assertNotDuplicate($meta['checksum']);
        $key = $this->store($file, $meta['ext']);

        try {
            return DB::transaction(function () use ($document, $actor, $meta, $key, $note) {
                $locked = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();

                if ($locked->isArchived()) {
                    throw ValidationException::withMessages(['file' => __('Dokumen yang diarsipkan tidak bisa diberi versi baru.')]);
                }

                $number = ((int) DocumentVersion::where('document_id', $locked->id)->max('version_number')) + 1;
                $version = $this->makeVersion($locked, $number, $key, $meta, $actor, $note);
                $locked->update(['current_version_id' => $version->id]);

                DocumentAccessLog::record($locked, $version, $actor, DocumentAccessLog::ACTION_NEW_VERSION);

                $this->audit->record('archive.document.version_added', 'archive', [
                    'actor' => $actor, 'entity_type' => 'document', 'entity_id' => $locked->id,
                    'after' => [
                        'document_code' => $locked->document_code, 'version' => $number,
                        'file' => $meta['name'], 'size' => $meta['size'], 'checksum' => $meta['checksum'],
                    ],
                    'reason' => $note,
                ]);

                return $version;
            });
        } catch (Throwable $e) {
            $this->discard($key);
            throw $e;
        }
    }

    /** @param array{title: string, category_id: int, document_date: string, description?: ?string, access_scope: string} $data */
    public function updateDetails(Document $document, User $actor, array $data): Document
    {
        return DB::transaction(function () use ($document, $actor, $data) {
            $locked = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();

            if ($locked->isArchived()) {
                throw ValidationException::withMessages(['title' => __('Dokumen yang diarsipkan tidak bisa diubah.')]);
            }

            $fields = ['title', 'category_id', 'document_date', 'description', 'access_scope'];
            $before = collect($locked->only($fields))->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v)->all();

            $locked->update([
                'title' => trim($data['title']),
                'category_id' => $data['category_id'],
                'document_date' => $data['document_date'],
                'description' => $this->clean($data['description'] ?? null),
                'access_scope' => $data['access_scope'],
            ]);

            $after = collect($locked->fresh()->only($fields))->map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v)->all();

            if ($before != $after) {
                $this->audit->record('archive.document.updated', 'archive', [
                    'actor' => $actor, 'entity_type' => 'document', 'entity_id' => $locked->id,
                    'before' => $before, 'after' => $after,
                ]);
            }

            return $locked;
        });
    }

    public function archive(Document $document, User $actor, string $reason): void
    {
        DB::transaction(function () use ($document, $actor, $reason) {
            $locked = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();

            if ($locked->isArchived()) {
                throw ValidationException::withMessages(['reason' => __('Dokumen sudah diarsipkan.')]);
            }

            $locked->update(['archived_at' => now(), 'archived_by' => $actor->id, 'archive_reason' => trim($reason)]);

            $this->audit->record('archive.document.archived', 'archive', [
                'actor' => $actor, 'entity_type' => 'document', 'entity_id' => $locked->id,
                'after' => ['document_code' => $locked->document_code], 'reason' => trim($reason),
            ]);
        });
    }

    public function restore(Document $document, User $actor): void
    {
        DB::transaction(function () use ($document, $actor) {
            $locked = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isArchived()) {
                throw ValidationException::withMessages(['reason' => __('Dokumen ini tidak sedang diarsipkan.')]);
            }

            $locked->update(['archived_at' => null, 'archived_by' => null, 'archive_reason' => null]);

            $this->audit->record('archive.document.restored', 'archive', [
                'actor' => $actor, 'entity_type' => 'document', 'entity_id' => $locked->id,
                'after' => ['document_code' => $locked->document_code],
            ]);
        });
    }

    public function addLink(Document $document, User $actor, string $type, string $code, ?string $note): DocumentLink
    {
        $target = DocumentLink::targets()[$type] ?? null;

        if (! $target) {
            throw ValidationException::withMessages(['link_type' => __('Jenis tautan tidak dikenal.')]);
        }

        if ($document->isArchived()) {
            throw ValidationException::withMessages(['link_code' => __('Dokumen yang diarsipkan tidak bisa diubah.')]);
        }

        $model = $target['model']::where($target['code'], strtoupper(trim($code)))->first();

        if (! $model) {
            throw ValidationException::withMessages(['link_code' => __('Kode :code tidak ditemukan.', ['code' => trim($code)])]);
        }

        if (DocumentLink::where('document_id', $document->id)->where('link_type', $type)->where('link_id', $model->id)->exists()) {
            throw ValidationException::withMessages(['link_code' => __('Dokumen ini sudah ditautkan ke data tersebut.')]);
        }

        $label = $model->{$target['code']};
        if ($target['name'] && $model->{$target['name']}) {
            $label .= ' — '.$model->{$target['name']};
        }

        $link = DocumentLink::create([
            'document_id' => $document->id, 'link_type' => $type, 'link_id' => $model->id,
            'link_label' => mb_substr($label, 0, 200), 'note' => $this->clean($note), 'created_by' => $actor->id,
        ]);

        $this->audit->record('archive.document.link_added', 'archive', [
            'actor' => $actor, 'entity_type' => 'document', 'entity_id' => $document->id,
            'after' => ['link_type' => $type, 'link' => $link->link_label],
        ]);

        return $link;
    }

    public function removeLink(Document $document, User $actor, DocumentLink $link): void
    {
        if ((int) $link->document_id !== (int) $document->id || $document->isArchived()) {
            throw ValidationException::withMessages(['link_code' => __('Tautan tidak bisa dilepas.')]);
        }

        $link->delete();

        $this->audit->record('archive.document.link_removed', 'archive', [
            'actor' => $actor, 'entity_type' => 'document', 'entity_id' => $document->id,
            'before' => ['link_type' => $link->link_type, 'link' => $link->link_label],
        ]);
    }

    public function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk(config('archive.disk'));
    }

    /** @return array{name: string, ext: string, mime: string, size: int, checksum: string} */
    private function inspect(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');

        if (in_array($mime, config('archive.blocked_mimes', []), true)) {
            throw ValidationException::withMessages(['file' => __('Jenis file ini tidak diizinkan.')]);
        }

        $allowed = config('archive.extensions', []);
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, $allowed, true)) {
            $ext = strtolower((string) $file->guessExtension());
        }
        if (! in_array($ext, $allowed, true)) {
            throw ValidationException::withMessages(['file' => __('Jenis file ini tidak diizinkan.')]);
        }

        $name = preg_replace('/[\x00-\x1F\x7F\\\\\/]+/u', '', (string) $file->getClientOriginalName()) ?: ('dokumen.'.$ext);

        return [
            'name' => mb_substr($name, 0, 255),
            'ext' => $ext,
            'mime' => mb_substr($mime, 0, 120),
            'size' => (int) $file->getSize(),
            'checksum' => hash_file('sha256', $path),
        ];
    }

    private function assertNotDuplicate(string $checksum): void
    {
        $existing = DocumentVersion::where('checksum', $checksum)->with('document')->first();

        if ($existing) {
            throw ValidationException::withMessages(['file' => __('File yang sama persis sudah ada di arsip (:code versi :v).', [
                'code' => $existing->document->document_code, 'v' => $existing->version_number,
            ])]);
        }
    }

    private function store(UploadedFile $file, string $ext): string
    {
        $key = 'documents/'.now()->format('Y/m').'/'.Str::uuid()->toString().'.'.$ext;

        $stored = $this->disk()->putFileAs(dirname($key), $file, basename($key));

        if ($stored === false) {
            throw ValidationException::withMessages(['file' => __('File gagal disimpan. Coba lagi.')]);
        }

        return $key;
    }

    private function discard(string $key): void
    {
        try {
            $this->disk()->delete($key);
        } catch (Throwable) {
            // Gagal membersihkan file yatim tidak boleh menutupi galat aslinya.
        }
    }

    /** @param array{name: string, ext: string, mime: string, size: int, checksum: string} $meta */
    private function makeVersion(Document $document, int $number, string $key, array $meta, User $actor, ?string $note): DocumentVersion
    {
        return DocumentVersion::create([
            'document_id' => $document->id,
            'version_number' => $number,
            'storage_key' => $key,
            'original_name' => $meta['name'],
            'mime_type' => $meta['mime'],
            'size' => $meta['size'],
            'checksum' => $meta['checksum'],
            'change_note' => $this->clean($note),
            'uploaded_by' => $actor->id,
        ]);
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
