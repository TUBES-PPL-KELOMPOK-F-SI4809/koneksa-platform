<?php

namespace App\Policies;

use App\Models\CollaborationProposal;
use App\Models\MediationRequest;
use App\Models\User;

class MediationRequestPolicy
{
    /**
     * UMKM dan Mitra aktif yang terlibat dalam proposal dapat mengajukan mediasi.
     */
    public function create(User $user, CollaborationProposal $proposal): bool
    {
        return $user->hasRole([User::ROLE_UMKM, User::ROLE_MITRA])
            && $user->isEnabled()
            && ! $user->trashed()
            && ! $user->must_change_password
            && $proposal->isParticipant($user);
    }

    /**
     * Hanya petugas Pemda aktif yang dapat mengelola permintaan mediasi.
     */
    public function manage(User $user): bool
    {
        return $user->isPemda()
            && $user->isEnabled()
            && ! $user->trashed()
            && ! $user->must_change_password;
    }

    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function view(User $user, MediationRequest $mediationRequest): bool
    {
        if ($this->manage($user)) {
            return true;
        }

        return $user->isEnabled()
            && ! $user->trashed()
            && ! $user->must_change_password
            && $mediationRequest->requested_by === $user->id;
    }

    public function update(User $user, MediationRequest $mediationRequest): bool
    {
        return $this->manage($user);
    }
}
