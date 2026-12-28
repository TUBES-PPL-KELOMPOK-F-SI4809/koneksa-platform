<?php

namespace App\Services\Program;

use App\Models\Program;
use App\Models\ProgramApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

class ProgramParticipantService
{
    /**
     * Hitung agregasi terpadu peserta terdaftar, diterima, dan terkonfirmasi dibanding kuota program (FR-27.2).
     *
     * @return array<string, mixed>
     */
    public function summarizeQuota(Program $program, bool $lockProgram = false): array
    {
        $compute = function () use ($program, $lockProgram): array {
            $targetProgram = $lockProgram
                ? Program::query()->whereKey($program->id)->lockForUpdate()->firstOrFail()
                : $program;

            $row = ProgramApplication::query()
                ->where('program_id', $targetProgram->id)
                ->selectRaw('COUNT(*) as total_registered')
                ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_count', [ProgramApplication::STATUS_PENDING])
                ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as accepted_only_count', [ProgramApplication::STATUS_ACCEPTED])
                ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as confirmed_count', [ProgramApplication::STATUS_CONFIRMED])
                ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as rejected_count', [ProgramApplication::STATUS_REJECTED])
                ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? THEN 1 ELSE 0 END), 0) as application_count', [ProgramApplication::ENTRY_APPLICATION])
                ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? THEN 1 ELSE 0 END), 0) as vip_count', [ProgramApplication::ENTRY_VIP_INVITATION])
                ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as app_pending_count', [ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_PENDING])
                ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as app_accepted_count', [ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_ACCEPTED])
                ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as app_rejected_count', [ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_REJECTED])
                ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as vip_pending_count', [ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_PENDING])
                ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as vip_confirmed_count', [ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_CONFIRMED])
                ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as vip_rejected_count', [ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_REJECTED])
                ->selectRaw('COALESCE(SUM(CASE WHEN business_id IS NOT NULL THEN 1 ELSE 0 END), 0) as umkm_count')
                ->selectRaw('COALESCE(SUM(CASE WHEN partner_profile_id IS NOT NULL THEN 1 ELSE 0 END), 0) as mitra_count')
                ->first();

            return $this->formatSummaryRow($targetProgram->quota, $row);
        };

        return $lockProgram ? DB::transaction($compute, attempts: 3) : $compute();
    }

    /**
     * Hitung agregasi kuota secara batch untuk banyak program sekaligus agar bebas query N+1.
     *
     * @param  array<int, int>  $quotasByProgramId  [program_id => quota]
     * @return array<int, array<string, mixed>>
     */
    public function summarizeProgramsQuota(array $quotasByProgramId): array
    {
        if ($quotasByProgramId === []) {
            return [];
        }

        $rows = ProgramApplication::query()
            ->whereIn('program_id', array_keys($quotasByProgramId))
            ->groupBy('program_id')
            ->select('program_id')
            ->selectRaw('COUNT(*) as total_registered')
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as pending_count', [ProgramApplication::STATUS_PENDING])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as accepted_only_count', [ProgramApplication::STATUS_ACCEPTED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as confirmed_count', [ProgramApplication::STATUS_CONFIRMED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as rejected_count', [ProgramApplication::STATUS_REJECTED])
            ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? THEN 1 ELSE 0 END), 0) as application_count', [ProgramApplication::ENTRY_APPLICATION])
            ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? THEN 1 ELSE 0 END), 0) as vip_count', [ProgramApplication::ENTRY_VIP_INVITATION])
            ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as app_pending_count', [ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_PENDING])
            ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as app_accepted_count', [ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_ACCEPTED])
            ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as app_rejected_count', [ProgramApplication::ENTRY_APPLICATION, ProgramApplication::STATUS_REJECTED])
            ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as vip_pending_count', [ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_PENDING])
            ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as vip_confirmed_count', [ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_CONFIRMED])
            ->selectRaw('COALESCE(SUM(CASE WHEN entry_type = ? AND status = ? THEN 1 ELSE 0 END), 0) as vip_rejected_count', [ProgramApplication::ENTRY_VIP_INVITATION, ProgramApplication::STATUS_REJECTED])
            ->selectRaw('COALESCE(SUM(CASE WHEN business_id IS NOT NULL THEN 1 ELSE 0 END), 0) as umkm_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN partner_profile_id IS NOT NULL THEN 1 ELSE 0 END), 0) as mitra_count')
            ->get()
            ->keyBy('program_id');

        $summaries = [];
        foreach ($quotasByProgramId as $programId => $quota) {
            $summaries[$programId] = $this->formatSummaryRow((int) $quota, $rows->get($programId));
        }

        return $summaries;
    }

    /**
     * Ambil daftar peserta terpadu (pendaftaran umum & undangan VIP) dengan paginasi dan filter (FR-27.1).
     *
     * @param  array{search?: string, participant_type?: string, entry_type?: string, status?: string}  $filters
     */
    public function paginateParticipants(Program $program, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $participantType = (string) ($filters['participant_type'] ?? 'all');
        $entryType = (string) ($filters['entry_type'] ?? 'all');
        $status = (string) ($filters['status'] ?? 'all');

        return $this->baseParticipantQuery($program)
            ->when($participantType === 'umkm', fn (Builder $query) => $query->whereNotNull('business_id'))
            ->when($participantType === 'mitra', fn (Builder $query) => $query->whereNotNull('partner_profile_id'))
            ->when($entryType !== 'all' && in_array($entryType, ProgramApplication::ENTRY_TYPES, true), function (Builder $query) use ($entryType): void {
                $query->where('entry_type', $entryType);
            })
            ->when($status === 'attending', function (Builder $query): void {
                $query->whereIn('status', ProgramApplication::OCCUPIED_STATUSES);
            })
            ->when($status !== 'all' && $status !== 'attending' && in_array($status, ProgramApplication::STATUSES, true), function (Builder $query) use ($status): void {
                $query->where('status', $status);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('application_note', 'like', "%{$search}%")
                        ->orWhereHas('business', function (Builder $businessQuery) use ($search): void {
                            $businessQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('district', 'like', "%{$search}%")
                                ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                        })
                        ->orWhereHas('partnerProfile', function (Builder $partnerQuery) use ($search): void {
                            $partnerQuery->where('organization_name', 'like', "%{$search}%")
                                ->orWhere('industry', 'like', "%{$search}%")
                                ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                        });
                });
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status IN ('confirmed', 'accepted') THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (ProgramApplication $application): array => $this->serializeParticipant($application));
    }

    /**
     * Ambil daftar hadir gabungan (peserta diterima & terkonfirmasi dari seluruh jalur) (FR-27.1, FR-27.2).
     *
     * @return array<int, array<string, mixed>>
     */
    public function unifiedAttendanceRoster(Program $program): array
    {
        /** @var EloquentCollection<int, ProgramApplication> $rows */
        $rows = $this->baseParticipantQuery($program)
            ->whereIn('status', ProgramApplication::OCCUPIED_STATUSES)
            ->orderByRaw("CASE WHEN status = 'confirmed' THEN 0 ELSE 1 END")
            ->orderBy('reviewed_at')
            ->orderBy('id')
            ->get();

        return $rows
            ->map(fn (ProgramApplication $application): array => $this->serializeParticipant($application))
            ->values()
            ->all();
    }

    /**
     * Serialisasi entri peserta/undangan untuk tabel manajemen & daftar hadir gabungan.
     *
     * @return array<string, mixed>
     */
    public function serializeParticipant(ProgramApplication $application): array
    {
        $application->loadMissing([
            'business:id,user_id,business_category_id,name,district,subdistrict,contact_phone',
            'business.category:id,name',
            'business.user:id,name,email',
            'business.verificationRequests' => fn ($query) => $query
                ->where('status', 'approved')
                ->latest('reviewed_at'),
            'partnerProfile:id,user_id,organization_name,industry,contact_phone,website_url',
            'partnerProfile.user:id,name,email',
            'inviter:id,name',
            'reviewer:id,name',
        ]);

        $isUmkm = $application->business_id !== null;
        $business = $application->business;
        $partner = $application->partnerProfile;
        $isVip = $application->isVipInvitation();

        $attendanceLabel = match ($application->status) {
            ProgramApplication::STATUS_CONFIRMED => 'Terkonfirmasi Hadir (VIP)',
            ProgramApplication::STATUS_ACCEPTED => 'Siap Hadir (Diterima)',
            ProgramApplication::STATUS_PENDING => $isVip ? 'Menunggu RSVP' : 'Menunggu Seleksi',
            ProgramApplication::STATUS_REJECTED => $isVip ? 'Menolak / Dibatalkan' : 'Ditolak',
            default => $application->status,
        };

        return [
            'id' => $application->id,
            'program_id' => $application->program_id,
            'participant_type' => $isUmkm ? 'umkm' : 'mitra',
            'participant_type_label' => $isUmkm ? 'UMKM' : 'Mitra Industri',
            'organization_name' => $isUmkm
                ? ($business?->name ?? 'UMKM')
                : ($partner?->organization_name ?? 'Mitra Industri'),
            'sector_or_industry' => $isUmkm
                ? ($business?->category?->name ?? 'Umum')
                : ($partner?->industry ?? 'Industri'),
            'location_or_website' => $isUmkm
                ? trim(implode(', ', array_filter([$business?->subdistrict, $business?->district])))
                : ($partner?->website_url ?? ''),
            'contact_name' => $isUmkm ? $business?->user?->name : $partner?->user?->name,
            'contact_email' => $isUmkm ? $business?->user?->email : $partner?->user?->email,
            'contact_phone' => $isUmkm ? $business?->contact_phone : $partner?->contact_phone,
            'is_verified' => $isUmkm ? ($business?->verificationRequests?->isNotEmpty() ?? false) : false,
            'entry_type' => $application->entry_type,
            'entry_type_label' => $isVip ? 'Undangan VIP' : 'Pendaftaran Umum',
            'is_vip' => $isVip,
            'can_decide' => $application->isSelectableByPemda(),
            'invited_by_name' => $application->inviter?->name,
            'application_note' => $application->application_note,
            'status' => $application->status,
            'status_label' => $this->resolveStatusLabel($application),
            'attendance_label' => $attendanceLabel,
            'occupies_quota' => $application->isOccupied(),
            'review_note' => $application->review_note,
            'reviewer_name' => $application->reviewer?->name,
            'reviewed_at' => $application->reviewed_at?->toIso8601String(),
            'created_at' => $application->created_at?->toIso8601String(),
        ];
    }

    private function resolveStatusLabel(ProgramApplication $application): string
    {
        if ($application->isVipInvitation()) {
            return match ($application->status) {
                ProgramApplication::STATUS_PENDING => 'Menunggu konfirmasi (RSVP)',
                ProgramApplication::STATUS_CONFIRMED, ProgramApplication::STATUS_ACCEPTED => 'Hadir (VIP)',
                ProgramApplication::STATUS_REJECTED => 'Menolak undangan',
                default => $application->status,
            };
        }

        return match ($application->status) {
            ProgramApplication::STATUS_PENDING => 'Menunggu seleksi',
            ProgramApplication::STATUS_ACCEPTED => 'Diterima',
            ProgramApplication::STATUS_CONFIRMED => 'Hadir (VIP)',
            ProgramApplication::STATUS_REJECTED => 'Ditolak',
            default => $application->status,
        };
    }

    private function baseParticipantQuery(Program $program): Builder
    {
        return ProgramApplication::query()
            ->where('program_id', $program->id)
            ->with([
                'business:id,user_id,business_category_id,name,district,subdistrict,contact_phone',
                'business.category:id,name',
                'business.user:id,name,email',
                'business.verificationRequests' => fn ($query) => $query
                    ->where('status', 'approved')
                    ->latest('reviewed_at'),
                'partnerProfile:id,user_id,organization_name,industry,contact_phone,website_url',
                'partnerProfile.user:id,name,email',
                'inviter:id,name',
                'reviewer:id,name',
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatSummaryRow(int $quota, ?object $row): array
    {
        $totalRegistered = (int) ($row?->total_registered ?? 0);
        $pending = (int) ($row?->pending_count ?? 0);
        $acceptedOnly = (int) ($row?->accepted_only_count ?? 0);
        $confirmed = (int) ($row?->confirmed_count ?? 0);
        $rejected = (int) ($row?->rejected_count ?? 0);
        $occupiedQuota = $acceptedOnly + $confirmed;
        $remainingQuota = max(0, $quota - $occupiedQuota);

        $safeQuota = max(1, $quota);
        $acceptedPercent = $quota > 0 ? min(100, (int) round(($acceptedOnly / $safeQuota) * 100)) : 0;
        $confirmedPercent = $quota > 0 ? min(100 - $acceptedPercent, (int) round(($confirmed / $safeQuota) * 100)) : 0;
        $occupancyPercent = $quota > 0 ? min(100, (int) round(($occupiedQuota / $safeQuota) * 100)) : 0;

        $applicationRegistered = (int) ($row?->application_count ?? 0);
        $vipInvited = (int) ($row?->vip_count ?? 0);

        return [
            'total' => $totalRegistered,
            'registered' => $totalRegistered,
            'pending' => $pending,
            'accepted' => $occupiedQuota,
            'accepted_only' => $acceptedOnly,
            'confirmed' => $confirmed,
            'occupied_quota' => $occupiedQuota,
            'rejected' => $rejected,
            'quota' => $quota,
            'remaining_quota' => $remainingQuota,
            'occupancy_percent' => $occupancyPercent,
            'accepted_percent' => $acceptedPercent,
            'confirmed_percent' => $confirmedPercent,
            'is_quota_full' => $occupiedQuota >= $quota,
            'application_registered' => $applicationRegistered,
            'vip_invited' => $vipInvited,
            'umkm_count' => (int) ($row?->umkm_count ?? 0),
            'mitra_count' => (int) ($row?->mitra_count ?? 0),
            'entry_type_breakdown' => [
                ProgramApplication::ENTRY_APPLICATION => [
                    'total' => $applicationRegistered,
                    'pending' => (int) ($row?->app_pending_count ?? 0),
                    'accepted' => (int) ($row?->app_accepted_count ?? 0),
                    'rejected' => (int) ($row?->app_rejected_count ?? 0),
                ],
                ProgramApplication::ENTRY_VIP_INVITATION => [
                    'total' => $vipInvited,
                    'pending' => (int) ($row?->vip_pending_count ?? 0),
                    'confirmed' => (int) ($row?->vip_confirmed_count ?? 0),
                    'rejected' => (int) ($row?->vip_rejected_count ?? 0),
                ],
            ],
        ];
    }
}
