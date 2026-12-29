<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'actor_id',
        'actor_role',
        'module',
        'action',
        'auditable_type',
        'auditable_id',
        'description',
        'metadata',
        'ip_address',
        'created_at',
    ];

    public const MODULE_AUTH = 'auth';

    public const MODULE_USER = 'user';

    public const MODULE_SUPERADMIN = 'superadmin';

    public const MODULE_VERIFICATION = 'verification';

    public const MODULE_PROGRAM = 'program';

    public const MODULE_COLLABORATION = 'collaboration';

    public const MODULES = [
        self::MODULE_AUTH,
        self::MODULE_USER,
        self::MODULE_SUPERADMIN,
        self::MODULE_VERIFICATION,
        self::MODULE_PROGRAM,
        self::MODULE_COLLABORATION,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke actor pelaksana aksi (User).
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Relasi polimorfik ke entitas auditable target.
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Scope filter pencarian audit trail (KSA-155 / FR-32.2).
     *
     * @param  Builder<AuditLog>  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $escapeLike = static fn (string $value): string => str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);

        if (is_string($filters['module'] ?? null) && $filters['module'] !== '') {
            $query->where('module', $filters['module']);
        }

        if (is_string($filters['action'] ?? null) && $filters['action'] !== '') {
            $query->where('action', 'like', '%'.$escapeLike($filters['action']).'%');
        }

        if (is_string($filters['actor_role'] ?? null) && $filters['actor_role'] !== '') {
            $query->where('actor_role', $filters['actor_role']);
        }

        if (is_string($filters['date_from'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from'])) {
            $query->where('created_at', '>=', "{$filters['date_from']} 00:00:00");
        }

        if (is_string($filters['date_to'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to'])) {
            $query->where('created_at', '<=', "{$filters['date_to']} 23:59:59");
        }

        if (is_string($filters['search'] ?? null) && $filters['search'] !== '') {
            $escaped = $escapeLike($filters['search']);
            $query->where(function (Builder $q) use ($escaped) {
                $q->where('description', 'like', "%{$escaped}%")
                    ->orWhere('ip_address', 'like', "%{$escaped}%")
                    ->orWhereHas('actor', function (Builder $actorQuery) use ($escaped) {
                        $actorQuery->where('name', 'like', "%{$escaped}%")
                            ->orWhere('email', 'like', "%{$escaped}%");
                    });
            });
        }
    }
}
