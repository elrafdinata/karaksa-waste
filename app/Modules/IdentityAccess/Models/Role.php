<?php

namespace App\Modules\IdentityAccess\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    /** Role berhak istimewa: hanya Super Admin yang boleh memberikan/mengelolanya (Spesifikasi 3.3 dan 3.4). */
    public const PRIVILEGED_CODES = ['super_admin', 'admin_operasional', 'bendahara'];

    protected $fillable = [
        'code',
        'name',
        'description',
        'requires_two_factor',
        'session_timeout_minutes',
    ];

    protected function casts(): array
    {
        return [
            'requires_two_factor' => 'boolean',
            'session_timeout_minutes' => 'integer',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles')->withTimestamps();
    }
}
