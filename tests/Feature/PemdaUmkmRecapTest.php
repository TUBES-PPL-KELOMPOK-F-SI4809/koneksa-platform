<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PemdaUmkmRecapTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_non_pemda_cannot_access_umkm_recap_or_export_csv(): void
    {
        $this->get('/pemda/umkm-recap')->assertRedirect(route('login'));
        $this->get('/pemda/umkm-recap/export')->assertRedirect(route('login'));

        foreach ([User::ROLE_UMKM, User::ROLE_MITRA, User::ROLE_ADMIN] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get('/pemda/umkm-recap')->assertForbidden();
            $this->actingAs($user)->get('/pemda/umkm-recap/export')->assertForbidden();
        }
    }

    public function test_pemda_can_filter_umkm_recap_and_export_csv(): void
    {
        $pemda = User::factory()->create(['role' => User::ROLE_PEMDA]);
        $owner1 = User::factory()->create(['role' => User::ROLE_UMKM, 'name' => 'Budi Santoso']);
        $owner2 = User::factory()->create(['role' => User::ROLE_UMKM, 'name' => 'Siti Aminah']);

        $kuliner = BusinessCategory::create(['name' => 'Kuliner']);
        $kriya = BusinessCategory::create(['name' => 'Kriya']);

        $b1 = Business::create([
            'user_id' => $owner1->id,
            'business_category_id' => $kuliner->id,
            'name' => 'Bakso Juara',
            'district' => 'Coblong',
            'subdistrict' => 'Dago',
            'published_at' => now(),
        ]);

        Business::create([
            'user_id' => $owner2->id,
            'business_category_id' => $kriya->id,
            'name' => 'Anyaman Bambu',
            'district' => 'Sukajadi',
            'published_at' => null,
        ]);

        VerificationRequest::create([
            'business_id' => $b1->id,
            'submitted_data' => ['nib' => '1122334455'],
            'status' => 'approved',
            'reviewed_by' => $pemda->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($pemda)
            ->get('/pemda/umkm-recap?category_id='.$kuliner->id.'&verification_status=verified')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pemda/UmkmRecap/Index')
                ->where('summary.total', 2)
                ->where('summary.published', 1)
                ->where('summary.verified', 1)
                ->has('businesses.data', 1)
                ->where('businesses.data.0.name', 'Bakso Juara')
                ->where('businesses.data.0.verification_status', 'approved')
            );

        $response = $this->actingAs($pemda)
            ->get('/pemda/umkm-recap/export?category_id='.$kuliner->id);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Bakso Juara', $csv);
        $this->assertStringContainsString('Budi Santoso', $csv);
        $this->assertStringNotContainsString('Anyaman Bambu', $csv);

        $this->assertDatabaseHas(AuditLog::class, [
            'actor_id' => $pemda->id,
            'action' => 'pemda.umkm_recap_exported',
        ]);
    }
}
