<?php

namespace App\Http\Controllers\Koneksa;

use App\Http\Controllers\Controller;
use App\Services\Koneksa\Directory;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman publik: landing, direktori UMKM (FR-10) dan profil publik UMKM (FR-11).
 */
class PublicController extends Controller
{
    public function __construct(private readonly Directory $directory) {}

    public function landing(): Response
    {
        $featured = collect($this->directory->search(['page' => 1])['items'])
            ->filter(fn ($u) => count($u['openNeedTypes']) > 0)
            ->take(3)
            ->values();

        return Inertia::render('Landing', [
            'stats' => $this->directory->publicStats(),
            'featured' => $featured,
        ]);
    }

    public function directory(Request $request): Response
    {
        return Inertia::render('Public/Directory', [
            'facets' => $this->directory->facets(),
            'result' => $this->directory->search($request->only(['q', 'category', 'city', 'verified', 'needType', 'page'])),
        ]);
    }

    public function profile(string $slug): Response
    {
        return Inertia::render('Public/UmkmProfile', [
            'org' => $this->directory->publicProfile($slug),
        ]);
    }
}
