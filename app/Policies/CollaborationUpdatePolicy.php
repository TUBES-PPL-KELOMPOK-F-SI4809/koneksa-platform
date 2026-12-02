<?php

namespace App\Policies;

use App\Models\CollaborationProposal;
use App\Models\User;

class CollaborationUpdatePolicy
{
    /**
     * Tentukan apakah user boleh melihat riwayat perkembangan kemitraan (FR-25.2 / BR-13).
     * Partisipan (UMKM/Mitra) melihat miliknya; Pemda & Admin melihat kemitraan resmi untuk monitoring.
     */
    public function viewAny(User $user, CollaborationProposal $proposal): bool
    {
        if (! $this->isActiveVerifiedUser($user)) {
            return false;
        }

        if ($user->isPemda() || $user->isAdmin()) {
            return in_array($proposal->status, [
                CollaborationProposal::STATUS_ACCEPTED,
                CollaborationProposal::STATUS_ONGOING,
                CollaborationProposal::STATUS_COMPLETED,
                CollaborationProposal::STATUS_TERMINATED,
            ], true);
        }

        if ($user->isUmkm() || $user->isMitra()) {
            return $proposal->isParticipant($user);
        }

        return false;
    }

    /**
     * Tentukan apakah user boleh menambahkan catatan perkembangan (FR-25.1 / BR-01).
     * Hanya partisipan UMKM atau Mitra pada kemitraan terkait (Pemda & pihak ketiga dilarang).
     */
    public function create(User $user, CollaborationProposal $proposal): bool
    {
        if (! $this->isActiveVerifiedUser($user)) {
            return false;
        }

        if (! $user->isUmkm() && ! $user->isMitra()) {
            return false;
        }

        return $proposal->isParticipant($user);
    }

    private function isActiveVerifiedUser(User $user): bool
    {
        return $user->isEnabled()
            && ! $user->trashed()
            && $user->hasVerifiedEmail()
            && ! $user->must_change_password;
    }
}
