<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\DigitalOffering;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DigitalOfferingTest extends TestCase
{
    use RefreshDatabase;

    private CooperationType $digitalType;

    private CooperationType $mentoringType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->digitalType = CooperationType::create(['name' => 'Digitalisasi & Adopsi Teknologi']);
        $this->mentoringType = CooperationType::create(['name' => 'Pelatihan, Workshop & Mentoring']);
    }

    private function createUmkmWithBusiness(string $businessName = 'Kopi Lestari Bandung'): array
    {
        $user = User::factory()->umkm()->create();
        $category = BusinessCategory::firstOrCreate(['name' => 'Kuliner']);
        $business = Business::create([
            'user_id' => $user->id,
            'business_category_id' => $category->id,
            'name' => $businessName,
            'description' => 'Usaha kopi olahan lokal Kota Bandung.',
            'address' => 'Jl. Riau No. 12',
            'district' => 'Bandung Wetan',
            'subdistrict' => 'Citarum',
            'contact_phone' => '081234567890',
            'published_at' => now(),
        ]);

        return [$user, $business];
    }

    private function createMitraWithProfile(string $orgName = 'PT Solusi Digital Nusantara'): array
    {
        $user = User::factory()->mitra()->create();
        $profile = PartnerProfile::factory()->create([
            'user_id' => $user->id,
            'organization_name' => $orgName,
        ]);
        $profile->cooperationTypes()->sync([$this->digitalType->id]);

        return [$user, $profile];
    }

    public function test_guest_and_non_mitra_roles_cannot_manage_digital_offerings(): void
    {
        [, $profile] = $this->createMitraWithProfile();
        $offering = DigitalOffering::factory()->create(['partner_profile_id' => $profile->id]);

        $this->get(route('mitra.offerings.index'))->assertRedirect(route('login'));
        $this->post(route('mitra.offerings.store'), [])->assertRedirect(route('login'));
        $this->put(route('mitra.offerings.update', $offering), [])->assertRedirect(route('login'));
        $this->post(route('mitra.offerings.publish', $offering))->assertRedirect(route('login'));
        $this->post(route('mitra.offerings.archive', $offering))->assertRedirect(route('login'));

        foreach (['umkm', 'pemda', 'admin'] as $role) {
            $nonMitra = User::factory()->create(['role' => $role])->refresh();

            $this->actingAs($nonMitra)->get(route('mitra.offerings.index'))->assertForbidden();
            $this->actingAs($nonMitra)->post(route('mitra.offerings.store'), [
                'title' => 'Penawaran Tidak Sah',
                'description' => 'Deskripsi penawaran yang dibuat oleh role yang bukan mitra.',
            ])->assertForbidden();
            $this->actingAs($nonMitra)->put(route('mitra.offerings.update', $offering), [
                'title' => 'Ubah Tidak Sah',
                'description' => 'Deskripsi pembaruan oleh role tidak sah.',
            ])->assertForbidden();
            $this->actingAs($nonMitra)->post(route('mitra.offerings.publish', $offering))->assertForbidden();
            $this->actingAs($nonMitra)->post(route('mitra.offerings.archive', $offering))->assertForbidden();
        }
    }

    public function test_unverified_disabled_or_password_change_required_mitra_cannot_manage_offerings(): void
    {
        $unverified = User::factory()->mitra()->unverified()->create()->refresh();
        $mustChange = User::factory()->mitra()->mustChangePassword()->create()->refresh();
        $disabled = User::factory()->mitra()->disabled()->create()->refresh();

        $this->actingAs($unverified)->get(route('mitra.offerings.index'))->assertForbidden();
        $this->actingAs($mustChange)->get(route('mitra.offerings.index'))->assertForbidden();
        $this->actingAs($disabled)->get(route('mitra.offerings.index'))->assertRedirect(route('login'));
        $this->actingAs($disabled)->getJson(route('mitra.offerings.index'))->assertForbidden();
    }

    public function test_mitra_without_partner_profile_cannot_create_offering(): void
    {
        $mitra = User::factory()->mitra()->create();

        $this->actingAs($mitra)
            ->get(route('mitra.offerings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Mitra/Offerings/Index')
                ->where('hasPartnerProfile', false));

        $this->actingAs($mitra)
            ->post(route('mitra.offerings.store'), [
                'title' => 'Layanan POS Gratis',
                'description' => 'Aplikasi kasir cloud lengkap dengan laporan transaksi harian.',
                'publish_now' => true,
            ])
            ->assertForbidden();
    }

    public function test_mitra_can_create_update_toggle_publish_and_archive_offering_with_validation(): void
    {
        [$mitra, $profile] = $this->createMitraWithProfile();
        [, $otherProfile] = $this->createMitraWithProfile('PT Mitra Lain');

        // Validasi input wajib dan panjang minimal
        $this->actingAs($mitra)
            ->post(route('mitra.offerings.store'), [
                'title' => 'Ab',
                'description' => 'Pendek',
            ])
            ->assertSessionHasErrors(['title', 'description']);

        // Publikasikan penawaran baru (abaikan upaya forgery partner_profile_id)
        $this->actingAs($mitra)
            ->post(route('mitra.offerings.store'), [
                'partner_profile_id' => $otherProfile->id,
                'title' => 'Paket Kasir Digital & QRIS UMKM',
                'description' => 'Sistem kasir cloud gratis selama 12 bulan beserta pelatihan implementasi.',
                'publish_now' => true,
            ])
            ->assertRedirect(route('mitra.offerings.index'))
            ->assertSessionHasNoErrors();

        $offering = DigitalOffering::query()->where('title', 'Paket Kasir Digital & QRIS UMKM')->firstOrFail();
        $this->assertSame($profile->id, $offering->partner_profile_id);
        $this->assertNotNull($offering->published_at);
        $this->assertNull($offering->archived_at);

        // Perbarui penawaran
        $this->actingAs($mitra)
            ->put(route('mitra.offerings.update', $offering), [
                'title' => 'Paket Kasir Digital & QRIS Terpadu',
                'description' => 'Sistem kasir cloud gratis selama 12 bulan lengkap dengan laporan keuangan.',
                'publish_now' => true,
            ])
            ->assertRedirect(route('mitra.offerings.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Paket Kasir Digital & QRIS Terpadu', $offering->fresh()->title);

        // Jadikan draft lalu publikasikan kembali
        $this->actingAs($mitra)
            ->post(route('mitra.offerings.publish', $offering))
            ->assertRedirect(route('mitra.offerings.index'));
        $this->assertNull($offering->fresh()->published_at);

        $this->actingAs($mitra)
            ->post(route('mitra.offerings.publish', $offering))
            ->assertRedirect(route('mitra.offerings.index'));
        $this->assertNotNull($offering->fresh()->published_at);

        // Arsipkan penawaran & pastikan tidak dapat diubah atau dipublikasikan ulang
        $this->actingAs($mitra)
            ->post(route('mitra.offerings.archive', $offering))
            ->assertRedirect(route('mitra.offerings.index'));
        $this->assertNotNull($offering->fresh()->archived_at);

        $this->actingAs($mitra)
            ->put(route('mitra.offerings.update', $offering), [
                'title' => 'Judul Baru Setelah Arsip',
                'description' => 'Deskripsi panjang baru setelah penawaran masuk arsip.',
            ])
            ->assertSessionHasErrors('offering');

        $this->actingAs($mitra)
            ->post(route('mitra.offerings.publish', $offering))
            ->assertSessionHasErrors('offering');
    }

    public function test_mitra_cannot_modify_or_archive_another_mitras_offering(): void
    {
        [, $ownerProfile] = $this->createMitraWithProfile('PT Pemilik Asli');
        [$otherMitra] = $this->createMitraWithProfile('PT Mitra Lain');

        $offering = DigitalOffering::factory()->create(['partner_profile_id' => $ownerProfile->id]);

        $this->actingAs($otherMitra)
            ->put(route('mitra.offerings.update', $offering), [
                'title' => 'Pembajakan Judul Penawaran',
                'description' => 'Deskripsi yang tidak boleh tersimpan oleh mitra lain.',
            ])
            ->assertForbidden();

        $this->actingAs($otherMitra)
            ->post(route('mitra.offerings.publish', $offering))
            ->assertForbidden();

        $this->actingAs($otherMitra)
            ->post(route('mitra.offerings.archive', $offering))
            ->assertForbidden();
    }

    public function test_umkm_catalog_lists_only_published_active_offerings_from_enabled_mitra_and_rejects_other_roles(): void
    {
        [$umkmUser] = $this->createUmkmWithBusiness();
        [, $activeProfile] = $this->createMitraWithProfile('PT Telkom Digital');
        $activeProfile->cooperationTypes()->sync([$this->digitalType->id]);

        $disabledMitra = User::factory()->mitra()->disabled()->create();
        $disabledProfile = PartnerProfile::factory()->create(['user_id' => $disabledMitra->id]);

        $published = DigitalOffering::factory()->create([
            'partner_profile_id' => $activeProfile->id,
            'title' => 'Akselerasi POS Cloud UMKM',
        ]);
        DigitalOffering::factory()->draft()->create([
            'partner_profile_id' => $activeProfile->id,
            'title' => 'Penawaran Draft Rahasia',
        ]);
        DigitalOffering::factory()->archived()->create([
            'partner_profile_id' => $activeProfile->id,
            'title' => 'Penawaran Lama Diarsipkan',
        ]);
        DigitalOffering::factory()->create([
            'partner_profile_id' => $disabledProfile->id,
            'title' => 'Penawaran Mitra Nonaktif',
        ]);

        // Guest dan non-UMKM ditolak
        $this->get(route('umkm.offerings.index'))->assertRedirect(route('login'));
        foreach (['mitra', 'pemda', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role])->refresh();
            $this->actingAs($user)->get(route('umkm.offerings.index'))->assertForbidden();
        }

        $this->actingAs($umkmUser)
            ->get(route('umkm.offerings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Umkm/Offerings/Index')
                ->where('hasBusiness', true)
                ->has('offerings.data', 1)
                ->where('offerings.data.0.id', $published->id)
                ->where('offerings.data.0.title', 'Akselerasi POS Cloud UMKM')
                ->where('offerings.data.0.partner.organization_name', 'PT Telkom Digital'));

        // Filter berdasarkan jenis kerja sama
        $this->actingAs($umkmUser)
            ->get(route('umkm.offerings.index', ['cooperation_type_id' => $this->mentoringType->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('offerings.data', 0));
    }

    public function test_umkm_can_submit_collaboration_interest_on_published_offering_and_rejects_invalid_targets(): void
    {
        [$umkmUser, $business] = $this->createUmkmWithBusiness();
        [$mitraUser, $profile] = $this->createMitraWithProfile('PT Cloud Sejahtera');
        [, $otherProfile] = $this->createMitraWithProfile('PT Mitra Berbeda');

        $published = DigitalOffering::factory()->create([
            'partner_profile_id' => $profile->id,
            'title' => 'Pendampingan Omnichannel & Kasir Digital',
        ]);
        $draft = DigitalOffering::factory()->draft()->create([
            'partner_profile_id' => $profile->id,
            'title' => 'Penawaran Belum Terbit',
        ]);

        // Tidak boleh mengajukan ke penawaran draft
        $this->actingAs($umkmUser)
            ->post(route('proposals.store'), [
                'partner_profile_id' => $profile->id,
                'digital_offering_id' => $draft->id,
                'cooperation_type_id' => $this->digitalType->id,
                'title' => 'Minat ke Draft Offering',
                'description' => 'Kami tertarik mencoba layanan digital yang masih berstatus draft.',
            ])
            ->assertSessionHasErrors('digital_offering_id');

        // Tidak boleh mismatch partner_profile_id dengan pemilik digital_offering_id
        $this->actingAs($umkmUser)
            ->post(route('proposals.store'), [
                'partner_profile_id' => $otherProfile->id,
                'digital_offering_id' => $published->id,
                'cooperation_type_id' => $this->digitalType->id,
                'title' => 'Minat Partner Mismatch',
                'description' => 'Pengajuan minat dengan ID mitra yang tidak cocok dengan penawaran.',
            ])
            ->assertSessionHasErrors('digital_offering_id');

        // Mitra tidak boleh mengajukan minat terhadap digital_offering_id
        $this->actingAs($mitraUser)
            ->post(route('proposals.store'), [
                'business_id' => $business->id,
                'digital_offering_id' => $published->id,
                'cooperation_type_id' => $this->digitalType->id,
                'title' => 'Mitra Ajukan Minat Sendiri',
                'description' => 'Mitra tidak diperbolehkan mengajukan minat ke penawaran digital.',
            ])
            ->assertSessionHasErrors('digital_offering_id');

        // Pengajuan sah oleh UMKM (FR-18.2)
        $this->actingAs($umkmUser)
            ->post(route('proposals.store'), [
                'partner_profile_id' => $profile->id,
                'digital_offering_id' => $published->id,
                'cooperation_type_id' => $this->digitalType->id,
                'title' => 'Minat Kolaborasi: Pendampingan Omnichannel & Kasir Digital',
                'description' => 'Kami membutuhkan sistem kasir terintegrasi untuk dua cabang kedai kopi kami.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('collaboration_proposals', [
            'business_id' => $business->id,
            'partner_profile_id' => $profile->id,
            'digital_offering_id' => $published->id,
            'initiated_by' => $umkmUser->id,
            'cooperation_type_id' => $this->digitalType->id,
            'status' => CollaborationProposal::STATUS_PENDING,
        ]);

        // Pengajuan duplikat sementara masih pending ditolak
        $this->actingAs($umkmUser)
            ->post(route('proposals.store'), [
                'partner_profile_id' => $profile->id,
                'digital_offering_id' => $published->id,
                'cooperation_type_id' => $this->digitalType->id,
                'title' => 'Minat Ganda Sementara Pending',
                'description' => 'Mencoba mengirim minat ulang saat proposal sebelumnya masih menunggu respon.',
            ])
            ->assertSessionHasErrors('digital_offering_id');

        // Katalog UMKM menampilkan status minat yang sudah diajukan
        $this->actingAs($umkmUser)
            ->get(route('umkm.offerings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('offerings.data.0.my_proposal.status', CollaborationProposal::STATUS_PENDING)
                ->where('stats.my_interests_count', 1));
    }
}
