<?php

namespace Tests\Feature\Support;

use App\Models\CooperationType;
use App\Support\Org;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

class OrgTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    #[TestWith(['Bandung', 'Cimahi', 'Bandung'])]
    #[TestWith([null, 'Cimahi', 'Cimahi'])]
    #[TestWith([null, null, '-'])]
    #[TestWith(['', 'Cimahi', ''])]
    public function test_umkm_public_columns_preserve_city_fallbacks_and_exclude_private_fields(?string $city, ?string $district, string $expectedCity): void
    {
        $business = $this->umkmOrg([
            'city' => $city,
            'district' => $district,
            'description' => null,
            'logo_path' => '/storage/usaha.png',
            'production_capacity' => '500 pcs per hari',
            'founded_year' => 2020,
            'verified_at' => '2026-12-01 10:00:00',
            'contact_phone' => '081234567890',
        ]);

        $this->assertSame([
            'id' => 'u'.$business->id,
            'type' => 'umkm',
            'name' => $business->name,
            'slug' => $business->slug,
            'category' => 'Makanan & Minuman',
            'city' => $expectedCity,
            'description' => '',
            'logoUrl' => '/storage/usaha.png',
            'partnerKind' => null,
            'supportTypes' => [],
            'supportOffered' => null,
            'productionCapacity' => '500 pcs per hari',
            'foundedYear' => 2020,
            'verifiedAt' => '2026-12-01T10:00:00+00:00',
        ], Org::publicColumns($business));
    }

    #[TestWith(['Jakarta', 'Jakarta'])]
    #[TestWith([null, '-'])]
    #[TestWith(['', ''])]
    public function test_partner_public_columns_preserve_support_types_and_exclude_private_fields(?string $city, string $expectedCity): void
    {
        $partner = $this->mitraOrg([
            'city' => $city,
            'industry' => null,
            'description' => null,
            'support_offered' => 'Distribusi nasional',
            'contact_phone' => '081234567890',
            'address' => 'Alamat privat mitra',
        ]);
        $partner->cooperationTypes()->sync([CooperationType::idForSlug('distribusi')]);

        $this->assertSame([
            'id' => 'm'.$partner->id,
            'type' => 'mitra',
            'name' => $partner->organization_name,
            'slug' => $partner->slug,
            'category' => 'Lainnya',
            'city' => $expectedCity,
            'description' => '',
            'logoUrl' => null,
            'partnerKind' => 'distributor',
            'supportTypes' => ['distribusi'],
            'supportOffered' => 'Distribusi nasional',
            'productionCapacity' => null,
            'foundedYear' => null,
            'verifiedAt' => null,
        ], Org::publicColumns($partner));
    }
}
