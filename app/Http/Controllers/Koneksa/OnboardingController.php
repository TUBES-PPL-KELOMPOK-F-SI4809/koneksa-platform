<?php

namespace App\Http\Controllers\Koneksa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Koneksa\OrgProfileRequest;
use App\Models\BusinessCategory;
use App\Models\PartnerProfile;
use App\Models\User;
use App\Services\Koneksa\OrgService;
use App\Support\Org;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Wajib melengkapi profil organisasi sebelum fitur lain terbuka (alur referensi).
 */
class OnboardingController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        if (Org::of($request->user())) {
            return redirect('/app');
        }

        return Inertia::render('Onboarding', [
            'categories' => $request->user()->role === User::ROLE_UMKM
                ? BusinessCategory::query()->orderBy('name')->pluck('name')
                : PartnerProfile::ENTITY_CATEGORIES,
            'currentYear' => now()->year,
        ]);
    }

    public function store(OrgProfileRequest $request, OrgService $orgs): RedirectResponse
    {
        abort_if(Org::of($request->user()), 409, 'Profil organisasi sudah dibuat.');
        $orgs->upsertProfile($request->user(), $request->validated());

        return redirect('/app')->with('success', 'Profil tersimpan.');
    }
}
