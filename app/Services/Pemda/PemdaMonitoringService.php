<?php

namespace App\Services\Pemda;

use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\CollaborationProposal;
use App\Models\MediationRequest;
use App\Models\Program;
use App\Models\ProgramApplication;
use App\Models\VerificationRequest;

class PemdaMonitoringService
{
    /**
     * Mengagregasi seluruh metrik ekosistem UMKM, verifikasi, program,
     * peserta, proposal, dan kemitraan untuk dashboard Pemerintah Daerah (FR-19).
     *
     * @return array<string, mixed>
     */
    public function getDashboardSummary(): array
    {
        $businessesTotal = Business::query()->count();
        $businessesPublished = Business::query()->whereNotNull('published_at')->count();
        $businessesVerified = Business::query()
            ->whereHas('verificationRequests', fn ($q) => $q->where('status', 'approved'))
            ->count();

        $verificationCounts = [
            'pending' => VerificationRequest::query()->where('status', 'pending')->count(),
            'approved' => VerificationRequest::query()->where('status', 'approved')->count(),
            'rejected' => VerificationRequest::query()->where('status', 'rejected')->count(),
        ];
        $verificationCounts['total'] = array_sum($verificationCounts);

        $categoriesSummary = BusinessCategory::query()
            ->withCount([
                'businesses as total_businesses',
                'businesses as verified_businesses' => fn ($q) => $q->whereHas(
                    'verificationRequests',
                    fn ($vq) => $vq->where('status', 'approved')
                ),
            ])
            ->orderByDesc('total_businesses')
            ->get()
            ->map(function (BusinessCategory $category) use ($businessesTotal): array {
                $share = $businessesTotal > 0
                    ? (int) round(($category->total_businesses / $businessesTotal) * 100)
                    : 0;

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'total_businesses' => (int) $category->total_businesses,
                    'verified_businesses' => (int) $category->verified_businesses,
                    'share_percentage' => $share,
                ];
            })
            ->values()
            ->all();

        $programsSummary = [
            'total' => Program::query()->count(),
            'published' => Program::query()->where('status', Program::STATUS_PUBLISHED)->count(),
            'draft' => Program::query()->where('status', Program::STATUS_DRAFT)->count(),
            'closed' => Program::query()->where('status', Program::STATUS_CLOSED)->count(),
            'total_quota' => (int) Program::query()->where('status', Program::STATUS_PUBLISHED)->sum('quota'),
            'applications_total' => ProgramApplication::query()->count(),
            'applications_pending' => ProgramApplication::query()->where('status', ProgramApplication::STATUS_PENDING)->count(),
            'applications_accepted' => ProgramApplication::query()->where('status', ProgramApplication::STATUS_ACCEPTED)->count(),
            'applications_confirmed' => ProgramApplication::query()->where('status', ProgramApplication::STATUS_CONFIRMED)->count(),
            'applications_rejected' => ProgramApplication::query()->where('status', ProgramApplication::STATUS_REJECTED)->count(),
        ];
        $programsSummary['occupied_slots'] = $programsSummary['applications_accepted'] + $programsSummary['applications_confirmed'];

        $activePrograms = Program::query()
            ->where('status', Program::STATUS_PUBLISHED)
            ->withCount([
                'applications as occupied_count' => fn ($q) => $q->whereIn('status', ProgramApplication::OCCUPIED_STATUSES),
                'applications as pending_count' => fn ($q) => $q->where('status', ProgramApplication::STATUS_PENDING),
            ])
            ->latest('starts_at')
            ->take(5)
            ->get()
            ->map(function (Program $program): array {
                $quota = max((int) $program->quota, 0);
                $occupied = (int) $program->occupied_count;
                $fillPercentage = $quota > 0
                    ? min(100, (int) round(($occupied / $quota) * 100))
                    : 0;

                return [
                    'id' => $program->id,
                    'title' => $program->title,
                    'category' => $program->category ?? 'Umum',
                    'quota' => $quota,
                    'occupied' => $occupied,
                    'pending' => (int) $program->pending_count,
                    'fill_percentage' => $fillPercentage,
                ];
            })
            ->values()
            ->all();

        $proposalsSummary = [
            'total' => CollaborationProposal::query()->count(),
            'pending' => CollaborationProposal::query()->where('status', CollaborationProposal::STATUS_PENDING)->count(),
            'accepted' => CollaborationProposal::query()->where('status', CollaborationProposal::STATUS_ACCEPTED)->count(),
            'rejected' => CollaborationProposal::query()->where('status', CollaborationProposal::STATUS_REJECTED)->count(),
            'ongoing' => CollaborationProposal::query()->where('status', CollaborationProposal::STATUS_ONGOING)->count(),
            'completed' => CollaborationProposal::query()->where('status', CollaborationProposal::STATUS_COMPLETED)->count(),
            'terminated' => CollaborationProposal::query()->where('status', CollaborationProposal::STATUS_TERMINATED)->count(),
        ];

        $partnershipsSummary = [
            'active_total' => $proposalsSummary['accepted']
                + $proposalsSummary['ongoing']
                + $proposalsSummary['completed']
                + $proposalsSummary['terminated'],
            'accepted' => $proposalsSummary['accepted'],
            'ongoing' => $proposalsSummary['ongoing'],
            'completed' => $proposalsSummary['completed'],
            'terminated' => $proposalsSummary['terminated'],
            'mediations_open' => MediationRequest::query()
                ->whereIn('status', ['pending', 'in_progress'])
                ->count(),
        ];

        return [
            'umkm' => [
                'total' => $businessesTotal,
                'published' => $businessesPublished,
                'verified' => $businessesVerified,
                'unverified' => max(0, $businessesTotal - $businessesVerified),
            ],
            'verifications' => $verificationCounts,
            'categories' => $categoriesSummary,
            'programs' => $programsSummary,
            'active_programs' => $activePrograms,
            'proposals' => $proposalsSummary,
            'partnerships' => $partnershipsSummary,
        ];
    }
}
