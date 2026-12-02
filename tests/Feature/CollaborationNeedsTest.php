<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CollaborationNeedsTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['distribusi', 'Mencari DISTRIBUTOR wilayah Bandung'])]
    #[TestWith(['distribusi', 'Dukungan distribusi ke toko'])]
    #[TestWith(['modal', 'Tambahan modal mesin'])]
    #[TestWith(['modal', 'Pendanaan pengembangan usaha'])]
    #[TestWith(['produksi', 'Mitra PRODUKSI kemasan'])]
    #[TestWith(['pasar', 'Perluasan pasar ekspor'])]
    #[TestWith(['pasar', 'Pendampingan pemasaran digital'])]
    public function test_mitra_can_filter_published_needs(string $need, string $description): void
    {
        $business = $this->business(['business_needs' => $description]);
        $this->business(['business_needs' => null]);
        $this->business(['business_needs' => 'Pelatihan pembukuan']);

        $this->actingAs(User::factory()->mitra()->create())
            ->get(route('businesses.index', ['need' => $need]))
            ->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Public/BusinessDirectory')
            ->where('filters.need', $need)
            ->has('businesses.data', 1)
            ->where('businesses.data.0.id', $business->id)
            ->where('businesses.data.0.business_needs', $description)
            ->where('total_count', 1));
    }

    public function test_need_filter_combines_with_name_category_and_publication_constraints(): void
    {
        $business = $this->business(['name' => 'Kopi Pilihan', 'business_needs' => 'Pendanaan mesin']);
        $otherCategory = BusinessCategory::create(['name' => 'Kriya']);
        $this->business(['name' => 'Kopi Kriya', 'business_category_id' => $otherCategory->id]);
        $this->business(['name' => 'Roti']);
        $this->business(['name' => 'Kopi Produksi', 'business_needs' => 'Produksi kemasan']);
        $this->business(['name' => 'Kopi Draft', 'business_needs' => 'Pendanaan', 'published_at' => null]);
        $this->business(['name' => 'Kopi Nonaktif', 'business_needs' => 'Pendanaan'], User::factory()->umkm()->disabled()->create());
        $deletedOwner = User::factory()->umkm()->create();
        $this->business(['name' => 'Kopi Terhapus'], $deletedOwner);
        $deletedOwner->delete();

        $this->getJson(route('direktori.index', [
            'search' => 'Kopi', 'category_id' => $business->business_category_id, 'need' => 'modal',
        ]))->assertOk()->assertJsonCount(1, 'businesses.data')
            ->assertJsonPath('businesses.data.0.id', $business->id)
            ->assertJsonPath('total_count', 1);
    }

    public function test_publication_edits_and_withdrawal_are_reflected_in_filtered_directory(): void
    {
        $owner = User::factory()->umkm()->create();
        $business = $this->business(['published_at' => null], $owner);
        $data = $business->only(['name', 'business_category_id']);
        $url = route('businesses.index', ['need' => 'modal']);

        $this->getJson($url)->assertJsonCount(0, 'businesses.data');
        $this->actingAs($owner)->put(route('business-profile.update'), [
            ...$data, 'business_needs' => 'Pendanaan alat produksi', 'is_published' => true,
        ])->assertRedirect(route('business-profile.edit'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('businesses', ['id' => $business->id, 'business_needs' => 'Pendanaan alat produksi']);
        $this->assertNotNull($business->refresh()->published_at);

        $this->actingAs(User::factory()->mitra()->create())->getJson($url)
            ->assertJsonCount(1, 'businesses.data')->assertJsonPath('businesses.data.0.id', $business->id)
            ->assertJsonMissingPath('businesses.data.0.user_id')
            ->assertJsonMissingPath('businesses.data.0.user')
            ->assertJsonMissingPath('businesses.data.0.sales')
            ->assertJsonMissingPath('businesses.data.0.public_performance_config');

        $this->actingAs($owner)->put(route('business-profile.update'), [...$data, 'business_needs' => 'Perluasan pasar'])
            ->assertSessionHasNoErrors();
        $this->getJson($url)->assertJsonCount(0, 'businesses.data');
        $this->getJson(route('businesses.index', ['need' => 'pasar']))->assertJsonCount(1, 'businesses.data');
        $this->put(route('business-profile.update'), [...$data, 'is_published' => false])
            ->assertSessionHasNoErrors();
        $this->assertNull($business->refresh()->published_at);
        $this->getJson(route('businesses.index', ['need' => 'pasar']))->assertJsonCount(0, 'businesses.data');
    }

    public function test_pagination_preserves_filters_and_clearing_filters_restores_results(): void
    {
        for ($index = 0; $index < 13; $index++) {
            $this->business(['name' => 'Kopi '.$index]);
        }
        $this->business(['name' => 'Teh', 'business_needs' => 'Produksi']);
        $category = BusinessCategory::where('name', 'Kuliner')->firstOrFail();
        $filters = ['need' => 'modal', 'search' => 'Kopi', 'category_id' => $category->id];

        $firstPage = $this->getJson(route('businesses.index', $filters))
            ->assertOk()->assertJsonCount(12, 'businesses.data')->assertJsonPath('total_count', 13);
        parse_str(parse_url($firstPage->json('businesses.next_page_url'), PHP_URL_QUERY), $query);
        $this->assertSame('modal', $query['need']);
        $this->assertSame('Kopi', $query['search']);
        $this->assertSame((string) $category->id, $query['category_id']);
        $this->getJson(route('businesses.index', [...$filters, 'page' => 2]))
            ->assertOk()->assertJsonCount(1, 'businesses.data')->assertJsonPath('total_count', 13);
        $this->getJson(route('businesses.index'))->assertOk()->assertJsonPath('total_count', 14)
            ->assertJsonPath('filters.need', null);
    }

    #[TestWith(['need', 'invalid', 'Pilih kebutuhan distribusi, modal, produksi, atau pasar.'])]
    #[TestWith(['need', ['modal'], 'Pilih kebutuhan distribusi, modal, produksi, atau pasar.'])]
    #[TestWith(['need', "modal' OR 1=1 --", 'Pilih kebutuhan distribusi, modal, produksi, atau pasar.'])]
    #[TestWith(['category_id', ['1'], 'Kategori usaha tidak valid.'])]
    #[TestWith(['category_id', 99999, 'Kategori usaha tidak tersedia.'])]
    #[TestWith(['search', ['Kopi'], 'Pencarian nama usaha harus berupa teks.'])]
    #[TestWith(['page', 0, 'Nomor halaman minimal 1.'])]
    #[TestWith(['page', 'invalid', 'Nomor halaman harus berupa bilangan bulat.'])]
    public function test_invalid_filters_return_422(string $field, mixed $value, string $message): void
    {
        $this->getJson(route('businesses.index', [$field => $value]))
            ->assertUnprocessable()->assertJsonValidationErrors([$field => $message]);
    }

    public function test_overlong_search_is_rejected(): void
    {
        $this->getJson(route('businesses.index', ['search' => str_repeat('a', 151)]))
            ->assertUnprocessable()->assertJsonValidationErrors(['search' => 'Pencarian nama usaha maksimal 150 karakter.']);
    }

    public function test_unmatched_needs_return_empty_and_blank_need_keeps_the_directory_unfiltered(): void
    {
        $this->business();

        $this->getJson(route('businesses.index', ['need' => 'produksi']))
            ->assertOk()->assertJsonCount(0, 'businesses.data')->assertJsonPath('total_count', 0);
        $this->getJson(route('businesses.index', ['need' => '']))
            ->assertOk()->assertJsonCount(1, 'businesses.data')->assertJsonPath('filters.need', null);
    }

    private function business(array $attributes = [], ?User $owner = null): Business
    {
        $owner ??= User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner']);

        return Business::create([
            'user_id' => $owner->id, 'business_category_id' => $category->id,
            'name' => 'Usaha '.$owner->id, 'business_needs' => 'Modal pengembangan',
            'published_at' => now(), ...$attributes,
        ]);
    }
}
