<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\PartnerProfile;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\User;
use App\Services\Program\ProgramParticipantService;
use App\Services\Program\ProgramSelectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProgramParticipantQuotaTest extends TestCase
{
    use RefreshDatabase;

    private function createProgram(User $pemda, int $quota = 6): Program
    {
        $base = now()->startOfMinute();

        return Program::create([
            'created_by' => $pemda->id,
            'title' => 'Forum Kemitraan Daerah & VIP 2026',
            'category' => 'Business Matching',
            'description' => 'Program sinergi UMKM dan mitra industri tingkat daerah.',
            'target_participant' => Program::TARGET_BOTH,
            'requirements' => 'Usaha aktif atau mitra terdaftar.',
            'location' => 'Pendopo Kota Bandung',
            'quota' => $quota,
            'registration_opens_at' => $base->copy()->subDays(2),
            'registration_closes_at' => $base->copy()->addDays(5),
            'starts_at' => $base->copy()->addDays(7),
            'ends_at' => $base->copy()->addDays(14),
            'status' => Program::STATUS_PUBLISHED,
        ]);
    }

    /**
     * @return array{user: User, business: Business, entry: ProgramApplication}
     */
    private function createUmkmEntry(
        Program $program,
        string $entryType = ProgramApplication::ENTRY_APPLICATION,
        string $status = ProgramApplication::STATUS_PENDING,
        ?User $inviter = null
    ): array {
        $user = User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner & Pangan']);
        $business = Business::create([
            'user_id' => $user->id,
            'business_category_id' => $category->id,
            'name' => 'UMKM '.$user->name,
            'district' => 'Coblong',
            'subdistrict' => 'Dago',
            'contact_phone' => '08123456789',
        ]);

        $entry = ProgramApplication::create([
            'program_id' => $program->id,
            'business_id' => $business->id,
            'entry_type' => $entryType,
            'invited_by' => $entryType === ProgramApplication::ENTRY_VIP_INVITATION ? $inviter?->id : null,
            'application_note' => $entryType === ProgramApplication::ENTRY_VIP_INVITATION
                ? 'Undangan khusus pelaku unggulan.'
                : 'Pendaftaran umum program daerah.',
            'status' => $status,
        ]);

        return ['user' => $user, 'business' => $business, 'entry' => $entry];
    }

    /**
     * @return array{user: User, partner: PartnerProfile, entry: ProgramApplication}
     */
    private function createMitraEntry(
        Program $program,
        string $entryType = ProgramApplication::ENTRY_APPLICATION,
        string $status = ProgramApplication::STATUS_PENDING,
        ?User $inviter = null
    ): array {
        $user = User::factory()->mitra()->create();
        $partner = PartnerProfile::create([
            'user_id' => $user->id,
            'organization_name' => 'PT Mitra '.$user->name,
            'industry' => 'Manufaktur & Retail',
            'contact_phone' => '022-87654321',
        ]);

        $entry = ProgramApplication::create([
            'program_id' => $program->id,
            'partner_profile_id' => $partner->id,
            'entry_type' => $entryType,
            'invited_by' => $entryType === ProgramApplication::ENTRY_VIP_INVITATION ? $inviter?->id : null,
            'application_note' => $entryType === ProgramApplication::ENTRY_VIP_INVITATION
                ? 'Undangan VIP mitra strategis.'
                : 'Minat kolaborasi rantai pasok.',
            'status' => $status,
        ]);

        return ['user' => $user, 'partner' => $partner, 'entry' => $entry];
    }

    // =========================================================================
    // 1. OTORISASI ROLE PEMDA PADA MANAJEMEN TERPADU PESERTA & KUOTA
    // =========================================================================

    public function test_guest_cannot_access_unified_participant_endpoint(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda);

        $this->get(route('pemda.programs.participants.index', $program))
            ->assertRedirect(route('login'));
    }

    #[TestWith(['umkm'])]
    #[TestWith(['mitra'])]
    #[TestWith(['admin'])]
    public function test_non_pemda_roles_cannot_access_unified_participant_endpoint(string $role): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda);
        $actor = User::factory()->create(['role' => $role]);

        $this->actingAs($actor)
            ->get(route('pemda.programs.participants.index', $program))
            ->assertForbidden();
    }

    public function test_pemda_requiring_password_change_or_disabled_cannot_access_unified_participants(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda);

        $mustChange = User::factory()->pemda()->mustChangePassword()->create();
        $this->actingAs($mustChange)
            ->get(route('pemda.programs.participants.index', $program))
            ->assertForbidden();

        $disabled = User::factory()->pemda()->disabled()->create();
        $this->actingAs($disabled)
            ->get(route('pemda.programs.participants.index', $program))
            ->assertRedirect(route('login'));
    }

    // =========================================================================
    // 2. AGREGASI TERPADU (TERDAFTAR, DITERIMA, TERKONFIRMASI VS KUOTA)
    // =========================================================================

    public function test_unified_aggregation_counts_registered_accepted_and_confirmed_vs_quota(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 6);

        // Jalur pendaftaran umum: 1 accepted, 1 pending, 1 rejected
        $this->createUmkmEntry($program, ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_ACCEPTED);
        $this->createMitraEntry($program, ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_PENDING);
        $this->createUmkmEntry($program, ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_REJECTED);

        // Jalur undangan VIP: 2 confirmed (1 UMKM, 1 Mitra), 1 pending (Mitra), 1 rejected (UMKM)
        $this->createUmkmEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_CONFIRMED, $pemda);
        $this->createMitraEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_CONFIRMED, $pemda);
        $this->createMitraEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_PENDING, $pemda);
        $this->createUmkmEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_REJECTED, $pemda);

        // Total terdaftar = 7, diterima seleksi = 1, terkonfirmasi VIP = 2, terisi = 3 dari 6 (50%)
        $this->actingAs($pemda)
            ->get(route('pemda.programs.participants.index', $program))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pemda/Programs/Applicants')
                ->where('activeView', 'attendance')
                ->has('attendanceRoster', 3)
                ->where('summary.total', 7)
                ->where('summary.registered', 7)
                ->where('summary.accepted_only', 1)
                ->where('summary.confirmed', 2)
                ->where('summary.occupied_quota', 3)
                ->where('summary.accepted', 3)
                ->where('summary.pending', 2)
                ->where('summary.rejected', 2)
                ->where('summary.quota', 6)
                ->where('summary.remaining_quota', 3)
                ->where('summary.occupancy_percent', 50)
                ->where('summary.accepted_percent', 17)
                ->where('summary.confirmed_percent', 33)
                ->where('summary.is_quota_full', false)
                ->where('summary.application_registered', 3)
                ->where('summary.vip_invited', 4)
                ->where('summary.umkm_count', 4)
                ->where('summary.mitra_count', 3)
                ->where('summary.entry_type_breakdown.application.accepted', 1)
                ->where('summary.entry_type_breakdown.application.pending', 1)
                ->where('summary.entry_type_breakdown.application.rejected', 1)
                ->where('summary.entry_type_breakdown.vip_invitation.confirmed', 2)
                ->where('summary.entry_type_breakdown.vip_invitation.pending', 1)
                ->where('summary.entry_type_breakdown.vip_invitation.rejected', 1)
            );

        // Batch aggregation di /pemda/programs tetap konsisten tanpa N+1
        $this->actingAs($pemda)
            ->get(route('pemda.programs.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('programs.data.0.applications_count', 7)
                ->where('programs.data.0.accepted_only_count', 1)
                ->where('programs.data.0.confirmed_count', 2)
                ->where('programs.data.0.accepted_count', 3)
                ->where('programs.data.0.remaining_quota', 3)
            );
    }

    public function test_pemda_can_filter_unified_list_by_entry_type_and_attending_status(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 5);

        $this->createUmkmEntry($program, ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_ACCEPTED);
        $this->createMitraEntry($program, ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_PENDING);
        $this->createUmkmEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_CONFIRMED, $pemda);
        $this->createMitraEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_PENDING, $pemda);

        // Filter jalur undangan VIP saja
        $this->actingAs($pemda)
            ->getJson(route('pemda.programs.applicants.index', [
                'program' => $program->id,
                'entry_type' => ProgramApplication::ENTRY_VIP_INVITATION,
            ]))
            ->assertOk()
            ->assertJsonCount(2, 'applications.data')
            ->assertJsonPath('applications.data.0.entry_type', ProgramApplication::ENTRY_VIP_INVITATION);

        // Filter status 'attending' menyatukan accepted + confirmed lintas jalur
        $this->actingAs($pemda)
            ->getJson(route('pemda.programs.applicants.index', [
                'program' => $program->id,
                'status' => 'attending',
            ]))
            ->assertOk()
            ->assertJsonCount(2, 'applications.data')
            ->assertJsonCount(2, 'attendanceRoster');
    }

    // =========================================================================
    // 3. KONSISTENSI PERHITUNGAN PADA OPERASI PARALEL SELEKSI & KONFIRMASI VIP
    // =========================================================================

    public function test_quota_and_participant_counts_stay_consistent_across_interleaved_selection_and_vip_rsvp(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 3);

        $app1 = $this->createUmkmEntry($program, ProgramApplication::ENTRY_APPLICATION);
        $app2 = $this->createMitraEntry($program, ProgramApplication::ENTRY_APPLICATION);
        $app3 = $this->createUmkmEntry($program, ProgramApplication::ENTRY_APPLICATION);
        $vip1 = $this->createUmkmEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_PENDING, $pemda);
        $vip2 = $this->createMitraEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_PENDING, $pemda);

        $participantService = app(ProgramParticipantService::class);
        $selectionService = app(ProgramSelectionService::class);

        // 1. Pemda menerima app1 (1/3 terisi)
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $app1['entry']]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertRedirect();

        // 2. VIP-1 mengonfirmasi hadir di tengah proses seleksi (2/3 terisi)
        $this->actingAs($vip1['user'])
            ->patch(route('program-invitations.respond', $vip1['entry']), [
                'status' => ProgramApplication::STATUS_CONFIRMED,
            ])
            ->assertRedirect();

        $midSummary = $participantService->summarizeQuota($program, lockProgram: true);
        $this->assertSame(5, $midSummary['registered']);
        $this->assertSame(1, $midSummary['accepted_only']);
        $this->assertSame(1, $midSummary['confirmed']);
        $this->assertSame(2, $midSummary['occupied_quota']);
        $this->assertSame(1, $midSummary['remaining_quota']);
        $this->assertFalse($midSummary['is_quota_full']);

        // 3. Upaya bulk accept untuk app2 & app3 (butuh 2 kursi padahal sisa 1) harus ditolak secara atomik
        try {
            $selectionService->decideBulk(
                $pemda,
                $program,
                [$app2['entry']->id, $app3['entry']->id],
                ProgramApplication::STATUS_ACCEPTED,
                'Percobaan melebihi kuota tersisa'
            );
            $this->fail('Seharusnya bulk selection melebihi sisa kuota ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('application_ids', $e->errors());
        }

        // Pastikan app2 & app3 tetap pending setelah rollback transaksi
        $this->assertSame(ProgramApplication::STATUS_PENDING, $app2['entry']->fresh()->status);
        $this->assertSame(ProgramApplication::STATUS_PENDING, $app3['entry']->fresh()->status);

        // 4. Terima app2 satu saja sehingga kuota tepat penuh (3/3)
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $app2['entry']]), [
                'status' => ProgramApplication::STATUS_ACCEPTED,
            ])
            ->assertRedirect();

        // 5. VIP-2 mencoba konfirmasi saat kuota 3/3 penuh -> harus gagal dan tetap pending
        $this->actingAs($vip2['user'])
            ->from(route('program-invitations.index'))
            ->patch(route('program-invitations.respond', $vip2['entry']), [
                'status' => ProgramApplication::STATUS_CONFIRMED,
            ])
            ->assertRedirect(route('program-invitations.index'))
            ->assertSessionHasErrors('decision');

        $this->assertSame(ProgramApplication::STATUS_PENDING, $vip2['entry']->fresh()->status);

        // 6. Pemda menolak app2 (membebaskan 1 kursi kembali menjadi 2/3)
        $this->actingAs($pemda)
            ->patch(route('pemda.programs.applicants.decide', [$program, $app2['entry']]), [
                'status' => ProgramApplication::STATUS_REJECTED,
                'review_note' => 'Slot dialihkan.',
            ])
            ->assertRedirect();

        // 7. Kini VIP-2 bisa mengonfirmasi hadir -> kembali 3/3 penuh (1 diterima + 2 terkonfirmasi)
        $this->actingAs($vip2['user'])
            ->patch(route('program-invitations.respond', $vip2['entry']), [
                'status' => ProgramApplication::STATUS_CONFIRMED,
            ])
            ->assertRedirect();

        $finalSummary = $participantService->summarizeQuota($program, lockProgram: true);
        $this->assertSame(5, $finalSummary['registered']);
        $this->assertSame(1, $finalSummary['accepted_only']);
        $this->assertSame(2, $finalSummary['confirmed']);
        $this->assertSame(3, $finalSummary['occupied_quota']);
        $this->assertSame(0, $finalSummary['remaining_quota']);
        $this->assertSame(1, $finalSummary['pending']);
        $this->assertSame(1, $finalSummary['rejected']);
        $this->assertTrue($finalSummary['is_quota_full']);
        $this->assertSame(100, $finalSummary['occupancy_percent']);

        // Daftar hadir gabungan konsisten memuat tepat 3 peserta (app1, vip1, vip2)
        $roster = $participantService->unifiedAttendanceRoster($program);
        $this->assertCount(3, $roster);
        $this->assertEqualsCanonicalizing(
            [$app1['entry']->id, $vip1['entry']->id, $vip2['entry']->id],
            array_column($roster, 'id')
        );
    }

    public function test_applicants_endpoint_exposes_distinct_vip_rsvp_status_labels_and_can_decide_flags(): void
    {
        $pemda = User::factory()->pemda()->create();
        $program = $this->createProgram($pemda, quota: 6);

        $regularPending = $this->createUmkmEntry($program, ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_PENDING);
        $regularAccepted = $this->createMitraEntry($program, ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_ACCEPTED);
        $vipPending = $this->createUmkmEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_PENDING, $pemda);
        $vipConfirmed = $this->createMitraEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_CONFIRMED, $pemda);
        $vipRejected = $this->createUmkmEntry($program, ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_REJECTED, $pemda);

        $response = $this->actingAs($pemda)
            ->getJson(route('pemda.programs.applicants.index', $program))
            ->assertOk();

        $itemsById = collect($response->json('applications.data'))->keyBy('id');

        $this->assertSame('Menunggu seleksi', $itemsById[$regularPending['entry']->id]['status_label']);
        $this->assertFalse($itemsById[$regularPending['entry']->id]['is_vip']);
        $this->assertTrue($itemsById[$regularPending['entry']->id]['can_decide']);

        $this->assertSame('Diterima', $itemsById[$regularAccepted['entry']->id]['status_label']);
        $this->assertTrue($itemsById[$regularAccepted['entry']->id]['can_decide']);

        $this->assertSame('Menunggu konfirmasi (RSVP)', $itemsById[$vipPending['entry']->id]['status_label']);
        $this->assertTrue($itemsById[$vipPending['entry']->id]['is_vip']);
        $this->assertFalse($itemsById[$vipPending['entry']->id]['can_decide']);

        $this->assertSame('Hadir (VIP)', $itemsById[$vipConfirmed['entry']->id]['status_label']);
        $this->assertTrue($itemsById[$vipConfirmed['entry']->id]['is_vip']);
        $this->assertFalse($itemsById[$vipConfirmed['entry']->id]['can_decide']);

        $this->assertSame('Menolak undangan', $itemsById[$vipRejected['entry']->id]['status_label']);
        $this->assertTrue($itemsById[$vipRejected['entry']->id]['is_vip']);
        $this->assertFalse($itemsById[$vipRejected['entry']->id]['can_decide']);
    }
}
