<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    /**
     * Handle an incoming password reset link request.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        if (is_string($request->email)) {
            $request->merge(['email' => mb_strtolower(trim($request->email))]);
        }

        $request->validate([
            'email' => 'required|email',
        ]);

        $email = $request->string('email')->toString();
        $target = User::query()->where('email', $email)->first();

        // Jangan kirim tautan reset untuk akun nonaktif, namun tetap beri respons seragam agar status akun tidak bocor.
        if ($target && ! $target->isDisabled()) {
            Password::sendResetLink(['email' => $email]);
        }

        if ($request->wantsJson()) {
            return response()->json(['status' => 'sent']);
        }

        return back()->with('status', __(Password::RESET_LINK_SENT));
    }
}
