<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'collaboration_proposal_id',
    'cooperation_type_id',
    'created_by',
    'agreement_summary',
    'period_start',
    'period_end',
    'target_kpi',
    'target_goals',
    'status',
])]
class Collaboration extends Model
{
    use HasFactory;

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_ONGOING = 'ongoing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'period_start' => 'date:Y-m-d',
            'period_end' => 'date:Y-m-d',
        ];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(CollaborationProposal::class, 'collaboration_proposal_id');
    }

    public function cooperationType(): BelongsTo
    {
        return $this->belongsTo(CooperationType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function business(): ?Business
    {
        return $this->proposal?->business;
    }

    public function partnerProfile(): ?PartnerProfile
    {
        return $this->proposal?->partnerProfile;
    }

    public function isParticipant(User $user): bool
    {
        return $this->proposal ? $this->proposal->isParticipant($user) : false;
    }

    public function getEffectiveTargetAttribute(): ?string
    {
        return $this->target_kpi ?: $this->target_goals;
    }
}
