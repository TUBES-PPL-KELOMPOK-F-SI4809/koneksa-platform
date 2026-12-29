<?php

namespace Tests\Feature\Koneksa;

use App\Models\BusinessCategory;
use App\Models\CooperationType;
use App\Models\PartnerProfile;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Services\Koneksa\OrgService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

/** FR-04 / FR-16 / FR-22: onboarding, profil organisasi, publikasi, kunci identitas, izin performa. */
class OrgProfileTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    private function umkmPayload(array $over = []): array
    {
        BusinessCategory::query()->firstOrCreate(['name' => 'Makanan & Minuman']);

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
        $staff = User::factory()->pemda()->create();

        $this->actingAs($user)->get('/app')->assertRedirect('/onboarding');
        $this->get('/onboarding')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Onboarding'));

        $this->post('/onboarding', $this->umkmPayload([
            'productionCapacity' => '500 pcs per hari',
            'foundedYear' => 2020,
            'contactPhone' => '081234567890',
            'logoUrl' => '/storage/usaha.png',
        ]))->assertRedirect();

        $business = $user->fresh()->business;
        $this->assertNotNull($business);
        $this->assertNull($business->published_at, 'Profil baru selalu draf.');
        $this->assertSame('keripik-maju-jaya', $business->slug);
        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'district' => 'Bandung',
            'production_capacity' => '500 pcs per hari',
            'founded_year' => 2020,
            'contact_phone' => '081234567890',
            'logo_path' => '/storage/usaha.png',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $user->id, 'action' => 'organization.create', 'auditable_id' => $business->id,
        ]);
        $this->assertSame([
            'kind' => 'org_onboarded',
            'title' => 'UMKM melengkapi profil: Keripik Maju Jaya',
            'body' => 'Makanan & Minuman · Bandung. Profil masih draf sampai dipublikasikan pemilik.',
            'link' => "/pemda/pelaku-usaha/{$user->id}",
        ], $staff->unreadNotifications()->firstOrFail()->data);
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

    public function test_mitra_updates_profile_and_replaces_or_clears_support_types(): void
    {
        $profile = $this->mitraOrg();
        $profile->cooperationTypes()->sync([CooperationType::idForSlug('distribusi')]);
        $payload = $this->umkmPayload([
            'partnerKind' => 'investor',
            'supportTypes' => ['pendanaan'],
            'supportOffered' => 'Pendanaan pengembangan usaha',
            'contactPhone' => '081234567890',
            'logoUrl' => '/storage/mitra.png',
        ]);

        $this->actingAs($profile->user)->post('/app/profil', $payload)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('partner_profiles', [
            'id' => $profile->id,
            'organization_name' => $payload['name'],
            'industry' => $payload['category'],
            'city' => $payload['city'],
            'address' => $payload['address'],
            'description' => $payload['description'],
            'partner_kind' => 'investor',
            'support_offered' => 'Pendanaan pengembangan usaha',
            'contact_phone' => '081234567890',
            'logo_path' => '/storage/mitra.png',
        ]);
        $this->assertSame(['pendanaan'], $profile->fresh()->cooperationTypes->pluck('slug')->all());

        $this->post('/app/profil', $this->umkmPayload(['partnerKind' => 'distributor']))->assertSessionHasNoErrors();

        $this->assertCount(0, $profile->fresh()->cooperationTypes);
        $this->assertDatabaseHas('partner_profiles', [
            'id' => $profile->id, 'support_offered' => null, 'contact_phone' => null, 'logo_path' => null,
        ]);
    }

    public function test_unverified_umkm_updates_identity_but_preserves_existing_district(): void
    {
        BusinessCategory::create(['name' => 'Fashion']);

        $business = $this->umkmOrg([
            'district' => 'Coblong',
            'contact_phone' => '081234567890',
            'logo_path' => '/storage/lama.png',
            'production_capacity' => '100 pcs',
            'founded_year' => 2020,
        ]);

        $this->actingAs($business->user)->post('/app/profil', $this->umkmPayload([
            'category' => 'Fashion', 'city' => 'Jakarta',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('Fashion', $business->fresh()->category->name);
        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'name' => 'Keripik Maju Jaya',
            'address' => 'Jl. Asia Afrika 10',
            'city' => 'Jakarta',
            'district' => 'Coblong',
            'contact_phone' => null,
            'logo_path' => null,
            'production_capacity' => null,
            'founded_year' => null,
        ]);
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

    public function test_publishing_reports_all_missing_fields_and_ignores_archived_products(): void
    {
        $business = $this->umkmOrg(['description' => str_repeat('é', 19)], published: false);
        $this->product($business, ['archived_at' => now()]);

        $this->actingAs($business->user)->inertiaAction()->post('/app/profil/publikasi', ['published' => true])
            ->assertSessionHas('actionError', 'Profil belum lengkap: deskripsi, minimal satu produk aktif.');

        $this->assertNull($business->fresh()->published_at);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'organization.publish']);
    }

    public function test_mitra_can_publish_without_products_and_unpublish_incomplete_profile(): void
    {
        $profile = $this->mitraOrg(['description' => str_repeat('é', 20)], published: false);
        $staff = User::factory()->pemda()->create();
        $this->actingAs($profile->user)->post('/app/profil/publikasi', ['published' => true])
            ->assertSessionHas('result', ['status' => 'published']);

        $publishedAt = $profile->fresh()->published_at;
        $this->assertNotNull($publishedAt);

        $this->post('/app/profil/publikasi', ['published' => true])->assertSessionHasNoErrors();
        $this->assertTrue($profile->fresh()->published_at->equalTo($publishedAt));

        $profile->update(['description' => '']);
        $this->post('/app/profil/publikasi', ['published' => false])
            ->assertSessionHas('result', ['status' => 'draft']);
        $this->assertNull($profile->fresh()->published_at);
        $this->assertSame(1, $staff->unreadNotifications()->count());
        $this->assertSame('org_published', $staff->unreadNotifications()->firstOrFail()->data['kind']);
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
            ->post('/app/profil', $this->umkmPayload([
                'name' => $business->name,
                'category' => 'Kategori Baru Ditolak',
                'address' => $business->address,
                'performance' => ['showStats' => false],
            ]))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseMissing('business_categories', ['name' => 'Kategori Baru Ditolak']);
        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'business_category_id' => $business->business_category_id,
            'description' => $business->description,
            'public_performance_config' => null,
        ]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'organization.update', 'auditable_id' => $business->id]);
    }

    #[TestWith([[], false, false, false])]
    #[TestWith([['performance' => null], false, false, false])]
    #[TestWith([['performance' => 'invalid'], false, false, false])]
    #[TestWith([['performance' => []], true, true, true])]
    #[TestWith([['performance' => ['showStats' => null]], true, true, true])]
    #[TestWith([['performance' => ['showSales' => false]], true, false, true])]
    #[TestWith([['performance' => ['showStats' => '0', 'showSales' => '1', 'showProducts' => '0']], false, true, false])]
    public function test_performance_payload_preserves_or_defaults_visibility_flags(array $input, bool $stats, bool $sales, bool $products): void
    {
        $business = $this->umkmOrg(['public_performance_config' => [
            'show_performance_stats' => false,
            'show_sales_volume' => false,
            'show_active_products' => false,
        ]]);

        $org = app(OrgService::class)->upsertProfile($business->user, $this->umkmPayload([
            'name' => $business->name, 'address' => $business->address, ...$input,
        ]));

        $this->assertTrue($business->is($org));
        $expected = [
            'show_performance_stats' => $stats,
            'show_sales_volume' => $sales,
            'show_active_products' => $products,
        ];
        $actual = $business->fresh()->public_performance_config;
        // MySQL dapat mengubah urutan key objek JSON saat disimpan.
        ksort($expected);
        ksort($actual);
        $this->assertSame($expected, $actual);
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
