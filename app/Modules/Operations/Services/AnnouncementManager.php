<?php

namespace App\Modules\Operations\Services;

use App\Models\User;
use App\Modules\Archive\Models\Document;
use App\Modules\Operations\Models\Announcement;
use App\Modules\Operations\Models\AnnouncementAttachment;
use App\Modules\Operations\Models\AnnouncementRead;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;
use App\Modules\Notifications\Services\Notifier;

class AnnouncementManager
{
    public function __construct(private AuditLogger $audit, private AttachmentUploader $uploader, private Notifier $notifier)
    {
    }

    /** Beri tahu petugas bahwa pengumuman terbit; tampil di lonceng mulai jadwal terbitnya. */
    private function announce(Announcement $a, User $actor): void
    {
        if ($a->status !== Announcement::STATUS_PUBLISHED || $a->target_scope === 'customers') {
            return;
        }

        $priority = ['mendesak' => 'critical', 'penting' => 'warning'][$a->priority] ?? 'info';

        $this->notifier->toPermission('announcements.view', 'announcements', $a->title, [
            'url' => route('announcements.show', $a->id, false), 'priority' => $priority, 'exclude' => $actor,
            'available_at' => $a->publish_at, 'expires_at' => $a->expires_at,
            'source_type' => 'announcement', 'source_id' => $a->id,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function create(User $actor, array $data, bool $publish): Announcement
    {
        $created = DB::transaction(function () use ($actor, $data, $publish) {
            $announcement = Announcement::create($this->fields($data, $publish) + ['created_by' => $actor->id]);

            $this->audit->record($publish ? 'announcement.published' : 'announcement.created', 'operations', [
                'actor' => $actor, 'entity_type' => 'announcement', 'entity_id' => $announcement->id,
                'after' => $this->snapshot($announcement),
            ]);

            return $announcement;
        });

        $this->announce($created, $actor);

        return $created;
    }

    /** @param array<string, mixed> $data */
    public function update(Announcement $announcement, User $actor, array $data, bool $publish): Announcement
    {
        $wasDraftBefore = $announcement->status === Announcement::STATUS_DRAFT;

        $updated = DB::transaction(function () use ($announcement, $actor, $data, $publish) {
            $locked = Announcement::whereKey($announcement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === Announcement::STATUS_WITHDRAWN) {
                throw ValidationException::withMessages(['title' => __('Pengumuman yang ditarik tidak bisa diubah. Terbitkan kembali dahulu.')]);
            }

            $before = $this->snapshot($locked);
            $wasDraft = $locked->status === Announcement::STATUS_DRAFT;

            // Pengumuman yang sudah terbit tetap terbit; draf terbit hanya bila tombol Terbitkan dipakai.
            $locked->update($this->fields($data, $publish || ! $wasDraft, $locked));

            $after = $this->snapshot($locked->fresh());

            if ($before != $after) {
                $this->audit->record($wasDraft && $publish ? 'announcement.published' : 'announcement.updated', 'operations', [
                    'actor' => $actor, 'entity_type' => 'announcement', 'entity_id' => $locked->id,
                    'before' => $before, 'after' => $after,
                ]);
            }

            return $locked;
        });

        if ($wasDraftBefore && $publish) {
            $this->announce($updated, $actor);
        }

        return $updated;
    }

    public function withdraw(Announcement $announcement, User $actor, string $reason): void
    {
        DB::transaction(function () use ($announcement, $actor, $reason) {
            $locked = Announcement::whereKey($announcement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Announcement::STATUS_PUBLISHED) {
                throw ValidationException::withMessages(['reason' => __('Hanya pengumuman yang sudah terbit yang bisa ditarik.')]);
            }

            $locked->update([
                'status' => Announcement::STATUS_WITHDRAWN, 'withdrawn_at' => now(),
                'withdrawn_by' => $actor->id, 'withdraw_reason' => trim($reason),
            ]);

            $this->audit->record('announcement.withdrawn', 'operations', [
                'actor' => $actor, 'entity_type' => 'announcement', 'entity_id' => $locked->id,
                'after' => ['title' => $locked->title], 'reason' => trim($reason),
            ]);
        });

        $this->notifier->retract('announcement', (int) $announcement->id);
    }

    public function republish(Announcement $announcement, User $actor): void
    {
        DB::transaction(function () use ($announcement, $actor) {
            $locked = Announcement::whereKey($announcement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== Announcement::STATUS_WITHDRAWN) {
                throw ValidationException::withMessages(['reason' => __('Pengumuman ini tidak sedang ditarik.')]);
            }

            $locked->update([
                'status' => Announcement::STATUS_PUBLISHED, 'withdrawn_at' => null, 'withdrawn_by' => null, 'withdraw_reason' => null,
                'publish_at' => ($locked->publish_at && $locked->publish_at->isFuture()) ? $locked->publish_at : now(),
            ]);

            $this->audit->record('announcement.republished', 'operations', [
                'actor' => $actor, 'entity_type' => 'announcement', 'entity_id' => $locked->id,
                'after' => ['title' => $locked->title],
            ]);
        });

        $this->announce(Announcement::findOrFail($announcement->id), $actor);
    }

    public function markRead(Announcement $announcement, User $user): void
    {
        AnnouncementRead::firstOrCreate(
            ['announcement_id' => $announcement->id, 'user_id' => $user->id],
            ['read_at' => now()],
        );
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return list<string>
     */
    public function attachFiles(Announcement $announcement, User $actor, array $files): array
    {
        $failed = [];

        foreach ($files as $file) {
            try {
                $document = $this->uploader->upload($actor, $file, __('Pengumuman').': '.$announcement->title, 'LNN', 'Lainnya');
                $this->link($announcement, $actor, $document);
            } catch (ValidationException $e) {
                $failed[] = $file->getClientOriginalName().': '.collect($e->errors())->flatten()->implode(' ');
            } catch (Throwable $e) {
                report($e);
                $failed[] = $file->getClientOriginalName().': '.__('File gagal disimpan. Coba lagi.');
            }
        }

        return $failed;
    }

    public function detach(Announcement $announcement, User $actor, AnnouncementAttachment $attachment): void
    {
        if ((int) $attachment->announcement_id !== (int) $announcement->id) {
            throw ValidationException::withMessages(['files' => __('Lampiran tidak ditemukan.')]);
        }

        $code = $attachment->document?->document_code;
        $attachment->delete();

        $this->audit->record('announcement.attachment_removed', 'operations', [
            'actor' => $actor, 'entity_type' => 'announcement', 'entity_id' => $announcement->id,
            'before' => ['document_code' => $code],
        ]);
    }

    private function link(Announcement $announcement, User $actor, Document $document): void
    {
        AnnouncementAttachment::create(['announcement_id' => $announcement->id, 'document_id' => $document->id, 'created_by' => $actor->id]);

        $this->audit->record('announcement.attachment_added', 'operations', [
            'actor' => $actor, 'entity_type' => 'announcement', 'entity_id' => $announcement->id,
            'after' => ['document_code' => $document->document_code],
        ]);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function fields(array $data, bool $published, ?Announcement $existing = null): array
    {
        $publishAt = ! empty($data['publish_at']) ? Carbon::parse($data['publish_at']) : null;
        $expiresAt = ! empty($data['expires_at']) ? Carbon::parse($data['expires_at']) : null;

        if ($published) {
            // Terbit tanpa jadwal berarti tayang sekarang; yang sudah punya waktu terbit tidak digeser.
            $publishAt ??= ($existing?->status === Announcement::STATUS_PUBLISHED ? $existing->publish_at : null) ?? now();
        }

        $scope = $data['target_scope'];

        return [
            'category_id' => $data['category_id'],
            'title' => trim($data['title']),
            'body' => trim($data['body']),
            'target_scope' => $scope,
            'customer_category_id' => $scope === 'customers' && ! empty($data['customer_category_id']) ? (int) $data['customer_category_id'] : null,
            'priority' => $data['priority'],
            'status' => $published ? Announcement::STATUS_PUBLISHED : Announcement::STATUS_DRAFT,
            'publish_at' => $publishAt,
            'expires_at' => $expiresAt,
        ];
    }

    /** @return array<string, mixed> */
    private function snapshot(Announcement $a): array
    {
        return [
            'title' => $a->title, 'category_id' => $a->category_id, 'target_scope' => $a->target_scope,
            'customer_category_id' => $a->customer_category_id, 'priority' => $a->priority, 'status' => $a->status,
            'publish_at' => $a->publish_at?->format('Y-m-d H:i'), 'expires_at' => $a->expires_at?->format('Y-m-d H:i'),
            'body_length' => mb_strlen((string) $a->body),
        ];
    }
}
