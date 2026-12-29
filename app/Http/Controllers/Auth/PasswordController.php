<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     * Memverifikasi password lama, melakukan hashing password baru,
     * serta mereset flag must_change_password (FR-02.2, BR-01).
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed', 'different:current_password'],
        ], [
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();
        $user->claimSession($request->session()->getId());

        app(AuditLogService::class)->log(
            AuditLog::MODULE_AUTH,
            'user.password_changed',
            "Pengguna {$user->name} memperbarui kata sandi akun",
            $user
        );

        return back()->with('status', 'password-updated');
    }
}
