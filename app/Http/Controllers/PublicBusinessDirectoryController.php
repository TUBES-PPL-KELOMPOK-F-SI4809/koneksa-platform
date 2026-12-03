<?php

namespace App\Http\Controllers;

use App\Http\Requests\BusinessDirectoryRequest;
use App\Models\Business;
use App\Models\BusinessCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class PublicBusinessDirectoryController extends Controller
{
    /**
     * Direktori publik dengan filter nama, kategori, dan kebutuhan kolaborasi (FR-10 / FR-23).
     */
    public function index(BusinessDirectoryRequest $request): Response|JsonResponse
    {
        $filters = $request->validated();
        $search = trim($filters['search'] ?? '');
        $categoryId = $filters['category_id'] ?? null;
        $need = $filters['need'] ?? null;

        $query = Business::query()
            ->published()
            ->with(['category', 'user'])
            ->with(['verificationRequests' => fn ($q) => $q->where('status', 'approved')->latest('reviewed_at')])
            ->latest('published_at')
            ->orderByDesc('id');

        if (! empty($search)) {
            $query->search($search);
        }

        if (! empty($categoryId)) {
            $query->category($categoryId);
        }

        if ($need !== null) {
            $keywords = match ($need) {
                'distribusi' => ['distribusi', 'distributor'],
                'modal' => ['modal', 'pendanaan'],
                'produksi' => ['produksi'],
                'pasar' => ['pasar', 'pemasaran'],
            };

            $query->where(function (Builder $query) use ($keywords): void {
                foreach ($keywords as $keyword) {
                    $query->orWhereRaw('LOWER(business_needs) LIKE ?', ['%'.$keyword.'%']);
                }
            });
        }

        $businesses = $query->paginate(12)->withQueryString();

        $formattedBusinesses = $businesses->through(function (Business $b) {
            $isVerified = $b->verificationRequests->isNotEmpty();

            return [
                'id' => $b->id,
                'name' => $b->name,
                'description' => $b->description,
                'address' => $b->address,
                'district' => $b->district,
                'subdistrict' => $b->subdistrict,
                'contact_phone' => $b->contact_phone,
                'logo_path' => $b->logo_path,
                'business_category_id' => $b->business_category_id,
                'category_name' => $b->category?->name ?? 'Umum',
                'business_needs' => $b->business_needs,
                'is_verified' => $isVerified,
                'published_at' => $b->published_at?->toIso8601String(),
                'published_date_human' => $b->published_at?->translatedFormat('d M Y') ?? $b->published_at?->format('d M Y'),
            ];
        });

        $categories = BusinessCategory::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $payload = [
            'businesses' => $formattedBusinesses,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (int) $categoryId : null,
                'need' => $need,
            ],
            'total_count' => $businesses->total(),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Public/BusinessDirectory', $payload);
    }
}
