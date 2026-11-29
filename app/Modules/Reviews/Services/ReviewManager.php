<?php

namespace App\Modules\Reviews\Services;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Reviews\Models\ServiceReview;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewManager
{
    public function __construct(private AuditLogger $audit, private \App\Modules\Notifications\Services\Notifier $notifier)
    {
    }

    /**
     * Mencatat ulasan atas nama nasabah. Hanya nasabah yang punya riwayat layanan
     * (setidaknya satu intake terkonfirmasi) yang boleh diulas.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data): ServiceReview
    {
        $customer = Customer::where('member_code', strtoupper(trim((string) $data['member_code'])))->first();

        if (! $customer) {
            throw ValidationException::withMessages(['member_code' => __('Kode nasabah :code tidak ditemukan.', ['code' => trim((string) $data['member_code'])])]);
        }

        $confirmed = DB::table('waste_intakes')->where('customer_id', $customer->id)->where('status', 'confirmed');

        if (! (clone $confirmed)->exists()) {
            throw ValidationException::withMessages(['member_code' => __('Nasabah ini belum punya riwayat layanan, jadi belum bisa memberi ulasan.')]);
        }

        $intakeId = null;
        $intakeCode = trim((string) ($data['intake_code'] ?? ''));

        if ($intakeCode !== '') {
            $intake = (clone $confirmed)->where('intake_code', strtoupper($intakeCode))->first();

            if (! $intake) {
                throw ValidationException::withMessages(['intake_code' => __('Kode intake :code tidak ditemukan pada riwayat nasabah ini.', ['code' => $intakeCode])]);
            }

            $intakeId = (int) $intake->id;
        }

        $review = DB::transaction(function () use ($actor, $data, $customer, $intakeId) {
            if ($intakeId !== null && ServiceReview::where('related_intake_id', $intakeId)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['intake_code' => __('Intake ini sudah pernah diulas.')]);
            }

            $recent = ServiceReview::where('customer_id', $customer->id)
                ->where('service_category', $data['service_category'])
                ->where('created_at', '>=', now()->subDays(7))
                ->lockForUpdate()->exists();

            if ($recent) {
                throw ValidationException::withMessages(['service_category' => __('Nasabah ini sudah memberi ulasan untuk kategori ini dalam 7 hari terakhir.')]);
            }

            $comment = trim((string) ($data['comment'] ?? ''));

            $review = ServiceReview::create([
                'customer_id' => $customer->id,
                'service_category' => $data['service_category'],
                'rating' => (int) $data['rating'],
                'comment' => $comment === '' ? null : $comment,
                'related_intake_id' => $intakeId,
                'status' => ServiceReview::PUBLISHED,
                'created_by' => $actor->id,
            ]);

            $this->audit->record('review.created', 'reviews', [
                'actor' => $actor, 'entity_type' => 'service_review', 'entity_id' => $review->id,
                'after' => ['customer' => $customer->member_code, 'category' => $review->service_category, 'rating' => $review->rating, 'intake_id' => $intakeId],
            ]);

            return $review;
        });

        if ($review->rating <= 2) {
            $this->notifier->toPermission('reviews.manage', 'reviews', __('Ulasan rendah (:n bintang) perlu ditindaklanjuti', ['n' => $review->rating]), [
                'body' => $customer->member_code.' · '.$review->service_category, 'url' => route('reviews.index', [], false),
                'priority' => 'warning', 'exclude' => $actor, 'group_key' => 'review-low',
                'source_type' => 'review', 'source_id' => $review->id,
            ]);
        }

        return $review;
    }

    public function hide(ServiceReview $review, User $actor, string $reason): void
    {
        DB::transaction(function () use ($review, $actor, $reason) {
            $locked = ServiceReview::whereKey($review->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === ServiceReview::HIDDEN) {
                throw ValidationException::withMessages(['reason' => __('Ulasan sudah disembunyikan.')]);
            }

            $locked->update([
                'status' => ServiceReview::HIDDEN, 'hidden_reason' => trim($reason),
                'moderated_by' => $actor->id, 'moderated_at' => now(),
            ]);

            $this->audit->record('review.hidden', 'reviews', [
                'actor' => $actor, 'entity_type' => 'service_review', 'entity_id' => $locked->id,
                'before' => ['status' => ServiceReview::PUBLISHED], 'after' => ['status' => ServiceReview::HIDDEN], 'reason' => trim($reason),
            ]);
        });
    }

    public function restore(ServiceReview $review, User $actor): void
    {
        DB::transaction(function () use ($review, $actor) {
            $locked = ServiceReview::whereKey($review->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ServiceReview::HIDDEN) {
                throw ValidationException::withMessages(['reason' => __('Ulasan ini tidak sedang disembunyikan.')]);
            }

            $locked->update(['status' => ServiceReview::PUBLISHED, 'hidden_reason' => null, 'moderated_by' => $actor->id, 'moderated_at' => now()]);

            $this->audit->record('review.restored', 'reviews', [
                'actor' => $actor, 'entity_type' => 'service_review', 'entity_id' => $locked->id,
                'before' => ['status' => ServiceReview::HIDDEN], 'after' => ['status' => ServiceReview::PUBLISHED],
            ]);
        });
    }

    public function followUp(ServiceReview $review, User $actor, string $note): void
    {
        DB::transaction(function () use ($review, $actor, $note) {
            $locked = ServiceReview::whereKey($review->id)->lockForUpdate()->firstOrFail();

            $locked->update(['follow_up_note' => trim($note), 'followed_up_by' => $actor->id, 'followed_up_at' => now()]);

            $this->audit->record('review.followed_up', 'reviews', [
                'actor' => $actor, 'entity_type' => 'service_review', 'entity_id' => $locked->id,
                'after' => ['rating' => $locked->rating], 'reason' => trim($note),
            ]);
        });
    }
}
