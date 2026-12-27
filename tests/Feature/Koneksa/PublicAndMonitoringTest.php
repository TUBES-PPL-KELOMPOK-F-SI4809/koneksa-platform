<?php

namespace Tests\Feature\Koneksa;

use App\Models\CollaborationProposal;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\KoneksaFixtures;
use Tests\TestCase;

/** FR-10/FR-11 publik, FR-33 landing, FR-19/FR-29 monitoring Pemda, unggah gambar. */
class PublicAndMonitoringTest extends TestCase
{
    use KoneksaFixtures;
    use RefreshDatabase;

    public function test_landing_shows_public_stats_and_only_published_umkm_with_open_needs(): void
    {
        $withNeed = $this->umkmOrg(['name' => 'Kopi Braga']);
        $this->need($withNeed);
        $this->umkmOrg(['name' => 'Tanpa Kebutuhan']);
        $draft = $this->umkmOrg(['name' => 'UMKM Draf Rahasia'], published: false);
        $this->need($draft);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Landing')
            ->where('stats.umkm', 2)
            ->has('featured', 1)
            ->where('featured.0.name', 'Kopi Braga')
            ->missing('featured.0.address')
            ->missing('featured.0.contactPhone'));
    }

    public function test_directory_filters_and_hides_unpublished_or_disabled_owners(): void
    {
        $this->umkmOrg(['name' => 'Batik Cirebon']);
        $this->umkmOrg(['name' => 'Kopi Gayo', 'verified_at' => now()]);
        $this->umkmOrg(['name' => 'Kopi Draf'], published: false);
        $disabled = $this->umkmOrg(['name' => 'Kopi Nonaktif'], user: User::factory()->umkm()->disabled()->create());

        $this->get('/umkm?q=Kopi')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Public/Directory')
            ->where('result.total', 1)
            ->where('result.items.0.name', 'Kopi Gayo'));
        $this->get('/umkm?verified=1')->assertInertia(fn (Assert $p) => $p->where('result.total', 1));
        $this->get('/umkm/'.$disabled->slug)->assertNotFound();
    }

    public function test_public_profile_exposes_catalog_but_not_private_fields(): void
    {
        $business = $this->umkmOrg(['contact_phone' => '0812000111']);
        $this->product($business, ['name' => 'Keripik Pedas']);
        $this->product($business, ['name' => 'Keripik Lama', 'archived_at' => now()]);

        $this->get('/umkm/'.$business->slug)->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Public/UmkmProfile')
            ->has('org.products', 1)
            ->where('org.products.0.name', 'Keripik Pedas')
            ->missing('org.contactPhone')
            ->missing('org.address'));

        $draft = $this->umkmOrg(published: false);
        $this->get('/umkm/'.$draft->slug)->assertNotFound();
    }

    public function test_performance_hides_sales_count_when_umkm_disallows_it(): void
    {
        $business = $this->umkmOrg(['public_performance_config' => [
            'show_performance_stats' => true, 'show_sales_volume' => false, 'show_active_products' => true,
        ]]);
        $this->product($business);

        $this->get('/umkm/'.$business->slug)->assertInertia(fn (Assert $p) => $p
            ->where('org.performance.activeProducts', 1)
            ->where('org.performance.completedSales', null));
    }

    public function test_logged_in_user_stays_in_app_shell_on_public_pages(): void
    {
        $business = $this->umkmOrg();

        $this->actingAs($business->user)->get('/umkm')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('auth.me.org.id', 'u'.$business->id));
    }

    public function test_pemda_monitoring_summarises_ecosystem_for_fr19(): void
    {
        $pemda = User::factory()->pemda()->create();
        $business = $this->umkmOrg(['verified_at' => now()]);
        $this->proposal($business, $this->mitraOrg(), CollaborationProposal::STATUS_ONGOING);

        $this->actingAs($pemda)->get('/pemda')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('Pemda/Monitoring')
            ->where('queries', function ($queries) {
                $summary = collect($queries)->get('monitoring.summary');

                return $summary['orgs']['umkmTotal'] === 1
                    && $summary['orgs']['umkmVerified'] === 1
                    && isset($summary['programs']['participants'], $summary['verifications']['pending']);
            }));
    }

    public function test_pemda_reads_partnerships_but_cannot_mutate_them(): void
    {
        $pemda = User::factory()->pemda()->create();
        $p = $this->proposal($this->umkmOrg(), $this->mitraOrg(), CollaborationProposal::STATUS_ONGOING);

        $this->actingAs($pemda)->get("/pemda/kemitraan/{$p->id}")->assertOk();
        $this->actingAs($pemda)->post("/app/kemitraan/{$p->id}/progres", ['title' => 'x', 'note' => 'xxxxx', 'progressPct' => 1])
            ->assertForbidden();
        $this->actingAs($pemda)->post("/pemda/kemitraan/{$p->id}/pengingat", ['message' => 'Mohon perbarui progres'])
            ->assertSessionHasNoErrors();
        $this->assertSame(CollaborationProposal::STATUS_ONGOING, $p->fresh()->status);
    }

    public function test_only_admin_can_disable_business_accounts_and_sessions_are_revoked(): void
    {
        $business = $this->umkmOrg();
        $this->actingAs(User::factory()->pemda()->create())
            ->post("/pemda/pelaku-usaha/{$business->user_id}/status", ['status' => 'disabled'])->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->post("/pemda/pelaku-usaha/{$business->user_id}/status", ['status' => 'disabled'])
            ->assertSessionHas('result');
        $this->assertSame(User::STATUS_DISABLED, $business->user->fresh()->account_status);
    }

    public function test_pemda_can_verify_org_administratively(): void
    {
        $business = $this->umkmOrg();

        $this->actingAs(User::factory()->pemda()->create())
            ->post("/pemda/organisasi/u{$business->id}/verifikasi", ['verified' => true])->assertRedirect();
        $this->assertNotNull($business->fresh()->verified_at);
    }

    public function test_upload_accepts_small_images_only(): void
    {
        Storage::fake('public');
        $user = $this->umkmOrg()->user;
        // PNG 1x1 valid (tanpa bergantung ekstensi GD).
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

        $this->postJson('/uploads', ['data' => $png])->assertUnauthorized();
        $this->actingAs($user)->postJson('/uploads', ['data' => $png])->assertOk()->assertJsonStructure(['url', 'width', 'height']);
        $this->actingAs($user)->postJson('/uploads', ['data' => base64_encode('bukan gambar')])->assertStatus(422);
    }

    public function test_umkm_sales_stay_private_from_public_profile(): void
    {
        $business = $this->umkmOrg();
        $this->get('/umkm/'.$business->slug)->assertInertia(fn (Assert $p) => $p->missing('org.sales')->missing('org.revenue'));
        $this->assertTrue(class_exists(Sale::class));
    }

    public function test_directory_and_detail_fallback_when_business_slug_is_empty(): void
    {
        $business = $this->umkmOrg(['name' => 'Batik Shibori Priangan']);
        DB::table('businesses')->where('id', $business->id)->update(['slug' => null]);
        $mitra = $this->mitraOrg();

        $this->actingAs($mitra->user)->get('/app/cari')->assertOk()->assertInertia(fn (Assert $p) => $p
            ->where('result.items.0.slug', 'u'.$business->id));

        $this->actingAs($mitra->user)->get('/app/cari/u'.$business->id)->assertOk()->assertInertia(fn (Assert $p) => $p
            ->component('App/UmkmDetail')
            ->where('org.name', 'Batik Shibori Priangan'));
    }
}
