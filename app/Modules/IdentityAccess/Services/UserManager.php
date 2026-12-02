<?php

namespace App\Modules\IdentityAccess\Services;

use App\Models\User;
use App\Modules\IdentityAccess\Models\Role;
use App\Modules\IdentityAccess\Rules\NotCommonPassword;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManager
{
    public function __construct(private AuditLogger $audit)
    {
    }

    /**
     * Role yang boleh diberikan oleh $actor.
     * Role berhak istimewa (Super Admin, Admin Operasional,
     * Bendahara) hanya boleh diberikan Super Admin (Spesifikasi 3.3 dan 3.4).
     *
     * @return Collection<int, Role>
     */
    public function assignableRoles(User $actor): Collection
    {
        $roles = Role::orderBy('id')->get();

        return $actor->hasRole('super_admin')
            ? $roles
            : $roles->reject(fn (Role $r) => in_array($r->code, Role::PRIVILEGED_CODES, true))->values();
    }

    /** Non-Super Admin tidak boleh mengelola akun yang memegang role berhak istimewa. */
    public function canManage(User $actor, User $target): bool
    {
        if ($actor->hasRole('super_admin')) {
            return true;
        }

        return $target->roles->pluck('code')->intersect(Role::PRIVILEGED_CODES)->isEmpty();
    }

    /** @param array{name:string,username:string,email:string,phone:?string,password:string,roles:array,primary_role_id:int|string} $data */
    public function create(User $actor, array $data): User
    {
        // Password sementara juga tidak boleh umum/lemah (Spesifikasi 3.5).
        (new NotCommonPassword($data['username'], $data['email']))->validate(
            'password',
            $data['password'],
            fn (string $message) => throw ValidationException::withMessages(['password' => $message]),
        );

        $roleIds = $this->resolveRoleIds($actor, $data['roles'], (int) $data['primary_role_id']);

        return DB::transaction(function () use ($actor, $data, $roleIds) {
            $user = new User();
            $user->fill([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
            ]);
            $user->status = 'active';
            $user->primary_role_id = (int) $data['primary_role_id'];
            $user->must_change_password = true;
            $user->save();

            $user->roles()->sync($roleIds);

            $this->audit->record('user.created', 'identity_access', [
                'actor' => $actor,
                'entity_type' => 'user',
                'entity_id' => $user->id,
                'after' => $this->snapshot($user->fresh(['roles', 'primaryRole'])),
            ]);

            return $user;
        });
    }

    /** @param array{name:string,email:string,phone:?string,roles:array,primary_role_id:int|string} $data */
    public function update(User $actor, User $target, array $data): User
    {
        $roleIds = $this->resolveRoleIds($actor, $data['roles'], (int) $data['primary_role_id']);

        $superAdminRoleId = Role::where('code', 'super_admin')->value('id');
        if (
            $superAdminRoleId
            && ! in_array($superAdminRoleId, $roleIds, true)
            && $this->isLastActiveSuperAdmin($target)
        ) {
            throw ValidationException::withMessages([
                'roles' => 'Super Admin aktif terakhir tidak boleh kehilangan role Super Admin.',
            ]);
        }

        return DB::transaction(function () use ($actor, $target, $data, $roleIds) {
            $target->load(['roles', 'primaryRole']);
            $before = $this->snapshot($target);

            $target->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);
            $target->primary_role_id = (int) $data['primary_role_id'];
            $target->save();
            $target->roles()->sync($roleIds);

            $this->audit->record('user.updated', 'identity_access', [
                'actor' => $actor,
                'entity_type' => 'user',
                'entity_id' => $target->id,
                'before' => $before,
                'after' => $this->snapshot($target->fresh(['roles', 'primaryRole'])),
            ]);

            return $target;
        });
    }

    public function setStatus(User $actor, User $target, string $status, ?string $reason): void
    {
        if ($status === 'inactive') {
            if ($actor->is($target)) {
                throw ValidationException::withMessages([
                    'status' => 'Kamu tidak dapat menonaktifkan akunmu sendiri.',
                ]);
            }

            if ($this->isLastActiveSuperAdmin($target)) {
                throw ValidationException::withMessages([
                    'status' => 'Super Admin aktif terakhir tidak boleh dinonaktifkan.',
                ]);
            }
        }

        if ($target->status === $status) {
            return;
        }

        DB::transaction(function () use ($actor, $target, $status, $reason) {
            $before = ['status' => $target->status];

            $target->status = $status;
            $target->save();

            if ($status === 'inactive') {
                // Akhiri semua sesi login akun ini.
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }

            $this->audit->record($status === 'inactive' ? 'user.deactivated' : 'user.activated', 'identity_access', [
                'actor' => $actor,
                'entity_type' => 'user',
                'entity_id' => $target->id,
                'before' => $before,
                'after' => ['status' => $status],
                'reason' => $reason,
            ]);
        });
    }

    public function isLastActiveSuperAdmin(User $user): bool
    {
        if (! $user->isActive() || ! $user->hasRole('super_admin')) {
            return false;
        }

        $activeSuperAdmins = User::where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('code', 'super_admin'))
            ->count();

        return $activeSuperAdmins <= 1;
    }

    /**
     * Pastikan semua role boleh diberikan actor dan role utama termasuk di dalamnya.
     *
     * @param  array<int, int|string>  $roleIds
     * @return list<int>
     */
    private function resolveRoleIds(User $actor, array $roleIds, int $primaryRoleId): array
    {
        $roleIds = array_values(array_unique(array_map('intval', $roleIds)));
        $allowed = $this->assignableRoles($actor)->pluck('id')->all();

        if ($roleIds === [] || array_diff($roleIds, $allowed) !== []) {
            throw ValidationException::withMessages([
                'roles' => 'Ada role yang tidak boleh kamu berikan.',
            ]);
        }

        if (! in_array($primaryRoleId, $roleIds, true)) {
            throw ValidationException::withMessages([
                'primary_role_id' => 'Role utama harus salah satu dari role yang dipilih.',
            ]);
        }

        return $roleIds;
    }

    /** Data aman untuk audit (tanpa password). */
    private function snapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'status' => $user->status,
            'roles' => $user->roles->pluck('code')->sort()->values()->all(),
            'primary_role' => $user->primaryRole?->code,
        ];
    }
}
