<?php

namespace Tests\Concerns;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessNeed;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\PartnerProfile;
use App\Models\Product;
use App\Models\User;

/**
 * Data uji untuk alur referensi (organisasi, produk, kebutuhan, proposal/kemitraan).
 */
trait KoneksaFixtures
{
    protected function umkmOrg(array $attrs = [], bool $published = true, ?User $user = null): Business
    {
        $user ??= User::factory()->umkm()->create();
        $category = BusinessCategory::query()->firstOrCreate(['name' => 'Makanan & Minuman']);

        return Business::create([
            'user_id' => $user->id,
            'business_category_id' => $category->id,
            'name' => 'Keripik Nusantara '.$user->id,
            'description' => 'Produsen keripik singkong rumahan dengan bahan lokal pilihan.',
            'city' => 'Bandung',
            'district' => 'Bandung',
            'address' => 'Jl. Merdeka 1',
            'published_at' => $published ? now() : null,
            ...$attrs,
        ]);
    }

    protected function mitraOrg(array $attrs = [], bool $published = true, ?User $user = null): PartnerProfile
    {
        $user ??= User::factory()->mitra()->create();

        return PartnerProfile::create([
            'user_id' => $user->id,
            'organization_name' => 'Distributor Jaya '.$user->id,
            'industry' => 'Lainnya',
            'partner_kind' => 'distributor',
            'city' => 'Jakarta',
            'description' => 'Distributor produk pangan untuk ritel modern di Jabodetabek.',
            'published_at' => $published ? now() : null,
            ...$attrs,
        ]);
    }

    protected function product(Business $business, array $attrs = []): Product
    {
        $product = Product::create([
            'business_id' => $business->id,
            'name' => 'Keripik Original',
            'description' => 'Keripik renyah',
            'unit' => 'pcs',
            ...$attrs,
        ]);
        $product->variants()->create([
            'variant_key' => 'default', 'selling_price' => 15000, 'stock_quantity' => 10, 'low_stock_threshold' => 2,
        ]);

        return $product;
    }

    protected function need(Business $business, string $type = 'distribusi', array $attrs = []): BusinessNeed
    {
        return BusinessNeed::create([
            'business_id' => $business->id,
            'cooperation_type_id' => CooperationType::idForSlug($type),
            'title' => 'Butuh distributor Jabodetabek',
            'description' => 'Mencari mitra distribusi ke ritel modern.',
            'status' => BusinessNeed::STATUS_OPEN,
            ...$attrs,
        ]);
    }

    /** Proposal dari UMKM ke Mitra dalam status tertentu. */
    protected function proposal(Business $business, PartnerProfile $partner, string $status = CollaborationProposal::STATUS_PENDING, array $attrs = []): CollaborationProposal
    {
        return CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $business->user_id,
            'cooperation_type_id' => CooperationType::idForSlug('distribusi'),
            'title' => 'Kerja sama distribusi keripik',
            'description' => 'Kami ingin menyalurkan keripik ke jaringan ritel Anda secara rutin.',
            'status' => $status,
            ...$attrs,
        ]);
    }

    /** Header aksi Inertia agar error domain kembali sebagai flash (perilaku hook useMutation). */
    protected function inertiaAction(): static
    {
        return $this->withHeaders(['X-Inertia' => 'true', 'X-Koneksa-Action' => '1']);
    }
}
