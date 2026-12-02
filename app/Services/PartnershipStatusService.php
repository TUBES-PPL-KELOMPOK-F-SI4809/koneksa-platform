<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Collaboration;
use App\Models\CollaborationProposal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PartnershipStatusService
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    /**
     * Ajukan atau konfirmasi transisi status kemitraan secara bilateral (FR-17.2 / BR-06).
     *
     * @return array{proposal: CollaborationProposal, outcome: 'requested'|'confirmed', message: string}
     */
    public function requestOrConfirm(
        User $actor,
        CollaborationProposal $proposal,
        string $targetStatus,
        ?string $note = null
    ): array {
        return DB::transaction(function () use ($actor, $proposal, $targetStatus, $note): array {
            $locked = CollaborationProposal::query()
                ->whereKey($proposal->id)
                ->with(['business', 'partnerProfile'])
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize('managePartnership', $locked);

            $this->ensureTransitionIsAllowed($locked, $targetStatus);

            $cleanNote = $note !== null && trim($note) !== '' ? trim($note) : null;
            $targetLabel = $this->statusLabel($targetStatus);

            // Tahap 1: Pihak pertama mengajukan & mengonfirmasi transisi status
            if (! $locked->hasPendingTransition()) {
                $locked->update([
                    'pending_transition_status' => $targetStatus,
                    'transition_requested_by' => $actor->id,
                    'transition_requested_at' => now(),
                    'transition_note' => $cleanNote,
                ]);

                $this->auditLogService->log(
                    AuditLog::MODULE_COLLABORATION,
                    'collaboration.transition_requested',
                    "Pengajuan perubahan status kemitraan #{$locked->id} menjadi {$targetLabel} menunggu konfirmasi pihak terkait.",
                    $locked,
                    [
                        'current_status' => $locked->status,
                        'target_status' => $targetStatus,
                        'note' => $cleanNote,
                    ],
                    $actor
                );

                return [
                    'proposal' => $locked->fresh(),
                    'outcome' => 'requested',
                    'message' => "Konfirmasi Anda untuk status \"{$targetLabel}\" telah dicatat. Menunggu persetujuan pihak mitra terkait.",
                ];
            }

            // Pencegahan unilateral: pengaju pertama tidak dapat menyetujui permintaannya sendiri
            if ((int) $locked->transition_requested_by === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'target_status' => 'Anda sudah mengonfirmasi perubahan status ini. Menunggu persetujuan pihak mitra terkait.',
                ]);
            }

            if ($locked->pending_transition_status !== $targetStatus) {
                $pendingLabel = $this->statusLabel($locked->pending_transition_status);

                throw ValidationException::withMessages([
                    'target_status' => "Masih terdapat permintaan perubahan status ke \"{$pendingLabel}\" yang menunggu persetujuan atau penolakan Anda.",
                ]);
            }

            // Tahap 2: Pihak lawan menyetujui — persetujuan bilateral terpenuhi
            $oldStatus = $locked->status;
            $requestedBy = $locked->transition_requested_by;

            $locked->update([
                'status' => $targetStatus,
                'started_at' => $targetStatus === CollaborationProposal::STATUS_ONGOING
                    ? ($locked->started_at ?? now())
                    : $locked->started_at,
                'completed_at' => $targetStatus === CollaborationProposal::STATUS_COMPLETED
                    ? now()
                    : $locked->completed_at,
                'terminated_at' => $targetStatus === CollaborationProposal::STATUS_TERMINATED
                    ? now()
                    : $locked->terminated_at,
                'pending_transition_status' => null,
                'transition_requested_by' => null,
                'transition_requested_at' => null,
                'transition_note' => $cleanNote ?? $locked->transition_note,
            ]);

            if ($locked->collaboration) {
                $collaborationStatus = match ($targetStatus) {
                    CollaborationProposal::STATUS_ONGOING => Collaboration::STATUS_ONGOING,
                    CollaborationProposal::STATUS_COMPLETED => Collaboration::STATUS_COMPLETED,
                    CollaborationProposal::STATUS_TERMINATED => Collaboration::STATUS_CANCELLED,
                    default => $locked->collaboration->status,
                };

                $locked->collaboration->update(['status' => $collaborationStatus]);
            }

            $this->auditLogService->log(
                AuditLog::MODULE_COLLABORATION,
                "collaboration.status_{$targetStatus}",
                "Status kemitraan #{$locked->id} resmi berubah dari {$this->statusLabel($oldStatus)} menjadi {$targetLabel} atas persetujuan bilateral.",
                $locked,
                [
                    'old_status' => $oldStatus,
                    'new_status' => $targetStatus,
                    'requested_by' => $requestedBy,
                    'confirmed_by' => $actor->id,
                    'note' => $cleanNote ?? $locked->transition_note,
                ],
                $actor
            );

            return [
                'proposal' => $locked->fresh(),
                'outcome' => 'confirmed',
                'message' => "Status kemitraan resmi diperbarui menjadi \"{$targetLabel}\" berdasarkan persetujuan kedua pihak.",
            ];
        }, attempts: 3);
    }

    /**
     * Pihak lawan menolak permintaan transisi status kemitraan.
     */
    public function rejectTransition(User $actor, CollaborationProposal $proposal, ?string $note = null): CollaborationProposal
    {
        return DB::transaction(function () use ($actor, $proposal, $note): CollaborationProposal {
            $locked = CollaborationProposal::query()
                ->whereKey($proposal->id)
                ->with(['business', 'partnerProfile'])
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize('managePartnership', $locked);

            if (! $locked->hasPendingTransition()) {
                throw ValidationException::withMessages([
                    'decision' => 'Tidak ada permintaan perubahan status yang sedang menunggu persetujuan.',
                ]);
            }

            if ((int) $locked->transition_requested_by === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'decision' => 'Anda adalah pengaju permintaan ini. Gunakan opsi batalkan permintaan apabila ingin menarik pengajuan.',
                ]);
            }

            $rejectedTarget = $locked->pending_transition_status;
            $cleanNote = $note !== null && trim($note) !== '' ? trim($note) : null;

            $locked->update([
                'pending_transition_status' => null,
                'transition_requested_by' => null,
                'transition_requested_at' => null,
                'transition_note' => $cleanNote,
            ]);

            $this->auditLogService->log(
                AuditLog::MODULE_COLLABORATION,
                'collaboration.transition_rejected',
                "Permintaan perubahan status kemitraan #{$locked->id} ke {$this->statusLabel($rejectedTarget)} ditolak oleh pihak terkait.",
                $locked,
                [
                    'rejected_target_status' => $rejectedTarget,
                    'note' => $cleanNote,
                ],
                $actor
            );

            return $locked->fresh();
        }, attempts: 3);
    }

    /**
     * Pihak pengaju membatalkan permintaan transisi status miliknya sebelum direspon.
     */
    public function cancelTransition(User $actor, CollaborationProposal $proposal): CollaborationProposal
    {
        return DB::transaction(function () use ($actor, $proposal): CollaborationProposal {
            $locked = CollaborationProposal::query()
                ->whereKey($proposal->id)
                ->with(['business', 'partnerProfile'])
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize('managePartnership', $locked);

            if (! $locked->hasPendingTransition()) {
                throw ValidationException::withMessages([
                    'decision' => 'Tidak ada permintaan perubahan status yang aktif untuk dibatalkan.',
                ]);
            }

            if ((int) $locked->transition_requested_by !== (int) $actor->id) {
                throw ValidationException::withMessages([
                    'decision' => 'Hanya pihak pengaju yang dapat membatalkan permintaan perubahan status ini.',
                ]);
            }

            $cancelledTarget = $locked->pending_transition_status;

            $locked->update([
                'pending_transition_status' => null,
                'transition_requested_by' => null,
                'transition_requested_at' => null,
                'transition_note' => null,
            ]);

            $this->auditLogService->log(
                AuditLog::MODULE_COLLABORATION,
                'collaboration.transition_cancelled',
                "Permintaan perubahan status kemitraan #{$locked->id} ke {$this->statusLabel($cancelledTarget)} dibatalkan oleh pengaju.",
                $locked,
                ['cancelled_target_status' => $cancelledTarget],
                $actor
            );

            return $locked->fresh();
        }, attempts: 3);
    }

    private function ensureTransitionIsAllowed(CollaborationProposal $proposal, string $targetStatus): void
    {
        if (in_array($proposal->status, [
            CollaborationProposal::STATUS_PENDING,
            CollaborationProposal::STATUS_REJECTED,
        ], true)) {
            throw ValidationException::withMessages([
                'target_status' => 'Kemitraan hanya dapat dikelola dari proposal yang sudah diterima (BR-06).',
            ]);
        }

        if (in_array($proposal->status, [
            CollaborationProposal::STATUS_COMPLETED,
            CollaborationProposal::STATUS_TERMINATED,
        ], true)) {
            throw ValidationException::withMessages([
                'target_status' => 'Kemitraan yang sudah selesai atau dihentikan tidak dapat diubah lagi.',
            ]);
        }

        if (! in_array($targetStatus, $proposal->allowedNextPartnershipStatuses(), true)) {
            throw ValidationException::withMessages([
                'target_status' => 'Transisi status kemitraan yang dipilih tidak valid untuk status saat ini.',
            ]);
        }
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            CollaborationProposal::STATUS_PENDING => 'Menunggu Respon Proposal',
            CollaborationProposal::STATUS_ACCEPTED => 'Diterima (Siap Dimulai)',
            CollaborationProposal::STATUS_REJECTED => 'Ditolak',
            CollaborationProposal::STATUS_ONGOING => 'Sedang Berjalan',
            CollaborationProposal::STATUS_COMPLETED => 'Selesai',
            CollaborationProposal::STATUS_TERMINATED => 'Dihentikan',
            default => ucfirst($status),
        };
    }
}
