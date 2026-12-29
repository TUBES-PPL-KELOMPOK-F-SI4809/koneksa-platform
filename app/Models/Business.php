<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'business_category_id',
    'name',
    'slug',
    'description',
    'address',
    'district',
    'subdistrict',
    'city',
    'production_capacity',
    'founded_year',
    'contact_phone',
    'logo_path',
    'business_needs',
    'public_performance_config',
    'published_at',
    'verified_at',
])]
class Business extends Model
{
    use HasFactory;
    use HasSlug;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'public_performance_config' => 'array',
            'published_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Akun pengguna pemilik usaha.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Kategori usaha.
     */
    /** Kebutuhan kerja sama terstruktur milik UMKM (FR-04.2, FR-23). */
    public function needs(): HasMany
    {
        return $this->hasMany(BusinessNeed::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BusinessCategory::class, 'business_category_id');
    }

    public function categoryName(): ?string
    {
        return $this->category?->name;
    }

    /**
     * Katalog produk milik usaha.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Riwayat transaksi penjualan usaha.
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Riwayat pengajuan verifikasi administratif ke Pemda.
     */
    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    /**
     * Riwayat proposal kolaborasi bisnis (FR-12).
     */
    public function collaborationProposals(): HasMany
    {
        return $this->hasMany(CollaborationProposal::class);
    }

    /**
     * Tentukan apakah usaha telah terverifikasi oleh Pemda.
     */
    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /** Identitas yang pernah disetujui tetap terkunci meskipun verifikasi aktif dicabut. */
    public function isIdentityLocked(): bool
    {
        return $this->isVerified()
            || $this->verificationRequests()->where('status', 'approved')->exists();
    }

    /**
     * Scope untuk hanya menyertakan profil UMKM terpublikasi dan pemilik akun aktif.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')
            ->whereHas('user', function (Builder $q) {
                $q->where('account_status', User::STATUS_ENABLED);
            });
    }

    /**
     * Scope filter pencarian berdasarkan nama usaha (FR-10.2).
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        return $query->where('name', 'like', "%{$term}%");
    }

    /**
     * Scope filter berdasarkan kategori usaha.
     */
    public function scopeCategory(Builder $query, mixed $categoryId): Builder
    {
        if (empty($categoryId)) {
            return $query;
        }

        return $query->where('business_category_id', $categoryId);
    }
}
