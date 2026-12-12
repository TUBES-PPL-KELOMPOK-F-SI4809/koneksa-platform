<?php

namespace App\Http\Controllers;

use App\Http\Requests\Partnership\RespondPartnershipTransitionRequest;
use App\Http\Requests\Partnership\TransitionPartnershipStatusRequest;
use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\CollaborationUpdate;
use App\Models\CooperationType;
use App\Services\PartnershipStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PartnershipController extends Controller
{
    /**
     * Tampilkan riwayat proposal, ringkasan kesepakatan, dan status kemitraan (FR-17.1).
     */
    public function index(Request $request, PartnershipStatusService $statusService): Response|JsonResponse
    {
        Gate::authorize('viewAny', CollaborationProposal::class);

        $user = $request->user();
        $allowedFilters = [
            'all',
            CollaborationProposal::STATUS_ACCEPTED,
            CollaborationProposal::STATUS_ONGOING,
            CollaborationProposal::STATUS_COMPLETED,
            CollaborationProposal::STATUS_TERMINATED,
            CollaborationProposal::STATUS_PENDING,
            CollaborationProposal::STATUS_REJECTED,
        ];

        $statusFilter = in_array($request->input('status'), $allowedFilters, true)
            ? (string) $request->input('status')
            : 'all';
        $search = trim((string) $request->input('search', ''));
        $cooperationTypeId = $request->input('cooperation_type_id') ? (int) $request->input('cooperation_type_id') : null;
        $periodFrom = trim((string) $request->input('period_from', ''));
        $periodTo = trim((string) $request->input('period_to', ''));

        $scopedQuery = CollaborationProposal::query()
            ->with([
                'business.category',
                'business.user:id,name',
                'partnerProfile.user:id,name',
                'initiator:id,name,role',
                'cooperationType:id,name',
                'transitionRequester:id,name,role',
                'collaboration',
                'result.recorder:id,name,role',
                'result.updater:id,name,role',
                'updates.author:id,name,role',
            ]);

        if ($user->isUmkm()) {
            $scopedQuery->where('business_id', $user->business?->id ?? 0);
        } elseif ($user->isMitra()) {
            $scopedQuery->where('partner_profile_id', $user->partnerProfile?->id ?? 0);
        } elseif ($user->isPemda()) {
            $scopedQuery->whereIn('status', [
                CollaborationProposal::STATUS_ACCEPTED,
                CollaborationProposal::STATUS_ONGOING,
                CollaborationProposal::STATUS_COMPLETED,
                CollaborationProposal::STATUS_TERMINATED,
            ]);
        }

        $allProposals = (clone $scopedQuery)->latest('updated_at')->get();

        $counts = [
            'total' => $allProposals->count(),
            'accepted' => $allProposals->where('status', CollaborationProposal::STATUS_ACCEPTED)->count(),
            'ongoing' => $allProposals->where('status', CollaborationProposal::STATUS_ONGOING)->count(),
            'completed' => $allProposals->where('status', CollaborationProposal::STATUS_COMPLETED)->count(),
            'terminated' => $allProposals->where('status', CollaborationProposal::STATUS_TERMINATED)->count(),
            'awaiting_my_confirmation' => $allProposals->filter(
                fn (CollaborationProposal $p): bool => $p->hasPendingTransition()
                    && $user->can('managePartnership', $p)
                    && (int) $p->transition_requested_by !== (int) $user->id
            )->count(),
        ];

        $filtered = (clone $scopedQuery)
            ->when($statusFilter !== 'all', fn (Builder $q): Builder => $q->where('status', $statusFilter))
            ->when($cooperationTypeId, fn (Builder $q): Builder => $q->where('cooperation_type_id', $cooperationTypeId))
            ->when($periodFrom !== '', fn (Builder $q): Builder => $q->whereDate('period_end', '>=', $periodFrom))
            ->when($periodTo !== '', fn (Builder $q): Builder => $q->whereDate('period_start', '<=', $periodTo))
            ->when($search !== '', fn (Builder $q): Builder => $q->where(function (Builder $inner) use ($search): void {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhereHas('business', fn (Builder $bq): Builder => $bq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('partnerProfile', fn (Builder $pq): Builder => $pq->where('organization_name', 'like', "%{$search}%"))
                    ->orWhereHas('cooperationType', fn (Builder $cq): Builder => $cq->where('name', 'like', "%{$search}%"));
            }))
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString()
            ->through(function (CollaborationProposal $p) use ($user, $statusService): array {
                $canManage = $user->can('managePartnership', $p) && $p->isPartnershipManageable();
                $pendingTarget = $p->pending_transition_status;
                $requestedById = $p->transition_requested_by ? (int) $p->transition_requested_by : null;
                $umkmOwnerId = $p->business?->user_id ? (int) $p->business->user_id : null;
                $mitraOwnerId = $p->partnerProfile?->user_id ? (int) $p->partnerProfile->user_id : null;

                $requestedByRole = match (true) {
                    $requestedById !== null && $requestedById === $umkmOwnerId => 'umkm',
                    $requestedById !== null && $requestedById === $mitraOwnerId => 'mitra',
                    default => null,
                };

                $allowedActions = collect($p->allowedNextPartnershipStatuses())
                    ->map(fn (string $target): array => [
                        'value' => $target,
                        'label' => match ($target) {
                            CollaborationProposal::STATUS_ONGOING => 'Mulai Kemitraan (Berjalan)',
                            CollaborationProposal::STATUS_COMPLETED => 'Tandai Kemitraan Selesai',
                            CollaborationProposal::STATUS_TERMINATED => 'Hentikan Kemitraan',
                            default => $statusService->statusLabel($target),
                        },
                        'tone' => match ($target) {
                            CollaborationProposal::STATUS_ONGOING => 'primary',
                            CollaborationProposal::STATUS_COMPLETED => 'success',
                            CollaborationProposal::STATUS_TERMINATED => 'danger',
                            default => 'neutral',
                        },
                    ])
                    ->values()
                    ->all();

                return [
                    'id' => $p->id,
                    'title' => $p->title,
                    'description' => $p->description,
                    'status' => $p->status,
                    'status_label' => $statusService->statusLabel($p->status),
                    'status_tone' => match ($p->status) {
                        CollaborationProposal::STATUS_PENDING => 'warning',
                        CollaborationProposal::STATUS_ACCEPTED => 'info',
                        CollaborationProposal::STATUS_ONGOING => 'primary',
                        CollaborationProposal::STATUS_COMPLETED => 'success',
                        CollaborationProposal::STATUS_REJECTED,
                        CollaborationProposal::STATUS_TERMINATED => 'danger',
                        default => 'neutral',
                    },
                    'cooperation_type' => $p->cooperationType?->only(['id', 'name']),
                    'business' => $p->business ? [
                        'id' => $p->business->id,
                        'name' => $p->business->name,
                        'district' => $p->business->district,
                        'category_name' => $p->business->category?->name,
                        'owner_name' => $p->business->user?->name,
                    ] : null,
                    'partner' => $p->partnerProfile ? [
                        'id' => $p->partnerProfile->id,
                        'organization_name' => $p->partnerProfile->organization_name,
                        'industry' => $p->partnerProfile->industry,
                        'owner_name' => $p->partnerProfile->user?->name,
                    ] : null,
                    'initiator' => [
                        'id' => $p->initiator?->id,
                        'name' => $p->initiator?->name,
                        'role' => $p->initiator?->role,
                    ],
                    'response_note' => $p->response_note,
                    'agreement_summary' => $p->agreement_summary ?: $p->collaboration?->agreement_summary,
                    'target_goals' => $p->target_goals ?: $p->collaboration?->effective_target,
                    'period_start' => ($p->period_start ?? $p->collaboration?->period_start)?->translatedFormat('d M Y'),
                    'period_end' => ($p->period_end ?? $p->collaboration?->period_end)?->translatedFormat('d M Y'),
                    'collaboration_id' => $p->collaboration?->id,
                    'can_record_agreement' => $p->isPartnershipManageable() && $user->can('managePartnership', $p),
                    'created_at_human' => $p->created_at?->translatedFormat('d M Y') ?? $p->created_at?->format('d M Y'),
                    'responded_at_human' => $p->responded_at?->translatedFormat('d M Y') ?? $p->responded_at?->format('d M Y'),
                    'started_at_human' => $p->started_at?->translatedFormat('d M Y') ?? $p->started_at?->format('d M Y'),
                    'completed_at_human' => $p->completed_at?->translatedFormat('d M Y') ?? $p->completed_at?->format('d M Y'),
                    'terminated_at_human' => $p->terminated_at?->translatedFormat('d M Y') ?? $p->terminated_at?->format('d M Y'),
                    'latest_progress' => (int) ($p->updates->first()?->progress_percentage ?? 0),
                    'updates_count' => $p->updates->count(),
                    'can_add_update' => $user->can('create', [CollaborationUpdate::class, $p])
                        && $p->isPartnershipManageable(),
                    'can_record_result' => $user->can('create', [CollaborationResult::class, $p])
                        && $p->canRecordCollaborationResult(),
                    'result' => $p->result ? CollaborationResultController::formatResult($p->result) : null,
                    'updates' => $p->updates
                        ->take(3)
                        ->map(fn (CollaborationUpdate $u): array => CollaborationUpdateController::formatUpdate($u))
                        ->values()
                        ->all(),
                    'bilateral' => [
                        'can_manage' => $canManage,
                        'allowed_next_statuses' => $allowedActions,
                        'has_pending_transition' => $pendingTarget !== null,
                        'pending_transition_status' => $pendingTarget,
                        'pending_transition_label' => $pendingTarget ? $statusService->statusLabel($pendingTarget) : null,
                        'transition_requested_by' => $requestedById,
                        'transition_requested_by_name' => $p->transitionRequester?->name,
                        'transition_requested_by_role' => $requestedByRole,
                        'transition_requested_at_human' => $p->transition_requested_at?->diffForHumans(),
                        'transition_note' => $p->transition_note,
                        'requested_by_me' => $pendingTarget !== null && $requestedById === (int) $user->id,
                        'awaiting_my_confirmation' => $pendingTarget !== null && $canManage && $requestedById !== (int) $user->id,
                        'umkm_confirmed' => $pendingTarget !== null
                            ? $requestedByRole === 'umkm'
                            : in_array($p->status, [
                                CollaborationProposal::STATUS_ONGOING,
                                CollaborationProposal::STATUS_COMPLETED,
                                CollaborationProposal::STATUS_TERMINATED,
                            ], true),
                        'mitra_confirmed' => $pendingTarget !== null
                            ? $requestedByRole === 'mitra'
                            : in_array($p->status, [
                                CollaborationProposal::STATUS_ONGOING,
                                CollaborationProposal::STATUS_COMPLETED,
                                CollaborationProposal::STATUS_TERMINATED,
                            ], true),
                    ],
                ];
            });

        $payload = [
            'partnerships' => $filtered,
            'counts' => $counts,
            'cooperation_types' => CooperationType::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'status' => $statusFilter,
                'search' => $search,
                'cooperation_type_id' => $cooperationTypeId ? (string) $cooperationTypeId : '',
                'period_from' => $periodFrom,
                'period_to' => $periodTo,
            ],
            'user_role' => $user->role,
            'status' => $request->session()->get('status'),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Partnerships/Index', $payload);
    }

    /**
     * Ajukan atau konfirmasi perubahan status kemitraan secara bilateral (FR-17.2).
     */
    public function transition(
        TransitionPartnershipStatusRequest $request,
        CollaborationProposal $proposal,
        PartnershipStatusService $service
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();

        $result = $service->requestOrConfirm(
            $request->user(),
            $proposal,
            $validated['target_status'],
            $validated['note'] ?? null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $result['message'],
                'outcome' => $result['outcome'],
                'proposal' => $result['proposal'],
            ]);
        }

        return redirect()->back()->with('status', $result['message']);
    }

    /**
     * Setujui, tolak, atau batalkan permintaan perubahan status kemitraan tertunda (FR-17.2).
     */
    public function respondTransition(
        RespondPartnershipTransitionRequest $request,
        CollaborationProposal $proposal,
        PartnershipStatusService $service
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $decision = $validated['decision'];
        $note = $validated['note'] ?? null;

        if ($decision === 'approve') {
            if (! $proposal->hasPendingTransition()) {
                throw ValidationException::withMessages([
                    'decision' => 'Tidak ada permintaan perubahan status yang sedang menunggu persetujuan.',
                ]);
            }

            $result = $service->requestOrConfirm(
                $request->user(),
                $proposal,
                $proposal->pending_transition_status,
                $note
            );
            $message = $result['message'];
            $updated = $result['proposal'];
        } elseif ($decision === 'reject') {
            $updated = $service->rejectTransition($request->user(), $proposal, $note);
            $message = 'Permintaan perubahan status kemitraan telah ditolak.';
        } else {
            $updated = $service->cancelTransition($request->user(), $proposal);
            $message = 'Permintaan perubahan status kemitraan berhasil dibatalkan.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'proposal' => $updated,
            ]);
        }

        return redirect()->back()->with('status', $message);
    }
}
