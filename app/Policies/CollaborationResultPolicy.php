<?php

namespace App\Policies;

use App\Models\CollaborationProposal;
use App\Models\User;

class CollaborationResultPolicy
{
    /**
     * Tentukan apakah user boleh melihat catatan hasil kolaborasi kemitraan tertentu (FR-30.1 / BR-13).
     * Partisipan (UMKM/Mitra) melihat miliknya; Pemda & Admin melihat kemitraan resmi untuk evaluasi.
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
     * Tentukan apakah user boleh mencatat atau memperbarui hasil kolaborasi (FR-30.1 / BR-01).
     * Hanya pihak yang terlibat (UMKM atau Mitra Industri) pada kemitraan terkait.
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

    /**
     * Tentukan apakah petugas Pemda berwenang membuka rekap evaluasi hasil kemitraan (FR-30.2 / BR-13).
     */
    public function recap(User $user): bool
    {
        return $this->isActiveVerifiedUser($user) && $user->isPemda();
    }

    private function isActiveVerifiedUser(User $user): bool
    {
        return $user->isEnabled()
            && ! $user->trashed()
            && $user->hasVerifiedEmail()
            && ! $user->must_change_password;
    }
}
