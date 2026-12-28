<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramApplication extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_ACCEPTED,
        self::STATUS_REJECTED,
        self::STATUS_CONFIRMED,
    ];

    public const OCCUPIED_STATUSES = [
        self::STATUS_ACCEPTED,
        self::STATUS_CONFIRMED,
    ];

    public const ENTRY_APPLICATION = 'application';

    public const ENTRY_VIP_INVITATION = 'vip_invitation';

    public const ENTRY_TYPES = [
        self::ENTRY_APPLICATION,
        self::ENTRY_VIP_INVITATION,
    ];

    protected $fillable = [
        'program_id',
        'business_id',
        'partner_profile_id',
        'entry_type',
        'invited_by',
        'application_note',
        'attachment_path',
        'status',
        'reviewed_by',
        'review_note',
        'reviewed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function partnerProfile(): BelongsTo
    {
        return $this->belongsTo(PartnerProfile::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isVipInvitation(): bool
    {
        return $this->entry_type === self::ENTRY_VIP_INVITATION;
    }

    public function isRegularApplication(): bool
    {
        return $this->entry_type === self::ENTRY_APPLICATION;
    }

    public function isOccupied(): bool
    {
        return in_array($this->status, self::OCCUPIED_STATUSES, true);
    }

    public function isSelectableByPemda(): bool
    {
        return $this->isRegularApplication() && $this->status !== self::STATUS_CONFIRMED;
    }
}
