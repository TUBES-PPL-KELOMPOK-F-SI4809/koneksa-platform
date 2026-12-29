<?php

namespace Tests\Feature;

use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\CollaborationUpdate;
use App\Models\CooperationType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

class CollaborationResultControllerTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    public function test_guest_is_redirected_and_non_pemda_or_unverified_pemda_are_forbidden(): void
    {
        $this->get(route('pemda.partnership-results.index'))->assertRedirect(route('login'));

        foreach ([
            User::factory()->umkm()->create(),
            User::factory()->mitra()->create(),
            User::factory()->admin()->create(),
            User::factory()->pemda()->unverified()->create(),
            User::factory()->pemda()->mustChangePassword()->create(),
        ] as $user) {
            $this->actingAs($user)
                ->get(route('pemda.partnership-results.index'))
                ->assertForbidden();
        }
    }

    public function test_recap_aggregates_official_counts_and_cooperation_summary_excluding_non_official_proposals(): void
    {
        $umkm = $this->umkmOrg(['name' => 'Kopi Priangan', 'district' => 'Coblong']);
        $mitra = $this->mitraOrg(['organization_name' => 'PT Distribusi Maju']);
        $pemda = User::factory()->pemda()->create();

        $distribusiId = CooperationType::idForSlug('distribusi');
        $pendampinganId = CooperationType::idForSlug('pendampingan');

        // Non-official proposals must be ignored in counts and listing
        $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_PENDING);
        $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_REJECTED);

        $completedAchieved = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_COMPLETED, [
            'cooperation_type_id' => $distribusiId,
            'title' => 'Distribusi Kopi Batch 1',
        ]);
        $this->createResult($completedAchieved, $umkm->user, CollaborationResult::ACHIEVEMENT_ACHIEVED);

        $ongoingPartial = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ONGOING, [
            'cooperation_type_id' => $distribusiId,
            'title' => 'Distribusi Kopi Batch 2',
        ]);
        $this->createResult($ongoingPartial, $mitra->user, CollaborationResult::ACHIEVEMENT_PARTIAL, $umkm->user);

        $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ACCEPTED, [
            'cooperation_type_id' => $pendampinganId,
            'title' => 'Pendampingan Kemasan',
        ]);

        $terminatedNotAchieved = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_TERMINATED, [
            'cooperation_type_id' => $pendampinganId,
            'title' => 'Uji Pasar Baru',
        ]);
        $this->createResult($terminatedNotAchieved, $umkm->user, CollaborationResult::ACHIEVEMENT_NOT_ACHIEVED);

        $this->actingAs($pemda)
            ->get(route('pemda.partnership-results.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pemda/Partnerships/Results')
                ->where('counts.total_official_partnerships', 4)
                ->where('counts.ongoing_partnerships', 1)
                ->where('counts.completed_partnerships', 1)
                ->where('counts.recorded_results', 3)
                ->where('counts.achieved_results', 1)
                ->where('counts.partial_results', 1)
                ->where('counts.not_achieved_results', 1)
                ->has('partnerships.data', 4)
                ->where('cooperation_summary.0.total_partnerships', 2)
                ->where('cooperation_summary.0.recorded_results', 2)
                ->where('cooperation_summary.0.achieved_results', 1));
    }

    public function test_recap_filters_by_achievement_status_partnership_status_cooperation_type_and_search(): void
    {
        $umkmA = $this->umkmOrg(['name' => 'Sambal Juara', 'district' => 'Cicendo']);
        $umkmB = $this->umkmOrg(['name' => 'Keripik Gurih', 'district' => 'Lembang']);
        $mitraA = $this->mitraOrg(['organization_name' => 'PT Ritel Sejahtera']);
        $mitraB = $this->mitraOrg(['organization_name' => 'CV Logistik Cepat']);
        $pemda = User::factory()->pemda()->create();

        $distribusiId = CooperationType::idForSlug('distribusi');
        $pendampinganId = CooperationType::idForSlug('pendampingan');

        $p1 = $this->proposal($umkmA, $mitraA, CollaborationProposal::STATUS_COMPLETED, [
            'cooperation_type_id' => $distribusiId,
            'title' => 'Ekspansi Ritel Sambal',
            'period_start' => '2026-01-10',
            'period_end' => '2026-03-20',
        ]);
        $this->createResult($p1, $umkmA->user, CollaborationResult::ACHIEVEMENT_ACHIEVED, null, [
            'result_summary' => 'Tembus 15 gerai modern',
        ]);
        CollaborationUpdate::create([
            'collaboration_proposal_id' => $p1->id,
            'created_by' => $umkmA->user_id,
            'activity_title' => 'Pengiriman awal',
            'progress_note' => 'Batch pertama masuk gudang',
            'progress_percentage' => 50,
        ]);

        $p2 = $this->proposal($umkmB, $mitraB, CollaborationProposal::STATUS_ONGOING, [
            'cooperation_type_id' => $pendampinganId,
            'title' => 'Pelatihan Digital Keripik',
        ]);
        $this->createResult($p2, $mitraB->user, CollaborationResult::ACHIEVEMENT_PARTIAL);

        $this->proposal($umkmB, $mitraA, CollaborationProposal::STATUS_ACCEPTED, [
            'cooperation_type_id' => $distribusiId,
            'title' => 'Siap Mulai Keripik',
        ]);

        $this->actingAs($pemda)
            ->getJson(route('pemda.partnership-results.index', ['achievement_status' => 'recorded']))
            ->assertOk()
            ->assertJsonCount(2, 'partnerships.data');

        $this->actingAs($pemda)
            ->getJson(route('pemda.partnership-results.index', ['achievement_status' => 'unrecorded']))
            ->assertOk()
            ->assertJsonCount(1, 'partnerships.data')
            ->assertJsonPath('partnerships.data.0.title', 'Siap Mulai Keripik');

        $this->actingAs($pemda)
            ->getJson(route('pemda.partnership-results.index', [
                'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
                'partnership_status' => CollaborationProposal::STATUS_COMPLETED,
                'cooperation_type_id' => $distribusiId,
                'search' => '15 gerai',
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'partnerships.data')
            ->assertJsonPath('partnerships.data.0.id', $p1->id)
            ->assertJsonPath('partnerships.data.0.updates_count', 1)
            ->assertJsonPath('partnerships.data.0.business.category_name', 'Makanan & Minuman')
            ->assertJsonPath('partnerships.data.0.result.recorder.role_label', 'UMKM')
            ->assertJsonMissingPath('partnerships.data.0.result.declared_value');

        // Invalid filter values safely fall back to 'all'
        $this->actingAs($pemda)
            ->getJson(route('pemda.partnership-results.index', [
                'achievement_status' => 'invalid_filter',
                'partnership_status' => 'pending',
                'search' => 'Cicendo',
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'partnerships.data')
            ->assertJsonPath('filters.achievement_status', 'all')
            ->assertJsonPath('filters.partnership_status', 'all');
    }

    private function createResult(
        CollaborationProposal $proposal,
        User $recorder,
        string $achievementStatus,
        ?User $updater = null,
        array $overrides = []
    ): CollaborationResult {
        return CollaborationResult::create([
            'collaboration_proposal_id' => $proposal->id,
            'recorded_by' => $recorder->id,
            'updated_by' => $updater?->id,
            'result_summary' => 'Ringkasan hasil kemitraan',
            'activity_realization' => 'Realisasi kegiatan berjalan sesuai rencana',
            'target_achievement' => 'Target penjualan tercapai',
            'achievement_status' => $achievementStatus,
            'achievement_percentage' => $achievementStatus === CollaborationResult::ACHIEVEMENT_ACHIEVED ? 100 : 60,
            'declared_value' => 15000000,
            'recorded_at' => now(),
            ...$overrides,
        ]);
    }
}
