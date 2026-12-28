<?php

namespace App\Policies\Concerns;

use App\Models\CollaborationProposal;
use App\Models\User;

trait AuthorizesPartnershipAccess
{
    private function canViewOfficialPartnership(User $user, CollaborationProposal $proposal): bool
    {
        if (! $this->isActiveVerifiedUser($user)) {
            return false;
        }

        if ($user->isPemda() || $user->isAdmin()) {
            return $proposal->isPartnership();
        }

        if ($user->isUmkm() || $user->isMitra()) {
            return $proposal->isParticipant($user);
        }

        return false;
    }

    private function canParticipateInPartnership(User $user, CollaborationProposal $proposal): bool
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
