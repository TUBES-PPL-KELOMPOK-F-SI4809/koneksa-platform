<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\PartnerProfile;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProgramInvitationTest extends TestCase
{
    use RefreshDatabase;

    private function createProgram(User $pemda, array $overrides = []): Program
    {
        $base = now()->startOfMinute();

        return Program::create(array_merge([
            'created_by' => $pemda->id,
            'title' => 'Forum Kemitraan Daerah VIP 2026',
            'category' => 'Business Matching',
            'description' => 'Pertemuan bisnis khusus antara UMKM unggulan dan Mitra Industri.',
            'target_participant' => Program::TARGET_BOTH,
            'requirements' => 'Usaha atau mitra aktif Kota Bandung.',
            'location' => 'Pendopo Kota Bandung',
            'quota' => 5,
            'registration_opens_at' => $base->copy()->subDays(2),
            'registration_closes_at' => $base->copy()->addDays(5),
            'starts_at' => $base->copy()->addDays(7),
            'ends_at' => $base->copy()->addDays(10),
            'status' => Program::STATUS_PUBLISHED,
        ], $overrides));
    }

    private function createUmkm(array $userOverrides = []): array
    {
        $user = User::factory()->umkm()->create($userOverrides);
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner & Pangan']);
        $business = Business::create([
            'user_id' => $user->id,
            'business_category_id' => $category->id,
            'name' => 'UMKM '.$user->name,
        ]);

        return [$user, $business];
    }

    private function createMitra(array $userOverrides = []): array
    {
        $user = User::factory()->mitra()->create($userOverrides);
        $partner = PartnerProfile::create([
            'user_id' => $user->id,
            'organization_name' => 'PT Mitra '.$user->name,
            'industry' => 'Perdagangan & Distribusi',
        ]);

        return [$user, $partner];
    }

    // =========================================================================
    // 1. OTORISASI ROLE & KEPEMILIKAN UNDANGAN VIP
    // =========================================================================

    public function test_guest_and_unauthorized_roles_cannot_send_or_respond_to_vip_invitations(): void
    {
        $pemda = User::factory()->pemda()->create();
        $admin = User::factory()->admin()->create();
        $program = $this->createProgram($pemda);
        [$umkm, $business] = $this->createUmkm();
        [$otherUmkm] = $this->createUmkm();
        [$mitra] = $this->createMitra();

        $invitation = ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $business->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        // Guest
        $this->post(route('pemda.programs.invitations.store', $program), [
            'participant_type' => 'umkm',
            'organization_id' => $business->id,
        ])->assertRedirect(route('login'));
        $this->get(route('program-invitations.index'))->assertRedirect(route('login'));
        $this->patch(route('program-invitations.respond', $invitation), [
            'status' => ProgramApplication::STATUS_CONFIRMED,
        ])->assertRedirect(route('login'));

        // Non-pemda tidak boleh mengirim undangan
        foreach ([$umkm, $mitra, $admin] as $actor) {
            $this->actingAs($actor)
                ->post(route('pemda.programs.invitations.store', $program), [
                    'participant_type' => 'umkm',
                    'organization_id' => $business->id,
                ])
                ->assertStatus(403);
        }

        // Pemda & Admin tidak bisa mengakses halaman/endpoint RSVP penerima
        foreach ([$pemda, $admin] as $actor) {
            $this->actingAs($actor)->get(route('program-invitations.index'))->assertStatus(403);
            $this->actingAs($actor)
                ->patch(route('program-invitations.respond', $invitation), ['status' => ProgramApplication::STATUS_CONFIRMED])
                ->assertStatus(403);
        }

        // Organisasi lain tidak boleh merespon undangan milik orang lain
        $this->actingAs($otherUmkm)
            ->patch(route('program-invitations.respond', $invitation), ['status' => ProgramApplication::STATUS_CONFIRMED])
            ->assertStatus(403);

        // Pendaftaran umum (bukan VIP) tidak dapat direspon melalui endpoint RSVP
        [, $regularBusiness] = $this->createUmkm();
        $regularApp = ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $regularBusiness->id,
            'entry_type' => ProgramApplication::ENTRY_APPLICATION,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $this->actingAs($regularBusiness->user)
            ->patch(route('program-invitations.respond', $regularApp), ['status' => ProgramApplication::STATUS_CONFIRMED])
            ->assertStatus(403);
    }

    // =========================================================================
    // 2. FR-26.1: PENGIRIMAN & VALIDASI UNDANGAN VIP OLEH PEMDA
    // =========================================================================

    public function test_pemda_can_send_vip_invitations_to_umkm_and_mitra(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, ['target_participant' => Program::TARGET_BOTH]);

        [, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();

        $this->actingAs($pemda)
            ->post(route('pemda.programs.invitations.store', $program), [
                'participant_type' => 'umkm',
                'organization_id' => $business->id,
                'invitation_note' => 'Undangan khusus pelaku kuliner unggulan.',
            ])
            ->assertRedirect(route('pemda.programs.applicants.index', $program))
            ->assertSessionHasNoErrors();

        $this->actingAs($pemda)
            ->post(route('pemda.programs.invitations.store', $program), [
                'participant_type' => 'mitra',
                'organization_id' => $partner->id,
                'invitation_note' => 'Undangan khusus mitra distribusi.',
            ])
            ->assertRedirect(route('pemda.programs.applicants.index', $program))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('program_applications', [
            'program_id' => $program->id,
            'business_id' => $business->id,
            'partner_profile_id' => null,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('program_applications', [
            'program_id' => $program->id,
            'business_id' => null,
            'partner_profile_id' => $partner->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $pemda->id,
            'module' => AuditLog::MODULE_PROGRAM,
            'action' => 'program_invitation.sent',
        ]);
    }

    #[TestWith(['draft'])]
    #[TestWith(['closed'])]
    public function test_cannot_send_vip_invitation_on_draft_or_closed_program(string $status): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, ['status' => $status]);
        [, $business] = $this->createUmkm();

        $this->actingAs($pemda)
            ->post(route('pemda.programs.invitations.store', $program), [
                'participant_type' => 'umkm',
                'organization_id' => $business->id,
            ])
            ->assertSessionHasErrors('program');

        $this->assertDatabaseCount('program_applications', 0);
    }

    public function test_cannot_send_vip_invitation_to_mismatched_target_disabled_user_or_duplicate(): void
    {
        $pemda = User::factory()->pemda()->create();
        $umkmOnlyProgram = $this->createProgram($pemda, ['target_participant' => Program::TARGET_UMKM]);

        [, $mitraPartner] = $this->createMitra();
        [, $disabledBusiness] = $this->createUmkm(['account_status' => User::STATUS_DISABLED]);
        [, $activeBusiness] = $this->createUmkm();

        // Target mismatch (Mitra diundang ke program khusus UMKM)
        $this->actingAs($pemda)
            ->post(route('pemda.programs.invitations.store', $umkmOnlyProgram), [
                'participant_type' => 'mitra',
                'organization_id' => $mitraPartner->id,
            ])
            ->assertSessionHasErrors('participant_type');

        // Akun target nonaktif
        $this->actingAs($pemda)
            ->post(route('pemda.programs.invitations.store', $umkmOnlyProgram), [
                'participant_type' => 'umkm',
                'organization_id' => $disabledBusiness->id,
            ])
            ->assertSessionHasErrors('organization_id');

        // Undangan pertama berhasil, undangan kedua ke organisasi sama ditolak (BR-09)
        $this->actingAs($pemda)
            ->post(route('pemda.programs.invitations.store', $umkmOnlyProgram), [
                'participant_type' => 'umkm',
                'organization_id' => $activeBusiness->id,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($pemda)
            ->post(route('pemda.programs.invitations.store', $umkmOnlyProgram), [
                'participant_type' => 'umkm',
                'organization_id' => $activeBusiness->id,
            ])
            ->assertSessionHasErrors('organization_id');

        $this->assertSame(1, ProgramApplication::where('program_id', $umkmOnlyProgram->id)->count());
    }

    // =========================================================================
    // 3. FR-26.2: ALUR RSVP UNDANGAN VIP & KONTROL KUOTA (BR-10, BR-11)
    // =========================================================================

    public function test_recipient_can_view_confirm_and_decline_vip_invitations(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, ['quota' => 5]);

        [$umkm, $business] = $this->createUmkm();
        [$mitra, $partner] = $this->createMitra();

        $umkmInvitation = ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $business->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'application_note' => 'Undangan khusus pembukaan acara.',
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $mitraInvitation = ProgramApplication::create([
            'program_id' => $program->id,
            'partner_profile_id' => $partner->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'application_note' => 'Undangan panelis industri.',
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        // UMKM melihat daftar undangan miliknya saja
        $this->actingAs($umkm)
            ->get(route('program-invitations.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Programs/Invitations')
                ->has('invitations.data', 1)
                ->where('invitations.data.0.id', $umkmInvitation->id)
                ->where('summary.pending', 1)
            );

        // UMKM konfirmasi kehadiran
        $this->actingAs($umkm)
            ->patch(route('program-invitations.respond', $umkmInvitation), [
                'status' => ProgramApplication::STATUS_CONFIRMED,
                'response_note' => 'Siap hadir tepat waktu.',
            ])
            ->assertRedirect(route('program-invitations.index'))
            ->assertSessionHasNoErrors();

        $umkmInvitation->refresh();
        $this->assertSame(ProgramApplication::STATUS_CONFIRMED, $umkmInvitation->status);
        $this->assertSame('Siap hadir tepat waktu.', $umkmInvitation->review_note);
        $this->assertNotNull($umkmInvitation->reviewed_at);

        // Mitra menolak undangan
        $this->actingAs($mitra)
            ->patch(route('program-invitations.respond', $mitraInvitation), [
                'status' => ProgramApplication::STATUS_REJECTED,
                'response_note' => 'Jadwal berbenturan.',
            ])
            ->assertRedirect(route('program-invitations.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(ProgramApplication::STATUS_REJECTED, $mitraInvitation->fresh()->status);

        // Kuota terisi hanya bertambah 1 (dari konfirmasi UMKM; penolakan Mitra tidak memakan kuota)
        $this->assertSame(1, $program->acceptedApplications()->count());

        // Respon ulang ditolak
        $this->actingAs($umkm)
            ->patch(route('program-invitations.respond', $umkmInvitation), [
                'status' => ProgramApplication::STATUS_REJECTED,
            ])
            ->assertSessionHasErrors('decision');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $umkm->id,
            'module' => AuditLog::MODULE_PROGRAM,
            'action' => 'program_invitation.responded',
            'auditable_id' => $umkmInvitation->id,
        ]);
    }

    public function test_vip_confirmation_cannot_exceed_program_quota_br10_br11(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, ['quota' => 1]);

        [$umkmA, $businessA] = $this->createUmkm();
        [$umkmB, $businessB] = $this->createUmkm();

        $invitationA = ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $businessA->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $invitationB = ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $businessB->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        // Penerima A konfirmasi -> kuota (1) penuh
        $this->actingAs($umkmA)
            ->patch(route('program-invitations.respond', $invitationA), [
                'status' => ProgramApplication::STATUS_CONFIRMED,
            ])
            ->assertSessionHasNoErrors();

        // Penerima B mencoba konfirmasi -> ditolak karena kuota sudah penuh (BR-11)
        $this->actingAs($umkmB)
            ->patch(route('program-invitations.respond', $invitationB), [
                'status' => ProgramApplication::STATUS_CONFIRMED,
            ])
            ->assertSessionHasErrors('decision');

        $this->assertSame(ProgramApplication::STATUS_PENDING, $invitationB->fresh()->status);
        $this->assertSame(1, $program->acceptedApplications()->count());

        // Pemda pun tidak bisa mengirim undangan VIP baru saat kuota sudah penuh
        [, $businessC] = $this->createUmkm();
        $this->actingAs($pemda)
            ->post(route('pemda.programs.invitations.store', $program), [
                'participant_type' => 'umkm',
                'organization_id' => $businessC->id,
            ])
            ->assertSessionHasErrors('quota');
    }

    public function test_participant_dashboards_expose_pending_vip_invitations_banner_count_ksa_126(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda);
        [$umkm, $business] = $this->createUmkm();
        [$mitra, $partner] = $this->createMitra();

        ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $business->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        ProgramApplication::create([
            'program_id' => $program->id,
            'partner_profile_id' => $partner->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $this->actingAs($umkm)
            ->get(route('umkm.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Umkm/Dashboard')
                ->where('pendingVipInvitationsCount', 1));

        $this->actingAs($mitra)
            ->get(route('app.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('App/Dashboard')
                ->where('pendingVipInvitationsCount', 1));
    }

    public function test_confirmed_vip_rsvp_enters_attendance_roster_without_pemda_reapproval(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, ['quota' => 5]);
        [$umkm, $business] = $this->createUmkm();

        $this->actingAs($pemda)
            ->post(route('pemda.programs.invitations.store', $program), [
                'participant_type' => 'umkm',
                'organization_id' => $business->id,
                'invitation_note' => 'Undangan VIP sesi utama.',
            ])
            ->assertSessionHasNoErrors();

        $invitation = ProgramApplication::query()
            ->where('program_id', $program->id)
            ->where('business_id', $business->id)
            ->firstOrFail();

        // Saat masih pending RSVP: tampil di manajemen pendaftar dengan label RSVP & tidak bisa diseleksi Pemda, belum masuk daftar hadir
        $this->actingAs($pemda)
            ->get(route('pemda.programs.applicants.index', $program))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('applications.data.0.id', $invitation->id)
                ->where('applications.data.0.status_label', 'Menunggu konfirmasi (RSVP)')
                ->where('applications.data.0.can_decide', false)
                ->has('attendanceRoster', 0));

        // Penerima mengonfirmasi RSVP -> otomatis masuk daftar hadir tanpa persetujuan ulang Pemda
        $this->actingAs($umkm)
            ->patch(route('program-invitations.respond', $invitation), [
                'status' => ProgramApplication::STATUS_CONFIRMED,
                'response_note' => 'Hadir penuh.',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($pemda)
            ->get(route('pemda.programs.participants.index', $program))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activeView', 'attendance')
                ->has('attendanceRoster', 1)
                ->where('attendanceRoster.0.id', $invitation->id)
                ->where('attendanceRoster.0.status', ProgramApplication::STATUS_CONFIRMED)
                ->where('attendanceRoster.0.status_label', 'Hadir (VIP)')
                ->where('summary.occupied_quota', 1));
    }

    public function test_declined_vip_rsvp_does_not_enter_attendance_roster_or_allow_pemda_selection(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, ['quota' => 5]);
        [$mitra, $partner] = $this->createMitra();

        $invitation = ProgramApplication::create([
            'program_id' => $program->id,
            'partner_profile_id' => $partner->id,
            'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            'invited_by' => $pemda->id,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $this->actingAs($mitra)
            ->patch(route('program-invitations.respond', $invitation), [
                'status' => ProgramApplication::STATUS_REJECTED,
                'response_note' => 'Berhalangan hadir.',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($pemda)
            ->get(route('pemda.programs.participants.index', $program))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('attendanceRoster', 0)
                ->where('applications.data.0.status_label', 'Menolak undangan')
                ->where('applications.data.0.can_decide', false)
                ->where('summary.occupied_quota', 0));

        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $invitation]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertSessionHasErrors('decision');
    }
}
