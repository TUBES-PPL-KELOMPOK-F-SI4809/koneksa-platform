<?php

namespace App\Models\Concerns;

trait HasPartnershipState
{
    /**
     * Daftar status kemitraan tujuan yang valid dari status saat ini.
     *
     * @return array<int, string>
     */
    public function allowedNextPartnershipStatuses(): array
    {
        return static::PARTNERSHIP_TRANSITIONS[$this->status] ?? [];
    }

    public function hasPendingTransition(): bool
    {
        return $this->pending_transition_status !== null;
    }

    public function isPartnershipManageable(): bool
    {
        return in_array($this->status, [static::STATUS_ACCEPTED, static::STATUS_ONGOING], true);
    }

    public function canRecordCollaborationResult(): bool
    {
        return in_array($this->status, [static::STATUS_ONGOING, static::STATUS_COMPLETED], true);
    }

    public function isPending(): bool
    {
        return $this->status === static::STATUS_PENDING;
    }

    public function isAccepted(): bool
    {
        return $this->status === static::STATUS_ACCEPTED;
    }

    public function isRejected(): bool
    {
        return $this->status === static::STATUS_REJECTED;
    }

    /** Proposal yang sudah diterima diperlakukan sebagai kemitraan. */
    public function isPartnership(): bool
    {
        return in_array($this->status, [
            static::STATUS_ACCEPTED, static::STATUS_ONGOING, static::STATUS_COMPLETED, static::STATUS_TERMINATED,
        ], true);
    }

    /**
     * Status kemitraan versi alur referensi, diturunkan dari kolom yang ada:
     * accepted tanpa versi = drafting, accepted dengan versi = awaiting_approval,
     * ongoing + transisi selesai tertunda = completion_requested, terminated = cancelled.
     */
    public function partnershipStatus(): string
    {
        return match ($this->status) {
            static::STATUS_ACCEPTED => $this->current_agreement_version > 0 ? 'awaiting_approval' : 'drafting',
            static::STATUS_ONGOING => $this->pending_transition_status === static::STATUS_COMPLETED
                ? 'completion_requested' : 'ongoing',
            static::STATUS_COMPLETED => 'completed',
            static::STATUS_TERMINATED => 'cancelled',
            default => $this->status,
        };
    }
}
