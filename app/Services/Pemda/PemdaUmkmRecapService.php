<?php

namespace App\Services\Pemda;

use App\Models\Business;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PemdaUmkmRecapService
{
    /**
     * Membangun query rekapitulasi UMKM berdasarkan filter kategori, status publikasi,
     * status verifikasi, dan kata kunci pencarian (FR-20.1).
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildFilteredQuery(array $filters = []): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $categoryId = $filters['category_id'] ?? null;
        $publicationStatus = $filters['publication_status'] ?? null;
        $verificationStatus = $filters['verification_status'] ?? null;

        return Business::query()
            ->with([
                'category:id,name',
                'user:id,name,email,account_status',
                'verificationRequests' => fn ($q) => $q->latest('created_at'),
            ])
            ->when($categoryId, fn (Builder $q) => $q->where('business_category_id', (int) $categoryId))
            ->when($publicationStatus === 'published', fn (Builder $q) => $q->whereNotNull('published_at'))
            ->when($publicationStatus === 'draft', fn (Builder $q) => $q->whereNull('published_at'))
            ->when($verificationStatus === 'verified', function (Builder $q): void {
                $q->whereHas('verificationRequests', fn ($vq) => $vq->where('status', 'approved'));
            })
            ->when($verificationStatus === 'pending', function (Builder $q): void {
                $q->whereHas('verificationRequests', fn ($vq) => $vq->where('status', 'pending'));
            })
            ->when($verificationStatus === 'rejected', function (Builder $q): void {
                $q->whereHas('verificationRequests', fn ($vq) => $vq->where('status', 'rejected'))
                    ->whereDoesntHave('verificationRequests', fn ($vq) => $vq->where('status', 'approved'));
            })
            ->when($verificationStatus === 'unverified', function (Builder $q): void {
                $q->whereDoesntHave('verificationRequests', fn ($vq) => $vq->where('status', 'approved'));
            })
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('district', 'like', "%{$search}%")
                        ->orWhere('subdistrict', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $uq) => $uq->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('created_at');
    }

    /**
     * Memformat satu baris Business menjadi struktur rekap untuk tabel & ekspor CSV.
     *
     * @return array<string, mixed>
     */
    public function formatRow(Business $business): array
    {
        $approved = $business->verificationRequests->firstWhere('status', 'approved');
        $latest = $business->verificationRequests->first();

        $verificationStatus = $approved
            ? 'approved'
            : ($latest?->status ?? 'unverified');

        return [
            'id' => $business->id,
            'name' => $business->name,
            'owner_name' => $business->user?->name ?? '-',
            'category_name' => $business->category?->name ?? 'Umum',
            'district' => $business->district ?: '-',
            'subdistrict' => $business->subdistrict ?: '-',
            'contact_phone' => $business->contact_phone ?: '-',
            'publication_status' => $business->published_at ? 'published' : 'draft',
            'verification_status' => $verificationStatus,
            'registered_at' => $business->created_at?->timezone('Asia/Jakarta')->format('Y-m-d') ?? '-',
        ];
    }

    /**
     * Ringkasan metrik cepat untuk header halaman rekap.
     *
     * @return array<string, int>
     */
    public function getSummaryCounts(): array
    {
        return [
            'total' => Business::query()->count(),
            'published' => Business::query()->whereNotNull('published_at')->count(),
            'verified' => Business::query()
                ->whereHas('verificationRequests', fn ($q) => $q->where('status', 'approved'))
                ->count(),
        ];
    }

    /**
     * Mengambil seluruh baris terformat untuk keperluan ekspor CSV.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getExportRows(array $filters = []): Collection
    {
        return $this->buildFilteredQuery($filters)
            ->get()
            ->map(fn (Business $business) => $this->formatRow($business));
    }
}
