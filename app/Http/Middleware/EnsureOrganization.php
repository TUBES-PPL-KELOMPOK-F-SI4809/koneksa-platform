<?php

namespace App\Http\Middleware;

use App\Support\Org;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Area /app hanya terbuka setelah UMKM/Mitra melengkapi profil organisasi (onboarding).
 */
class EnsureOrganization
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Org::of($request->user())) {
            return redirect('/onboarding');
        }

        return $next($request);
    }
}
