<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\CollaborationProposal;
use App\Models\Program;
use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    /**
     * Dashboard Superadmin: ringkasan akun, antrean verifikasi, aktivitas ekosistem, dan audit terbaru.
     */
    public function __invoke(Request $request): Response
    {
        $recent = AuditLog::with('actor:id,name,role')->latest('id')->limit(6)->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'description' => $log->description,
                'actor' => $log->actor?->name ?? 'Sistem',
                'created_at' => $log->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i'),
            ]);

        return Inertia::render('Dashboard', [
            'role' => $request->user()->role,
            'admin' => [
                'stats' => [
                    'users_total' => User::count(),
                    'users_disabled' => User::where('account_status', User::STATUS_DISABLED)->count(),
                    'pemda_total' => User::where('role', User::ROLE_PEMDA)->count(),
                    'businesses_total' => Business::count(),
                    'businesses_published' => Business::whereNotNull('published_at')->count(),
                    'verifications_pending' => VerificationRequest::where('status', 'pending')->count(),
                    'programs_published' => Program::where('status', Program::STATUS_PUBLISHED)->count(),
                    'partnerships_active' => CollaborationProposal::whereIn('status', [
                        CollaborationProposal::STATUS_ACCEPTED,
                        CollaborationProposal::STATUS_ONGOING,
                    ])->count(),
                ],
                'recent_audits' => $recent,
            ],
        ]);
    }
}
