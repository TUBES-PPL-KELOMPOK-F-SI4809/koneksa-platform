<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCollaborationAgreementRequest;
use App\Models\AuditLog;
use App\Models\Collaboration;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CollaborationController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    /**
     * Tampilkan daftar kemitraan / kesepakatan kerja sama.
     */
    public function index(Request $request): Response|JsonResponse
    {
        Gate::authorize('viewAny', Collaboration::class);

        $user = $request->user();

        $query = Collaboration::query()
            ->with(['proposal.business.category', 'proposal.partnerProfile', 'proposal.initiator', 'cooperationType'])
            ->latest();

        if ($user->isUmkm()) {
            $businessId = $user->business?->id;
            $query->whereHas('proposal', fn ($q) => $q->where('business_id', $businessId));
        } elseif ($user->isMitra()) {
            $partnerId = $user->partnerProfile?->id;
            $query->whereHas('proposal', fn ($q) => $q->where('partner_profile_id', $partnerId));
        }

        $collaborations = $query->get()->map(fn (Collaboration $c) => $this->formatCollaboration($c));

        $payload = [
            'collaborations' => $collaborations,
            'user_role' => $user->role,
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Collaborations/Index', $payload);
    }

    /**
     * Tampilkan form pencatatan kesepakatan kemitraan (FR-24.1).
     */
    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $proposalId = $request->query('proposal_id');

        if (! $proposalId) {
            return redirect()->route('proposals.index')->with('error', 'Pilih proposal yang telah disetujui terlebih dahulu.');
        }

        $proposal = CollaborationProposal::with(['business.category', 'partnerProfile', 'cooperationType', 'collaboration'])->findOrFail($proposalId);

        // Otorisasi: Harus partisipan dan berstatus accepted atau ongoing
        if (! $proposal->isParticipant($user) && ! $user->isAdmin()) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat kesepakatan pada proposal ini.');
        }

        if (! in_array($proposal->status, [CollaborationProposal::STATUS_ACCEPTED, CollaborationProposal::STATUS_ONGOING])) {
            abort(403, 'Kesepakatan hanya dapat dicatat jika proposal berstatus diterima.');
        }

        // Jika kesepakatan sudah ada, langsung arahkan ke halaman detail
        if ($proposal->collaboration) {
            return redirect()->route('collaborations.show', $proposal->collaboration->id);
        }

        return Inertia::render('Collaborations/Create', [
            'proposal' => [
                'id' => $proposal->id,
                'title' => $proposal->title,
                'description' => $proposal->description,
                'status' => $proposal->status,
                'response_note' => $proposal->response_note,
                'cooperation_type' => $proposal->cooperationType ? [
                    'id' => $proposal->cooperationType->id,
                    'name' => $proposal->cooperationType->name,
                ] : null,
                'business' => $proposal->business ? [
                    'id' => $proposal->business->id,
                    'name' => $proposal->business->name,
                    'category_name' => $proposal->business->category?->name,
                ] : null,
                'partner' => $proposal->partnerProfile ? [
                    'id' => $proposal->partnerProfile->id,
                    'organization_name' => $proposal->partnerProfile->organization_name,
                    'industry' => $proposal->partnerProfile->industry,
                ] : null,
            ],
            'cooperation_types' => CooperationType::orderBy('id')->get(['id', 'name']),
            'user_role' => $user->role,
        ]);
    }

    /**
     * Simpan kesepakatan kemitraan baru (FR-24.1) tanpa melompati persetujuan bilateral status berjalan (BR-06).
     */
    public function store(StoreCollaborationAgreementRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $proposalId = $validated['collaboration_proposal_id'] ?? $request->route('proposal')?->id;
        $proposal = CollaborationProposal::findOrFail($proposalId);

        Gate::authorize('create', [Collaboration::class, $proposal]);

        $targetKpi = $validated['target_kpi'] ?? $validated['target_goals'] ?? null;
        $targetGoals = $validated['target_goals'] ?? $validated['target_kpi'] ?? null;
        $cooperationTypeId = $validated['cooperation_type_id'] ?? $proposal->cooperation_type_id;

        $collaboration = DB::transaction(function () use ($user, $proposal, $validated, $targetKpi, $targetGoals, $cooperationTypeId): Collaboration {
            $lockedProposal = CollaborationProposal::query()
                ->whereKey($proposal->id)
                ->lockForUpdate()
                ->firstOrFail();

            $collaborationStatus = match ($lockedProposal->status) {
                CollaborationProposal::STATUS_ONGOING => Collaboration::STATUS_ONGOING,
                CollaborationProposal::STATUS_COMPLETED => Collaboration::STATUS_COMPLETED,
                CollaborationProposal::STATUS_TERMINATED => Collaboration::STATUS_CANCELLED,
                default => Collaboration::STATUS_ACCEPTED,
            };

            $collaboration = Collaboration::updateOrCreate(
                ['collaboration_proposal_id' => $lockedProposal->id],
                [
                    'cooperation_type_id' => $cooperationTypeId,
                    'created_by' => $user->id,
                    'agreement_summary' => $validated['agreement_summary'],
                    'period_start' => $validated['period_start'],
                    'period_end' => $validated['period_end'],
                    'target_kpi' => $targetKpi,
                    'target_goals' => $targetGoals,
                    'status' => $collaborationStatus,
                ]
            );

            // Sinkronkan ringkasan kesepakatan ke proposal agar konsisten dengan modul Status Kemitraan (FR-17.1).
            $lockedProposal->update([
                'cooperation_type_id' => $cooperationTypeId,
                'agreement_summary' => $validated['agreement_summary'],
                'target_goals' => $targetGoals,
                'period_start' => $validated['period_start'],
                'period_end' => $validated['period_end'],
            ]);

            $this->auditLogService->log(
                AuditLog::MODULE_COLLABORATION,
                'collaboration.agreement_recorded',
                "Kesepakatan kemitraan #{$collaboration->id} untuk proposal #{$lockedProposal->id} dicatat.",
                $collaboration,
                [
                    'collaboration_proposal_id' => $lockedProposal->id,
                    'period_start' => $validated['period_start'],
                    'period_end' => $validated['period_end'],
                ],
                $user
            );

            return $collaboration;
        });

        $message = 'Kesepakatan dan target kolaborasi berhasil dicatat.';

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'collaboration' => $this->formatCollaboration($collaboration->fresh(['proposal.business', 'proposal.partnerProfile', 'cooperationType'])),
            ], 201);
        }

        return redirect()->route('collaborations.show', $collaboration)->with('success', $message);
    }

    /**
     * Perbarui rincian klausul, periode, atau target kesepakatan kemitraan (FR-24.1).
     */
    public function update(StoreCollaborationAgreementRequest $request, Collaboration $collaboration): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $collaboration);

        $user = $request->user();
        $validated = $request->validated();
        $proposal = $collaboration->proposal()->firstOrFail();

        if (! in_array($proposal->status, [CollaborationProposal::STATUS_ACCEPTED, CollaborationProposal::STATUS_ONGOING], true)) {
            abort(403, 'Kesepakatan hanya dapat diperbarui pada kemitraan aktif.');
        }

        $targetKpi = $validated['target_kpi'] ?? $validated['target_goals'] ?? null;
        $targetGoals = $validated['target_goals'] ?? $validated['target_kpi'] ?? null;
        $cooperationTypeId = $validated['cooperation_type_id'] ?? $collaboration->cooperation_type_id;

        DB::transaction(function () use ($user, $collaboration, $proposal, $validated, $targetKpi, $targetGoals, $cooperationTypeId): void {
            $collaboration->update([
                'cooperation_type_id' => $cooperationTypeId,
                'agreement_summary' => $validated['agreement_summary'],
                'period_start' => $validated['period_start'],
                'period_end' => $validated['period_end'],
                'target_kpi' => $targetKpi,
                'target_goals' => $targetGoals,
            ]);

            $proposal->update([
                'cooperation_type_id' => $cooperationTypeId,
                'agreement_summary' => $validated['agreement_summary'],
                'target_goals' => $targetGoals,
                'period_start' => $validated['period_start'],
                'period_end' => $validated['period_end'],
            ]);

            $this->auditLogService->log(
                AuditLog::MODULE_COLLABORATION,
                'collaboration.agreement_updated',
                "Kesepakatan kemitraan #{$collaboration->id} diperbarui.",
                $collaboration,
                ['collaboration_proposal_id' => $proposal->id],
                $user
            );
        });

        $message = 'Rincian kesepakatan kemitraan berhasil diperbarui.';

        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'collaboration' => $this->formatCollaboration($collaboration->fresh(['proposal.business.category', 'proposal.partnerProfile', 'proposal.initiator', 'cooperationType'])),
            ]);
        }

        return redirect()->route('collaborations.show', $collaboration)->with('success', $message);
    }

    /**
     * Tampilkan detail kesepakatan kemitraan (FR-24.2).
     */
    public function show(Request $request, Collaboration $collaboration): Response|JsonResponse
    {
        Gate::authorize('view', $collaboration);

        $collaboration->load(['proposal.business.category', 'proposal.partnerProfile', 'proposal.initiator', 'cooperationType', 'creator']);

        $payload = [
            'collaboration' => $this->formatCollaboration($collaboration),
            'cooperation_types' => CooperationType::orderBy('id')->get(['id', 'name']),
            'user_role' => $request->user()->role,
            'can_update' => Gate::allows('update', $collaboration)
                && in_array($collaboration->proposal?->status, [CollaborationProposal::STATUS_ACCEPTED, CollaborationProposal::STATUS_ONGOING], true),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Collaborations/Show', $payload);
    }

    /**
     * Tampilkan detail kesepakatan berdasarkan ID proposal.
     */
    public function showByProposal(Request $request, CollaborationProposal $proposal): Response|JsonResponse|RedirectResponse
    {
        $collaboration = $proposal->collaboration;
        if (! $collaboration) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Kesepakatan belum dicatat untuk proposal ini.'], 404);
            }

            return redirect()->route('collaborations.create', ['proposal_id' => $proposal->id]);
        }

        return $this->show($request, $collaboration);
    }

    /**
     * Simpan kesepakatan berdasarkan rute proposal.
     */
    public function storeByProposal(StoreCollaborationAgreementRequest $request, CollaborationProposal $proposal): RedirectResponse|JsonResponse
    {
        $request->merge(['collaboration_proposal_id' => $proposal->id]);

        return $this->store($request);
    }

    /**
     * Format data kolaborasi agar seragam untuk frontend/JSON.
     */
    private function formatCollaboration(Collaboration $c): array
    {
        return [
            'id' => $c->id,
            'collaboration_proposal_id' => $c->collaboration_proposal_id,
            'agreement_summary' => $c->agreement_summary,
            'period_start' => $c->period_start?->format('Y-m-d'),
            'period_end' => $c->period_end?->format('Y-m-d'),
            'target_kpi' => $c->target_kpi ?: $c->target_goals,
            'target_goals' => $c->target_goals ?: $c->target_kpi,
            'status' => $c->status,
            'status_label' => match ($c->status) {
                'accepted' => 'Siap Dimulai',
                'ongoing' => 'Sedang Berjalan',
                'completed' => 'Selesai',
                'cancelled' => 'Dibatalkan',
                default => ucfirst($c->status),
            },
            'status_tone' => match ($c->status) {
                'accepted' => 'info',
                'ongoing' => 'success',
                'completed' => 'neutral',
                'cancelled' => 'danger',
                default => 'warning',
            },
            'created_at' => $c->created_at?->toIso8601String(),
            'created_at_human' => $c->created_at?->diffForHumans(),
            'cooperation_type' => $c->cooperationType ? [
                'id' => $c->cooperationType->id,
                'name' => $c->cooperationType->name,
            ] : ($c->proposal?->cooperationType ? [
                'id' => $c->proposal->cooperationType->id,
                'name' => $c->proposal->cooperationType->name,
            ] : null),
            'business' => $c->proposal?->business ? [
                'id' => $c->proposal->business->id,
                'name' => $c->proposal->business->name,
                'district' => $c->proposal->business->district,
                'contact_phone' => $c->proposal->business->contact_phone,
                'category_name' => $c->proposal->business->category?->name,
            ] : null,
            'partner' => $c->proposal?->partnerProfile ? [
                'id' => $c->proposal->partnerProfile->id,
                'organization_name' => $c->proposal->partnerProfile->organization_name,
                'industry' => $c->proposal->partnerProfile->industry,
                'contact_phone' => $c->proposal->partnerProfile->contact_phone,
            ] : null,
            'proposal' => $c->proposal ? [
                'id' => $c->proposal->id,
                'title' => $c->proposal->title,
                'description' => $c->proposal->description,
                'status' => $c->proposal->status,
                'responded_at' => $c->proposal->responded_at?->toIso8601String(),
            ] : null,
        ];
    }
}
