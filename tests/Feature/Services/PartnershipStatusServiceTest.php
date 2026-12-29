<?php

namespace Tests\Feature\Services;

use App\Models\AuditLog;
use App\Models\Collaboration;
use App\Models\CollaborationProposal;
use App\Models\User;
use App\Services\PartnershipStatusService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

class PartnershipStatusServiceTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    public function test_first_party_request_records_pending_transition_and_audit_log(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $proposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ACCEPTED);
        $service = app(PartnershipStatusService::class);

        $result = $service->requestOrConfirm($umkm->user, $proposal, CollaborationProposal::STATUS_ONGOING, '  Siap mulai produksi  ');

        $this->assertSame('requested', $result['outcome']);
        $this->assertSame(CollaborationProposal::STATUS_ACCEPTED, $result['proposal']->status);
        $this->assertSame(CollaborationProposal::STATUS_ONGOING, $result['proposal']->pending_transition_status);
        $this->assertSame($umkm->user_id, $result['proposal']->transition_requested_by);
        $this->assertSame('Siap mulai produksi', $result['proposal']->transition_note);
        $this->assertDatabaseHas('audit_logs', [
            'module' => AuditLog::MODULE_COLLABORATION,
            'action' => 'collaboration.transition_requested',
            'auditable_id' => $proposal->id,
            'actor_id' => $umkm->user_id,
        ]);
    }

    public function test_counterparty_confirmation_updates_status_syncs_collaboration_and_logs_audit(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $proposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ACCEPTED);
        $collaboration = $this->createCollaboration($proposal, Collaboration::STATUS_ACCEPTED);
        $service = app(PartnershipStatusService::class);

        $service->requestOrConfirm($umkm->user, $proposal, CollaborationProposal::STATUS_ONGOING, 'Mulai batch 1');
        $confirmed = $service->requestOrConfirm($mitra->user, $proposal->fresh(), CollaborationProposal::STATUS_ONGOING);

        $this->assertSame('confirmed', $confirmed['outcome']);
        $this->assertSame(CollaborationProposal::STATUS_ONGOING, $confirmed['proposal']->status);
        $this->assertNotNull($confirmed['proposal']->started_at);
        $this->assertNull($confirmed['proposal']->pending_transition_status);
        $this->assertNull($confirmed['proposal']->transition_requested_by);
        $this->assertSame(Collaboration::STATUS_ONGOING, $collaboration->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'module' => AuditLog::MODULE_COLLABORATION,
            'action' => 'collaboration.status_ongoing',
            'auditable_id' => $proposal->id,
            'actor_id' => $mitra->user_id,
        ]);
    }

    public function test_bilateral_completion_and_termination_set_timestamps_and_collaboration_status(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $service = app(PartnershipStatusService::class);

        $completedProposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ONGOING);
        $completedCollab = $this->createCollaboration($completedProposal, Collaboration::STATUS_ONGOING);

        $service->requestOrConfirm($umkm->user, $completedProposal, CollaborationProposal::STATUS_COMPLETED);
        $done = $service->requestOrConfirm($mitra->user, $completedProposal->fresh(), CollaborationProposal::STATUS_COMPLETED);

        $this->assertSame(CollaborationProposal::STATUS_COMPLETED, $done['proposal']->status);
        $this->assertNotNull($done['proposal']->completed_at);
        $this->assertSame(Collaboration::STATUS_COMPLETED, $completedCollab->fresh()->status);

        $terminatedProposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ONGOING);
        $terminatedCollab = $this->createCollaboration($terminatedProposal, Collaboration::STATUS_ONGOING);

        $service->requestOrConfirm($mitra->user, $terminatedProposal, CollaborationProposal::STATUS_TERMINATED, 'Berakhir lebih awal');
        $stopped = $service->requestOrConfirm($umkm->user, $terminatedProposal->fresh(), CollaborationProposal::STATUS_TERMINATED);

        $this->assertSame(CollaborationProposal::STATUS_TERMINATED, $stopped['proposal']->status);
        $this->assertNotNull($stopped['proposal']->terminated_at);
        $this->assertSame(Collaboration::STATUS_CANCELLED, $terminatedCollab->fresh()->status);
    }

    public function test_requester_cannot_unilaterally_confirm_own_pending_transition(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $proposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ACCEPTED);
        $service = app(PartnershipStatusService::class);

        $service->requestOrConfirm($umkm->user, $proposal, CollaborationProposal::STATUS_ONGOING);

        try {
            $service->requestOrConfirm($umkm->user, $proposal->fresh(), CollaborationProposal::STATUS_ONGOING);
            $this->fail('Expected ValidationException when requester confirms own transition.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('target_status', $e->errors());
        }
    }

    public function test_counterparty_cannot_confirm_different_target_status_while_pending(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $proposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ONGOING);
        $service = app(PartnershipStatusService::class);

        $service->requestOrConfirm($umkm->user, $proposal, CollaborationProposal::STATUS_COMPLETED);

        try {
            $service->requestOrConfirm($mitra->user, $proposal->fresh(), CollaborationProposal::STATUS_TERMINATED);
            $this->fail('Expected ValidationException for mismatched pending target status.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('target_status', $e->errors());
        }
    }

    public function test_rejects_disallowed_or_non_partnership_status_transitions(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $service = app(PartnershipStatusService::class);

        $pendingProposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_PENDING);
        $acceptedProposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ACCEPTED);
        $completedProposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_COMPLETED);

        foreach ([
            [$pendingProposal, CollaborationProposal::STATUS_ONGOING],
            [$acceptedProposal, CollaborationProposal::STATUS_COMPLETED],
            [$completedProposal, CollaborationProposal::STATUS_ONGOING],
        ] as [$targetProposal, $nextStatus]) {
            try {
                $service->requestOrConfirm($umkm->user, $targetProposal, $nextStatus);
                $this->fail("Expected ValidationException for transition to {$nextStatus}.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('target_status', $e->errors());
            }
        }
    }

    public function test_unauthorized_user_cannot_mutate_partnership_status(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $outsider = $this->umkmOrg()->user;
        $pemda = User::factory()->pemda()->create();
        $proposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ACCEPTED);
        $service = app(PartnershipStatusService::class);

        foreach ([$outsider, $pemda] as $actor) {
            try {
                $service->requestOrConfirm($actor, $proposal, CollaborationProposal::STATUS_ONGOING);
                $this->fail('Expected AuthorizationException for unauthorized actor.');
            } catch (AuthorizationException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function test_counterparty_can_reject_and_requester_can_cancel_pending_transition(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $proposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ONGOING);
        $service = app(PartnershipStatusService::class);

        $service->requestOrConfirm($umkm->user, $proposal, CollaborationProposal::STATUS_COMPLETED);

        $rejected = $service->rejectTransition($mitra->user, $proposal->fresh(), '  Target belum terpenuhi  ');
        $this->assertSame(CollaborationProposal::STATUS_ONGOING, $rejected->status);
        $this->assertNull($rejected->pending_transition_status);
        $this->assertSame('Target belum terpenuhi', $rejected->transition_note);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'collaboration.transition_rejected',
            'auditable_id' => $proposal->id,
        ]);

        $service->requestOrConfirm($umkm->user, $proposal->fresh(), CollaborationProposal::STATUS_COMPLETED);

        $cancelled = $service->cancelTransition($umkm->user, $proposal->fresh());
        $this->assertNull($cancelled->pending_transition_status);
        $this->assertNull($cancelled->transition_note);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'collaboration.transition_cancelled',
            'auditable_id' => $proposal->id,
        ]);
    }

    public function test_reject_and_cancel_enforce_actor_and_pending_transition_guards(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $proposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ONGOING);
        $service = app(PartnershipStatusService::class);

        try {
            $service->rejectTransition($mitra->user, $proposal);
            $this->fail('Expected ValidationException when no pending transition exists.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('decision', $e->errors());
        }

        $service->requestOrConfirm($umkm->user, $proposal, CollaborationProposal::STATUS_COMPLETED);

        try {
            $service->rejectTransition($umkm->user, $proposal->fresh());
            $this->fail('Expected ValidationException when requester rejects own transition.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('decision', $e->errors());
        }

        try {
            $service->cancelTransition($mitra->user, $proposal->fresh());
            $this->fail('Expected ValidationException when counterparty cancels transition.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('decision', $e->errors());
        }
    }

    private function createCollaboration(CollaborationProposal $proposal, string $status): Collaboration
    {
        return Collaboration::create([
            'collaboration_proposal_id' => $proposal->id,
            'cooperation_type_id' => $proposal->cooperation_type_id,
            'created_by' => $proposal->initiated_by,
            'agreement_summary' => 'Ringkasan kesepakatan kerja sama',
            'period_start' => '2026-01-01',
            'period_end' => '2026-06-30',
            'status' => $status,
        ]);
    }
}
