<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use App\Http\Requests\Program\RespondProgramInvitationRequest;
use App\Http\Requests\Program\SendProgramInvitationRequest;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Services\Program\ProgramInvitationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProgramInvitationController extends Controller
{
    /**
     * Tampilkan daftar undangan VIP yang diterima oleh UMKM atau Mitra Industri (FR-26.2).
     */
    public function index(Request $request): Response|JsonResponse
    {
        Gate::authorize('viewOwn', ProgramApplication::class);

        $user = $request->user();
        $organization = $this->resolveOrganization($user);
        $statusFilter = (string) $request->query('status', 'all');

        $baseQuery = ProgramApplication::query()
            ->where('entry_type', ProgramApplication::ENTRY_VIP_INVITATION)
            ->when(
                $organization['id'] !== null,
                fn (Builder $builder) => $builder->where($organization['column'], $organization['id']),
                fn (Builder $builder) => $builder->whereRaw('1 = 0'),
            );

        $invitations = (clone $baseQuery)
            ->with([
                'program' => fn ($query) => $query
                    ->with('creator:id,name')
                    ->withCount(['acceptedApplications as accepted_count']),
                'inviter:id,name',
            ])
            ->when($statusFilter !== 'all' && in_array($statusFilter, ProgramApplication::STATUSES, true), function (Builder $builder) use ($statusFilter): void {
                $builder->where('status', $statusFilter);
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (ProgramApplication $invitation): array {
                $program = $invitation->program;
                $acceptedCount = (int) ($program?->accepted_count ?? 0);

                return [
                    'id' => $invitation->id,
                    'status' => $invitation->status,
                    'invitation_note' => $invitation->application_note,
                    'response_note' => $invitation->review_note,
                    'responded_at' => $invitation->reviewed_at?->toIso8601String(),
                    'invited_by_name' => $invitation->inviter?->name ?? 'Pemerintah Daerah',
                    'created_at' => $invitation->created_at?->toIso8601String(),
                    'program' => $program ? [
                        'id' => $program->id,
                        'title' => $program->title,
                        'category' => $program->category,
                        'requirements' => $program->requirements,
                        'location' => $program->location,
                        'quota' => $program->quota,
                        'accepted_count' => $acceptedCount,
                        'remaining_quota' => max(0, $program->quota - $acceptedCount),
                        'starts_at' => $program->starts_at?->toIso8601String(),
                        'ends_at' => $program->ends_at?->toIso8601String(),
                        'status' => $program->status,
                    ] : null,
                ];
            });

        $summary = [
            'total' => (clone $baseQuery)->count(),
            'pending' => (clone $baseQuery)->where('status', ProgramApplication::STATUS_PENDING)->count(),
            'confirmed' => (clone $baseQuery)->where('status', ProgramApplication::STATUS_CONFIRMED)->count(),
            'rejected' => (clone $baseQuery)->where('status', ProgramApplication::STATUS_REJECTED)->count(),
        ];

        $payload = [
            'invitations' => $invitations,
            'summary' => $summary,
            'filters' => [
                'status' => $statusFilter,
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

        return Inertia::render('Programs/Invitations', $payload);
    }

    /**
     * Kirim undangan khusus (VIP) ke UMKM atau Mitra Industri oleh petugas Pemda (FR-26.1).
     */
    public function store(
        SendProgramInvitationRequest $request,
        Program $program,
        ProgramInvitationService $service
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();

        $invitation = $service->sendInvitation(
            $request->user(),
            $program,
            $validated['participant_type'],
            (int) $validated['organization_id'],
            $validated['invitation_note'] ?? null,
        );

        $message = 'Undangan khusus (VIP) berhasil dikirim.';

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'invitation' => $invitation,
            ], 201);
        }

        return to_route('pemda.programs.applicants.index', $program)
            ->with('status', $message);
    }

    /**
     * Konfirmasi atau tolak undangan VIP oleh penerima (FR-26.2).
     */
    public function respond(
        RespondProgramInvitationRequest $request,
        ProgramApplication $application,
        ProgramInvitationService $service
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();

        $updated = $service->respond(
            $request->user(),
            $application,
            $validated['status'],
            $validated['response_note'] ?? null,
        );

        $message = $updated->status === ProgramApplication::STATUS_CONFIRMED
            ? 'Kehadiran pada undangan VIP berhasil dikonfirmasi.'
            : 'Undangan VIP telah Anda tolak.';

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'invitation' => $updated,
            ]);
        }

        return to_route('program-invitations.index')
            ->with('status', $message);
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
}
