<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class EvaluatorController extends Controller
{
    private const PREFERRED_EMAILS = [
        User::ROLE_ADMIN => 'admin@koneksa.id',
        User::ROLE_PEMDA => 'pemda@bandung.go.id',
        User::ROLE_UMKM => 'ahmad@kopiaroma.id',
        User::ROLE_MITRA => 'mitra@telkom.co.id',
    ];

    /**
     * Pindah role secara cepat pada mode evaluator pengembangan (non-production).
     */
    public function switchRole(Request $request): RedirectResponse
    {
        abort_unless((bool) config('app.evaluator') && ! app()->isProduction(), 404);

        $validated = $request->validate([
            'role' => [
                'required',
                'string',
                Rule::in(['guest', User::ROLE_UMKM, User::ROLE_MITRA, User::ROLE_PEMDA, User::ROLE_ADMIN]),
            ],
        ]);

        $targetRole = $validated['role'];

        if ($targetRole === 'guest') {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->route('landing');
        }

        $preferredEmail = self::PREFERRED_EMAILS[$targetRole] ?? '';

        $targetUser = User::query()
            ->where('role', $targetRole)
            ->where('account_status', User::STATUS_ENABLED)
            ->whereNull('deleted_at')
            ->orderByRaw('CASE WHEN email = ? THEN 0 ELSE 1 END', [$preferredEmail])
            ->orderBy('must_change_password')
            ->orderBy('id')
            ->first();

        if (! $targetUser) {
            return back()->withErrors([
                'evaluator' => "Akun aktif untuk role {$targetRole} tidak ditemukan. Jalankan db:seed terlebih dahulu.",
            ]);
        }

        Auth::guard('web')->login($targetUser);
        if ($request->hasSession()) {
            $request->session()->regenerate();
            $targetUser->claimSession($request->session()->getId());
        }

        return redirect(in_array($targetUser->role, ['pemda', 'admin'], true) ? '/pemda' : '/app');
    }
}
