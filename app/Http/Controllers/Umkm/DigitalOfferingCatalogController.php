<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\DigitalOffering;
use App\Models\PartnerProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DigitalOfferingCatalogController extends Controller
{
    private const DATE_FORMAT = 'd M Y';

    /**
     * Tampilkan katalog penawaran solusi digital & layanan pendampingan Mitra untuk UMKM (FR-18.2).
     */
    public function index(Request $request): Response|JsonResponse
    {
        Gate::authorize('viewCatalog', DigitalOffering::class);

        $filters = $this->extractCatalogFilters($request);
        $business = $request->user()->business;
        $myProposalsByOffering = $this->businessProposalsByOffering($business);

        $publishedBase = DigitalOffering::query()->published();

        $offerings = $this->applyCatalogFilters(clone $publishedBase, $filters)
            ->with(['partnerProfile.cooperationTypes:id,name,slug'])
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString()
            ->through(fn (DigitalOffering $offering): array => $this->formatCatalogOffering(
                $offering,
                $myProposalsByOffering->get($offering->id)
            ));

        $payload = [
            'offerings' => $offerings,
            'cooperationTypes' => CooperationType::query()->orderBy('id')->get(['id', 'name', 'slug']),
            'entityCategories' => PartnerProfile::ENTITY_CATEGORIES,
            'hasBusiness' => $business !== null,
            'filters' => $filters,
            'stats' => [
                'published_offerings' => (clone $publishedBase)->count(),
                'active_partners' => (clone $publishedBase)->distinct('partner_profile_id')->count('partner_profile_id'),
                'my_interests_count' => $myProposalsByOffering->count(),
            ],
            'status' => $request->session()->get('status'),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Umkm/Offerings/Index', $payload);
    }

    /**
     * @return array{search: string, cooperation_type_id: ?int, industry: string}
     */
    private function extractCatalogFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->input('search', '')),
            'cooperation_type_id' => $request->filled('cooperation_type_id')
                ? (int) $request->input('cooperation_type_id')
                : null,
            'industry' => trim((string) $request->input('industry', '')),
        ];
    }

    /**
     * @return Collection<int, CollaborationProposal>
     */
    private function businessProposalsByOffering(?Business $business): Collection
    {
        if (! $business) {
            return collect();
        }

        return CollaborationProposal::query()
            ->where('business_id', $business->id)
            ->whereNotNull('digital_offering_id')
            ->latest('id')
            ->get(['id', 'digital_offering_id', 'status'])
            ->unique('digital_offering_id')
            ->keyBy('digital_offering_id');
    }

    /**
     * @param  array{search: string, cooperation_type_id: ?int, industry: string}  $filters
     */
    private function applyCatalogFilters(Builder $query, array $filters): Builder
    {
        $search = $filters['search'];
        $cooperationTypeId = $filters['cooperation_type_id'];
        $industry = $filters['industry'];

        return $query
            ->when($search !== '', fn (Builder $q): Builder => $q->where(function (Builder $inner) use ($search): void {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('partnerProfile', fn (Builder $pq): Builder => $pq
                        ->where('organization_name', 'like', "%{$search}%")
                        ->orWhere('industry', 'like', "%{$search}%"));
            }))
            ->when($cooperationTypeId !== null, fn (Builder $q): Builder => $q->whereHas(
                'partnerProfile.cooperationTypes',
                fn (Builder $cq): Builder => $cq->where('cooperation_types.id', $cooperationTypeId)
            ))
            ->when($industry !== '', fn (Builder $q): Builder => $q->whereHas(
                'partnerProfile',
                fn (Builder $pq): Builder => $pq->where('industry', $industry)
            ));
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCatalogOffering(DigitalOffering $offering, ?CollaborationProposal $myProposal): array
    {
        $publishedAt = $offering->published_at;

        return [
            'id' => $offering->id,
            'title' => $offering->title,
            'description' => $offering->description,
            'published_at_human' => $publishedAt?->translatedFormat(self::DATE_FORMAT) ?? $publishedAt?->format(self::DATE_FORMAT),
            'partner' => $this->formatPartnerSummary($offering->partnerProfile),
            'my_proposal' => $this->formatProposalSummary($myProposal),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatPartnerSummary(?PartnerProfile $partner): ?array
    {
        if (! $partner) {
            return null;
        }

        return [
            'id' => $partner->id,
            'organization_name' => $partner->organization_name,
            'industry' => $partner->industry,
            'description' => $partner->description,
            'website_url' => $partner->website_url,
            'contact_phone' => $partner->contact_phone,
            'cooperation_types' => $partner->cooperationTypes
                ->map->only(['id', 'name', 'slug'])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array{id: int, status: string, status_label: string, status_tone: string}|null
     */
    private function formatProposalSummary(?CollaborationProposal $proposal): ?array
    {
        if (! $proposal) {
            return null;
        }

        return [
            'id' => $proposal->id,
            'status' => $proposal->status,
            'status_label' => match ($proposal->status) {
                CollaborationProposal::STATUS_PENDING => 'Menunggu Respon',
                CollaborationProposal::STATUS_ACCEPTED => 'Diterima',
                CollaborationProposal::STATUS_REJECTED => 'Ditolak',
                CollaborationProposal::STATUS_ONGOING => 'Sedang Berjalan',
                CollaborationProposal::STATUS_COMPLETED => 'Selesai',
                default => ucfirst($proposal->status),
            },
            'status_tone' => match ($proposal->status) {
                CollaborationProposal::STATUS_PENDING => 'warning',
                CollaborationProposal::STATUS_ACCEPTED,
                CollaborationProposal::STATUS_ONGOING,
                CollaborationProposal::STATUS_COMPLETED => 'success',
                CollaborationProposal::STATUS_REJECTED => 'danger',
                default => 'neutral',
            },
        ];
    }
}
