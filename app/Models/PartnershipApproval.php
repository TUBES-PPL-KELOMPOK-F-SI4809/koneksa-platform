<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Persetujuan satu pihak atas versi kesepakatan atau klaim selesai (FR-17.2, BR-06).
 */
#[Fillable(['collaboration_proposal_id', 'subject', 'version', 'party', 'user_id'])]
class PartnershipApproval extends Model
{
    public const UPDATED_AT = null;

    public const SUBJECT_AGREEMENT = 'agreement';

    public const SUBJECT_COMPLETION = 'completion';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
