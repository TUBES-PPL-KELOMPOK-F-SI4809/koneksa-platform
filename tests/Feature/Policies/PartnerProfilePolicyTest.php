<?php

namespace Tests\Feature\Policies;

use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

class PartnerProfilePolicyTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    public function test_enabled_users_can_view_any_and_view_partner_profiles_while_disabled_users_cannot(): void
    {
        $ownerOrg = $this->mitraOrg();
        $umkmUser = User::factory()->umkm()->create();
        $pemdaUser = User::factory()->pemda()->create();
        $disabledUser = User::factory()->umkm()->disabled()->create();

        $this->assertTrue($umkmUser->can('viewAny', PartnerProfile::class));
        $this->assertTrue($pemdaUser->can('viewAny', PartnerProfile::class));
        $this->assertFalse($disabledUser->can('viewAny', PartnerProfile::class));

        $this->assertTrue($ownerOrg->user->can('view', $ownerOrg));
        $this->assertTrue($umkmUser->can('view', $ownerOrg));
        $this->assertTrue($pemdaUser->can('view', $ownerOrg));
        $this->assertFalse($disabledUser->can('view', $ownerOrg));
    }

    public function test_only_active_verified_mitra_without_pending_password_reset_can_manage(): void
    {
        $activeMitra = User::factory()->mitra()->create();
        $unverifiedMitra = User::factory()->mitra()->unverified()->create();
        $disabledMitra = User::factory()->mitra()->disabled()->create();
        $mustChangeMitra = User::factory()->mitra()->mustChangePassword()->create();

        $this->assertTrue($activeMitra->can('manage', PartnerProfile::class));
        $this->assertFalse($unverifiedMitra->can('manage', PartnerProfile::class));
        $this->assertFalse($disabledMitra->can('manage', PartnerProfile::class));
        $this->assertFalse($mustChangeMitra->can('manage', PartnerProfile::class));
        $this->assertFalse(User::factory()->umkm()->create()->can('manage', PartnerProfile::class));
        $this->assertFalse(User::factory()->pemda()->create()->can('manage', PartnerProfile::class));
    }

    public function test_mitra_can_create_only_one_partner_profile(): void
    {
        $mitraWithoutProfile = User::factory()->mitra()->create();
        $mitraWithProfile = $this->mitraOrg()->user;

        $this->assertTrue($mitraWithoutProfile->can('create', PartnerProfile::class));
        $this->assertFalse($mitraWithProfile->fresh()->can('create', PartnerProfile::class));
        $this->assertFalse(User::factory()->umkm()->create()->can('create', PartnerProfile::class));
    }

    public function test_only_owning_mitra_can_update_and_delete_partner_profile(): void
    {
        $ownerOrg = $this->mitraOrg();
        $otherMitra = User::factory()->mitra()->create();
        $umkmUser = User::factory()->umkm()->create();
        $adminUser = User::factory()->admin()->create();

        $this->assertTrue($ownerOrg->user->can('update', $ownerOrg));
        $this->assertTrue($ownerOrg->user->can('delete', $ownerOrg));

        foreach ([$otherMitra, $umkmUser, $adminUser] as $nonOwner) {
            $this->assertFalse($nonOwner->can('update', $ownerOrg));
            $this->assertFalse($nonOwner->can('delete', $ownerOrg));
        }
    }
}
