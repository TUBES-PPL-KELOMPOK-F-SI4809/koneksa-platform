<?php

namespace Tests\Feature;

use App\Models\DigitalOffering;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MitraDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_mitra_dashboard_shows_summary_data(): void
    {
        $mitra = User::factory()->mitra()->create();
        $profile = PartnerProfile::factory()->create(['user_id' => $mitra->id]);
        DigitalOffering::factory()->create(['partner_profile_id' => $profile->id, 'published_at' => now()]);
        DigitalOffering::factory()->create(['partner_profile_id' => $profile->id, 'published_at' => null]);

        $this->actingAs($mitra)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('mitra.has_profile', true)
            ->where('mitra.stats.offerings_published', 1)
            ->where('mitra.stats.offerings_draft', 1)
            ->has('mitra.recent_proposals', 0));

        $this->actingAs($mitra)->get('/mitra/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('mitra.organization', $profile->organization_name));
    }

    public function test_mitra_without_profile_gets_empty_summary(): void
    {
        $mitra = User::factory()->mitra()->create();

        $this->actingAs($mitra)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('mitra.has_profile', false)
            ->where('mitra.stats.total', 0));
    }

    public function test_admin_dashboard_shows_system_summary(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->mitra()->create();

        foreach (['/dashboard', '/admin/dashboard'] as $url) {
            $this->actingAs($admin)->get($url)->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('admin.stats.users_total', 2)
                ->has('admin.recent_audits'));
        }
    }
}
