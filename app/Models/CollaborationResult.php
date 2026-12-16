<?php

namespace App\Models;

use Database\Factories\CollaborationResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'collaboration_proposal_id',
    'recorded_by',
    'updated_by',
    'result_summary',
    'activity_realization',
    'declared_value',
    'target_achievement',
    'achievement_status',
    'achievement_percentage',
    'evaluation_note',
    'recorded_at',
])]
class CollaborationResult extends Model
{
    /** @use HasFactory<CollaborationResultFactory> */
    use HasFactory;

    public const ACHIEVEMENT_ACHIEVED = 'achieved';

    public const ACHIEVEMENT_PARTIAL = 'partial';

    public const ACHIEVEMENT_NOT_ACHIEVED = 'not_achieved';

    /**
     * Daftar status pencapaian target kerja sama yang sah (FR-30.1).
     *
     * @var array<int, string>
     */
    public const ACHIEVEMENT_STATUSES = [
        self::ACHIEVEMENT_ACHIEVED,
        self::ACHIEVEMENT_PARTIAL,
        self::ACHIEVEMENT_NOT_ACHIEVED,
    ];

    protected function casts(): array
    {
        return [
            'achievement_percentage' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * Kemitraan / proposal terkait hasil kolaborasi ini.
     */
    public function collaborationProposal(): BelongsTo
    {
        return $this->belongsTo(CollaborationProposal::class);
    }

    /**
     * Pihak pertama (UMKM atau Mitra) yang mencatat hasil kolaborasi.
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Pihak terakhir yang memperbarui catatan hasil kolaborasi.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function achievementLabel(): string
    {
        return match ($this->achievement_status) {
            self::ACHIEVEMENT_ACHIEVED => 'Target Tercapai',
            self::ACHIEVEMENT_PARTIAL => 'Tercapai Sebagian',
            self::ACHIEVEMENT_NOT_ACHIEVED => 'Belum Tercapai',
            default => ucfirst($this->achievement_status),
        };
    }

    public function achievementTone(): string
    {
        return match ($this->achievement_status) {
            self::ACHIEVEMENT_ACHIEVED => 'success',
            self::ACHIEVEMENT_PARTIAL => 'warning',
            self::ACHIEVEMENT_NOT_ACHIEVED => 'danger',
            default => 'neutral',
        };
    }
}
