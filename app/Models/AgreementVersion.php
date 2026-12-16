<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Versi kesepakatan kemitraan (FR-24.1). Versi lama tidak pernah diubah; revisi menambah versi.
 */
#[Fillable(['collaboration_proposal_id', 'version', 'summary', 'scope', 'start_date', 'end_date', 'targets', 'created_by_party', 'created_by'])]
class AgreementVersion extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(CollaborationProposal::class, 'collaboration_proposal_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
