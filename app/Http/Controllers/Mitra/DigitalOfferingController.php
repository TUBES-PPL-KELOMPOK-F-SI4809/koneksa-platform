<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Http\Requests\DigitalOffering\SaveDigitalOfferingRequest;
use App\Models\DigitalOffering;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DigitalOfferingController extends Controller
{
    /**
     * Tampilkan daftar penawaran solusi digital dan pendampingan milik Mitra Industri (FR-18.1).
     */
    public function index(Request $request): Response
    {
        Gate::authorize('manage', DigitalOffering::class);

        $partnerProfile = $request->user()
            ->partnerProfile()
            ->with('cooperationTypes:id,name')
            ->first();

        $status = in_array($request->input('status'), ['all', 'published', 'draft', 'archived'], true)
            ? (string) $request->input('status')
            : 'all';
        $search = trim((string) $request->input('search', ''));

        $baseQuery = DigitalOffering::query()
            ->where('partner_profile_id', $partnerProfile?->id ?? 0);

        $offerings = (clone $baseQuery)
            ->withCount('collaborationProposals')
            ->when($status === 'published', fn (Builder $q): Builder => $q->whereNotNull('published_at')->whereNull('archived_at'))
            ->when($status === 'draft', fn (Builder $q): Builder => $q->whereNull('published_at')->whereNull('archived_at'))
            ->when($status === 'archived', fn (Builder $q): Builder => $q->whereNotNull('archived_at'))
            ->when($search !== '', fn (Builder $q): Builder => $q->where(function (Builder $inner) use ($search): void {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (DigitalOffering $offering): array {
                $state = $offering->statusKey();

                return [
                    'id' => $offering->id,
                    'title' => $offering->title,
                    'description' => $offering->description,
                    'status' => $state,
                    'status_label' => match ($state) {
                        'published' => 'Dipublikasikan',
                        'draft' => 'Draft',
                        default => 'Diarsipkan',
                    },
                    'status_tone' => match ($state) {
                        'published' => 'success',
                        'draft' => 'warning',
                        default => 'neutral',
                    },
                    'published_at' => $offering->published_at?->toIso8601String(),
                    'published_at_human' => $offering->published_at?->translatedFormat('d M Y') ?? $offering->published_at?->format('d M Y'),
                    'archived_at' => $offering->archived_at?->toIso8601String(),
                    'proposals_count' => (int) ($offering->collaboration_proposals_count ?? 0),
                    'updated_at_human' => $offering->updated_at?->diffForHumans(),
                ];
            });

        $counts = [
            'total' => (clone $baseQuery)->count(),
            'published' => (clone $baseQuery)->whereNotNull('published_at')->whereNull('archived_at')->count(),
            'draft' => (clone $baseQuery)->whereNull('published_at')->whereNull('archived_at')->count(),
            'archived' => (clone $baseQuery)->whereNotNull('archived_at')->count(),
        ];

        return Inertia::render('Mitra/Offerings/Index', [
            'offerings' => $offerings,
            'counts' => $counts,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'hasPartnerProfile' => $partnerProfile !== null,
            'partnerProfile' => $partnerProfile ? [
                'id' => $partnerProfile->id,
                'organization_name' => $partnerProfile->organization_name,
                'industry' => $partnerProfile->industry,
                'cooperation_types' => $partnerProfile->cooperationTypes->map->only(['id', 'name'])->values()->all(),
            ] : null,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Publikasikan atau simpan draft penawaran solusi digital baru milik Mitra (FR-18.1).
     */
    public function store(SaveDigitalOfferingRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $publishNow = $request->boolean('publish_now', true);

        $offering = $request->user()->partnerProfile->digitalOfferings()->create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'published_at' => $publishNow ? now() : null,
        ]);

        $message = $publishNow
            ? 'Penawaran solusi digital berhasil dipublikasikan ke katalog UMKM.'
            : 'Penawaran solusi digital berhasil disimpan sebagai draft.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'offering' => $offering,
            ], 201);
        }

        return to_route('mitra.offerings.index')->with('status', $message);
    }

    /**
     * Perbarui rincian penawaran solusi digital milik Mitra (FR-18.1).
     */
    public function update(SaveDigitalOfferingRequest $request, DigitalOffering $digitalOffering): RedirectResponse|JsonResponse
    {
        if ($digitalOffering->isArchived()) {
            $error = 'Penawaran yang sudah diarsipkan tidak dapat diubah.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $error], 422);
            }

            return back()->withErrors(['offering' => $error]);
        }

        $validated = $request->validated();
        $payload = [
            'title' => $validated['title'],
            'description' => $validated['description'],
        ];

        if ($request->has('publish_now')) {
            $payload['published_at'] = $request->boolean('publish_now')
                ? ($digitalOffering->published_at ?? now())
                : null;
        }

        $digitalOffering->update($payload);

        $message = 'Penawaran solusi digital berhasil diperbarui.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'offering' => $digitalOffering->fresh(),
            ]);
        }

        return to_route('mitra.offerings.index')->with('status', $message);
    }

    /**
     * Ubah status publikasi penawaran (Publikasikan <-> Draft).
     */
    public function togglePublish(Request $request, DigitalOffering $digitalOffering): RedirectResponse|JsonResponse
    {
        Gate::authorize('publish', $digitalOffering);

        if ($digitalOffering->isArchived()) {
            $error = 'Penawaran yang sudah diarsipkan tidak dapat dipublikasikan kembali.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $error], 422);
            }

            return back()->withErrors(['offering' => $error]);
        }

        $publishing = $digitalOffering->published_at === null;
        $digitalOffering->update([
            'published_at' => $publishing ? now() : null,
        ]);

        $message = $publishing
            ? 'Penawaran solusi digital berhasil dipublikasikan.'
            : 'Penawaran dikembalikan ke status draft.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'offering' => $digitalOffering->fresh(),
            ]);
        }

        return to_route('mitra.offerings.index')->with('status', $message);
    }

    /**
     * Arsipkan penawaran solusi digital agar tidak lagi tampil di katalog UMKM.
     */
    public function archive(Request $request, DigitalOffering $digitalOffering): RedirectResponse|JsonResponse
    {
        Gate::authorize('archive', $digitalOffering);

        if (! $digitalOffering->isArchived()) {
            $digitalOffering->update(['archived_at' => now()]);
        }

        $message = 'Penawaran solusi digital berhasil diarsipkan.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'offering' => $digitalOffering->fresh(),
            ]);
        }

        return to_route('mitra.offerings.index')->with('status', $message);
    }
}
