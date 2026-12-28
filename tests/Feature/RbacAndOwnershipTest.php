<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RbacAndOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private BusinessCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = BusinessCategory::create([
            'name' => 'Kuliner & Pangan',
        ]);
    }

    // =========================================================================
    // 1. PENGUJIAN AKSES PENGGUNA ANONIM (UNAUTHENTICATED)
    // =========================================================================

    public function test_guest_is_redirected_to_login_on_private_routes(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/profile')->assertRedirect(route('login'));
        $this->get('/umkm/dashboard')->assertRedirect(route('login'));
        $this->get('/mitra/dashboard')->assertRedirect(route('login'));
        $this->get('/pemda/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
    }

    public function test_guest_json_request_receives_unauthorized(): void
    {
        $this->getJson('/umkm/dashboard')->assertStatus(401);
        $this->getJson('/admin/users')->assertStatus(401);
    }

    // =========================================================================
    // 2. PENGUJIAN AKUN DINONAKTIFKAN (DISABLED ACCOUNT PROTECTION)
    // =========================================================================

    public function test_disabled_user_access_is_rejected_and_session_invalidated(): void
    {
        $disabledUser = User::factory()->umkm()->disabled()->create();

        $response = $this->actingAs($disabledUser)->get('/umkm/dashboard');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_disabled_user_json_request_receives_forbidden(): void
    {
        $disabledUser = User::factory()->admin()->disabled()->create();

        $response = $this->actingAs($disabledUser)->getJson('/admin/dashboard');

        $response->assertStatus(403);
    }

    // =========================================================================
    // 3. PENGUJIAN ISOLASI RUTE BERBASIS ROLE (RBAC CROSS-ROLE RESTRICTIONS)
    // =========================================================================

    public function test_umkm_can_access_umkm_routes_but_forbidden_from_others(): void
    {
        $umkm = User::factory()->umkm()->create();

        // Positif
        $this->actingAs($umkm)->get('/umkm/dashboard')->assertStatus(200);

        // Negatif (lintas role)
        $this->actingAs($umkm)->get('/mitra/dashboard')->assertStatus(403);
        $this->actingAs($umkm)->get('/pemda/dashboard')->assertStatus(403);
        $this->actingAs($umkm)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($umkm)->get('/admin/users')->assertStatus(403);
    }

    public function test_mitra_can_access_mitra_routes_but_forbidden_from_others(): void
    {
        $mitra = User::factory()->mitra()->create();
        PartnerProfile::create([
            'user_id' => $mitra->id,
            'organization_name' => 'PT Mitra Aktif',
        ]);

        // Positif
        $this->actingAs($mitra)->get('/mitra/dashboard')->assertRedirect('/app');
        $this->actingAs($mitra)->get('/app')->assertStatus(200);
        $this->actingAs($mitra)->get('/mitra/offerings')->assertStatus(200);

        // Negatif
        $this->actingAs($mitra)->get('/umkm/dashboard')->assertStatus(403);
        $this->actingAs($mitra)->get('/pemda')->assertStatus(403);
        $this->actingAs($mitra)->get('/pemda/dashboard')->assertStatus(403);
        $this->actingAs($mitra)->get('/admin/dashboard')->assertStatus(403);
    }

    public function test_pemda_can_access_pemda_routes_but_forbidden_from_others(): void
    {
        $pemda = User::factory()->pemda()->create();

        // Positif
        $this->actingAs($pemda)->get('/pemda/dashboard')->assertRedirect('/pemda');
        $this->actingAs($pemda)->get('/pemda/monitoring')->assertRedirect('/pemda/kemitraan');
        $this->actingAs($pemda)->get('/pemda')->assertStatus(200);
        $this->actingAs($pemda)->get('/pemda/kemitraan')->assertStatus(200);

        // Negatif
        $this->actingAs($pemda)->get('/app')->assertStatus(403);
        $this->actingAs($pemda)->get('/umkm/dashboard')->assertStatus(403);
        $this->actingAs($pemda)->get('/mitra/dashboard')->assertStatus(403);
        $this->actingAs($pemda)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($pemda)->get('/admin/users')->assertStatus(403);
    }

    public function test_admin_can_access_admin_routes_but_forbidden_from_user_dashboards(): void
    {
        $admin = User::factory()->admin()->create();

        // Positif
        $this->actingAs($admin)->get('/admin/dashboard')->assertRedirect('/pemda');
        $this->actingAs($admin)->get('/pemda')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);

        // Negatif
        $this->actingAs($admin)->get('/app')->assertStatus(403);
        $this->actingAs($admin)->get('/umkm/dashboard')->assertStatus(403);
        $this->actingAs($admin)->get('/mitra/dashboard')->assertStatus(403);
        $this->actingAs($admin)->get('/pemda/dashboard')->assertStatus(403);
    }

    // =========================================================================
    // 4. PENGUJIAN RESOURCE OWNERSHIP — PROFIL USAHA UMKM (BUSINESS)
    // =========================================================================

    public function test_umkm_can_update_own_business(): void
    {
        $owner = User::factory()->umkm()->create();
        $business = Business::create([
            'user_id' => $owner->id,
            'business_category_id' => $this->category->id,
            'name' => 'Warung Kopi Milik Sendiri',
        ]);

        $response = $this->actingAs($owner)->post('/app/profil', [
            'name' => 'Nama Warung Diperbarui',
            'category' => $this->category->name,
            'city' => 'Bandung',
            'description' => 'Kedai kopi nusantara dengan biji pilihan lokal.',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Nama Warung Diperbarui', $business->fresh()->name);
        $this->assertTrue(Gate::forUser($owner)->allows('update', $business));
    }

    public function test_umkm_cannot_update_or_delete_other_umkm_business(): void
    {
        $owner = User::factory()->umkm()->create();
        $stranger = User::factory()->umkm()->create();

        $business = Business::create([
            'user_id' => $owner->id,
            'business_category_id' => $this->category->id,
            'name' => 'Usaha Korban',
        ]);

        // Policy menolak modifikasi & penghapusan resource milik user lain
        $this->assertFalse(Gate::forUser($stranger)->allows('update', $business));
        $this->assertFalse(Gate::forUser($stranger)->allows('delete', $business));

        // Endpoint /app/profil hanya memodifikasi organisasi milik user yang login, bukan milik orang lain
        $this->actingAs($stranger)->post('/app/profil', [
            'name' => 'Usaha Pribadi Stranger',
            'category' => $this->category->name,
            'city' => 'Bandung',
            'description' => 'Profil usaha milik akun lain yang tidak boleh menimpa korban.',
        ])->assertRedirect();

        $this->assertSame('Usaha Korban', $business->fresh()->name);
    }

    public function test_published_vs_unpublished_business_visibility(): void
    {
        $owner = User::factory()->umkm()->create();
        $otherUmkm = User::factory()->umkm()->create();
        $pemda = User::factory()->pemda()->create();

        // 1. Usaha Draft (Unpublished)
        $draftBusiness = Business::create([
            'user_id' => $owner->id,
            'business_category_id' => $this->category->id,
            'name' => 'Usaha Masih Draf',
            'published_at' => null,
        ]);

        // Pemilik dapat melihat usahanya
        $this->assertTrue(Gate::forUser($owner)->allows('view', $draftBusiness));
        $this->actingAs($owner)->get('/app/profil')->assertStatus(200);

        // UMKM lain tidak dapat melihat draft di direktori publik maupun lewat policy
        $this->assertFalse(Gate::forUser($otherUmkm)->allows('view', $draftBusiness));
        $this->actingAs($otherUmkm)->get('/umkm/'.$draftBusiness->slug)->assertNotFound();

        // Pemda dapat melihat untuk kepentingan monitoring & verifikasi (BR-13)
        $this->assertTrue(Gate::forUser($pemda)->allows('view', $draftBusiness));
        $this->actingAs($pemda)->get('/pemda/pelaku-usaha/'.$owner->id)->assertStatus(200);

        // 2. Usaha Dipublikasikan (Published)
        $owner2 = User::factory()->umkm()->create();
        $publishedBusiness = Business::create([
            'user_id' => $owner2->id,
            'business_category_id' => $this->category->id,
            'name' => 'Usaha Publik',
            'published_at' => now(),
        ]);

        // UMKM lain dan Pemda dapat melihat profil publik
        $this->assertTrue(Gate::forUser($otherUmkm)->allows('view', $publishedBusiness));
        $this->actingAs($otherUmkm)->get('/umkm/'.$publishedBusiness->slug)->assertStatus(200);
        $this->actingAs($pemda)->get('/pemda/pelaku-usaha/'.$owner2->id)->assertStatus(200);
    }

    // =========================================================================
    // 5. PENGUJIAN RESOURCE OWNERSHIP — PROFIL MITRA INDUSTRI (PARTNER PROFILE)
    // =========================================================================

    public function test_mitra_can_update_own_partner_profile(): void
    {
        $owner = User::factory()->mitra()->create();
        $profile = PartnerProfile::create([
            'user_id' => $owner->id,
            'organization_name' => 'PT Mitra Sejahtera',
        ]);

        $response = $this->actingAs($owner)->post('/app/profil', [
            'name' => 'PT Mitra Sejahtera Makmur',
            'category' => 'Distribusi',
            'city' => 'Bandung',
            'description' => 'Perusahaan distribusi nasional pendukung UMKM Jawa Barat.',
            'partnerKind' => 'distributor',
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('PT Mitra Sejahtera Makmur', $profile->fresh()->organization_name);
        $this->assertTrue(Gate::forUser($owner)->allows('update', $profile));
    }

    public function test_mitra_cannot_update_or_delete_other_mitra_profile(): void
    {
        $owner = User::factory()->mitra()->create();
        $stranger = User::factory()->mitra()->create();

        $profile = PartnerProfile::create([
            'user_id' => $owner->id,
            'organization_name' => 'PT Korban Industri',
        ]);

        // Policy menolak modifikasi & penghapusan milik mitra lain
        $this->assertFalse(Gate::forUser($stranger)->allows('update', $profile));
        $this->assertFalse(Gate::forUser($stranger)->allows('delete', $profile));

        // Endpoint /app/profil hanya memodifikasi organisasi milik user yang login
        $this->actingAs($stranger)->post('/app/profil', [
            'name' => 'PT Mitra Lain',
            'category' => 'Ritel',
            'city' => 'Bandung',
            'description' => 'Profil organisasi milik akun mitra lain.',
            'partnerKind' => 'ritel',
        ])->assertRedirect();

        $this->assertSame('PT Korban Industri', $profile->fresh()->organization_name);
    }

    // =========================================================================
    // 6. PENGUJIAN ADMINISTRASI SUPERADMIN & SELF-PROTECTION INVARIANT
    // =========================================================================

    #[TestWith(['admin', true])]
    #[TestWith(['umkm', false])]
    #[TestWith(['mitra', false])]
    #[TestWith(['pemda', false])]
    public function test_business_supervision_depends_only_on_admin_role(string $role, bool $allowed): void
    {
        $user = User::factory()->create(['role' => $role]);
        $business = Business::create([
            'user_id' => User::factory()->umkm()->create()->id,
            'business_category_id' => $this->category->id,
            'name' => 'Usaha Supervisi',
        ]);
        $otherBusiness = Business::create([
            'user_id' => User::factory()->umkm()->create()->id,
            'business_category_id' => $this->category->id,
            'name' => 'Usaha Lain',
        ]);

        $this->assertSame($allowed, Gate::forUser($user)->allows('supervise', $business));
        $this->assertSame($allowed, Gate::forUser($user)->allows('supervise', $otherBusiness));
    }

    public function test_admin_can_update_other_user_status(): void
    {
        $admin = User::factory()->admin()->create();
        $targetUser = User::factory()->umkm()->create(['account_status' => User::STATUS_ENABLED]);

        $response = $this->actingAs($admin)->patchJson("/admin/users/{$targetUser->id}/status", [
            'account_status' => User::STATUS_DISABLED,
        ]);

        $response->assertStatus(200);
        $this->assertEquals(User::STATUS_DISABLED, $targetUser->fresh()->account_status);
    }

    public function test_admin_cannot_disable_or_delete_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        // Superadmin tidak boleh menonaktifkan dirinya sendiri
        $responseDisable = $this->actingAs($admin)->patchJson("/admin/users/{$admin->id}/status", [
            'account_status' => User::STATUS_DISABLED,
        ]);
        $responseDisable->assertStatus(403);

        // Superadmin tidak boleh menghapus dirinya sendiri melalui rute admin
        $responseDelete = $this->actingAs($admin)->deleteJson("/admin/users/{$admin->id}");
        $responseDelete->assertStatus(403);
    }

    public function test_non_admin_cannot_mutate_user_status(): void
    {
        $umkm = User::factory()->umkm()->create();
        $targetUser = User::factory()->mitra()->create();

        $this->actingAs($umkm)
            ->patchJson("/admin/users/{$targetUser->id}/status", ['account_status' => User::STATUS_DISABLED])
            ->assertStatus(403);
    }
}
