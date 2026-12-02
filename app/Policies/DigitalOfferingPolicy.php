<?php

namespace App\Policies;

use App\Models\DigitalOffering;
use App\Models\User;

class DigitalOfferingPolicy
{
    /**
     * Mitra aktif, terverifikasi, dan tidak wajib ganti password boleh mengelola solusi digitalnya (FR-18.1).
     */
    public function manage(User $user): bool
    {
        return $user->isMitra()
            && $user->isEnabled()
            && ! $user->trashed()
            && $user->hasVerifiedEmail()
            && ! $user->must_change_password;
    }

    /**
     * UMKM aktif, terverifikasi, dan tidak wajib ganti password boleh melihat katalog penawaran mitra (FR-18.2).
     */
    public function viewCatalog(User $user): bool
    {
        return $user->isUmkm()
            && $user->isEnabled()
            && ! $user->trashed()
            && $user->hasVerifiedEmail()
            && ! $user->must_change_password;
    }

    /**
     * Hanya Mitra yang sudah memiliki profil organisasi yang dapat mempublikasikan penawaran baru (BR-01).
     */
    public function create(User $user): bool
    {
        return $this->manage($user) && $user->partnerProfile()->exists();
    }

    /**
     * Hanya pemilik organisasi penyedia penawaran yang boleh mengubah, mempublikasikan, atau mengarsipkan (BR-01).
     */
    public function update(User $user, DigitalOffering $digitalOffering): bool
    {
        return $this->manage($user) && $digitalOffering->partnerProfile?->user_id === $user->id;
    }

    public function publish(User $user, DigitalOffering $digitalOffering): bool
    {
        return $this->update($user, $digitalOffering);
    }

    public function archive(User $user, DigitalOffering $digitalOffering): bool
    {
        return $this->update($user, $digitalOffering);
    }
}
