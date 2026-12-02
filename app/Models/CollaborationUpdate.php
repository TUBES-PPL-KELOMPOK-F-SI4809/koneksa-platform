<?php

namespace App\Models;

use Database\Factories\CollaborationUpdateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'collaboration_proposal_id',
    'created_by',
    'activity_title',
    'progress_note',
    'progress_percentage',
    'attachment_path',
    'created_at',
])]
class CollaborationUpdate extends Model
{
    /** @use HasFactory<CollaborationUpdateFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'progress_percentage' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Kemitraan / proposal terkait pembaruan progres ini.
     */
    public function collaborationProposal(): BelongsTo
    {
        return $this->belongsTo(CollaborationProposal::class);
    }

    /**
     * Pengguna (UMKM atau Mitra) yang mencatat pembaruan.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
