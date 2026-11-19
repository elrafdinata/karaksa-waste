<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Modules\IdentityAccess\Models\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

// Sengaja TIDAK memasukkan status, primary_role_id, dan role ke $fillable:
// kolom sensitif itu hanya boleh diubah lewat service khusus yang memeriksa kewenangan.
#[Fillable(['name', 'username', 'email', 'phone', 'password', 'locale', 'theme'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** Cache kode izin selama satu request agar tidak query berulang. */
    private ?array $permissionCodeCache = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_enabled' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withTimestamps();
    }

    public function primaryRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'primary_role_id');
    }

    public function hasRole(string $code): bool
    {
        return $this->roles->contains('code', $code);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Gabungan kode izin dari semua role pengguna (Spesifikasi 3.2).
     *
     * @return list<string>
     */
    public function permissionCodes(): array
    {
        return $this->permissionCodeCache ??= DB::table('permissions')
            ->join('role_permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->join('user_roles', 'user_roles.role_id', '=', 'role_permissions.role_id')
            ->where('user_roles.user_id', $this->getKey())
            ->distinct()
            ->pluck('permissions.code')
            ->all();
    }

    /**
     * Batas tidak aktif (menit). Jika punya banyak role, pakai yang paling ketat
     * (Spesifikasi 3.6). Tanpa role, pakai 30 menit.
     */
    public function sessionTimeoutMinutes(): int
    {
        return (int) ($this->roles->min('session_timeout_minutes') ?? 30);
    }

    /** Akun tidak aktif tidak memiliki izin apa pun (Spesifikasi 3.4). */
    public function hasPermission(string $code): bool
    {
        return $this->isActive() && in_array($code, $this->permissionCodes(), true);
    }
}
