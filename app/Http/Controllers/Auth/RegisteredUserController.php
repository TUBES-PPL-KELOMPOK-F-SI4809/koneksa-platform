<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'defaultRole' => request('peran') === 'mitra' ? 'mitra' : 'umkm',
        ]);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse|JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'password' => Hash::make($request->password),
        ]);

        // FR-01.1: registrasi publik tidak memakai OTP email terpisah, sementara policy memeriksa hasVerifiedEmail().
        $user->markEmailAsVerified();

        event(new Registered($user));

        Auth::login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
            $user->claimSession($request->session()->getId());
        }

        app(AuditLogService::class)->log(
            AuditLog::MODULE_AUTH,
            'user.registered',
            "Pengguna {$user->name} mendaftar sebagai peran {$user->role}",
            $user,
            ['email' => $user->email, 'role' => $user->role],
            $user
        );

        return $request->wantsJson()
            ? response()->json(['user' => ['role' => $user->role], 'next' => '/onboarding'])
            : redirect('/onboarding');
    }
}
