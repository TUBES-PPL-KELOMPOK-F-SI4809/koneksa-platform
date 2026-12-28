<?php

namespace App\Support;

use App\Models\Business;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Menyajikan profil UMKM (`businesses`) dan Mitra (`partner_profiles`) sebagai satu bentuk
 * "organisasi" yang dipakai UI (sesuai kontrak referensi koneksa-app-main).
 * ID organisasi diberi awalan tipe (`u12`, `m7`) agar unik lintas dua tabel.
 */
final class Org
{
    public static function of(?User $user): Business|PartnerProfile|null
    {
        return match ($user?->role) {
            User::ROLE_UMKM => $user->business,
            User::ROLE_MITRA => $user->partnerProfile,
            default => null,
        };
    }

    public static function id(Business|PartnerProfile $org): string
    {
        return ($org instanceof Business ? 'u' : 'm').$org->getKey();
    }

    /**
     * Ubah ID berawalan menjadi model; null bila format/tipe tidak cocok.
     */
    public static function find(string $id): Business|PartnerProfile|null
    {
        if (! preg_match('/^([um])(\d+)$/', $id, $m)) {
            return null;
        }

        return $m[1] === 'u' ? Business::find($m[2]) : PartnerProfile::find($m[2]);
    }

    public static function type(Business|PartnerProfile $org): string
    {
        return $org instanceof Business ? 'umkm' : 'mitra';
    }

    public static function name(Business|PartnerProfile $org): string
    {
        return $org instanceof Business ? $org->name : $org->organization_name;
    }

    public static function isPublished(Business|PartnerProfile $org): bool
    {
        return $org->published_at !== null;
    }

    public static function category(Business|PartnerProfile $org): ?string
    {
        return $org instanceof Business ? $org->category?->name : $org->industry;
    }

    public static function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'http') || str_starts_with($path, '/')
            ? $path
            : Storage::disk('public')->url($path);
    }

    /**
     * Ringkasan organisasi untuk `auth.me.org`.
     *
     * @return array{id: string, type: string, name: string, slug: string, status: string}
     */
    public static function summary(Business|PartnerProfile $org): array
    {
        return [
            'id' => self::id($org),
            'type' => self::type($org),
            'name' => self::name($org),
            'slug' => $org->slug ?: self::id($org),
            'status' => self::isPublished($org) ? 'published' : 'draft',
        ];
    }

    /**
     * Kolom publik eksplisit: kontak telepon dan alamat lengkap tidak termasuk (NFR-04).
     *
     * @return array<string, mixed>
     */
    public static function publicColumns(Business|PartnerProfile $org): array
    {
        if ($org instanceof Business) {
            $city = $org->city ?? $org->district ?? '-';
            $details = [
                'partnerKind' => null,
                'supportTypes' => [],
                'supportOffered' => null,
                'productionCapacity' => $org->production_capacity,
                'foundedYear' => $org->founded_year,
            ];
        } else {
            $city = $org->city ?? '-';
            $details = [
                'partnerKind' => $org->partner_kind,
                'supportTypes' => $org->cooperationTypes->pluck('slug')->filter()->values()->all(),
                'supportOffered' => $org->support_offered,
                'productionCapacity' => null,
                'foundedYear' => null,
            ];
        }

        return [
            'id' => self::id($org),
            'type' => self::type($org),
            'name' => self::name($org),
            'slug' => $org->slug ?: self::id($org),
            'category' => self::category($org) ?? 'Lainnya',
            'city' => $city,
            'description' => (string) ($org->description ?? ''),
            'logoUrl' => self::imageUrl($org->logo_path),
            ...$details,
            'verifiedAt' => $org->verified_at?->toIso8601String(),
        ];
    }

    /**
     * Profil lengkap milik sendiri (form profil), termasuk kontak & alamat.
     *
     * @return array<string, mixed>
     */
    public static function owned(Business|PartnerProfile $org): array
    {
        return [
            ...self::publicColumns($org),
            'address' => $org->address,
            'contactPhone' => $org->contact_phone,
            'performance' => $org instanceof Business ? self::performanceConfig($org) : null,
            'identityLocked' => $org instanceof Business && ($org->verified_at !== null
                || $org->verificationRequests()->where('status', 'approved')->exists()),
            'status' => self::isPublished($org) ? 'published' : 'draft',
            'createdAt' => $org->created_at?->toIso8601String(),
            'updatedAt' => $org->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{showStats: bool, showSales: bool, showProducts: bool}
     */
    public static function performanceConfig(Business $business): array
    {
        $c = $business->public_performance_config ?? [];

        return [
            'showStats' => (bool) ($c['show_performance_stats'] ?? true),
            'showSales' => (bool) ($c['show_sales_volume'] ?? true),
            'showProducts' => (bool) ($c['show_active_products'] ?? true),
        ];
    }
}
