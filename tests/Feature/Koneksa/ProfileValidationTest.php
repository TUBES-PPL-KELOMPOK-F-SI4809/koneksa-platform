<?php

namespace Tests\Feature\Koneksa;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

class ProfileValidationTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    private function payload(Business $business, array $overrides = []): array
    {
        return [
            'name' => $business->name,
            'category' => $business->category->name,
            'city' => 'Bandung',
            'address' => $business->address,
            'description' => 'Profil usaha yang valid untuk pengujian penyimpanan.',
            ...$overrides,
        ];
    }

    #[TestWith(['foundedYear', 2027])]
    #[TestWith(['foundedYear', 1949])]
    #[TestWith(['foundedYear', 2020.5])]
    #[TestWith(['contactPhone', '84723abs'])]
    #[TestWith(['contactPhone', '1234567'])]
    #[TestWith(['contactPhone', '123456789012345678901'])]
    #[TestWith(['contactPhone', '0812+3456789'])]
    #[TestWith(['logoUrl', 'https://qaq'])]
    #[TestWith(['logoUrl', 'https://'])]
    #[TestWith(['logoUrl', 'http://example.com/logo.png'])]
    #[TestWith(['logoUrl', 'https://user:password@example.com/logo.png'])]
    #[TestWith(['logoUrl', '/storage/../private.png'])]
    #[TestWith(['logoUrl', '/storage/logo.svg'])]
    #[TestWith(['logoUrl', 'javascript:alert(1)'])]
    #[TestWith(['category', 'Kategori Tidak Terdaftar'])]
    public function test_invalid_profile_data_is_rejected_without_partial_changes(string $field, mixed $value): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $business = $this->umkmOrg();

        $this->actingAs($business->user)->post('/app/profil', $this->payload($business, [
            'name' => 'Nama Tidak Boleh Tersimpan',
            $field => $value,
        ]))->assertSessionHasErrors($field);

        $this->assertDatabaseHas('businesses', ['id' => $business->id, 'name' => $business->name]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'organization.update']);
        $this->assertDatabaseCount('business_categories', 1);
    }

    #[TestWith([1950, '081234567890', '/storage/uploads/logo.webp'])]
    #[TestWith([2026, '+6281234567890', 'https://cdn.example.com/image?token=signed'])]
    #[TestWith([null, null, null])]
    public function test_valid_profile_boundaries_and_optional_fields_are_saved(?int $year, ?string $phone, ?string $logo): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $business = $this->umkmOrg();

        $this->actingAs($business->user)->post('/app/profil', $this->payload($business, [
            'foundedYear' => $year, 'contactPhone' => $phone, 'logoUrl' => $logo,
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id, 'founded_year' => $year, 'contact_phone' => $phone, 'logo_path' => $logo,
        ]);
    }

    public function test_onboarding_enforces_the_same_validation_and_does_not_create_invalid_profile(): void
    {
        $category = BusinessCategory::create(['name' => 'Kategori Database']);
        $user = User::factory()->umkm()->create();
        $this->travelTo('2026-12-01 10:00:00');

        $this->actingAs($user)->get('/onboarding')->assertInertia(fn (Assert $page) => $page
            ->where('categories', [$category->name])->where('currentYear', 2026));
        $this->post('/onboarding', [
            'name' => 'Usaha Baru', 'category' => $category->name, 'city' => 'Bandung',
            'description' => 'Deskripsi usaha baru dengan data yang tidak valid.',
            'foundedYear' => 2030, 'contactPhone' => '84723abs', 'logoUrl' => 'https://qaq',
        ])->assertSessionHasErrors([
            'foundedYear' => 'Tahun berdiri tidak boleh melebihi tahun berjalan (2026).',
            'contactPhone' => 'Telepon harus berisi 8–20 digit angka, dengan awalan + jika menggunakan kode negara.',
            'logoUrl' => 'Gunakan URL HTTPS dengan domain lengkap atau gambar hasil unggahan (JPEG, PNG, WebP).',
        ]);

        $this->assertDatabaseCount('businesses', 0);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'organization.create']);
    }

    public function test_profile_uses_database_categories_and_preserves_verified_category(): void
    {
        $business = $this->umkmOrg(['verified_at' => now()]);
        BusinessCategory::create(['name' => 'Kuliner & Makanan Minuman']);

        $this->actingAs($business->user)->get('/app/profil')->assertInertia(fn (Assert $page) => $page
            ->where('categories', ['Kuliner & Makanan Minuman', 'Makanan & Minuman'])
            ->where('queries', fn ($queries) => collect($queries)->get('organization.mine')['category'] === 'Makanan & Minuman'
                && collect($queries)->get('organization.mine')['identityLocked'] === true));
        $this->post('/app/profil', $this->payload($business, ['category' => 'Kuliner & Makanan Minuman']))
            ->assertSessionHasErrors('category');

        $this->assertSame('Makanan & Minuman', $business->fresh()->category->name);
    }

    #[TestWith([true, false, true, true])]
    #[TestWith([false, true, false, true])]
    #[TestWith([false, false, false, false])]
    public function test_active_verification_and_historical_identity_lock_are_distinct(bool $active, bool $approved, bool $verified, bool $locked): void
    {
        $business = $this->umkmOrg(['verified_at' => $active ? now() : null]);
        if ($approved) {
            VerificationRequest::create([
                'business_id' => $business->id, 'status' => 'approved', 'submitted_data' => ['nib' => '1234567890123'],
            ]);
        }

        $this->actingAs($business->user)->get('/app/profil')->assertInertia(fn (Assert $page) => $page
            ->where('queries', fn ($queries) => collect($queries)->get('organization.mine')['identityLocked'] === $locked
                && collect($queries)->get('organization.mine')['verifiedAt'] === $business->verified_at?->toIso8601String()));
        $this->assertSame($verified, $business->isVerified());
        $this->assertSame($locked, $business->isIdentityLocked());
    }

    public function test_revoking_active_verification_preserves_the_historical_identity_lock(): void
    {
        $business = $this->umkmOrg(['verified_at' => now()]);
        VerificationRequest::create([
            'business_id' => $business->id, 'status' => 'approved', 'submitted_data' => ['nib' => '1234567890123'],
        ]);

        $this->actingAs(User::factory()->pemda()->create())
            ->post('/pemda/organisasi/u'.$business->id.'/verifikasi', ['verified' => false])->assertRedirect();

        $business->refresh();
        $this->assertFalse($business->isVerified());
        $this->assertTrue($business->isIdentityLocked());
        $this->actingAs($business->user)->post('/app/profil', $this->payload($business, ['name' => 'Perubahan Ditolak']))
            ->assertSessionHasErrors('name');
        $this->assertSame($business->name, $business->fresh()->name);
    }

    public function test_mitra_contact_and_logo_use_the_same_validation_without_changing_umkm_data(): void
    {
        $business = $this->umkmOrg();
        $partner = $this->mitraOrg();

        $this->actingAs($partner->user)->post('/app/profil', [
            'name' => $partner->organization_name, 'category' => $partner->industry, 'partnerKind' => 'distributor',
            'city' => 'Jakarta', 'description' => $partner->description, 'contactPhone' => 'invalid', 'logoUrl' => 'https://qaq',
        ])->assertSessionHasErrors(['contactPhone', 'logoUrl']);

        $this->assertDatabaseHas('businesses', ['id' => $business->id, 'name' => $business->name]);
        $this->assertDatabaseHas('partner_profiles', ['id' => $partner->id, 'contact_phone' => null]);
    }
}
