<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\PartnerProfile;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Services\Program\ProgramSelectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProgramSelectionTest extends TestCase
{
    use RefreshDatabase;

    private function createProgram(User $pemda, int $quota = 2): Program
    {
        $base = now()->startOfMinute();

        return Program::create([
            'created_by' => $pemda->id,
            'title' => 'Akselerasi Ekspor UMKM & Mitra 2026',
            'category' => 'Business Matching',
            'description' => 'Program temu bisnis dan pendampingan ekspor Kota Bandung.',
            'target_participant' => Program::TARGET_BOTH,
            'requirements' => 'Usaha terverifikasi atau mitra aktif.',
            'location' => 'Bandung Creative Hub',
            'quota' => $quota,
            'registration_opens_at' => $base->copy()->subDays(2),
            'registration_closes_at' => $base->copy()->addDays(5),
            'starts_at' => $base->copy()->addDays(7),
            'ends_at' => $base->copy()->addDays(14),
            'status' => Program::STATUS_PUBLISHED,
        ]);
    }

    private function createUmkmApplication(Program $program, string $status = ProgramApplication::STATUS_PENDING): ProgramApplication
    {
        $umkm = User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner & Pangan']);
        $business = Business::create([
            'user_id' => $umkm->id,
            'business_category_id' => $category->id,
            'name' => 'UMKM '.$umkm->name,
        ]);

        return ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $business->id,
            'entry_type' => ProgramApplication::ENTRY_APPLICATION,
            'application_note' => 'Ingin memperluas pasar ekspor.',
            'status' => $status,
        ]);
    }

    private function createMitraApplication(Program $program, string $status = ProgramApplication::STATUS_PENDING): ProgramApplication
    {
        $mitra = User::factory()->mitra()->create();
        $partner = PartnerProfile::create([
            'user_id' => $mitra->id,
            'organization_name' => 'PT Mitra '.$mitra->name,
            'industry' => 'Perdagangan & Distribusi',
        ]);

        return ProgramApplication::create([
            'program_id' => $program->id,
            'partner_profile_id' => $partner->id,
            'entry_type' => ProgramApplication::ENTRY_APPLICATION,
            'application_note' => 'Siap menjadi off-taker distribusi.',
            'status' => $status,
        ]);
    }

    // =========================================================================
    // 1. OTORISASI ROLE PEMDA & ISOLASI ENDPOINT SELEKSI
    // =========================================================================

    public function test_guest_cannot_access_applicant_selection_endpoints(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda);
        $application = $this->createUmkmApplication($program);

        $this->get(route('pemda.programs.applicants.index', $program))
            ->assertRedirect(route('login'));

        $this->patch(route('pemda.programs.applicants.decide', [$program, $application]), [
            'status' => ProgramApplication::STATUS_ACCEPTED,
        ])->assertRedirect(route('login'));

        $this->getJson(route('pemda.programs.applicants.index', $program))
            ->assertStatus(401);
    }

    #[TestWith(['umkm'])]
    #[TestWith(['mitra'])]
    #[TestWith(['admin'])]
    public function test_non_pemda_roles_are_forbidden_from_viewing_or_deciding_applicants(string $role): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda);
        $application = $this->createUmkmApplication($program);
        $actor = User::factory()->create(['role' => $role]);

        $this->actingAs($actor)
            ->get(route('pemda.programs.applicants.index', $program))
            ->assertStatus(403);

        $this->actingAs($actor)
            ->patch(route('pemda.programs.applicants.decide', [$program, $application]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertStatus(403);

        $this->assertSame(ProgramApplication::STATUS_PENDING, $application->fresh()->status);
    }

    public function test_pemda_with_must_change_password_or_disabled_cannot_select_applicants(): void
    {
        $pemdaOwner = User::factory()->pemda()->create();
        $program = $this->createProgram($pemdaOwner);
        $application = $this->createUmkmApplication($program);

        $restrictedPemda = User::factory()->pemda()->mustChangePassword()->create();
        $this->actingAs($restrictedPemda)
            ->get(route('pemda.programs.applicants.index', $program))
            ->assertStatus(403);

        $this->actingAs($restrictedPemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $application]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertStatus(403);
    }

    public function test_cannot_decide_application_belonging_to_different_program(): void
    {
        $pemda = User::factory()->pemda()->create();
        $programA = $this->createProgram($pemda);
        $programB = $this->createProgram($pemda);
        $applicationOnB = $this->createUmkmApplication($programB);

        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$programA, $applicationOnB]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertNotFound();

        $this->assertSame(ProgramApplication::STATUS_PENDING, $applicationOnB->fresh()->status);
    }

    // =========================================================================
    // 2. FR-15.1: MELIHAT DAFTAR PENDAFTAR, JENIS PESERTA, STATUS & FILTER
    // =========================================================================

    public function test_pemda_can_view_applicants_with_participant_type_status_and_quota_summary(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 5);

        $this->createUmkmApplication($program, ProgramApplication::STATUS_PENDING);
        $this->createMitraApplication($program, ProgramApplication::STATUS_ACCEPTED);

        $this->actingAs($pemda)
            ->get(route('pemda.programs.applicants.index', $program))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pemda/Programs/Applicants')
                ->has('applications.data', 2)
                ->where('summary.total', 2)
                ->where('summary.pending', 1)
                ->where('summary.accepted', 1)
                ->where('summary.quota', 5)
                ->where('summary.remaining_quota', 4)
                ->where('summary.umkm_count', 1)
                ->where('summary.mitra_count', 1)
            );

        // Filter khusus Mitra Industri
        $this->actingAs($pemda)
            ->get(route('pemda.programs.applicants.index', [
                'program' => $program->id,
                'participant_type' => 'mitra',
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('applications.data', 1)
                ->where('applications.data.0.participant_type', 'mitra')
                ->where('applications.data.0.participant_type_label', 'Mitra Industri')
            );
    }

    // =========================================================================
    // 3. FR-15.2: ALUR SELEKSI TERIMA / TOLAK & AUDIT TRAIL
    // =========================================================================

    public function test_pemda_can_accept_and_reject_applicants_and_records_audit_trail(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 3);

        $umkmApp = $this->createUmkmApplication($program);
        $mitraApp = $this->createMitraApplication($program);

        // Terima UMKM
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $umkmApp]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
                'review_note' => 'Persyaratan usaha lengkap dan terverifikasi.',
            ])
            ->assertRedirect(route('pemda.programs.applicants.index', $program))
            ->assertSessionHasNoErrors();

        $umkmApp->refresh();
        $this->assertSame(ProgramApplication::STATUS_ACCEPTED, $umkmApp->status);
        $this->assertSame($pemda->id, $umkmApp->reviewed_by);
        $this->assertSame('Persyaratan usaha lengkap dan terverifikasi.', $umkmApp->review_note);
        $this->assertNotNull($umkmApp->reviewed_at);

        // Tolak Mitra
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $mitraApp]), [
                'status' => ProgramApplication::STATUS_REJECTED,
                'review_note' => 'Bidang industri belum sesuai fokus batch ini.',
            ])
            ->assertRedirect(route('pemda.programs.applicants.index', $program))
            ->assertSessionHasNoErrors();

        $mitraApp->refresh();
        $this->assertSame(ProgramApplication::STATUS_REJECTED, $mitraApp->status);
        $this->assertSame('Bidang industri belum sesuai fokus batch ini.', $mitraApp->review_note);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $pemda->id,
            'module' => AuditLog::MODULE_PROGRAM,
            'action' => 'program_application.selected',
            'auditable_id' => $umkmApp->id,
        ]);
    }

    // =========================================================================
    // 4. KONTROL BATAS KUOTA (BR-10) & LOCKING
    // =========================================================================

    public function test_cannot_accept_applicant_when_quota_is_full_br10(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 2);

        // 1 accepted + 1 confirmed VIP sudah memenuhi kuota 2
        $this->createUmkmApplication($program, ProgramApplication::STATUS_ACCEPTED);
        $this->createMitraApplication($program, ProgramApplication::STATUS_CONFIRMED);
        $thirdPending = $this->createUmkmApplication($program, ProgramApplication::STATUS_PENDING);

        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $thirdPending]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
                'review_note' => 'Coba paksa terima.',
            ])
            ->assertSessionHasErrors('decision');

        $this->assertSame(ProgramApplication::STATUS_PENDING, $thirdPending->fresh()->status);
        $this->assertSame(2, $program->acceptedApplications()->count());
    }

    public function test_rejecting_previously_accepted_applicant_frees_quota_slot(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 1);

        $firstAccepted = $this->createUmkmApplication($program, ProgramApplication::STATUS_ACCEPTED);
        $secondPending = $this->createMitraApplication($program, ProgramApplication::STATUS_PENDING);

        // Awalnya penuh -> pendaftar kedua gagal diterima
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $secondPending]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertSessionHasErrors('decision');

        // Pendaftar pertama dibatalkan/ditolak -> slot kuota terbuka kembali
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $firstAccepted]), [
                'status' => ProgramApplication::STATUS_REJECTED,
                'review_note' => 'Mengundurkan diri sebelum mulai.',
            ])
            ->assertSessionHasNoErrors();

        // Kini pendaftar kedua dapat diterima tanpa melampaui kuota
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $secondPending]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(ProgramApplication::STATUS_ACCEPTED, $secondPending->fresh()->status);
        $this->assertSame(1, $program->acceptedApplications()->count());
    }

    public function test_selection_service_enforces_quota_atomically_and_blocks_confirmed_vip_override(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 1);

        $confirmedVip = ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => Business::create([
                'user_id' => User::factory()->umkm()->create()->id,
                'business_category_id' => BusinessCategory::firstOrCreate(['name' => 'Kuliner & Pangan'])->id,
                'name' => 'UMKM VIP',
            ])->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'status' => ProgramApplication::STATUS_CONFIRMED,
        ]);

        $pending = $this->createUmkmApplication($program, ProgramApplication::STATUS_PENDING);

        $service = app(ProgramSelectionService::class);

        try {
            $service->decide($pemda, $program, $pending, ProgramApplication::STATUS_ACCEPTED);
            $this->fail('Seharusnya melempar ValidationException saat kuota penuh.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('decision', $e->errors());
        }

        try {
            $service->decide($pemda, $program, $confirmedVip, ProgramApplication::STATUS_REJECTED);
            $this->fail('Seharusnya menolak perubahan status peserta VIP terkonfirmasi.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('decision', $e->errors());
        }
    }

    public function test_invalid_selection_decision_status_is_rejected(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda);
        $application = $this->createUmkmApplication($program);

        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $application]), [
                'status' => 'confirmed',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(ProgramApplication::STATUS_PENDING, $application->fresh()->status);
    }

    public function test_pemda_can_bulk_select_applicants_respecting_quota_lock_ksa_122(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 2);

        $app1 = $this->createUmkmApplication($program, ProgramApplication::STATUS_PENDING);
        $app2 = $this->createMitraApplication($program, ProgramApplication::STATUS_PENDING);
        $app3 = $this->createUmkmApplication($program, ProgramApplication::STATUS_PENDING);

        // Mencoba terima 3 pendaftar melebihi kuota 2 -> ditolak atomik, tidak ada yang berubah
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.bulk', $program), [
                'application_ids' => [$app1->id, $app2->id, $app3->id],
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertSessionHasErrors('application_ids');

        $this->assertSame(ProgramApplication::STATUS_PENDING, $app1->fresh()->status);
        $this->assertSame(ProgramApplication::STATUS_PENDING, $app2->fresh()->status);

        // Terima 2 pendaftar sesuai kuota -> berhasil
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.bulk', $program), [
                'application_ids' => [$app1->id, $app2->id],
                'status' => ProgramApplication::STATUS_ACCEPTED,
                'review_note' => 'Lolos seleksi gelombang 1.',
            ])
            ->assertRedirect(route('pemda.programs.applicants.index', $program))
            ->assertSessionHasNoErrors();

        $this->assertSame(ProgramApplication::STATUS_ACCEPTED, $app1->fresh()->status);
        $this->assertSame(ProgramApplication::STATUS_ACCEPTED, $app2->fresh()->status);
        $this->assertSame(ProgramApplication::STATUS_PENDING, $app3->fresh()->status);
    }

    private function createVipInvitation(Program $program, User $inviter, string $status = ProgramApplication::STATUS_PENDING): ProgramApplication
    {
        $umkm = User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner & Pangan']);
        $business = Business::create([
            'user_id' => $umkm->id,
            'business_category_id' => $category->id,
            'name' => 'VIP '.$umkm->name,
        ]);

        return ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $business->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $inviter->id,
            'application_note' => 'Undangan VIP khusus.',
            'status' => $status,
        ]);
    }

    public function test_pemda_cannot_decide_pending_or_rejected_vip_invitation_via_selection(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 5);

        $pendingVip = $this->createVipInvitation($program, $pemda, ProgramApplication::STATUS_PENDING);
        $rejectedVip = $this->createVipInvitation($program, $pemda, ProgramApplication::STATUS_REJECTED);

        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $pendingVip]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertSessionHasErrors('decision');

        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $pendingVip]), [
                'status' => ProgramApplication::STATUS_REJECTED,
            ])
            ->assertSessionHasErrors('decision');

        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $rejectedVip]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertSessionHasErrors('decision');

        $this->assertSame(ProgramApplication::STATUS_PENDING, $pendingVip->fresh()->status);
        $this->assertSame(ProgramApplication::STATUS_REJECTED, $rejectedVip->fresh()->status);
    }

    public function test_bulk_selection_rejects_batches_containing_vip_invitations(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 5);

        $regularApp = $this->createUmkmApplication($program, ProgramApplication::STATUS_PENDING);
        $pendingVip = $this->createVipInvitation($program, $pemda, ProgramApplication::STATUS_PENDING);

        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.bulk', $program), [
                'application_ids' => [$regularApp->id, $pendingVip->id],
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertSessionHasErrors('application_ids');

        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.bulk', $program), [
                'application_ids' => [$pendingVip->id],
                'status' => ProgramApplication::STATUS_REJECTED,
            ])
            ->assertSessionHasErrors('application_ids');

        $this->assertSame(ProgramApplication::STATUS_PENDING, $regularApp->fresh()->status);
        $this->assertSame(ProgramApplication::STATUS_PENDING, $pendingVip->fresh()->status);
    }
}
