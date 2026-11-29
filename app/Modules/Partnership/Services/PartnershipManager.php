<?php

namespace App\Modules\Partnership\Services;

use App\Models\User;
use App\Modules\Partnership\Models\Partner;
use App\Modules\Partnership\Models\PartnerSupport;
use App\Modules\Partnership\Models\Partnership;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kemitraan (Spesifikasi 4.8):
 * - dukungan uang masuk buku kas lewat tombol "Catat ke kas" di modul Keuangan (bukan otomatis);
 * - barang tidak menjadi kas dan menunggu modul Inventaris; jasa hanya nilai estimasi;
 * - dukungan tidak dihapus; koreksi lewat pembatalan beralasan, dan dukungan yang sudah masuk kas
 *   baru dapat dibatalkan setelah transaksi kasnya di-reversal.
 */
class PartnershipManager
{
    public function __construct(
        private CodeSequence $codes,
        private AuditLogger $audit,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function savePartner(User $actor, ?Partner $partner, array $data): Partner
    {
        return DB::transaction(function () use ($actor, $partner, $data) {
            $before = $partner ? $this->partnerSnapshot($partner) : null;

            if ($partner) {
                $partner->fill($data)->save();
            } else {
                $partner = Partner::create($data + [
                    'partner_code' => $this->codes->next('MTR', 4),
                    'created_by' => $actor->id,
                ]);
            }

            $this->audit->record($before ? 'partner.updated' : 'partner.created', 'partnership', [
                'actor' => $actor,
                'entity_type' => 'partner',
                'entity_id' => $partner->id,
                'before' => $before,
                'after' => $this->partnerSnapshot($partner->refresh()),
            ]);

            return $partner;
        });
    }

    /** @param array<string, mixed> $data */
    public function savePartnership(User $actor, ?Partnership $partnership, array $data): Partnership
    {
        return DB::transaction(function () use ($actor, $partnership, $data) {
            if ($partnership) {
                $before = $this->partnershipSnapshot($partnership);
                $partnership->fill($data)->save();
            } else {
                $partner = Partner::findOrFail($data['partner_id']);

                if (! $partner->isActive()) {
                    $this->fail(__('Mitra nonaktif tidak dapat dibuatkan perjanjian baru.'));
                }

                $before = null;
                $partnership = Partnership::create($data + [
                    'partnership_code' => $this->codes->next('KMT', 4),
                    'created_by' => $actor->id,
                ]);
            }

            $this->audit->record($before ? 'partnership.updated' : 'partnership.created', 'partnership', [
                'actor' => $actor,
                'entity_type' => 'partnership',
                'entity_id' => $partnership->id,
                'before' => $before,
                'after' => $this->partnershipSnapshot($partnership->refresh()),
            ]);

            return $partnership;
        });
    }

    /** @param array<string, mixed> $data */
    public function recordSupport(User $actor, Partnership $partnership, array $data, string $key): PartnerSupport
    {
        if ($existing = PartnerSupport::where('idempotency_key', $key)->first()) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($actor, $partnership, $data, $key) {
                $partnership = Partnership::whereKey($partnership->id)->lockForUpdate()->firstOrFail();

                if ($partnership->status !== 'active') {
                    $this->fail(__('Dukungan hanya dapat dicatat pada perjanjian yang berjalan.'));
                }

                if ($partnership->start_date->gt($data['received_on'])) {
                    $this->fail(__('Tanggal diterima tidak boleh sebelum tanggal mulai perjanjian.'));
                }

                if ($partnership->end_date && $partnership->end_date->lt($data['received_on'])) {
                    $this->fail(__('Tanggal diterima melewati tanggal berakhir perjanjian.'));
                }

                $support = PartnerSupport::create([
                    'support_code' => $this->codes->next('DUK', 6),
                    'partnership_id' => $partnership->id,
                    'kind' => $data['kind'],
                    'module' => ($data['module'] ?? null) ?: $partnership->module,
                    'description' => $data['description'],
                    'quantity' => $data['kind'] === 'goods' ? $data['quantity'] : null,
                    'unit' => $data['kind'] === 'goods' ? $data['unit'] : null,
                    'amount' => $data['amount'] ?? null,
                    'received_on' => $data['received_on'],
                    'purpose' => $data['purpose'] ?? null,
                    'item_condition' => $data['kind'] === 'goods' ? ($data['item_condition'] ?? null) : null,
                    'evidence_note' => $data['evidence_note'] ?? null,
                    'status' => 'recorded',
                    'idempotency_key' => $key,
                    'created_by' => $actor->id,
                ]);

                $this->audit->record('partner_support.created', 'partnership', [
                    'actor' => $actor,
                    'entity_type' => 'partner_support',
                    'entity_id' => $support->id,
                    'after' => $this->supportSnapshot($support->refresh()),
                ]);

                return $support;
            });
        } catch (UniqueConstraintViolationException) {
            return PartnerSupport::where('idempotency_key', $key)->firstOrFail();
        }
    }

    public function cancelSupport(User $actor, PartnerSupport $support, string $reason): PartnerSupport
    {
        return DB::transaction(function () use ($actor, $support, $reason) {
            $support = PartnerSupport::whereKey($support->id)->lockForUpdate()->firstOrFail();

            if ($support->status !== 'recorded') {
                $this->fail(__('Hanya dukungan yang tercatat yang dapat dibatalkan.'));
            }

            if ($support->cash_transaction_id !== null) {
                $this->fail(__('Dukungan ini sudah dicatat ke kas. Reversal transaksi kasnya dahulu di menu Keuangan.'));
            }

            if (DB::table('partner_goods_receipts')->where('support_id', $support->id)->where('status', 'recorded')->exists()) {
                $this->fail(__('Dukungan ini sudah diterima ke stok. Batalkan penerimaannya dahulu di menu Inventaris.'));
            }

            $before = $this->supportSnapshot($support);

            $support->fill(['status' => 'cancelled', 'cancel_reason' => $reason])->save();

            $this->audit->record('partner_support.cancelled', 'partnership', [
                'actor' => $actor,
                'entity_type' => 'partner_support',
                'entity_id' => $support->id,
                'before' => $before,
                'after' => $this->supportSnapshot($support->refresh()),
                'reason' => $reason,
            ]);

            return $support;
        });
    }

    /** @return array<string, mixed> */
    private function partnerSnapshot(Partner $p): array
    {
        return ['partner_code' => $p->partner_code, 'name' => $p->name, 'type' => $p->type, 'pic_name' => $p->pic_name, 'status' => $p->status];
    }

    /** @return array<string, mixed> */
    private function partnershipSnapshot(Partnership $p): array
    {
        return [
            'partnership_code' => $p->partnership_code,
            'partner_id' => (int) $p->partner_id,
            'module' => $p->module,
            'support_type' => $p->support_type,
            'agreement_number' => $p->agreement_number,
            'start_date' => $p->start_date?->toDateString(),
            'end_date' => $p->end_date?->toDateString(),
            'status' => $p->status,
        ];
    }

    /** @return array<string, mixed> */
    private function supportSnapshot(PartnerSupport $s): array
    {
        return array_filter([
            'support_code' => $s->support_code,
            'partnership_id' => (int) $s->partnership_id,
            'kind' => $s->kind,
            'module' => $s->module,
            'description' => $s->description,
            'quantity' => $s->quantity !== null ? (string) $s->quantity : null,
            'amount' => $s->amount !== null ? (string) $s->amount : null,
            'status' => $s->status,
        ], fn ($v) => $v !== null);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['partnership' => [$message]]);
    }
}
