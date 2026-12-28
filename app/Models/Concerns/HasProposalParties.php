<?php

namespace App\Models\Concerns;

use App\Models\Business;
use App\Models\PartnerProfile;
use App\Models\User;

trait HasProposalParties
{
    /**
     * Tentukan apakah user tertentu adalah penerima proposal (pihak lawan dari initiator).
     */
    public function isRecipient(User $user): bool
    {
        if ($this->initiated_by === $user->id) {
            return false;
        }

        // Jika diajukan oleh UMKM, penerima adalah Mitra pemilik partner_profile
        if ($this->business && $this->business->user_id === $this->initiated_by) {
            return $this->partnerProfile && $this->partnerProfile->user_id === $user->id;
        }

        // Jika diajukan oleh Mitra, penerima adalah UMKM pemilik business
        if ($this->partnerProfile && $this->partnerProfile->user_id === $this->initiated_by) {
            return $this->business && $this->business->user_id === $user->id;
        }

        return false;
    }

    /**
     * Tentukan apakah user terlibat dalam proposal (sebagai pemilik UMKM atau pemilik Mitra).
     */
    public function isParticipant(User $user): bool
    {
        return ($this->business && $this->business->user_id === $user->id)
            || ($this->partnerProfile && $this->partnerProfile->user_id === $user->id);
    }

    /** Pihak pengirim proposal: pemilik organisasi yang membuat proposal. */
    public function senderParty(): string
    {
        return $this->business && $this->business->user_id === $this->initiated_by ? 'umkm' : 'mitra';
    }

    /** Pihak user dalam kemitraan ini ('umkm' | 'mitra'), null bila bukan peserta. */
    public function partyOf(?User $user): ?string
    {
        if (! $user) {
            return null;
        }
        if ($this->business && $this->business->user_id === $user->id) {
            return 'umkm';
        }
        if ($this->partnerProfile && $this->partnerProfile->user_id === $user->id) {
            return 'mitra';
        }

        return null;
    }

    public function ownerOfParty(string $party): ?User
    {
        return $party === 'umkm' ? $this->business?->user : $this->partnerProfile?->user;
    }

    public function partyOfUserId(?int $userId): string
    {
        return $this->business && $this->business->user_id === $userId ? 'umkm' : 'mitra';
    }

    public function organizationOfParty(string $party): Business|PartnerProfile|null
    {
        return $party === 'umkm' ? $this->business : $this->partnerProfile;
    }
}
