<?php

namespace App\Policies;

use App\Models\ProgramApplication;
use App\Models\User;

class ProgramApplicationPolicy
{
    /**
     * Hanya akun UMKM atau Mitra Industri aktif dan tidak wajib ganti password
     * yang dapat mendaftar dan memantau riwayat pendaftarannya (FR-14.2).
     */
    public function viewOwn(User $user): bool
    {
        return $user->hasRole([User::ROLE_UMKM, User::ROLE_MITRA])
            && $user->isEnabled()
            && ! $user->trashed()
            && ! $user->must_change_password;
    }

    public function apply(User $user): bool
    {
        return $this->viewOwn($user);
    }

    public function view(User $user, ProgramApplication $application): bool
    {
        if (! $this->viewOwn($user)) {
            return false;
        }

        if ($user->isUmkm()) {
            return $application->business?->user_id === $user->id;
        }

        return $application->partnerProfile?->user_id === $user->id;
    }

    public function respondVip(User $user, ProgramApplication $application): bool
    {
        return $this->view($user, $application)
            && $application->entry_type === ProgramApplication::ENTRY_VIP_INVITATION;
    }
}
