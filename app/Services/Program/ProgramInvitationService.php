<?php

namespace App\Services\Program;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\PartnerProfile;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProgramInvitationService
{
    public function __construct(
        protected AuditLogService $auditLogService
    ) {}

    /**
     * Mengirimkan undangan khusus (VIP) kepada UMKM atau Mitra Industri terpilih (FR-26.1, BR-09, BR-11).
     */
    public function sendInvitation(
        User $actor,
        Program $program,
        string $participantType,
        int $organizationId,
        ?string $invitationNote = null
    ): ProgramApplication {
        Gate::forUser($actor)->authorize('update', $program);
        $this->ensureValidParticipantType($participantType);

        try {
            return DB::transaction(
                fn (): ProgramApplication => $this->dispatchInvitation(
                    $actor,
                    $program,
                    $participantType,
                    $organizationId,
                    $invitationNote
                ),
                attempts: 3
            );
        } catch (QueryException $exception) {
            if ($this->isUniqueConstraintViolation($exception)) {
                throw ValidationException::withMessages([
                    'organization_id' => 'Organisasi ini sudah terdaftar atau telah menerima undangan VIP pada program ini.',
                ]);
            }

            throw $exception;
        }
    }

    private function dispatchInvitation(
        User $actor,
        Program $program,
        string $participantType,
        int $organizationId,
        ?string $invitationNote
    ): ProgramApplication {
        /** @var Program $lockedProgram */
        $lockedProgram = Program::query()
            ->whereKey($program->id)
            ->lockForUpdate()
            ->firstOrFail();

        $this->ensureProgramEligibleForInvitation($lockedProgram, $participantType);

        [$column, $organizationName] = $this->resolveActiveOrganization($participantType, $organizationId);
        $this->ensureInvitationSlotAvailable($lockedProgram, $column, $organizationId);

        $invitation = ProgramApplication::create([
            'program_id' => $lockedProgram->id,
            'business_id' => $participantType === User::ROLE_UMKM ? $organizationId : null,
            'partner_profile_id' => $participantType === User::ROLE_MITRA ? $organizationId : null,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $actor->id,
            'application_note' => $invitationNote,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $this->logInvitationSent($actor, $lockedProgram, $invitation, $organizationName, $participantType, $organizationId);

        return $invitation;
    }

    private function ensureValidParticipantType(string $participantType): void
    {
        if (! in_array($participantType, [User::ROLE_UMKM, User::ROLE_MITRA], true)) {
            throw ValidationException::withMessages([
                'participant_type' => 'Jenis sasaran undangan tidak valid.',
            ]);
        }
    }

    private function ensureProgramEligibleForInvitation(Program $program, string $participantType): void
    {
        if ($program->isDraft()) {
            throw ValidationException::withMessages([
                'program' => 'Publikasikan program terlebih dahulu sebelum mengirim undangan VIP.',
            ]);
        }

        if ($program->isClosed()) {
            throw ValidationException::withMessages([
                'program' => 'Program sudah ditutup sehingga tidak dapat mengirim undangan VIP baru.',
            ]);
        }

        if (! $program->allowsParticipantRole($participantType)) {
            $targetLabel = $program->target_participant === Program::TARGET_UMKM
                ? 'pelaku UMKM'
                : 'Mitra Industri';

            throw ValidationException::withMessages([
                'participant_type' => "Program ini hanya ditujukan bagi {$targetLabel}.",
            ]);
        }
    }

    private function ensureInvitationSlotAvailable(Program $program, string $column, int $organizationId): void
    {
        $occupied = $program->acceptedApplications()->count();
        if ($occupied >= $program->quota) {
            throw ValidationException::withMessages([
                'quota' => "Kuota kegiatan ({$program->quota} peserta) sudah penuh.",
            ]);
        }

        $alreadyExists = ProgramApplication::query()
            ->where('program_id', $program->id)
            ->where($column, $organizationId)
            ->exists();

        if ($alreadyExists) {
            throw ValidationException::withMessages([
                'organization_id' => 'Organisasi ini sudah terdaftar atau telah menerima undangan VIP pada program ini.',
            ]);
        }
    }

    private function logInvitationSent(
        User $actor,
        Program $program,
        ProgramApplication $invitation,
        string $organizationName,
        string $participantType,
        int $organizationId
    ): void {
        $this->auditLogService->log(
            AuditLog::MODULE_PROGRAM,
            'program_invitation.sent',
            "Pemda mengirim undangan VIP ke {$organizationName} untuk program {$program->title}",
            $invitation,
            [
                'program_id' => $program->id,
                'participant_type' => $participantType,
                'organization_id' => $organizationId,
            ],
            $actor
        );
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;

        return in_array($sqlState, ['23000', '23505'], true);
    }

    /**
     * Penerima undangan VIP mengonfirmasi atau menolak kehadiran dengan penguncian kuota atomik (FR-26.2, BR-10, BR-11).
     */
    public function respond(
        User $recipient,
        ProgramApplication $invitation,
        string $decision,
        ?string $responseNote = null
    ): ProgramApplication {
        Gate::forUser($recipient)->authorize('respondVip', $invitation);

        if (! in_array($decision, [ProgramApplication::STATUS_CONFIRMED, ProgramApplication::STATUS_REJECTED], true)) {
            throw ValidationException::withMessages([
                'status' => 'Respon undangan hanya boleh mengonfirmasi atau menolak kehadiran.',
            ]);
        }

        return DB::transaction(function () use ($recipient, $invitation, $decision, $responseNote): ProgramApplication {
            /** @var Program $lockedProgram */
            $lockedProgram = Program::query()
                ->whereKey($invitation->program_id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var ProgramApplication $lockedInvitation */
            $lockedInvitation = ProgramApplication::query()
                ->whereKey($invitation->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($lockedInvitation->entry_type === ProgramApplication::ENTRY_VIP_INVITATION, 404);

            if ($lockedInvitation->status !== ProgramApplication::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'decision' => 'Undangan VIP ini sudah direspons sebelumnya.',
                ]);
            }

            if ($decision === ProgramApplication::STATUS_CONFIRMED) {
                if ($lockedProgram->ends_at !== null && now()->gt($lockedProgram->ends_at)) {
                    throw ValidationException::withMessages([
                        'decision' => 'Program telah berakhir sehingga kehadiran tidak dapat dikonfirmasi.',
                    ]);
                }

                $occupied = $lockedProgram->acceptedApplications()->count();
                if ($occupied >= $lockedProgram->quota) {
                    throw ValidationException::withMessages([
                        'decision' => "Kuota kegiatan ({$lockedProgram->quota} peserta) sudah penuh. Kehadiran tidak dapat dikonfirmasi.",
                    ]);
                }
            }

            $lockedInvitation->update([
                'status' => $decision,
                'reviewed_by' => $recipient->id,
                'review_note' => $responseNote,
                'reviewed_at' => now(),
            ]);

            $actionText = $decision === ProgramApplication::STATUS_CONFIRMED
                ? 'mengonfirmasi kehadiran pada'
                : 'menolak undangan';

            $this->auditLogService->log(
                AuditLog::MODULE_PROGRAM,
                'program_invitation.responded',
                "{$recipient->name} {$actionText} program {$lockedProgram->title}",
                $lockedInvitation,
                [
                    'program_id' => $lockedProgram->id,
                    'status' => $decision,
                    'response_note' => $responseNote,
                ],
                $recipient
            );

            return $lockedInvitation->fresh(['program']);
        }, attempts: 3);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveActiveOrganization(string $participantType, int $organizationId): array
    {
        if ($participantType === User::ROLE_UMKM) {
            $business = Business::query()->with('user')->find($organizationId);
            if (! $business || ! $business->user || ! $business->user->isEnabled() || $business->user->trashed()) {
                throw ValidationException::withMessages([
                    'organization_id' => 'Profil UMKM tidak ditemukan atau akun pemiliknya tidak aktif.',
                ]);
            }

            return ['business_id', $business->name];
        }

        $partner = PartnerProfile::query()->with('user')->find($organizationId);
        if (! $partner || ! $partner->user || ! $partner->user->isEnabled() || $partner->user->trashed()) {
            throw ValidationException::withMessages([
                'organization_id' => 'Profil Mitra Industri tidak ditemukan atau akun pemiliknya tidak aktif.',
            ]);
        }

        return ['partner_profile_id', $partner->organization_name];
    }
}
