<?php

namespace App\Http\Controllers\Koneksa;

use App\Http\Controllers\Controller;
use App\Models\CollaborationProposal;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\Koneksa\Directory;
use App\Services\Koneksa\Monitoring;
use App\Services\Koneksa\PartnershipFlow;
use App\Services\Koneksa\Presenter;
use App\Support\Org;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Area Pemda & Admin: monitoring, pelaku usaha, kemitraan (read-only), direktori (FR-26..FR-29).
 */
class PemdaController extends Controller
{
    use Concerns;

    public function __construct(
        private readonly Monitoring $monitoring,
        private readonly Directory $directory,
    ) {}

    public function dashboard(): Response
    {
        return Inertia::render('Pemda/Monitoring', $this->queries([
            'monitoring.summary' => [[], $this->monitoring->summary()],
        ]));
    }

    public function accounts(Request $request): Response
    {
        $filters = $this->filters($request, ['q', 'role', 'stage']);

        return Inertia::render('Pemda/Accounts', $this->queries([
            'monitoring.accounts' => [$filters, $this->monitoring->accountList($filters)],
        ]));
    }

    public function account(User $user): Response
    {
        return Inertia::render('Pemda/AccountDetail', [
            'userId' => (string) $user->id,
            ...$this->queries([
                'monitoring.account' => [['userId' => (string) $user->id], $this->monitoring->accountDetail($user)],
            ]),
        ]);
    }

    public function partnerships(Request $request): Response
    {
        $filters = $this->filters($request, ['q', 'status', 'type', 'stalledOnly', 'from', 'to']);

        return Inertia::render('Pemda/Partnerships', $this->queries([
            'monitoring.partnerships' => [$filters, $this->monitoring->partnershipList($filters)],
        ]));
    }

    public function partnership(CollaborationProposal $partnership): Response
    {
        abort_unless($partnership->isPartnership(), 404, 'Kemitraan tidak ditemukan');
        $partnership->load(Presenter::PROPOSAL_WITH);

        return Inertia::render('Pemda/PartnershipDetail', $this->queries([
            'partnership.get' => [['id' => (string) $partnership->id], Presenter::partnershipDetail($partnership, null)],
        ]));
    }

    public function directory(Request $request): Response
    {
        return Inertia::render('Pemda/Directory', [
            'facets' => $this->directory->facets(),
            'result' => $this->directory->search($request->only(['q', 'category', 'city', 'verified', 'needType', 'page'])),
        ]);
    }

    public function directoryShow(string $slug): Response
    {
        return Inertia::render('Pemda/UmkmDetail', ['org' => $this->directory->publicProfile($slug)]);
    }

    public function verify(Request $request, string $org): RedirectResponse
    {
        $data = $request->validate(['verified' => ['required', 'boolean'], 'note' => ['nullable', 'string', 'max:500']]);
        $model = Org::find($org);
        abort_unless($model, 404, 'Organisasi tidak ditemukan');
        $this->monitoring->setVerified($request->user(), $model, (bool) $data['verified'], $data['note'] ?? null);

        return back();
    }

    /** Admin menonaktifkan/mengaktifkan akun pelaku usaha; sesi dicabut saat dinonaktifkan. */
    public function setAccountStatus(Request $request, User $user, AuditLogService $audit): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya Admin yang dapat mengubah status akun.');
        abort_unless(in_array($user->role, [User::ROLE_UMKM, User::ROLE_MITRA], true), 404, 'Akun pelaku usaha tidak ditemukan');
        $data = $request->validate(['status' => ['required', Rule::in([User::STATUS_ENABLED, User::STATUS_DISABLED])]]);

        if ($user->account_status !== $data['status']) {
            $user->update(['account_status' => $data['status']]);
            if ($data['status'] === User::STATUS_DISABLED) {
                $user->revokeSessions();
            }
            $audit->log('auth', $data['status'] === User::STATUS_DISABLED ? 'account.disable' : 'account.enable',
                ($data['status'] === User::STATUS_DISABLED ? 'Menonaktifkan' : 'Mengaktifkan')." akun {$user->name}",
                $user, [], $request->user());
        }

        return back()->with('result', ['userId' => (string) $user->id, 'accountStatus' => $data['status']]);
    }

    public function remind(Request $request, CollaborationProposal $partnership, PartnershipFlow $flow): RedirectResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'min:5', 'max:500']]);
        $flow->remind($request->user(), $partnership, $data['message']);

        return back();
    }
}
