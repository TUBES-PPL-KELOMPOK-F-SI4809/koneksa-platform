<?php

namespace App\Policies;

use App\Models\Collaboration;
use App\Models\CollaborationProposal;
use App\Models\User;

class CollaborationPolicy
{
    /**
     * Tentukan apakah user dapat melihat daftar kemitraan.
     */
    public function viewAny(User $user): bool
    {
        return $user->isEnabled();
    }

    /**
     * Tentukan apakah user dapat melihat rincian kesepakatan kemitraan (FR-24.2).
     */
    public function view(User $user, Collaboration $collaboration): bool
    {
        if (! $user->isEnabled()) {
            return false;
        }

        // Admin dan Pemda dapat melihat untuk monitoring dan audit
        if ($user->isAdmin() || $user->isPemda()) {
            return true;
        }

        return $collaboration->isParticipant($user);
    }

    /**
     * Tentukan apakah user dapat mencatat kesepakatan kemitraan (FR-24.1).
     */
    public function create(User $user, ?CollaborationProposal $proposal = null): bool
    {
        if (! $user->isEnabled()) {
            return false;
        }

        if (! $proposal) {
            return $user->isUmkm() || $user->isMitra();
        }

        if (! in_array($proposal->status, [CollaborationProposal::STATUS_ACCEPTED, CollaborationProposal::STATUS_ONGOING])) {
            return false;
        }

        return $proposal->isParticipant($user);
    }

    /**
     * Tentukan apakah user dapat memperbarui klausul/target kesepakatan.
     */
    public function update(User $user, Collaboration $collaboration): bool
    {
        if (! $user->isEnabled()) {
            return false;
        }

        return $collaboration->isParticipant($user) || $user->isAdmin();
    }
}
