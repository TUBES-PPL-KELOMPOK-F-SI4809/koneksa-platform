<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse|JsonResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = $request->user();
        if ($user) {
            $user->claimSession($request->session()->getId());

            app(AuditLogService::class)->log(
                AuditLog::MODULE_AUTH,
                'auth.login',
                "Pengguna {$user->name} berhasil masuk ke sistem",
                $user,
                ['email' => $user->email]
            );
        }

        $home = in_array($user?->role, [User::ROLE_PEMDA, User::ROLE_ADMIN], true) ? '/pemda' : '/app';

        if ($user?->must_change_password) {
            $request->session()->flash('error', 'Ganti password sementara Anda sebelum melanjutkan.');
            $next = $home === '/pemda' ? '/pemda/akun' : '/app/akun';

            return $request->wantsJson()
                ? response()->json(['user' => ['role' => $user->role], 'next' => $next])
                : redirect($next);
        }

        if ($request->wantsJson()) {
            return response()->json(['user' => ['role' => $user?->role], 'next' => null]);
        }

        return redirect()->intended($home);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            app(AuditLogService::class)->log(
                AuditLog::MODULE_AUTH,
                'auth.logout',
                "Pengguna {$user->name} keluar dari sistem",
                $user
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
