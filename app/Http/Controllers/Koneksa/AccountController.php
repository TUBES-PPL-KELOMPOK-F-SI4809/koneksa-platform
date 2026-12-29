<?php

namespace App\Http\Controllers\Koneksa;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengaturan akun (FR-01.2, FR-02): nama, ganti password, dan sesi aktif.
 * Sesi dibaca dari tabel `sessions` (driver database).
 */
class AccountController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        $current = $request->session()->getId();
        $sessions = config('session.driver') === 'database'
            ? DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)
                ->orderByDesc('last_activity')->get()
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'token' => $s->id,
                    'current' => $s->id === $current,
                    'userAgent' => $s->user_agent,
                    'ipAddress' => $s->ip_address,
                    'createdAt' => date(DATE_ATOM, (int) $s->last_activity),
                    'updatedAt' => date(DATE_ATOM, (int) $s->last_activity),
                ])->values()
            : collect([[
                'id' => $current, 'token' => $current, 'current' => true,
                'userAgent' => $request->userAgent(), 'ipAddress' => $request->ip(),
                'createdAt' => now()->toIso8601String(), 'updatedAt' => now()->toIso8601String(),
            ]]);

        return Inertia::render('Account', [
            'dashboardHref' => in_array($user->role, ['pemda', 'admin'], true) ? '/pemda' : '/app',
            'sessions' => $sessions,
        ]);
    }

    public function revoke(Request $request, string $session): RedirectResponse
    {
        abort_if($session === $request->session()->getId(), 422, 'Gunakan tombol Keluar untuk sesi ini.');

        if (config('session.driver') === 'database') {
            $deleted = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $request->user()->id)
                ->where('id', $session)
                ->delete();

            if ($deleted > 0) {
                app(AuditLogService::class)->log(
                    AuditLog::MODULE_AUTH,
                    'auth.session_revoked',
                    "Pengguna {$request->user()->name} mencabut sesi perangkat lain",
                    $request->user()
                );
            }
        }

        return back();
    }

    public function revokeOthers(Request $request): RedirectResponse
    {
        if (config('session.driver') === 'database') {
            $deleted = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $request->user()->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();

            if ($deleted > 0) {
                app(AuditLogService::class)->log(
                    AuditLog::MODULE_AUTH,
                    'auth.sessions_revoked_others',
                    "Pengguna {$request->user()->name} mencabut seluruh sesi di perangkat lain",
                    $request->user()
                );
            }
        }

        return back();
    }
}
