<?php

namespace App\Services\Koneksa;

use App\Models\AgreementVersion;
use App\Models\AuditLog;
use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\CollaborationUpdate;
use App\Models\PartnershipApproval;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\Org;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Siklus kemitraan (FR-17.2, FR-24, FR-25, FR-30) mengikuti state machine referensi:
 * drafting -> awaiting_approval (kesepakatan berversi) -> ongoing -> completion_requested
 * -> completed; drafting/awaiting_approval dapat dibatalkan.
 * Status disimpan di kolom `collaboration_proposals.status` yang sudah ada.
 */
class PartnershipFlow
{
    public const REMINDER_COOLDOWN_HOURS = 24;

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array{summary: string, scope: string, targets: string, startDate: string, endDate: string}  $input
     */
    public function proposeAgreement(User $actor, CollaborationProposal $partnership, array $input): int
    {
        return $this->mutate($actor, $partnership, function (CollaborationProposal $p, string $party) use ($actor, $input) {
            $this->assertStatus($p, ['drafting', 'awaiting_approval'], 'Kesepakatan hanya dapat disusun sebelum kemitraan berjalan.');
            $version = $p->current_agreement_version + 1;

            AgreementVersion::create([
                'collaboration_proposal_id' => $p->id,
                'version' => $version,
                'summary' => $input['summary'],
                'scope' => $input['scope'],
                'targets' => $input['targets'],
                'start_date' => $input['startDate'],
                'end_date' => $input['endDate'],
                'created_by_party' => $party,
                'created_by' => $actor->id,
            ]);
            $this->approve($p, 'agreement', $version, $party, $actor);

            $from = $p->partnershipStatus();
            $p->update([
                'current_agreement_version' => $version,
                'agreement_summary' => $input['summary'],
                'target_goals' => $input['targets'],
                'period_start' => $input['startDate'],
                'period_end' => $input['endDate'],
                'last_activity_at' => now(),
            ]);

            $this->log($actor, $p, 'agreement.propose', "Mengajukan kesepakatan versi {$version}",
                ['version' => $version, 'from' => $from, 'to' => 'awaiting_approval']);
            $this->notifyOther($p, $party, 'agreement_proposed', fn ($name) => $version === 1
                ? "{$name} mengajukan kesepakatan" : "{$name} merevisi kesepakatan (versi {$version})",
                "\"{$p->title}\" — tinjau dan setujui versi {$version}.");

            return $version;
        });
    }

    public function approveAgreement(User $actor, CollaborationProposal $partnership, int $version): string
    {
        return $this->mutate($actor, $partnership, function (CollaborationProposal $p, string $party) use ($actor, $version) {
            if ($p->partnershipStatus() !== 'awaiting_approval') {
                throw new HttpException(409, 'Tidak ada kesepakatan yang menunggu persetujuan.');
            }
            if ($version !== (int) $p->current_agreement_version) {
                throw new HttpException(409, "Kesepakatan sudah direvisi ke versi {$p->current_agreement_version}. Tinjau versi terbaru.");
            }
            if ($p->approvals()->where(['subject' => 'agreement', 'version' => $version, 'party' => $party])->exists()) {
                throw new HttpException(409, 'Anda sudah menyetujui versi ini.');
            }

            $this->approve($p, 'agreement', $version, $party, $actor);
            $this->log($actor, $p, 'agreement.approve', "Menyetujui kesepakatan versi {$version}", ['version' => $version]);

            $parties = $p->approvals()->where(['subject' => 'agreement', 'version' => $version])->pluck('party');
            if ($parties->contains('umkm') && $parties->contains('mitra')) {
                $p->update(['status' => CollaborationProposal::STATUS_ONGOING, 'started_at' => now(), 'last_activity_at' => now()]);
                $this->log($actor, $p, 'partnership.start', 'Kemitraan mulai berjalan',
                    ['from' => 'awaiting_approval', 'to' => 'ongoing', 'version' => $version]);
                $this->notifyOther($p, $party, 'partnership_started',
                    fn ($name) => "{$name} menyetujui kesepakatan — kemitraan berjalan",
                    "\"{$p->title}\" — catat progres secara berkala.");
                $this->notifier->toStaff('partnership_started', "Kemitraan mulai berjalan: {$p->title}",
                    'Kedua pihak menyetujui kesepakatan.', "/pemda/kemitraan/{$p->id}");

                return 'ongoing';
            }

            $p->update(['last_activity_at' => now()]);
            $this->notifyOther($p, $party, 'agreement_approved',
                fn ($name) => "{$name} menyetujui kesepakatan versi {$version}",
                "\"{$p->title}\" — persetujuan Anda dibutuhkan agar kemitraan berjalan.");

            return 'awaiting_approval';
        });
    }

    /**
     * @param  array{title: string, note: string, progressPct: int}  $input
     */
    public function addProgress(User $actor, CollaborationProposal $partnership, array $input): void
    {
        $this->mutate($actor, $partnership, function (CollaborationProposal $p, string $party) use ($actor, $input) {
            if ($p->partnershipStatus() !== 'ongoing') {
                throw new HttpException(409, 'Progres hanya dapat dicatat saat kemitraan berjalan.');
            }
            CollaborationUpdate::create([
                'collaboration_proposal_id' => $p->id,
                'created_by' => $actor->id,
                'activity_title' => $input['title'],
                'progress_note' => $input['note'],
                'progress_percentage' => $input['progressPct'],
            ]);
            $p->update(['last_activity_at' => now()]);
            $this->log($actor, $p, 'progress.add', "Mencatat progres {$input['progressPct']}%", ['progressPct' => $input['progressPct']]);
            $this->notifyOther($p, $party, 'progress_added',
                fn ($name) => "{$name} mencatat progres {$input['progressPct']}%", $input['title']);
        });
    }

    /**
     * @param  array{summary: string, realization: string, declaredValueIdr: int}  $input
     */
    public function requestCompletion(User $actor, CollaborationProposal $partnership, array $input): void
    {
        $this->mutate($actor, $partnership, function (CollaborationProposal $p, string $party) use ($actor, $input) {
            $this->assertStatus($p, ['ongoing'], 'Penyelesaian hanya dapat diajukan saat kemitraan berjalan.');
            $round = $p->completion_round + 1;

            CollaborationResult::updateOrCreate(['collaboration_proposal_id' => $p->id], [
                'recorded_by' => $actor->id,
                'updated_by' => $actor->id,
                'result_summary' => $input['summary'],
                'activity_realization' => $input['realization'],
                'declared_value' => $input['declaredValueIdr'],
                'achievement_status' => $input['achievementStatus'],
                'achievement_percentage' => $input['achievementPercentage'] ?? null,
                'target_achievement' => $p->target_goals ?? $input['summary'],
                'recorded_at' => now(),
            ]);
            $this->approve($p, 'completion', $round, $party, $actor);
            $p->update([
                'completion_round' => $round,
                'pending_transition_status' => CollaborationProposal::STATUS_COMPLETED,
                'transition_requested_by' => $actor->id,
                'transition_requested_at' => now(),
                'last_activity_at' => now(),
            ]);

            $this->log($actor, $p, 'completion.request', 'Mengajukan penyelesaian kemitraan',
                ['from' => 'ongoing', 'to' => 'completion_requested', 'round' => $round]);
            $this->notifyOther($p, $party, 'completion_requested',
                fn ($name) => "{$name} mengajukan penyelesaian kemitraan",
                "\"{$p->title}\" — tinjau hasil lalu konfirmasi atau tolak.");
        });
    }

    public function approveCompletion(User $actor, CollaborationProposal $partnership): void
    {
        $this->mutate($actor, $partnership, function (CollaborationProposal $p, string $party) use ($actor) {
            $this->assertCounterpartOfRequest($p, $actor, 'Penyelesaian harus dikonfirmasi oleh pihak lain.');
            $this->approve($p, 'completion', (int) $p->completion_round, $party, $actor);
            $p->update([
                'status' => CollaborationProposal::STATUS_COMPLETED,
                'completed_at' => now(),
                'pending_transition_status' => null,
                'last_activity_at' => now(),
            ]);
            $this->log($actor, $p, 'completion.approve', 'Mengonfirmasi kemitraan selesai',
                ['from' => 'completion_requested', 'to' => 'completed', 'round' => $p->completion_round]);
            $this->notifyOther($p, $party, 'completion_approved',
                fn ($name) => "{$name} mengonfirmasi kemitraan selesai", "\"{$p->title}\" tercatat selesai.");
            $this->notifier->toStaff('partnership_completed', "Kemitraan selesai: {$p->title}",
                'Hasil dikonfirmasi kedua pihak.', "/pemda/kemitraan/{$p->id}");
        });
    }

    public function rejectCompletion(User $actor, CollaborationProposal $partnership, string $reason): void
    {
        $this->mutate($actor, $partnership, function (CollaborationProposal $p, string $party) use ($actor, $reason) {
            $this->assertCounterpartOfRequest($p, $actor, 'Penolakan penyelesaian dilakukan oleh pihak lain.');
            $p->update([
                'pending_transition_status' => null,
                'transition_requested_by' => null,
                'transition_requested_at' => null,
                'transition_note' => $reason,
                'last_activity_at' => now(),
            ]);
            $this->log($actor, $p, 'completion.reject', 'Menolak klaim penyelesaian',
                ['from' => 'completion_requested', 'to' => 'ongoing', 'reason' => $reason]);
            $this->notifyOther($p, $party, 'completion_rejected',
                fn ($name) => "{$name} menolak klaim penyelesaian", "Alasan: {$reason}");
        });
    }

    public function cancel(User $actor, CollaborationProposal $partnership, string $reason): void
    {
        $this->mutate($actor, $partnership, function (CollaborationProposal $p, string $party) use ($actor, $reason) {
            $from = $p->partnershipStatus();
            $this->assertStatus($p, ['drafting', 'awaiting_approval'], 'Kemitraan hanya dapat dibatalkan sebelum berjalan.');
            $p->update([
                'status' => CollaborationProposal::STATUS_TERMINATED,
                'terminated_at' => now(),
                'cancelled_at' => now(),
                'transition_note' => $reason,
                'last_activity_at' => now(),
            ]);
            $this->log($actor, $p, 'partnership.cancel', 'Membatalkan kemitraan',
                ['from' => $from, 'to' => 'cancelled', 'reason' => $reason]);
            $this->notifyOther($p, $party, 'partnership_cancelled',
                fn ($name) => "{$name} membatalkan kemitraan", "\"{$p->title}\" — alasan: {$reason}");
            $this->notifier->toStaff('partnership_cancelled', "Kemitraan dibatalkan: {$p->title}",
                "Alasan: {$reason}", "/pemda/kemitraan/{$p->id}");
        });
    }

    /**
     * Pemda mengirim pengingat ke kedua pihak (FR-29), dibatasi satu kali per 24 jam.
     */
    public function remind(User $actor, CollaborationProposal $partnership, string $message): void
    {
        DB::transaction(function () use ($actor, $partnership, $message) {
            $p = CollaborationProposal::query()->lockForUpdate()->findOrFail($partnership->id);
            $p->load(['business.user', 'partnerProfile.user']);
            if (! $p->isPartnership() || in_array($p->partnershipStatus(), ['completed', 'cancelled'], true)) {
                throw new HttpException(409, 'Pengingat hanya untuk kemitraan yang belum selesai.');
            }
            $last = AuditLog::query()->where('auditable_type', $p->getMorphClass())->where('auditable_id', $p->id)
                ->where('action', 'pemda.remind')->latest('created_at')->value('created_at');
            if ($last && now()->diffInHours($last, true) < self::REMINDER_COOLDOWN_HOURS) {
                throw new HttpException(429, 'Pengingat sudah dikirim dalam 24 jam terakhir.');
            }
            $this->log($actor, $p, 'pemda.remind', 'Pemda mengirim pengingat', ['message' => $message]);
            $this->notifier->toUsers([$p->business?->user, $p->partnerProfile?->user], 'pemda_reminder',
                'Pengingat dari Pemda', $message, "/app/kemitraan/{$p->id}");
        });
    }

    /**
     * Kunci baris kemitraan, pastikan aktor adalah peserta, lalu jalankan mutasi dalam transaksi.
     *
     * @template T
     *
     * @param  callable(CollaborationProposal, string): T  $fn
     * @return T
     */
    private function mutate(User $actor, CollaborationProposal $partnership, callable $fn): mixed
    {
        return DB::transaction(function () use ($actor, $partnership, $fn) {
            $p = CollaborationProposal::query()->lockForUpdate()->findOrFail($partnership->id);
            $p->load(['business.user', 'partnerProfile.user']);
            $party = $p->partyOf($actor);
            if (! $party || ! $p->isPartnership()) {
                throw new HttpException(404, 'Kemitraan tidak ditemukan');
            }

            return $fn($p, $party);
        });
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function assertStatus(CollaborationProposal $p, array $allowed, string $message): void
    {
        if (! in_array($p->partnershipStatus(), $allowed, true)) {
            throw new HttpException(409, $message);
        }
    }

    private function assertCounterpartOfRequest(CollaborationProposal $p, User $actor, string $message): void
    {
        $this->assertStatus($p, ['completion_requested'], 'Tidak ada permintaan penyelesaian yang menunggu.');
        if ($p->transition_requested_by === null || $p->transition_requested_by === $actor->id) {
            throw new HttpException(403, $message);
        }
    }

    private function approve(CollaborationProposal $p, string $subject, int $version, string $party, User $actor): void
    {
        PartnershipApproval::create([
            'collaboration_proposal_id' => $p->id,
            'subject' => $subject,
            'version' => $version,
            'party' => $party,
            'user_id' => $actor->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function log(User $actor, CollaborationProposal $p, string $action, string $description, array $meta = []): void
    {
        $this->audit->log('collaboration', $action, "{$description} \"{$p->title}\"", $p, $meta, $actor);
    }

    private function notifyOther(CollaborationProposal $p, string $actorParty, string $kind, callable $title, string $body): void
    {
        $actorOrg = $actorParty === 'umkm' ? $p->business : $p->partnerProfile;
        $other = $p->ownerOfParty($actorParty === 'umkm' ? 'mitra' : 'umkm');
        $this->notifier->toUsers([$other], $kind, $title(Org::name($actorOrg)), $body, "/app/kemitraan/{$p->id}");
    }
}
