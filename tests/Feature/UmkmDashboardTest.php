<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Product;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UmkmDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_aggregates_total_revenue_and_sales_count(): void
    {
        [$owner, $business] = $this->setupUmkm();

        Sale::create([
            'business_id' => $business->id,
            'invoice_number' => 'INV-TEST-001',
            'sold_at' => now(),
            'status' => 'recorded',
            'total_amount' => '150000.00',
        ]);

        Sale::create([
            'business_id' => $business->id,
            'invoice_number' => 'INV-TEST-002',
            'sold_at' => now(),
            'status' => 'recorded',
            'total_amount' => '75000.00',
        ]);

        $response = $this->actingAs($owner)->get(route('umkm.dashboard'));

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Umkm/Dashboard')
            ->where('financials.totalRevenue', fn ($val) => (float) $val === 225000.0)
            ->where('financials.totalSalesCount', 2)
            ->has('salesTrend', 7)
        );
    }

    public function test_dashboard_revenue_is_isolated_to_authenticated_business_owner(): void
    {
        [$owner1, $business1] = $this->setupUmkm();
        [$owner2, $business2] = $this->setupUmkm();

        Sale::create([
            'business_id' => $business1->id,
            'invoice_number' => 'INV-OWNER1',
            'sold_at' => now(),
            'status' => 'recorded',
            'total_amount' => '50000.00',
        ]);

        Sale::create([
            'business_id' => $business2->id,
            'invoice_number' => 'INV-OWNER2',
            'sold_at' => now(),
            'status' => 'recorded',
            'total_amount' => '200000.00',
        ]);

        $this->actingAs($owner1)->get(route('umkm.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('financials.totalRevenue', fn ($val) => (float) $val === 50000.0)
                ->where('financials.totalSalesCount', 1)
            );
    }

    public function test_guest_is_redirected_to_login_when_accessing_umkm_dashboard(): void
    {
        $this->get(route('umkm.dashboard'))
            ->assertRedirect(route('login'));
    }

    public static function nonUmkmRoles(): array
    {
        return [
            'mitra' => ['mitra'],
            'pemda' => ['pemda'],
            'admin' => ['admin'],
        ];
    }

    #[DataProvider('nonUmkmRoles')]
    public function test_non_umkm_roles_receive_403_on_umkm_dashboard(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)
            ->get(route('umkm.dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_excludes_non_recorded_sales_from_revenue_and_count(): void
    {
        [$owner, $business] = $this->setupUmkm();

        Sale::create([
            'business_id' => $business->id,
            'invoice_number' => 'INV-REC-001',
            'sold_at' => now(),
            'status' => 'recorded',
            'total_amount' => '120000.00',
        ]);

        Sale::create([
            'business_id' => $business->id,
            'invoice_number' => 'INV-VOID-001',
            'sold_at' => now(),
            'status' => 'void',
            'total_amount' => '999000.00',
        ]);

        Sale::create([
            'business_id' => $business->id,
            'invoice_number' => 'INV-CANCEL-001',
            'sold_at' => now(),
            'status' => 'cancelled',
            'total_amount' => '50000.00',
        ]);

        $this->actingAs($owner)
            ->get(route('umkm.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Umkm/Dashboard')
                ->where('financials.totalRevenue', fn ($val) => (float) $val === 120000.0)
                ->where('financials.totalSalesCount', 1)
            );
    }

    public function test_dashboard_builds_seven_day_sales_trend_and_excludes_older_sales_from_trend(): void
    {
        $this->travelTo('2026-12-16 10:00:00');
        [$owner, $business] = $this->setupUmkm();

        Sale::create([
            'business_id' => $business->id,
            'invoice_number' => 'INV-TODAY-1',
            'sold_at' => '2026-12-16 09:00:00',
            'status' => 'recorded',
            'total_amount' => '50000.00',
        ]);

        Sale::create([
            'business_id' => $business->id,
            'invoice_number' => 'INV-TODAY-2',
            'sold_at' => '2026-12-16 09:30:00',
            'status' => 'recorded',
            'total_amount' => '25000.00',
        ]);

        Sale::create([
            'business_id' => $business->id,
            'invoice_number' => 'INV-DAY0-BOUNDARY',
            'sold_at' => '2026-12-10 08:00:00',
            'status' => 'recorded',
            'total_amount' => '40000.00',
        ]);

        Sale::create([
            'business_id' => $business->id,
            'invoice_number' => 'INV-OLD-OUTSIDE',
            'sold_at' => '2026-12-09 23:59:59',
            'status' => 'recorded',
            'total_amount' => '300000.00',
        ]);

        $this->actingAs($owner)
            ->get(route('umkm.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Umkm/Dashboard')
                ->where('financials.totalRevenue', fn ($val) => (float) $val === 415000.0)
                ->where('financials.totalSalesCount', 4)
                ->has('salesTrend', 7)
                ->where('salesTrend.0.day', 'Kam')
                ->where('salesTrend.0.date', '10/12')
                ->where('salesTrend.0.amount', fn ($val) => (float) $val === 40000.0)
                ->where('salesTrend.0.count', 1)
                ->where('salesTrend.3.amount', fn ($val) => (float) $val === 0.0)
                ->where('salesTrend.3.count', 0)
                ->where('salesTrend.6.day', 'Rab')
                ->where('salesTrend.6.date', '16/12')
                ->where('salesTrend.6.amount', fn ($val) => (float) $val === 75000.0)
                ->where('salesTrend.6.count', 2)
            );
    }

    public function test_dashboard_counts_only_pending_vip_invitations_for_owned_business(): void
    {
        [$owner, $business] = $this->setupUmkm();
        [, $otherBusiness] = $this->setupUmkm();
        $pemda = User::factory()->create(['role' => 'pemda']);

        $createProgram = fn (string $title): Program => Program::create([
            'created_by' => $pemda->id,
            'title' => $title,
            'description' => 'Program pemberdayaan UMKM',
            'quota' => 20,
            'registration_opens_at' => now()->subDay(),
            'registration_closes_at' => now()->addDays(5),
            'starts_at' => now()->addDays(7),
            'ends_at' => now()->addDays(8),
            'status' => Program::STATUS_PUBLISHED,
        ]);

        $programPendingVip = $createProgram('Program VIP Pending');
        $programConfirmedVip = $createProgram('Program VIP Confirmed');
        $programRegularApp = $createProgram('Program Reguler Pending');

        ProgramApplication::create([
            'program_id' => $programPendingVip->id,
            'business_id' => $business->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        ProgramApplication::create([
            'program_id' => $programPendingVip->id,
            'business_id' => $otherBusiness->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        ProgramApplication::create([
            'program_id' => $programConfirmedVip->id,
            'business_id' => $business->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'status' => ProgramApplication::STATUS_CONFIRMED,
        ]);

        ProgramApplication::create([
            'program_id' => $programRegularApp->id,
            'business_id' => $business->id,
            'entry_type' => ProgramApplication::ENTRY_APPLICATION,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $this->actingAs($owner)
            ->get(route('umkm.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Umkm/Dashboard')
                ->where('pendingVipInvitationsCount', 1)
            );
    }

    private function setupUmkm(): array
    {
        $owner = User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner']);
        $business = Business::create([
            'user_id' => $owner->id,
            'business_category_id' => $category->id,
            'name' => 'Usaha '.$owner->id,
        ]);

        $product = Product::create([
            'business_id' => $business->id,
            'name' => 'Produk '.$owner->id,
            'unit' => 'pcs',
        ]);

        $product->variants()->create([
            'variant_key' => 'default',
            'selling_price' => '10000.00',
            'stock_quantity' => 10,
            'low_stock_threshold' => 2,
        ]);

        return [$owner, $business];
    }
}
