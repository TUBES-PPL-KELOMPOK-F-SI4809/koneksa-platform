<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Verification\StoreVerificationRequest;
use App\Models\VerificationRequest;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VerificationRequestController extends Controller
{
    public function __construct(
        private readonly VerificationService $verificationService,
    ) {}

    /**
     * Menampilkan status dan form pengajuan verifikasi administratif UMKM (FR-21.1).
     */
    public function index(Request $request): Response
    {
        $business = $request->user()->business;

        $requests = $business
            ? $business->verificationRequests()
                ->with('reviewer:id,name')
                ->latest('created_at')
                ->get()
                ->map(fn (VerificationRequest $item): array => [
                    'id' => $item->id,
                    'status' => $item->status,
                    'submitted_data' => $item->submitted_data,
                    'attachment_path' => $item->attachment_path,
                    'review_note' => $item->review_note,
                    'reviewer_name' => $item->reviewer?->name,
                    'created_at' => $item->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i'),
                    'reviewed_at' => $item->reviewed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i'),
                ])
            : collect();

        return Inertia::render('Umkm/Verification/Index', [
            'business' => $business ? [
                'id' => $business->id,
                'name' => $business->name,
                'district' => $business->district,
                'is_verified' => $business->isVerified(),
            ] : null,
            'hasPending' => $requests->contains('status', 'pending'),
            'requests' => $requests->values(),
        ]);
    }

    /**
     * Mengirim pengajuan verifikasi administratif UMKM baru (FR-21.1).
     */
    public function store(StoreVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();
        $business = $user->business;

        if (! $business) {
            return redirect()
                ->route('business-profile.edit')
                ->with('error', 'Lengkapi profil usaha terlebih dahulu sebelum mengajukan verifikasi.');
        }

        $this->verificationService->submit(
            business: $business,
            actor: $user,
            data: $request->validated(),
            attachment: $request->file('attachment'),
        );

        return redirect()
            ->route('umkm.verification.index')
            ->with('success', 'Pengajuan verifikasi administratif berhasil dikirim.');
    }
}
