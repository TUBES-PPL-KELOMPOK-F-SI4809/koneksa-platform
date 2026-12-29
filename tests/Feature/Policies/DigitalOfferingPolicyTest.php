<?php

namespace Tests\Feature\Policies;

use App\Models\DigitalOffering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

class DigitalOfferingPolicyTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    public function test_only_active_verified_mitra_can_manage_digital_offerings(): void
    {
        $activeMitra = User::factory()->mitra()->create();
        $unverifiedMitra = User::factory()->mitra()->unverified()->create();
        $disabledMitra = User::factory()->mitra()->disabled()->create();
        $mustChangeMitra = User::factory()->mitra()->mustChangePassword()->create();
        $trashedMitra = User::factory()->mitra()->create();
        $trashedMitra->delete();

        $this->assertTrue($activeMitra->can('manage', DigitalOffering::class));
        $this->assertFalse($unverifiedMitra->can('manage', DigitalOffering::class));
        $this->assertFalse($disabledMitra->can('manage', DigitalOffering::class));
        $this->assertFalse($mustChangeMitra->can('manage', DigitalOffering::class));
        $this->assertFalse($trashedMitra->fresh()->can('manage', DigitalOffering::class));
        $this->assertFalse(User::factory()->umkm()->create()->can('manage', DigitalOffering::class));
        $this->assertFalse(User::factory()->pemda()->create()->can('manage', DigitalOffering::class));
        $this->assertFalse(User::factory()->admin()->create()->can('manage', DigitalOffering::class));
    }

    public function test_only_active_verified_umkm_can_view_digital_offering_catalog(): void
    {
        $activeUmkm = User::factory()->umkm()->create();
        $unverifiedUmkm = User::factory()->umkm()->unverified()->create();
        $disabledUmkm = User::factory()->umkm()->disabled()->create();
        $mustChangeUmkm = User::factory()->umkm()->mustChangePassword()->create();
        $trashedUmkm = User::factory()->umkm()->create();
        $trashedUmkm->delete();

        $this->assertTrue($activeUmkm->can('viewCatalog', DigitalOffering::class));
        $this->assertFalse($unverifiedUmkm->can('viewCatalog', DigitalOffering::class));
        $this->assertFalse($disabledUmkm->can('viewCatalog', DigitalOffering::class));
        $this->assertFalse($mustChangeUmkm->can('viewCatalog', DigitalOffering::class));
        $this->assertFalse($trashedUmkm->fresh()->can('viewCatalog', DigitalOffering::class));
        $this->assertFalse(User::factory()->mitra()->create()->can('viewCatalog', DigitalOffering::class));
        $this->assertFalse(User::factory()->pemda()->create()->can('viewCatalog', DigitalOffering::class));
        $this->assertFalse(User::factory()->admin()->create()->can('viewCatalog', DigitalOffering::class));
    }

    public function test_mitra_must_have_partner_profile_to_create_digital_offering(): void
    {
        $mitraWithProfile = $this->mitraOrg()->user;
        $mitraWithoutProfile = User::factory()->mitra()->create();
        $umkmUser = $this->umkmOrg()->user;

        $this->assertTrue($mitraWithProfile->can('create', DigitalOffering::class));
        $this->assertFalse($mitraWithoutProfile->can('create', DigitalOffering::class));
        $this->assertFalse($umkmUser->can('create', DigitalOffering::class));
    }

    public function test_only_owning_active_mitra_can_update_publish_or_archive_offering(): void
    {
        $ownerProfile = $this->mitraOrg();
        $otherMitra = $this->mitraOrg()->user;
        $umkmUser = $this->umkmOrg()->user;

        $offering = DigitalOffering::create([
            'partner_profile_id' => $ownerProfile->id,
            'title' => 'Integrasi POS & QRIS UMKM',
            'description' => 'Pendampingan implementasi kasir digital dan QRIS.',
            'published_at' => now(),
        ]);

        foreach (['update', 'publish', 'archive'] as $ability) {
            $this->assertTrue($ownerProfile->user->can($ability, $offering));
            $this->assertFalse($otherMitra->can($ability, $offering));
            $this->assertFalse($umkmUser->can($ability, $offering));
        }

        $ownerProfile->user->forceFill(['account_status' => User::STATUS_DISABLED])->save();
        foreach (['update', 'publish', 'archive'] as $ability) {
            $this->assertFalse($ownerProfile->user->fresh()->can($ability, $offering));
        }
    }
}
