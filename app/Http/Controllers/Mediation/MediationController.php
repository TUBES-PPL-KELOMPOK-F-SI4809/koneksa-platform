<?php

namespace App\Http\Controllers\Mediation;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mediation\StoreMediationRequest;
use App\Http\Requests\Mediation\UpdateMediationRequest;
use App\Models\AuditLog;
use App\Models\CollaborationProposal;
use App\Models\MediationRequest;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MediationController extends Controller
{
    /**
     * Menampilkan daftar pengajuan mediasi untuk Pemda.
     */
    public function index(Request $request): Response|JsonResponse
    {
        Gate::authorize('viewAny', MediationRequest::class);

        $query = MediationRequest::query()
            ->with([
                'requester',
                'handler',
                'collaborationProposal.business',
                'collaborationProposal.partnerProfile',
            ])
            ->latest();

        $status = $request->query('status');

        if (
            is_string($status)
            && in_array($status, [
                MediationRequest::STATUS_PENDING,
                MediationRequest::STATUS_IN_PROGRESS,
                MediationRequest::STATUS_RESOLVED,
                MediationRequest::STATUS_CLOSED,
            ], true)
        ) {
            $query->where('status', $status);
        }

        $mediationRequests = $query
            ->paginate(15)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $mediationRequests,
            ]);
        }

        return Inertia::render('Mediation/Index', [
            'mediationRequests' => $mediationRequests,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    /**
     * Mengajukan mediasi oleh UMKM atau Mitra.
     */
    public function store(
        StoreMediationRequest $request,
        CollaborationProposal $proposal,
        AuditLogService $auditLogService
    ): JsonResponse|RedirectResponse {
        $actor = $request->user();
        $validated = $request->validated();

        $mediationRequest = DB::transaction(function () use (
            $actor,
            $proposal,
            $validated,
            $auditLogService
        ): MediationRequest {
            $lockedProposal = CollaborationProposal::query()
                ->with(['business', 'partnerProfile'])
                ->lockForUpdate()
                ->findOrFail($proposal->id);

            Gate::forUser($actor)->authorize(
                'create',
                [MediationRequest::class, $lockedProposal]
            );

            $mediationRequest = $lockedProposal->mediationRequests()->create([
                'requested_by' => $actor->id,
                'issue_description' => $validated['issue_description'],
                'status' => MediationRequest::STATUS_PENDING,
            ]);

            $auditLogService->log(
                module: AuditLog::MODULE_COLLABORATION,
                action: 'mediation.created',
                description: 'Pengajuan mediasi kemitraan dibuat.',
                auditable: $mediationRequest,
                actor: $actor,
            );

            return $mediationRequest;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pengajuan mediasi berhasil dikirim.',
                'data' => $mediationRequest,
            ], 201);
        }

        return back()->with(
            'success',
            'Pengajuan mediasi berhasil dikirim.'
        );
    }

    /**
     * Memperbarui status dan catatan tindak lanjut oleh Pemda.
     */
    public function update(
        UpdateMediationRequest $request,
        MediationRequest $mediationRequest,
        AuditLogService $auditLogService
    ): JsonResponse|RedirectResponse {
        $actor = $request->user();
        $validated = $request->validated();

        $updatedRequest = DB::transaction(function () use (
            $actor,
            $mediationRequest,
            $validated,
            $auditLogService
        ): MediationRequest {
            $lockedRequest = MediationRequest::query()
                ->lockForUpdate()
                ->findOrFail($mediationRequest->id);

            Gate::forUser($actor)->authorize(
                'update',
                $lockedRequest
            );

            $oldStatus = $lockedRequest->status;
            $newStatus = $validated['status'];

            $resolvedAt = in_array($newStatus, [
                MediationRequest::STATUS_RESOLVED,
                MediationRequest::STATUS_CLOSED,
            ], true)
                ? ($lockedRequest->resolved_at ?? now())
                : null;

            $lockedRequest->update([
                'status' => $newStatus,
                'handled_by' => $actor->id,
                'follow_up_note' => $validated['follow_up_note'] ?? null,
                'resolved_at' => $resolvedAt,
            ]);

            $auditLogService->log(
                module: AuditLog::MODULE_COLLABORATION,
                action: 'mediation.status_changed',
                description: 'Status penanganan mediasi diperbarui oleh Pemda.',
                auditable: $lockedRequest,
                metadata: [
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                ],
                actor: $actor,
            );

            return $lockedRequest->refresh();
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Penanganan mediasi berhasil diperbarui.',
                'data' => $updatedRequest,
            ]);
        }

        return back()->with(
            'success',
            'Penanganan mediasi berhasil diperbarui.'
        );
    }
}
