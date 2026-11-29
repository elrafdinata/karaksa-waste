<?php

namespace App\Modules\Help\Services;

use App\Models\User;
use App\Modules\Help\Models\HelpArticle;
use App\Modules\Help\Models\HelpArticleStep;
use App\Modules\Help\Models\HelpTutorialProgress;
use App\Modules\Operations\Services\AttachmentUploader;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HelpManager
{
    public function __construct(private AuditLogger $audit, private AttachmentUploader $uploader)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{title?: ?string, body?: ?string, document_id?: mixed, remove_image?: mixed, image?: ?UploadedFile}>  $steps
     */
    public function save(User $actor, array $data, array $steps, ?HelpArticle $article = null): HelpArticle
    {
        $rows = $this->prepareSteps($actor, $steps);

        return DB::transaction(function () use ($actor, $data, $rows, $article) {
            $fields = [
                'category_id' => $data['category_id'],
                'type' => $data['type'],
                'title' => trim($data['title']),
                'summary' => $this->clean($data['summary'] ?? null),
                'body' => $this->clean($data['body'] ?? null),
                'audience' => $data['audience'],
                'video_url' => $this->clean($data['video_url'] ?? null),
                'status' => $data['status'],
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'updated_by' => $actor->id,
            ];

            if ($article) {
                $locked = HelpArticle::whereKey($article->id)->lockForUpdate()->firstOrFail();
                $before = $this->snapshot($locked);
                $locked->update($fields);
                $action = 'help.article.updated';
            } else {
                $locked = HelpArticle::create($fields + ['created_by' => $actor->id]);
                $before = null;
                $action = 'help.article.created';
            }

            $locked->steps()->delete();
            foreach ($rows as $i => $row) {
                HelpArticleStep::create($row + ['article_id' => $locked->id, 'position' => $i + 1]);
            }

            $after = $this->snapshot($locked->fresh());

            if ($before === null || $before != $after) {
                $this->audit->record($action, 'help', [
                    'actor' => $actor, 'entity_type' => 'help_article', 'entity_id' => $locked->id,
                    'before' => $before, 'after' => $after,
                ]);
            }

            return $locked;
        });
    }

    public function setStatus(HelpArticle $article, User $actor, string $status): void
    {
        DB::transaction(function () use ($article, $actor, $status) {
            $locked = HelpArticle::whereKey($article->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === $status) {
                return;
            }

            $before = $locked->status;
            $locked->update(['status' => $status, 'updated_by' => $actor->id]);

            $this->audit->record('help.article.status_changed', 'help', [
                'actor' => $actor, 'entity_type' => 'help_article', 'entity_id' => $locked->id,
                'before' => ['status' => $before], 'after' => ['status' => $status, 'title' => $locked->title],
            ]);
        });
    }

    public function markTour(User $user, string $status): void
    {
        HelpTutorialProgress::updateOrCreate(
            ['user_id' => $user->id, 'tutorial_key' => HelpArticle::TOUR],
            ['status' => $status],
        );

        session(['help_tour' => 'done']);
    }

    /**
     * Gambar langkah diunggah lebih dulu (disimpan sebagai dokumen arsip). Baris kosong dibuang.
     *
     * @param  list<array<string, mixed>>  $steps
     * @return list<array{title: string, body: string, document_id: ?int}>
     */
    private function prepareSteps(User $actor, array $steps): array
    {
        $rows = [];

        foreach (array_values($steps) as $i => $step) {
            $title = trim((string) ($step['title'] ?? ''));
            $body = trim((string) ($step['body'] ?? ''));
            $image = $step['image'] ?? null;
            $documentId = ! empty($step['document_id']) && empty($step['remove_image']) ? (int) $step['document_id'] : null;

            if ($title === '' && $body === '' && ! $image && ! $documentId) {
                continue;
            }

            if ($title === '' || $body === '') {
                throw ValidationException::withMessages(["steps.$i.title" => __('Setiap langkah butuh judul dan isi.')]);
            }

            if ($image instanceof UploadedFile) {
                try {
                    $documentId = $this->uploader->upload($actor, $image, __('Pusat bantuan').': '.$title, 'HLP', 'Pusat bantuan')->id;
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(["steps.$i.image" => __('Langkah :n: :msg', ['n' => $i + 1, 'msg' => collect($e->errors())->flatten()->implode(' ')])]);
                }
            }

            $rows[] = ['title' => mb_substr($title, 0, 200), 'body' => $body, 'document_id' => $documentId];
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function snapshot(HelpArticle $a): array
    {
        return [
            'title' => $a->title, 'category_id' => $a->category_id, 'type' => $a->type, 'audience' => $a->audience,
            'status' => $a->status, 'sort_order' => $a->sort_order, 'video_url' => $a->video_url,
            'summary' => $a->summary, 'body_length' => mb_strlen((string) $a->body), 'steps' => $a->steps()->count(),
        ];
    }

    private function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
