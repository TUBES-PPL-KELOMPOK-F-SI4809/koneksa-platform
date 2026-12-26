<?php

use App\Models\Business;
use App\Models\PartnerProfile;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Melengkapi data lama untuk kolom yang ditambahkan nullable oleh migrasi
 * align_schema_with_reference_flows tanpa backfill:
 *
 * 1. `slug` UMKM & Mitra: tanpa slug, tautan profil publik kosong (/umkm/) dan halaman
 *    profilnya tidak dapat dibuka (FR-10/FR-11).
 * 2. `verified_at` UMKM: pengajuan verifikasi yang sudah disetujui sebelum kolom ini ada
 *    belum tercermin sebagai lencana "Terverifikasi" di direktori & profil (FR-11.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->backfillSlugs();
        $this->backfillVerifiedAt();
    }

    public function down(): void
    {
        // Data yang sudah dilengkapi tidak dikosongkan kembali.
    }

    /** Slug dibuat trait HasSlug (unik, dari nama) saat model disimpan. */
    private function backfillSlugs(): void
    {
        foreach ([Business::class, PartnerProfile::class] as $model) {
            $model::query()
                ->where(fn ($q) => $q->whereNull('slug')->orWhere('slug', ''))
                ->orderBy('id')
                ->get()
                ->each(function ($row): void {
                    $row->timestamps = false; // updated_at tidak ikut berubah
                    $row->save();
                });
        }
    }

    /** Tanggal verifikasi diambil dari pengajuan terakhir yang disetujui Pemda. */
    private function backfillVerifiedAt(): void
    {
        $approved = DB::table('verification_requests')
            ->where('status', 'approved')
            ->whereNotNull('reviewed_at')
            ->groupBy('business_id')
            ->selectRaw('business_id, max(reviewed_at) as reviewed_at')
            ->pluck('reviewed_at', 'business_id');

        // Verifikasi yang pernah dicabut Pemda tidak boleh aktif kembali.
        $revoked = DB::table('audit_logs')
            ->where('action', 'organization.unverify')
            ->where('auditable_type', (new Business)->getMorphClass())
            ->pluck('auditable_id')
            ->all();

        foreach ($approved->except($revoked) as $businessId => $reviewedAt) {
            DB::table('businesses')
                ->where('id', $businessId)
                ->whereNull('verified_at')
                ->update(['verified_at' => $reviewedAt]);
        }
    }
};
