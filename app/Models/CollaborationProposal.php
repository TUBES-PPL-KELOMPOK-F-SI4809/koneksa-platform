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
    'business_need_id',
    'title',
    'description',
    'region',
    'volume',
    'pricing_terms',
    'duration_months',
    'target_start',
    'attachment_path',
    'status',
    'response_note',
    'responded_by',
    'responded_at',
    'withdrawn_at',
    'current_agreement_version',
    'completion_round',
    'cancelled_at',
    'last_activity_at',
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

    /** Proposal ditarik pengirim sebelum direspons (alur referensi). */
    public const STATUS_WITHDRAWN = 'withdrawn';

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
            'withdrawn_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'target_start' => 'date',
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
    public function need(): BelongsTo
    {
        return $this->belongsTo(BusinessNeed::class, 'business_need_id');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function agreementVersions(): HasMany
    {
        return $this->hasMany(AgreementVersion::class)->orderByDesc('version');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(PartnershipApproval::class);
    }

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

    /** Pihak pengirim proposal: pemilik organisasi yang membuat proposal. */
    public function senderParty(): string
    {
        return $this->business && $this->business->user_id === $this->initiated_by ? 'umkm' : 'mitra';
    }

    /** Pihak user dalam kemitraan ini ('umkm' | 'mitra'), null bila bukan peserta. */
    public function partyOf(?User $user): ?string
    {
        if (! $user) {
            return null;
        }
        if ($this->business && $this->business->user_id === $user->id) {
            return 'umkm';
        }
        if ($this->partnerProfile && $this->partnerProfile->user_id === $user->id) {
            return 'mitra';
        }

        return null;
    }

    public function ownerOfParty(string $party): ?User
    {
        return $party === 'umkm' ? $this->business?->user : $this->partnerProfile?->user;
    }

    public function partyOfUserId(?int $userId): string
    {
        return $this->business && $this->business->user_id === $userId ? 'umkm' : 'mitra';
    }

    public function organizationOfParty(string $party): Business|PartnerProfile|null
    {
        return $party === 'umkm' ? $this->business : $this->partnerProfile;
    }

    /** Proposal yang sudah diterima diperlakukan sebagai kemitraan. */
    public function isPartnership(): bool
    {
        return in_array($this->status, [
            self::STATUS_ACCEPTED, self::STATUS_ONGOING, self::STATUS_COMPLETED, self::STATUS_TERMINATED,
        ], true);
    }

    /**
     * Status kemitraan versi alur referensi, diturunkan dari kolom yang ada:
     * accepted tanpa versi = drafting, accepted dengan versi = awaiting_approval,
     * ongoing + transisi selesai tertunda = completion_requested, terminated = cancelled.
     */
    public function partnershipStatus(): string
    {
        return match ($this->status) {
            self::STATUS_ACCEPTED => $this->current_agreement_version > 0 ? 'awaiting_approval' : 'drafting',
            self::STATUS_ONGOING => $this->pending_transition_status === self::STATUS_COMPLETED
                ? 'completion_requested' : 'ongoing',
            self::STATUS_COMPLETED => 'completed',
            self::STATUS_TERMINATED => 'cancelled',
            default => $this->status,
        };
    }
}
