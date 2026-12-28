<?php

namespace App\Http\Controllers;

use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\CooperationType;
use App\Services\PartnershipStatusService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CollaborationResultController extends Controller
{
    private const DATE_FORMAT = 'd M Y';

    private const DATE_TIME_FORMAT = 'd M Y, H:i';

    /**
     * @var array<int, string>
     */
    private const OFFICIAL_STATUSES = [
        CollaborationProposal::STATUS_ACCEPTED,
        CollaborationProposal::STATUS_ONGOING,
        CollaborationProposal::STATUS_COMPLETED,
        CollaborationProposal::STATUS_TERMINATED,
    ];

    /**
     * Tampilkan rekap hasil kemitraan sebagai bahan evaluasi pemberdayaan UMKM oleh Pemda (FR-30.2 / BR-13).
     */
    public function recap(Request $request, PartnershipStatusService $statusService): Response|JsonResponse
    {
        Gate::authorize('recap', CollaborationResult::class);

        $filters = $this->extractRecapFilters($request);

        $baseQuery = CollaborationProposal::query()
            ->whereIn('status', self::OFFICIAL_STATUSES)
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

        $filtered = $this->applyRecapFilters(clone $baseQuery, $filters)
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (CollaborationProposal $p): array => $this->formatPartnershipRow($p, $statusService));

        $payload = [
            'partnerships' => $filtered,
            'counts' => $this->buildOfficialCounts($allOfficial),
            'cooperation_summary' => $this->buildCooperationSummary($allOfficial),
            'cooperation_types' => CooperationType::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'achievement_status' => $filters['achievement_status'],
                'partnership_status' => $filters['partnership_status'],
                'cooperation_type_id' => $filters['cooperation_type_id'] ? (string) $filters['cooperation_type_id'] : '',
                'search' => $filters['search'],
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
            'recorded_at_formatted' => self::formatDateTime($result->recorded_at),
            'recorded_at_human' => $result->recorded_at?->diffForHumans(),
            'updated_at_formatted' => self::formatDateTime($result->updated_at),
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

    /**
     * @return array{achievement_status: string, partnership_status: string, cooperation_type_id: ?int, search: string}
     */
    private function extractRecapFilters(Request $request): array
    {
        $allowedAchievementFilters = [
            'all',
            'recorded',
            'unrecorded',
            ...CollaborationResult::ACHIEVEMENT_STATUSES,
        ];
        $allowedPartnershipFilters = ['all', ...self::OFFICIAL_STATUSES];

        $achievement = $request->input('achievement_status');
        $partnership = $request->input('partnership_status');
        $rawTypeId = $request->input('cooperation_type_id');

        return [
            'achievement_status' => in_array($achievement, $allowedAchievementFilters, true)
                ? (string) $achievement
                : 'all',
            'partnership_status' => in_array($partnership, $allowedPartnershipFilters, true)
                ? (string) $partnership
                : 'all',
            'cooperation_type_id' => $request->filled('cooperation_type_id') && is_numeric($rawTypeId)
                ? (int) $rawTypeId
                : null,
            'search' => trim((string) $request->input('search', '')),
        ];
    }

    /**
     * @param  Collection<int, CollaborationProposal>  $allOfficial
     * @return array<string, int>
     */
    private function buildOfficialCounts(Collection $allOfficial): array
    {
        $recordedCollection = $allOfficial->filter(fn (CollaborationProposal $p): bool => $p->result !== null);

        return [
            'total_official_partnerships' => $allOfficial->count(),
            'ongoing_partnerships' => $allOfficial->where('status', CollaborationProposal::STATUS_ONGOING)->count(),
            'completed_partnerships' => $allOfficial->where('status', CollaborationProposal::STATUS_COMPLETED)->count(),
            'recorded_results' => $recordedCollection->count(),
            'achieved_results' => $this->countByAchievement($recordedCollection, CollaborationResult::ACHIEVEMENT_ACHIEVED),
            'partial_results' => $this->countByAchievement($recordedCollection, CollaborationResult::ACHIEVEMENT_PARTIAL),
            'not_achieved_results' => $this->countByAchievement($recordedCollection, CollaborationResult::ACHIEVEMENT_NOT_ACHIEVED),
        ];
    }

    /**
     * @param  Collection<int, CollaborationProposal>  $recordedCollection
     */
    private function countByAchievement(Collection $recordedCollection, string $achievementStatus): int
    {
        return $recordedCollection->filter(
            fn (CollaborationProposal $p): bool => $p->result?->achievement_status === $achievementStatus
        )->count();
    }

    /**
     * @param  Collection<int, CollaborationProposal>  $allOfficial
     * @return array<int, array{name: string, total_partnerships: int, recorded_results: int, achieved_results: int}>
     */
    private function buildCooperationSummary(Collection $allOfficial): array
    {
        return $allOfficial
            ->groupBy(fn (CollaborationProposal $p): string => $p->cooperationType?->name ?? 'Lainnya')
            ->map(function (Collection $group, string $name): array {
                $withResult = $group->filter(fn (CollaborationProposal $p): bool => $p->result !== null);

                return [
                    'name' => $name,
                    'total_partnerships' => $group->count(),
                    'recorded_results' => $withResult->count(),
                    'achieved_results' => $this->countByAchievement($withResult, CollaborationResult::ACHIEVEMENT_ACHIEVED),
                ];
            })
            ->sortByDesc('total_partnerships')
            ->values()
            ->all();
    }

    /**
     * @param  array{achievement_status: string, partnership_status: string, cooperation_type_id: ?int, search: string}  $filters
     */
    private function applyRecapFilters(Builder $query, array $filters): Builder
    {
        $achievement = $filters['achievement_status'];
        $search = $filters['search'];

        return $query
            ->when(
                $filters['partnership_status'] !== 'all',
                fn (Builder $q): Builder => $q->where('status', $filters['partnership_status'])
            )
            ->when(
                $filters['cooperation_type_id'] !== null,
                fn (Builder $q): Builder => $q->where('cooperation_type_id', $filters['cooperation_type_id'])
            )
            ->when($achievement === 'recorded', fn (Builder $q): Builder => $q->whereHas('result'))
            ->when($achievement === 'unrecorded', fn (Builder $q): Builder => $q->whereDoesntHave('result'))
            ->when(
                in_array($achievement, CollaborationResult::ACHIEVEMENT_STATUSES, true),
                fn (Builder $q): Builder => $q->whereHas(
                    'result',
                    fn (Builder $rq): Builder => $rq->where('achievement_status', $achievement)
                )
            )
            ->when($search !== '', fn (Builder $q): Builder => $this->applySearchFilter($q, $search));
    }

    private function applySearchFilter(Builder $query, string $search): Builder
    {
        return $query->where(function (Builder $inner) use ($search): void {
            $inner->where('title', 'like', "%{$search}%")
                ->orWhereHas('business', fn (Builder $bq): Builder => $bq->where('name', 'like', "%{$search}%")
                    ->orWhere('district', 'like', "%{$search}%"))
                ->orWhereHas('partnerProfile', fn (Builder $pq): Builder => $pq->where('organization_name', 'like', "%{$search}%"))
                ->orWhereHas('result', fn (Builder $rq): Builder => $rq->where('result_summary', 'like', "%{$search}%")
                    ->orWhere('activity_realization', 'like', "%{$search}%")
                    ->orWhere('target_achievement', 'like', "%{$search}%"));
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPartnershipRow(CollaborationProposal $p, PartnershipStatusService $statusService): array
    {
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
                'category_name' => $p->business->categoryName(),
            ] : null,
            'partner' => $p->partnerProfile ? [
                'id' => $p->partnerProfile->id,
                'organization_name' => $p->partnerProfile->organization_name,
                'industry' => $p->partnerProfile->industry,
            ] : null,
            'target_goals' => $p->target_goals ?: $collaboration?->effective_target,
            'period_start' => $periodStart?->format(self::DATE_FORMAT),
            'period_end' => $periodEnd?->format(self::DATE_FORMAT),
            'updates_count' => (int) ($p->updates_count ?? 0),
            'result' => $p->result ? self::formatResult($p->result) : null,
        ];
    }

    private static function formatDateTime(?CarbonInterface $dateTime): ?string
    {
        if (! $dateTime) {
            return null;
        }

        return $dateTime->translatedFormat(self::DATE_TIME_FORMAT) ?? $dateTime->format(self::DATE_TIME_FORMAT);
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
