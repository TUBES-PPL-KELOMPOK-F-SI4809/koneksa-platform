<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPerformancePrivacyTest extends TestCase
{
    use RefreshDatabase;

    private User $umkmUser;

    private Business $business;

    private User $mitraUser;

    protected function setUp(): void
    {
        parent::setUp();

        $category = BusinessCategory::create([
            'name' => 'Kuliner',
            'slug' => 'kuliner',
            'description' => 'Makanan dan minuman',
        ]);

        $this->umkmUser = User::factory()->create([
            'role' => 'umkm',
            'account_status' => 'enabled',
        ]);

        $this->business = Business::create([
            'user_id' => $this->umkmUser->id,
            'business_category_id' => $category->id,
            'name' => 'Kopi Sejahtera',
            'description' => 'Kedai kopi nikmat',
            'address' => 'Jl. Braga No. 10',
            'district' => 'Sumur Bandung',
            'subdistrict' => 'Braga',
            'contact_phone' => '081234567890',
            'published_at' => now(),
            'public_performance_config' => [
                'show_performance_stats' => true,
                'show_sales_volume' => true,
                'show_active_products' => true,
            ],
        ]);

        $product = Product::create([
            'business_id' => $this->business->id,
            'name' => 'Kopi Arabika',
            'unit' => 'cup',
            'status' => 'active',
        ]);

        ProductVariant::create([
            'product_id' => $product->id,
            'variant_key' => 'default',
            'variant_name' => 'Regular',
            'selling_price' => 25000,
            'stock_quantity' => 50,
            'low_stock_threshold' => 5,
        ]);

        Sale::create([
            'business_id' => $this->business->id,
            'invoice_number' => 'INV-TEST-001',
            'sold_at' => now(),
            'total_amount' => 50000,
            'payment_method' => 'cash',
            'status' => 'recorded',
        ]);

        $this->mitraUser = User::factory()->create([
            'role' => 'mitra',
            'account_status' => 'enabled',
        ]);
    }

    public function test_umkm_can_update_performance_visibility_config(): void
    {
        $response = $this->actingAs($this->umkmUser)->put(route('business-profile.update'), [
            'name' => 'Kopi Sejahtera',
            'business_category_id' => $this->business->business_category_id,
            'address' => 'Jl. Braga No. 10',
            'public_performance_config' => [
                'show_performance_stats' => false,
                'show_sales_volume' => false,
                'show_active_products' => false,
            ],
            'is_published' => true,
        ]);

        $response->assertRedirect(route('business-profile.edit'));

        $this->business->refresh();
        $this->assertFalse($this->business->public_performance_config['show_performance_stats']);
        $this->assertFalse($this->business->public_performance_config['show_sales_volume']);
    }

    public function test_mitra_sees_performance_metrics_when_permitted_by_umkm(): void
    {
        $response = $this->actingAs($this->mitraUser)
            ->getJson(route('public.businesses.show', $this->business));

        $response->assertOk();
        $response->assertJson([
            'business' => [
                'performance' => [
                    'is_visible' => true,
                    'active_products_count' => 1,
                    'total_variants_count' => 1,
                    'completed_sales_count' => 1,
                ],
            ],
        ]);
    }

    public function test_performance_metrics_are_masked_when_permission_is_disabled(): void
    {
        $this->business->update([
            'public_performance_config' => [
                'show_performance_stats' => false,
                'show_sales_volume' => false,
                'show_active_products' => false,
            ],
        ]);

        $response = $this->actingAs($this->mitraUser)
            ->getJson(route('public.businesses.show', $this->business));

        $response->assertOk();
        $response->assertJson([
            'business' => [
                'performance' => [
                    'is_visible' => false,
                    'active_products_count' => null,
                    'total_variants_count' => null,
                    'completed_sales_count' => null,
                ],
            ],
        ]);
    }

    public function test_guest_cannot_see_masked_sales_when_sales_volume_permission_is_off(): void
    {
        $this->business->update([
            'public_performance_config' => [
                'show_performance_stats' => true,
                'show_sales_volume' => false,
                'show_active_products' => true,
            ],
        ]);

        $response = $this->getJson(route('public.businesses.show', $this->business));

        $response->assertOk();
        $response->assertJson([
            'business' => [
                'performance' => [
                    'is_visible' => true,
                    'active_products_count' => 1,
                    'completed_sales_count' => null,
                ],
            ],
        ]);
    }
}
