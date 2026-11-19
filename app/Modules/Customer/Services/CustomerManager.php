<?php

namespace App\Modules\Customer\Services;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\SystemAdministration\Services\AuditLogger;
use App\Support\CodeSequence;
use Illuminate\Support\Facades\DB;

class CustomerManager
{
    public function __construct(
        private CodeSequence $codes,
        private AuditLogger $audit,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function create(User $actor, array $data): Customer
    {
        return DB::transaction(function () use ($actor, $data) {
            $customer = Customer::create([
                'member_code' => $this->codes->next('NSB', 4),
                'customer_category_id' => $data['customer_category_id'],
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => 'active',
                'joined_at' => $data['joined_at'],
                'created_by' => $actor->id,
            ]);

            $this->audit->record('customer.created', 'customers', [
                'actor' => $actor,
                'entity_type' => 'customer',
                'entity_id' => $customer->id,
                'after' => $this->snapshot($customer->refresh()),
            ]);

            return $customer;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(User $actor, Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($actor, $customer, $data) {
            $before = $this->snapshot($customer);

            $customer->fill([
                'customer_category_id' => $data['customer_category_id'],
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'joined_at' => $data['joined_at'],
            ])->save();

            $after = $this->snapshot($customer->refresh());

            if ($before != $after) {
                $this->audit->record('customer.updated', 'customers', [
                    'actor' => $actor,
                    'entity_type' => 'customer',
                    'entity_id' => $customer->id,
                    'before' => $before,
                    'after' => $after,
                ]);
            }

            return $customer;
        });
    }

    /** Nasabah tidak dihapus; hanya dinonaktifkan dengan alasan (riwayat tetap utuh). */
    public function setStatus(User $actor, Customer $customer, string $status, ?string $reason): void
    {
        if ($customer->status === $status) {
            return;
        }

        DB::transaction(function () use ($actor, $customer, $status, $reason) {
            $before = ['status' => $customer->status];

            $customer->status = $status;
            $customer->save();

            $this->audit->record(
                $status === 'inactive' ? 'customer.deactivated' : 'customer.activated',
                'customers',
                [
                    'actor' => $actor,
                    'entity_type' => 'customer',
                    'entity_id' => $customer->id,
                    'before' => $before,
                    'after' => ['status' => $status],
                    'reason' => $reason,
                ]
            );
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(Customer $customer): array
    {
        return [
            'member_code' => $customer->member_code,
            'customer_category_id' => (int) $customer->customer_category_id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'address' => $customer->address,
            'status' => $customer->status,
            'joined_at' => $customer->joined_at?->toDateString(),
        ];
    }
}
