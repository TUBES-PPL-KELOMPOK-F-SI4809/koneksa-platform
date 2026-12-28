<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return $this->handleUnauthenticated($request);
        }

        if ($user->account_status !== User::STATUS_ENABLED || $user->trashed()) {
            return $this->handleDisabledAccount($request);
        }

        // Akun wajib ganti password (mis. petugas Pemda baru) belum boleh mengakses fitur operasional (ERD 1.1, FR-03.2).
        if ($user->must_change_password) {
            abort(Response::HTTP_FORBIDDEN, 'Ganti password Anda terlebih dahulu melalui Pengaturan Akun sebelum mengakses fitur ini.');
        }

        if ($roles === []) {
            return $next($request);
        }

        if (! in_array($user->role, $this->normalizeRoles($roles), true)) {
            abort(Response::HTTP_FORBIDDEN, 'Akses ditolak: role Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }

    private function expectsJsonOrApi(Request $request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    private function handleUnauthenticated(Request $request): Response
    {
        if ($this->expectsJsonOrApi($request)) {
            abort(Response::HTTP_UNAUTHORIZED, 'Unauthenticated.');
        }

        return redirect()->guest(route('login'));
    }

    private function handleDisabledAccount(Request $request): Response
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($this->expectsJsonOrApi($request)) {
            abort(Response::HTTP_FORBIDDEN, 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.');
        }

        return redirect()->route('login')->withErrors([
            'email' => 'Akun Anda telah dinonaktifkan. Silakan hubungi administrator.',
        ]);
    }

    /**
     * Normalisasi variadic roles (mendukung koma, pipe, atau multi-arg).
     *
     * @param  array<int, string>  $roles
     * @return array<int, string>
     */
    private function normalizeRoles(array $roles): array
    {
        $allowedRoles = [];

        foreach ($roles as $roleParam) {
            $parts = preg_split('/[|,]/', $roleParam) ?: [];
            foreach ($parts as $part) {
                $trimmed = trim($part);
                if ($trimmed !== '') {
                    $allowedRoles[] = $trimmed;
                }
            }
        }

        return $allowedRoles;
    }
}
