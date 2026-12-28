<?php

namespace App\Policies;

use App\Models\CollaborationProposal;
use App\Models\User;
use App\Policies\Concerns\AuthorizesPartnershipAccess;

class CollaborationUpdatePolicy
{
    use AuthorizesPartnershipAccess;

    /**
     * Tentukan apakah user boleh melihat riwayat perkembangan kemitraan (FR-25.2 / BR-13).
     * Partisipan (UMKM/Mitra) melihat miliknya; Pemda & Admin melihat kemitraan resmi untuk monitoring.
     */
    public function viewAny(User $user, CollaborationProposal $proposal): bool
    {
        return $this->canViewOfficialPartnership($user, $proposal);
    }

    /**
     * Tentukan apakah user boleh menambahkan catatan perkembangan (FR-25.1 / BR-01).
     * Hanya partisipan UMKM atau Mitra pada kemitraan terkait (Pemda & pihak ketiga dilarang).
     */
    public function create(User $user, CollaborationProposal $proposal): bool
    {
        return $this->canParticipateInPartnership($user, $proposal);
    }
}
