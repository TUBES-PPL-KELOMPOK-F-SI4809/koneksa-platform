<?php

namespace App\Http\Controllers\Pemda;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BusinessCategory;
use App\Services\AuditLogService;
use App\Services\Pemda\PemdaUmkmRecapService;
use App\Support\SafeCsv;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PemdaUmkmRecapController extends Controller
{
    public function __construct(
        private readonly PemdaUmkmRecapService $recapService,
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * Menampilkan halaman rekapitulasi UMKM daerah (FR-20.1 / KSA-136).
     */
    public function index(Request $request): Response|JsonResponse
    {
        $filters = $this->extractFilters($request);

        $businesses = $this->recapService
            ->buildFilteredQuery($filters)
            ->paginate(15)
            ->withQueryString()
            ->through(fn ($business) => $this->recapService->formatRow($business));

        $payload = [
            'businesses' => $businesses,
            'categories' => BusinessCategory::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'search' => (string) ($filters['search'] ?? ''),
                'category_id' => $filters['category_id'] ?? '',
                'publication_status' => (string) ($filters['publication_status'] ?? ''),
                'verification_status' => (string) ($filters['verification_status'] ?? ''),
            ],
            'summary' => $this->recapService->getSummaryCounts(),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Pemda/UmkmRecap/Index', $payload);
    }

    /**
     * Mengekspor rekapitulasi data UMKM daerah dalam format CSV (FR-20.2 / KSA-136).
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);

        $rows = $this->recapService->getExportRows($filters);
        $today = Carbon::now('Asia/Jakarta')->format('Y-m-d');
        $fileName = "rekap-umkm-daerah-{$today}.csv";

        $this->auditLogService->log(
            module: AuditLog::MODULE_VERIFICATION ?? 'pemda',
            action: 'pemda.umkm_recap_exported',
            description: "Mengekspor {$rows->count()} data rekap UMKM daerah ke CSV.",
            metadata: [
                'filters' => array_filter($filters, fn ($v) => $v !== null && $v !== ''),
                'exported_count' => $rows->count(),
            ],
            actor: $request->user(),
            ipAddress: $request->ip(),
        );

        return $this->streamCsvResponse($rows, $fileName);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractFilters(Request $request): array
    {
        return $request->only([
            'search',
            'category_id',
            'publication_status',
            'verification_status',
        ]);
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    private function streamCsvResponse(Collection $rows, string $fileName): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $publicationLabels = [
            'published' => 'Terpublikasi',
            'draft' => 'Draf',
        ];

        $verificationLabels = [
            'approved' => 'Terverifikasi',
            'pending' => 'Menunggu Verifikasi',
            'rejected' => 'Ditolak',
            'unverified' => 'Belum Diajukan',
        ];

        return response()->stream(function () use ($rows, $publicationLabels, $verificationLabels): void {
            $handle = fopen('php://output', 'w');

            // BOM untuk dukungan karakter UTF-8 di Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'ID UMKM',
                'Nama Usaha',
                'Pemilik',
                'Kategori Usaha',
                'Kecamatan',
                'Kelurahan',
                'Telepon Kontak',
                'Status Publikasi',
                'Status Verifikasi',
                'Tanggal Terdaftar',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, SafeCsv::row([
                    $row['id'],
                    $row['name'],
                    $row['owner_name'],
                    $row['category_name'],
                    $row['district'],
                    $row['subdistrict'],
                    $row['contact_phone'],
                    $publicationLabels[$row['publication_status']] ?? $row['publication_status'],
                    $verificationLabels[$row['verification_status']] ?? $row['verification_status'],
                    $row['registered_at'],
                ]));
            }

            fclose($handle);
        }, 200, $headers);
    }
}
