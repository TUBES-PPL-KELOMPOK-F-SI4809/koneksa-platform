<?php

namespace App\Http\Controllers\Koneksa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Koneksa\SendProposalRequest;
use App\Models\Business;
use App\Models\CollaborationProposal;
use App\Services\Koneksa\Directory;
use App\Services\Koneksa\OrgService;
use App\Services\Koneksa\Presenter;
use App\Services\Koneksa\ProposalFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Proposal kerja sama dua arah: kotak masuk/keluar, detail, kirim, respons, tarik (FR-12).
 */
class ProposalController extends Controller
{
    use Concerns;

    public function __construct(private readonly ProposalFlow $flow) {}

    public function index(Request $request): Response
    {
        $org = $this->org($request);
        $box = in_array($request->query('box'), ['inbox', 'outbox', 'all'], true) ? $request->query('box') : 'all';
        $status = in_array($request->query('status'), ['pending', 'accepted', 'rejected', 'withdrawn'], true)
            ? $request->query('status') : null;
        $userId = $request->user()->id;

        $list = CollaborationProposal::query()
            ->where($org instanceof Business ? 'business_id' : 'partner_profile_id', $org->id)
            ->when($box === 'inbox', fn ($q) => $q->where('initiated_by', '!=', $userId))
            ->when($box === 'outbox', fn ($q) => $q->where('initiated_by', $userId))
            ->with(Presenter::PROPOSAL_WITH)->latest()->get()
            ->map(fn ($p) => Presenter::proposal($p, $org))
            ->when($status, fn ($c) => $c->where('status', $status))
            ->values();

        return Inertia::render('App/Proposals', $this->queries([
            'proposal.list' => [['box' => $box, 'status' => $status], $list],
        ]));
    }

    public function show(Request $request, CollaborationProposal $proposal, Directory $directory, OrgService $orgs): Response
    {
        $org = $this->org($request);
        $proposal->load(Presenter::PROPOSAL_WITH);
        abort_unless($proposal->partyOf($request->user()), 404, 'Proposal tidak ditemukan');
        $counterpart = $org instanceof Business ? $proposal->partnerProfile : $proposal->business;

        return Inertia::render('App/ProposalDetail', $this->queries([
            'proposal.get' => [['id' => (string) $proposal->id], [
                ...Presenter::proposal($proposal, $org),
                'partnershipId' => $proposal->isPartnership() ? (string) $proposal->id : null,
                'counterpart' => $counterpart ? [
                    ...$directory->counterpartProfile($counterpart),
                    'partnerships' => Presenter::track($orgs->partnershipsOf($counterpart)),
                ] : null,
            ]],
        ]));
    }

    public function store(SendProposalRequest $request): RedirectResponse
    {
        abort_unless($request->user()->hasVerifiedEmail(), 422, 'Verifikasi email Anda sebelum mengirim proposal.');
        $proposal = $this->flow->send($request->user(), $this->org($request), $request->validated());

        return back()->with('result', ['id' => (string) $proposal->id]);
    }

    public function respond(Request $request, CollaborationProposal $proposal): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['accepted', 'rejected'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $p = $this->flow->respond($request->user(), $proposal, $data['decision'], $data['note'] ?? null);

        return back()->with('result', [
            'id' => (string) $p->id,
            'status' => $data['decision'],
            'partnershipId' => $data['decision'] === 'accepted' ? (string) $p->id : null,
        ]);
    }

    public function withdraw(Request $request, CollaborationProposal $proposal): RedirectResponse
    {
        $this->flow->withdraw($request->user(), $proposal);

        return back()->with('result', ['id' => (string) $proposal->id]);
    }
}
