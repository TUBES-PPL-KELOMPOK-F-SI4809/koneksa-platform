<?php

namespace App\Services\Program;

use App\Models\AuditLog;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProgramSelectionService
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Memutuskan penerimaan atau penolakan pendaftar program secara atomik dengan pessimistic locking (FR-15.2, BR-10).
     */
    public function decide(
        User $actor,
        Program $program,
        ProgramApplication $application,
        string $newStatus,
        ?string $reviewNote = null
    ): ProgramApplication {
        Gate::forUser($actor)->authorize('update', $program);

        if (! in_array($newStatus, [ProgramApplication::STATUS_ACCEPTED, ProgramApplication::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => 'Keputusan seleksi hanya boleh menerima atau menolak pendaftar.',
            ]);
        }

        return DB::transaction(function () use ($actor, $program, $application, $newStatus, $reviewNote): ProgramApplication {
            // Kunci baris program terlebih dahulu sebelum application agar urutan lock konsisten dan bebas race condition.
            /** @var Program $lockedProgram */
            $lockedProgram = Program::query()
                ->whereKey($program->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var ProgramApplication $lockedApp */
            $lockedApp = ProgramApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedApp->program_id === $lockedProgram->id, 404);

            $oldStatus = $lockedApp->status;

            if ($oldStatus === ProgramApplication::STATUS_CONFIRMED) {
                throw ValidationException::withMessages([
                    'decision' => 'Peserta yang sudah terkonfirmasi hadir tidak dapat diubah status seleksinya.',
                ]);
            }

            if ($newStatus === ProgramApplication::STATUS_ACCEPTED && $oldStatus !== ProgramApplication::STATUS_ACCEPTED) {
                $occupied = $lockedProgram->acceptedApplications()->count();

                if ($occupied >= $lockedProgram->quota) {
                    throw ValidationException::withMessages([
                        'decision' => "Kuota kegiatan ({$lockedProgram->quota} peserta) sudah penuh. Tidak dapat menerima pendaftar tambahan.",
                    ]);
                }
            }

            $lockedApp->update([
                'status' => $newStatus,
                'reviewed_by' => $actor->id,
                'review_note' => $reviewNote,
                'reviewed_at' => now(),
            ]);

            $lockedApp->loadMissing(['business:id,name', 'partnerProfile:id,organization_name']);
            $participantName = $lockedApp->business?->name
                ?? $lockedApp->partnerProfile?->organization_name
                ?? "Pendaftar #{$lockedApp->id}";
            $participantType = $lockedApp->business_id !== null ? 'umkm' : 'mitra';
            $actionLabel = $newStatus === ProgramApplication::STATUS_ACCEPTED ? 'menerima' : 'menolak';

            $this->auditLogService->log(
                AuditLog::MODULE_PROGRAM,
                'program_application.selected',
                "Pemda {$actionLabel} {$participantName} pada program {$lockedProgram->title}",
                $lockedApp,
                [
                    'program_id' => $lockedProgram->id,
                    'participant_type' => $participantType,
                    'entry_type' => $lockedApp->entry_type,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'review_note' => $reviewNote,
                ],
                $actor
            );

            return $lockedApp->fresh(['business.category', 'business.user', 'partnerProfile.user', 'reviewer']);
        }, attempts: 3);
    }
}
