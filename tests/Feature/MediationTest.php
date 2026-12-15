<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\MediationRequest;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MediationTest extends TestCase
{
    use RefreshDatabase;

    private function createUmkmWithBusiness(): array
    {
        $user = User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate([
            'name' => 'Kuliner',
        ]);

        $business = Business::create([
            'user_id' => $user->id,
            'business_category_id' => $category->id,
            'name' => 'Kopi Aroma Bandung',
            'description' => 'Produsen kopi lokal.',
            'address' => 'Jl. Braga No. 10',
            'district' => 'Sumur Bandung',
            'subdistrict' => 'Braga',
            'contact_phone' => '081234567890',
            'business_needs' => 'Perluasan jaringan distribusi.',
            'published_at' => now(),
        ]);

        return [$user, $business];
    }

    private function createMitraWithProfile(): array
    {
        $user = User::factory()->mitra()->create();

        $profile = PartnerProfile::create([
            'user_id' => $user->id,
            'organization_name' => 'PT Retail Nusantara',
            'industry' => 'Ritel dan Distribusi',
            'description' => 'Perusahaan distribusi produk.',
            'address' => 'Jl. Asia Afrika No. 45',
            'contact_phone' => '081298765432',
            'website_url' => 'https://retail.example.com',
        ]);

        return [$user, $profile];
    }

    private function createProposal(): array
    {
        [$umkm, $business] = $this->createUmkmWithBusiness();
        [$mitra, $profile] = $this->createMitraWithProfile();

        $cooperationType = CooperationType::firstOrCreate([
            'name' => 'Distribusi & Reseller',
        ]);

        $proposal = CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $profile->id,
            'initiated_by' => $mitra->id,
            'cooperation_type_id' => $cooperationType->id,
            'title' => 'Kerja Sama Distribusi Kopi',
            'description' => 'Penawaran distribusi produk kopi.',
            'status' => CollaborationProposal::STATUS_ACCEPTED,
        ]);

        return [$umkm, $mitra, $proposal];
    }

    public function test_guest_cannot_submit_mediation_request(): void
    {
        [, , $proposal] = $this->createProposal();

        $response = $this->post(
            route('proposals.mediation.store', $proposal),
            ['issue_description' => 'Terdapat kendala distribusi.']
        );

        $response->assertRedirect(route('login'));
    }

    public function test_umkm_participant_can_submit_mediation_request(): void
    {
        [$umkm, , $proposal] = $this->createProposal();

        $response = $this->actingAs($umkm)->post(
            route('proposals.mediation.store', $proposal),
            ['issue_description' => 'Terdapat kendala dalam proses distribusi produk.']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mediation_requests', [
            'collaboration_proposal_id' => $proposal->id,
            'requested_by' => $umkm->id,
            'status' => MediationRequest::STATUS_PENDING,
            'issue_description' => 'Terdapat kendala dalam proses distribusi produk.',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $umkm->id,
            'module' => AuditLog::MODULE_COLLABORATION,
            'action' => 'mediation.created',
        ]);
    }

    public function test_mitra_participant_can_submit_mediation_request(): void
    {
        [, $mitra, $proposal] = $this->createProposal();

        $response = $this->actingAs($mitra)->post(
            route('proposals.mediation.store', $proposal),
            ['issue_description' => 'Terdapat kendala dalam pemenuhan kebutuhan mitra.']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mediation_requests', [
            'collaboration_proposal_id' => $proposal->id,
            'requested_by' => $mitra->id,
            'status' => MediationRequest::STATUS_PENDING,
        ]);
    }

    public function test_unrelated_user_cannot_submit_mediation_request(): void
    {
        [, , $proposal] = $this->createProposal();
        [$thirdParty] = $this->createUmkmWithBusiness();

        $response = $this->actingAs($thirdParty)->post(
            route('proposals.mediation.store', $proposal),
            ['issue_description' => 'Mencoba mengajukan mediasi tanpa keterlibatan.']
        );

        $response->assertForbidden();

        $this->assertDatabaseMissing('mediation_requests', [
            'collaboration_proposal_id' => $proposal->id,
            'requested_by' => $thirdParty->id,
        ]);
    }

    public function test_mediation_request_requires_issue_description(): void
    {
        [$umkm, , $proposal] = $this->createProposal();

        $response = $this->actingAs($umkm)->post(
            route('proposals.mediation.store', $proposal),
            ['issue_description' => '']
        );

        $response->assertSessionHasErrors(['issue_description']);
    }

    public function test_guest_cannot_access_pemda_mediation_page(): void
    {
        $response = $this->get(route('pemda.mediation.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_only_pemda_can_access_mediation_management(): void
    {
        $umkm = User::factory()->umkm()->create();
        $mitra = User::factory()->mitra()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($umkm)
            ->get(route('pemda.mediation.index'))
            ->assertForbidden();

        $this->actingAs($mitra)
            ->get(route('pemda.mediation.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('pemda.mediation.index'))
            ->assertForbidden();
    }

    public function test_pemda_can_view_mediation_requests(): void
    {
        [$umkm, , $proposal] = $this->createProposal();

        MediationRequest::create([
            'collaboration_proposal_id' => $proposal->id,
            'requested_by' => $umkm->id,
            'issue_description' => 'Kendala dalam proses distribusi.',
            'status' => MediationRequest::STATUS_PENDING,
        ]);

        $pemda = User::factory()->pemda()->create();

        $response = $this->actingAs($pemda)
            ->get(route('pemda.mediation.index'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Mediation/Index')
            ->has('mediationRequests.data', 1)
            ->where(
                'mediationRequests.data.0.status',
                MediationRequest::STATUS_PENDING
            )
        );
    }

    public function test_pemda_can_update_mediation_status_and_follow_up_note(): void
    {
        [$umkm, , $proposal] = $this->createProposal();
        $pemda = User::factory()->pemda()->create();

        $mediationRequest = MediationRequest::create([
            'collaboration_proposal_id' => $proposal->id,
            'requested_by' => $umkm->id,
            'issue_description' => 'Kendala dalam proses distribusi.',
            'status' => MediationRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($pemda)->patch(
            route('pemda.mediation.update', $mediationRequest),
            [
                'status' => MediationRequest::STATUS_RESOLVED,
                'follow_up_note' => 'Pemda telah memfasilitasi penyelesaian kendala.',
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mediation_requests', [
            'id' => $mediationRequest->id,
            'status' => MediationRequest::STATUS_RESOLVED,
            'handled_by' => $pemda->id,
            'follow_up_note' => 'Pemda telah memfasilitasi penyelesaian kendala.',
        ]);

        $this->assertNotNull($mediationRequest->fresh()->resolved_at);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $pemda->id,
            'module' => AuditLog::MODULE_COLLABORATION,
            'action' => 'mediation.status_changed',
            'auditable_id' => $mediationRequest->id,
        ]);
    }

    public function test_non_pemda_cannot_update_mediation_request(): void
    {
        [$umkm, , $proposal] = $this->createProposal();

        $mediationRequest = MediationRequest::create([
            'collaboration_proposal_id' => $proposal->id,
            'requested_by' => $umkm->id,
            'issue_description' => 'Kendala dalam proses distribusi.',
            'status' => MediationRequest::STATUS_PENDING,
        ]);

        $mitra = User::factory()->mitra()->create();

        $response = $this->actingAs($mitra)->patch(
            route('pemda.mediation.update', $mediationRequest),
            [
                'status' => MediationRequest::STATUS_RESOLVED,
                'follow_up_note' => 'Percobaan perubahan oleh Mitra.',
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseHas('mediation_requests', [
            'id' => $mediationRequest->id,
            'status' => MediationRequest::STATUS_PENDING,
            'handled_by' => null,
        ]);
    }

    public function test_mediation_is_only_allowed_while_partnership_is_accepted_or_ongoing_br14(): void
    {
        [$umkm, , $proposal] = $this->createProposal();

        foreach ([
            CollaborationProposal::STATUS_PENDING,
            CollaborationProposal::STATUS_REJECTED,
            CollaborationProposal::STATUS_COMPLETED,
            CollaborationProposal::STATUS_TERMINATED,
        ] as $status) {
            $proposal->update(['status' => $status]);

            $this->actingAs($umkm)
                ->postJson(route('proposals.mediation.store', $proposal), [
                    'issue_description' => 'Kendala di luar masa kemitraan.',
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('mediation_requests', 0);

        $proposal->update(['status' => CollaborationProposal::STATUS_ONGOING]);

        $this->actingAs($umkm)
            ->postJson(route('proposals.mediation.store', $proposal), [
                'issue_description' => 'Pengiriman barang terlambat.',
            ])
            ->assertCreated();
    }
}
