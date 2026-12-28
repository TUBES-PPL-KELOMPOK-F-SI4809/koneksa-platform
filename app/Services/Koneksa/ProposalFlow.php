<?php

namespace App\Services\Koneksa;

use App\Models\Business;
use App\Models\BusinessNeed;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\DigitalOffering;
use App\Models\PartnerProfile;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\Org;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Alur proposal kerja sama dua arah (FR-12): kirim, terima/tolak, tarik.
 * State machine: pending -> accepted | rejected | withdrawn.
 */
class ProposalFlow
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function send(User $actor, Business|PartnerProfile $sender, array $input): CollaborationProposal
    {
        if (! Org::isPublished($sender)) {
            throw new HttpException(422, 'Publikasikan profil organisasi Anda sebelum mengirim proposal.');
        }

        $receiver = $this->resolvePublishedReceiver($sender, (string) $input['receiverOrgId']);
        $business = $sender instanceof Business ? $sender : $receiver;
        $partner = $sender instanceof PartnerProfile ? $sender : $receiver;
        $needId = $input['needId'] ?? null;
        $offeringId = $input['digitalOfferingId'] ?? null;

        $this->assertValidNeed($business, $needId);
        $this->assertValidDigitalOffering($sender, $partner, $offeringId);
        $this->assertNoDuplicatePendingProposal($business, $partner, $needId);

        return DB::transaction(fn () => $this->createProposalAndNotify(
            $actor,
            $sender,
            $receiver,
            $business,
            $partner,
            $needId,
            $offeringId,
            $input,
        ));
    }

    /**
     * Penerima menerima/menolak. Penerimaan langsung membentuk kemitraan berstatus drafting.
     */
    public function respond(User $actor, CollaborationProposal $proposal, string $decision, ?string $note): CollaborationProposal
    {
        return DB::transaction(function () use ($actor, $proposal, $decision, $note) {
            $p = CollaborationProposal::query()->lockForUpdate()->findOrFail($proposal->id);
            $p->load(['business.user', 'partnerProfile.user']);
            if (! $p->isRecipient($actor)) {
                throw new HttpException(403, 'Hanya penerima yang dapat merespons proposal.');
            }
            $this->assertPending($p);

            $p->update([
                'status' => $decision,
                'response_note' => $note,
                'responded_by' => $actor->id,
                'responded_at' => now(),
                'last_activity_at' => now(),
            ]);

            $this->recordResponseAuditAndNotify($actor, $p, $decision, $note);

            return $p;
        });
    }

    public function withdraw(User $actor, CollaborationProposal $proposal): void
    {
        DB::transaction(function () use ($actor, $proposal) {
            $p = CollaborationProposal::query()->lockForUpdate()->findOrFail($proposal->id);
            $p->load(['business.user', 'partnerProfile.user']);
            if ($p->initiated_by !== $actor->id) {
                throw new HttpException(403, 'Hanya pengirim yang dapat menarik proposal.');
            }
            $this->assertPending($p);

            $p->update([
                'status' => CollaborationProposal::STATUS_WITHDRAWN,
                'withdrawn_at' => now(),
                'responded_at' => now(),
                'responded_by' => $actor->id,
            ]);

            $this->audit->log('collaboration', 'proposal.withdraw', "Menarik proposal \"{$p->title}\"", $p,
                ['from' => 'pending', 'to' => 'withdrawn'], $actor);

            $senderParty = $p->senderParty();
            $senderOrg = $senderParty === 'umkm' ? $p->business : $p->partnerProfile;
            $this->notifier->toUsers([$p->ownerOfParty($senderParty === 'umkm' ? 'mitra' : 'umkm')],
                'proposal_withdrawn', Org::name($senderOrg).' menarik proposalnya', "\"{$p->title}\"",
                "/app/proposal/{$p->id}");
        });
    }

    private function resolvePublishedReceiver(Business|PartnerProfile $sender, string $receiverOrgId): Business|PartnerProfile
    {
        $receiver = Org::find($receiverOrgId);
        $expected = $sender instanceof Business ? PartnerProfile::class : Business::class;
        if (! $receiver instanceof $expected || ! Org::isPublished($receiver) || ! $receiver->user?->isEnabled()) {
            $message = $sender instanceof Business
                ? 'Proposal hanya dapat dikirim ke Mitra Industri yang terpublikasi.'
                : 'Proposal hanya dapat dikirim ke UMKM yang terpublikasi.';

            throw ValidationException::withMessages(['receiverOrgId' => $message]);
        }

        return $receiver;
    }

    private function assertValidNeed(Business $business, mixed $needId): void
    {
        if (! $needId) {
            return;
        }
        $exists = BusinessNeed::query()
            ->whereKey($needId)
            ->where('business_id', $business->id)
            ->where('status', BusinessNeed::STATUS_OPEN)
            ->exists();
        if (! $exists) {
            throw ValidationException::withMessages(['needId' => 'Kebutuhan tidak ditemukan atau sudah ditutup.']);
        }
    }

    private function assertValidDigitalOffering(
        Business|PartnerProfile $sender,
        PartnerProfile $partner,
        mixed $offeringId,
    ): void {
        if (! $offeringId) {
            return;
        }
        $valid = $sender instanceof Business
            && DigitalOffering::query()
                ->published()
                ->whereKey($offeringId)
                ->where('partner_profile_id', $partner->id)
                ->exists();
        if (! $valid) {
            throw ValidationException::withMessages(['digitalOfferingId' => 'Penawaran solusi digital tidak tersedia.']);
        }
    }

    private function assertNoDuplicatePendingProposal(Business $business, PartnerProfile $partner, mixed $needId): void
    {
        $duplicate = CollaborationProposal::query()
            ->where('business_id', $business->id)
            ->where('partner_profile_id', $partner->id)
            ->where('status', CollaborationProposal::STATUS_PENDING)
            ->where('business_need_id', $needId)
            ->exists();
        if ($duplicate) {
            throw new HttpException(409, 'Masih ada proposal yang menunggu respons untuk pihak dan kebutuhan yang sama.');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function createProposalAndNotify(
        User $actor,
        Business|PartnerProfile $sender,
        Business|PartnerProfile $receiver,
        Business $business,
        PartnerProfile $partner,
        mixed $needId,
        mixed $offeringId,
        array $input,
    ): CollaborationProposal {
        $proposal = CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $actor->id,
            'cooperation_type_id' => CooperationType::idForSlug($input['type']),
            'business_need_id' => $needId,
            'digital_offering_id' => $offeringId,
            'title' => $input['title'],
            'description' => $input['message'],
            'region' => $input['region'] ?? null,
            'volume' => $input['volume'] ?? null,
            'pricing_terms' => $input['pricingTerms'] ?? null,
            'duration_months' => $input['durationMonths'] ?? null,
            'target_start' => $input['targetStart'] ?? null,
            'status' => CollaborationProposal::STATUS_PENDING,
        ]);

        $this->audit->log(
            'collaboration',
            'proposal.send',
            "Mengirim proposal \"{$proposal->title}\"",
            $proposal,
            ['receiver' => Org::id($receiver), 'type' => $input['type']],
            $actor,
        );
        $this->notifier->toUsers(
            [$receiver->user],
            'proposal_received',
            'Proposal baru dari '.Org::name($sender),
            $proposal->title,
            "/app/proposal/{$proposal->id}",
        );

        return $proposal;
    }

    private function recordResponseAuditAndNotify(
        User $actor,
        CollaborationProposal $p,
        string $decision,
        ?string $note,
    ): void {
        $accepted = $decision === 'accepted';
        $this->audit->log(
            'collaboration',
            $accepted ? 'proposal.accept' : 'proposal.reject',
            ($accepted ? 'Menerima' : 'Menolak')." proposal \"{$p->title}\"",
            $p,
            ['from' => 'pending', 'to' => $decision],
            $actor,
        );

        $receiverOrg = $p->partyOf($actor) === 'umkm' ? $p->business : $p->partnerProfile;
        $senderOwner = $p->ownerOfParty($p->senderParty());

        if ($accepted) {
            $this->audit->log(
                'collaboration',
                'partnership.create',
                "Kemitraan dibentuk dari proposal \"{$p->title}\"",
                $p,
                ['status' => 'drafting', 'proposalId' => (string) $p->id],
                $actor,
            );
            $this->notifier->toStaff(
                'partnership_created',
                "Kemitraan baru: {$p->title}",
                'Proposal diterima; para pihak sedang menyusun kesepakatan.',
                "/pemda/kemitraan/{$p->id}",
            );
            $this->notifier->toUsers(
                [$senderOwner],
                'proposal_accepted',
                Org::name($receiverOrg).' menerima proposal Anda',
                "\"{$p->title}\" — kemitraan dibuat. Susun kesepakatan bersama.",
                "/app/kemitraan/{$p->id}",
            );

            return;
        }

        $this->notifier->toUsers(
            [$senderOwner],
            'proposal_rejected',
            Org::name($receiverOrg).' menolak proposal Anda',
            $note ? "Catatan: {$note}" : "\"{$p->title}\"",
            "/app/proposal/{$p->id}",
        );
    }

    private function assertPending(CollaborationProposal $p): void
    {
        if ($p->status !== CollaborationProposal::STATUS_PENDING) {
            throw new HttpException(409, 'Proposal sudah tidak menunggu respons.');
        }
    }
}
