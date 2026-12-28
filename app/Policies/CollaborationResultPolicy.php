<?php

namespace App\Policies;

use App\Models\CollaborationProposal;
use App\Models\User;
use App\Policies\Concerns\AuthorizesPartnershipAccess;

class CollaborationResultPolicy
{
    use AuthorizesPartnershipAccess;

    /**
     * Tentukan apakah user boleh melihat catatan hasil kolaborasi kemitraan tertentu (FR-30.1 / BR-13).
     * Partisipan (UMKM/Mitra) melihat miliknya; Pemda & Admin melihat kemitraan resmi untuk evaluasi.
     */
    public function viewAny(User $user, CollaborationProposal $proposal): bool
    {
        return $this->canViewOfficialPartnership($user, $proposal);
    }

    /**
     * Tentukan apakah user boleh mencatat atau memperbarui hasil kolaborasi (FR-30.1 / BR-01).
     * Hanya pihak yang terlibat (UMKM atau Mitra Industri) pada kemitraan terkait.
     */
    public function create(User $user, CollaborationProposal $proposal): bool
    {
        return $this->canParticipateInPartnership($user, $proposal);
    }

    /**
     * Tentukan apakah petugas Pemda berwenang membuka rekap evaluasi hasil kemitraan (FR-30.2 / BR-13).
     */
    public function recap(User $user): bool
    {
        return $this->isActiveVerifiedUser($user) && $user->isPemda();
    }
}
