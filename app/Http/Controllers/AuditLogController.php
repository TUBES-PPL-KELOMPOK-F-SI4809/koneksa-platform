<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Menampilkan daftar riwayat audit trail (KSA-152 / KSA-155 / FR-32.2).
     * Hanya dapat diakses oleh peran Superadmin (admin).
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'module' => ['nullable', 'string', Rule::in(AuditLog::MODULES)],
            'action' => ['nullable', 'string', 'max:100'],
            'actor_role' => ['nullable', 'string', Rule::in(User::ROLES)],
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'string', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'string', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);

        $logs = AuditLog::with('actor:id,name,email,role')
            ->filter($filters)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('AuditLog/Index', [
            'logs' => $logs,
            'filters' => $filters,
            'modules' => AuditLog::MODULES,
        ]);
    }
}
