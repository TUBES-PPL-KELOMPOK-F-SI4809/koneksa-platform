<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Collaboration;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CollaborationAgreementTest extends TestCase
{
    use RefreshDatabase;

    private function createCooperationType(string $name = 'Distribusi & Reseller'): CooperationType
    {
        return CooperationType::firstOrCreate([
            'name' => $name,
        ]);
    }

    private function createUmkmWithBusiness(?string $businessName = 'Kopi Aroma Priangan'): array
    {
        $user = User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner']);

        $business = Business::create([
            'user_id' => $user->id,
            'business_category_id' => $category->id,
            'name' => $businessName,
            'description' => 'Produsen biji kopi kemasan siap seduh.',
            'address' => 'Jl. Braga No. 12',
            'district' => 'Sumur Bandung',
            'subdistrict' => 'Braga',
            'contact_phone' => '081234567890',
            'business_needs' => 'Distribusi ke supermarket regional',
            'published_at' => now(),
        ]);

        return [$user, $business];
    }

    private function createMitraWithProfile(?string $orgName = 'PT Retail Maju Bersama'): array
    {
        $user = User::factory()->mitra()->create();

        $profile = PartnerProfile::create([
            'user_id' => $user->id,
            'organization_name' => $orgName,
            'industry' => 'Ritel Modern & Grosir',
            'description' => 'Jaringan ritel modern terbesar di Jawa Barat.',
            'address' => 'Jl. Asia Afrika No. 88',
            'contact_phone' => '081298765432',
            'website_url' => 'https://retailmajubersama.example.com',
        ]);

        return [$user, $profile];
    }

    private function createProposal(
        Business $business,
        PartnerProfile $partnerProfile,
        User $initiator,
        CooperationType $coopType,
        string $status = CollaborationProposal::STATUS_ACCEPTED
    ): CollaborationProposal {
        return CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $partnerProfile->id,
            'initiated_by' => $initiator->id,
            'cooperation_type_id' => $coopType->id,
            'title' => 'Proposal Kemitraan Pasokan Kopi ke Gerai Ritel',
            'description' => 'Penawaran kerja sama distribusi produk kopi secara konsinyasi.',
            'status' => $status,
            'responded_at' => $status !== CollaborationProposal::STATUS_PENDING ? now() : null,
            'response_note' => $status === CollaborationProposal::STATUS_ACCEPTED ? 'Kami menyetujui proposal ini.' : null,
        ]);
    }

    public function test_guest_cannot_access_collaboration_agreement_pages_or_record_agreement(): void
    {
        $this->get(route('collaborations.index'))->assertRedirect(route('login'));
        $this->get(route('collaborations.create'))->assertRedirect(route('login'));
        $this->post(route('collaborations.store'), [])->assertRedirect(route('login'));
        $this->get(route('collaborations.show', 1))->assertRedirect(route('login'));
    }

    public function test_cannot_record_collaboration_agreement_for_pending_proposal(): void
    {
        $coopType = $this->createCooperationType();
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $partnerProfile] = $this->createMitraWithProfile();

        $proposal = $this->createProposal($business, $partnerProfile, $mitraUser, $coopType, CollaborationProposal::STATUS_PENDING);

        $response = $this->actingAs($umkmUser)->post(route('collaborations.store'), [
            'collaboration_proposal_id' => $proposal->id,
            'agreement_summary' => 'Ringkasan klausul kerja sama pengadaan 100 paket per bulan.',
            'period_start' => now()->format('Y-m-d'),
            'period_end' => now()->addMonths(6)->format('Y-m-d'),
            'target_kpi' => 'Tingkat pasokan tepat waktu 95%.',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('collaborations', 0);
    }

    public function test_cannot_record_collaboration_agreement_for_rejected_proposal(): void
    {
        $coopType = $this->createCooperationType();
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $partnerProfile] = $this->createMitraWithProfile();

        $proposal = $this->createProposal($business, $partnerProfile, $mitraUser, $coopType, CollaborationProposal::STATUS_REJECTED);

        $response = $this->actingAs($umkmUser)->post(route('collaborations.store'), [
            'collaboration_proposal_id' => $proposal->id,
            'agreement_summary' => 'Ringkasan klausul kerja sama pengadaan 100 paket per bulan.',
            'period_start' => now()->format('Y-m-d'),
            'period_end' => now()->addMonths(6)->format('Y-m-d'),
            'target_kpi' => 'Tingkat pasokan tepat waktu 95%.',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('collaborations', 0);
    }

    public function test_unauthorized_third_party_user_cannot_record_collaboration_agreement(): void
    {
        $coopType = $this->createCooperationType();
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $partnerProfile] = $this->createMitraWithProfile();
        [$thirdPartyUser] = $this->createUmkmWithBusiness('UMKM Pihak Ketiga');

        $proposal = $this->createProposal($business, $partnerProfile, $mitraUser, $coopType, CollaborationProposal::STATUS_ACCEPTED);

        $response = $this->actingAs($thirdPartyUser)->post(route('collaborations.store'), [
            'collaboration_proposal_id' => $proposal->id,
            'agreement_summary' => 'Klausul ilegal oleh pihak ketiga.',
            'period_start' => now()->format('Y-m-d'),
            'period_end' => now()->addMonths(6)->format('Y-m-d'),
            'target_kpi' => 'Target tidak valid.',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('collaborations', 0);
    }

    public function test_umkm_participant_can_record_collaboration_agreement_for_accepted_proposal_fr_24_1(): void
    {
        $coopType = $this->createCooperationType();
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $partnerProfile] = $this->createMitraWithProfile();

        $proposal = $this->createProposal($business, $partnerProfile, $mitraUser, $coopType, CollaborationProposal::STATUS_ACCEPTED);

        $startDate = now()->format('Y-m-d');
        $endDate = now()->addMonths(6)->format('Y-m-d');

        $response = $this->actingAs($umkmUser)->post(route('collaborations.store'), [
            'collaboration_proposal_id' => $proposal->id,
            'cooperation_type_id' => $coopType->id,
            'agreement_summary' => 'UMKM berkomitmen memasok 500 pack kopi tiap bulan ke 5 gerai supermarket mitra dengan termin pembayaran H+14.',
            'period_start' => $startDate,
            'period_end' => $endDate,
            'target_kpi' => 'Volume penjualan minimal 450 pack per bulan dan zero defect kemasan.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('collaborations', 1);

        $collaboration = Collaboration::first();
        $this->assertNotNull($collaboration);
        $this->assertEquals($proposal->id, $collaboration->collaboration_proposal_id);
        $this->assertEquals('UMKM berkomitmen memasok 500 pack kopi tiap bulan ke 5 gerai supermarket mitra dengan termin pembayaran H+14.', $collaboration->agreement_summary);
        $this->assertEquals($startDate, $collaboration->period_start->format('Y-m-d'));
        $this->assertEquals($endDate, $collaboration->period_end->format('Y-m-d'));
        $this->assertEquals('Volume penjualan minimal 450 pack per bulan dan zero defect kemasan.', $collaboration->target_kpi);
        $this->assertEquals(Collaboration::STATUS_ACCEPTED, $collaboration->status);

        // Status proposal tetap accepted menunggu konfirmasi bilateral ke ongoing (BR-06),
        // namun ringkasan kesepakatan tersinkron ke proposal.
        $proposal->refresh();
        $this->assertEquals(CollaborationProposal::STATUS_ACCEPTED, $proposal->status);
        $this->assertEquals('UMKM berkomitmen memasok 500 pack kopi tiap bulan ke 5 gerai supermarket mitra dengan termin pembayaran H+14.', $proposal->agreement_summary);
        $this->assertEquals('Volume penjualan minimal 450 pack per bulan dan zero defect kemasan.', $proposal->target_goals);
        $this->assertEquals($startDate, $proposal->period_start->format('Y-m-d'));
        $this->assertEquals($endDate, $proposal->period_end->format('Y-m-d'));
    }

    public function test_mitra_participant_can_record_collaboration_agreement_for_accepted_proposal_fr_24_1(): void
    {
        $coopType = $this->createCooperationType();
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $partnerProfile] = $this->createMitraWithProfile();

        $proposal = $this->createProposal($business, $partnerProfile, $umkmUser, $coopType, CollaborationProposal::STATUS_ACCEPTED);

        $startDate = now()->format('Y-m-d');
        $endDate = now()->addMonths(12)->format('Y-m-d');

        $response = $this->actingAs($mitraUser)->post(route('collaborations.store'), [
            'collaboration_proposal_id' => $proposal->id,
            'agreement_summary' => 'Mitra menyediakan slot rak display khusus dan promosi berkala di katalog bulanan gerai ritel.',
            'period_start' => $startDate,
            'period_end' => $endDate,
            'target_goals' => 'Kenaikan omzet penjualan produk UMKM sebesar 30% dalam 1 tahun.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('collaborations', 1);

        $collaboration = Collaboration::first();
        $this->assertNotNull($collaboration);
        $this->assertEquals($proposal->id, $collaboration->collaboration_proposal_id);
        $this->assertEquals('Mitra menyediakan slot rak display khusus dan promosi berkala di katalog bulanan gerai ritel.', $collaboration->agreement_summary);
        $this->assertEquals($startDate, $collaboration->period_start->format('Y-m-d'));
        $this->assertEquals($endDate, $collaboration->period_end->format('Y-m-d'));
        $this->assertEquals(Collaboration::STATUS_ACCEPTED, $collaboration->status);
    }

    public function test_cannot_record_collaboration_agreement_with_invalid_dates_or_short_summary(): void
    {
        $coopType = $this->createCooperationType();
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $partnerProfile] = $this->createMitraWithProfile();

        $proposal = $this->createProposal($business, $partnerProfile, $mitraUser, $coopType, CollaborationProposal::STATUS_ACCEPTED);

        // Tanggal akhir lebih awal daripada tanggal mulai & ringkasan terlalu pendek
        $response = $this->actingAs($umkmUser)->post(route('collaborations.store'), [
            'collaboration_proposal_id' => $proposal->id,
            'agreement_summary' => 'Pendek',
            'period_start' => now()->format('Y-m-d'),
            'period_end' => now()->subDays(5)->format('Y-m-d'),
            'target_kpi' => 'Target 100 unit',
        ]);

        $response->assertSessionHasErrors(['agreement_summary', 'period_end']);
        $this->assertDatabaseCount('collaborations', 0);
    }

    public function test_both_participants_can_view_collaboration_agreement_detail_fr_24_2(): void
    {
        $coopType = $this->createCooperationType();
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $partnerProfile] = $this->createMitraWithProfile();

        $proposal = $this->createProposal($business, $partnerProfile, $mitraUser, $coopType, CollaborationProposal::STATUS_ACCEPTED);

        $collaboration = Collaboration::create([
            'collaboration_proposal_id' => $proposal->id,
            'cooperation_type_id' => $coopType->id,
            'created_by' => $umkmUser->id,
            'agreement_summary' => 'Klausul kesepakatan distribusi resmi produk kopi di 10 gerai.',
            'period_start' => now()->format('Y-m-d'),
            'period_end' => now()->addMonths(6)->format('Y-m-d'),
            'target_kpi' => 'Target distribusi 10 gerai dan omzet 50 juta rupiah.',
            'status' => Collaboration::STATUS_ONGOING,
        ]);

        // 1. UMKM Participant melihat detail kesepakatan
        $responseUmkm = $this->actingAs($umkmUser)->get(route('collaborations.show', $collaboration));
        $responseUmkm->assertOk();
        $responseUmkm->assertInertia(fn (Assert $page) => $page
            ->component('Collaborations/Show')
            ->has('collaboration')
            ->where('collaboration.id', $collaboration->id)
            ->where('collaboration.agreement_summary', 'Klausul kesepakatan distribusi resmi produk kopi di 10 gerai.')
            ->where('collaboration.target_kpi', 'Target distribusi 10 gerai dan omzet 50 juta rupiah.')
            ->where('collaboration.business.name', $business->name)
            ->where('collaboration.partner.organization_name', $partnerProfile->organization_name)
        );

        // 2. Mitra Participant melihat detail kesepakatan
        $responseMitra = $this->actingAs($mitraUser)->get(route('collaborations.show', $collaboration));
        $responseMitra->assertOk();
        $responseMitra->assertInertia(fn (Assert $page) => $page
            ->component('Collaborations/Show')
            ->has('collaboration')
            ->where('collaboration.id', $collaboration->id)
            ->where('collaboration.agreement_summary', 'Klausul kesepakatan distribusi resmi produk kopi di 10 gerai.')
        );
    }

    public function test_unauthorized_user_cannot_view_collaboration_agreement_detail(): void
    {
        $coopType = $this->createCooperationType();
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $partnerProfile] = $this->createMitraWithProfile();
        [$thirdPartyUser] = $this->createUmkmWithBusiness('UMKM Lain');

        $proposal = $this->createProposal($business, $partnerProfile, $mitraUser, $coopType, CollaborationProposal::STATUS_ACCEPTED);

        $collaboration = Collaboration::create([
            'collaboration_proposal_id' => $proposal->id,
            'cooperation_type_id' => $coopType->id,
            'created_by' => $umkmUser->id,
            'agreement_summary' => 'Klausul rahasia antara UMKM dan Mitra.',
            'period_start' => now()->format('Y-m-d'),
            'period_end' => now()->addMonths(6)->format('Y-m-d'),
            'target_kpi' => 'Target KPI',
            'status' => Collaboration::STATUS_ONGOING,
        ]);

        $response = $this->actingAs($thirdPartyUser)->get(route('collaborations.show', $collaboration));
        $response->assertForbidden();
    }

    public function test_can_record_and_view_via_proposal_routes(): void
    {
        $coopType = $this->createCooperationType();
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $partnerProfile] = $this->createMitraWithProfile();

        $proposal = $this->createProposal($business, $partnerProfile, $mitraUser, $coopType, CollaborationProposal::STATUS_ACCEPTED);

        // Post via proposals/{proposal}/collaboration
        $response = $this->actingAs($umkmUser)->post(route('proposals.collaboration.store', $proposal), [
            'agreement_summary' => 'Pencatatan kesepakatan via rute relasi proposal.',
            'period_start' => now()->format('Y-m-d'),
            'period_end' => now()->addMonths(3)->format('Y-m-d'),
            'target_kpi' => 'Target 200 botol',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseCount('collaborations', 1);

        // Get via proposals/{proposal}/collaboration
        $responseGet = $this->actingAs($umkmUser)->get(route('proposals.collaboration.show', $proposal));
        $responseGet->assertOk();
        $responseGet->assertInertia(fn (Assert $page) => $page
            ->component('Collaborations/Show')
            ->where('collaboration.agreement_summary', 'Pencatatan kesepakatan via rute relasi proposal.')
        );
    }

    public function test_participant_can_update_agreement_and_bilateral_transition_syncs_collaboration_status(): void
    {
        $coopType = $this->createCooperationType();
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $partnerProfile] = $this->createMitraWithProfile();
        [$thirdPartyUser] = $this->createUmkmWithBusiness('UMKM Luar');

        $proposal = $this->createProposal($business, $partnerProfile, $mitraUser, $coopType, CollaborationProposal::STATUS_ACCEPTED);

        $this->actingAs($umkmUser)->post(route('collaborations.store'), [
            'collaboration_proposal_id' => $proposal->id,
            'agreement_summary' => 'Klausul awal kesepakatan pasokan 100 unit per bulan.',
            'period_start' => '2026-12-01',
            'period_end' => '2027-06-01',
            'target_kpi' => '100 unit/bulan',
        ])->assertRedirect();

        $collaboration = Collaboration::firstOrFail();

        // Pihak ketiga dilarang memperbarui
        $this->actingAs($thirdPartyUser)->put(route('collaborations.update', $collaboration), [
            'agreement_summary' => 'Perubahan ilegal oleh pihak luar.',
            'period_start' => '2026-12-01',
            'period_end' => '2027-06-01',
            'target_kpi' => 'Ilegal',
        ])->assertForbidden();

        // Partisipan memperbarui kesepakatan -> sinkron ke proposal
        $this->actingAs($mitraUser)->put(route('collaborations.update', $collaboration), [
            'cooperation_type_id' => $coopType->id,
            'agreement_summary' => 'Klausul revisi kesepakatan pasokan 250 unit per bulan.',
            'period_start' => '2026-12-05',
            'period_end' => '2027-12-05',
            'target_kpi' => '250 unit/bulan',
        ])->assertRedirect(route('collaborations.show', $collaboration));

        $this->assertEquals('Klausul revisi kesepakatan pasokan 250 unit per bulan.', $proposal->fresh()->agreement_summary);

        // Transisi bilateral menjadi ongoing -> sinkron status collaborations ke ongoing
        $this->actingAs($umkmUser)->post(route('partnerships.transition', $proposal), [
            'target_status' => CollaborationProposal::STATUS_ONGOING,
        ])->assertRedirect();
        $this->actingAs($mitraUser)->post(route('partnerships.transition.respond', $proposal), [
            'decision' => 'approve',
        ])->assertRedirect();

        $this->assertEquals(CollaborationProposal::STATUS_ONGOING, $proposal->fresh()->status);
        $this->assertEquals(Collaboration::STATUS_ONGOING, $collaboration->fresh()->status);
    }
}
