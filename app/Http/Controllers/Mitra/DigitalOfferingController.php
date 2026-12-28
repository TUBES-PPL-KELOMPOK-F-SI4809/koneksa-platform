<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Http\Requests\DigitalOffering\SaveDigitalOfferingRequest;
use App\Models\DigitalOffering;
use App\Models\PartnerProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DigitalOfferingController extends Controller
{
    private const DATE_FORMAT = 'd M Y';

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

        $offerings = $this->applyFilters(clone $baseQuery, $status, $search)
            ->withCount('collaborationProposals')
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (DigitalOffering $offering): array => $this->formatOffering($offering));

        return Inertia::render('Mitra/Offerings/Index', [
            'offerings' => $offerings,
            'counts' => $this->offeringCounts($baseQuery),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'hasPartnerProfile' => $partnerProfile !== null,
            'partnerProfile' => $this->formatPartnerProfile($partnerProfile),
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

        return $this->respondSuccess($request, $message, $offering, 201);
    }

    /**
     * Perbarui rincian penawaran solusi digital milik Mitra (FR-18.1).
     */
    public function update(SaveDigitalOfferingRequest $request, DigitalOffering $digitalOffering): RedirectResponse|JsonResponse
    {
        if ($digitalOffering->isArchived()) {
            return $this->respondArchivedError($request, 'Penawaran yang sudah diarsipkan tidak dapat diubah.');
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

        return $this->respondSuccess($request, 'Penawaran solusi digital berhasil diperbarui.', $digitalOffering->fresh());
    }

    /**
     * Ubah status publikasi penawaran (Publikasikan <-> Draft).
     */
    public function togglePublish(Request $request, DigitalOffering $digitalOffering): RedirectResponse|JsonResponse
    {
        Gate::authorize('publish', $digitalOffering);

        if ($digitalOffering->isArchived()) {
            return $this->respondArchivedError(
                $request,
                'Penawaran yang sudah diarsipkan tidak dapat dipublikasikan kembali.'
            );
        }

        $publishing = $digitalOffering->published_at === null;
        $digitalOffering->update([
            'published_at' => $publishing ? now() : null,
        ]);

        $message = $publishing
            ? 'Penawaran solusi digital berhasil dipublikasikan.'
            : 'Penawaran dikembalikan ke status draft.';

        return $this->respondSuccess($request, $message, $digitalOffering->fresh());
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

        return $this->respondSuccess(
            $request,
            'Penawaran solusi digital berhasil diarsipkan.',
            $digitalOffering->fresh()
        );
    }

    private function applyFilters(Builder $query, string $status, string $search): Builder
    {
        return $query
            ->when($status === 'published', fn (Builder $q): Builder => $q->whereNotNull('published_at')->whereNull('archived_at'))
            ->when($status === 'draft', fn (Builder $q): Builder => $q->whereNull('published_at')->whereNull('archived_at'))
            ->when($status === 'archived', fn (Builder $q): Builder => $q->whereNotNull('archived_at'))
            ->when($search !== '', fn (Builder $q): Builder => $q->where(function (Builder $inner) use ($search): void {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }));
    }

    /**
     * @return array<string, int>
     */
    private function offeringCounts(Builder $baseQuery): array
    {
        return [
            'total' => (clone $baseQuery)->count(),
            'published' => (clone $baseQuery)->whereNotNull('published_at')->whereNull('archived_at')->count(),
            'draft' => (clone $baseQuery)->whereNull('published_at')->whereNull('archived_at')->count(),
            'archived' => (clone $baseQuery)->whereNotNull('archived_at')->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOffering(DigitalOffering $offering): array
    {
        $state = $offering->statusKey();
        $meta = $this->offeringStatusMeta($state);
        $publishedAt = $offering->published_at;

        return [
            'id' => $offering->id,
            'title' => $offering->title,
            'description' => $offering->description,
            'status' => $state,
            'status_label' => $meta['label'],
            'status_tone' => $meta['tone'],
            'published_at' => $publishedAt?->toIso8601String(),
            'published_at_human' => $publishedAt?->translatedFormat(self::DATE_FORMAT) ?? $publishedAt?->format(self::DATE_FORMAT),
            'archived_at' => $offering->archived_at?->toIso8601String(),
            'proposals_count' => (int) ($offering->collaboration_proposals_count ?? 0),
            'updated_at_human' => $offering->updated_at?->diffForHumans(),
        ];
    }

    /**
     * @return array{label: string, tone: string}
     */
    private function offeringStatusMeta(string $state): array
    {
        return match ($state) {
            'published' => ['label' => 'Dipublikasikan', 'tone' => 'success'],
            'draft' => ['label' => 'Draft', 'tone' => 'warning'],
            default => ['label' => 'Diarsipkan', 'tone' => 'neutral'],
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatPartnerProfile(?PartnerProfile $partnerProfile): ?array
    {
        if (! $partnerProfile) {
            return null;
        }

        return [
            'id' => $partnerProfile->id,
            'organization_name' => $partnerProfile->organization_name,
            'industry' => $partnerProfile->industry,
            'cooperation_types' => $partnerProfile->cooperationTypes->map->only(['id', 'name'])->values()->all(),
        ];
    }

    private function respondSuccess(
        Request $request,
        string $message,
        ?DigitalOffering $offering,
        int $status = 200
    ): RedirectResponse|JsonResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'offering' => $offering,
            ], $status);
        }

        return to_route('mitra.offerings.index')->with('status', $message);
    }

    private function respondArchivedError(Request $request, string $error): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $error], 422);
        }

        return back()->withErrors(['offering' => $error]);
    }
}
