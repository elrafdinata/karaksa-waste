<?php

namespace App\Modules\OrganicMaggot\Services;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\OrganicMaggot\Models\MaggotConversionRule;
use App\Modules\OrganicMaggot\Models\OrganicIntake;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Modules\WasteSorting\Models\WasteIntake;
use App\Support\CodeSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Intake organik (Spesifikasi 4.4, 5.2):
 * - dibuat otomatis saat intake dikonfirmasi (item bertujuan organik);
 * - Operator Maggot mengonfirmasi berat diterima; kredit = berat diterima x aturan konversi
 *   yang berlaku pada tanggal terima, hanya untuk sumber nasabah;
 * - koreksi lewat reversal dengan alasan; kredit tidak boleh membuat saldo negatif.
 */
class OrganicIntakeManager
{
    public function __construct(
        private CodeSequence $codes,
        private MaggotLedger $ledger,
        private AuditLogger $audit,
    ) {
    }

    /**
     * Dipanggil di dalam transaksi konfirmasi intake. Item intake sudah dimuat.
     *
     * @return list<string> kode intake organik yang dibuat
     */
    public function createForIntake(User $actor, WasteIntake $intake): array
    {
        $codes = [];

        foreach ($intake->items as $item) {
            if ($item->destination_module !== 'organik') {
                continue;
            }

            $organic = OrganicIntake::create([
                'organic_code' => $this->codes->next('ORG', 6),
                'customer_id' => $intake->source_type === 'customer' ? $intake->customer_id : null,
                'waste_intake_item_id' => $item->id,
                'status' => 'pending',
            ]);

            $this->audit->record('organic_intake.created', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'organic_intake',
                'entity_id' => $organic->id,
                'after' => $this->snapshot($organic, $intake->intake_code),
            ]);

            $codes[] = $organic->organic_code;
        }

        return $codes;
    }

    public function confirm(User $actor, OrganicIntake $organic, string|float $acceptedWeight): OrganicIntake
    {
        return DB::transaction(function () use ($actor, $organic, $acceptedWeight) {
            $organic = OrganicIntake::whereKey($organic->id)->lockForUpdate()->firstOrFail();

            if ($organic->status !== 'pending') {
                $this->fail(__('Hanya intake organik yang menunggu verifikasi yang dapat dikonfirmasi.'));
            }

            $organic->load('item.intake');
            $item = $organic->item;

            $acceptedMilli = $this->ledger->toMilli($acceptedWeight);

            if ($acceptedMilli <= 0) {
                $this->fail(__('Berat diterima harus lebih dari nol. Gunakan Tolak bila bahan tidak memenuhi kriteria.'));
            }

            if ($acceptedMilli > $this->ledger->toMilli($item->weight)) {
                $this->fail(__('Berat diterima tidak boleh melebihi berat yang ditimbang saat intake.'));
            }

            $before = $this->snapshot($organic);
            $rule = null;
            $credit = null;
            $entry = null;

            if ($organic->customer_id) {
                $customer = Customer::findOrFail($organic->customer_id);

                if ($customer->status !== 'active') {
                    $this->fail(__('Nasabah nonaktif. Aktifkan kembali sebelum mengonfirmasi intake organik.'));
                }

                $rule = $this->ruleFor((int) $item->waste_category_id, $item->intake->received_at->toDateString());

                if (! $rule) {
                    $this->fail(__('Aturan konversi belum diatur untuk tanggal terima intake ini, jadi kredit tidak dapat dibentuk. Batalkan intake lalu catat ulang setelah aturan konversi diatur.'));
                }

                $credit = number_format(round(($acceptedMilli / 1000) * (float) $rule->credit_per_unit, 3), 3, '.', '');

                if ($this->ledger->toMilli($credit) > 0) {
                    $entry = $this->ledger->post($customer, 'credit', 'in', $credit, $actor, 'organic_intake', $organic->id);
                }
            }

            $organic->fill([
                'accepted_weight' => $this->ledger->fromMilli($acceptedMilli),
                'conversion_rule_id' => $rule?->id,
                'credit_amount' => $credit,
                'status' => 'confirmed',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ])->save();

            $after = $this->snapshot($organic->refresh());
            $after['balance_after'] = $entry ? (string) $entry->balance_after : null;

            $this->audit->record('organic_intake.confirmed', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'organic_intake',
                'entity_id' => $organic->id,
                'before' => $before,
                'after' => array_filter($after, fn ($v) => $v !== null),
            ]);

            return $organic;
        });
    }

    public function reject(User $actor, OrganicIntake $organic, string $reason): OrganicIntake
    {
        return DB::transaction(function () use ($actor, $organic, $reason) {
            $organic = OrganicIntake::whereKey($organic->id)->lockForUpdate()->firstOrFail();

            if ($organic->status !== 'pending') {
                $this->fail(__('Hanya intake organik yang menunggu verifikasi yang dapat ditolak.'));
            }

            $before = $this->snapshot($organic);

            $organic->fill(['status' => 'rejected', 'cancel_reason' => $reason])->save();

            $this->audit->record('organic_intake.rejected', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'organic_intake',
                'entity_id' => $organic->id,
                'before' => $before,
                'after' => $this->snapshot($organic->refresh()),
                'reason' => $reason,
            ]);

            return $organic;
        });
    }

    /** Reversal intake organik yang sudah membentuk kredit. Ditolak bila kredit sudah terpakai. */
    public function reverse(User $actor, OrganicIntake $organic, string $reason): OrganicIntake
    {
        return DB::transaction(function () use ($actor, $organic, $reason) {
            $organic = OrganicIntake::whereKey($organic->id)->lockForUpdate()->firstOrFail();

            if ($organic->status !== 'confirmed' || $organic->credit_amount === null || (float) $organic->credit_amount <= 0) {
                $this->fail(__('Hanya intake organik terkonfirmasi yang membentuk kredit yang dapat di-reversal.'));
            }

            $customer = Customer::whereKey($organic->customer_id)->lockForUpdate()->firstOrFail();

            if ($this->ledger->toMilli($this->ledger->balance($customer)) < $this->ledger->toMilli($organic->credit_amount)) {
                $this->fail(__('Saldo maggot nasabah tidak cukup untuk reversal ini. Kreditnya mungkin sudah ditebus.'));
            }

            $before = $this->snapshot($organic);

            $entry = $this->ledger->post($customer, 'reversal', 'out', $organic->credit_amount, $actor, 'organic_intake', $organic->id, $reason);

            $organic->fill(['status' => 'reversed', 'cancel_reason' => $reason])->save();

            $after = $this->snapshot($organic->refresh());
            $after['balance_after'] = (string) $entry->balance_after;

            $this->audit->record('organic_intake.reversed', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'organic_intake',
                'entity_id' => $organic->id,
                'before' => $before,
                'after' => $after,
                'reason' => $reason,
            ]);

            return $organic;
        });
    }

    /**
     * Dipanggil di dalam transaksi pembatalan intake. Intake organik yang sudah membentuk kredit
     * harus di-reversal dulu; yang masih menunggu (atau terkonfirmasi tanpa kredit) ikut dibatalkan.
     */
    public function cancelForIntake(User $actor, WasteIntake $intake, string $reason): void
    {
        $itemIds = $intake->items()->pluck('id');

        $rows = OrganicIntake::whereIn('waste_intake_item_id', $itemIds)->lockForUpdate()->get();

        if ($rows->contains(fn (OrganicIntake $o) => $o->status === 'confirmed' && $o->credit_amount !== null && (float) $o->credit_amount > 0)) {
            $this->fail(__('Intake ini punya intake organik yang sudah menambah kredit maggot nasabah. Lakukan reversal intake organik terlebih dahulu sebelum membatalkan intake.'), 'intake');
        }

        foreach ($rows->whereIn('status', ['pending', 'confirmed']) as $organic) {
            $before = $this->snapshot($organic);

            $organic->fill(['status' => 'cancelled', 'cancel_reason' => $reason])->save();

            $this->audit->record('organic_intake.cancelled', 'maggot', [
                'actor' => $actor,
                'entity_type' => 'organic_intake',
                'entity_id' => $organic->id,
                'before' => $before,
                'after' => $this->snapshot($organic->refresh()),
                'reason' => $reason,
            ]);
        }
    }

    /** Aturan konversi disetujui yang berlaku pada tanggal tertentu, atau null bila belum diatur. */
    public function ruleFor(int $categoryId, string $date): ?MaggotConversionRule
    {
        return MaggotConversionRule::where('waste_category_id', $categoryId)
            ->where('status', 'approved')
            ->whereDate('effective_from', '<=', $date)
            ->where(function ($query) use ($date) {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date);
            })
            ->orderByDesc('effective_from')
            ->first();
    }

    /** @return array<string, mixed> */
    private function snapshot(OrganicIntake $organic, ?string $intakeCode = null): array
    {
        return array_filter([
            'organic_code' => $organic->organic_code,
            'intake_code' => $intakeCode,
            'customer_id' => $organic->customer_id ? (int) $organic->customer_id : null,
            'waste_intake_item_id' => (int) $organic->waste_intake_item_id,
            'accepted_weight' => $organic->accepted_weight !== null ? (string) $organic->accepted_weight : null,
            'credit_amount' => $organic->credit_amount !== null ? (string) $organic->credit_amount : null,
            'status' => $organic->status,
        ], fn ($v) => $v !== null);
    }

    private function fail(string $message, string $key = 'organic'): never
    {
        throw ValidationException::withMessages([$key => [$message]]);
    }
}
