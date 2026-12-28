<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicProgramController extends Controller
{
    /**
     * Tampilkan daftar kegiatan pemerintah yang dipublikasikan (FR-14.1).
     */
    public function index(Request $request): Response|JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $category = trim((string) $request->query('category', 'all'));
        $target = (string) $request->query('target', 'all');
        $availability = (string) $request->query('availability', 'all');

        $user = $request->user();
        $organization = $this->resolveUserOrganization($user);

        $query = Program::query()
            ->publiclyVisible()
            ->with('creator:id,name')
            ->withCount(['acceptedApplications as accepted_count'])
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $builder->where(function (Builder $sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($category !== '' && $category !== 'all', fn (Builder $builder) => $builder->where('category', $category))
            ->when($target !== 'all' && in_array($target, Program::TARGET_PARTICIPANTS, true), fn (Builder $builder) => $builder->where('target_participant', $target))
            ->when($availability === 'open', function (Builder $builder): void {
                $builder->where('status', Program::STATUS_PUBLISHED)
                    ->where('registration_opens_at', '<=', now())
                    ->where('registration_closes_at', '>=', now());
            })
            ->when($availability === 'closed', function (Builder $builder): void {
                $builder->where(function (Builder $sub): void {
                    $sub->where('status', Program::STATUS_CLOSED)
                        ->orWhere('registration_closes_at', '<', now());
                });
            })
            ->orderByRaw("CASE WHEN status = 'published' THEN 0 ELSE 1 END")
            ->orderBy('registration_closes_at');

        $programsPaginator = $query->paginate(9)->withQueryString();
        $programIds = $programsPaginator->getCollection()->pluck('id')->all();

        $myApplications = collect();
        if ($organization['column'] !== null && $organization['id'] !== null && $programIds !== []) {
            $myApplications = ProgramApplication::query()
                ->whereIn('program_id', $programIds)
                ->where($organization['column'], $organization['id'])
                ->get(['id', 'program_id', 'status', 'entry_type', 'created_at'])
                ->keyBy('program_id');
        }

        $programs = $programsPaginator->through(function (Program $program) use ($myApplications): array {
            $existing = $myApplications->get($program->id);

            return [
                ...$this->serializePublicProgram($program),
                'my_application' => $existing ? [
                    'id' => $existing->id,
                    'status' => $existing->status,
                    'entry_type' => $existing->entry_type,
                    'created_at' => $existing->created_at?->toIso8601String(),
                ] : null,
            ];
        });

        $summary = [
            'total_published' => Program::query()->publiclyVisible()->count(),
            'open_now' => Program::query()
                ->where('status', Program::STATUS_PUBLISHED)
                ->where('registration_opens_at', '<=', now())
                ->where('registration_closes_at', '>=', now())
                ->count(),
        ];

        $payload = [
            'programs' => $programs,
            'summary' => $summary,
            'filters' => [
                'search' => $search,
                'category' => $category,
                'target' => $target,
                'availability' => $availability,
            ],
            'categories' => Program::CATEGORIES,
            'targetOptions' => [
                ['value' => Program::TARGET_UMKM, 'label' => 'UMKM'],
                ['value' => Program::TARGET_MITRA, 'label' => 'Mitra Industri'],
                ['value' => Program::TARGET_BOTH, 'label' => 'UMKM & Mitra Industri'],
            ],
            'userContext' => [
                'is_authenticated' => $user !== null,
                'role' => $user?->role,
                'can_apply_role' => $user !== null && $user->hasRole([User::ROLE_UMKM, User::ROLE_MITRA]),
                'has_profile' => $organization['id'] !== null,
                'profile_route' => $this->resolveProfileRoute($user),
            ],
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Programs/Index', $payload);
    }

    /**
     * Tampilkan detail kegiatan pemerintah terpublikasi beserta status kelayakan pendaftaran (FR-14.1, FR-14.2).
     */
    public function show(Request $request, Program $program): Response|JsonResponse
    {
        if ($program->isDraft()) {
            abort(404);
        }

        $program->load('creator:id,name')->loadCount(['acceptedApplications as accepted_count']);

        $user = $request->user();
        $organization = $this->resolveUserOrganization($user);

        $existingApplication = null;
        if ($organization['column'] !== null && $organization['id'] !== null) {
            $existingApplication = ProgramApplication::query()
                ->where('program_id', $program->id)
                ->where($organization['column'], $organization['id'])
                ->first();
        }

        $eligibility = app(ProgramApplicationController::class)
            ->evaluateEligibility($program, $user, $organization['id'] !== null, $existingApplication);

        $payload = [
            'program' => $this->serializePublicProgram($program),
            'myApplication' => $existingApplication ? [
                'id' => $existingApplication->id,
                'status' => $existingApplication->status,
                'entry_type' => $existingApplication->entry_type,
                'application_note' => $existingApplication->application_note,
                'review_note' => $existingApplication->review_note,
                'reviewed_at' => $existingApplication->reviewed_at?->toIso8601String(),
                'created_at' => $existingApplication->created_at?->toIso8601String(),
            ] : null,
            'eligibility' => $eligibility,
            'status' => $request->session()->get('status'),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Programs/Show', $payload);
    }

    private function resolveProfileRoute(?User $user): ?string
    {
        if ($user?->isUmkm()) {
            return 'business-profile.edit';
        }

        if ($user?->isMitra()) {
            return 'mitra.profile.edit';
        }

        return null;
    }

    /**
     * @return array{column: string|null, id: int|null}
     */
    private function resolveUserOrganization(?User $user): array
    {
        if (! $user) {
            return ['column' => null, 'id' => null];
        }

        if ($user->isUmkm()) {
            return ['column' => 'business_id', 'id' => $user->business()->value('id')];
        }

        if ($user->isMitra()) {
            return ['column' => 'partner_profile_id', 'id' => $user->partnerProfile()->value('id')];
        }

        return ['column' => null, 'id' => null];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePublicProgram(Program $program): array
    {
        $acceptedCount = (int) ($program->accepted_count ?? 0);

        return [
            'id' => $program->id,
            'title' => $program->title,
            'category' => $program->category,
            'description' => $program->description,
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
            'is_registration_open' => $program->isRegistrationOpen(),
            'creator_name' => $program->creator?->name,
        ];
    }
}
