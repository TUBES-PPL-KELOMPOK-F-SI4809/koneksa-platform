<?php

namespace App\Services\Koneksa;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\MediationRequest;
use App\Models\PartnerProfile;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Services\AuditLogService;
use App\Support\Org;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Monitoring Pemda (FR-26, FR-27, FR-29) dan tahap pelaku usaha:
 * registered -> onboarded (profil draf) -> published -> verified.
 */
class Monitoring
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly Notifier $notifier,
    ) {}

    public static function stageOf(Business|PartnerProfile|null $org): string
    {
        if (! $org) {
            return 'registered';
        }
        if ($org->verified_at) {
            return 'verified';
        }

        return Org::isPublished($org) ? 'published' : 'onboarded';
    }

    /** Semua kemitraan (proposal yang sudah diterima) beserta relasi untuk presenter. */
    public function partnershipQuery()
    {
        return CollaborationProposal::query()
            ->whereIn('status', [
                CollaborationProposal::STATUS_ACCEPTED, CollaborationProposal::STATUS_ONGOING,
                CollaborationProposal::STATUS_COMPLETED, CollaborationProposal::STATUS_TERMINATED,
            ])
            ->with(Presenter::PROPOSAL_WITH);
    }

    /**
     * @return Collection<int, CollaborationProposal>
     */
    private function sortByActivity(Collection $rows): Collection
    {
        return $rows->sortByDesc(fn ($p) => Presenter::lastActivity($p)->getTimestamp())->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $businesses = Business::query()->with('category')->get();
        $partners = PartnerProfile::query()->get();
        $partnerships = $this->partnershipQuery()->get();
        $statuses = $partnerships->map(fn ($p) => $p->partnershipStatus());
        $users = User::query()->role([User::ROLE_UMKM, User::ROLE_MITRA])->with(['business', 'partnerProfile'])->latest()->get();

        $byStage = $users->groupBy(fn ($u) => $u->role.'|'.self::stageOf(Org::of($u)))
            ->map(fn ($g, $k) => ['role' => explode('|', $k)[0], 'stage' => explode('|', $k)[1], 'count' => $g->count()])
            ->values();

        $results = CollaborationResult::query()
            ->whereHas('collaborationProposal', fn ($q) => $q->where('status', CollaborationProposal::STATUS_COMPLETED));

        return [
            'orgs' => [
                'umkmTotal' => $businesses->count(),
                'umkmPublished' => $businesses->whereNotNull('published_at')->count(),
                'mitraTotal' => $partners->count(),
                'mitraPublished' => $partners->whereNotNull('published_at')->count(),
                'umkmVerified' => $businesses->whereNotNull('verified_at')->count(),
                'mitraVerified' => $partners->whereNotNull('verified_at')->count(),
                'umkmByCategory' => $businesses->groupBy(fn ($b) => $b->category?->name ?? 'Lainnya')
                    ->map(fn ($g, $c) => ['category' => $c, 'count' => $g->count()])
                    ->sortByDesc('count')->values(),
            ],
            'accounts' => [
                'byStage' => $byStage,
                'newLast7Days' => $users->where('created_at', '>=', now()->subDays(7))->count(),
                'latest' => $users->take(6)->map(fn ($u) => [
                    'userId' => (string) $u->id,
                    'name' => $u->name,
                    'role' => $u->role,
                    'registeredAt' => $u->created_at?->toIso8601String(),
                    'stage' => self::stageOf(Org::of($u)),
                    'orgName' => ($org = Org::of($u)) ? Org::name($org) : null,
                ])->values(),
            ],
            'proposals' => CollaborationProposal::query()->get(['status'])
                ->groupBy(fn ($p) => Presenter::proposalStatus($p))
                ->map(fn ($g, $s) => ['status' => $s, 'count' => $g->count()])->values(),
            'partnerships' => [
                'byStatus' => $statuses->countBy()->map(fn ($n, $s) => ['status' => $s, 'count' => $n])->values(),
                'byType' => $partnerships->groupBy(fn ($p) => Presenter::collabType($p->cooperationType))
                    ->map(fn ($g, $t) => ['type' => $t, 'count' => $g->count()])->sortByDesc('count')->values(),
                'stalledCount' => $partnerships->filter(fn ($p) => Presenter::isStalled($p))->count(),
                'monthly' => $partnerships
                    ->filter(fn ($p) => ($p->responded_at ?? $p->created_at)?->gte(now()->startOfMonth()->subMonths(5)))
                    ->groupBy(fn ($p) => ($p->responded_at ?? $p->created_at)->format('Y-m'))
                    ->map(fn ($g, $m) => ['month' => $m, 'count' => $g->count()])->sortBy('month')->values(),
                'completedCount' => (clone $results)->count(),
                'declaredValueIdr' => (int) (clone $results)->sum('declared_value'),
            ],
            // FR-19.1/19.2 (Jira): status verifikasi administratif, program & peserta, mediasi.
            'verifications' => [
                'pending' => VerificationRequest::query()->where('status', 'pending')->count(),
                'approved' => VerificationRequest::query()->where('status', 'approved')->count(),
                'rejected' => VerificationRequest::query()->where('status', 'rejected')->count(),
            ],
            'programs' => [
                'total' => Program::query()->count(),
                'published' => Program::query()->where('status', Program::STATUS_PUBLISHED)->count(),
                'applications' => ProgramApplication::query()->count(),
                'pending' => ProgramApplication::query()->where('status', ProgramApplication::STATUS_PENDING)->count(),
                'participants' => ProgramApplication::query()
                    ->whereIn('status', [ProgramApplication::STATUS_ACCEPTED, ProgramApplication::STATUS_CONFIRMED])->count(),
            ],
            'mediationsOpen' => MediationRequest::query()->whereIn('status', ['pending', 'in_progress'])->count(),
            'stalled' => $partnerships->filter(fn ($p) => Presenter::isStalled($p))
                ->sortBy(fn ($p) => Presenter::lastActivity($p)->getTimestamp())->take(6)
                ->map(fn ($p) => Presenter::partnership($p))->values(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<int, array<string, mixed>>
     */
    public function partnershipList(array $filter): array
    {
        $query = $this->partnershipQuery();
        if ($type = $filter['type'] ?? null) {
            $query->whereHas('cooperationType', fn ($t) => $t->where('slug', $type));
        }
        if ($from = $filter['from'] ?? null) {
            $query->where('created_at', '>=', $from.' 00:00:00');
        }
        if ($to = $filter['to'] ?? null) {
            $query->where('created_at', '<=', $to.' 23:59:59');
        }
        if ($q = trim((string) ($filter['q'] ?? ''))) {
            $query->where(fn ($w) => $w->where('title', 'like', "%{$q}%")
                ->orWhereHas('business', fn ($b) => $b->where('name', 'like', "%{$q}%"))
                ->orWhereHas('partnerProfile', fn ($m) => $m->where('organization_name', 'like', "%{$q}%")));
        }

        $rows = $query->get();
        if ($status = $filter['status'] ?? null) {
            $rows = $rows->filter(fn ($p) => $p->partnershipStatus() === $status);
        }
        if (filter_var($filter['stalledOnly'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $rows = $rows->filter(fn ($p) => Presenter::isStalled($p));
        }

        return $this->sortByActivity($rows)->take(200)->map(fn ($p) => Presenter::partnership($p))->all();
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    public function accountList(array $filter): array
    {
        $query = User::query()->role([User::ROLE_UMKM, User::ROLE_MITRA])
            ->with(['business.category', 'partnerProfile'])->latest();
        if (in_array($filter['role'] ?? null, ['umkm', 'mitra'], true)) {
            $query->where('role', $filter['role']);
        }
        if ($q = trim((string) ($filter['q'] ?? ''))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")
                ->orWhereHas('business', fn ($b) => $b->where('name', 'like', "%{$q}%"))
                ->orWhereHas('partnerProfile', fn ($m) => $m->where('organization_name', 'like', "%{$q}%")));
        }

        $users = $query->limit(300)->get();
        $stages = $users->map(fn ($u) => self::stageOf(Org::of($u)))->countBy();
        if ($stage = $filter['stage'] ?? null) {
            $users = $users->filter(fn ($u) => self::stageOf(Org::of($u)) === $stage);
        }

        $partnerships = $this->partnershipQuery()->get();

        return [
            'stages' => $stages,
            'items' => $users->map(function (User $u) use ($partnerships) {
                $org = Org::of($u);
                $mine = $this->filterOrgPartnerships($partnerships, $org);

                return [
                    ...$this->accountColumns($u),
                    'stage' => self::stageOf($org),
                    'org' => Presenter::orgSummary($org),
                    'partnerships' => Presenter::track($mine),
                ];
            })->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, CollaborationProposal>  $partnerships
     * @return Collection<int, CollaborationProposal>
     */
    private function filterOrgPartnerships(Collection $partnerships, Business|PartnerProfile|null $org): Collection
    {
        if (! $org) {
            return collect();
        }

        if ($org instanceof Business) {
            return $partnerships->filter(fn ($p) => $p->business_id === $org->id);
        }

        return $partnerships->filter(fn ($p) => $p->partner_profile_id === $org->id);
    }

    /**
     * @return array<string, mixed>
     */
    public function accountDetail(User $user): array
    {
        abort_unless(in_array($user->role, [User::ROLE_UMKM, User::ROLE_MITRA], true), 404, 'Akun tidak ditemukan');
        $org = Org::of($user);
        $timeline = $this->timelineFor($user, $org);
        $base = [...$this->accountColumns($user), 'phone' => $org?->contact_phone, 'stage' => self::stageOf($org),
            'org' => $org ? [...Org::owned($org), 'ownerUserId' => (string) $user->id] : null];

        if (! $org) {
            return [...$base, 'products' => [], 'needs' => [], 'partnerships' => [], 'proposals' => [], 'timeline' => $timeline];
        }

        $column = $org instanceof Business ? 'business_id' : 'partner_profile_id';
        $proposals = CollaborationProposal::query()->where($column, $org->id)->with(['business', 'partnerProfile'])->get();

        return [
            ...$base,
            'products' => $this->orgProducts($org),
            'needs' => $this->orgNeeds($org),
            'partnerships' => $this->sortByActivity($this->partnershipQuery()->where($column, $org->id)->get())
                ->map(fn ($p) => Presenter::partnership($p))->all(),
            'proposals' => $this->proposalStats($proposals, $user->id),
            'timeline' => $timeline,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function orgProducts(Business|PartnerProfile $org): array
    {
        if (! $org instanceof Business) {
            return [];
        }

        return $org->products()->with('variants')->orderBy('name')->get()->map(fn ($p) => [
            'id' => (string) $p->id,
            'name' => $p->name,
            'priceIdr' => Presenter::product($p)['priceIdr'],
            'unit' => $p->unit ?? 'pcs',
            'archivedAt' => $p->archived_at?->toIso8601String(),
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function orgNeeds(Business|PartnerProfile $org): array
    {
        if (! $org instanceof Business) {
            return [];
        }

        return $org->needs()->with('cooperationType')->latest()->get()->map(fn ($n) => Presenter::need($n))->all();
    }

    /**
     * @param  Collection<int, CollaborationProposal>  $proposals
     * @return array<int, array<string, mixed>>
     */
    private function proposalStats(Collection $proposals, int $userId): array
    {
        return $proposals->groupBy(fn ($p) => ($p->initiated_by === $userId ? 'sent' : 'received').'|'.Presenter::proposalStatus($p))
            ->map(fn ($g, $k) => ['direction' => explode('|', $k)[0], 'status' => explode('|', $k)[1], 'count' => $g->count()])
            ->values()->all();
    }

    /**
     * Verifikasi administratif langsung oleh Pemda (melengkapi alur pengajuan FR-21).
     */
    public function setVerified(User $actor, Business|PartnerProfile $org, bool $verified, ?string $note): void
    {
        DB::transaction(function () use ($actor, $org, $verified, $note) {
            if ($verified && ! Org::isPublished($org)) {
                throw new HttpException(422, 'Hanya profil terpublikasi yang dapat diverifikasi.');
            }

            $org->update(['verified_at' => $verified ? now() : null]);

            $action = $verified ? 'organization.verify' : 'organization.unverify';
            $verb = $verified ? 'Memverifikasi ' : 'Mencabut verifikasi ';
            $this->audit->log('verification', $action, $verb.Org::name($org), $org, array_filter(['note' => $note]), $actor);

            $type = $verified ? 'org_verified' : 'org_unverified';
            $title = $verified ? 'Profil Anda terverifikasi Pemda' : 'Verifikasi profil Anda dicabut';
            $body = $this->verificationNotificationBody($verified, $note);
            $this->notifier->toUsers([$org->user], $type, $title, $body, '/app/profil');
        });
    }

    private function verificationNotificationBody(bool $verified, ?string $note): string
    {
        if ($verified) {
            return 'Lencana terverifikasi kini tampil di direktori.';
        }

        return $note ? "Catatan: {$note}" : '';
    }

    /**
     * @return array<string, mixed>
     */
    private function accountColumns(User $u): array
    {
        return [
            'userId' => (string) $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role,
            'emailVerified' => $u->hasVerifiedEmail(),
            'accountStatus' => $u->account_status,
            'registeredAt' => $u->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function timelineFor(User $user, Business|PartnerProfile|null $org): array
    {
        return AuditLog::query()
            ->where(function ($q) use ($user, $org) {
                $q->where(fn ($w) => $w->where('auditable_type', $user->getMorphClass())->where('auditable_id', $user->id));
                if ($org) {
                    $q->orWhere(fn ($w) => $w->where('auditable_type', $org->getMorphClass())->where('auditable_id', $org->id));
                }
            })
            ->orderBy('created_at')
            ->limit(100)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => (string) $log->id,
                'action' => $log->action,
                'actorOrgId' => null,
                'actorRole' => $log->actor_role,
                'meta' => $log->metadata,
                'createdAt' => $log->created_at?->toIso8601String(),
            ])->all();
    }
}
