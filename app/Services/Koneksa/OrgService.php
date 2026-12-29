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
use App\Support\OrgProfilePayload;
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
     * FR-04: identitas UMKM yang sudah diverifikasi Pemda (nama, kategori, alamat) terkunci.
     *
     * @param  array{name: string, category: int, address: ?string}  $next
     */
    private function guardVerifiedIdentity(Business $business, array $next): void
    {
        if (! $business->exists) {
            return;
        }
        if (! $business->isIdentityLocked()) {
            return;
        }
        $current = ['name' => $business->name, 'category' => $business->business_category_id, 'address' => $business->address];
        foreach ($current as $field => $value) {
            if ((string) ($value ?? '') !== (string) ($next[$field] ?? '')) {
                throw ValidationException::withMessages([$field => 'Identitas usaha terverifikasi tidak dapat diubah langsung.']);
            }
        }
    }

    /**
     * Buat (onboarding) atau perbarui profil organisasi milik user.
     *
     * @param  array<string, mixed>  $input
     */
    public function upsertProfile(User $user, array $input): Business|PartnerProfile
    {
        return DB::transaction(function () use ($user, $input) {
            $existing = Org::of($user);
            $payload = new OrgProfilePayload($input);
            $org = $user->role === User::ROLE_UMKM
                ? $this->saveBusinessProfile($existing ?? new Business(['user_id' => $user->id]), $payload)
                : $this->savePartnerProfile($existing ?? new PartnerProfile(['user_id' => $user->id]), $payload);

            $this->audit->log('organization', $existing ? 'organization.update' : 'organization.create',
                ($existing ? 'Memperbarui' : 'Membuat').' profil '.Org::name($org), $org, [], $user);

            if (! $existing) {
                $label = $org instanceof Business ? 'UMKM' : 'Mitra Industri';
                $this->notifier->toStaff('org_onboarded', "{$label} melengkapi profil: ".Org::name($org),
                    $payload->category.' · '.$payload->city.'. Profil masih draf sampai dipublikasikan pemilik.',
                    "/pemda/pelaku-usaha/{$user->id}");
            }

            return $org;
        });
    }

    private function saveBusinessProfile(Business $business, OrgProfilePayload $payload): Business
    {
        $category = BusinessCategory::query()->where('name', $payload->category)->firstOrFail();
        $attributes = [
            ...$payload->businessAttributes,
            'business_category_id' => $category->id,
            'district' => $business->district ?? $payload->city,
        ];
        $this->guardVerifiedIdentity($business, [
            'name' => $attributes['name'],
            'category' => $category->id,
            'address' => $attributes['address'],
        ]);
        $business->fill($attributes);
        if ($payload->performance !== null) {
            $business->public_performance_config = $payload->performance;
        }
        $business->save();

        return $business;
    }

    private function savePartnerProfile(PartnerProfile $partner, OrgProfilePayload $payload): PartnerProfile
    {
        $partner->fill($payload->partnerAttributes)->save();
        $partner->cooperationTypes()->sync(
            collect($payload->supportTypes)->map(fn (string $s) => CooperationType::idForSlug($s))
        );

        return $partner;
    }

    public function setPublished(User $user, Business|PartnerProfile $org, bool $published): void
    {
        if ($published) {
            $this->guardPublishable($org);
        }

        DB::transaction(function () use ($user, $org, $published) {
            $wasPublished = Org::isPublished($org);
            $org->update(['published_at' => $published ? ($org->published_at ?? now()) : null]);
            $this->audit->log('organization', $published ? 'organization.publish' : 'organization.unpublish',
                ($published ? 'Mempublikasikan' : 'Menyembunyikan').' profil '.Org::name($org), $org, [], $user);

            if (! $published || $wasPublished) {
                return;
            }

            $label = $org instanceof Business ? 'UMKM' : 'Mitra Industri';
            $this->notifier->toStaff('org_published', "{$label} terpublikasi: ".Org::name($org),
                $org->verified_at ? 'Profil kini tampil di direktori.'
                    : 'Profil kini tampil di direktori dan siap diverifikasi administratif.',
                "/pemda/pelaku-usaha/{$user->id}");
        });
    }

    private function guardPublishable(Business|PartnerProfile $org): void
    {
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

    /**
     * Produk referensi = produk Laravel + varian default (harga). Stok dikelola modul Inventori.
     *
     * @param  array<string, mixed>  $input
     */
    public function saveProduct(User $user, Business $business, array $input, ?Product $product = null): Product
    {
        return DB::transaction(function () use ($user, $business, $input, $product) {
            if ($product !== null) {
                $product = Product::query()->lockForUpdate()->findOrFail($product->id);
                if ($product->archived_at !== null) {
                    throw ValidationException::withMessages(['product' => 'Aktifkan kembali produk sebelum mengubahnya.']);
                }
            }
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

            $variants = $product->variants()->orderBy('id')->lockForUpdate()->get();
            if (isset($input['variants'])) {
                $keys = array_column($input['variants'], 'variant_key');
                if ($variants->contains(fn ($variant) => ! in_array($variant->variant_key, $keys, true))) {
                    throw ValidationException::withMessages(['variants' => 'Varian tersimpan tidak boleh dihapus atau diganti namanya.']);
                }
                if ($variants->isNotEmpty() && $keys[0] !== $variants->first()->variant_key) {
                    throw ValidationException::withMessages(['variants' => 'Urutan varian utama tidak dapat diubah.']);
                }
                foreach ($input['variants'] as $index => $attributes) {
                    $variant = $variants->firstWhere('variant_key', $attributes['variant_key']);
                    if ($variant?->archived_at !== null) {
                        $variant->fill($attributes);
                        if ($variant->isDirty()) {
                            throw ValidationException::withMessages(["variants.{$index}.variant_key" => 'Varian arsip tidak dapat diubah.']);
                        }

                        continue;
                    }
                    if ($variant) {
                        $variant->update($attributes);
                    } else {
                        $product->variants()->create([...$attributes, 'stock_quantity' => 0]);
                    }
                }
            } elseif ($variant = $variants->first()) {
                if ($variant->archived_at !== null) {
                    throw ValidationException::withMessages(['product' => 'Varian arsip tidak dapat diubah.']);
                }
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
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $locked->update(['archived_at' => $archived ? ($locked->archived_at ?? now()) : null]);
            $product->setRawAttributes($locked->getAttributes(), true);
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
        return DB::transaction(function () use ($user, $business, $input, $need) {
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
        });
    }

    public function setNeedStatus(User $user, BusinessNeed $need, string $status): void
    {
        DB::transaction(function () use ($user, $need, $status) {
            $need->update(['status' => $status]);
            $this->audit->log('organization', 'need.'.$status, "Kebutuhan {$need->title}: {$status}", $need, [], $user);
        });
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
