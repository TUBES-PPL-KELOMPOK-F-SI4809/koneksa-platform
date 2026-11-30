<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
        self::STATUS_CLOSED,
    ];

    public const TARGET_UMKM = 'umkm';

    public const TARGET_MITRA = 'mitra';

    public const TARGET_BOTH = 'both';

    public const TARGET_PARTICIPANTS = [
        self::TARGET_UMKM,
        self::TARGET_MITRA,
        self::TARGET_BOTH,
    ];

    public const CATEGORIES = [
        'Pelatihan',
        'Seminar',
        'Pameran Industri',
        'Business Matching',
        'Inkubasi',
        'Pendampingan',
        'Sertifikasi',
        'Lainnya',
    ];

    protected $fillable = [
        'created_by',
        'title',
        'category',
        'description',
        'target_participant',
        'requirements',
        'location',
        'quota',
        'registration_opens_at',
        'registration_closes_at',
        'starts_at',
        'ends_at',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quota' => 'integer',
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(ProgramApplication::class);
    }

    public function acceptedApplications(): HasMany
    {
        return $this->hasMany(ProgramApplication::class)
            ->whereIn('status', [
                ProgramApplication::STATUS_ACCEPTED,
                ProgramApplication::STATUS_CONFIRMED,
            ]);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isRegistrationOpen(): bool
    {
        if (! $this->isPublished() || $this->registration_opens_at === null || $this->registration_closes_at === null) {
            return false;
        }

        return now()->betweenIncluded($this->registration_opens_at, $this->registration_closes_at);
    }

    public function occupiedQuota(): int
    {
        if (array_key_exists('accepted_count', $this->attributes)) {
            return (int) $this->attributes['accepted_count'];
        }

        return $this->acceptedApplications()->count();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PUBLISHED, self::STATUS_CLOSED]);
    }

    public function allowsParticipantRole(string $role): bool
    {
        return match ($this->target_participant) {
            self::TARGET_UMKM => $role === User::ROLE_UMKM,
            self::TARGET_MITRA => $role === User::ROLE_MITRA,
            self::TARGET_BOTH => in_array($role, [User::ROLE_UMKM, User::ROLE_MITRA], true),
            default => false,
        };
    }
}
