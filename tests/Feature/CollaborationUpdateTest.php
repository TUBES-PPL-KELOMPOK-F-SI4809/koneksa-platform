<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Collaboration;
use App\Models\CollaborationProposal;
use App\Models\CollaborationUpdate;
use App\Models\CooperationType;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CollaborationUpdateTest extends TestCase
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
        string $status = CollaborationProposal::STATUS_ONGOING
    ): CollaborationProposal {
        return CollaborationProposal::create([
            'business_id' => $business->id,
            'partner_profile_id' => $partner->id,
            'initiated_by' => $initiator->id,
            'cooperation_type_id' => $this->coopType->id,
            'title' => 'Implementasi Kasir Digital & QRIS',
            'description' => 'Integrasi sistem kasir cloud dan pelatihan operator toko.',
            'status' => $status,
            'responded_at' => $status === CollaborationProposal::STATUS_PENDING ? null : now()->subDays(2),
            'started_at' => in_array($status, [CollaborationProposal::STATUS_ONGOING, CollaborationProposal::STATUS_COMPLETED], true)
                ? now()->subDay()
                : null,
            'completed_at' => $status === CollaborationProposal::STATUS_COMPLETED ? now() : null,
        ]);
    }

    public function test_guest_cannot_view_or_post_collaboration_updates(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser);

        $this->get(route('partnerships.updates.index', $proposal))->assertRedirect(route('login'));
        $this->post(route('partnerships.updates.store', $proposal), [
            'activity_title' => 'Progres Awal',
            'progress_note' => 'Catatan perkembangan awal oleh guest.',
            'progress_percentage' => 20,
        ])->assertRedirect(route('login'));
    }

    public function test_active_partnership_participants_can_add_updates_and_view_chronological_timeline_fr_25(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [$mitraUser, $partner] = $this->createMitra();
        $otherUser = User::factory()->umkm()->create();

        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);

        // UMKM mencatat progres pertama (termasuk upaya forgery created_by harus diabaikan)
        $this->actingAs($umkmUser)
            ->post(route('partnerships.updates.store', $proposal), [
                'created_by' => $otherUser->id,
                'activity_title' => 'Kickoff & Pendataan Perangkat Kasir',
                'progress_note' => 'Tim kedai telah menyerahkan daftar SKU produk dan jadwal instalasi.',
                'progress_percentage' => 30,
                'attachment_path' => 'https://drive.example.com/berita-acara-1',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        // Mitra mencatat progres kedua
        $this->actingAs($mitraUser)
            ->post(route('partnerships.updates.store', $proposal), [
                'activity_title' => 'Instalasi POS Cloud & Pelatihan Staf',
                'progress_note' => 'Perangkat kasir cloud dan QRIS dinamis telah aktif dan diuji coba.',
                'progress_percentage' => 75,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('collaboration_updates', [
            'collaboration_proposal_id' => $proposal->id,
            'created_by' => $umkmUser->id,
            'activity_title' => 'Kickoff & Pendataan Perangkat Kasir',
            'progress_percentage' => 30,
        ]);
        $this->assertDatabaseMissing('collaboration_updates', ['created_by' => $otherUser->id]);

        $this->assertDatabaseHas('audit_logs', [
            'module' => AuditLog::MODULE_COLLABORATION,
            'action' => 'collaboration.progress_updated',
            'auditable_id' => $proposal->id,
            'actor_id' => $mitraUser->id,
        ]);

        // Halaman linimasa menampilkan riwayat terbaru lebih dahulu (75% lalu 30%)
        $this->actingAs($umkmUser)
            ->get(route('partnerships.updates.index', $proposal))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Updates')
                ->where('partnership.latest_progress', 75)
                ->where('partnership.can_add_update', true)
                ->has('updates', 2)
                ->where('updates.0.activity_title', 'Instalasi POS Cloud & Pelatihan Staf')
                ->where('updates.0.author.role', 'mitra')
                ->where('updates.1.activity_title', 'Kickoff & Pendataan Perangkat Kasir')
                ->where('updates.1.author.role', 'umkm'));
    }

    public function test_input_validation_enforced_for_collaboration_update(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ACCEPTED);

        $this->actingAs($umkmUser)
            ->post(route('partnerships.updates.store', $proposal), [
                'activity_title' => 'Abc',
                'progress_note' => 'Pendek',
                'progress_percentage' => 150,
            ])
            ->assertSessionHasErrors(['activity_title', 'progress_note', 'progress_percentage']);

        $this->actingAs($umkmUser)
            ->post(route('partnerships.updates.store', $proposal), [
                'activity_title' => 'Judul Cukup Panjang',
                'progress_note' => 'Catatan perkembangan minimal sepuluh karakter.',
                'progress_percentage' => -5,
            ])
            ->assertSessionHasErrors(['progress_percentage']);

        $this->assertDatabaseCount('collaboration_updates', 0);
    }

    public function test_cannot_add_update_to_pending_rejected_completed_or_terminated_partnerships(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();

        $inactiveStatuses = [
            CollaborationProposal::STATUS_PENDING,
            CollaborationProposal::STATUS_REJECTED,
            CollaborationProposal::STATUS_COMPLETED,
            CollaborationProposal::STATUS_TERMINATED,
        ];

        foreach ($inactiveStatuses as $status) {
            $proposal = $this->createProposal($business, $partner, $umkmUser, $status);

            $this->actingAs($umkmUser)
                ->post(route('partnerships.updates.store', $proposal), [
                    'activity_title' => 'Coba Update Non-Aktif',
                    'progress_note' => 'Seharusnya gagal karena kemitraan tidak berstatus aktif.',
                    'progress_percentage' => 50,
                ])
                ->assertSessionHasErrors('collaboration_update');
        }

        $this->assertDatabaseCount('collaboration_updates', 0);
    }

    public function test_unrelated_umkm_or_mitra_cannot_view_or_post_updates(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();
        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);

        [$thirdUmkm] = $this->createUmkm('UMKM Lain');
        [$thirdMitra] = $this->createMitra('PT Mitra Lain');

        foreach ([$thirdUmkm, $thirdMitra] as $outsider) {
            $this->actingAs($outsider)
                ->get(route('partnerships.updates.index', $proposal))
                ->assertForbidden();

            $this->actingAs($outsider)
                ->post(route('partnerships.updates.store', $proposal), [
                    'activity_title' => 'Injeksi Pihak Ketiga',
                    'progress_note' => 'Catatan tidak sah oleh pihak di luar kemitraan.',
                    'progress_percentage' => 40,
                ])
                ->assertForbidden();
        }
    }

    public function test_pemda_can_view_partnership_progress_readonly_but_cannot_post_or_view_pending_br_13(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();

        $activeProposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);
        $pendingProposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_PENDING);

        CollaborationUpdate::factory()->create([
            'collaboration_proposal_id' => $activeProposal->id,
            'created_by' => $umkmUser->id,
            'activity_title' => 'Pelatihan Tahap 1 Selesai',
            'progress_note' => 'Seluruh kasir kedai telah mengikuti sesi onboarding.',
            'progress_percentage' => 60,
        ]);

        $pemda = User::factory()->pemda()->create();
        $pemdaMustChange = User::factory()->pemda()->mustChangePassword()->create()->refresh();

        // Pemda berwenang dapat melihat daftar kemitraan & riwayat perkembangan (read-only)
        $this->actingAs($pemda)
            ->get(route('partnerships.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Index')
                ->where('counts.total', 1)
                ->where('partnerships.data.0.id', $activeProposal->id)
                ->where('partnerships.data.0.can_add_update', false));

        $this->actingAs($pemda)
            ->get(route('partnerships.updates.index', $activeProposal))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Updates')
                ->where('partnership.can_add_update', false)
                ->where('partnership.latest_progress', 60)
                ->has('updates', 1)
                ->where('updates.0.activity_title', 'Pelatihan Tahap 1 Selesai'));

        // Pemda dilarang melihat proposal pending yang belum menjadi kemitraan (BR-13)
        $this->actingAs($pemda)
            ->get(route('partnerships.updates.index', $pendingProposal))
            ->assertForbidden();

        // Pemda dilarang menambahkan catatan progres (hanya partisipan aktif)
        $this->actingAs($pemda)
            ->post(route('partnerships.updates.store', $activeProposal), [
                'activity_title' => 'Pemda Tambah Progres',
                'progress_note' => 'Pemda tidak boleh menulis catatan perkembangan kemitraan.',
                'progress_percentage' => 80,
            ])
            ->assertForbidden();

        // Petugas Pemda yang belum mengganti password awal ditolak
        $this->actingAs($pemdaMustChange)
            ->get(route('partnerships.updates.index', $activeProposal))
            ->assertForbidden();
    }

    public function test_updates_page_falls_back_to_collaboration_agreement_details(): void
    {
        [$umkmUser, $business] = $this->createUmkm();
        [, $partner] = $this->createMitra();

        $proposal = $this->createProposal($business, $partner, $umkmUser, CollaborationProposal::STATUS_ONGOING);
        Collaboration::create([
            'collaboration_proposal_id' => $proposal->id,
            'cooperation_type_id' => $proposal->cooperation_type_id,
            'created_by' => $umkmUser->id,
            'agreement_summary' => 'Ringkasan fallback dari tabel collaborations.',
            'target_kpi' => 'Target KPI 100 unit',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'status' => Collaboration::STATUS_ONGOING,
        ]);

        $this->actingAs($umkmUser)
            ->get(route('partnerships.updates.index', $proposal))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Partnerships/Updates')
                ->where('partnership.agreement_summary', 'Ringkasan fallback dari tabel collaborations.')
                ->where('partnership.target_goals', 'Target KPI 100 unit'));
    }
}
