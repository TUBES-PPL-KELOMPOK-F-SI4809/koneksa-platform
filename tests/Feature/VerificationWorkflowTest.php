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

class VerificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_umkm_can_submit_verification_and_cannot_submit_duplicate_pending(): void
    {
        $umkm = User::factory()->create(['role' => User::ROLE_UMKM]);
        $category = BusinessCategory::create(['name' => 'Kuliner']);
        $business = Business::create([
            'user_id' => $umkm->id,
            'business_category_id' => $category->id,
            'name' => 'Kopi Sore',
            'district' => 'Coblong',
        ]);

        $this->actingAs($umkm)
            ->post('/umkm/verification', [
                'nib' => '1234567890123',
                'npwp' => '01.234.567.8-901.000',
                'notes' => 'Mohon diperiksa.',
            ])
            ->assertRedirect(route('umkm.verification.index'));

        $this->assertDatabaseHas(VerificationRequest::class, [
            'business_id' => $business->id,
            'status' => 'pending',
        ]);

        $this->actingAs($umkm)
            ->post('/umkm/verification', [
                'nib' => '9999999999999',
            ])
            ->assertSessionHasErrors('verification');

        $this->assertSame(1, VerificationRequest::query()->where('business_id', $business->id)->count());
    }

    public function test_non_pemda_cannot_access_pemda_verifications_or_decide(): void
    {
        $umkm = User::factory()->create(['role' => User::ROLE_UMKM]);
        $mitra = User::factory()->create(['role' => User::ROLE_MITRA]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = BusinessCategory::create(['name' => 'Fesyen']);
        $business = Business::create([
            'user_id' => $umkm->id,
            'business_category_id' => $category->id,
            'name' => 'Tenun Jaya',
        ]);
        $verification = VerificationRequest::create([
            'business_id' => $business->id,
            'submitted_data' => ['nib' => '12345678'],
            'status' => 'pending',
        ]);

        foreach ([$umkm, $mitra, $admin] as $actor) {
            $this->actingAs($actor)->get('/pemda/verifications')->assertForbidden();
            $this->actingAs($actor)
                ->patch("/pemda/verifications/{$verification->id}", ['decision' => 'approved'])
                ->assertForbidden();
        }
    }

    public function test_pemda_rejection_requires_review_note_and_approval_writes_audit_log(): void
    {
        $pemda = User::factory()->create(['role' => User::ROLE_PEMDA]);
        $umkm = User::factory()->create(['role' => User::ROLE_UMKM]);
        $category = BusinessCategory::create(['name' => 'Jasa']);
        $business = Business::create([
            'user_id' => $umkm->id,
            'business_category_id' => $category->id,
            'name' => 'Laundry Bersih',
        ]);
        $verification = VerificationRequest::create([
            'business_id' => $business->id,
            'submitted_data' => ['nib' => '88776655'],
            'status' => 'pending',
        ]);

        // Penolakan tanpa alasan wajib gagal validasi
        $this->actingAs($pemda)
            ->patch("/pemda/verifications/{$verification->id}", [
                'decision' => 'rejected',
                'review_note' => '',
            ])
            ->assertSessionHasErrors('review_note');

        // Persetujuan berhasil dan mencatat audit log
        $this->actingAs($pemda)
            ->patch("/pemda/verifications/{$verification->id}", [
                'decision' => 'approved',
                'review_note' => 'Dokumen NIB valid.',
            ])
            ->assertRedirect(route('pemda.verifications.index'));

        $this->assertDatabaseHas(VerificationRequest::class, [
            'id' => $verification->id,
            'status' => 'approved',
            'reviewed_by' => $pemda->id,
            'review_note' => 'Dokumen NIB valid.',
        ]);

        $this->assertDatabaseHas(AuditLog::class, [
            'actor_id' => $pemda->id,
            'module' => AuditLog::MODULE_VERIFICATION,
            'action' => 'verification.decided',
            'auditable_id' => $verification->id,
        ]);

        $this->assertTrue($business->fresh()->isVerified());

        $this->actingAs($pemda)
            ->get('/pemda/verifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pemda/Verifications/Index')
                ->where('counts.approved', 1)
                ->where('counts.pending', 0)
            );
    }
}
