<?php

namespace App\Http\Controllers\Program;

use App\Http\Controllers\Controller;
use App\Http\Requests\Program\SaveProgramRequest;
use App\Http\Requests\Program\UpdateProgramStatusRequest;
use App\Models\AuditLog;
use App\Models\Program;
use App\Services\AuditLogService;
use App\Services\Program\ProgramParticipantService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProgramController extends Controller
{
    private const ACCEPTED_COUNT_RELATION = 'acceptedApplications as accepted_count';

    /** @var list<string> */
    private const PROGRAM_COUNT_RELATIONS = [
        'applications',
        self::ACCEPTED_COUNT_RELATION,
    ];

    public function __construct(
        protected AuditLogService $auditLogService,
        protected ProgramParticipantService $participantService
    ) {}

    /**
     * Tampilkan halaman pengelolaan program & event Pemerintah Daerah (FR-13).
     */
    public function index(Request $request): Response|JsonResponse
    {
        Gate::authorize('viewAny', Program::class);

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');
        $target = (string) $request->query('target', 'all');
        $category = trim((string) $request->query('category', 'all'));

        $programs = Program::query()
            ->with('creator:id,name')
            ->withCount(self::PROGRAM_COUNT_RELATIONS)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($status !== 'all' && in_array($status, Program::STATUSES, true), function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($target !== 'all' && in_array($target, Program::TARGET_PARTICIPANTS, true), function (Builder $query) use ($target): void {
                $query->where('target_participant', $target);
            })
            ->when($category !== '' && $category !== 'all', function (Builder $query) use ($category): void {
                $query->where('category', $category);
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $quotasById = $programs->getCollection()
            ->pluck('quota', 'id')
            ->map(fn ($quota): int => (int) $quota)
            ->all();
        $quotaSummaries = $this->participantService->summarizeProgramsQuota($quotasById);

        $programs->through(
            fn (Program $program): array => $this->serializeProgram($program, $quotaSummaries[$program->id] ?? null)
        );

        $summary = [
            'total' => Program::count(),
            'published' => Program::where('status', Program::STATUS_PUBLISHED)->count(),
            'closed' => Program::where('status', Program::STATUS_CLOSED)->count(),
            'draft' => Program::where('status', Program::STATUS_DRAFT)->count(),
            'open_registration' => Program::where('status', Program::STATUS_PUBLISHED)
                ->where('registration_opens_at', '<=', now())
                ->where('registration_closes_at', '>=', now())
                ->count(),
        ];

        $payload = [
            'programs' => $programs,
            'summary' => $summary,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'target' => $target,
                'category' => $category,
            ],
            'categories' => Program::CATEGORIES,
            'targetOptions' => [
                ['value' => Program::TARGET_UMKM, 'label' => 'UMKM'],
                ['value' => Program::TARGET_MITRA, 'label' => 'Mitra Industri'],
                ['value' => Program::TARGET_BOTH, 'label' => 'UMKM & Mitra Industri'],
            ],
            'status' => $request->session()->get('status'),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Pemda/Programs/Index', $payload);
    }

    /**
     * Simpan program/event baru oleh petugas Pemerintah Daerah (FR-13.1).
     */
    public function store(SaveProgramRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $program = DB::transaction(function () use ($request, $validated): Program {
            $program = Program::create([
                'created_by' => $request->user()->id,
                ...$this->extractProgramAttributes($validated, Program::STATUS_DRAFT),
            ]);

            $this->auditLogService->log(
                AuditLog::MODULE_PROGRAM,
                'program.created',
                "Pemda membuat program baru: {$program->title}",
                $program,
                $this->programAuditContext($program),
                $request->user()
            );

            return $program;
        });

        return $this->respondWithProgram(
            $request,
            $program,
            'Program berhasil dibuat.',
            'Program/event berhasil dibuat.',
            201
        );
    }

    /**
     * Perbarui rincian program/event, persyaratan, sasaran, jadwal, dan kuota (FR-13.1).
     */
    public function update(SaveProgramRequest $request, Program $program): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $updated = DB::transaction(function () use ($request, $program, $validated): Program {
            /** @var Program $locked */
            $locked = Program::query()->whereKey($program->id)->lockForUpdate()->firstOrFail();

            $occupied = $locked->acceptedApplications()->count();
            if ((int) $validated['quota'] < $occupied) {
                throw ValidationException::withMessages([
                    'quota' => "Kuota tidak boleh lebih kecil dari jumlah peserta yang sudah diterima ({$occupied}).",
                ]);
            }

            $locked->update($this->extractProgramAttributes($validated, $locked->status));

            $this->auditLogService->log(
                AuditLog::MODULE_PROGRAM,
                'program.updated',
                "Pemda memperbarui program: {$locked->title}",
                $locked,
                $this->programAuditContext($locked),
                $request->user()
            );

            return $locked;
        });

        return $this->respondWithProgram(
            $request,
            $updated,
            'Program berhasil diperbarui.',
            'Program/event berhasil diperbarui.'
        );
    }

    /**
     * Publikasikan program serta buka/tutup pendaftaran (FR-13.2).
     */
    public function updateStatus(UpdateProgramStatusRequest $request, Program $program): RedirectResponse|JsonResponse
    {
        $newStatus = (string) $request->validated('status');

        $updated = DB::transaction(function () use ($request, $program, $newStatus): Program {
            /** @var Program $locked */
            $locked = Program::query()->whereKey($program->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->status;

            $locked->update(['status' => $newStatus]);

            $this->auditLogService->log(
                AuditLog::MODULE_PROGRAM,
                'program.status_changed',
                "Pemda mengubah status program {$locked->title} dari {$oldStatus} ke {$newStatus}",
                $locked,
                [
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                ],
                $request->user()
            );

            return $locked;
        });

        $message = match ($newStatus) {
            Program::STATUS_PUBLISHED => 'Program berhasil dipublikasikan dan pendaftaran dibuka.',
            Program::STATUS_CLOSED => 'Pendaftaran program berhasil ditutup.',
            default => 'Program dikembalikan ke status draft.',
        };

        return $this->respondWithProgram($request, $updated, $message, $message);
    }

    /**
     * Hapus program draft/kosong yang belum memiliki pendaftar.
     */
    public function destroy(Request $request, Program $program): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $program);

        try {
            $deleted = DB::transaction(function () use ($request, $program): bool {
                /** @var Program $locked */
                $locked = Program::query()->whereKey($program->id)->lockForUpdate()->firstOrFail();

                if ($locked->applications()->exists()) {
                    return false;
                }

                $this->auditLogService->log(
                    AuditLog::MODULE_PROGRAM,
                    'program.deleted',
                    "Pemda menghapus program: {$locked->title}",
                    $locked,
                    ['title' => $locked->title],
                    $request->user()
                );

                $locked->delete();

                return true;
            });
        } catch (QueryException $exception) {
            report($exception);
            $deleted = false;
        }

        if (! $deleted) {
            $errorMessage = 'Program yang sudah memiliki pendaftar tidak dapat dihapus. Tutup pendaftaran sebagai gantinya.';

            if ($request->wantsJson()) {
                return response()->json(['message' => $errorMessage], 409);
            }

            return back()->withErrors(['program' => $errorMessage]);
        }

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Program berhasil dihapus.']);
        }

        return to_route('pemda.programs.index')->with('status', 'Program/event berhasil dihapus.');
    }

    /**
     * @param  array<string, mixed>|null  $quotaSummary
     * @return array<string, mixed>
     */
    private function serializeProgram(Program $program, ?array $quotaSummary = null): array
    {
        $acceptedCount = (int) ($quotaSummary['occupied_quota'] ?? $program->accepted_count ?? 0);

        return [
            'id' => $program->id,
            'title' => $program->title,
            'category' => $program->category,
            'description' => $program->description,
            'target_participant' => $program->target_participant,
            'requirements' => $program->requirements,
            'location' => $program->location,
            'quota' => $program->quota,
            'applications_count' => (int) ($quotaSummary['registered'] ?? $program->applications_count ?? 0),
            'accepted_count' => $acceptedCount,
            'accepted_only_count' => (int) ($quotaSummary['accepted_only'] ?? $acceptedCount),
            'confirmed_count' => (int) ($quotaSummary['confirmed'] ?? 0),
            'remaining_quota' => max(0, $program->quota - $acceptedCount),
            'quota_summary' => $quotaSummary,
            'registration_opens_at' => $program->registration_opens_at?->toIso8601String(),
            'registration_closes_at' => $program->registration_closes_at?->toIso8601String(),
            'starts_at' => $program->starts_at?->toIso8601String(),
            'ends_at' => $program->ends_at?->toIso8601String(),
            'status' => $program->status,
            'is_registration_open' => $program->isRegistrationOpen(),
            'creator_name' => $program->creator?->name,
            'created_at' => $program->created_at?->toIso8601String(),
            'updated_at' => $program->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractProgramAttributes(array $validated, string $defaultStatus): array
    {
        return [
            'title' => $validated['title'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'target_participant' => $validated['target_participant'],
            'requirements' => $validated['requirements'] ?? null,
            'location' => $validated['location'] ?? null,
            'quota' => (int) $validated['quota'],
            'registration_opens_at' => $validated['registration_opens_at'],
            'registration_closes_at' => $validated['registration_closes_at'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'status' => $validated['status'] ?? $defaultStatus,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function programAuditContext(Program $program): array
    {
        return [
            'category' => $program->category,
            'target_participant' => $program->target_participant,
            'quota' => $program->quota,
            'status' => $program->status,
        ];
    }

    private function respondWithProgram(
        Request $request,
        Program $program,
        string $jsonMessage,
        string $flashMessage,
        int $status = 200
    ): RedirectResponse|JsonResponse {
        if ($request->wantsJson()) {
            $loaded = $program->load('creator:id,name')->loadCount(self::PROGRAM_COUNT_RELATIONS);

            return response()->json([
                'message' => $jsonMessage,
                'program' => $this->serializeProgram($loaded),
            ], $status);
        }

        return to_route('pemda.programs.index')->with('status', $flashMessage);
    }
}
