<?php

namespace App\Http\Controllers;

use App\Http\Requests\Partnership\StoreCollaborationResultRequest;
use App\Models\AuditLog;
use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\CooperationType;
use App\Services\AuditLogService;
use App\Services\PartnershipStatusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CollaborationResultController extends Controller
{
    /**
     * Tampilkan catatan hasil kolaborasi & form pencatatan untuk kemitraan (FR-30.1).
     */
    public function show(
        Request $request,
        CollaborationProposal $proposal,
        PartnershipStatusService $statusService
    ): Response|JsonResponse {
        Gate::authorize('viewAny', [CollaborationResult::class, $proposal]);

        $proposal->load([
            'business.category',
            'partnerProfile',
            'cooperationType:id,name',
            'digitalOffering:id,title',
            'collaboration',
            'result.recorder:id,name,role',
            'result.updater:id,name,role',
        ])->loadCount('updates');

        $user = $request->user();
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
                'status_tone' => self::statusTone($proposal->status),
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
                'target_goals' => $proposal->target_goals ?: $collaboration?->effective_target,
                'period_start' => $periodStart?->translatedFormat('d M Y'),
                'period_end' => $periodEnd?->translatedFormat('d M Y'),
                'started_at_human' => $proposal->started_at?->translatedFormat('d M Y') ?? $proposal->started_at?->format('d M Y'),
                'completed_at_human' => $proposal->completed_at?->translatedFormat('d M Y') ?? $proposal->completed_at?->format('d M Y'),
                'updates_count' => (int) ($proposal->updates_count ?? 0),
                'can_record_result' => $user->can('create', [CollaborationResult::class, $proposal])
                    && $proposal->canRecordCollaborationResult(),
            ],
            'result' => $proposal->result ? self::formatResult($proposal->result) : null,
            'achievement_options' => [
                ['value' => CollaborationResult::ACHIEVEMENT_ACHIEVED, 'label' => 'Target Tercapai'],
                ['value' => CollaborationResult::ACHIEVEMENT_PARTIAL, 'label' => 'Tercapai Sebagian'],
                ['value' => CollaborationResult::ACHIEVEMENT_NOT_ACHIEVED, 'label' => 'Belum Tercapai'],
            ],
            'user_role' => $user->role,
            'status' => $request->session()->get('status'),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Partnerships/Result', $payload);
    }

    /**
     * Catat atau perbarui hasil kolaborasi, realisasi kegiatan, dan pencapaian target (FR-30.1).
     */
    public function store(
        StoreCollaborationResultRequest $request,
        CollaborationProposal $proposal,
        AuditLogService $auditLogService
    ): RedirectResponse|JsonResponse {
        $validated = $request->validated();
        $actor = $request->user();

        [$result, $isUpdate] = DB::transaction(function () use ($actor, $proposal, $validated, $auditLogService): array {
            $locked = CollaborationProposal::query()
                ->whereKey($proposal->id)
                ->with(['business', 'partnerProfile'])
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize('create', [CollaborationResult::class, $locked]);

            if (! $locked->canRecordCollaborationResult()) {
                throw ValidationException::withMessages([
                    'collaboration_result' => 'Hasil kolaborasi hanya dapat dicatat pada kemitraan yang sedang berjalan atau sudah selesai.',
                ]);
            }

            $existing = $locked->result()->first();
            $isUpdate = $existing !== null;
            $evaluationNote = isset($validated['evaluation_note']) && trim((string) $validated['evaluation_note']) !== ''
                ? trim((string) $validated['evaluation_note'])
                : null;
            $percentage = isset($validated['achievement_percentage']) && $validated['achievement_percentage'] !== ''
                ? (int) $validated['achievement_percentage']
                : null;

            $attributes = [
                'result_summary' => trim((string) $validated['result_summary']),
                'activity_realization' => trim((string) $validated['activity_realization']),
                'target_achievement' => trim((string) $validated['target_achievement']),
                'achievement_status' => $validated['achievement_status'],
                'achievement_percentage' => $percentage,
                'evaluation_note' => $evaluationNote,
                'updated_by' => $actor->id,
            ];

            if ($existing) {
                $existing->update($attributes);
                $saved = $existing->fresh();
            } else {
                $saved = $locked->result()->create([
                    ...$attributes,
                    'recorded_by' => $actor->id,
                    'recorded_at' => now(),
                ]);
            }

            $auditLogService->log(
                AuditLog::MODULE_COLLABORATION,
                $isUpdate ? 'collaboration.result_updated' : 'collaboration.result_recorded',
                ($isUpdate ? 'Catatan hasil kolaborasi diperbarui' : 'Catatan hasil kolaborasi dicatat')
                    ." untuk kemitraan #{$locked->id} ({$saved->achievementLabel()}).",
                $locked,
                [
                    'result_id' => $saved->id,
                    'achievement_status' => $saved->achievement_status,
                    'achievement_percentage' => $saved->achievement_percentage,
                ],
                $actor
            );

            return [$saved->load(['recorder:id,name,role', 'updater:id,name,role']), $isUpdate];
        }, attempts: 3);

        $message = $isUpdate
            ? 'Catatan hasil kolaborasi berhasil diperbarui.'
            : 'Hasil kolaborasi dan pencapaian target berhasil dicatat.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'result' => self::formatResult($result),
            ], $isUpdate ? 200 : 201);
        }

        return redirect()->back()->with('status', $message);
    }

    /**
     * Tampilkan rekap hasil kemitraan sebagai bahan evaluasi pemberdayaan UMKM oleh Pemda (FR-30.2 / BR-13).
     */
    public function recap(Request $request, PartnershipStatusService $statusService): Response|JsonResponse
    {
        Gate::authorize('recap', CollaborationResult::class);

        $officialStatuses = [
            CollaborationProposal::STATUS_ACCEPTED,
            CollaborationProposal::STATUS_ONGOING,
            CollaborationProposal::STATUS_COMPLETED,
            CollaborationProposal::STATUS_TERMINATED,
        ];

        $allowedAchievementFilters = [
            'all',
            'recorded',
            'unrecorded',
            CollaborationResult::ACHIEVEMENT_ACHIEVED,
            CollaborationResult::ACHIEVEMENT_PARTIAL,
            CollaborationResult::ACHIEVEMENT_NOT_ACHIEVED,
        ];

        $allowedPartnershipFilters = ['all', ...$officialStatuses];

        $achievementFilter = in_array($request->input('achievement_status'), $allowedAchievementFilters, true)
            ? (string) $request->input('achievement_status')
            : 'all';
        $partnershipFilter = in_array($request->input('partnership_status'), $allowedPartnershipFilters, true)
            ? (string) $request->input('partnership_status')
            : 'all';
        $cooperationTypeId = $request->filled('cooperation_type_id') && is_numeric($request->input('cooperation_type_id'))
            ? (int) $request->input('cooperation_type_id')
            : null;
        $search = trim((string) $request->input('search', ''));

        $baseQuery = CollaborationProposal::query()
            ->whereIn('status', $officialStatuses)
            ->with([
                'business.category',
                'partnerProfile',
                'cooperationType:id,name',
                'collaboration',
                'result.recorder:id,name,role',
                'result.updater:id,name,role',
            ])
            ->withCount('updates');

        $allOfficial = (clone $baseQuery)->get();
        $recordedCollection = $allOfficial->filter(fn (CollaborationProposal $p): bool => $p->result !== null);

        $counts = [
            'total_official_partnerships' => $allOfficial->count(),
            'ongoing_partnerships' => $allOfficial->where('status', CollaborationProposal::STATUS_ONGOING)->count(),
            'completed_partnerships' => $allOfficial->where('status', CollaborationProposal::STATUS_COMPLETED)->count(),
            'recorded_results' => $recordedCollection->count(),
            'achieved_results' => $recordedCollection->filter(
                fn (CollaborationProposal $p): bool => $p->result?->achievement_status === CollaborationResult::ACHIEVEMENT_ACHIEVED
            )->count(),
            'partial_results' => $recordedCollection->filter(
                fn (CollaborationProposal $p): bool => $p->result?->achievement_status === CollaborationResult::ACHIEVEMENT_PARTIAL
            )->count(),
            'not_achieved_results' => $recordedCollection->filter(
                fn (CollaborationProposal $p): bool => $p->result?->achievement_status === CollaborationResult::ACHIEVEMENT_NOT_ACHIEVED
            )->count(),
        ];

        $cooperationTypes = CooperationType::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $cooperationSummary = $allOfficial
            ->groupBy(fn (CollaborationProposal $p): string => $p->cooperationType?->name ?? 'Lainnya')
            ->map(function ($group, string $name): array {
                $withResult = $group->filter(fn (CollaborationProposal $p): bool => $p->result !== null);

                return [
                    'name' => $name,
                    'total_partnerships' => $group->count(),
                    'recorded_results' => $withResult->count(),
                    'achieved_results' => $withResult->filter(
                        fn (CollaborationProposal $p): bool => $p->result?->achievement_status === CollaborationResult::ACHIEVEMENT_ACHIEVED
                    )->count(),
                ];
            })
            ->sortByDesc('total_partnerships')
            ->values()
            ->all();

        $filtered = (clone $baseQuery)
            ->when($partnershipFilter !== 'all', fn (Builder $q): Builder => $q->where('status', $partnershipFilter))
            ->when($cooperationTypeId !== null, fn (Builder $q): Builder => $q->where('cooperation_type_id', $cooperationTypeId))
            ->when($achievementFilter === 'recorded', fn (Builder $q): Builder => $q->whereHas('result'))
            ->when($achievementFilter === 'unrecorded', fn (Builder $q): Builder => $q->whereDoesntHave('result'))
            ->when(
                in_array($achievementFilter, CollaborationResult::ACHIEVEMENT_STATUSES, true),
                fn (Builder $q): Builder => $q->whereHas(
                    'result',
                    fn (Builder $rq): Builder => $rq->where('achievement_status', $achievementFilter)
                )
            )
            ->when($search !== '', fn (Builder $q): Builder => $q->where(function (Builder $inner) use ($search): void {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhereHas('business', fn (Builder $bq): Builder => $bq->where('name', 'like', "%{$search}%")
                        ->orWhere('district', 'like', "%{$search}%"))
                    ->orWhereHas('partnerProfile', fn (Builder $pq): Builder => $pq->where('organization_name', 'like', "%{$search}%"))
                    ->orWhereHas('result', fn (Builder $rq): Builder => $rq->where('result_summary', 'like', "%{$search}%")
                        ->orWhere('activity_realization', 'like', "%{$search}%")
                        ->orWhere('target_achievement', 'like', "%{$search}%"));
            }))
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString()
            ->through(function (CollaborationProposal $p) use ($statusService): array {
                $collaboration = $p->collaboration;
                $periodStart = $p->period_start ?? $collaboration?->period_start;
                $periodEnd = $p->period_end ?? $collaboration?->period_end;

                return [
                    'id' => $p->id,
                    'title' => $p->title,
                    'status' => $p->status,
                    'status_label' => $statusService->statusLabel($p->status),
                    'status_tone' => self::statusTone($p->status),
                    'cooperation_type' => $p->cooperationType?->only(['id', 'name']),
                    // Hanya data publik/monitoring sesuai kewenangan Pemda (BR-13)
                    'business' => $p->business ? [
                        'id' => $p->business->id,
                        'name' => $p->business->name,
                        'district' => $p->business->district,
                        'category_name' => $p->business->category?->name,
                    ] : null,
                    'partner' => $p->partnerProfile ? [
                        'id' => $p->partnerProfile->id,
                        'organization_name' => $p->partnerProfile->organization_name,
                        'industry' => $p->partnerProfile->industry,
                    ] : null,
                    'target_goals' => $p->target_goals ?: $collaboration?->effective_target,
                    'period_start' => $periodStart?->translatedFormat('d M Y'),
                    'period_end' => $periodEnd?->translatedFormat('d M Y'),
                    'updates_count' => (int) ($p->updates_count ?? 0),
                    'result' => $p->result ? self::formatResult($p->result) : null,
                ];
            });

        $payload = [
            'partnerships' => $filtered,
            'counts' => $counts,
            'cooperation_summary' => $cooperationSummary,
            'cooperation_types' => $cooperationTypes,
            'filters' => [
                'achievement_status' => $achievementFilter,
                'partnership_status' => $partnershipFilter,
                'cooperation_type_id' => $cooperationTypeId ? (string) $cooperationTypeId : '',
                'search' => $search,
            ],
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Pemda/Partnerships/Results', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public static function formatResult(CollaborationResult $result): array
    {
        $recorderRole = $result->recorder?->role;
        $updaterRole = $result->updater?->role;

        return [
            'id' => $result->id,
            'result_summary' => $result->result_summary,
            'activity_realization' => $result->activity_realization,
            'target_achievement' => $result->target_achievement,
            'achievement_status' => $result->achievement_status,
            'achievement_label' => $result->achievementLabel(),
            'achievement_tone' => $result->achievementTone(),
            'achievement_percentage' => $result->achievement_percentage,
            'evaluation_note' => $result->evaluation_note,
            'recorded_at_formatted' => $result->recorded_at?->translatedFormat('d M Y, H:i') ?? $result->recorded_at?->format('d M Y, H:i'),
            'recorded_at_human' => $result->recorded_at?->diffForHumans(),
            'updated_at_formatted' => $result->updated_at?->translatedFormat('d M Y, H:i') ?? $result->updated_at?->format('d M Y, H:i'),
            'recorder' => [
                'id' => $result->recorder?->id,
                'name' => $result->recorder?->name ?? 'Pengguna',
                'role' => $recorderRole,
                'role_label' => self::roleLabel($recorderRole),
            ],
            'updater' => $result->updater ? [
                'id' => $result->updater->id,
                'name' => $result->updater->name,
                'role' => $updaterRole,
                'role_label' => self::roleLabel($updaterRole),
            ] : null,
        ];
    }

    private static function roleLabel(?string $role): string
    {
        return match ($role) {
            'umkm' => 'UMKM',
            'mitra' => 'Mitra Industri',
            default => ucfirst((string) $role),
        };
    }

    private static function statusTone(string $status): string
    {
        return match ($status) {
            CollaborationProposal::STATUS_ACCEPTED => 'info',
            CollaborationProposal::STATUS_ONGOING => 'primary',
            CollaborationProposal::STATUS_COMPLETED => 'success',
            CollaborationProposal::STATUS_REJECTED,
            CollaborationProposal::STATUS_TERMINATED => 'danger',
            default => 'neutral',
        };
    }
}
