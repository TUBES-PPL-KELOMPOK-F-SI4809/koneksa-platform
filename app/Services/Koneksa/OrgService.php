<?php

namespace App\Services\Koneksa;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessNeed;
use App\Models\CollaborationProposal;
use App\Models\CooperationType;
use App\Models\PartnerProfile;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\Org;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Profil organisasi, publikasi, katalog produk dan kebutuhan kerja sama milik UMKM/Mitra
 * (FR-04, FR-05, FR-16, FR-23) sesuai alur referensi.
 */
class OrgService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly Notifier $notifier,
    ) {}

    /**
     * Buat (onboarding) atau perbarui profil organisasi milik user.
     *
     * @param  array<string, mixed>  $input
     */
    /**
     * FR-04: identitas UMKM yang sudah diverifikasi Pemda (nama, kategori, alamat) terkunci.
     *
     * @param  array{name: string, category: int, address: ?string}  $next
     */
    private function guardVerifiedIdentity(Business $business, array $next): void
    {
        if (! $business->exists) {
            return;
        }
        $verified = $business->verified_at !== null
            || $business->verificationRequests()->where('status', 'approved')->exists();
        if (! $verified) {
            return;
        }
        $current = ['name' => $business->name, 'category' => $business->business_category_id, 'address' => $business->address];
        foreach ($current as $field => $value) {
            if ((string) ($value ?? '') !== (string) ($next[$field] ?? '')) {
                throw ValidationException::withMessages([$field => 'Identitas usaha terverifikasi tidak dapat diubah langsung.']);
            }
        }
    }

    public function upsertProfile(User $user, array $input): Business|PartnerProfile
    {
        return DB::transaction(function () use ($user, $input) {
            $existing = Org::of($user);
            $logo = $input['logoUrl'] ?? null;

            if ($user->role === User::ROLE_UMKM) {
                $category = BusinessCategory::query()->firstOrCreate(['name' => $input['category']]);
                $org = $existing ?? new Business(['user_id' => $user->id]);
                $this->guardVerifiedIdentity($org, [
                    'name' => $input['name'],
                    'category' => $category->id,
                    'address' => $input['address'] ?? null,
                ]);
                $org->fill([
                    'business_category_id' => $category->id,
                    'name' => $input['name'],
                    'city' => $input['city'],
                    'district' => $org->district ?? $input['city'],
                    'address' => $input['address'] ?? null,
                    'description' => $input['description'],
                    'contact_phone' => $input['contactPhone'] ?? null,
                    'logo_path' => $logo,
                    'production_capacity' => $input['productionCapacity'] ?? null,
                    'founded_year' => $input['foundedYear'] ?? null,
                ]);
                if (array_key_exists('performance', $input) && is_array($input['performance'])) {
                    $org->public_performance_config = [
                        'show_performance_stats' => (bool) ($input['performance']['showStats'] ?? true),
                        'show_sales_volume' => (bool) ($input['performance']['showSales'] ?? true),
                        'show_active_products' => (bool) ($input['performance']['showProducts'] ?? true),
                    ];
                }
                $org->save();
            } else {
                $org = $existing ?? new PartnerProfile(['user_id' => $user->id]);
                $org->fill([
                    'organization_name' => $input['name'],
                    'industry' => $input['category'],
                    'city' => $input['city'],
                    'address' => $input['address'] ?? null,
                    'description' => $input['description'],
                    'contact_phone' => $input['contactPhone'] ?? null,
                    'logo_path' => $logo,
                    'partner_kind' => $input['partnerKind'] ?? null,
                    'support_offered' => $input['supportOffered'] ?? null,
                ])->save();
                $org->cooperationTypes()->sync(
                    collect($input['supportTypes'] ?? [])->map(fn (string $s) => CooperationType::idForSlug($s))
                );
            }

            $this->audit->log('organization', $existing ? 'organization.update' : 'organization.create',
                ($existing ? 'Memperbarui' : 'Membuat').' profil '.Org::name($org), $org, [], $user);

            if (! $existing) {
                $label = $org instanceof Business ? 'UMKM' : 'Mitra Industri';
                $this->notifier->toStaff('org_onboarded', "{$label} melengkapi profil: ".Org::name($org),
                    ($input['category'] ?? '').' · '.($input['city'] ?? '').'. Profil masih draf sampai dipublikasikan pemilik.',
                    "/pemda/pelaku-usaha/{$user->id}");
            }

            return $org;
        });
    }

    public function setPublished(User $user, Business|PartnerProfile $org, bool $published): void
    {
        if ($published) {
            $missing = [];
            if (mb_strlen((string) $org->description) < 20) {
                $missing[] = 'deskripsi';
            }
            if ($org instanceof Business && ! $org->products()->whereNull('archived_at')->exists()) {
                $missing[] = 'minimal satu produk aktif';
            }
            if ($missing) {
                throw new HttpException(422, 'Profil belum lengkap: '.implode(', ', $missing).'.');
            }
        }

        DB::transaction(function () use ($user, $org, $published) {
            $wasPublished = Org::isPublished($org);
            $org->update(['published_at' => $published ? ($org->published_at ?? now()) : null]);
            $this->audit->log('organization', $published ? 'organization.publish' : 'organization.unpublish',
                ($published ? 'Mempublikasikan' : 'Menyembunyikan').' profil '.Org::name($org), $org, [], $user);

            if ($published && ! $wasPublished) {
                $label = $org instanceof Business ? 'UMKM' : 'Mitra Industri';
                $this->notifier->toStaff('org_published', "{$label} terpublikasi: ".Org::name($org),
                    $org->verified_at ? 'Profil kini tampil di direktori.'
                        : 'Profil kini tampil di direktori dan siap diverifikasi administratif.',
                    "/pemda/pelaku-usaha/{$user->id}");
            }
        });
    }

    /**
     * Produk referensi = produk Laravel + varian default (harga). Stok dikelola modul Inventori.
     *
     * @param  array<string, mixed>  $input
     */
    public function saveProduct(User $user, Business $business, array $input, ?Product $product = null): Product
    {
        return DB::transaction(function () use ($user, $business, $input, $product) {
            $product ??= new Product(['business_id' => $business->id]);
            $product->fill([
                'name' => $input['name'],
                'description' => $input['description'] ?? '',
                'image_path' => $input['imageUrl'] ?? null,
                'unit' => ($input['unit'] ?? null) ?: 'pcs',
                'min_order_qty' => $input['minOrderQty'] ?? null,
                'wholesale_price' => $input['wholesalePriceIdr'] ?? null,
                'net_content' => $input['netContent'] ?? null,
                'shelf_life' => $input['shelfLife'] ?? null,
                'lead_time_days' => $input['leadTimeDays'] ?? null,
            ])->save();

            $variant = $product->variants()->orderBy('id')->first();
            if ($variant) {
                $variant->update(['selling_price' => $input['priceIdr']]);
            } else {
                $product->variants()->create([
                    'variant_key' => 'default',
                    'selling_price' => $input['priceIdr'],
                    'stock_quantity' => 0,
                    'low_stock_threshold' => 0,
                ]);
            }

            $this->audit->log('product', $product->wasRecentlyCreated ? 'product.created' : 'product.updated',
                "Menyimpan produk {$product->name}", $product, ['price' => $input['priceIdr']], $user);

            return $product;
        });
    }

    public function setProductArchived(User $user, Product $product, bool $archived): void
    {
        DB::transaction(function () use ($user, $product, $archived) {
            $product->update(['archived_at' => $archived ? now() : null]);
            $business = $product->business;
            // Profil terpublikasi wajib punya produk aktif; arsip produk terakhir menyembunyikan profil.
            if ($archived && $business && Org::isPublished($business)
                && ! $business->products()->whereNull('archived_at')->exists()) {
                $business->update(['published_at' => null]);
            }
            $this->audit->log('product', $archived ? 'product.archived' : 'product.restored',
                ($archived ? 'Mengarsipkan' : 'Memulihkan')." produk {$product->name}", $product, [], $user);
        });
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function saveNeed(User $user, Business $business, array $input, ?BusinessNeed $need = null): BusinessNeed
    {
        $need ??= new BusinessNeed(['business_id' => $business->id, 'status' => BusinessNeed::STATUS_OPEN]);
        $need->fill([
            'cooperation_type_id' => CooperationType::idForSlug($input['type']),
            'title' => $input['title'],
            'description' => $input['description'],
            'volume' => $input['volume'] ?? null,
            'region' => $input['region'] ?? null,
            'budget' => $input['budget'] ?? null,
            'deadline' => $input['deadline'] ?? null,
        ])->save();

        $this->audit->log('organization', $need->wasRecentlyCreated ? 'need.create' : 'need.update',
            "Menyimpan kebutuhan {$need->title}", $need, [], $user);

        return $need;
    }

    public function setNeedStatus(User $user, BusinessNeed $need, string $status): void
    {
        $need->update(['status' => $status]);
        $this->audit->log('organization', 'need.'.$status, "Kebutuhan {$need->title}: {$status}", $need, [], $user);
    }

    /**
     * Dashboard UMKM/Mitra: ringkasan status kemitraan dan daftar tugas (FR-17, FR-24, FR-30).
     *
     * @return array<string, mixed>
     */
    public function dashboard(Business|PartnerProfile $org): array
    {
        $rows = $this->partnershipsOf($org);
        $party = $org instanceof Business ? 'umkm' : 'mitra';
        $statuses = ['drafting', 'awaiting_approval', 'ongoing', 'completion_requested', 'completed', 'cancelled'];
        $byStatus = collect($statuses)->mapWithKeys(fn ($s) => [$s => $rows->filter(fn ($p) => $p->partnershipStatus() === $s)->count()]);

        $tasks = [];
        foreach ($rows as $p) {
            $status = $p->partnershipStatus();
            $approvedCurrent = $p->approvals->contains(fn ($a) => $a->subject === 'agreement'
                && $a->version === (int) $p->current_agreement_version && $a->party === $party);
            $kind = match (true) {
                $status === 'awaiting_approval' && ! $approvedCurrent => 'approve_agreement',
                $status === 'completion_requested' && $p->transition_requested_by !== $org->user_id => 'confirm_completion',
                $status === 'drafting' => 'draft_agreement',
                Presenter::isStalled($p) => 'update_progress',
                default => null,
            };
            if ($kind) {
                $tasks[] = ['kind' => $kind, 'partnership' => Presenter::partnership($p)];
            }
        }

        return [
            'byStatus' => $byStatus,
            'total' => $rows->count(),
            'tasks' => $tasks,
            'recent' => $rows->take(5)->map(fn ($p) => Presenter::partnership($p))->values(),
        ];
    }

    /** Jumlah tugas yang perlu tindakan (badge navigasi) dan proposal masuk yang menunggu. */
    public function badges(Business|PartnerProfile $org): array
    {
        $tasks = collect($this->dashboard($org)['tasks'])->where('kind', '!=', 'update_progress')->count();

        return ['proposal' => $this->pendingInbox($org), 'tasks' => $tasks];
    }

    public function pendingInbox(Business|PartnerProfile $org): int
    {
        $column = $org instanceof Business ? 'business_id' : 'partner_profile_id';

        return CollaborationProposal::query()
            ->where($column, $org->id)
            ->where('status', CollaborationProposal::STATUS_PENDING)
            ->where('initiated_by', '!=', $org->user_id)
            ->count();
    }

    public function partnershipsOf(Business|PartnerProfile $org)
    {
        $column = $org instanceof Business ? 'business_id' : 'partner_profile_id';

        return CollaborationProposal::query()
            ->where($column, $org->id)
            ->whereIn('status', [
                CollaborationProposal::STATUS_ACCEPTED, CollaborationProposal::STATUS_ONGOING,
                CollaborationProposal::STATUS_COMPLETED, CollaborationProposal::STATUS_TERMINATED,
            ])
            ->with([...Presenter::PROPOSAL_WITH, 'approvals'])
            ->get()
            ->sortByDesc(fn ($p) => Presenter::lastActivity($p)->getTimestamp())
            ->values();
    }
}
