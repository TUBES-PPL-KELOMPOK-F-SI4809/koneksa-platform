<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'business_id',
    'partner_profile_id',
    'initiated_by',
    'cooperation_type_id',
    'digital_offering_id',
    'title',
    'description',
    'attachment_path',
    'status',
    'response_note',
    'responded_at',
    'agreement_summary',
    'target_goals',
    'period_start',
    'period_end',
    'started_at',
    'completed_at',
    'terminated_at',
    'pending_transition_status',
    'transition_requested_by',
    'transition_requested_at',
    'transition_note',
])]
class CollaborationProposal extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_ONGOING = 'ongoing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_TERMINATED = 'terminated';

    /**
     * Peta transisi status kemitraan bilateral yang sah (FR-17.2 / BR-06).
     *
     * @var array<string, array<int, string>>
     */
    public const PARTNERSHIP_TRANSITIONS = [
        self::STATUS_ACCEPTED => [
            self::STATUS_ONGOING,
            self::STATUS_TERMINATED,
        ],
        self::STATUS_ONGOING => [
            self::STATUS_COMPLETED,
            self::STATUS_TERMINATED,
        ],
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
            'period_start' => 'date',
            'period_end' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'terminated_at' => 'datetime',
            'transition_requested_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function partnerProfile(): BelongsTo
    {
        return $this->belongsTo(PartnerProfile::class);
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function cooperationType(): BelongsTo
    {
        return $this->belongsTo(CooperationType::class);
    }

    public function digitalOffering(): BelongsTo
    {
        return $this->belongsTo(DigitalOffering::class);
    }

    public function transitionRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transition_requested_by');
    }

    public function collaboration(): HasOne
    {
        return $this->hasOne(Collaboration::class);
    }

    /**
     * Catatan hasil kolaborasi & pencapaian target kemitraan (FR-30).
     */
    public function result(): HasOne
    {
        return $this->hasOne(CollaborationResult::class);
    }

    /**
     * Riwayat pembaruan progres aktivitas kemitraan secara kronologis (FR-25).
     */
    public function updates(): HasMany
    {
        return $this->hasMany(CollaborationUpdate::class)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Daftar pengajuan mediasi untuk proposal kemitraan (FR-28).
     */
    public function mediationRequests(): HasMany
    {
        return $this->hasMany(MediationRequest::class);
    }

    /**
     * Daftar status kemitraan tujuan yang valid dari status saat ini.
     *
     * @return array<int, string>
     */
    public function allowedNextPartnershipStatuses(): array
    {
        return self::PARTNERSHIP_TRANSITIONS[$this->status] ?? [];
    }

    public function hasPendingTransition(): bool
    {
        return $this->pending_transition_status !== null;
    }

    public function isPartnershipManageable(): bool
    {
        return in_array($this->status, [self::STATUS_ACCEPTED, self::STATUS_ONGOING], true);
    }

    public function canRecordCollaborationResult(): bool
    {
        return in_array($this->status, [self::STATUS_ONGOING, self::STATUS_COMPLETED], true);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Tentukan apakah user tertentu adalah penerima proposal (pihak lawan dari initiator).
     */
    public function isRecipient(User $user): bool
    {
        if ($this->initiated_by === $user->id) {
            return false;
        }

        // Jika diajukan oleh UMKM, penerima adalah Mitra pemilik partner_profile
        if ($this->business && $this->business->user_id === $this->initiated_by) {
            return $this->partnerProfile && $this->partnerProfile->user_id === $user->id;
        }

        // Jika diajukan oleh Mitra, penerima adalah UMKM pemilik business
        if ($this->partnerProfile && $this->partnerProfile->user_id === $this->initiated_by) {
            return $this->business && $this->business->user_id === $user->id;
        }

        return false;
    }

    /**
     * Tentukan apakah user terlibat dalam proposal (sebagai pemilik UMKM atau pemilik Mitra).
     */
    public function isParticipant(User $user): bool
    {
        return ($this->business && $this->business->user_id === $user->id)
            || ($this->partnerProfile && $this->partnerProfile->user_id === $user->id);
    }
}
