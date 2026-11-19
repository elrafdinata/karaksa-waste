<?php

namespace App\Modules\IdentityAccess\Http\Controllers;

use App\Modules\IdentityAccess\Support\UserAgentSummary;
use App\Modules\SystemAdministration\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Daftar dan pengakhiran sesi login milik pengguna sendiri (Spesifikasi 3.6).
 * ID sesi asli tidak pernah dikirim ke browser; sesi dirujuk lewat hash-nya.
 */
class SessionController
{
    public function index(Request $request): View
    {
        $currentId = $request->session()->getId();

        $sessions = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($row) => [
                'ref' => hash('sha256', $row->id),
                'current' => $row->id === $currentId,
                'device' => UserAgentSummary::describe($row->user_agent),
                'ip' => $row->ip_address,
                'last_activity' => Carbon::createFromTimestamp($row->last_activity, config('app.timezone')),
            ]);

        return view('sessions.index', ['sessions' => $sessions]);
    }

    public function destroy(Request $request, string $ref, AuditLogger $audit): RedirectResponse
    {
        $row = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->get()
            ->first(fn ($r) => hash_equals(hash('sha256', $r->id), $ref));

        abort_if($row === null, 404);

        if ($row->id === $request->session()->getId()) {
            return redirect()->route('sessions.index')
                ->withErrors(['session' => 'Untuk mengakhiri sesi ini, gunakan tombol Keluar.']);
        }

        DB::table('sessions')->where('id', $row->id)->delete();

        $audit->record('auth.session_revoked', 'identity_access', [
            'entity_type' => 'user',
            'entity_id' => $request->user()->id,
            'after' => ['device' => UserAgentSummary::describe($row->user_agent), 'ip' => $row->ip_address],
        ]);

        return redirect()->route('sessions.index')->with('success', 'Sesi berhasil diakhiri.');
    }

    public function destroyOthers(Request $request, AuditLogger $audit): RedirectResponse
    {
        $count = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        if ($count > 0) {
            $audit->record('auth.sessions_revoked_all', 'identity_access', [
                'entity_type' => 'user',
                'entity_id' => $request->user()->id,
                'after' => ['count' => $count],
            ]);
        }

        return redirect()->route('sessions.index')->with(
            'success',
            $count > 0 ? "{$count} sesi lain berhasil diakhiri." : 'Tidak ada sesi lain yang aktif.'
        );
    }
}
