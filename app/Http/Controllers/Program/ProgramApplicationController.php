<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use App\Http\Requests\Program\StoreProgramApplicationRequest;
use App\Models\AuditLog;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProgramApplicationController extends Controller
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Tampilkan riwayat & monitoring status pendaftaran program milik UMKM atau Mitra (FR-14.2).
     */
    public function index(Request $request): Response|JsonResponse
    {
        Gate::authorize('viewOwn', ProgramApplication::class);

        $user = $request->user();
        $organization = $this->resolveOrganization($user);

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        $baseQuery = ProgramApplication::query()
            ->when(
                $organization['id'] !== null,
                fn (Builder $builder) => $builder->where($organization['column'], $organization['id']),
                fn (Builder $builder) => $builder->whereRaw('1 = 0'),
            );

        $applications = (clone $baseQuery)
            ->with([
                'program' => fn ($query) => $query
                    ->with('creator:id,name')
                    ->withCount(['acceptedApplications as accepted_count']),
            ])
            ->when($status !== 'all' && in_array($status, ProgramApplication::STATUSES, true), function (Builder $builder) use ($status): void {
                $builder->where('status', $status);
            })
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $builder->whereHas('program', function (Builder $programQuery) use ($search): void {
                    $programQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (ProgramApplication $application): array {
                $program = $application->program;
                $acceptedCount = (int) ($program?->accepted_count ?? 0);

                return [
                    'id' => $application->id,
                    'status' => $application->status,
                    'entry_type' => $application->entry_type,
                    'application_note' => $application->application_note,
                    'review_note' => $application->review_note,
                    'reviewed_at' => $application->reviewed_at?->toIso8601String(),
                    'created_at' => $application->created_at?->toIso8601String(),
                    'program' => $program ? [
                        'id' => $program->id,
                        'title' => $program->title,
                        'category' => $program->category,
                        'target_participant' => $program->target_participant,
                        'location' => $program->location,
                        'quota' => $program->quota,
                        'accepted_count' => $acceptedCount,
                        'starts_at' => $program->starts_at?->toIso8601String(),
                        'ends_at' => $program->ends_at?->toIso8601String(),
                        'status' => $program->status,
                        'creator_name' => $program->creator?->name,
                    ] : null,
                ];
            });

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', ProgramApplication::STATUS_PENDING)->count(),
            'accepted' => (clone $baseQuery)->whereIn('status', [ProgramApplication::STATUS_ACCEPTED, ProgramApplication::STATUS_CONFIRMED])->count(),
            'rejected' => (clone $baseQuery)->where('status', ProgramApplication::STATUS_REJECTED)->count(),
        ];

        $payload = [
            'applications' => $applications,
            'summary' => $summary,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'hasProfile' => $organization['id'] !== null,
            'organizationName' => $organization['name'],
            'profileRoute' => $user->isUmkm() ? 'business-profile.edit' : 'mitra.profile.edit',
            'userRole' => $user->role,
            'status' => $request->session()->get('status'),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Programs/MyApplications', $payload);
    }

    /**
     * Daftarkan organisasi UMKM atau Mitra Industri pada program yang memenuhi syarat (FR-14.2, BR-09).
     */
    public function store(StoreProgramApplicationRequest $request, Program $program): RedirectResponse|JsonResponse
    {
        if ($program->isDraft()) {
            abort(404);
        }

        $user = $request->user();
        $organization = $this->resolveOrganization($user);
        $note = $request->validated('application_note');

        try {
            $application = DB::transaction(function () use ($program, $user, $organization, $note): ProgramApplication {
                /** @var Program $lockedProgram */
                $lockedProgram = Program::query()
                    ->whereKey($program->id)
                    ->withCount(['acceptedApplications as accepted_count'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedProgram->isDraft()) {
                    abort(404);
                }

                $existing = null;
                if ($organization['id'] !== null) {
                    $existing = ProgramApplication::query()
                        ->where('program_id', $lockedProgram->id)
                        ->where($organization['column'], $organization['id'])
                        ->first();
                }

                $eligibility = $this->evaluateEligibility(
                    $lockedProgram,
                    $user,
                    $organization['id'] !== null,
                    $existing,
                );

                if (! $eligibility['eligible']) {
                    throw ValidationException::withMessages([
                        'program' => $eligibility['reason'],
                    ]);
                }

                $application = ProgramApplication::create([
                    'program_id' => $lockedProgram->id,
                    'business_id' => $user->isUmkm() ? $organization['id'] : null,
                    'partner_profile_id' => $user->isMitra() ? $organization['id'] : null,
                    'entry_type' => ProgramApplication::ENTRY_APPLICATION,
                    'application_note' => $note,
                    'status' => ProgramApplication::STATUS_PENDING,
                ]);

                $this->auditLogService->log(
                    AuditLog::MODULE_PROGRAM,
                    'program_application.submitted',
                    "{$organization['name']} mendaftar pada program {$lockedProgram->title}",
                    $application,
                    [
                        'program_id' => $lockedProgram->id,
                        'organization_type' => $user->role,
                        'organization_id' => $organization['id'],
                    ],
                    $user
                );

                return $application;
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                throw ValidationException::withMessages([
                    'program' => 'Organisasi Anda sudah terdaftar pada program ini.',
                ]);
            }

            throw $exception;
        }

        $message = 'Pendaftaran program berhasil dikirim dan sedang menunggu peninjauan Pemerintah Daerah.';

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'application' => $application,
            ], 201);
        }

        return to_route('programs.show', $program)->with('status', $message);
    }

    /**
     * Evaluasi kelayakan pendaftaran program untuk pengguna/organisasi saat ini.
     *
     * @return array{eligible: bool, code: string, reason: string|null, profile_route: string|null}
     */
    public function evaluateEligibility(
        Program $program,
        ?User $user,
        bool $hasProfile,
        ?ProgramApplication $existingApplication = null
    ): array {
        $userFailure = $this->checkUserEligibility($user, $hasProfile);
        if ($userFailure !== null) {
            return $userFailure;
        }

        /** @var User $user */
        $programFailure = $this->checkProgramEligibility($program, $user, $existingApplication);
        if ($programFailure !== null) {
            return $programFailure;
        }

        return $this->eligibilityResult(true, 'eligible');
    }

    /**
     * @return array{eligible: bool, code: string, reason: string|null, profile_route: string|null}|null
     */
    private function checkUserEligibility(?User $user, bool $hasProfile): ?array
    {
        if (! $user) {
            return $this->eligibilityResult(
                false,
                'unauthenticated',
                'Masuk sebagai UMKM atau Mitra Industri untuk mendaftar program ini.'
            );
        }

        if (! $user->hasRole([User::ROLE_UMKM, User::ROLE_MITRA])) {
            return $this->eligibilityResult(
                false,
                'invalid_role',
                'Hanya akun UMKM atau Mitra Industri yang dapat mendaftar program.'
            );
        }

        if (! $user->isEnabled() || $user->trashed() || $user->must_change_password) {
            return $this->eligibilityResult(
                false,
                'account_restricted',
                'Akun Anda harus berstatus aktif dan menyelesaikan pembaruan kata sandi sebelum mendaftar.'
            );
        }

        if (! $hasProfile) {
            $profileRoute = $user->isUmkm() ? 'business-profile.edit' : 'mitra.profile.edit';
            $label = $user->isUmkm() ? 'Profil Usaha UMKM' : 'Profil Organisasi Mitra';

            return $this->eligibilityResult(
                false,
                'missing_profile',
                "Lengkapi {$label} Anda terlebih dahulu sebelum mendaftar program.",
                $profileRoute
            );
        }

        return null;
    }

    /**
     * @return array{eligible: bool, code: string, reason: string|null, profile_route: string|null}|null
     */
    private function checkProgramEligibility(
        Program $program,
        User $user,
        ?ProgramApplication $existingApplication
    ): ?array {
        if (! $program->allowsParticipantRole($user->role)) {
            $targetLabel = match ($program->target_participant) {
                Program::TARGET_UMKM => 'pelaku UMKM',
                Program::TARGET_MITRA => 'Mitra Industri',
                default => 'peserta yang memenuhi syarat',
            };

            return $this->eligibilityResult(
                false,
                'target_mismatch',
                "Program ini hanya ditujukan bagi {$targetLabel}."
            );
        }

        if ($existingApplication !== null) {
            return $this->eligibilityResult(false, 'already_applied', 'Organisasi Anda sudah terdaftar pada program ini.');
        }

        if ($program->isClosed()) {
            return $this->eligibilityResult(
                false,
                'registration_closed',
                'Pendaftaran untuk program ini sudah ditutup oleh Pemerintah Daerah.'
            );
        }

        if ($program->registration_opens_at !== null && now()->lt($program->registration_opens_at)) {
            return $this->eligibilityResult(false, 'not_opened_yet', 'Pendaftaran untuk program ini belum dibuka.');
        }

        if ($program->registration_closes_at !== null && now()->gt($program->registration_closes_at)) {
            return $this->eligibilityResult(
                false,
                'registration_expired',
                'Batas waktu pendaftaran untuk program ini telah berakhir.'
            );
        }

        if ($program->occupiedQuota() >= $program->quota) {
            return $this->eligibilityResult(false, 'quota_full', 'Kuota peserta untuk program ini sudah penuh.');
        }

        return null;
    }

    /**
     * @return array{eligible: bool, code: string, reason: string|null, profile_route: string|null}
     */
    private function eligibilityResult(
        bool $eligible,
        string $code,
        ?string $reason = null,
        ?string $profileRoute = null
    ): array {
        return [
            'eligible' => $eligible,
            'code' => $code,
            'reason' => $reason,
            'profile_route' => $profileRoute,
        ];
    }

    /**
     * @return array{column: string, id: int|null, name: string}
     */
    private function resolveOrganization(User $user): array
    {
        if ($user->isUmkm()) {
            $business = $user->business()->first(['id', 'name']);

            return [
                'column' => 'business_id',
                'id' => $business?->id,
                'name' => $business?->name ?? $user->name,
            ];
        }

        $partner = $user->partnerProfile()->first(['id', 'organization_name']);

        return [
            'column' => 'partner_profile_id',
            'id' => $partner?->id,
            'name' => $partner?->organization_name ?? $user->name,
        ];
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;

        return in_array($sqlState, ['23000', '23505'], true);
    }
}
