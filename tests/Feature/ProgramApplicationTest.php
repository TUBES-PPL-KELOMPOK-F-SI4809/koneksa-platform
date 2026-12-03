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

class ProgramApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function createPemda(): User
    {
        return User::factory()->pemda()->create();
    }

    private function createProgram(User $pemda, array $overrides = []): Program
    {
        $base = now()->startOfMinute();

        return Program::create(array_merge([
            'created_by' => $pemda->id,
            'title' => 'Inkubasi Bisnis Daerah 2026',
            'category' => 'Inkubasi',
            'description' => 'Program akselerasi dan pendampingan usaha Kota Bandung.',
            'target_participant' => Program::TARGET_BOTH,
            'requirements' => 'Usaha atau organisasi aktif.',
            'location' => 'Bandung Creative Hub',
            'quota' => 10,
            'registration_opens_at' => $base->copy()->subDay(),
            'registration_closes_at' => $base->copy()->addDays(7),
            'starts_at' => $base->copy()->addDays(10),
            'ends_at' => $base->copy()->addDays(20),
            'status' => Program::STATUS_PUBLISHED,
        ], $overrides));
    }

    private function createUmkmWithBusiness(array $userOverrides = []): array
    {
        $user = User::factory()->umkm()->create($userOverrides);
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner & Pangan']);
        $business = Business::create([
            'user_id' => $user->id,
            'business_category_id' => $category->id,
            'name' => 'Usaha '.$user->name,
        ]);

        return [$user, $business];
    }

    private function createMitraWithProfile(array $userOverrides = []): array
    {
        $user = User::factory()->mitra()->create($userOverrides);
        $profile = PartnerProfile::create([
            'user_id' => $user->id,
            'organization_name' => 'PT Mitra '.$user->name,
            'industry' => 'Teknologi Informasi & Telekomunikasi',
        ]);

        return [$user, $profile];
    }

    // =========================================================================
    // 1. FR-14.1: KATALOG & DETAIL PROGRAM SESUAI KETENTUAN PUBLIKASI
    // =========================================================================

    public function test_public_catalog_shows_published_and_closed_programs_but_hides_drafts(): void
    {
        $pemda = $this->createPemda();
        $published = $this->createProgram($pemda, ['title' => 'Program Terbuka', 'status' => Program::STATUS_PUBLISHED]);
        $closed = $this->createProgram($pemda, ['title' => 'Program Ditutup', 'status' => Program::STATUS_CLOSED]);
        $draft = $this->createProgram($pemda, ['title' => 'Program Draft Rahasia', 'status' => Program::STATUS_DRAFT]);

        $this->get(route('programs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Programs/Index')
                ->has('programs.data', 2)
                ->where('summary.total_published', 2)
                ->where('programs.data.0.id', $published->id)
                ->where('programs.data.1.id', $closed->id)
            );

        // Detail published & closed dapat dilihat guest; draft ditolak 404
        $this->get(route('programs.show', $published))->assertOk();
        $this->get(route('programs.show', $closed))->assertOk();
        $this->get(route('programs.show', $draft))->assertNotFound();
    }

    public function test_public_catalog_filters_by_search_category_target_and_availability(): void
    {
        $pemda = $this->createPemda();
        $this->createProgram($pemda, [
            'title' => 'Sertifikasi Halal UMKM',
            'category' => 'Sertifikasi',
            'target_participant' => Program::TARGET_UMKM,
            'status' => Program::STATUS_PUBLISHED,
        ]);
        $this->createProgram($pemda, [
            'title' => 'Forum Mitra Industri',
            'category' => 'Business Matching',
            'target_participant' => Program::TARGET_MITRA,
            'status' => Program::STATUS_CLOSED,
        ]);

        $this->get(route('programs.index', [
            'search' => 'Halal',
            'category' => 'Sertifikasi',
            'target' => Program::TARGET_UMKM,
            'availability' => 'open',
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('programs.data', 1)
                ->where('programs.data.0.title', 'Sertifikasi Halal UMKM')
            );
    }

    // =========================================================================
    // 2. FR-14.2: PENDAFTARAN UMKM & MITRA SERTA MONITORING STATUS
    // =========================================================================

    public function test_eligible_umkm_and_mitra_can_apply_and_monitor_application_status(): void
    {
        $pemda = $this->createPemda();
        $program = $this->createProgram($pemda, ['target_participant' => Program::TARGET_BOTH]);

        [$umkm, $business] = $this->createUmkmWithBusiness();
        [$mitra, $partnerProfile] = $this->createMitraWithProfile();

        // UMKM mendaftar
        $this->actingAs($umkm)
            ->post(route('programs.apply', $program), ['application_note' => 'Siap mengikuti seluruh sesi.'])
            ->assertRedirect(route('programs.show', $program))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('program_applications', [
            'program_id' => $program->id,
            'business_id' => $business->id,
            'partner_profile_id' => null,
            'entry_type' => ProgramApplication::ENTRY_APPLICATION,
            'status' => ProgramApplication::STATUS_PENDING,
            'application_note' => 'Siap mengikuti seluruh sesi.',
        ]);

        // Mitra mendaftar
        $this->actingAs($mitra)
            ->post(route('programs.apply', $program), ['application_note' => 'Tertarik menjadi mentor industri.'])
            ->assertRedirect(route('programs.show', $program))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('program_applications', [
            'program_id' => $program->id,
            'business_id' => null,
            'partner_profile_id' => $partnerProfile->id,
            'entry_type' => ProgramApplication::ENTRY_APPLICATION,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $umkm->id,
            'module' => AuditLog::MODULE_PROGRAM,
            'action' => 'program_application.submitted',
        ]);

        // Masing-masing hanya melihat pendaftarannya sendiri pada /my-programs
        $this->actingAs($umkm)
            ->get(route('program-applications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Programs/MyApplications')
                ->has('applications.data', 1)
                ->where('applications.data.0.status', ProgramApplication::STATUS_PENDING)
                ->where('summary.total', 1)
                ->where('summary.pending', 1)
            );

        $this->actingAs($mitra)
            ->get(route('program-applications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Programs/MyApplications')
                ->has('applications.data', 1)
                ->where('applications.data.0.application_note', 'Tertarik menjadi mentor industri.')
            );
    }

    // =========================================================================
    // 3. BR-09: PENCEGAHAN PENDAFTARAN GANDA (UMKM & MITRA)
    // =========================================================================

    public function test_umkm_cannot_register_twice_for_the_same_program_br09(): void
    {
        $pemda = $this->createPemda();
        $program = $this->createProgram($pemda, ['target_participant' => Program::TARGET_UMKM]);
        [$umkm, $business] = $this->createUmkmWithBusiness();

        $this->actingAs($umkm)
            ->post(route('programs.apply', $program), ['application_note' => 'Pendaftaran pertama'])
            ->assertRedirect(route('programs.show', $program));

        // Pendaftaran kedua ditolak
        $this->actingAs($umkm)
            ->post(route('programs.apply', $program), ['application_note' => 'Pendaftaran duplikat'])
            ->assertSessionHasErrors('program');

        $this->assertSame(1, ProgramApplication::where('program_id', $program->id)->where('business_id', $business->id)->count());

        // Halaman detail menandai sudah terdaftar (already_applied)
        $this->actingAs($umkm)
            ->get(route('programs.show', $program))
            ->assertInertia(fn (Assert $page) => $page
                ->where('eligibility.eligible', false)
                ->where('eligibility.code', 'already_applied')
            );
    }

    public function test_mitra_cannot_register_twice_for_the_same_program_br09(): void
    {
        $pemda = $this->createPemda();
        $program = $this->createProgram($pemda, ['target_participant' => Program::TARGET_MITRA]);
        [$mitra, $partnerProfile] = $this->createMitraWithProfile();

        $this->actingAs($mitra)
            ->post(route('programs.apply', $program), ['application_note' => 'Daftar pertama'])
            ->assertRedirect(route('programs.show', $program));

        $this->actingAs($mitra)
            ->post(route('programs.apply', $program), ['application_note' => 'Daftar kedua'])
            ->assertSessionHasErrors('program');

        $this->assertSame(1, ProgramApplication::where('program_id', $program->id)->where('partner_profile_id', $partnerProfile->id)->count());
    }

    // =========================================================================
    // 4. PENGECEKAN KELAYAKAN, OTORISASI, JADWAL & KUOTA
    // =========================================================================

    public function test_guest_and_non_participant_roles_cannot_apply_or_view_my_applications(): void
    {
        $pemda = $this->createPemda();
        $admin = User::factory()->admin()->create();
        $program = $this->createProgram($pemda);

        $this->post(route('programs.apply', $program))->assertRedirect(route('login'));
        $this->get(route('program-applications.index'))->assertRedirect(route('login'));

        $this->actingAs($pemda)->post(route('programs.apply', $program))->assertStatus(403);
        $this->actingAs($pemda)->get(route('program-applications.index'))->assertStatus(403);

        $this->actingAs($admin)->post(route('programs.apply', $program))->assertStatus(403);
        $this->actingAs($admin)->get(route('program-applications.index'))->assertStatus(403);
    }

    public function test_umkm_or_mitra_without_completed_profile_cannot_apply(): void
    {
        $pemda = $this->createPemda();
        $program = $this->createProgram($pemda, ['target_participant' => Program::TARGET_BOTH]);

        $umkmWithoutBusiness = User::factory()->umkm()->create();
        $mitraWithoutProfile = User::factory()->mitra()->create();

        $this->actingAs($umkmWithoutBusiness)
            ->post(route('programs.apply', $program))
            ->assertSessionHasErrors('program');

        $this->actingAs($mitraWithoutProfile)
            ->post(route('programs.apply', $program))
            ->assertSessionHasErrors('program');

        $this->assertDatabaseCount('program_applications', 0);
    }

    public function test_target_participant_mismatch_prevents_application(): void
    {
        $pemda = $this->createPemda();
        $umkmOnly = $this->createProgram($pemda, ['target_participant' => Program::TARGET_UMKM]);
        $mitraOnly = $this->createProgram($pemda, ['target_participant' => Program::TARGET_MITRA]);

        [$umkm] = $this->createUmkmWithBusiness();
        [$mitra] = $this->createMitraWithProfile();

        // Mitra tidak bisa mendaftar program khusus UMKM
        $this->actingAs($mitra)
            ->post(route('programs.apply', $umkmOnly))
            ->assertSessionHasErrors('program');

        // UMKM tidak bisa mendaftar program khusus Mitra Industri
        $this->actingAs($umkm)
            ->post(route('programs.apply', $mitraOnly))
            ->assertSessionHasErrors('program');

        $this->assertDatabaseCount('program_applications', 0);
    }

    #[TestWith(['closed'])]
    #[TestWith(['not_opened'])]
    #[TestWith(['expired'])]
    public function test_cannot_apply_when_program_is_closed_or_outside_registration_schedule(string $scenario): void
    {
        $pemda = $this->createPemda();
        [$umkm] = $this->createUmkmWithBusiness();

        $overrides = match ($scenario) {
            'closed' => ['status' => Program::STATUS_CLOSED],
            'not_opened' => [
                'registration_opens_at' => now()->addDays(2),
                'registration_closes_at' => now()->addDays(5),
            ],
            'expired' => [
                'registration_opens_at' => now()->subDays(10),
                'registration_closes_at' => now()->subDay(),
            ],
        };

        $program = $this->createProgram($pemda, $overrides);

        $this->actingAs($umkm)
            ->post(route('programs.apply', $program))
            ->assertSessionHasErrors('program');

        $this->assertDatabaseCount('program_applications', 0);
    }

    public function test_cannot_apply_when_program_quota_is_already_full(): void
    {
        $pemda = $this->createPemda();
        $program = $this->createProgram($pemda, ['quota' => 1, 'target_participant' => Program::TARGET_UMKM]);

        [, $acceptedBusiness] = $this->createUmkmWithBusiness();
        [$lateUmkm] = $this->createUmkmWithBusiness();

        ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $acceptedBusiness->id,
            'entry_type' => ProgramApplication::ENTRY_APPLICATION,
            'status' => ProgramApplication::STATUS_ACCEPTED,
            'reviewed_by' => $pemda->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($lateUmkm)
            ->post(route('programs.apply', $program))
            ->assertSessionHasErrors('program');

        $this->assertDatabaseCount('program_applications', 1);
    }

    public function test_draft_program_cannot_be_applied_to(): void
    {
        $pemda = $this->createPemda();
        $draft = $this->createProgram($pemda, ['status' => Program::STATUS_DRAFT]);
        [$umkm] = $this->createUmkmWithBusiness();

        $this->actingAs($umkm)
            ->post(route('programs.apply', $draft))
            ->assertNotFound();

        $this->assertDatabaseCount('program_applications', 0);
    }
}
