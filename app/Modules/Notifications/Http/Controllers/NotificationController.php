<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\IdentityAccess\Models\Role;
use App\Modules\Notifications\Models\NotificationDeliveryLog;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Notifications\Models\UserNotification;
use App\Modules\Notifications\Services\Notifier;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController
{
    public function __construct(private Notifier $notifier, private AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $category = (string) $request->query('category', '');
        $priority = (string) $request->query('priority', '');
        $state = (string) $request->query('state', '');

        $query = UserNotification::where('user_id', $request->user()->id)->visible();

        $category = array_key_exists($category, UserNotification::categoryLabels()) ? $category : '';
        $priority = array_key_exists($priority, UserNotification::priorityLabels()) ? $priority : '';

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($priority !== '') {
            $query->where('priority', $priority);
        }

        if ($state === 'unread') {
            $query->whereNull('read_at');
        } elseif ($state === 'read') {
            $query->whereNotNull('read_at');
        } else {
            $state = '';
        }

        return view('notifications.index', [
            'notifications' => $query->orderByDesc('id')->paginate(20)->withQueryString(),
            'unread' => UserNotification::unreadCountFor($request->user()->id),
            'category' => $category, 'priority' => $priority, 'state' => $state,
        ]);
    }

    /** Menandai dibaca lalu membuka tautan dalam aplikasinya. */
    public function open(Request $request, int $id): RedirectResponse
    {
        $notification = UserNotification::where('user_id', $request->user()->id)->whereKey($id)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return redirect($notification->safeUrl() ?? route('notifications.index'));
    }

    public function read(Request $request, int $id): RedirectResponse
    {
        UserNotification::where('user_id', $request->user()->id)->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $category = (string) $request->input('category', '');

        $query = UserNotification::where('user_id', $request->user()->id)->visible()->unread();

        if (array_key_exists($category, UserNotification::categoryLabels())) {
            $query->where('category', $category);
        }

        $query->update(['read_at' => now()]);

        return back()->with('success', __('Semua notifikasi ditandai sudah dibaca.'));
    }

    public function preferences(Request $request): View
    {
        $stored = NotificationPreference::where('user_id', $request->user()->id)->pluck('in_app', 'category');

        return view('notifications.preferences', ['stored' => $stored]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $enabled = (array) $request->input('categories', []);

        foreach (array_keys(UserNotification::categoryLabels()) as $category) {
            NotificationPreference::updateOrCreate(
                ['user_id' => $request->user()->id, 'category' => $category],
                ['in_app' => in_array($category, $enabled, true)],
            );
        }

        return redirect()->route('notifications.preferences')->with('success', __('Preferensi notifikasi disimpan.'));
    }

    public function broadcastForm(): View
    {
        return view('notifications.broadcast', ['roles' => Role::orderBy('name')->pluck('name', 'code')]);
    }

    public function broadcast(Request $request): RedirectResponse
    {
        $roles = Role::pluck('code')->all();

        $data = $request->validate([
            'target' => ['required', Rule::in(array_merge(['all'], $roles))],
            'priority' => ['required', Rule::in(array_keys(UserNotification::priorityLabels()))],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:500'],
        ], [
            'target.required' => __('Sasaran wajib dipilih.'),
            'priority.required' => __('Prioritas wajib dipilih.'),
            'title.required' => __('Judul wajib diisi.'),
        ]);

        $sent = $this->notifier->toRole($data['target'] === 'all' ? null : $data['target'], 'system', trim($data['title']), [
            'body' => $data['body'] ?? null, 'priority' => $data['priority'], 'exclude' => $request->user(),
        ]);

        $this->audit->record('notification.broadcast', 'notifications', [
            'actor' => $request->user(), 'entity_type' => 'notification',
            'after' => ['target' => $data['target'], 'priority' => $data['priority'], 'title' => trim($data['title']), 'delivered' => $sent],
        ]);

        return redirect()->route('notifications.logs')->with('success', __('Notifikasi dikirim ke :n pengguna.', ['n' => $sent]));
    }

    public function logs(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $category = (string) $request->query('category', '');

        $query = NotificationDeliveryLog::with('user')->orderByDesc('id');

        if (in_array($status, ['delivered', 'suppressed'], true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        if (array_key_exists($category, UserNotification::categoryLabels())) {
            $query->where('category', $category);
        } else {
            $category = '';
        }

        return view('notifications.logs', ['logs' => $query->paginate(30)->withQueryString(), 'status' => $status, 'category' => $category]);
    }
}
