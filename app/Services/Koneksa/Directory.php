<?php

namespace App\Services\Koneksa;

use App\Models\Business;
use App\Models\BusinessNeed;
use App\Models\CollaborationProposal;
use App\Models\PartnerProfile;
use App\Models\User;
use App\Support\Org;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Direktori publik & profil antar pihak (FR-10, FR-11, FR-23.2). Hanya membaca kolom publik.
 */
class Directory
{
    /** UMKM yang tampil publik: terpublikasi dan akun pemilik aktif. */
    public function visibleUmkm(): Builder
    {
        return Business::query()
            ->whereNotNull('published_at')
            ->whereHas('user', fn ($q) => $q->where('account_status', User::STATUS_ENABLED));
    }

    public function visibleMitra(): Builder
    {
        return PartnerProfile::query()
            ->whereNotNull('published_at')
            ->whereHas('user', fn ($q) => $q->where('account_status', User::STATUS_ENABLED));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function search(array $filters, int $pageSize = 12): array
    {
        $query = $this->visibleUmkm()->with('category');
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $q = mb_substr($q, 0, 100);
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('description', 'like', "%{$q}%"));
        }
        if ($category = $filters['category'] ?? null) {
            $query->whereHas('category', fn ($c) => $c->where('name', $category));
        }
        if ($city = $filters['city'] ?? null) {
            $query->where(fn ($w) => $w->where('city', $city)->orWhere(fn ($x) => $x->whereNull('city')->where('district', $city)));
        }
        if (($filters['verified'] ?? null) === '1') {
            $query->whereNotNull('verified_at');
        }
        if ($needType = $filters['needType'] ?? null) {
            $query->whereHas('needs', fn ($n) => $n->where('status', BusinessNeed::STATUS_OPEN)
                ->whereHas('cooperationType', fn ($t) => $t->where('slug', $needType)));
        }

        $page = max(1, (int) ($filters['page'] ?? 1));
        $total = (clone $query)->count();
        $rows = $query
            ->orderByRaw('verified_at is null')
            ->orderBy('name')
            ->with([
                'needs' => fn ($n) => $n->where('status', BusinessNeed::STATUS_OPEN)->with('cooperationType'),
                'products' => fn ($p) => $p->whereNull('archived_at')->orderBy('name'),
            ])
            ->forPage($page, $pageSize)
            ->get();

        return [
            'total' => $total,
            'page' => $page,
            'pageSize' => $pageSize,
            'items' => $rows->map(fn (Business $b) => [
                ...Org::publicColumns($b),
                'openNeedTypes' => $b->needs->map(fn ($n) => Presenter::collabType($n->cooperationType))->unique()->values()->all(),
                'productCount' => $b->products->count(),
                'coverUrl' => Org::imageUrl($b->products->firstWhere('image_path', '!=', null)?->image_path),
            ])->all(),
        ];
    }

    /**
     * @return array{categories: array<int, array{value: string, count: int}>, cities: array<int, array{value: string, count: int}>}
     */
    public function facets(): array
    {
        $rows = $this->visibleUmkm()->with('category')->get(['id', 'business_category_id', 'city', 'district']);
        $group = fn ($values) => $values->filter()->countBy()->sortKeys()
            ->map(fn ($n, $v) => ['value' => (string) $v, 'count' => $n])->values()->all();

        return [
            'categories' => $group($rows->map(fn ($b) => $b->category?->name)),
            'cities' => $group($rows->map(fn ($b) => $b->city ?? $b->district)),
        ];
    }

    /**
     * Produk aktif & kebutuhan terbuka sebuah UMKM (data publik).
     *
     * @return array{products: array<int, mixed>, needs: array<int, mixed>}
     */
    public function catalog(Business $business): array
    {
        return [
            'products' => $business->products()->whereNull('archived_at')->with('variants')->orderBy('name')->get()
                ->map(fn ($p) => Presenter::product($p))->all(),
            'needs' => $business->needs()->where('status', BusinessNeed::STATUS_OPEN)->with('cooperationType')
                ->latest()->get()->map(fn ($n) => Presenter::need($n))->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function publicProfile(string $slug): array
    {
        $business = $this->visibleUmkm()
            ->with('category')
            ->where(function (Builder $q) use ($slug): void {
                $q->where('slug', $slug);
                if (preg_match('/^u(\d+)$/', $slug, $m)) {
                    $q->orWhere(fn (Builder $fallback) => $fallback
                        ->whereKey($m[1])
                        ->where(fn (Builder $empty) => $empty->whereNull('slug')->orWhere('slug', '')));
                }
            })
            ->firstOrFail();

        return [...Org::publicColumns($business), ...$this->catalog($business), 'performance' => $this->performance($business)];
    }

    /**
     * FR-22.2: indikator performa sesuai izin UMKM; null bila UMKM menyembunyikannya.
     *
     * @return array{activeProducts: ?int, completedSales: ?int, completedPartnerships: int, joinedSince: ?string}|null
     */
    public function performance(Business $business): ?array
    {
        $c = Org::performanceConfig($business);
        if (! $c['showStats']) {
            return null;
        }

        return [
            'activeProducts' => $c['showProducts'] ? $business->products()->whereNull('archived_at')->count() : null,
            'completedSales' => $c['showSales'] ? $business->sales()->where('status', 'recorded')->count() : null,
            'completedPartnerships' => $business->collaborationProposals()
                ->where('status', CollaborationProposal::STATUS_COMPLETED)->count(),
            'joinedSince' => $business->created_at?->toIso8601String(),
        ];
    }

    /**
     * Profil pihak lawan dalam proposal/kemitraan: tidak dibatasi status publikasi, tetap kolom publik.
     *
     * @return array<string, mixed>
     */
    public function counterpartProfile(Business|PartnerProfile $org): array
    {
        $catalog = $org instanceof Business
            ? [...$this->catalog($org), 'performance' => $this->performance($org)]
            : ['products' => [], 'needs' => []];

        return [...Org::publicColumns($org), ...$catalog];
    }

    /**
     * @return array{umkm: int, mitra: int, ongoing: int, completed: int}
     */
    public function publicStats(): array
    {
        $counts = CollaborationProposal::query()->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status');

        return [
            'umkm' => $this->visibleUmkm()->count(),
            'mitra' => $this->visibleMitra()->count(),
            'ongoing' => (int) ($counts[CollaborationProposal::STATUS_ONGOING] ?? 0),
            'completed' => (int) ($counts[CollaborationProposal::STATUS_COMPLETED] ?? 0),
        ];
    }
}
