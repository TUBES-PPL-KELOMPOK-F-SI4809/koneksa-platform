<?php

namespace Tests\Feature\Koneksa;

use App\Models\AuditLog;
use App\Models\CollaborationProposal;
use App\Models\DigitalOffering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

/** FR-12 / FR-17 / FR-24 / FR-25 / FR-30: proposal → kesepakatan → progres → penyelesaian. */
class ProposalPartnershipFlowTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    private function send(User $actor, string $receiver, array $over = [])
    {
        return $this->actingAs($actor)->post('/app/proposal', [
            'receiverOrgId' => $receiver,
            'type' => 'distribusi',
            'title' => 'Distribusi keripik ke ritel',
            'message' => 'Kami ingin bekerja sama mendistribusikan keripik ke jaringan ritel Anda.',
            ...$over,
        ]);
    }

    private function agreement(): array
    {
        return [
            'summary' => 'Distribusi 500 pcs per bulan',
            'scope' => 'Mitra menyalurkan produk ke 20 gerai ritel modern.',
            'targets' => 'Penjualan 500 pcs per bulan',
            'startDate' => now()->toDateString(),
            'endDate' => now()->addMonths(3)->toDateString(),
        ];
    }

    public function test_umkm_sends_proposal_to_published_mitra_and_receiver_is_notified(): void
    {
        $business = $this->umkmOrg();
        $partner = $this->mitraOrg();

        $this->send($business->user, 'm'.$partner->id)->assertSessionHas('result');

        $proposal = CollaborationProposal::firstOrFail();
        $this->assertSame(CollaborationProposal::STATUS_PENDING, $proposal->status);
        $this->assertSame('distribusi', $proposal->cooperationType->slug);
        $this->assertSame(1, $partner->user->unreadNotifications()->count());
        $this->assertTrue(AuditLog::where('action', 'proposal.send')->exists());
    }

    public function test_proposal_rules_draft_sender_unpublished_receiver_and_duplicates(): void
    {
        $draft = $this->umkmOrg(published: false);
        $partner = $this->mitraOrg();
        $hidden = $this->mitraOrg(published: false);
        $business = $this->umkmOrg();

        $this->send($draft->user, 'm'.$partner->id)->assertStatus(422);
        $this->send($business->user, 'm'.$hidden->id)->assertSessionHasErrors('receiverOrgId');
        $this->send($business->user, 'u'.$draft->id)->assertSessionHasErrors('receiverOrgId');

        $this->send($business->user, 'm'.$partner->id)->assertSessionHasNoErrors();
        $this->send($business->user, 'm'.$partner->id)->assertStatus(409);
        $this->assertSame(1, CollaborationProposal::count());
    }

    public function test_digital_offering_interest_creates_linked_proposal(): void
    {
        $business = $this->umkmOrg();
        $partner = $this->mitraOrg();
        $offering = DigitalOffering::factory()->create(['partner_profile_id' => $partner->id, 'published_at' => now()]);
        $other = DigitalOffering::factory()->create(['published_at' => now()]);

        $this->send($business->user, 'm'.$partner->id, ['digitalOfferingId' => $other->id])
            ->assertSessionHasErrors('digitalOfferingId');
        $this->send($business->user, 'm'.$partner->id, ['digitalOfferingId' => $offering->id])->assertSessionHasNoErrors();

        $this->assertSame($offering->id, CollaborationProposal::firstOrFail()->digital_offering_id);
    }

    public function test_only_receiver_can_respond_and_accepting_opens_partnership(): void
    {
        $business = $this->umkmOrg();
        $partner = $this->mitraOrg();
        $p = $this->proposal($business, $partner);

        $this->actingAs($business->user)->post("/app/proposal/{$p->id}/respons", ['decision' => 'accepted'])->assertForbidden();
        $this->actingAs($this->mitraOrg()->user)->post("/app/proposal/{$p->id}/respons", ['decision' => 'accepted'])->assertForbidden();

        $this->actingAs($partner->user)->post("/app/proposal/{$p->id}/respons", ['decision' => 'accepted'])
            ->assertSessionHas('result', ['id' => (string) $p->id, 'status' => 'accepted', 'partnershipId' => (string) $p->id]);
        $this->assertSame('drafting', $p->fresh()->partnershipStatus());

        $this->actingAs($partner->user)->post("/app/proposal/{$p->id}/respons", ['decision' => 'rejected'])->assertStatus(409);
    }

    public function test_full_partnership_lifecycle_requires_both_parties(): void
    {
        $business = $this->umkmOrg();
        $partner = $this->mitraOrg();
        $p = $this->proposal($business, $partner, CollaborationProposal::STATUS_ACCEPTED, ['responded_at' => now()]);
        $base = "/app/kemitraan/{$p->id}";

        // Kesepakatan: pengaju otomatis menyetujui versinya, pihak lain wajib menyetujui.
        $this->actingAs($business->user)->post("{$base}/kesepakatan", $this->agreement())->assertSessionHasNoErrors();
        $this->assertSame('awaiting_approval', $p->fresh()->partnershipStatus());
        $this->actingAs($business->user)->post("{$base}/kesepakatan/setujui", ['version' => 1])->assertStatus(409);
        $this->actingAs($partner->user)->post("{$base}/kesepakatan/setujui", ['version' => 1])
            ->assertSessionHas('result', ['id' => (string) $p->id, 'status' => 'ongoing']);

        $this->actingAs($partner->user)->post("{$base}/progres", ['title' => 'Pengiriman pertama', 'note' => '100 pcs terkirim', 'progressPct' => 30])
            ->assertSessionHasNoErrors();

        // FR-30.1: hasil + capaian target dicatat saat pengajuan penyelesaian.
        $this->actingAs($business->user)->post("{$base}/selesai", [
            'summary' => 'Target distribusi tercapai penuh',
            'realization' => '500 pcs tersalurkan ke 20 gerai',
            'declaredValueIdr' => 7500000,
            'achievementStatus' => 'achieved',
            'achievementPercentage' => 100,
        ])->assertSessionHasNoErrors();
        $this->assertSame('completion_requested', $p->fresh()->partnershipStatus());
        // Pengaju tidak dapat mengonfirmasi penyelesaiannya sendiri.
        $this->actingAs($business->user)->post("{$base}/selesai/setujui")->assertForbidden();

        $this->actingAs($partner->user)->post("{$base}/selesai/setujui")->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame(CollaborationProposal::STATUS_COMPLETED, $p->status);
        $this->assertSame('achieved', $p->result->achievement_status);
        $this->assertSame(100, $p->result->achievement_percentage);
    }

    public function test_completion_requires_achievement_status(): void
    {
        $business = $this->umkmOrg();
        $p = $this->proposal($business, $this->mitraOrg(), CollaborationProposal::STATUS_ONGOING);

        $this->actingAs($business->user)->post("/app/kemitraan/{$p->id}/selesai", [
            'summary' => 'Ringkasan hasil kerja sama',
            'realization' => 'Realisasi kegiatan',
            'declaredValueIdr' => 0,
        ])->assertSessionHasErrors('achievementStatus');
    }

    public function test_third_party_cannot_view_or_act_on_partnership(): void
    {
        $p = $this->proposal($this->umkmOrg(), $this->mitraOrg(), CollaborationProposal::STATUS_ONGOING);
        $stranger = $this->umkmOrg()->user;

        $this->actingAs($stranger)->get("/app/kemitraan/{$p->id}")->assertNotFound();
        $this->actingAs($stranger)->post("/app/kemitraan/{$p->id}/progres", ['title' => 'Coba', 'note' => 'Tidak berhak', 'progressPct' => 10])
            ->assertNotFound();
    }

    public function test_party_sees_partnership_detail_page(): void
    {
        $business = $this->umkmOrg();
        $p = $this->proposal($business, $this->mitraOrg(), CollaborationProposal::STATUS_ONGOING);

        $this->actingAs($business->user)->get("/app/kemitraan/{$p->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('App/PartnershipDetail'));
    }
}
