<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use App\Http\Requests\Program\BulkDecideProgramApplicationsRequest;
use App\Http\Requests\Program\DecideProgramApplicationRequest;
use App\Models\Business;
use App\Models\PartnerProfile;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Services\Program\ProgramSelectionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProgramSelectionController extends Controller
{
    /**
     * Tampilkan daftar pendaftar program beserta jenis peserta, status, persyaratan, dan kuota (FR-15.1, FR-15.2).
     */
    public function index(Request $request, Program $program): Response|JsonResponse
    {
        Gate::authorize('view', $program);

        $search = trim((string) $request->query('search', ''));
        $participantType = (string) $request->query('participant_type', 'all');
        $status = (string) $request->query('status', 'all');

        $program->load('creator:id,name')->loadCount([
            'applications',
            'acceptedApplications as accepted_count',
        ]);

        $applications = $program->applications()
            ->with([
                'business:id,user_id,business_category_id,name,district,subdistrict,contact_phone',
                'business.category:id,name',
                'business.user:id,name,email',
                'business.verificationRequests' => fn ($query) => $query
                    ->where('status', 'approved')
                    ->latest('reviewed_at'),
                'partnerProfile:id,user_id,organization_name,industry,contact_phone,website_url',
                'partnerProfile.user:id,name,email',
                'reviewer:id,name',
            ])
            ->when($participantType === 'umkm', fn (Builder $query) => $query->whereNotNull('business_id'))
            ->when($participantType === 'mitra', fn (Builder $query) => $query->whereNotNull('partner_profile_id'))
            ->when($status !== 'all' && in_array($status, ProgramApplication::STATUSES, true), function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('application_note', 'like', "%{$search}%")
                        ->orWhereHas('business', function (Builder $businessQuery) use ($search): void {
                            $businessQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('district', 'like', "%{$search}%")
                                ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                        })
                        ->orWhereHas('partnerProfile', function (Builder $partnerQuery) use ($search): void {
                            $partnerQuery->where('organization_name', 'like', "%{$search}%")
                                ->orWhere('industry', 'like', "%{$search}%")
                                ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                        });
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (ProgramApplication $application): array => $this->serializeApplication($application));

        $acceptedCount = (int) $program->accepted_count;
        $summary = [
            'total' => (int) $program->applications_count,
            'pending' => $program->applications()->where('status', ProgramApplication::STATUS_PENDING)->count(),
            'accepted' => $acceptedCount,
            'rejected' => $program->applications()->where('status', ProgramApplication::STATUS_REJECTED)->count(),
            'quota' => $program->quota,
            'remaining_quota' => max(0, $program->quota - $acceptedCount),
            'umkm_count' => $program->applications()->whereNotNull('business_id')->count(),
            'mitra_count' => $program->applications()->whereNotNull('partner_profile_id')->count(),
        ];

        $payload = [
            'program' => [
                'id' => $program->id,
                'title' => $program->title,
                'category' => $program->category,
                'target_participant' => $program->target_participant,
                'requirements' => $program->requirements,
                'location' => $program->location,
                'quota' => $program->quota,
                'accepted_count' => $acceptedCount,
                'remaining_quota' => max(0, $program->quota - $acceptedCount),
                'registration_opens_at' => $program->registration_opens_at?->toIso8601String(),
                'registration_closes_at' => $program->registration_closes_at?->toIso8601String(),
                'starts_at' => $program->starts_at?->toIso8601String(),
                'ends_at' => $program->ends_at?->toIso8601String(),
                'status' => $program->status,
                'creator_name' => $program->creator?->name,
            ],
            'applications' => $applications,
            'summary' => $summary,
            'inviteCandidates' => $this->inviteCandidatesFor($program),
            'filters' => [
                'search' => $search,
                'participant_type' => $participantType,
                'status' => $status,
            ],
            'status' => $request->session()->get('status'),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Pemda/Programs/Applicants', $payload);
    }

    /**
     * Terima atau tolak pendaftar program dengan penguncian kuota atomik (FR-15.2, BR-10).
     */
    public function decide(
        DecideProgramApplicationRequest $request,
        Program $program,
        ProgramApplication $application,
        ProgramSelectionService $selectionService
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();

        $updated = $selectionService->decide(
            $request->user(),
            $program,
            $application,
            $validated['status'],
            $validated['review_note'] ?? null,
        );

        $message = $updated->status === ProgramApplication::STATUS_ACCEPTED
            ? 'Pendaftar berhasil diterima ke dalam program.'
            : 'Pendaftar telah ditolak.';

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'application' => $this->serializeApplication($updated),
            ]);
        }

        return to_route('pemda.programs.applicants.index', $program)
            ->with('status', $message);
    }

    /**
     * Terima atau tolak beberapa pendaftar sekaligus dengan penguncian kuota atomik (FR-15.2, BR-10, KSA-122).
     */
    public function bulkDecide(
        BulkDecideProgramApplicationsRequest $request,
        Program $program,
        ProgramSelectionService $selectionService
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();

        $updatedCount = $selectionService->decideBulk(
            $request->user(),
            $program,
            $validated['application_ids'],
            $validated['status'],
            $validated['review_note'] ?? null,
        );

        $actionLabel = $validated['status'] === ProgramApplication::STATUS_ACCEPTED ? 'diterima' : 'ditolak';
        $message = "{$updatedCount} pendaftar berhasil {$actionLabel}.";

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'updated_count' => $updatedCount,
            ]);
        }

        return to_route('pemda.programs.applicants.index', $program)
            ->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeApplication(ProgramApplication $application): array
    {
        $isUmkm = $application->business_id !== null;
        $business = $application->business;
        $partner = $application->partnerProfile;

        return [
            'id' => $application->id,
            'program_id' => $application->program_id,
            'participant_type' => $isUmkm ? 'umkm' : 'mitra',
            'participant_type_label' => $isUmkm ? 'UMKM' : 'Mitra Industri',
            'organization_name' => $isUmkm
                ? ($business?->name ?? 'UMKM')
                : ($partner?->organization_name ?? 'Mitra Industri'),
            'sector_or_industry' => $isUmkm
                ? ($business?->category?->name ?? 'Umum')
                : ($partner?->industry ?? 'Industri'),
            'location_or_website' => $isUmkm
                ? trim(implode(', ', array_filter([$business?->subdistrict, $business?->district])))
                : ($partner?->website_url ?? ''),
            'contact_name' => $isUmkm ? $business?->user?->name : $partner?->user?->name,
            'contact_email' => $isUmkm ? $business?->user?->email : $partner?->user?->email,
            'contact_phone' => $isUmkm ? $business?->contact_phone : $partner?->contact_phone,
            'is_verified' => $isUmkm ? ($business?->verificationRequests?->isNotEmpty() ?? false) : false,
            'entry_type' => $application->entry_type,
            'application_note' => $application->application_note,
            'status' => $application->status,
            'review_note' => $application->review_note,
            'reviewer_name' => $application->reviewer?->name,
            'reviewed_at' => $application->reviewed_at?->toIso8601String(),
            'created_at' => $application->created_at?->toIso8601String(),
        ];
    }

    /**
     * Daftar calon penerima undangan VIP yang memenuhi sasaran program & belum terdaftar (FR-26.1, BR-09).
     *
     * @return array{umkm: array<int, array<string, mixed>>, mitra: array<int, array<string, mixed>>}
     */
    private function inviteCandidatesFor(Program $program): array
    {
        $existingBusinessIds = $program->applications()
            ->whereNotNull('business_id')
            ->pluck('business_id');
        $existingPartnerIds = $program->applications()
            ->whereNotNull('partner_profile_id')
            ->pluck('partner_profile_id');

        $umkm = [];
        if ($program->allowsParticipantRole(User::ROLE_UMKM)) {
            $umkm = Business::query()
                ->whereHas('user', fn (Builder $q) => $q->where('account_status', User::STATUS_ENABLED))
                ->whereNotIn('id', $existingBusinessIds)
                ->with(['category:id,name', 'verificationRequests' => fn ($q) => $q->where('status', 'approved')])
                ->orderBy('name')
                ->get(['id', 'business_category_id', 'name', 'district'])
                ->map(fn (Business $business): array => [
                    'id' => $business->id,
                    'name' => $business->name,
                    'subtitle' => trim(implode(' · ', array_filter([$business->category?->name, $business->district]))),
                    'is_verified' => $business->verificationRequests->isNotEmpty(),
                ])
                ->values()
                ->all();
        }

        $mitra = [];
        if ($program->allowsParticipantRole(User::ROLE_MITRA)) {
            $mitra = PartnerProfile::query()
                ->whereHas('user', fn (Builder $q) => $q->where('account_status', User::STATUS_ENABLED))
                ->whereNotIn('id', $existingPartnerIds)
                ->orderBy('organization_name')
                ->get(['id', 'organization_name', 'industry'])
                ->map(fn (PartnerProfile $partner): array => [
                    'id' => $partner->id,
                    'name' => $partner->organization_name,
                    'subtitle' => $partner->industry ?: 'Mitra Industri',
                    'is_verified' => false,
                ])
                ->values()
                ->all();
        }

        return [
            'umkm' => $umkm,
            'mitra' => $mitra,
        ];
    }
}
