<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\MediationRequest;
use App\Models\PartnerProfile;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PemdaDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_generic_dashboard_redirects_pemda_to_monitoring_dashboard(): void
    {
        $pemda = User::factory()->create(['role' => User::ROLE_PEMDA]);

        $this->actingAs($pemda)->get('/dashboard')->assertRedirect(route('pemda.dashboard'));
    }

    public function test_guest_and_non_pemda_roles_cannot_access_pemda_dashboard_or_monitoring(): void
    {
        $this->get('/pemda/dashboard')->assertRedirect(route('login'));
        $this->get('/pemda/monitoring')->assertRedirect(route('login'));

        foreach ([User::ROLE_UMKM, User::ROLE_MITRA, User::ROLE_ADMIN] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get('/pemda/dashboard')->assertForbidden();
            $this->actingAs($user)->get('/pemda/monitoring')->assertForbidden();
        }
    }

    public function test_pemda_dashboard_aggregates_ecosystem_metrics_accurately(): void
    {
        $pemda = User::factory()->create(['role' => User::ROLE_PEMDA]);
        $umkmOwner1 = User::factory()->create(['role' => User::ROLE_UMKM]);
        $umkmOwner2 = User::factory()->create(['role' => User::ROLE_UMKM]);
        $mitraOwner = User::factory()->create(['role' => User::ROLE_MITRA]);

        $kuliner = BusinessCategory::create(['name' => 'Kuliner']);
        $fesyen = BusinessCategory::create(['name' => 'Fesyen']);

        $business1 = Business::create([
            'user_id' => $umkmOwner1->id,
            'business_category_id' => $kuliner->id,
            'name' => 'Warung Nusantara',
            'published_at' => now(),
        ]);

        $business2 = Business::create([
            'user_id' => $umkmOwner2->id,
            'business_category_id' => $fesyen->id,
            'name' => 'Batik Bandung',
            'published_at' => null,
        ]);

        VerificationRequest::create([
            'business_id' => $business1->id,
            'submitted_data' => ['nib' => '1234567890'],
            'status' => 'approved',
            'reviewed_by' => $pemda->id,
            'reviewed_at' => now(),
        ]);

        VerificationRequest::create([
            'business_id' => $business2->id,
            'submitted_data' => ['nib' => '0987654321'],
            'status' => 'pending',
        ]);

        $partner = PartnerProfile::create([
            'user_id' => $mitraOwner->id,
            'organization_name' => 'PT Mitra Digital',
            'industry' => 'Teknologi',
        ]);

        $coopType = CooperationType::create(['name' => 'Distribusi']);

        $program = Program::create([
            'created_by' => $pemda->id,
            'title' => 'Pelatihan Go Digital',
            'category' => 'Pelatihan',
            'description' => 'Pelatihan digitalisasi UMKM daerah.',
            'target_participant' => Program::TARGET_UMKM,
            'quota' => 20,
            'registration_opens_at' => now()->subDays(2),
            'registration_closes_at' => now()->addDays(5),
            'starts_at' => now()->addDays(7),
            'ends_at' => now()->addDays(8),
            'status' => Program::STATUS_PUBLISHED,
        ]);

        ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $business1->id,
            'entry_type' => ProgramApplication::ENTRY_APPLICATION,
            'status' => ProgramApplication::STATUS_ACCEPTED,
            'reviewed_by' => $pemda->id,
            'reviewed_at' => now(),
        ]);

        ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $business2->id,
            'entry_type' => ProgramApplication::ENTRY_APPLICATION,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $ongoingProposal = CollaborationProposal::create([
            'business_id' => $business1->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $mitraOwner->id,
            'cooperation_type_id' => $coopType->id,
            'title' => 'Distribusi Produk Kuliner',
            'description' => 'Kolaborasi distribusi regional.',
            'status' => CollaborationProposal::STATUS_ONGOING,
        ]);

        CollaborationProposal::create([
            'business_id' => $business2->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $umkmOwner2->id,
            'cooperation_type_id' => $coopType->id,
            'title' => 'Penawaran Desain Kemasan',
            'description' => 'Menunggu respon mitra.',
            'status' => CollaborationProposal::STATUS_PENDING,
        ]);

        MediationRequest::create([
            'collaboration_proposal_id' => $ongoingProposal->id,
            'requested_by' => $umkmOwner1->id,
            'issue_description' => 'Penyesuaian jadwal pengiriman.',
            'status' => 'pending',
        ]);

        $this->actingAs($pemda)
            ->get('/pemda/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pemda/Dashboard')
                ->where('summary.umkm.total', 2)
                ->where('summary.umkm.published', 1)
                ->where('summary.umkm.verified', 1)
                ->where('summary.verifications.pending', 1)
                ->where('summary.verifications.approved', 1)
                ->where('summary.programs.published', 1)
                ->where('summary.programs.occupied_slots', 1)
                ->where('summary.programs.applications_pending', 1)
                ->where('summary.proposals.total', 2)
                ->where('summary.partnerships.ongoing', 1)
                ->where('summary.partnerships.mediations_open', 1)
            );

        $this->actingAs($pemda)
            ->getJson('/pemda/monitoring')
            ->assertOk()
            ->assertJsonPath('status', 'monitoring_data_ok')
            ->assertJsonPath('summary.umkm.total', 2)
            ->assertJsonPath('summary.partnerships.active_total', 1);
    }
}
