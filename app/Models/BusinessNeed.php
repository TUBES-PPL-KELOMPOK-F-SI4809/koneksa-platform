<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kebutuhan kerja sama UMKM yang dipublikasikan (FR-04.2, FR-23.1).
 */
#[Fillable(['business_id', 'cooperation_type_id', 'title', 'description', 'volume', 'region', 'budget', 'deadline', 'status'])]
class BusinessNeed extends Model
{
    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    protected function casts(): array
    {
        return ['deadline' => 'date'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function cooperationType(): BelongsTo
    {
        return $this->belongsTo(CooperationType::class);
    }
}
