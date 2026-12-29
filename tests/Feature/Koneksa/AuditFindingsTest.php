<?php

namespace Tests\Feature\Koneksa;

use App\Models\BusinessNeed;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Inventory\RestockService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

/** Regression coverage for the manual-readiness audit (FR-04/05/06/23). */
class AuditFindingsTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    public function test_invalid_product_image_is_rejected(): void
    {
        $business = $this->umkmOrg();

        $this->actingAs($business->user)->post('/app/produk', [
            'name' => 'Audit URL Produk', 'priceIdr' => 10000, 'imageUrl' => 'https://qaq',
        ])->assertSessionHasErrors('imageUrl');
    }

    public function test_archived_product_is_not_modified(): void
    {
        $business = $this->umkmOrg();
        $product = $this->product($business, ['archived_at' => now()]);

        $this->actingAs($business->user)->put('/app/produk/'.$product->id, [
            'name' => 'Nama Berubah Saat Arsip', 'priceIdr' => 777,
        ])->assertSessionHasErrors('product');

        $this->assertSame($product->name, $product->fresh()->name);
    }

    public function test_inventory_history_has_the_fields_consumed_by_the_ui(): void
    {
        $business = $this->umkmOrg();
        $product = $this->product($business);
        app(RestockService::class)->restock($product->variants()->firstOrFail(), $business->user, 2, 'Audit riwayat');

        $this->actingAs($business->user)->get('/umkm/inventory')->assertInertia(fn (Assert $page) => $page
            ->where('movements.data.0.product_variant.product.name', $product->name)
            ->where('movements.data.0.type', 'restock')
            ->where('movements.data.0.quantity_delta', 2));
    }

    public function test_search_array_input_returns_validation_error_instead_of_server_error(): void
    {
        $this->getJson('/umkm?q%5B%5D=kopi')->assertUnprocessable();
    }

    public function test_failed_need_audit_rolls_back_creation(): void
    {
        $business = $this->umkmOrg();
        Exceptions::fake([RuntimeException::class]);
        $this->mock(AuditLogService::class)->shouldReceive('log')->once()
            ->andThrow(new RuntimeException('Simulated audit failure'));

        $this->actingAs($business->user)->post('/app/kebutuhan', [
            'type' => 'distribusi', 'title' => 'Audit kebutuhan atomik',
            'description' => 'Mencari distributor untuk memeriksa kegagalan audit.',
        ])->assertStatus(500);

        $this->assertDatabaseMissing('business_needs', ['title' => 'Audit kebutuhan atomik']);
    }

    public function test_failed_need_status_audit_rolls_back_the_status(): void
    {
        $business = $this->umkmOrg();
        $need = $this->need($business);
        Exceptions::fake([RuntimeException::class]);
        $this->mock(AuditLogService::class)->shouldReceive('log')->once()
            ->andThrow(new RuntimeException('Simulated audit failure'));

        $this->actingAs($business->user)->post('/app/kebutuhan/'.$need->id.'/status', ['status' => 'closed'])
            ->assertStatus(500);

        $this->assertSame(BusinessNeed::STATUS_OPEN, $need->fresh()->status);
    }

    #[TestWith(['priceIdr', ''])]
    #[TestWith(['priceIdr', 'abc'])]
    #[TestWith(['priceIdr', '-15000'])]
    #[TestWith(['priceIdr', '15.000'])]
    #[TestWith(['priceIdr', '1e3'])]
    #[TestWith(['minOrderQty', '-5'])]
    #[TestWith(['leadTimeDays', '-2'])]
    #[TestWith(['wholesalePriceIdr', '20000'])]
    public function test_invalid_product_numbers_do_not_create_products(string $field, string $value): void
    {
        $business = $this->umkmOrg();
        $this->actingAs($business->user)->post('/app/produk', [
            'name' => 'Input Produk Invalid', 'priceIdr' => '15000', $field => $value,
        ])->assertSessionHasErrors($field);
        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('product_variants', 0);
    }

    #[TestWith(['http://example.com/photo.png'])]
    #[TestWith(['https://user:pass@example.com/photo.png'])]
    #[TestWith(['/storage/../photo.png'])]
    #[TestWith(['/storage/uploads/photo.svg'])]
    public function test_unsafe_image_paths_cannot_update_product(string $image): void
    {
        $business = $this->umkmOrg();
        $product = $this->product($business);
        $this->actingAs($business->user)->put('/app/produk/'.$product->id, [
            'name' => 'Tidak Tersimpan', 'priceIdr' => 10000, 'imageUrl' => $image,
        ])->assertSessionHasErrors('imageUrl');
        $this->assertSame($product->name, $product->fresh()->name);
    }

    #[TestWith(['https://cdn.example.com/signed?id=123'])]
    #[TestWith(['/storage/uploads/photo.webp'])]
    public function test_valid_images_and_zero_price_remain_supported(string $image): void
    {
        $business = $this->umkmOrg();
        $this->actingAs($business->user)->post('/app/produk', [
            'name' => 'Produk Contoh Gratis', 'priceIdr' => '0', 'imageUrl' => $image, 'leadTimeDays' => '0',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('products', ['image_path' => $image, 'lead_time_days' => 0]);
        $this->assertDatabaseHas('product_variants', ['selling_price' => 0, 'stock_quantity' => 0]);
    }

    #[TestWith(['q%5B%5D=kopi', 'q'])]
    #[TestWith(['category%5B%5D=kopi', 'category'])]
    #[TestWith(['city%5B%5D=kopi', 'city'])]
    #[TestWith(['verified=yes', 'verified'])]
    #[TestWith(['needType=invalid', 'needType'])]
    #[TestWith(['page=-1', 'page'])]
    #[TestWith(['page=1.5', 'page'])]
    public function test_public_and_mitra_search_reject_malformed_filters(string $query, string $field): void
    {
        $this->getJson('/umkm?'.$query)->assertUnprocessable()->assertJsonValidationErrors($field);
        $partner = $this->mitraOrg();
        $this->actingAs($partner->user)->getJson('/app/cari?'.$query)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_failed_need_edit_audit_preserves_old_data(): void
    {
        $business = $this->umkmOrg();
        $need = $this->need($business);
        Exceptions::fake([RuntimeException::class]);
        $this->mock(AuditLogService::class)->shouldReceive('log')->once()
            ->andThrow(new RuntimeException('Simulated audit failure'));
        $this->actingAs($business->user)->put('/app/kebutuhan/'.$need->id, [
            'type' => 'reseller', 'title' => 'Judul Perubahan Gagal', 'description' => 'Deskripsi kebutuhan yang gagal disimpan.',
        ])->assertStatus(500);
        $this->assertSame($need->title, $need->fresh()->title);
        $this->assertSame($need->cooperation_type_id, $need->fresh()->cooperation_type_id);
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_catalog_threshold_edits_preserve_ids_balances_and_ledger(): void
    {
        $business = $this->umkmOrg();
        $product = $this->product($business);
        $variant = $product->variants()->firstOrFail();
        $this->actingAs($business->user)->put('/app/produk/'.$product->id, [
            'name' => $product->name, 'priceIdr' => 15000,
            'variants' => [
                ['variant_key' => 'default', 'selling_price' => '15000.00', 'low_stock_threshold' => '15'],
                ['variant_key' => 'besar', 'selling_price' => '20000.50', 'low_stock_threshold' => '5', 'size' => 'L'],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('product_variants', ['id' => $variant->id, 'stock_quantity' => 10, 'low_stock_threshold' => 15]);
        $this->assertDatabaseHas('product_variants', ['product_id' => $product->id, 'variant_key' => 'besar', 'stock_quantity' => 0]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->get('/app/produk')->assertInertia(fn (Assert $page) => $page
            ->where('queries', fn ($queries) => $queries['product.list'][0]['variants'][0]['stock_status'] === 'low'
                && $queries['product.list'][0]['variants'][1]['stock_status'] === 'out'));
        $this->get('/umkm/'.$business->slug)->assertInertia(fn (Assert $page) => $page
            ->missing('org.products.0.variants'));
    }

    #[TestWith([['variant_key' => 'renamed', 'selling_price' => 15000, 'low_stock_threshold' => 5], 'variants'])]
    #[TestWith([['variant_key' => 'default', 'selling_price' => 15000, 'low_stock_threshold' => -1], 'variants.0.low_stock_threshold'])]
    #[TestWith([['variant_key' => 'default', 'selling_price' => 15000, 'low_stock_threshold' => 2147483648], 'variants.0.low_stock_threshold'])]
    #[TestWith([['variant_key' => 'default', 'selling_price' => 1, 'low_stock_threshold' => 5], 'variants.0.selling_price'])]
    public function test_invalid_variant_changes_roll_back_product(array $variant, string $field): void
    {
        $business = $this->umkmOrg();
        $product = $this->product($business);
        $this->actingAs($business->user)->put('/app/produk/'.$product->id, [
            'name' => 'Tidak Tersimpan', 'priceIdr' => 15000, 'variants' => [$variant],
        ])->assertSessionHasErrors($field);
        $this->assertSame($product->name, $product->fresh()->name);
        $this->assertDatabaseHas('product_variants', ['product_id' => $product->id, 'variant_key' => 'default', 'stock_quantity' => 10, 'low_stock_threshold' => 2]);
    }

    public function test_low_stock_count_is_global_and_excludes_foreign_and_archived_variants(): void
    {
        $business = $this->umkmOrg();
        for ($i = 0; $i < 13; $i++) {
            $this->product($business)->variants()->update(['stock_quantity' => 0]);
        }
        $this->product($business, ['archived_at' => now()])->variants()->update(['stock_quantity' => 0]);
        $this->product($this->umkmOrg())->variants()->update(['stock_quantity' => 0]);
        $this->actingAs($business->user)->get('/umkm/inventory?stock_page=2')->assertInertia(fn (Assert $page) => $page
            ->where('lowStockCount', 13)->where('variants.total', 13)->has('variants.data', 1));
    }

    public function test_publication_saves_current_profile_and_status_together(): void
    {
        $business = $this->umkmOrg(published: false);
        $this->product($business);
        $description = 'Seluruh perubahan terbaru disimpan bersama publikasi.';
        $this->actingAs($business->user)->post('/app/profil', [
            'name' => $business->name, 'category' => $business->category->name,
            'city' => 'Bandung', 'description' => $description, 'published' => true,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNotNull($business->fresh()->published_at);
        $this->assertSame($description, $business->fresh()->description);
        $this->assertDatabaseHas('audit_logs', ['action' => 'organization.publish', 'auditable_id' => $business->id]);
    }

    public function test_failed_publication_does_not_partially_save_profile(): void
    {
        $business = $this->umkmOrg(published: false);
        $this->actingAs($business->user)->post('/app/profil', [
            'name' => 'Nama Jangan Tersimpan', 'category' => $business->category->name,
            'city' => 'Bandung', 'description' => $business->description, 'published' => true,
        ])->assertUnprocessable();
        $this->assertSame($business->name, $business->fresh()->name);
        $this->assertNull($business->fresh()->published_at);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_need_validation_and_foreign_edit_preserve_original(): void
    {
        $business = $this->umkmOrg();
        $need = $this->need($business);
        $this->actingAs($business->user)->post('/app/kebutuhan', [
            'type' => 'invalid', 'title' => 'abc', 'description' => 'short', 'deadline' => '2026-02-30',
        ])->assertSessionHasErrors(['type', 'title', 'description', 'deadline']);
        $other = $this->umkmOrg();
        $this->actingAs($other->user)->put('/app/kebutuhan/'.$need->id, [
            'type' => 'distribusi', 'title' => 'Judul Kebutuhan Asing', 'description' => 'Deskripsi kebutuhan yang tidak dimiliki.',
        ])->assertNotFound();
        $this->assertSame($need->title, $need->fresh()->title);
    }

    public function test_need_type_filter_includes_only_published_active_owners_with_open_matching_needs(): void
    {
        $matching = $this->umkmOrg(['name' => 'Audit Cocok']);
        $need = $this->need($matching);
        $this->need($this->umkmOrg(['name' => 'Audit Ditutup']), attrs: ['status' => 'closed']);
        $this->need($this->umkmOrg(['name' => 'Audit Draf'], published: false));
        $this->need($this->umkmOrg(['name' => 'Audit Nonaktif'], user: User::factory()->umkm()->disabled()->create()));
        $deleted = User::factory()->umkm()->create();
        $this->need($this->umkmOrg(['name' => 'Audit Dihapus'], user: $deleted));
        $deleted->delete();
        $this->need($this->umkmOrg(['name' => 'Audit Tipe Lain']), 'reseller');

        $this->get('/umkm?needType=distribusi')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('result.total', 1)->where('result.items.0.name', 'Audit Cocok')
            ->missing('result.items.0.contactPhone')->missing('result.items.0.address'));
        $partner = $this->mitraOrg();
        $this->actingAs($partner->user)->get('/app/cari?needType=distribusi')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('result.total', 1)->where('result.items.0.name', 'Audit Cocok'));
        $this->actingAs($matching->user)->post('/app/kebutuhan/'.$need->id.'/status', ['status' => 'closed'])
            ->assertSessionHasNoErrors();
        $this->get('/umkm?needType=distribusi')->assertOk()->assertInertia(fn (Assert $page) => $page->where('result.total', 0));
    }

    public function test_threshold_edit_preserves_decimal_price_and_existing_archived_variant(): void
    {
        $business = $this->umkmOrg();
        $product = $this->product($business);
        $variant = $product->variants()->firstOrFail();
        $variant->update(['selling_price' => '15000.25']);
        $archived = $product->variants()->create([
            'variant_key' => 'lama', 'selling_price' => '10.50', 'stock_quantity' => 7,
            'low_stock_threshold' => 1, 'archived_at' => now(),
        ]);
        $this->actingAs($business->user)->put('/app/produk/'.$product->id, [
            'name' => $product->name, 'priceIdr' => '15000.25', 'variants' => [
                ['variant_key' => 'default', 'selling_price' => '15000.25', 'low_stock_threshold' => 3],
                ['variant_key' => 'lama', 'selling_price' => '10.50', 'low_stock_threshold' => 1],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('15000.25', $variant->fresh()->selling_price);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertSame(7, $archived->fresh()->stock_quantity);
        $this->assertNotNull($archived->fresh()->archived_at);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_archive_is_idempotent_and_restoring_allows_edits_again(): void
    {
        $business = $this->umkmOrg();
        $product = $this->product($business);
        $this->actingAs($business->user)->post('/app/produk/'.$product->id.'/arsip', ['archived' => true])
            ->assertSessionHasNoErrors()->assertRedirect();
        $timestamp = $product->fresh()->archived_at->toIso8601String();
        $this->travel(1)->minutes();
        $this->post('/app/produk/'.$product->id.'/arsip', ['archived' => true])->assertSessionHasNoErrors();
        $this->assertSame($timestamp, $product->fresh()->archived_at->toIso8601String());
        $this->post('/app/produk/'.$product->id.'/arsip', ['archived' => false])->assertSessionHasNoErrors();
        $this->put('/app/produk/'.$product->id, ['name' => 'Produk Pulih', 'priceIdr' => 16000])
            ->assertSessionHasNoErrors();
        $this->assertSame('Produk Pulih', $product->fresh()->name);
        $this->assertNull($product->fresh()->archived_at);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_search_for_zero_is_not_treated_as_an_empty_filter(): void
    {
        $this->umkmOrg(['name' => 'Kopi 0']);
        $this->umkmOrg(['name' => 'Kopi Lain']);
        $this->get('/umkm?q=0')->assertInertia(fn (Assert $page) => $page
            ->where('result.total', 1)->where('result.items.0.name', 'Kopi 0'));
    }

    public function test_database_refuses_a_second_profile_for_the_same_owner(): void
    {
        $business = $this->umkmOrg();
        $duplicate = $business->replicate();
        $duplicate->slug = 'second-profile-unique-slug';
        try {
            $duplicate->save();
            $this->fail('A second business for the same owner must fail.');
        } catch (QueryException $exception) {
            $this->assertSame('23000', (string) $exception->getCode());
        }
        $this->assertDatabaseCount('businesses', 1);
    }

    public function test_past_deadline_is_stored_without_inventing_an_expiry_rule(): void
    {
        $business = $this->umkmOrg();
        $this->actingAs($business->user)->post('/app/kebutuhan', [
            'type' => 'distribusi', 'title' => 'Kebutuhan Tanggal Lampau',
            'description' => 'Tetap mengikuti kontrak tanggal opsional tanpa auto-close.', 'deadline' => '2000-01-01',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $need = $business->needs()->firstOrFail();
        $this->assertSame('2000-01-01', $need->deadline->toDateString());
        $this->assertSame('open', $need->status);
    }
}
