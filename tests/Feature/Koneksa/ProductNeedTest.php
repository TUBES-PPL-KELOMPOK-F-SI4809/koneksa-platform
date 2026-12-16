<?php

namespace Tests\Feature\Koneksa;

use App\Models\BusinessNeed;
use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

/** FR-05 katalog produk, FR-04.2/FR-23 kebutuhan kerja sama, FR-30.2 rekap hasil Pemda. */
class ProductNeedTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    public function test_umkm_creates_and_updates_product_with_default_variant(): void
    {
        $business = $this->umkmOrg();
        $this->actingAs($business->user);

        $this->post('/app/produk', ['name' => 'Keripik Balado', 'priceIdr' => 18000, 'unit' => 'pcs', 'wholesalePriceIdr' => 15000])
            ->assertSessionHasNoErrors();
        $product = Product::where('business_id', $business->id)->firstOrFail();
        $this->assertSame(18000.0, (float) $product->variants()->where('variant_key', 'default')->value('selling_price'));

        $this->put("/app/produk/{$product->id}", ['name' => 'Keripik Balado Pedas', 'priceIdr' => 20000])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Keripik Balado Pedas', $product->fresh()->name);

        $this->post('/app/produk', ['name' => 'Grosir Salah', 'priceIdr' => 1000, 'wholesalePriceIdr' => 2000])
            ->assertSessionHasErrors('wholesalePriceIdr');
        $this->get('/app/produk')->assertOk()->assertInertia(fn (Assert $p) => $p->component('App/Products'));
    }

    public function test_product_ownership_and_role_are_enforced(): void
    {
        $product = $this->product($this->umkmOrg());

        $this->actingAs($this->umkmOrg()->user)->put("/app/produk/{$product->id}", ['name' => 'Bajakan', 'priceIdr' => 1])
            ->assertNotFound();
        $this->actingAs($this->mitraOrg()->user)->post('/app/produk', ['name' => 'Bukan UMKM', 'priceIdr' => 1])
            ->assertForbidden();
    }

    public function test_umkm_manages_collaboration_needs(): void
    {
        $business = $this->umkmOrg();
        $this->actingAs($business->user);

        $this->post('/app/kebutuhan', [
            'type' => 'reseller',
            'title' => 'Mencari reseller luar kota',
            'description' => 'Butuh reseller untuk wilayah Jawa Tengah.',
        ])->assertSessionHasNoErrors();
        $need = BusinessNeed::where('business_id', $business->id)->firstOrFail();
        $this->assertSame('reseller', $need->cooperationType->slug);

        $this->post("/app/kebutuhan/{$need->id}/status", ['status' => 'closed'])->assertSessionHasNoErrors();
        $this->assertSame(BusinessNeed::STATUS_CLOSED, $need->fresh()->status);

        $this->actingAs($this->umkmOrg()->user)->post("/app/kebutuhan/{$need->id}/status", ['status' => 'open'])->assertNotFound();
    }

    public function test_pemda_results_recap_lists_official_partnerships_without_financial_values(): void
    {
        $p = $this->proposal($this->umkmOrg(), $this->mitraOrg(), CollaborationProposal::STATUS_COMPLETED);
        CollaborationResult::create([
            'collaboration_proposal_id' => $p->id,
            'recorded_by' => $p->initiated_by,
            'result_summary' => 'Target distribusi tercapai',
            'activity_realization' => '500 pcs tersalurkan',
            'target_achievement' => 'Penjualan 500 pcs',
            'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
            'declared_value' => 9000000,
            'recorded_at' => now(),
        ]);

        $this->actingAs(User::factory()->pemda()->create())->get('/pemda/partnership-results')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pemda/Partnerships/Results')
                ->where('counts.achieved_results', 1)
                ->where('partnerships.data.0.result.achievement_status', 'achieved')
                ->missing('partnerships.data.0.result.declared_value'));
    }
}
