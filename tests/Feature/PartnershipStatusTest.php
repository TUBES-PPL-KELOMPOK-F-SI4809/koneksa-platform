<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PartnershipStatusTest extends TestCase
{
    use RefreshDatabase;

    private CooperationType $coopType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coopType = CooperationType::create(['name' => 'Digitalisasi & Adopsi Teknologi']);
    }

    private function createUmkm(string $businessName = 'Kopi Aroma Braga'): array
    {
        $user = User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner']);
        $business = Business::create([
            'user_id' => $user->id,
            'business_category_id' => $category->id,
            'name' => $businessName,
            'description' => 'Produsen kopi Kota Bandung.',
            'address' => 'Jl. Braga No. 10',
            'district' => 'Sumur Bandung',
            'subdistrict' => 'Braga',
            'contact_phone' => '081234567890',
            'published_at' => now(),
        ]);

        return [$user, $business];
    }

    private function createMitra(string $orgName = 'PT Telkom Digital'): array
    {
        $user = User::factory()->mitra()->create();
        $profile = PartnerProfile::factory()->create([
            'user_id' => $user->id,
            'organization_name' => $orgName,
        ]);

        return [$user, $profile];
    }

    private function createProposal(
        Business $business,
        PartnerProfile $partner,
        User $initiator,
        string $status = CollaborationProposal::STATUS_ACCEPTED,
        array $extra = []
    ): CollaborationProposal {
        return CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $initiator->id,
            'cooperation_type_id' => $this->coopType->id,
            'title' => 'Integrasi Kasir Digital Cloud',
            'description' => 'Penerapan sistem kasir dan pembayaran digital terpadu.',
            'status' => $status,
            'responded_at' => $status === CollaborationProposal::STATUS_PENDING ? null : now()->subDay(),
            'started_at' => $status === CollaborationProposal::STATUS_ONGOING ? now()->subHour() : null,
            ...$extra,
        ]);
    }

    public function test_guest_cannot_access_or_mutate_partnerships(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser);

        $this->get(route('partnerships.index'))->assertRedirect(route('login'));
        $this->post(route('partnerships.transition', $proposal), [
            'target_status' => CollaborationProposal::STATUS_ONGOING,
        ])->assertRedirect(route('login'));
        $this->post(route('partnerships.transition.respond', $proposal), [
            'decision' => 'approve',
        ])->assertRedirect(route('login'));
    }

    public function test_participants_can_view_proposal_history_agreement_summary_and_status_fr_17_1(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [$mitraUser, $partner] = $this->createMitra();
        [$otherUmkm, $otherBusiness] = $this->createUmkm('Batik Priangan');

        $ownedProposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ACCEPTED, [
            'agreement_summary' => 'Kesepakatan implementasi 2 unit POS cloud selama 12 bulan.',
            'target_goals' => 'Digitalisasi 100% transaksi gerai.',
            'period_start' => '2026-12-01',
            'period_end' => '2027-11-30',
        ]);
        $this->createProposal($otherBusiness, $partner, $otherUmkm, CollaborationProposal::STATUS_ACCEPTED);

        $this->actingAs($umkmUser)
            ->get(route('partnerships.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Index')
                ->has('partnerships.data', 1)
                ->where('partnerships.data.0.id', $ownedProposal->id)
                ->where('partnerships.data.0.agreement_summary', 'Kesepakatan implementasi 2 unit POS cloud selama 12 bulan.')
                ->where('partnerships.data.0.target_goals', 'Digitalisasi 100% transaksi gerai.')
                ->where('partnerships.data.0.bilateral.can_manage', true));

        // Mitra melihat kedua kemitraan miliknya
        $this->actingAs($mitraUser)
            ->get(route('partnerships.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Index')
                ->where('counts.total', 2));
    }

    public function test_pending_or_rejected_proposals_cannot_transition_br_06(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();

        $pendingProposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_PENDING);
        $rejectedProposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_REJECTED);

        $this->actingAs($umkmUser)
            ->post(route('partnerships.transition', $pendingProposal), [
                'target_status' => CollaborationProposal::STATUS_ONGOING,
            ])
            ->assertSessionHasErrors('target_status');

        $this->actingAs($umkmUser)
            ->post(route('partnerships.transition', $rejectedProposal), [
                'target_status' => CollaborationProposal::STATUS_TERMINATED,
            ])
            ->assertSessionHasErrors('target_status');

        $this->assertSame(CollaborationProposal::STATUS_PENDING, $pendingProposal->fresh()->status);
        $this->assertSame(CollaborationProposal::STATUS_REJECTED, $rejectedProposal->fresh()->status);
    }

    public function test_bilateral_transition_from_accepted_to_ongoing_prevents_unilateral_execution(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [$mitraUser, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ACCEPTED);

        // Langkah 1: UMKM mengajukan mulai berjalan
        $this->actingAs($umkmUser)
            ->post(route('partnerships.transition', $proposal), [
                'target_status' => CollaborationProposal::STATUS_ONGOING,
                'note' => 'Perangkat sudah siap diterima minggu ini.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $proposal->refresh();
        $this->assertSame(CollaborationProposal::STATUS_ACCEPTED, $proposal->status);
        $this->assertSame(CollaborationProposal::STATUS_ONGOING, $proposal->pending_transition_status);
        $this->assertSame($umkmUser->id, $proposal->transition_requested_by);

        // UMKM mencoba menyetujui permintaannya sendiri -> ditolak
        $this->actingAs($umkmUser)
            ->post(route('partnerships.transition', $proposal), [
                'target_status' => CollaborationProposal::STATUS_ONGOING,
            ])
            ->assertSessionHasErrors('target_status');

        $this->actingAs($umkmUser)
            ->post(route('partnerships.transition.respond', $proposal), [
                'decision' => 'approve',
            ])
            ->assertSessionHasErrors('target_status');

        $this->assertSame(CollaborationProposal::STATUS_ACCEPTED, $proposal->fresh()->status);

        // Langkah 2: Mitra Industri menyetujui -> status resmi menjadi ongoing
        $this->actingAs($mitraUser)
            ->post(route('partnerships.transition.respond', $proposal), [
                'decision' => 'approve',
                'note' => 'Tim teknis Mitra siap mulai implementasi.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $proposal->refresh();
        $this->assertSame(CollaborationProposal::STATUS_ONGOING, $proposal->status);
        $this->assertNull($proposal->pending_transition_status);
        $this->assertNull($proposal->transition_requested_by);
        $this->assertNotNull($proposal->started_at);

        $this->assertDatabaseHas('audit_logs', [
            'module' => AuditLog::MODULE_COLLABORATION,
            'action' => 'collaboration.status_ongoing',
            'auditable_id' => $proposal->id,
            'actor_id' => $mitraUser->id,
        ]);
    }

    public function test_bilateral_transition_from_ongoing_to_completed_locks_terminal_state(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [$mitraUser, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);

        // Mitra mengajukan selesai
        $this->actingAs($mitraUser)
            ->post(route('partnerships.transition', $proposal), [
                'target_status' => CollaborationProposal::STATUS_COMPLETED,
                'note' => 'Seluruh target pelatihan dan integrasi POS selesai.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(CollaborationProposal::STATUS_ONGOING, $proposal->fresh()->status);

        // UMKM mengonfirmasi via endpoint transition dengan target yang sama
        $this->actingAs($umkmUser)
            ->post(route('partnerships.transition', $proposal), [
                'target_status' => CollaborationProposal::STATUS_COMPLETED,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $proposal->refresh();
        $this->assertSame(CollaborationProposal::STATUS_COMPLETED, $proposal->status);
        $this->assertNotNull($proposal->completed_at);

        // Status completed bersifat terminal, tidak bisa diubah ke terminated atau ongoing
        $this->actingAs($umkmUser)
            ->post(route('partnerships.transition', $proposal), [
                'target_status' => CollaborationProposal::STATUS_TERMINATED,
            ])
            ->assertSessionHasErrors('target_status');
    }

    public function test_bilateral_termination_from_accepted_or_ongoing_and_invalid_direct_jump(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [$mitraUser, $partner] = $this->createMitra();
        $accepted = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ACCEPTED);

        // Tidak boleh lompat langsung dari accepted -> completed
        $this->actingAs($umkmUser)
            ->post(route('partnerships.transition', $accepted), [
                'target_status' => CollaborationProposal::STATUS_COMPLETED,
            ])
            ->assertSessionHasErrors('target_status');

        // Penghentian bilateral dari accepted -> terminated
        $this->actingAs($umkmUser)
            ->post(route('partnerships.transition', $accepted), [
                'target_status' => CollaborationProposal::STATUS_TERMINATED,
                'note' => 'Jadwal operasional belum memungkinkan.',
            ])
            ->assertRedirect();

        $this->actingAs($mitraUser)
            ->post(route('partnerships.transition.respond', $accepted), [
                'decision' => 'approve',
            ])
            ->assertRedirect();

        $accepted->refresh();
        $this->assertSame(CollaborationProposal::STATUS_TERMINATED, $accepted->status);
        $this->assertNotNull($accepted->terminated_at);

        // Status terminated bersifat terminal
        $this->actingAs($mitraUser)
            ->post(route('partnerships.transition', $accepted), [
                'target_status' => CollaborationProposal::STATUS_ONGOING,
            ])
            ->assertSessionHasErrors('target_status');
    }

    public function test_counterpart_can_reject_and_requester_can_cancel_pending_transition(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [$mitraUser, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);

        // UMKM mengajukan selesai
        $this->actingAs($umkmUser)
            ->post(route('partnerships.transition', $proposal), [
                'target_status' => CollaborationProposal::STATUS_COMPLETED,
            ])
            ->assertRedirect();

        // Pihak lawan (Mitra) tidak boleh membatalkan (cancel) — hanya menolak (reject)
        $this->actingAs($mitraUser)
            ->post(route('partnerships.transition.respond', $proposal), ['decision' => 'cancel'])
            ->assertSessionHasErrors('decision');

        // Mitra menolak -> status tetap ongoing, permintaan bersih
        $this->actingAs($mitraUser)
            ->post(route('partnerships.transition.respond', $proposal), [
                'decision' => 'reject',
                'note' => 'Pendampingan sesi terakhir belum terlaksana.',
            ])
            ->assertRedirect();

        $proposal->refresh();
        $this->assertSame(CollaborationProposal::STATUS_ONGOING, $proposal->status);
        $this->assertNull($proposal->pending_transition_status);

        // Mitra mengajukan selesai, lalu Mitra sendiri membatalkan (cancel)
        $this->actingAs($mitraUser)
            ->post(route('partnerships.transition', $proposal), [
                'target_status' => CollaborationProposal::STATUS_COMPLETED,
            ])
            ->assertRedirect();

        // Pengaju tidak boleh reject permintaannya sendiri
        $this->actingAs($mitraUser)
            ->post(route('partnerships.transition.respond', $proposal), ['decision' => 'reject'])
            ->assertSessionHasErrors('decision');

        $this->actingAs($mitraUser)
            ->post(route('partnerships.transition.respond', $proposal), ['decision' => 'cancel'])
            ->assertRedirect();

        $this->assertNull($proposal->fresh()->pending_transition_status);
        $this->assertSame(CollaborationProposal::STATUS_ONGOING, $proposal->fresh()->status);
    }

    public function test_unrelated_users_pemda_and_admin_cannot_mutate_partnership_status(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ACCEPTED);

        [$otherUmkm] = $this->createUmkm('UMKM Pihak Ketiga');
        [$otherMitra] = $this->createMitra('PT Mitra Pihak Ketiga');
        $pemda = User::factory()->pemda()->create();
        $admin = User::factory()->admin()->create();

        foreach ([$otherUmkm, $otherMitra, $pemda, $admin] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->post(route('partnerships.transition', $proposal), [
                    'target_status' => CollaborationProposal::STATUS_ONGOING,
                ])
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->post(route('partnerships.transition.respond', $proposal), [
                    'decision' => 'approve',
                ])
                ->assertForbidden();
        }
    }
}
