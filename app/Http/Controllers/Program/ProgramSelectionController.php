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
use App\Services\Program\ProgramParticipantService;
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
    public function __construct(
        protected ProgramParticipantService $participantService
    ) {}

    /**
     * Tampilkan halaman seleksi pendaftar & manajemen terpadu peserta program (FR-15, FR-27).
     */
    public function index(Request $request, Program $program): Response|JsonResponse
    {
        return $this->renderUnifiedManagement($request, $program, defaultView: 'selection');
    }

    /**
     * Endpoint terpadu daftar peserta, agregasi kuota, & daftar hadir gabungan (FR-27.1, FR-27.2).
     */
    public function participants(Request $request, Program $program): Response|JsonResponse
    {
        return $this->renderUnifiedManagement($request, $program, defaultView: 'attendance');
    }

    private function renderUnifiedManagement(Request $request, Program $program, string $defaultView): Response|JsonResponse
    {
        Gate::authorize('view', $program);

        $search = trim((string) $request->query('search', ''));
        $participantType = (string) $request->query('participant_type', 'all');
        $entryType = (string) $request->query('entry_type', 'all');
        $status = (string) $request->query('status', 'all');
        $requestedView = (string) $request->query('view', $defaultView);
        $activeView = in_array($requestedView, ['selection', 'attendance'], true) ? $requestedView : $defaultView;

        $program->load('creator:id,name');

        $summary = $this->participantService->summarizeQuota($program);
        $applications = $this->participantService->paginateParticipants($program, [
            'search' => $search,
            'participant_type' => $participantType,
            'entry_type' => $entryType,
            'status' => $status,
        ], perPage: 12);
        $attendanceRoster = $this->participantService->unifiedAttendanceRoster($program);

        $payload = [
            'program' => [
                'id' => $program->id,
                'title' => $program->title,
                'category' => $program->category,
                'target_participant' => $program->target_participant,
                'requirements' => $program->requirements,
                'location' => $program->location,
                'quota' => $program->quota,
                'accepted_count' => $summary['occupied_quota'],
                'accepted_only_count' => $summary['accepted_only'],
                'confirmed_count' => $summary['confirmed'],
                'remaining_quota' => $summary['remaining_quota'],
                'registration_opens_at' => $program->registration_opens_at?->toIso8601String(),
                'registration_closes_at' => $program->registration_closes_at?->toIso8601String(),
                'starts_at' => $program->starts_at?->toIso8601String(),
                'ends_at' => $program->ends_at?->toIso8601String(),
                'status' => $program->status,
                'creator_name' => $program->creator?->name,
            ],
            'applications' => $applications,
            'attendanceRoster' => $attendanceRoster,
            'summary' => $summary,
            'inviteCandidates' => $this->inviteCandidatesFor($program),
            'filters' => [
                'search' => $search,
                'participant_type' => $participantType,
                'entry_type' => $entryType,
                'status' => $status,
                'view' => $activeView,
            ],
            'activeView' => $activeView,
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
                'application' => $this->participantService->serializeParticipant($updated),
                'summary' => $this->participantService->summarizeQuota($program),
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
                'summary' => $this->participantService->summarizeQuota($program),
            ]);
        }

        return to_route('pemda.programs.applicants.index', $program)
            ->with('status', $message);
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
