<?php

namespace App\Http\Middleware;

use App\Services\Koneksa\OrgService;
use App\Support\Org;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $org = Org::of($user);
        $orgSummary = $org ? Org::summary($org) : null;

        return [
            ...parent::share($request),
            'auth' => [
                'me' => $user ? [
                    'id' => (string) $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'emailVerified' => $user->hasVerifiedEmail(),
                    'role' => $user->role,
                    'accountStatus' => $user->account_status,
                    'mustChangePassword' => (bool) $user->must_change_password,
                    'org' => $orgSummary,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
                'actionError' => fn () => $request->session()->get('actionError'),
                'result' => fn () => $request->session()->get('result'),
            ],
            'unreadNotifications' => fn () => $user?->unreadNotifications()->count() ?? 0,
            // Badge navigasi AppShell (proposal masuk & tugas kemitraan) untuk UMKM/Mitra.
            'navBadges' => fn () => $org ? app(OrgService::class)->badges($org) : null,
            // Mode evaluator (pindah peran cepat) hanya di luar production.
            'evaluator' => [
                'enabled' => (bool) config('app.evaluator') && ! app()->isProduction(),
                'current_role' => $user?->role ?? 'guest',
                'current_user_name' => $user?->name,
                'current_user_email' => $user?->email,
            ],
        ];
    }
}
