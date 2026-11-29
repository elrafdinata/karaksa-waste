<?php

namespace App\Modules\Notifications\Services;

use App\Models\User;
use App\Modules\Notifications\Models\NotificationDeliveryLog;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Notifications\Models\UserNotification;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Pintu tunggal notifikasi dalam aplikasi. Gagal mengirim notifikasi tidak boleh
 * menggagalkan proses bisnis, jadi semua galat ditangkap dan dicatat saja.
 *
 * Opsi: body, url (jalur relatif), priority (info|warning|critical), group_key,
 * source_type, source_id, exclude (User|int|null), available_at, expires_at.
 */
class Notifier
{
    /** @param iterable<User> $users */
    public function toUsers(iterable $users, string $category, string $title, array $options = []): int
    {
        try {
            return $this->deliver(collect($users), $category, $title, $options);
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    /** Semua pengguna yang memiliki izin tertentu (mis. tickets.manage). */
    public function toPermission(string $permission, string $category, string $title, array $options = []): int
    {
        try {
            $users = User::orderBy('id')->get()->filter(fn (User $u) => $this->active($u) && $u->hasPermission($permission));

            return $this->deliver($users, $category, $title, $options);
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    /** Semua pengguna dengan role tertentu; null berarti semua pengguna aktif. */
    public function toRole(?string $roleCode, string $category, string $title, array $options = []): int
    {
        try {
            $users = User::orderBy('id')->get()->filter(function (User $u) use ($roleCode) {
                return $this->active($u) && ($roleCode === null || $u->roles()->where('code', $roleCode)->exists());
            });

            return $this->deliver($users, $category, $title, $options);
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    /** Tarik kembali notifikasi yang belum dibaca untuk suatu peristiwa (mis. pengumuman ditarik). */
    public function retract(string $sourceType, int $sourceId): int
    {
        try {
            return UserNotification::where('source_type', $sourceType)->where('source_id', $sourceId)->whereNull('read_at')->delete();
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    /** @param Collection<int, User> $users */
    private function deliver(Collection $users, string $category, string $title, array $options): int
    {
        $priority = in_array($options['priority'] ?? null, [UserNotification::INFO, UserNotification::WARNING, UserNotification::CRITICAL], true)
            ? $options['priority'] : UserNotification::INFO;

        $exclude = $options['exclude'] ?? null;
        $excludeId = $exclude instanceof User ? $exclude->id : ($exclude !== null ? (int) $exclude : null);

        $users = $users->filter(fn (User $u) => $u->id !== $excludeId)->unique('id');
        $muted = NotificationPreference::whereIn('user_id', $users->pluck('id'))->where('category', $category)->where('in_app', false)->pluck('user_id')->all();

        $sent = 0;

        foreach ($users as $user) {
            // Notifikasi kritis selalu sampai, apa pun preferensinya.
            if ($priority !== UserNotification::CRITICAL && in_array($user->id, $muted, true)) {
                $this->log($user->id, null, $category, $priority, $title, 'suppressed');

                continue;
            }

            $notification = $this->store($user, $category, $priority, $title, $options);
            $this->log($user->id, $notification->id, $category, $priority, $title, 'delivered');
            $sent++;
        }

        return $sent;
    }

    private function store(User $user, string $category, string $priority, string $title, array $options): UserNotification
    {
        $values = [
            'category' => $category,
            'priority' => $priority,
            'title' => mb_substr($title, 0, 200),
            'body' => isset($options['body']) ? mb_substr((string) $options['body'], 0, 500) : null,
            'url' => isset($options['url']) ? mb_substr((string) $options['url'], 0, 300) : null,
            'source_type' => $options['source_type'] ?? null,
            'source_id' => $options['source_id'] ?? null,
        ];

        $groupKey = isset($options['group_key']) ? mb_substr((string) $options['group_key'], 0, 80) : null;

        if ($groupKey !== null) {
            $existing = UserNotification::where('user_id', $user->id)->where('group_key', $groupKey)->whereNull('read_at')->latest('id')->first();

            if ($existing) {
                $existing->update($values + ['count' => $existing->count + 1, 'available_at' => $this->at($options['available_at'] ?? null)]);
                $existing->forceFill(['created_at' => now()])->save();

                return $existing;
            }
        }

        return UserNotification::create($values + [
            'user_id' => $user->id,
            'group_key' => $groupKey,
            'count' => 1,
            'available_at' => $this->at($options['available_at'] ?? null),
            'expires_at' => $options['expires_at'] ?? null,
        ]);
    }

    private function at(mixed $value): CarbonInterface
    {
        return $value instanceof CarbonInterface ? $value : now();
    }

    private function log(int $userId, ?int $notificationId, string $category, string $priority, string $title, string $status): void
    {
        NotificationDeliveryLog::create([
            'user_id' => $userId, 'notification_id' => $notificationId, 'category' => $category,
            'priority' => $priority, 'channel' => 'in_app', 'status' => $status, 'title' => mb_substr($title, 0, 200),
        ]);
    }

    /** Akun yang dinonaktifkan tidak menerima notifikasi (bila kolom is_active ada). */
    private function active(User $user): bool
    {
        return ($user->is_active ?? true) !== false;
    }
}
