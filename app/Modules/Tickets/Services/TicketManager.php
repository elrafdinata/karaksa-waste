<?php

namespace App\Modules\Tickets\Services;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Operations\Services\AttachmentUploader;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Modules\Tickets\Models\Ticket;
use App\Modules\Tickets\Models\TicketAttachment;
use App\Modules\Tickets\Models\TicketMessage;
use App\Modules\Tickets\Models\TicketStatusHistory;
use App\Support\CodeSequence;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Modules\Notifications\Services\Notifier;
use Throwable;

/**
 * Satu pintu untuk membuat tiket, membalas, menugaskan, dan mengubah status.
 * Setiap perubahan status dan penugasan masuk ke riwayat dan Log Audit.
 */
class TicketManager
{
    public function __construct(private CodeSequence $codes, private AuditLogger $audit, private AttachmentUploader $uploader, private Notifier $notifier)
    {
    }

    /** Pihak yang perlu tahu perkembangan tiket: pembuat dan PIC (tanpa pelaku). */
    private function participants(Ticket $ticket, User $actor): array
    {
        $ids = array_unique(array_filter([(int) $ticket->created_by, (int) $ticket->assigned_to]));
        $ids = array_values(array_diff($ids, [(int) $actor->id]));

        return $ids === [] ? [] : User::whereIn('id', $ids)->get()->all();
    }

    /** @param array<string, mixed> $data */
    public function create(User $actor, array $data): Ticket
    {
        $customer = null;
        $code = trim((string) ($data['member_code'] ?? ''));

        if ($code !== '') {
            $customer = Customer::where('member_code', strtoupper($code))->first();

            if (! $customer) {
                throw ValidationException::withMessages(['member_code' => __('Kode nasabah :code tidak ditemukan.', ['code' => $code])]);
            }
        }

        $reporter = trim((string) ($data['reporter_name'] ?? ''));

        if (! $customer && $reporter === '') {
            throw ValidationException::withMessages(['member_code' => __('Isi kode nasabah atau nama pelapor.')]);
        }

        $ticket = DB::transaction(function () use ($actor, $data, $customer, $reporter) {
            $ticket = Ticket::create([
                'ticket_code' => $this->codes->next('TKT', 6),
                'customer_id' => $customer?->id,
                'reporter_name' => $customer ? null : mb_substr($reporter, 0, 150),
                'category' => $data['category'],
                'module' => $data['module'],
                'subject' => trim($data['subject']),
                'description' => trim($data['description']),
                'status' => Ticket::NEW,
                'created_by' => $actor->id,
            ]);

            TicketStatusHistory::create([
                'ticket_id' => $ticket->id, 'from_status' => null, 'to_status' => Ticket::NEW, 'changed_by' => $actor->id,
            ]);

            $this->audit->record('ticket.created', 'tickets', [
                'actor' => $actor, 'entity_type' => 'ticket', 'entity_id' => $ticket->id,
                'after' => [
                    'ticket_code' => $ticket->ticket_code, 'category' => $ticket->category, 'module' => $ticket->module,
                    'subject' => $ticket->subject, 'customer' => $customer?->member_code, 'reporter' => $ticket->reporter_name,
                ],
            ]);

            return $ticket;
        });

        $this->notifier->toPermission('tickets.manage', 'tickets', __('Pengaduan baru :code', ['code' => $ticket->ticket_code]), [
            'body' => $ticket->subject, 'url' => route('tickets.show', $ticket->id, false), 'exclude' => $actor,
            'group_key' => 'ticket-new', 'source_type' => 'ticket', 'source_id' => $ticket->id,
        ]);

        return $ticket;
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return list<string> pesan galat per file yang gagal
     */
    public function attachFiles(Ticket $ticket, User $actor, array $files, ?TicketMessage $message = null): array
    {
        $failed = [];

        foreach ($files as $file) {
            try {
                $document = $this->uploader->upload($actor, $file, $ticket->ticket_code.' — '.$ticket->subject, 'TKT', 'Bukti pengaduan');

                TicketAttachment::create([
                    'ticket_id' => $ticket->id, 'message_id' => $message?->id,
                    'document_id' => $document->id, 'created_by' => $actor->id,
                ]);

                $this->audit->record('ticket.attachment_added', 'tickets', [
                    'actor' => $actor, 'entity_type' => 'ticket', 'entity_id' => $ticket->id,
                    'after' => ['document_code' => $document->document_code],
                ]);
            } catch (ValidationException $e) {
                $failed[] = $file->getClientOriginalName().': '.collect($e->errors())->flatten()->implode(' ');
            } catch (Throwable $e) {
                report($e);
                $failed[] = $file->getClientOriginalName().': '.__('File gagal disimpan. Coba lagi.');
            }
        }

        return $failed;
    }

    public function addMessage(Ticket $ticket, User $actor, string $text, bool $internal): TicketMessage
    {
        $message = DB::transaction(function () use ($ticket, $actor, $text, $internal) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($locked->isClosed()) {
                throw ValidationException::withMessages(['message' => __('Tiket sudah ditutup. Buka kembali dahulu untuk membalas.')]);
            }

            $message = TicketMessage::create([
                'ticket_id' => $locked->id, 'sender_id' => $actor->id, 'message' => trim($text), 'is_internal' => $internal,
            ]);

            $this->audit->record('ticket.message_added', 'tickets', [
                'actor' => $actor, 'entity_type' => 'ticket', 'entity_id' => $locked->id,
                'after' => ['ticket_code' => $locked->ticket_code, 'internal' => $internal, 'length' => mb_strlen($message->message)],
            ]);

            return $message;
        });

        if (! $internal) {
            $fresh = Ticket::find($ticket->id) ?? $ticket;
            $this->notifier->toUsers($this->participants($fresh, $actor), 'tickets', __('Balasan baru pada :code', ['code' => $fresh->ticket_code]), [
                'body' => $fresh->subject, 'url' => route('tickets.show', $fresh->id, false),
                'group_key' => 'ticket:'.$fresh->id, 'source_type' => 'ticket', 'source_id' => $fresh->id,
            ]);
        }

        return $message;
    }

    /** Ambil sendiri (belum ditugaskan) atau tugaskan ke orang lain (pengelola). Null melepas penugasan. */
    public function assign(Ticket $ticket, User $actor, ?int $assigneeId): void
    {
        $changed = false;

        DB::transaction(function () use ($ticket, $actor, $assigneeId, &$changed) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($locked->isClosed()) {
                throw ValidationException::withMessages(['assigned_to' => __('Tiket sudah ditutup.')]);
            }

            if ($assigneeId !== null) {
                $assignee = User::find($assigneeId);

                if (! $assignee || ! $assignee->hasPermission('tickets.edit')) {
                    throw ValidationException::withMessages(['assigned_to' => __('PIC harus petugas yang berhak menangani tiket.')]);
                }
            }

            $before = $locked->assigned_to;

            if ((int) $before === (int) $assigneeId) {
                return;
            }

            $locked->update(['assigned_to' => $assigneeId]);
            $changed = true;

            TicketStatusHistory::create([
                'ticket_id' => $locked->id, 'from_status' => $locked->status, 'to_status' => $locked->status,
                'assigned_to' => $assigneeId, 'changed_by' => $actor->id,
                'note' => $assigneeId ? __('Ditugaskan ke :name', ['name' => User::find($assigneeId)?->name]) : __('Penugasan dilepas'),
            ]);

            $this->audit->record('ticket.assigned', 'tickets', [
                'actor' => $actor, 'entity_type' => 'ticket', 'entity_id' => $locked->id,
                'before' => ['assigned_to' => $before], 'after' => ['assigned_to' => $assigneeId],
            ]);
        });

        if ($changed && $assigneeId !== null) {
            $fresh = Ticket::find($ticket->id) ?? $ticket;
            $this->notifier->toUsers(User::whereKey($assigneeId)->get(), 'tickets', __('Tiket :code ditugaskan kepadamu', ['code' => $fresh->ticket_code]), [
                'body' => $fresh->subject, 'url' => route('tickets.show', $fresh->id, false), 'exclude' => $actor,
                'source_type' => 'ticket', 'source_id' => $fresh->id,
            ]);
        }
    }

    public function changeStatus(Ticket $ticket, User $actor, string $to, ?string $note): void
    {
        DB::transaction(function () use ($ticket, $actor, $to, $note) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $from = $locked->status;
            $note = trim((string) $note);

            if (! in_array($to, Ticket::transitions()[$from] ?? [], true)) {
                throw ValidationException::withMessages(['status' => __('Status tidak bisa diubah dari :from ke :to.', [
                    'from' => Ticket::statusLabels()[$from] ?? $from, 'to' => Ticket::statusLabels()[$to] ?? $to,
                ])]);
            }

            $changes = ['status' => $to];

            if ($to === Ticket::IN_PROGRESS && $locked->assigned_to === null) {
                $changes['assigned_to'] = $actor->id;
            }

            if ($to === Ticket::DONE) {
                if ($note === '') {
                    throw ValidationException::withMessages(['note' => __('Hasil penyelesaian wajib diisi.')]);
                }
                $changes += ['resolution' => $note, 'closed_at' => now()];
            }

            if ($to === Ticket::REJECTED) {
                if ($note === '') {
                    throw ValidationException::withMessages(['note' => __('Alasan penolakan wajib diisi.')]);
                }
                $changes += ['reject_reason' => $note, 'closed_at' => now()];
            }

            $locked->update($changes);

            TicketStatusHistory::create([
                'ticket_id' => $locked->id, 'from_status' => $from, 'to_status' => $to,
                'assigned_to' => $locked->assigned_to, 'changed_by' => $actor->id, 'note' => $note === '' ? null : mb_substr($note, 0, 1000),
            ]);

            $this->audit->record('ticket.status_changed', 'tickets', [
                'actor' => $actor, 'entity_type' => 'ticket', 'entity_id' => $locked->id,
                'before' => ['status' => $from], 'after' => ['status' => $to, 'assigned_to' => $locked->assigned_to],
                'reason' => $note === '' ? null : $note,
            ]);
        });

        $fresh = Ticket::find($ticket->id) ?? $ticket;
        $this->notifier->toUsers($this->participants($fresh, $actor), 'tickets', __('Status :code: :status', ['code' => $fresh->ticket_code, 'status' => Ticket::statusLabels()[$to] ?? $to]), [
            'body' => $fresh->subject, 'url' => route('tickets.show', $fresh->id, false),
            'priority' => $to === Ticket::REJECTED ? 'warning' : 'info',
            'group_key' => 'ticket:'.$fresh->id, 'source_type' => 'ticket', 'source_id' => $fresh->id,
        ]);
    }

    public function reopen(Ticket $ticket, User $actor, string $reason): void
    {
        DB::transaction(function () use ($ticket, $actor, $reason) {
            $locked = Ticket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isClosed()) {
                throw ValidationException::withMessages(['reason' => __('Tiket ini belum ditutup.')]);
            }

            $from = $locked->status;
            $locked->update(['status' => Ticket::IN_PROGRESS, 'closed_at' => null, 'resolution' => null, 'reject_reason' => null]);

            TicketStatusHistory::create([
                'ticket_id' => $locked->id, 'from_status' => $from, 'to_status' => Ticket::IN_PROGRESS,
                'assigned_to' => $locked->assigned_to, 'changed_by' => $actor->id, 'note' => mb_substr(trim($reason), 0, 1000),
            ]);

            $this->audit->record('ticket.reopened', 'tickets', [
                'actor' => $actor, 'entity_type' => 'ticket', 'entity_id' => $locked->id,
                'before' => ['status' => $from], 'after' => ['status' => Ticket::IN_PROGRESS], 'reason' => trim($reason),
            ]);
        });
    }
}
