<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProgramManagementTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        $base = now()->startOfMinute();

        return array_merge([
            'title' => 'Pelatihan Digital Marketing UMKM Bandung',
            'category' => 'Pelatihan',
            'description' => 'Pelatihan intensif pemasaran digital dan optimalisasi marketplace bagi pelaku UMKM.',
            'target_participant' => Program::TARGET_UMKM,
            'requirements' => "1. Usaha aktif di Kota Bandung.\n2. Memiliki akun WhatsApp Bisnis.",
            'location' => 'Bandung Creative Hub, Jl. Laswi No. 7',
            'quota' => 40,
            'registration_opens_at' => $base->copy()->addDays(1)->toDateTimeString(),
            'registration_closes_at' => $base->copy()->addDays(7)->toDateTimeString(),
            'starts_at' => $base->copy()->addDays(10)->toDateTimeString(),
            'ends_at' => $base->copy()->addDays(12)->toDateTimeString(),
            'status' => Program::STATUS_DRAFT,
        ], $overrides);
    }

    private function createProgram(User $pemda, array $overrides = []): Program
    {
        $base = now()->startOfMinute();

        return Program::create(array_merge([
            'created_by' => $pemda->id,
            'title' => 'Program Pembinaan Awal',
            'category' => 'Inkubasi',
            'description' => 'Deskripsi program pembinaan UMKM.',
            'target_participant' => Program::TARGET_UMKM,
            'requirements' => 'Memiliki usaha aktif.',
            'location' => 'Sentra UMKM Kota Bandung',
            'quota' => 25,
            'registration_opens_at' => $base->copy()->subDay(),
            'registration_closes_at' => $base->copy()->addDays(5),
            'starts_at' => $base->copy()->addDays(7),
            'ends_at' => $base->copy()->addDays(14),
            'status' => Program::STATUS_DRAFT,
        ], $overrides));
    }

    private function createBusiness(): Business
    {
        $umkm = User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner & Pangan']);

        return Business::create([
            'user_id' => $umkm->id,
            'business_category_id' => $category->id,
            'name' => 'Usaha '.$umkm->name,
        ]);
    }

    // =========================================================================
    // 1. OTORISASI ROLE PEMDA & KONTROL AKSES
    // =========================================================================

    public function test_guest_cannot_access_pemda_program_endpoints(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda);

        $this->get(route('pemda.programs.index'))->assertRedirect(route('login'));
        $this->post(route('pemda.programs.store'), $this->validPayload())->assertRedirect(route('login'));
        $this->put(route('pemda.programs.update', $program), $this->validPayload())->assertRedirect(route('login'));
        $this->patch(route('pemda.programs.status', $program), ['status' => Program::STATUS_PUBLISHED])->assertRedirect(route('login'));
        $this->delete(route('pemda.programs.destroy', $program))->assertRedirect(route('login'));

        $this->getJson(route('pemda.programs.index'))->assertStatus(401);
    }

    #[TestWith(['umkm'])]
    #[TestWith(['mitra'])]
    #[TestWith(['admin'])]
    public function test_non_pemda_roles_are_forbidden_from_managing_programs(string $role): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda);
        $actor = User::factory()->create(['role' => $role]);

        $this->actingAs($actor)->get(route('pemda.programs.index'))->assertStatus(403);
        $this->actingAs($actor)->post(route('pemda.programs.store'), $this->validPayload())->assertStatus(403);
        $this->actingAs($actor)->put(route('pemda.programs.update', $program), $this->validPayload())->assertStatus(403);
        $this->actingAs($actor)->patch(route('pemda.programs.status', $program), ['status' => Program::STATUS_PUBLISHED])->assertStatus(403);
        $this->actingAs($actor)->delete(route('pemda.programs.destroy', $program))->assertStatus(403);
    }

    public function test_disabled_pemda_account_is_rejected_and_logged_out(): void
    {
        $disabledPemda = User::factory()->pemda()->disabled()->create();

        $this->actingAs($disabledPemda)
            ->get(route('pemda.programs.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pemda_with_must_change_password_is_denied_until_password_updated(): void
    {
        $pemda = User::factory()->pemda()->mustChangePassword()->create();

        $this->actingAs($pemda)->get(route('pemda.programs.index'))->assertStatus(403);
        $this->actingAs($pemda)->post(route('pemda.programs.store'), $this->validPayload())->assertStatus(403);
    }

    // =========================================================================
    // 2. FR-13.1: MEMBUAT, MELIHAT, MEMFILTER, DAN MENGUBAH PROGRAM/EVENT
    // =========================================================================

    public function test_pemda_can_view_program_management_page_and_filter_programs(): void
    {
        $pemda = User::factory()->pemda()->create();
        $this->createProgram($pemda, [
            'title' => 'Inkubasi Kopi Bandung',
            'category' => 'Inkubasi',
            'target_participant' => Program::TARGET_UMKM,
            'status' => Program::STATUS_PUBLISHED,
        ]);
        $this->createProgram($pemda, [
            'title' => 'Business Matching Mitra Industri',
            'category' => 'Business Matching',
            'target_participant' => Program::TARGET_BOTH,
            'status' => Program::STATUS_CLOSED,
        ]);

        $this->actingAs($pemda)
            ->get(route('pemda.programs.index', [
                'search' => 'Matching',
                'status' => Program::STATUS_CLOSED,
                'target' => Program::TARGET_BOTH,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pemda/Programs/Index')
                ->has('programs.data', 1)
                ->where('programs.data.0.title', 'Business Matching Mitra Industri')
                ->where('summary.total', 2)
                ->where('summary.published', 1)
                ->where('summary.closed', 1)
            );
    }

    public function test_pemda_can_create_program_with_category_target_requirements_schedule_and_quota(): void
    {
        $pemda = User::factory()->pemda()->create();
        $payload = $this->validPayload([
            'target_participant' => Program::TARGET_BOTH,
            'status' => Program::STATUS_PUBLISHED,
        ]);

        $this->actingAs($pemda)
            ->post(route('pemda.programs.store'), $payload)
            ->assertRedirect(route('pemda.programs.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('programs', [
            'created_by' => $pemda->id,
            'title' => $payload['title'],
            'category' => 'Pelatihan',
            'target_participant' => Program::TARGET_BOTH,
            'quota' => 40,
            'status' => Program::STATUS_PUBLISHED,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $pemda->id,
            'module' => AuditLog::MODULE_PROGRAM,
            'action' => 'program.created',
        ]);
    }

    public function test_another_pemda_officer_can_update_program_details(): void
    {
        $creator = User::factory()->pemda()->create();
        $otherPemda = User::factory()->pemda()->create();
        $program = $this->createProgram($creator);

        $updatedPayload = $this->validPayload([
            'title' => 'Ekspor UMKM Go Global 2026',
            'category' => 'Business Matching',
            'target_participant' => Program::TARGET_MITRA,
            'requirements' => 'Minimal omzet 6 bulan terakhir.',
            'quota' => 60,
            'status' => Program::STATUS_PUBLISHED,
        ]);

        $this->actingAs($otherPemda)
            ->put(route('pemda.programs.update', $program), $updatedPayload)
            ->assertRedirect(route('pemda.programs.index'))
            ->assertSessionHasNoErrors();

        $program->refresh();
        $this->assertSame('Ekspor UMKM Go Global 2026', $program->title);
        $this->assertSame('Business Matching', $program->category);
        $this->assertSame(Program::TARGET_MITRA, $program->target_participant);
        $this->assertSame('Minimal omzet 6 bulan terakhir.', $program->requirements);
        $this->assertSame(60, $program->quota);
        $this->assertSame(Program::STATUS_PUBLISHED, $program->status);
    }

    // =========================================================================
    // 3. VALIDASI KUOTA (BOUNDARY & INTEGRITAS PESERTA DITERIMA)
    // =========================================================================

    #[TestWith([0])]
    #[TestWith([-5])]
    #[TestWith(['abc'])]
    #[TestWith([12.5])]
    public function test_quota_must_be_a_positive_integer_on_create_and_update(mixed $invalidQuota): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, ['quota' => 20]);

        $this->actingAs($pemda)
            ->post(route('pemda.programs.store'), $this->validPayload(['quota' => $invalidQuota]))
            ->assertSessionHasErrors('quota');

        $this->actingAs($pemda)
            ->put(route('pemda.programs.update', $program), $this->validPayload(['quota' => $invalidQuota]))
            ->assertSessionHasErrors('quota');

        $this->assertSame(20, $program->fresh()->quota);
    }

    public function test_quota_cannot_be_reduced_below_accepted_participants_count(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, ['quota' => 10, 'status' => Program::STATUS_PUBLISHED]);

        // 2 peserta diterima, 1 peserta pending (tidak dihitung sebagai pengisi kuota tetap)
        ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $this->createBusiness()->id,
            'status' => ProgramApplication::STATUS_ACCEPTED,
            'reviewed_by' => $pemda->id,
            'reviewed_at' => now(),
        ]);
        ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $this->createBusiness()->id,
            'status' => ProgramApplication::STATUS_CONFIRMED,
            'reviewed_by' => $pemda->id,
            'reviewed_at' => now(),
        ]);
        ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $this->createBusiness()->id,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        // Gagal jika diturunkan ke 1 (< 2 peserta diterima/terkonfirmasi)
        $this->actingAs($pemda)
            ->put(route('pemda.programs.update', $program), $this->validPayload(['quota' => 1]))
            ->assertSessionHasErrors('quota');

        $this->assertSame(10, $program->fresh()->quota);

        // Berhasil jika tepat di batas minimum (= 2)
        $this->actingAs($pemda)
            ->put(route('pemda.programs.update', $program), $this->validPayload(['quota' => 2]))
            ->assertRedirect(route('pemda.programs.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $program->fresh()->quota);
    }

    // =========================================================================
    // 4. VALIDASI JADWAL PENDAFTARAN & PELAKSANAAN
    // =========================================================================

    public function test_registration_close_date_must_be_after_open_date(): void
    {
        $pemda = User::factory()->pemda()->create();
        $base = now()->startOfMinute();

        // Sama persis
        $this->actingAs($pemda)
            ->post(route('pemda.programs.store'), $this->validPayload([
                'registration_opens_at' => $base->copy()->addDays(5)->toDateTimeString(),
                'registration_closes_at' => $base->copy()->addDays(5)->toDateTimeString(),
            ]))
            ->assertSessionHasErrors('registration_closes_at');

        // Lebih awal dari buka pendaftaran
        $this->actingAs($pemda)
            ->post(route('pemda.programs.store'), $this->validPayload([
                'registration_opens_at' => $base->copy()->addDays(5)->toDateTimeString(),
                'registration_closes_at' => $base->copy()->addDays(3)->toDateTimeString(),
            ]))
            ->assertSessionHasErrors('registration_closes_at');
    }

    public function test_event_start_and_end_schedule_must_follow_chronological_order(): void
    {
        $pemda = User::factory()->pemda()->create();
        $base = now()->startOfMinute();

        // starts_at sebelum registration_closes_at ditolak
        $this->actingAs($pemda)
            ->post(route('pemda.programs.store'), $this->validPayload([
                'registration_opens_at' => $base->copy()->addDays(1)->toDateTimeString(),
                'registration_closes_at' => $base->copy()->addDays(7)->toDateTimeString(),
                'starts_at' => $base->copy()->addDays(6)->toDateTimeString(),
                'ends_at' => $base->copy()->addDays(10)->toDateTimeString(),
            ]))
            ->assertSessionHasErrors('starts_at');

        // ends_at sama dengan atau sebelum starts_at ditolak
        $this->actingAs($pemda)
            ->post(route('pemda.programs.store'), $this->validPayload([
                'registration_opens_at' => $base->copy()->addDays(1)->toDateTimeString(),
                'registration_closes_at' => $base->copy()->addDays(7)->toDateTimeString(),
                'starts_at' => $base->copy()->addDays(8)->toDateTimeString(),
                'ends_at' => $base->copy()->addDays(8)->toDateTimeString(),
            ]))
            ->assertSessionHasErrors('ends_at');

        // starts_at tepat sama dengan registration_closes_at diizinkan (boundary)
        $this->actingAs($pemda)
            ->post(route('pemda.programs.store'), $this->validPayload([
                'registration_opens_at' => $base->copy()->addDays(1)->toDateTimeString(),
                'registration_closes_at' => $base->copy()->addDays(7)->toDateTimeString(),
                'starts_at' => $base->copy()->addDays(7)->toDateTimeString(),
                'ends_at' => $base->copy()->addDays(9)->toDateTimeString(),
            ]))
            ->assertRedirect(route('pemda.programs.index'))
            ->assertSessionHasNoErrors();
    }

    public function test_invalid_target_participant_is_rejected(): void
    {
        $pemda = User::factory()->pemda()->create();

        $this->actingAs($pemda)
            ->post(route('pemda.programs.store'), $this->validPayload([
                'target_participant' => 'publik',
            ]))
            ->assertSessionHasErrors('target_participant');
    }

    // =========================================================================
    // 5. FR-13.2: PUBLIKASI, BUKA/TUTUP PENDAFTARAN & HAPUS PROGRAM
    // =========================================================================

    public function test_pemda_can_publish_close_reopen_and_unpublish_program_registration(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, ['status' => Program::STATUS_DRAFT]);

        // 1. Draft -> Published (Publikasikan & Buka Pendaftaran)
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.status', $program), ['status' => Program::STATUS_PUBLISHED])
            ->assertRedirect(route('pemda.programs.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(Program::STATUS_PUBLISHED, $program->fresh()->status);
        $this->assertTrue($program->fresh()->isRegistrationOpen());

        // 2. Published -> Closed (Tutup Pendaftaran)
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.status', $program), ['status' => Program::STATUS_CLOSED])
            ->assertRedirect(route('pemda.programs.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(Program::STATUS_CLOSED, $program->fresh()->status);
        $this->assertFalse($program->fresh()->isRegistrationOpen());

        // 3. Closed -> Published (Buka Kembali Pendaftaran)
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.status', $program), ['status' => Program::STATUS_PUBLISHED])
            ->assertRedirect(route('pemda.programs.index'));

        $this->assertSame(Program::STATUS_PUBLISHED, $program->fresh()->status);

        // 4. Published -> Draft
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.status', $program), ['status' => Program::STATUS_DRAFT])
            ->assertRedirect(route('pemda.programs.index'));

        $this->assertSame(Program::STATUS_DRAFT, $program->fresh()->status);

        // Invalid status ditolak
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.status', $program), ['status' => 'archived'])
            ->assertSessionHasErrors('status');
    }

    public function test_pemda_can_delete_empty_program_but_cannot_delete_program_with_applicants(): void
    {
        $pemda = User::factory()->pemda()->create();
        $emptyProgram = $this->createProgram($pemda, ['title' => 'Program Kosong']);
        $activeProgram = $this->createProgram($pemda, ['title' => 'Program Ada Pendaftar']);

        ProgramApplication::create([
            'program_id' => $activeProgram->id,
            'business_id' => $this->createBusiness()->id,
            'status' => ProgramApplication::STATUS_PENDING,
        ]);

        // Gagal menghapus program yang memiliki pendaftar
        $this->actingAs($pemda)
            ->delete(route('pemda.programs.destroy', $activeProgram))
            ->assertSessionHasErrors('program');
        $this->assertDatabaseHas('programs', ['id' => $activeProgram->id]);

        // Berhasil menghapus program yang belum memiliki pendaftar
        $this->actingAs($pemda)
            ->delete(route('pemda.programs.destroy', $emptyProgram))
            ->assertRedirect(route('pemda.programs.index'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('programs', ['id' => $emptyProgram->id]);
    }
}
