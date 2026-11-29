<?php

namespace App\Modules\Operations\Services;

use App\Models\User;
use App\Modules\Archive\Models\Document;
use App\Modules\Archive\Models\DocumentLink;
use App\Modules\Operations\Models\OperationalLog;
use App\Modules\Operations\Models\OperationalLogAttachment;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class OperationalLogManager
{
    public function __construct(private CodeSequence $codes, private AuditLogger $audit, private AttachmentUploader $uploader)
    {
    }

    /** @param array<string, mixed> $data */
    public function create(User $actor, array $data): OperationalLog
    {
        $ref = $this->resolveRef($data['ref_type'] ?? null, $data['ref_code'] ?? null);

        return DB::transaction(function () use ($actor, $data, $ref) {
            $log = OperationalLog::create($this->fields($data) + $ref + [
                'activity_code' => $this->codes->next('LOG', 6),
                'created_by' => $actor->id,
            ]);

            $this->audit->record('oplog.created', 'operations', [
                'actor' => $actor, 'entity_type' => 'operational_log', 'entity_id' => $log->id,
                'after' => $this->snapshot($log),
            ]);

            return $log;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(OperationalLog $log, User $actor, array $data): OperationalLog
    {
        $ref = $this->resolveRef($data['ref_type'] ?? null, $data['ref_code'] ?? null);

        return DB::transaction(function () use ($log, $actor, $data, $ref) {
            $locked = OperationalLog::whereKey($log->id)->lockForUpdate()->firstOrFail();
            $before = $this->snapshot($locked);

            $locked->update($this->fields($data) + $ref);

            $after = $this->snapshot($locked->fresh());

            if ($before != $after) {
                $this->audit->record('oplog.updated', 'operations', [
                    'actor' => $actor, 'entity_type' => 'operational_log', 'entity_id' => $locked->id,
                    'before' => $before, 'after' => $after,
                ]);
            }

            return $locked;
        });
    }

    /**
     * Unggah lampiran satu per satu. Satu file gagal tidak membatalkan yang lain.
     *
     * @param  list<UploadedFile>  $files
     * @return list<string> pesan galat per file yang gagal
     */
    public function attachFiles(OperationalLog $log, User $actor, array $files): array
    {
        $failed = [];

        foreach ($files as $file) {
            try {
                $document = $this->uploader->upload($actor, $file, $log->activity_code.' — '.$log->activity, 'OPS', 'Operasional dan SOP');
                $this->link($log, $actor, $document);
            } catch (ValidationException $e) {
                $failed[] = $file->getClientOriginalName().': '.collect($e->errors())->flatten()->implode(' ');
            } catch (Throwable $e) {
                report($e);
                $failed[] = $file->getClientOriginalName().': '.__('File gagal disimpan. Coba lagi.');
            }
        }

        return $failed;
    }

    public function attachExisting(OperationalLog $log, User $actor, string $code): void
    {
        $document = Document::where('document_code', strtoupper(trim($code)))->first();

        if (! $document || ! $document->canBeSeenBy($actor) || $document->isArchived()) {
            throw ValidationException::withMessages(['document_code' => __('Kode :code tidak ditemukan.', ['code' => trim($code)])]);
        }

        if (OperationalLogAttachment::where('log_id', $log->id)->where('document_id', $document->id)->exists()) {
            throw ValidationException::withMessages(['document_code' => __('Dokumen ini sudah dilampirkan.')]);
        }

        $this->link($log, $actor, $document);
    }

    public function detach(OperationalLog $log, User $actor, OperationalLogAttachment $attachment): void
    {
        if ((int) $attachment->log_id !== (int) $log->id) {
            throw ValidationException::withMessages(['document_code' => __('Lampiran tidak ditemukan.')]);
        }

        $code = $attachment->document?->document_code;
        $attachment->delete();

        $this->audit->record('oplog.attachment_removed', 'operations', [
            'actor' => $actor, 'entity_type' => 'operational_log', 'entity_id' => $log->id,
            'before' => ['document_code' => $code],
        ]);
    }

    private function link(OperationalLog $log, User $actor, Document $document): void
    {
        OperationalLogAttachment::create(['log_id' => $log->id, 'document_id' => $document->id, 'created_by' => $actor->id]);

        $this->audit->record('oplog.attachment_added', 'operations', [
            'actor' => $actor, 'entity_type' => 'operational_log', 'entity_id' => $log->id,
            'after' => ['document_code' => $document->document_code],
        ]);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function fields(array $data): array
    {
        $clean = fn ($v) => ($v = trim((string) $v)) === '' ? null : $v;

        return [
            'module' => $data['module'],
            'activity_at' => $data['activity_at'],
            'activity' => trim($data['activity']),
            'pic_id' => $data['pic_id'],
            'description' => trim($data['description']),
            'result' => $clean($data['result'] ?? null),
            'issues' => $clean($data['issues'] ?? null),
            'status' => $data['status'],
        ];
    }

    /** @return array{ref_type: ?string, ref_id: ?int, ref_label: ?string} */
    private function resolveRef(?string $type, ?string $code): array
    {
        $none = ['ref_type' => null, 'ref_id' => null, 'ref_label' => null];

        if (! $type || ! trim((string) $code)) {
            return $none;
        }

        $target = DocumentLink::targets()[$type] ?? null;
        if (! $target) {
            throw ValidationException::withMessages(['ref_type' => __('Jenis tautan tidak dikenal.')]);
        }

        $model = $target['model']::where($target['code'], strtoupper(trim($code)))->first();
        if (! $model) {
            throw ValidationException::withMessages(['ref_code' => __('Kode :code tidak ditemukan.', ['code' => trim($code)])]);
        }

        $label = $model->{$target['code']};
        if ($target['name'] && $model->{$target['name']}) {
            $label .= ' — '.$model->{$target['name']};
        }

        return ['ref_type' => $type, 'ref_id' => $model->id, 'ref_label' => mb_substr($label, 0, 200)];
    }

    /** @return array<string, mixed> */
    private function snapshot(OperationalLog $log): array
    {
        return [
            'activity_code' => $log->activity_code, 'module' => $log->module,
            'activity_at' => $log->activity_at?->format('Y-m-d H:i'), 'activity' => $log->activity,
            'pic_id' => $log->pic_id, 'description' => $log->description, 'result' => $log->result,
            'issues' => $log->issues, 'status' => $log->status, 'ref' => $log->ref_label,
        ];
    }
}
