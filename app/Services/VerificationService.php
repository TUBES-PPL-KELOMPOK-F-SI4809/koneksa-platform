<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VerificationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Mengajukan verifikasi administratif UMKM baru (FR-21.1).
     * Maksimal satu pengajuan berstatus pending per UMKM pada satu waktu.
     *
     * @param  array<string, mixed>  $data
     */
    public function submit(
        Business $business,
        User $actor,
        array $data,
        ?UploadedFile $attachment = null,
    ): VerificationRequest {
        return DB::transaction(function () use ($business, $actor, $data, $attachment): VerificationRequest {
            $lockedBusiness = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasPending = $lockedBusiness->verificationRequests()
                ->where('status', 'pending')
                ->exists();

            if ($hasPending) {
                throw ValidationException::withMessages([
                    'verification' => 'Masih terdapat pengajuan verifikasi yang sedang menunggu pemeriksaan.',
                ]);
            }

            $attachmentPath = $attachment
                ? $attachment->store('verification-attachments', 'public')
                : null;

            $verification = VerificationRequest::create([
                'business_id' => $lockedBusiness->id,
                'submitted_data' => [
                    'business_name' => $lockedBusiness->name,
                    'owner_name' => $actor->name,
                    'district' => $lockedBusiness->district,
                    'subdistrict' => $lockedBusiness->subdistrict,
                    'nib' => $data['nib'],
                    'npwp' => $data['npwp'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ],
                'attachment_path' => $attachmentPath,
                'status' => 'pending',
            ]);

            $this->auditLogService->log(
                module: AuditLog::MODULE_VERIFICATION,
                action: 'verification.submitted',
                description: "UMKM {$lockedBusiness->name} mengajukan verifikasi administratif.",
                auditable: $verification,
                metadata: [
                    'business_id' => $lockedBusiness->id,
                    'nib' => $data['nib'],
                ],
                actor: $actor,
            );

            return $verification;
        });
    }

    /**
     * Menetapkan keputusan verifikasi administratif UMKM oleh Pemerintah Daerah (FR-21.2).
     */
    public function decide(
        VerificationRequest $verificationRequest,
        User $pemda,
        string $decision,
        ?string $reviewNote = null,
    ): VerificationRequest {
        return DB::transaction(function () use ($verificationRequest, $pemda, $decision, $reviewNote): VerificationRequest {
            $locked = VerificationRequest::query()
                ->with('business')
                ->whereKey($verificationRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan verifikasi ini sudah pernah diputuskan.',
                ]);
            }

            $cleanNote = $reviewNote !== null ? trim($reviewNote) : null;
            if ($decision === 'rejected' && ($cleanNote === null || $cleanNote === '')) {
                throw ValidationException::withMessages([
                    'review_note' => 'Catatan atau alasan penolakan wajib diisi.',
                ]);
            }

            $locked->update([
                'status' => $decision,
                'reviewed_by' => $pemda->id,
                'review_note' => $cleanNote,
                'reviewed_at' => now(),
            ]);

            // Hasil verifikasi juga tercermin di profil (lencana "Terverifikasi" di direktori).
            if ($decision === 'approved') {
                $locked->business?->update(['verified_at' => now()]);
            }

            $this->auditLogService->log(
                module: AuditLog::MODULE_VERIFICATION,
                action: 'verification.decided',
                description: "Verifikasi UMKM {$locked->business?->name} diputuskan: {$decision}.",
                auditable: $locked,
                metadata: [
                    'business_id' => $locked->business_id,
                    'old_status' => 'pending',
                    'new_status' => $decision,
                    'review_note' => $cleanNote,
                ],
                actor: $pemda,
            );

            return $locked->fresh(['business', 'reviewer']);
        });
    }
}
