<?php

namespace App\Modules\SystemAdministration\Services;

use App\Models\User;
use App\Modules\SystemAdministration\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /**
     * Catat satu kejadian penting.
     *
     * Opsi yang dikenali: actor (User|null), entity_type, entity_id,
     * before (array), after (array), reason (string).
     * JANGAN pernah memasukkan password, token, atau OTP ke before/after.
     */
    public function record(string $action, string $module, array $options = []): AuditLog
    {
        /** @var User|null $actor */
        $actor = array_key_exists('actor', $options) ? $options['actor'] : Auth::user();

        return AuditLog::create([
            'actor_id' => $actor?->id,
            'actor_role_snapshot' => $actor
                ? $actor->roles()->pluck('code')->implode(',')
                : null,
            'action' => $action,
            'module' => $module,
            'entity_type' => $options['entity_type'] ?? null,
            'entity_id' => isset($options['entity_id']) ? (string) $options['entity_id'] : null,
            'before_data' => $options['before'] ?? null,
            'after_data' => $options['after'] ?? null,
            'reason' => $options['reason'] ?? null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
