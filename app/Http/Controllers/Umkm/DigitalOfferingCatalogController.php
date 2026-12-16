<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\DigitalOffering;
use App\Models\PartnerProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DigitalOfferingCatalogController extends Controller
{
    /**
     * Tampilkan katalog penawaran solusi digital & layanan pendampingan Mitra untuk UMKM (FR-18.2).
     */
    public function index(Request $request): Response|JsonResponse
    {
        Gate::authorize('viewCatalog', DigitalOffering::class);

        $search = trim((string) $request->input('search', ''));
        $cooperationTypeId = $request->filled('cooperation_type_id')
            ? (int) $request->input('cooperation_type_id')
            : null;
        $industry = trim((string) $request->input('industry', ''));

        $business = $request->user()->business;

        $myProposalsByOffering = $business
            ? CollaborationProposal::query()
                ->where('business_id', $business->id)
                ->whereNotNull('digital_offering_id')
                ->latest('id')
                ->get(['id', 'digital_offering_id', 'status'])
                ->unique('digital_offering_id')
                ->keyBy('digital_offering_id')
            : collect();

        $publishedBase = DigitalOffering::query()->published();

        $offerings = (clone $publishedBase)
            ->with(['partnerProfile.cooperationTypes:id,name,slug'])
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
            ))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString()
            ->through(function (DigitalOffering $offering) use ($myProposalsByOffering): array {
                $partner = $offering->partnerProfile;
                $myProposal = $myProposalsByOffering->get($offering->id);

                return [
                    'id' => $offering->id,
                    'title' => $offering->title,
                    'description' => $offering->description,
                    'published_at_human' => $offering->published_at?->translatedFormat('d M Y') ?? $offering->published_at?->format('d M Y'),
                    'partner' => $partner ? [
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
                    ] : null,
                    'my_proposal' => $myProposal ? [
                        'id' => $myProposal->id,
                        'status' => $myProposal->status,
                        'status_label' => match ($myProposal->status) {
                            CollaborationProposal::STATUS_PENDING => 'Menunggu Respon',
                            CollaborationProposal::STATUS_ACCEPTED => 'Diterima',
                            CollaborationProposal::STATUS_REJECTED => 'Ditolak',
                            CollaborationProposal::STATUS_ONGOING => 'Sedang Berjalan',
                            CollaborationProposal::STATUS_COMPLETED => 'Selesai',
                            default => ucfirst($myProposal->status),
                        },
                        'status_tone' => match ($myProposal->status) {
                            CollaborationProposal::STATUS_PENDING => 'warning',
                            CollaborationProposal::STATUS_ACCEPTED,
                            CollaborationProposal::STATUS_ONGOING,
                            CollaborationProposal::STATUS_COMPLETED => 'success',
                            CollaborationProposal::STATUS_REJECTED => 'danger',
                            default => 'neutral',
                        },
                    ] : null,
                ];
            });

        $payload = [
            'offerings' => $offerings,
            'cooperationTypes' => CooperationType::query()->orderBy('id')->get(['id', 'name', 'slug']),
            'entityCategories' => PartnerProfile::ENTITY_CATEGORIES,
            'hasBusiness' => $business !== null,
            'filters' => [
                'search' => $search,
                'cooperation_type_id' => $cooperationTypeId,
                'industry' => $industry,
            ],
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
}
