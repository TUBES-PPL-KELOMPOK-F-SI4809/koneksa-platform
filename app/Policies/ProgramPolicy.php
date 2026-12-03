<?php

namespace App\Policies;

use App\Models\Program;
use App\Models\User;

class ProgramPolicy
{
    /**
     * Seluruh petugas Pemda yang aktif dan tidak wajib ganti password dapat mengelola program (FR-13).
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

    public function view(User $user, Program $program): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Program $program): bool
    {
        return $this->manage($user);
    }

    public function updateStatus(User $user, Program $program): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Program $program): bool
    {
        return $this->manage($user);
    }
}
