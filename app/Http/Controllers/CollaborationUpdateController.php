<?php

namespace App\Http\Controllers;

use App\Http\Requests\Partnership\StoreCollaborationUpdateRequest;
use App\Models\AuditLog;
use App\Models\CollaborationProposal;
use App\Models\CollaborationUpdate;
use App\Services\AuditLogService;
use App\Services\PartnershipStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CollaborationUpdateController extends Controller
{
    /**
     * Tampilkan riwayat perkembangan progres & aktivitas kemitraan secara kronologis (FR-25.2).
     */
    public function index(
        Request $request,
        CollaborationProposal $proposal,
        PartnershipStatusService $statusService
    ): Response|JsonResponse {
        Gate::authorize('viewAny', [CollaborationUpdate::class, $proposal]);

        $proposal->load([
            'business.category',
            'business.user:id,name',
            'partnerProfile.user:id,name',
            'cooperationType:id,name',
            'digitalOffering:id,title',
            'collaboration',
            'updates.author:id,name,role',
        ]);

        $user = $request->user();
        $updates = $proposal->updates->map(fn (CollaborationUpdate $u): array => self::formatUpdate($u))->values()->all();
        $latestProgress = $proposal->updates->first()?->progress_percentage ?? 0;
        $collaboration = $proposal->collaboration;
        $periodStart = $proposal->period_start ?? $collaboration?->period_start;
        $periodEnd = $proposal->period_end ?? $collaboration?->period_end;

        $payload = [
            'partnership' => [
                'id' => $proposal->id,
                'title' => $proposal->title,
                'description' => $proposal->description,
                'status' => $proposal->status,
                'status_label' => $statusService->statusLabel($proposal->status),
                'status_tone' => match ($proposal->status) {
                    CollaborationProposal::STATUS_ACCEPTED => 'info',
                    CollaborationProposal::STATUS_ONGOING => 'primary',
                    CollaborationProposal::STATUS_COMPLETED => 'success',
                    CollaborationProposal::STATUS_TERMINATED => 'danger',
                    default => 'neutral',
                },
                'cooperation_type' => $proposal->cooperationType?->only(['id', 'name']),
                'digital_offering' => $proposal->digitalOffering?->only(['id', 'title']),
                'business' => $proposal->business ? [
                    'id' => $proposal->business->id,
                    'name' => $proposal->business->name,
                    'district' => $proposal->business->district,
                    'category_name' => $proposal->business->category?->name,
                ] : null,
                'partner' => $proposal->partnerProfile ? [
                    'id' => $proposal->partnerProfile->id,
                    'organization_name' => $proposal->partnerProfile->organization_name,
                    'industry' => $proposal->partnerProfile->industry,
                ] : null,
                'agreement_summary' => $proposal->agreement_summary ?: $collaboration?->agreement_summary,
                'target_goals' => $proposal->target_goals ?: ($collaboration?->target_goals ?: $collaboration?->target_kpi),
                'period_start' => $periodStart?->translatedFormat('d M Y'),
                'period_end' => $periodEnd?->translatedFormat('d M Y'),
                'started_at_human' => $proposal->started_at?->translatedFormat('d M Y') ?? $proposal->started_at?->format('d M Y'),
                'completed_at_human' => $proposal->completed_at?->translatedFormat('d M Y') ?? $proposal->completed_at?->format('d M Y'),
                'latest_progress' => (int) $latestProgress,
                'can_add_update' => $user->can('create', [CollaborationUpdate::class, $proposal])
                    && $proposal->isPartnershipManageable(),
            ],
            'updates' => $updates,
            'user_role' => $user->role,
            'status' => $request->session()->get('status'),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Partnerships/Updates', $payload);
    }

    /**
     * Tambahkan catatan perkembangan progres baru pada kemitraan aktif (FR-25.1).
     */
    public function store(
        StoreCollaborationUpdateRequest $request,
        CollaborationProposal $proposal,
        AuditLogService $auditLogService
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $actor = $request->user();

        $update = DB::transaction(function () use ($actor, $proposal, $validated, $auditLogService): CollaborationUpdate {
            $locked = CollaborationProposal::query()
                ->whereKey($proposal->id)
                ->with(['business', 'partnerProfile'])
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize('create', [CollaborationUpdate::class, $locked]);

            if (! $locked->isPartnershipManageable()) {
                throw ValidationException::withMessages([
                    'collaboration_update' => 'Catatan perkembangan hanya dapat ditambahkan pada kemitraan yang masih aktif.',
                ]);
            }

            $created = $locked->updates()->create([
                'created_by' => $actor->id,
                'activity_title' => $validated['activity_title'],
                'progress_note' => $validated['progress_note'],
                'progress_percentage' => (int) $validated['progress_percentage'],
                'attachment_path' => isset($validated['attachment_path']) && trim((string) $validated['attachment_path']) !== ''
                    ? trim((string) $validated['attachment_path'])
                    : null,
                'created_at' => now(),
            ]);

            $auditLogService->log(
                AuditLog::MODULE_COLLABORATION,
                'collaboration.progress_updated',
                "Catatan perkembangan \"{$created->activity_title}\" ({$created->progress_percentage}%) ditambahkan pada kemitraan #{$locked->id}.",
                $locked,
                [
                    'update_id' => $created->id,
                    'progress_percentage' => $created->progress_percentage,
                ],
                $actor
            );

            return $created->load('author:id,name,role');
        }, attempts: 3);

        $message = 'Catatan perkembangan progres kemitraan berhasil ditambahkan.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'update' => self::formatUpdate($update),
            ], 201);
        }

        return redirect()->back()->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    public static function formatUpdate(CollaborationUpdate $update): array
    {
        $role = $update->author?->role;

        return [
            'id' => $update->id,
            'activity_title' => $update->activity_title,
            'progress_note' => $update->progress_note,
            'progress_percentage' => (int) $update->progress_percentage,
            'attachment_path' => $update->attachment_path,
            'created_at' => $update->created_at?->toIso8601String(),
            'created_at_formatted' => $update->created_at?->translatedFormat('d M Y, H:i') ?? $update->created_at?->format('d M Y, H:i'),
            'created_at_human' => $update->created_at?->diffForHumans(),
            'author' => [
                'id' => $update->author?->id,
                'name' => $update->author?->name ?? 'Pengguna',
                'role' => $role,
                'role_label' => match ($role) {
                    'umkm' => 'UMKM',
                    'mitra' => 'Mitra Industri',
                    default => ucfirst((string) $role),
                },
            ],
        ];
    }
}
