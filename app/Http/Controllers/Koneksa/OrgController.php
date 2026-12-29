<?php

namespace App\Http\Controllers\Koneksa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Koneksa\DirectoryRequest;
use App\Http\Requests\Koneksa\NeedRequest;
use App\Http\Requests\Koneksa\OrgProfileRequest;
use App\Http\Requests\Koneksa\ProductRequest;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessNeed;
use App\Models\CollaborationProposal;
use App\Models\PartnerProfile;
use App\Models\Product;
use App\Models\ProgramApplication;
use App\Services\Koneksa\Directory;
use App\Services\Koneksa\OrgService;
use App\Services\Koneksa\Presenter;
use App\Support\Org;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Area UMKM/Mitra: dashboard, profil, produk, kebutuhan, pencarian pihak lawan.
 */
class OrgController extends Controller
{
    use Concerns;

    public function __construct(
        private readonly OrgService $orgs,
        private readonly Directory $directory,
    ) {}

    public function dashboard(Request $request): Response
    {
        $org = $this->org($request);
        $pending = CollaborationProposal::query()
            ->where($org instanceof Business ? 'business_id' : 'partner_profile_id', $org->id)
            ->where('status', CollaborationProposal::STATUS_PENDING)
            ->where('initiated_by', '!=', $request->user()->id)
            ->with(Presenter::PROPOSAL_WITH)->latest()->get()
            ->map(fn ($p) => Presenter::proposal($p, $org))->values();

        // KSA-198: dashboard Mitra juga merangkum penawaran solusi digital (FR-18).
        $offerings = $org instanceof PartnerProfile ? [
            'published' => $org->digitalOfferings()->whereNotNull('published_at')->whereNull('archived_at')->count(),
            'draft' => $org->digitalOfferings()->whereNull('published_at')->whereNull('archived_at')->count(),
            'interest' => CollaborationProposal::query()->where('partner_profile_id', $org->id)
                ->whereNotNull('digital_offering_id')->count(),
        ] : null;

        return Inertia::render('App/Dashboard', [
            ...$this->queries([
                'partnership.dashboard' => [[], $this->orgs->dashboard($org)],
                'proposal.list' => [['box' => 'inbox', 'status' => 'pending'], $pending],
            ]),
            'offerings' => $offerings,
            // KSA-126: banner undangan VIP program Pemda yang menunggu respons peserta.
            'pendingVipInvitationsCount' => ProgramApplication::query()
                ->where($org instanceof Business ? 'business_id' : 'partner_profile_id', $org->id)
                ->where('entry_type', ProgramApplication::ENTRY_VIP_INVITATION)
                ->where('status', ProgramApplication::STATUS_PENDING)
                ->count(),
        ]);
    }

    public function profile(Request $request): Response
    {
        $org = $this->org($request);
        $products = $org instanceof Business
            ? $org->products()->whereNull('archived_at')->with('variants')->orderBy('name')->get()->map(fn ($p) => Presenter::product($p, true))
            : [];

        return Inertia::render('App/Profile', [
            'categories' => $org instanceof Business
                ? BusinessCategory::query()->orderBy('name')->pluck('name')
                : PartnerProfile::ENTITY_CATEGORIES,
            'currentYear' => now()->year,
            ...$this->queries([
                'organization.mine' => [[], Org::owned($org)],
                'product.list' => [['status' => 'active'], $products],
            ]),
        ]);
    }

    public function saveProfile(OrgProfileRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $org = $this->orgs->upsertProfile($request->user(), $request->validated());
            if ($request->has('published')) {
                abort_unless($request->user()->hasVerifiedEmail(), 422, 'Verifikasi email Anda sebelum mempublikasikan profil.');
                $this->orgs->setPublished($request->user(), $org, $request->boolean('published'));
            }
        });

        return back();
    }

    public function publish(Request $request): RedirectResponse
    {
        $data = $request->validate(['published' => ['required', 'boolean']]);
        abort_unless($request->user()->hasVerifiedEmail(), 422, 'Verifikasi email Anda sebelum mempublikasikan profil.');
        $this->orgs->setPublished($request->user(), $this->org($request), (bool) $data['published']);

        return back()->with('result', ['status' => $data['published'] ? 'published' : 'draft']);
    }

    public function products(Request $request): Response
    {
        $business = $this->business($request);
        $status = $request->query('status') === 'archived' ? 'archived' : 'active';
        $list = $business->products()->with('variants')
            ->when($status === 'archived', fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->orderBy('name')->get()->map(fn ($p) => Presenter::product($p, true));

        return Inertia::render('App/Products', $this->queries(['product.list' => [['status' => $status], $list]]));
    }

    public function storeProduct(ProductRequest $request): RedirectResponse
    {
        $this->orgs->saveProduct($request->user(), $this->business($request), $request->validated());

        return back();
    }

    public function updateProduct(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorizeProduct($request, $product);
        $this->orgs->saveProduct($request->user(), $product->business, $request->validated(), $product);

        return back();
    }

    public function archiveProduct(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeProduct($request, $product);
        $data = $request->validate(['archived' => ['required', 'boolean']]);
        $this->orgs->setProductArchived($request->user(), $product, (bool) $data['archived']);

        return back()->with('result', ['id' => (string) $product->id, 'archivedAt' => $product->archived_at?->toIso8601String()]);
    }

    public function needs(Request $request): Response
    {
        $business = $this->business($request);

        return Inertia::render('App/Needs', $this->queries([
            'need.list' => [[], $business->needs()->with('cooperationType')->latest()->get()->map(fn ($n) => Presenter::need($n))],
        ]));
    }

    public function storeNeed(NeedRequest $request): RedirectResponse
    {
        $this->orgs->saveNeed($request->user(), $this->business($request), $request->validated());

        return back();
    }

    public function updateNeed(NeedRequest $request, BusinessNeed $need): RedirectResponse
    {
        abort_unless($need->business_id === $this->business($request)->id, 404);
        $this->orgs->saveNeed($request->user(), $need->business, $request->validated(), $need);

        return back();
    }

    public function needStatus(Request $request, BusinessNeed $need): RedirectResponse
    {
        abort_unless($need->business_id === $this->business($request)->id, 404);
        $data = $request->validate(['status' => ['required', Rule::in([BusinessNeed::STATUS_OPEN, BusinessNeed::STATUS_CLOSED])]]);
        $this->orgs->setNeedStatus($request->user(), $need, $data['status']);

        return back()->with('result', ['id' => (string) $need->id, 'status' => $data['status']]);
    }

    /** UMKM mencari Mitra Industri terpublikasi (FR-16.3). */
    public function findMitra(Request $request): Response
    {
        $business = $this->business($request);
        $filters = $this->filters($request, ['q', 'supportType', 'partnerKind']);
        $mitra = $this->directory->visibleMitra()->with('cooperationTypes')
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->where('organization_name', 'like', "%{$v}%"))
            ->when($filters['supportType'] ?? null, fn ($q, $v) => $q->whereHas('cooperationTypes', fn ($t) => $t->where('slug', $v)))
            ->when($filters['partnerKind'] ?? null, fn ($q, $v) => $q->where('partner_kind', $v))
            ->orderByRaw('verified_at is null')->orderBy('organization_name')->get()
            ->map(fn ($m) => Org::publicColumns($m));

        return Inertia::render('App/FindMitra', $this->queries([
            'directory.mitra' => [$filters, $mitra],
            'need.list' => [[], $business->needs()->with('cooperationType')->latest()->get()->map(fn ($n) => Presenter::need($n))],
        ]));
    }

    /** Mitra mencari UMKM berdasarkan kebutuhan (FR-23.2). */
    public function findUmkm(DirectoryRequest $request): Response
    {
        $this->assertMitra($request);

        return Inertia::render('App/FindUmkm', [
            'facets' => $this->directory->facets(),
            'result' => $this->directory->search($request->validated()),
        ]);
    }

    public function umkmDetail(Request $request, string $slug): Response
    {
        $this->assertMitra($request);

        return Inertia::render('App/UmkmDetail', ['org' => $this->directory->publicProfile($slug)]);
    }

    private function assertMitra(Request $request): void
    {
        abort_unless($this->org($request) instanceof PartnerProfile, 403, 'Fitur ini khusus Mitra Industri.');
    }

    private function authorizeProduct(Request $request, Product $product): void
    {
        abort_unless($product->business_id === $this->business($request)->id, 404);
    }
}
