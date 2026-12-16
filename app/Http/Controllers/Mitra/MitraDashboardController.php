<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\CollaborationProposal;
use App\Models\DigitalOffering;
use App\Models\Program;
use App\Models\ProgramApplication;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MitraDashboardController extends Controller
{
    /**
     * Dashboard Mitra Industri: ringkasan proposal, kemitraan, penawaran, dan program.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $profile = $user->partnerProfile;

        $proposals = collect();
        $stats = [
            'awaiting_response' => 0,
            'ongoing' => 0,
            'completed' => 0,
            'total' => 0,
            'offerings_published' => 0,
            'offerings_draft' => 0,
            'programs_joined' => 0,
        ];
        $openPrograms = [];
        $vip = 0;

        if ($profile) {
            $base = CollaborationProposal::query()->where('partner_profile_id', $profile->id);

            $stats['total'] = (clone $base)->count();
            $stats['awaiting_response'] = (clone $base)
                ->where('status', CollaborationProposal::STATUS_PENDING)
                ->where('initiated_by', '!=', $user->id)
                ->count();
            $stats['ongoing'] = (clone $base)->where('status', CollaborationProposal::STATUS_ONGOING)->count();
            $stats['completed'] = (clone $base)->where('status', CollaborationProposal::STATUS_COMPLETED)->count();

            $offerings = DigitalOffering::query()->active()->where('partner_profile_id', $profile->id);
            $stats['offerings_published'] = (clone $offerings)->whereNotNull('published_at')->count();
            $stats['offerings_draft'] = (clone $offerings)->whereNull('published_at')->count();

            $applications = ProgramApplication::query()->where('partner_profile_id', $profile->id);
            $stats['programs_joined'] = (clone $applications)
                ->whereIn('status', [ProgramApplication::STATUS_ACCEPTED, ProgramApplication::STATUS_CONFIRMED])
                ->count();
            $vip = (clone $applications)
                ->where('entry_type', ProgramApplication::ENTRY_VIP_INVITATION)
                ->where('status', ProgramApplication::STATUS_PENDING)
                ->count();

            $proposals = (clone $base)->with('business:id,name')->latest()->limit(5)->get()
                ->map(fn (CollaborationProposal $p) => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'business' => $p->business?->name,
                    'status' => $p->status,
                    'incoming' => $p->initiated_by !== $user->id,
                    'created_at' => $p->created_at?->translatedFormat('d M Y'),
                ]);
        }

        $openPrograms = Program::query()
            ->published()
            ->whereIn('target_participant', [Program::TARGET_MITRA, Program::TARGET_BOTH])
            ->where('registration_opens_at', '<=', now())
            ->where('registration_closes_at', '>=', now())
            ->orderBy('registration_closes_at')
            ->limit(3)
            ->get()
            ->map(fn (Program $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'closes_at' => $p->registration_closes_at?->translatedFormat('d M Y'),
            ]);

        return Inertia::render('Dashboard', [
            'role' => $user->role,
            'pendingVipInvitationsCount' => $vip,
            'mitra' => [
                'has_profile' => $profile !== null,
                'organization' => $profile?->organization_name,
                'stats' => $stats,
                'recent_proposals' => $proposals,
                'open_programs' => $openPrograms,
            ],
        ]);
    }
}
