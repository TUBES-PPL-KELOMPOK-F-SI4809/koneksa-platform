<?php

namespace App\Models;

use Database\Factories\DigitalOfferingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'partner_profile_id',
    'title',
    'description',
    'published_at',
    'archived_at',
])]
class DigitalOffering extends Model
{
    /** @use HasFactory<DigitalOfferingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * Profil organisasi Mitra Industri penyedia penawaran.
     */
    public function partnerProfile(): BelongsTo
    {
        return $this->belongsTo(PartnerProfile::class);
    }

    /**
     * Pengajuan minat kolaborasi (proposal) dari UMKM untuk penawaran ini.
     */
    public function collaborationProposals(): HasMany
    {
        return $this->hasMany(CollaborationProposal::class);
    }

    /**
     * Hanya penawaran yang belum diarsipkan.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Hanya penawaran terpublikasi dan aktif dari akun Mitra yang aktif (FR-18.2).
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->whereNotNull('published_at')
            ->whereNull('archived_at')
            ->whereHas('partnerProfile.user', fn (Builder $userQuery): Builder => $userQuery
                ->where('account_status', User::STATUS_ENABLED)
                ->whereNull('deleted_at'));
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->archived_at === null;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function statusKey(): string
    {
        if ($this->isArchived()) {
            return 'archived';
        }

        if ($this->published_at !== null) {
            return 'published';
        }

        return 'draft';
    }
}
