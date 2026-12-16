<?php

namespace App\Http\Controllers\Koneksa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Koneksa\AgreementRequest;
use App\Http\Requests\Koneksa\CompletionRequest;
use App\Http\Requests\Koneksa\ProgressRequest;
use App\Models\CollaborationProposal;
use App\Services\Koneksa\OrgService;
use App\Services\Koneksa\PartnershipFlow;
use App\Services\Koneksa\Presenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Kemitraan milik UMKM/Mitra: daftar, detail, kesepakatan berversi, progres, penyelesaian.
 */
class PartnershipController extends Controller
{
    use Concerns;

    public function __construct(private readonly PartnershipFlow $flow) {}

    public function index(Request $request, OrgService $orgs): Response
    {
        $list = $orgs->partnershipsOf($this->org($request))->map(fn ($p) => Presenter::partnership($p))->values();

        return Inertia::render('App/Partnerships', $this->queries(['partnership.list' => [[], $list]]));
    }

    public function show(Request $request, CollaborationProposal $partnership): Response
    {
        $partnership->load(Presenter::PROPOSAL_WITH);
        $party = $partnership->partyOf($request->user());
        abort_unless($party && $partnership->isPartnership(), 404, 'Kemitraan tidak ditemukan');

        return Inertia::render('App/PartnershipDetail', $this->queries([
            'partnership.get' => [['id' => (string) $partnership->id], Presenter::partnershipDetail($partnership, $party)],
        ]));
    }

    public function proposeAgreement(AgreementRequest $request, CollaborationProposal $partnership): RedirectResponse
    {
        $version = $this->flow->proposeAgreement($request->user(), $partnership, $request->validated());

        return back()->with('result', ['id' => (string) $partnership->id, 'version' => $version]);
    }

    public function approveAgreement(Request $request, CollaborationProposal $partnership): RedirectResponse
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $status = $this->flow->approveAgreement($request->user(), $partnership, (int) $data['version']);

        return back()->with('result', ['id' => (string) $partnership->id, 'status' => $status]);
    }

    public function addProgress(ProgressRequest $request, CollaborationProposal $partnership): RedirectResponse
    {
        $this->flow->addProgress($request->user(), $partnership, $request->validated());

        return back();
    }

    public function requestCompletion(CompletionRequest $request, CollaborationProposal $partnership): RedirectResponse
    {
        $this->flow->requestCompletion($request->user(), $partnership, $request->validated());

        return back();
    }

    public function approveCompletion(Request $request, CollaborationProposal $partnership): RedirectResponse
    {
        $this->flow->approveCompletion($request->user(), $partnership);

        return back();
    }

    public function rejectCompletion(Request $request, CollaborationProposal $partnership): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->flow->rejectCompletion($request->user(), $partnership, $data['reason']);

        return back();
    }

    public function cancel(Request $request, CollaborationProposal $partnership): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->flow->cancel($request->user(), $partnership, $data['reason']);

        return back();
    }
}
