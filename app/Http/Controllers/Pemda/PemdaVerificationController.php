<?php

namespace App\Http\Controllers\Pemda;

use App\Http\Controllers\Controller;
use App\Http\Requests\Verification\DecideVerificationRequest;
use App\Models\VerificationRequest;
use App\Services\VerificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PemdaVerificationController extends Controller
{
    public function __construct(
        private readonly VerificationService $verificationService,
    ) {}

    /**
     * Menampilkan antrean & riwayat pengajuan verifikasi UMKM (FR-21.1).
     */
    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());

        $requests = VerificationRequest::query()
            ->with(['business.category:id,name', 'business.user:id,name', 'reviewer:id,name'])
            ->when(in_array($statusFilter, ['pending', 'approved', 'rejected'], true), function (Builder $q) use ($statusFilter): void {
                $q->where('status', $statusFilter);
            })
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->whereHas('business', function (Builder $bq) use ($search): void {
                    $bq->where('name', 'like', "%{$search}%")
                        ->orWhere('district', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (VerificationRequest $item): array => [
                'id' => $item->id,
                'status' => $item->status,
                'submitted_data' => $item->submitted_data ?? [],
                'attachment_path' => $item->attachment_path,
                'review_note' => $item->review_note,
                'reviewer_name' => $item->reviewer?->name,
                'created_at' => $item->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i'),
                'reviewed_at' => $item->reviewed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i'),
                'business' => [
                    'id' => $item->business?->id,
                    'name' => $item->business?->name ?? '-',
                    'category_name' => $item->business?->category?->name ?? 'Umum',
                    'district' => $item->business?->district ?? '-',
                    'owner_name' => $item->business?->user?->name ?? '-',
                ],
            ]);

        return Inertia::render('Pemda/Verifications/Index', [
            'requests' => $requests,
            'filters' => [
                'status' => $statusFilter,
                'search' => $search,
            ],
            'counts' => [
                'pending' => VerificationRequest::query()->where('status', 'pending')->count(),
                'approved' => VerificationRequest::query()->where('status', 'approved')->count(),
                'rejected' => VerificationRequest::query()->where('status', 'rejected')->count(),
            ],
        ]);
    }

    /**
     * Menetapkan keputusan verifikasi UMKM (approved / rejected) (FR-21.2).
     */
    public function decide(DecideVerificationRequest $request, VerificationRequest $verificationRequest): RedirectResponse
    {
        $validated = $request->validated();

        $this->verificationService->decide(
            verificationRequest: $verificationRequest,
            pemda: $request->user(),
            decision: $validated['decision'],
            reviewNote: $validated['review_note'] ?? null,
        );

        return redirect()
            ->route('pemda.verifications.index')
            ->with('success', 'Keputusan verifikasi administratif UMKM berhasil disimpan.');
    }
}
