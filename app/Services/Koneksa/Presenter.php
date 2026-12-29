<?php

namespace App\Services\Koneksa;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessNeed;
use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\CooperationType;
use App\Models\PartnerProfile;
use App\Models\Product;
use App\Support\Org;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Mengubah model Eloquent menjadi bentuk data yang dipakai halaman React
 * (mengikuti kontrak referensi koneksa-app-main) tanpa membocorkan kolom internal.
 */
class Presenter
{
    public const STALLED_DAYS = 14;

    /** Relasi minimum agar presenter tidak memicu N+1. */
    public const PROPOSAL_WITH = [
        'business.category', 'business.user', 'partnerProfile.user', 'cooperationType', 'need', 'updates',
    ];

    public static function collabType(?CooperationType $type): string
    {
        return $type?->slug ?: 'lainnya';
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function orgSummary(Business|PartnerProfile|null $org): ?array
    {
        if (! $org) {
            return null;
        }

        return [
            'id' => Org::id($org),
            'type' => Org::type($org),
            'name' => Org::name($org),
            'slug' => (string) $org->slug,
            'category' => Org::category($org) ?? 'Lainnya',
            'city' => self::resolveOrgCity($org),
            'logoUrl' => Org::imageUrl($org->logo_path),
            'status' => Org::isPublished($org) ? 'published' : 'draft',
            'verifiedAt' => $org->verified_at?->toIso8601String(),
        ];
    }

    public static function proposalStatus(CollaborationProposal $p): string
    {
        return $p->isPartnership() ? 'accepted' : $p->status;
    }

    /**
     * @return array<string, mixed>
     */
    public static function proposal(CollaborationProposal $p, Business|PartnerProfile|null $viewer): array
    {
        $senderIsUmkm = $p->senderParty() === 'umkm';
        $sender = $senderIsUmkm ? $p->business : $p->partnerProfile;
        $receiver = $senderIsUmkm ? $p->partnerProfile : $p->business;
        $viewerId = $viewer ? Org::id($viewer) : null;

        return [
            'id' => (string) $p->id,
            'senderOrgId' => Org::id($sender),
            'receiverOrgId' => Org::id($receiver),
            'needId' => $p->business_need_id ? (string) $p->business_need_id : null,
            'senderUserId' => (string) $p->initiated_by,
            'type' => self::collabType($p->cooperationType),
            'title' => $p->title,
            'message' => $p->description,
            'region' => $p->region,
            'volume' => $p->volume,
            'pricingTerms' => $p->pricing_terms,
            'durationMonths' => $p->duration_months,
            'targetStart' => $p->target_start?->toDateString(),
            'status' => self::proposalStatus($p),
            'responseNote' => $p->response_note,
            'respondedBy' => $p->responded_by ? (string) $p->responded_by : null,
            'respondedAt' => $p->responded_at?->toIso8601String(),
            'createdAt' => $p->created_at?->toIso8601String(),
            'direction' => $viewerId && Org::id($receiver) === $viewerId ? 'inbox' : 'outbox',
            'sender' => self::orgSummary($sender),
            'receiver' => self::orgSummary($receiver),
            'needTitle' => $p->need?->title,
        ];
    }

    public static function lastActivity(CollaborationProposal $p): Carbon
    {
        return $p->last_activity_at ?? $p->responded_at ?? $p->updated_at ?? now();
    }

    public static function isStalled(CollaborationProposal $p): bool
    {
        return $p->partnershipStatus() === 'ongoing'
            && self::lastActivity($p)->lt(now()->subDays(self::STALLED_DAYS));
    }

    /**
     * @return array<string, mixed>
     */
    public static function partnership(CollaborationProposal $p): array
    {
        $status = $p->partnershipStatus();
        $latestPct = $p->relationLoaded('updates')
            ? $p->updates->sortByDesc('created_at')->first()?->progress_percentage
            : $p->updates()->latest('created_at')->value('progress_percentage');

        return [
            'id' => (string) $p->id,
            'proposalId' => (string) $p->id,
            'umkmOrgId' => Org::id($p->business),
            'mitraOrgId' => Org::id($p->partnerProfile),
            'type' => self::collabType($p->cooperationType),
            'title' => $p->title,
            'status' => $status,
            'currentVersion' => (int) $p->current_agreement_version,
            'completionRound' => (int) $p->completion_round,
            'completionRequestedBy' => self::resolveCompletionRequestedBy($p, $status),
            'lastActivityAt' => self::lastActivity($p)->toIso8601String(),
            'startedAt' => $p->started_at?->toIso8601String(),
            'completedAt' => $p->completed_at?->toIso8601String(),
            'cancelledAt' => ($p->cancelled_at ?? $p->terminated_at)?->toIso8601String(),
            'createdAt' => ($p->responded_at ?? $p->created_at)?->toIso8601String(),
            'umkm' => self::orgSummary($p->business),
            'mitra' => self::orgSummary($p->partnerProfile),
            'progressPct' => $status === 'completed' ? 100 : (int) ($latestPct ?? 0),
            'stalled' => self::isStalled($p),
        ];
    }

    /**
     * Detail kemitraan untuk peserta (viewerParty) atau Pemda (read-only, viewerParty null).
     *
     * @return array<string, mixed>
     */
    public static function partnershipDetail(CollaborationProposal $p, ?string $viewerParty): array
    {
        $p->loadMissing(['agreementVersions', 'approvals', 'updates', 'result']);

        return [
            ...self::partnership($p),
            'versions' => self::agreementVersions($p),
            'approvals' => self::partnershipApprovals($p),
            'progress' => self::progressUpdates($p),
            'result' => self::partnershipResult($p->result),
            'timeline' => self::partnershipTimeline($p),
            'viewer' => [
                'orgId' => $viewerParty ? self::orgIdForParty($p, $viewerParty) : null,
                'side' => $viewerParty,
                'readOnly' => $viewerParty === null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function product(Product $product, bool $includeInventory = false): array
    {
        $variants = ($product->relationLoaded('variants') ? $product->variants : $product->variants()->get())->sortBy('id')->values();
        $variant = $variants->first();

        return [
            'id' => (string) $product->id,
            'orgId' => 'u'.$product->business_id,
            'name' => $product->name,
            'priceIdr' => (float) ($variant?->selling_price ?? 0),
            ...($includeInventory ? ['variants' => $variants->map(fn ($v) => [
                'id' => (string) $v->id,
                'variant_key' => $v->variant_key,
                'selling_price' => $v->selling_price,
                'low_stock_threshold' => $v->low_stock_threshold,
                'stock_quantity' => $v->stock_quantity,
                'stock_status' => $product->archived_at ? 'archived' : $v->stock_status,
                'sku' => $v->sku, 'size' => $v->size, 'color' => $v->color,
            ])->all()] : []),
            'unit' => $product->unit ?? 'pcs',
            'description' => (string) ($product->description ?? ''),
            'imageUrl' => Org::imageUrl($product->image_path),
            'minOrderQty' => $product->min_order_qty,
            'wholesalePriceIdr' => $product->wholesale_price !== null ? (int) round((float) $product->wholesale_price) : null,
            'netContent' => $product->net_content,
            'shelfLife' => $product->shelf_life,
            'leadTimeDays' => $product->lead_time_days,
            'archivedAt' => $product->archived_at?->toIso8601String(),
            'createdAt' => $product->created_at?->toIso8601String(),
            'updatedAt' => $product->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function need(BusinessNeed $need): array
    {
        return [
            'id' => (string) $need->id,
            'orgId' => 'u'.$need->business_id,
            'type' => self::collabType($need->cooperationType),
            'title' => $need->title,
            'description' => $need->description,
            'volume' => $need->volume,
            'region' => $need->region,
            'budget' => $need->budget,
            'deadline' => $need->deadline?->toDateString(),
            'status' => $need->status,
            'createdAt' => $need->created_at?->toIso8601String(),
            'updatedAt' => $need->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Rekam jejak kemitraan per organisasi: total, aktif, selesai.
     *
     * @param  Collection<int, CollaborationProposal>  $partnerships
     * @return array{total: int, active: int, completed: int}
     */
    public static function track(Collection $partnerships): array
    {
        return [
            'total' => $partnerships->count(),
            'active' => $partnerships->filter(fn ($p) => in_array($p->partnershipStatus(), ['ongoing', 'completion_requested'], true))->count(),
            'completed' => $partnerships->filter(fn ($p) => $p->status === CollaborationProposal::STATUS_COMPLETED)->count(),
        ];
    }

    private static function resolveOrgCity(Business|PartnerProfile $org): string
    {
        if ($org->city) {
            return $org->city;
        }

        if ($org instanceof Business && $org->district) {
            return $org->district;
        }

        return '-';
    }

    private static function resolveCompletionRequestedBy(CollaborationProposal $p, string $status): ?string
    {
        if ($status !== 'completion_requested' || ! $p->transition_requested_by) {
            return null;
        }

        return self::orgIdForParty($p, $p->partyOfUserId($p->transition_requested_by));
    }

    private static function orgIdForParty(CollaborationProposal $p, string $party): string
    {
        return Org::id($p->organizationOfParty($party));
    }

    private static function partnershipTimeline(CollaborationProposal $p): Collection
    {
        return AuditLog::query()
            ->where('auditable_type', $p->getMorphClass())
            ->where('auditable_id', $p->id)
            ->where('module', 'collaboration')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => (string) $log->id,
                'action' => $log->action,
                'actorOrgId' => in_array($log->actor_role, ['umkm', 'mitra'], true)
                    ? self::orgIdForParty($p, $log->actor_role)
                    : null,
                'actorRole' => $log->actor_role,
                'meta' => $log->metadata,
                'createdAt' => $log->created_at?->toIso8601String(),
            ])
            ->values();
    }

    private static function agreementVersions(CollaborationProposal $p): Collection
    {
        return $p->agreementVersions->map(fn ($v): array => [
            'id' => (string) $v->id,
            'partnershipId' => (string) $p->id,
            'version' => $v->version,
            'summary' => $v->summary,
            'scope' => $v->scope,
            'startDate' => $v->start_date?->toDateString(),
            'endDate' => $v->end_date?->toDateString(),
            'targets' => $v->targets,
            'createdByOrgId' => self::orgIdForParty($p, $v->created_by_party),
            'createdBy' => (string) $v->created_by,
            'createdAt' => $v->created_at?->toIso8601String(),
        ])->values();
    }

    private static function partnershipApprovals(CollaborationProposal $p): Collection
    {
        return $p->approvals->sortBy('created_at')->map(fn ($a): array => [
            'subject' => $a->subject,
            'version' => $a->version,
            'orgId' => self::orgIdForParty($p, $a->party),
            'createdAt' => $a->created_at?->toIso8601String(),
        ])->values();
    }

    private static function progressUpdates(CollaborationProposal $p): Collection
    {
        return $p->updates->sortByDesc('created_at')->map(fn ($u): array => [
            'id' => (string) $u->id,
            'partnershipId' => (string) $p->id,
            'orgId' => self::orgIdForParty($p, $p->partyOfUserId($u->created_by)),
            'authorId' => (string) $u->created_by,
            'title' => $u->activity_title,
            'note' => $u->progress_note,
            'progressPct' => (int) $u->progress_percentage,
            'createdAt' => $u->created_at?->toIso8601String(),
        ])->values();
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function partnershipResult(?CollaborationResult $result): ?array
    {
        if (! $result) {
            return null;
        }

        return [
            'summary' => $result->result_summary,
            'realization' => $result->activity_realization,
            'declaredValueIdr' => (int) $result->declared_value,
            'achievementStatus' => $result->achievement_status,
            'achievementPercentage' => $result->achievement_percentage,
            'createdAt' => $result->created_at?->toIso8601String(),
            'updatedAt' => $result->updated_at?->toIso8601String(),
        ];
    }
}
