<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Collaboration;
use App\Models\CollaborationProposal;
use App\Models\CollaborationResult;
use App\Models\CooperationType;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CollaborationResultTest extends TestCase
{
    use RefreshDatabase;

    private CooperationType $coopType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->coopType = CooperationType::create(['name' => 'Digitalisasi & Adopsi Teknologi']);
    }

    private function createUmkm(string $businessName = 'Kopi Aroma Braga'): array
    {
        $user = User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner']);
        $business = Business::create([
            'user_id' => $user->id,
            'business_category_id' => $category->id,
            'name' => $businessName,
            'description' => 'Produsen kopi Kota Bandung.',
            'address' => 'Jl. Braga No. 10',
            'district' => 'Sumur Bandung',
            'subdistrict' => 'Braga',
            'contact_phone' => '081234567890',
            'published_at' => now(),
        ]);

        return [$user, $business];
    }

    private function createMitra(string $orgName = 'PT Telkom Digital'): array
    {
        $user = User::factory()->mitra()->create();
        $profile = PartnerProfile::factory()->create([
            'user_id' => $user->id,
            'organization_name' => $orgName,
        ]);

        return [$user, $profile];
    }

    private function createProposal(
        Business $business,
        PartnerProfile $partner,
        User $initiator,
        string $status = CollaborationProposal::STATUS_ONGOING,
        ?CooperationType $coopType = null
    ): CollaborationProposal {
        return CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $initiator->id,
            'cooperation_type_id' => ($coopType ?? $this->coopType)->id,
            'title' => 'Implementasi Kasir Digital & QRIS',
            'description' => 'Integrasi sistem kasir cloud dan pelatihan operator toko.',
            'status' => $status,
            'responded_at' => $status === CollaborationProposal::STATUS_PENDING ? null : now()->subDays(5),
            'started_at' => in_array($status, [CollaborationProposal::STATUS_ONGOING, CollaborationProposal::STATUS_COMPLETED], true)
                ? now()->subDays(3)
                : null,
            'completed_at' => $status === CollaborationProposal::STATUS_COMPLETED ? now()->subDay() : null,
        ]);
    }

    public function test_guest_cannot_access_collaboration_result_or_pemda_recap(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser);

        $this->get(route('partnerships.result.show', $proposal))->assertRedirect(route('login'));
        $this->post(route('partnerships.result.store', $proposal), [
            'result_summary' => 'Ringkasan hasil kolaborasi dari guest.',
            'activity_realization' => 'Realisasi kegiatan dari guest.',
            'target_achievement' => 'Target tercapai dari guest.',
            'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
        ])->assertRedirect(route('login'));
        $this->get(route('pemda.partnership-results.index'))->assertRedirect(route('login'));
    }

    public function test_unverified_disabled_or_must_change_password_users_are_rejected(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);

        // Akun UMKM belum verifikasi email
        $umkmUser->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($umkmUser)
            ->get(route('partnerships.result.show', $proposal))
            ->assertForbidden();
        $this->actingAs($umkmUser)
            ->post(route('partnerships.result.store', $proposal), [
                'result_summary' => 'Ringkasan hasil kolaborasi tanpa verifikasi email.',
                'activity_realization' => 'Realisasi kegiatan tanpa verifikasi email.',
                'target_achievement' => 'Pencapaian target tanpa verifikasi email.',
                'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
            ])
            ->assertForbidden();

        // Akun UMKM dinonaktifkan
        $umkmUser->forceFill([
            'email_verified_at' => now(),
            'account_status' => User::STATUS_DISABLED,
        ])->save();
        $this->actingAs($umkmUser)
            ->get(route('partnerships.result.show', $proposal))
            ->assertForbidden();

        // Akun Pemda belum ganti password awal / nonaktif / belum verifikasi
        $pemdaUnverified = User::factory()->pemda()->unverified()->create();
        $pemdaMustChange = User::factory()->pemda()->mustChangePassword()->create()->refresh();
        $pemdaDisabled = User::factory()->pemda()->disabled()->create();

        $this->actingAs($pemdaUnverified)
            ->get(route('pemda.partnership-results.index'))
            ->assertForbidden();
        $this->actingAs($pemdaMustChange)
            ->get(route('pemda.partnership-results.index'))
            ->assertForbidden();
        $this->actingAs($pemdaDisabled)
            ->get(route('pemda.partnership-results.index'))
            ->assertRedirect(route('login'));
    }

    public function test_participants_can_record_and_update_collaboration_results_fr_30_1(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [$mitraUser, $partner] = $this->createMitra();
        $outsider = User::factory()->umkm()->create();

        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);

        // UMKM mencatat hasil kolaborasi pertama (upaya forgery recorded_by harus diabaikan)
        $this->actingAs($umkmUser)
            ->post(route('partnerships.result.store', $proposal), [
                'recorded_by' => $outsider->id,
                'result_summary' => 'Sistem kasir cloud dan QRIS aktif di seluruh outlet selama masa kolaborasi.',
                'activity_realization' => 'Pelatihan 6 operator toko, migrasi 120 SKU, dan pendampingan transaksi harian.',
                'target_achievement' => 'Target digitalisasi 100% cabang kedai berhasil dipenuhi tepat waktu.',
                'achievement_status' => CollaborationResult::ACHIEVEMENT_PARTIAL,
                'achievement_percentage' => 85,
                'evaluation_note' => 'Evaluasi sinkronisasi stok offline masih perlu penyempurnaan.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('collaboration_results', [
            'collaboration_proposal_id' => $proposal->id,
            'recorded_by' => $umkmUser->id,
            'updated_by' => $umkmUser->id,
            'achievement_status' => CollaborationResult::ACHIEVEMENT_PARTIAL,
            'achievement_percentage' => 85,
        ]);
        $this->assertDatabaseMissing('collaboration_results', ['recorded_by' => $outsider->id]);
        $this->assertDatabaseHas('audit_logs', [
            'module' => AuditLog::MODULE_COLLABORATION,
            'action' => 'collaboration.result_recorded',
            'auditable_id' => $proposal->id,
            'actor_id' => $umkmUser->id,
        ]);

        // Status berubah menjadi completed -> Mitra memperbarui hasil akhir
        $proposal->update([
            'status' => CollaborationProposal::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        $this->actingAs($mitraUser)
            ->post(route('partnerships.result.store', $proposal), [
                'result_summary' => 'Seluruh modul kasir dan integrasi laporan stok resmi beroperasi penuh.',
                'activity_realization' => 'Evaluasi akhir selesai bersama tim UMKM dengan berita acara serah terima.',
                'target_achievement' => 'Seluruh target kerja sama tercapai 100% sesuai kesepakatan.',
                'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
                'achievement_percentage' => 100,
                'evaluation_note' => 'Siap direkomendasikan untuk perluasan mitra tahap berikutnya.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        // Pencatat awal tetap UMKM, updater menjadi Mitra (tetap 1 baris per proposal)
        $this->assertDatabaseCount('collaboration_results', 1);
        $this->assertDatabaseHas('collaboration_results', [
            'collaboration_proposal_id' => $proposal->id,
            'recorded_by' => $umkmUser->id,
            'updated_by' => $mitraUser->id,
            'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
            'achievement_percentage' => 100,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'module' => AuditLog::MODULE_COLLABORATION,
            'action' => 'collaboration.result_updated',
            'auditable_id' => $proposal->id,
            'actor_id' => $mitraUser->id,
        ]);

        // Halaman detail hasil dan daftar kemitraan menampilkan data terstruktur
        $this->actingAs($umkmUser)
            ->get(route('partnerships.result.show', $proposal))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Result')
                ->where('partnership.can_record_result', true)
                ->where('result.achievement_status', CollaborationResult::ACHIEVEMENT_ACHIEVED)
                ->where('result.achievement_percentage', 100)
                ->where('result.recorder.role', 'umkm')
                ->where('result.updater.role', 'mitra'));

        $this->actingAs($mitraUser)
            ->get(route('partnerships.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Index')
                ->where('partnerships.data.0.can_record_result', true)
                ->where('partnerships.data.0.result.achievement_status', CollaborationResult::ACHIEVEMENT_ACHIEVED));
    }

    public function test_cannot_record_result_on_pending_rejected_accepted_or_terminated_partnerships_br_06(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();

        $ineligibleStatuses = [
            CollaborationProposal::STATUS_PENDING,
            CollaborationProposal::STATUS_REJECTED,
            CollaborationProposal::STATUS_ACCEPTED,
            CollaborationProposal::STATUS_TERMINATED,
        ];

        foreach ($ineligibleStatuses as $status) {
            $proposal = $this->createProposal($business, $partner, $umkmUser, $status);

            $this->actingAs($umkmUser)
                ->post(route('partnerships.result.store', $proposal), [
                    'result_summary' => 'Mencoba mencatat hasil saat status belum memenuhi syarat.',
                    'activity_realization' => 'Realisasi kegiatan percobaan status tidak sah.',
                    'target_achievement' => 'Target percobaan pada status tidak memenuhi syarat.',
                    'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
                ])
                ->assertSessionHasErrors('collaboration_result');
        }

        $this->assertDatabaseCount('collaboration_results', 0);
    }

    public function test_input_validation_enforced_on_collaboration_result(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);

        $this->actingAs($umkmUser)
            ->post(route('partnerships.result.store', $proposal), [
                'result_summary' => 'Pendek',
                'activity_realization' => 'Kecil',
                'target_achievement' => 'Kurang',
                'achievement_status' => 'invalid_status',
                'achievement_percentage' => 120,
            ])
            ->assertSessionHasErrors([
                'result_summary',
                'activity_realization',
                'target_achievement',
                'achievement_status',
                'achievement_percentage',
            ]);

        $this->actingAs($umkmUser)
            ->post(route('partnerships.result.store', $proposal), [
                'result_summary' => 'Ringkasan hasil kolaborasi minimal sepuluh karakter.',
                'activity_realization' => 'Realisasi kegiatan minimal sepuluh karakter.',
                'target_achievement' => 'Pencapaian target minimal sepuluh karakter.',
                'achievement_status' => CollaborationResult::ACHIEVEMENT_PARTIAL,
                'achievement_percentage' => -5,
            ])
            ->assertSessionHasErrors(['achievement_percentage']);

        $this->assertDatabaseCount('collaboration_results', 0);
    }

    public function test_unrelated_umkm_or_mitra_cannot_view_or_record_collaboration_result(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);

        [$thirdUmkm] = $this->createUmkm('UMKM Pihak Ketiga');
        [$thirdMitra] = $this->createMitra('PT Mitra Pihak Ketiga');

        foreach ([$thirdUmkm, $thirdMitra] as $outsider) {
            $this->actingAs($outsider)
                ->get(route('partnerships.result.show', $proposal))
                ->assertForbidden();

            $this->actingAs($outsider)
                ->post(route('partnerships.result.store', $proposal), [
                    'result_summary' => 'Injeksi hasil kolaborasi oleh pihak di luar kemitraan.',
                    'activity_realization' => 'Realisasi kegiatan tidak sah dari pihak ketiga.',
                    'target_achievement' => 'Target pencapaian tidak sah dari pihak ketiga.',
                    'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
                ])
                ->assertForbidden();
        }
    }

    public function test_pemda_can_view_partnership_results_recap_readonly_with_filters_and_br_13_scope(): void
    {
        [$umkmUser, $business] = $this->createUmkm('Batik Trusmi Bandung');
        [$mitraUser, $partner] = $this->createMitra('PT Logistik Nusantara');
        $otherCoopType = CooperationType::create(['name' => 'Distribusi & Rantai Pasok']);

        $completedWithResult = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_COMPLETED, $otherCoopType);
        $ongoingWithoutResult = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING, $this->coopType);
        $pendingProposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_PENDING, $this->coopType);

        CollaborationResult::factory()->create([
            'collaboration_proposal_id' => $completedWithResult->id,
            'recorded_by' => $mitraUser->id,
            'result_summary' => 'Pengiriman produk UMKM menembus 12 gerai ritel Jawa Barat.',
            'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
            'achievement_percentage' => 95,
        ]);

        $pemda = User::factory()->pemda()->create();
        $admin = User::factory()->admin()->create();

        // Pemda berwenang membuka halaman rekap hasil (FR-30.2) — pending tidak boleh ikut terhitung (BR-13)
        $this->actingAs($pemda)
            ->get(route('pemda.partnership-results.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pemda/Partnerships/Results')
                ->where('counts.total_official_partnerships', 2)
                ->where('counts.recorded_results', 1)
                ->where('counts.achieved_results', 1)
                ->where('counts.completed_partnerships', 1)
                ->has('partnerships.data', 2)
                ->has('cooperation_summary', 2));

        // Filter Pemda berdasarkan capaian & jenis kerja sama bekerja akurat
        $this->actingAs($pemda)
            ->get(route('pemda.partnership-results.index', [
                'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
                'cooperation_type_id' => $otherCoopType->id,
                'search' => 'Batik',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pemda/Partnerships/Results')
                ->has('partnerships.data', 1)
                ->where('partnerships.data.0.id', $completedWithResult->id)
                ->where('partnerships.data.0.result.achievement_percentage', 95)
                ->missing('partnerships.data.0.business.contact_phone'));

        // Pemda dapat membuka detail hasil kemitraan resmi (hanya-baca)
        $this->actingAs($pemda)
            ->get(route('partnerships.result.show', $completedWithResult))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Result')
                ->where('partnership.can_record_result', false)
                ->where('result.achievement_status', CollaborationResult::ACHIEVEMENT_ACHIEVED));

        // Pemda dilarang melihat proposal pending yang belum menjadi kemitraan resmi (BR-13)
        $this->actingAs($pemda)
            ->get(route('partnerships.result.show', $pendingProposal))
            ->assertForbidden();

        // Pemda dilarang mencatat atau mengubah hasil kolaborasi (hanya pihak bermitra, FR-30.1)
        $this->actingAs($pemda)
            ->post(route('partnerships.result.store', $ongoingWithoutResult), [
                'result_summary' => 'Pemda mencoba menginput hasil kolaborasi milik UMKM.',
                'activity_realization' => 'Realisasi kegiatan yang tidak berhak ditulis Pemda.',
                'target_achievement' => 'Target yang tidak berhak ditulis Pemda.',
                'achievement_status' => CollaborationResult::ACHIEVEMENT_ACHIEVED,
            ])
            ->assertForbidden();

        // Role selain Pemda dilarang membuka route rekap Pemda
        foreach ([$umkmUser, $mitraUser, $admin] as $nonPemda) {
            $this->actingAs($nonPemda)
                ->get(route('pemda.partnership-results.index'))
                ->assertForbidden();
        }
    }

    public function test_result_page_falls_back_to_collaboration_agreement_details(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();

        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);
        Collaboration::create([
            'collaboration_proposal_id' => $proposal->id,
            'cooperation_type_id' => $proposal->cooperation_type_id,
            'created_by' => $umkmUser->id,
            'agreement_summary' => 'Ringkasan kesepakatan dari tabel collaborations.',
            'target_kpi' => 'Target distribusi 500 paket per bulan',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'status' => Collaboration::STATUS_ONGOING,
        ]);

        $this->actingAs($umkmUser)
            ->get(route('partnerships.result.show', $proposal))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Result')
                ->where('partnership.agreement_summary', 'Ringkasan kesepakatan dari tabel collaborations.')
                ->where('partnership.target_goals', 'Target distribusi 500 paket per bulan'));
    }
}
