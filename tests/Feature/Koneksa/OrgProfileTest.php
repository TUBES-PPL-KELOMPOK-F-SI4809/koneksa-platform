<?php

namespace Tests\Feature\Koneksa;

use App\Models\PartnerProfile;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

/** FR-04 / FR-16 / FR-22: onboarding, profil organisasi, publikasi, kunci identitas, izin performa. */
class OrgProfileTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    private function umkmPayload(array $over = []): array
    {
        return [
            'name' => 'Keripik Maju Jaya',
            'category' => 'Makanan & Minuman',
            'city' => 'Bandung',
            'address' => 'Jl. Asia Afrika 10',
            'description' => 'Produsen keripik singkong dengan bahan lokal pilihan.',
            ...$over,
        ];
    }

    public function test_user_without_org_is_sent_to_onboarding_and_can_create_draft_profile(): void
    {
        $user = User::factory()->umkm()->create();

        $this->actingAs($user)->get('/app')->assertRedirect('/onboarding');
        $this->get('/onboarding')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Onboarding'));

        $this->post('/onboarding', $this->umkmPayload())->assertRedirect();

        $business = $user->fresh()->business;
        $this->assertNotNull($business);
        $this->assertNull($business->published_at, 'Profil baru selalu draf.');
        $this->assertSame('keripik-maju-jaya', $business->slug);
        $this->actingAs($user->fresh())->get('/onboarding')->assertRedirect('/app');
    }

    public function test_mitra_profile_syncs_support_types_by_reference_slug(): void
    {
        $user = User::factory()->mitra()->create();

        $this->actingAs($user)->post('/onboarding', [
            'name' => 'PT Distribusi Nusantara',
            'category' => 'Lainnya',
            'city' => 'Jakarta',
            'description' => 'Distributor produk pangan ke ritel modern se-Jabodetabek.',
            'partnerKind' => 'distributor',
            'supportTypes' => ['distribusi', 'reseller'],
        ])->assertRedirect();

        $profile = PartnerProfile::where('user_id', $user->id)->firstOrFail();
        $this->assertEqualsCanonicalizing(['distribusi', 'reseller'], $profile->cooperationTypes->pluck('slug')->all());
    }

    public function test_publishing_requires_description_and_active_product_for_umkm(): void
    {
        $business = $this->umkmOrg(published: false);
        $user = $business->user;

        $this->actingAs($user)->inertiaAction()->post('/app/profil/publikasi', ['published' => true])
            ->assertSessionHas('actionError');
        $this->assertNull($business->fresh()->published_at);

        $this->product($business);
        $this->actingAs($user)->post('/app/profil/publikasi', ['published' => true])
            ->assertSessionHas('result', ['status' => 'published']);
        $this->assertNotNull($business->fresh()->published_at);
    }

    public function test_archiving_last_active_product_unpublishes_business(): void
    {
        $business = $this->umkmOrg();
        $product = $this->product($business);

        $this->actingAs($business->user)->post("/app/produk/{$product->id}/arsip", ['archived' => true])->assertRedirect();

        $this->assertNotNull($product->fresh()->archived_at);
        $this->assertNull($business->fresh()->published_at);
    }

    public function test_verified_identity_is_locked_but_other_fields_can_change(): void
    {
        $business = $this->umkmOrg(['verified_at' => now()]);
        $this->actingAs($business->user);

        $this->post('/app/profil', $this->umkmPayload(['name' => $business->name, 'address' => 'Jl. Lain 99']))
            ->assertSessionHasErrors('address');
        $this->post('/app/profil', $this->umkmPayload(['name' => 'Nama Baru Sekali', 'address' => $business->address]))
            ->assertSessionHasErrors('name');

        $this->post('/app/profil', $this->umkmPayload([
            'name' => $business->name,
            'address' => $business->address,
            'description' => 'Deskripsi baru yang tetap boleh diubah walau terverifikasi.',
        ]))->assertSessionHasNoErrors();
        $this->assertStringContainsString('Deskripsi baru', $business->fresh()->description);
    }

    public function test_approved_verification_request_also_locks_identity(): void
    {
        $business = $this->umkmOrg();
        VerificationRequest::create([
            'business_id' => $business->id,
            'status' => 'approved',
            'submitted_data' => ['nib' => '1234567890123'],
        ]);

        $this->actingAs($business->user)
            ->post('/app/profil', $this->umkmPayload(['name' => $business->name, 'category' => 'Fashion', 'address' => $business->address]))
            ->assertSessionHasErrors('category');
    }

    public function test_umkm_controls_public_performance_indicators(): void
    {
        $business = $this->umkmOrg();
        $this->product($business);
        $this->actingAs($business->user)->post('/app/profil', $this->umkmPayload([
            'name' => $business->name,
            'address' => $business->address,
            'performance' => ['showStats' => true, 'showSales' => false, 'showProducts' => true],
        ]))->assertSessionHasNoErrors();

        $this->get('/umkm/'.$business->fresh()->slug)->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('org.performance.activeProducts', 1)
            ->where('org.performance.completedSales', null));

        $this->post('/app/profil', $this->umkmPayload([
            'name' => $business->name,
            'address' => $business->address,
            'performance' => ['showStats' => false, 'showSales' => true, 'showProducts' => true],
        ]));
        $this->get('/umkm/'.$business->fresh()->slug)->assertInertia(fn (Assert $p) => $p
            ->where('org.performance', null));
    }
}
