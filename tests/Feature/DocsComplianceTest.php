<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\PartnerProfile;
use App\Models\User;
use App\Support\SafeCsv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Regression test untuk selisih implementasi terhadap ERD/PRD yang ditemukan saat audit.
 */
class DocsComplianceTest extends TestCase
{
    use RefreshDatabase;

    private function fakeSession(User $user, string $id): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
    }

    public function test_login_replaces_previous_sessions_and_records_current_session_id(): void
    {
        $user = User::factory()->umkm()->create();
        $this->fakeSession($user, 'sesi-lama');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama']);
        $this->assertNotNull($user->fresh()->current_session_id);
    }

    public function test_disabling_or_deleting_account_revokes_all_sessions(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->mitra()->create(['current_session_id' => 'sesi-a']);
        $this->fakeSession($target, 'sesi-a');

        $this->actingAs($admin)
            ->patchJson(route('admin.users.status', $target), ['account_status' => User::STATUS_DISABLED])
            ->assertOk();

        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
        $this->assertNull($target->fresh()->current_session_id);

        $other = User::factory()->umkm()->create();
        $this->fakeSession($other, 'sesi-b');

        $this->actingAs($admin)->deleteJson(route('admin.users.destroy', $other))->assertOk();

        $this->assertDatabaseMissing('sessions', ['user_id' => $other->id]);
    }

    public function test_password_reset_revokes_all_sessions(): void
    {
        $user = User::factory()->umkm()->create();
        $this->fakeSession($user, 'sesi-c');
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }

    public function test_pemda_must_change_password_before_accessing_operational_routes(): void
    {
        $pemda = User::factory()->pemda()->mustChangePassword()->create();

        foreach (['monitoring.dashboard', 'pemda.umkm-recap.index', 'pemda.verifications.index'] as $route) {
            $this->actingAs($pemda)->get(route($route))->assertForbidden();
        }

        $this->actingAs($pemda)->get(route('pemda.account'))->assertOk();

        $pemda->forceFill(['must_change_password' => false])->save();
        $this->actingAs($pemda)->get(route('monitoring.dashboard'))->assertOk();
    }

    public function test_responding_to_proposal_is_recorded_in_audit_trail(): void
    {
        $umkm = User::factory()->umkm()->create();
        $business = Business::create([
            'user_id' => $umkm->id,
            'business_category_id' => BusinessCategory::firstOrCreate(['name' => 'Kuliner'])->id,
            'name' => 'Kopi Aroma',
            'published_at' => now(),
        ]);
        $mitra = User::factory()->mitra()->create();
        $profile = PartnerProfile::create([
            'user_id' => $mitra->id,
            'organization_name' => 'PT Distribusi',
            'industry' => 'Ritel',
            'published_at' => now(),
        ]);
        $proposal = CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $profile->id,
            'initiated_by' => $mitra->id,
            'cooperation_type_id' => CooperationType::firstOrCreate(['name' => 'Distribusi'])->id,
            'title' => 'Distribusi Kopi',
            'description' => 'Penawaran distribusi.',
            'status' => CollaborationProposal::STATUS_PENDING,
        ]);

        $this->actingAs($umkm)
            ->post(route('app.proposals.respond', $proposal), ['decision' => 'accepted'])
            ->assertSessionHas('result');

        $this->assertSame(CollaborationProposal::STATUS_ACCEPTED, $proposal->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'module' => AuditLog::MODULE_COLLABORATION,
            'action' => 'proposal.accept',
            'actor_id' => $umkm->id,
            'auditable_id' => $proposal->id,
        ]);
    }

    public function test_csv_cells_that_look_like_formulas_are_neutralised(): void
    {
        $this->assertSame(
            ["'=HYPERLINK(\"x\")", "'+1+1", "'+123", "'@SUM(A1)", "'-cmd", "' =SUM(A1)", "'\n=cmd", '-', '-5000', 'Kopi', 12, null],
            SafeCsv::row(['=HYPERLINK("x")', '+1+1', '+123', '@SUM(A1)', '-cmd', ' =SUM(A1)', "\n=cmd", '-', '-5000', 'Kopi', 12, null])
        );
    }

    public function test_uploads_and_notifications_enforce_role_and_password_change_gates(): void
    {
        $pemdaMustChange = User::factory()->pemda()->mustChangePassword()->create();
        $pemdaActive = User::factory()->pemda()->create();
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

        $this->actingAs($pemdaMustChange)->getJson('/notifikasi')->assertForbidden();
        $this->actingAs($pemdaActive)->postJson('/uploads', ['data' => $png])->assertForbidden();
        $this->actingAs($pemdaActive)->postJson('/notifikasi/baca', ['ids' => ['bukan-uuid']])->assertStatus(422);
    }
}
