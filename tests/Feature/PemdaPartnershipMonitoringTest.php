<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\CollaborationProposal;
use App\Models\CollaborationUpdate;
use App\Models\CooperationType;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PemdaPartnershipMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemda_can_filter_partnerships_by_party_type_status_and_period(): void
    {
        $pemda = User::factory()->create(['role' => User::ROLE_PEMDA]);
        $umkmOwner = User::factory()->create(['role' => User::ROLE_UMKM]);
        $mitraOwner = User::factory()->create(['role' => User::ROLE_MITRA]);

        $category = BusinessCategory::create(['name' => 'Kuliner']);
        $business = Business::create([
            'user_id' => $umkmOwner->id,
            'business_category_id' => $category->id,
            'name' => 'Sambal Nusantara',
        ]);
        $partner = PartnerProfile::create([
            'user_id' => $mitraOwner->id,
            'organization_name' => 'PT Ritel Maju',
            'industry' => 'Ritel',
        ]);

        $distribusi = CooperationType::create(['name' => 'Distribusi']);
        $pendampingan = CooperationType::create(['name' => 'Pendampingan']);

        $ongoing = CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $mitraOwner->id,
            'cooperation_type_id' => $distribusi->id,
            'title' => 'Distribusi Nasional Q4',
            'description' => 'Distribusi ke jaringan ritel.',
            'status' => CollaborationProposal::STATUS_ONGOING,
            'agreement_summary' => 'Pasokan 500 botol per bulan.',
            'target_goals' => 'Ekspansi 10 kota.',
            'period_start' => '2026-10-01',
            'period_end' => '2026-12-31',
        ]);

        CollaborationUpdate::create([
            'collaboration_proposal_id' => $ongoing->id,
            'created_by' => $umkmOwner->id,
            'activity_title' => 'Pengiriman Batch Pertama',
            'progress_note' => '500 botol terkirim tepat waktu.',
            'progress_percentage' => 40,
        ]);

        CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $umkmOwner->id,
            'cooperation_type_id' => $pendampingan->id,
            'title' => 'Pendampingan Branding',
            'description' => 'Pelatihan kemasan.',
            'status' => CollaborationProposal::STATUS_COMPLETED,
            'period_start' => '2026-01-01',
            'period_end' => '2026-03-31',
        ]);

        // Proposal pending tidak boleh muncul di monitoring kemitraan Pemda
        CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $umkmOwner->id,
            'cooperation_type_id' => $distribusi->id,
            'title' => 'Draft Proposal Belum Disetujui',
            'description' => 'Masih pending.',
            'status' => CollaborationProposal::STATUS_PENDING,
        ]);

        $this->actingAs($pemda)
            ->get(route('partnerships.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Index')
                ->where('counts.total', 2)
                ->has('partnerships.data', 2)
            );

        $this->actingAs($pemda)
            ->get(route('partnerships.index', [
                'search' => 'Sambal Nusantara',
                'cooperation_type_id' => $distribusi->id,
                'status' => CollaborationProposal::STATUS_ONGOING,
                'period_from' => '2026-10-01',
                'period_to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Index')
                ->has('partnerships.data', 1)
                ->where('partnerships.data.0.title', 'Distribusi Nasional Q4')
                ->where('partnerships.data.0.agreement_summary', 'Pasokan 500 botol per bulan.')
                ->where('partnerships.data.0.updates_count', 1)
            );
    }

    public function test_pemda_cannot_mutate_bilateral_partnership_status(): void
    {
        $pemda = User::factory()->create(['role' => User::ROLE_PEMDA]);
        $umkmOwner = User::factory()->create(['role' => User::ROLE_UMKM]);
        $mitraOwner = User::factory()->create(['role' => User::ROLE_MITRA]);
        $category = BusinessCategory::create(['name' => 'Jasa']);
        $business = Business::create([
            'user_id' => $umkmOwner->id,
            'business_category_id' => $category->id,
            'name' => 'Jasa Desain',
        ]);
        $partner = PartnerProfile::create([
            'user_id' => $mitraOwner->id,
            'organization_name' => 'PT Kreatif',
            'industry' => 'Kreatif',
        ]);
        $coop = CooperationType::create(['name' => 'Pelatihan']);

        $proposal = CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $mitraOwner->id,
            'cooperation_type_id' => $coop->id,
            'title' => 'Pelatihan Desain',
            'description' => 'Pelatihan UI/UX.',
            'status' => CollaborationProposal::STATUS_ACCEPTED,
        ]);

        $this->actingAs($pemda)
            ->post(route('partnerships.transition', $proposal), [
                'target_status' => CollaborationProposal::STATUS_ONGOING,
            ])
            ->assertForbidden();
    }
}
