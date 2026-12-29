<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;

class ProfileController extends Controller
{
    /**
     * Update the user's profile information.
     * Hanya field dasar tervalidasi yang diperbarui (FR-02.1).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        app(AuditLogService::class)->log(
            AuditLog::MODULE_USER,
            'user.profile_updated',
            "Pengguna {$user->name} memperbarui informasi profil akun",
            $user,
            ['updated_fields' => array_keys($request->validated())]
        );

        return back()->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        Gate::authorize('delete', $user);

        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        app(AuditLogService::class)->log(
            AuditLog::MODULE_USER,
            'user.account_deleted',
            "Pengguna {$user->name} menghapus akunnya sendiri",
            $user
        );

        Auth::logout();

        $user->revokeSessions();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
