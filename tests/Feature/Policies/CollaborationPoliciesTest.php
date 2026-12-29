<?php

namespace Tests\Feature\Policies;

use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\CollaborationUpdate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

class CollaborationPoliciesTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    public function test_participants_can_view_and_create_updates_and_results_while_outsiders_cannot(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $outsiderUmkm = $this->umkmOrg()->user;
        $outsiderMitra = $this->mitraOrg()->user;
        $proposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ONGOING);

        foreach ([CollaborationResult::class, CollaborationUpdate::class] as $modelClass) {
            $this->assertTrue($umkm->user->can('viewAny', [$modelClass, $proposal]));
            $this->assertTrue($mitra->user->can('viewAny', [$modelClass, $proposal]));
            $this->assertTrue($umkm->user->can('create', [$modelClass, $proposal]));
            $this->assertTrue($mitra->user->can('create', [$modelClass, $proposal]));

            $this->assertFalse($outsiderUmkm->can('viewAny', [$modelClass, $proposal]));
            $this->assertFalse($outsiderMitra->can('viewAny', [$modelClass, $proposal]));
            $this->assertFalse($outsiderUmkm->can('create', [$modelClass, $proposal]));
            $this->assertFalse($outsiderMitra->can('create', [$modelClass, $proposal]));
        }
    }

    public function test_pemda_and_admin_can_view_only_official_partnerships_and_cannot_create_updates_or_results(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $pemda = User::factory()->pemda()->create();
        $admin = User::factory()->admin()->create();

        $official = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ONGOING);
        $pending = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_PENDING);
        $rejected = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_REJECTED);

        foreach ([CollaborationResult::class, CollaborationUpdate::class] as $modelClass) {
            foreach ([$pemda, $admin] as $staff) {
                $this->assertTrue($staff->can('viewAny', [$modelClass, $official]));
                $this->assertFalse($staff->can('viewAny', [$modelClass, $pending]));
                $this->assertFalse($staff->can('viewAny', [$modelClass, $rejected]));
                $this->assertFalse($staff->can('create', [$modelClass, $official]));
            }
        }
    }

    public function test_inactive_unverified_or_password_reset_participants_are_denied(): void
    {
        $umkm = $this->umkmOrg();
        $mitra = $this->mitraOrg();
        $proposal = $this->proposal($umkm, $mitra, CollaborationProposal::STATUS_ONGOING);

        // Unverified
        $umkm->user->forceFill(['email_verified_at' => null])->save();
        $this->assertFalse($umkm->user->fresh()->can('viewAny', [CollaborationResult::class, $proposal]));
        $this->assertFalse($umkm->user->fresh()->can('create', [CollaborationUpdate::class, $proposal]));

        // Must change password
        $umkm->user->forceFill(['email_verified_at' => now(), 'must_change_password' => true])->save();
        $this->assertFalse($umkm->user->fresh()->can('viewAny', [CollaborationUpdate::class, $proposal]));
        $this->assertFalse($umkm->user->fresh()->can('create', [CollaborationResult::class, $proposal]));

        // Disabled
        $umkm->user->forceFill(['must_change_password' => false, 'account_status' => User::STATUS_DISABLED])->save();
        $this->assertFalse($umkm->user->fresh()->can('viewAny', [CollaborationResult::class, $proposal]));
        $this->assertFalse($umkm->user->fresh()->can('create', [CollaborationUpdate::class, $proposal]));

        // Soft-deleted
        $umkm->user->forceFill(['account_status' => User::STATUS_ENABLED])->save();
        $umkm->user->delete();
        $this->assertFalse($umkm->user->fresh()->can('viewAny', [CollaborationUpdate::class, $proposal]));
        $this->assertFalse($umkm->user->fresh()->can('create', [CollaborationResult::class, $proposal]));
    }

    public function test_only_active_verified_pemda_can_access_results_recap(): void
    {
        $pemda = User::factory()->pemda()->create();
        $unverifiedPemda = User::factory()->pemda()->unverified()->create();
        $disabledPemda = User::factory()->pemda()->disabled()->create();
        $mustChangePemda = User::factory()->pemda()->mustChangePassword()->create();

        $this->assertTrue($pemda->can('recap', CollaborationResult::class));
        $this->assertFalse($unverifiedPemda->can('recap', CollaborationResult::class));
        $this->assertFalse($disabledPemda->can('recap', CollaborationResult::class));
        $this->assertFalse($mustChangePemda->can('recap', CollaborationResult::class));
        $this->assertFalse(User::factory()->umkm()->create()->can('recap', CollaborationResult::class));
        $this->assertFalse(User::factory()->mitra()->create()->can('recap', CollaborationResult::class));
        $this->assertFalse(User::factory()->admin()->create()->can('recap', CollaborationResult::class));
    }
}
