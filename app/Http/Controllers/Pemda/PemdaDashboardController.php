<?php

namespace App\Http\Controllers\Pemda;

use App\Http\Controllers\Controller;
use App\Services\Pemda\PemdaMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PemdaDashboardController extends Controller
{
    public function __construct(
        private readonly PemdaMonitoringService $monitoringService,
    ) {}

    /**
     * Menampilkan dashboard ringkasan monitoring ekosistem Pemda (FR-19 / KSA-132).
     */
    public function index(Request $request): Response|JsonResponse
    {
        $summary = $this->monitoringService->getDashboardSummary();

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'monitoring_data_ok',
                'summary' => $summary,
            ]);
        }

        return Inertia::render('Pemda/Dashboard', [
            'summary' => $summary,
        ]);
    }

    /**
     * Mengembalikan data JSON metrik monitoring ekosistem untuk Pemda (FR-19).
     */
    public function monitoring(): JsonResponse
    {
        return response()->json([
            'status' => 'monitoring_data_ok',
            'summary' => $this->monitoringService->getDashboardSummary(),
        ]);
    }
}
