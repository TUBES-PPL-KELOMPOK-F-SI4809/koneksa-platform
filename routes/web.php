<?php

use App\Http\Controllers\Admin\SupervisionController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BusinessProfileController;
use App\Http\Controllers\CollaborationController;
use App\Http\Controllers\CollaborationProposalController;
use App\Http\Controllers\CollaborationResultController;
use App\Http\Controllers\CollaborationUpdateController;
use App\Http\Controllers\Dev\EvaluatorController;
use App\Http\Controllers\Inventory\RestockController;
use App\Http\Controllers\Inventory\StockDashboardController;
use App\Http\Controllers\Inventory\StockSaleController;
use App\Http\Controllers\Mediation\MediationController;
use App\Http\Controllers\Mitra\DigitalOfferingController as MitraDigitalOfferingController;
use App\Http\Controllers\PartnerProfile\PartnerProfileController;
use App\Http\Controllers\PartnershipController;
use App\Http\Controllers\Pemda\PemdaDashboardController;
use App\Http\Controllers\Pemda\PemdaUmkmRecapController;
use App\Http\Controllers\Pemda\PemdaVerificationController;
use App\Http\Controllers\Product\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Program\ProgramApplicationController;
use App\Http\Controllers\Program\ProgramController;
use App\Http\Controllers\Program\ProgramInvitationController;
use App\Http\Controllers\Program\ProgramSelectionController;
use App\Http\Controllers\Program\PublicProgramController;
use App\Http\Controllers\PublicBusinessDirectoryController;
use App\Http\Controllers\PublicBusinessProfileController;
use App\Http\Controllers\Sale\SaleController;
use App\Http\Controllers\Sale\SalesReportController;
use App\Http\Controllers\Umkm\DigitalOfferingCatalogController;
use App\Http\Controllers\Umkm\VerificationRequestController;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\ProgramApplication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

Route::get('/', function () {
    $hasBusinessesTable = Schema::hasTable('businesses');

    $publishedCount = 0;
    $categoriesCount = 0;
    $featuredBusinesses = [];

    if ($hasBusinessesTable) {
        $publishedQuery = Business::query()
            ->whereNotNull('published_at')
            ->whereHas('user', fn ($q) => $q->where('account_status', User::STATUS_ENABLED));

        $publishedCount = (clone $publishedQuery)->count();
        $categoriesCount = Schema::hasTable('business_categories')
            ? BusinessCategory::count()
            : 0;

        $hasVerificationTable = Schema::hasTable('verification_requests');

        $featuredBusinesses = (clone $publishedQuery)
            ->with('category')
            ->latest('published_at')
            ->take(3)
            ->get()
            ->map(function ($b) use ($hasVerificationTable) {
                $isVerified = $hasVerificationTable
                    ? DB::table('verification_requests')
                        ->where('business_id', $b->id)
                        ->where('status', 'approved')
                        ->exists()
                    : false;

                return [
                    'id' => $b->id,
                    'name' => $b->name,
                    'description' => $b->description,
                    'district' => $b->district,
                    'category_name' => $b->category?->name ?? 'Umum',
                    'is_verified' => $isVerified,
                    'logo_path' => $b->logo_path,
                    'business_needs' => $b->business_needs,
                ];
            });
    }

    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'stats' => [
            'businesses_count' => $publishedCount,
            'categories_count' => $categoriesCount,
        ],
        'featured_businesses' => $featuredBusinesses,
    ]);
})->name('landing');

/*
|--------------------------------------------------------------------------
| Direktori Publik UMKM & Detail Profil (FR-10 / KSA-156, FR-11 / KSA-68)
|--------------------------------------------------------------------------
*/
Route::get('/businesses', [PublicBusinessDirectoryController::class, 'index'])->name('businesses.index');
Route::get('/direktori', [PublicBusinessDirectoryController::class, 'index'])->name('direktori.index');
Route::get('/businesses/{business}', [PublicBusinessProfileController::class, 'show'])->name('public.businesses.show');
Route::get('/direktori/{business}', [PublicBusinessProfileController::class, 'show'])->name('direktori.show');

/*
|--------------------------------------------------------------------------
| Katalog Program Pemerintah Publik & Detail (FR-14.1 / KSA-116)
|--------------------------------------------------------------------------
*/
Route::get('/programs', [PublicProgramController::class, 'index'])->name('programs.index');
Route::get('/programs/{program}', [PublicProgramController::class, 'show'])->name('programs.show');

Route::get('/dashboard', function (Request $request, StockDashboardController $stockDashboard) {
    $user = $request->user();
    if ($user->isUmkm()) {
        return $stockDashboard($request);
    }

    if ($user->isPemda()) {
        return redirect()->route('pemda.dashboard');
    }

    $pendingVipInvitationsCount = ($user->isMitra() && $user->partnerProfile)
        ? ProgramApplication::query()
            ->where('partner_profile_id', $user->partnerProfile->id)
            ->where('entry_type', ProgramApplication::ENTRY_VIP_INVITATION)
            ->where('status', ProgramApplication::STATUS_PENDING)
            ->count()
        : 0;

    return Inertia::render('Dashboard', [
        'role' => $user->role,
        'pendingVipInvitationsCount' => $pendingVipInvitationsCount,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::middleware('can:manage-business-profile')->group(function () {
        Route::get('/business-profile', [BusinessProfileController::class, 'edit'])->name('business-profile.edit');
        Route::put('/business-profile', [BusinessProfileController::class, 'update'])->name('business-profile.update');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Modul Proposal Kolaborasi Bisnis (FR-12 / KSA-88)
    Route::get('/proposals', [CollaborationProposalController::class, 'index'])->name('proposals.index');
    Route::post('/proposals', [CollaborationProposalController::class, 'store'])->name('proposals.store');
    Route::post('/proposals/{proposal}/respond', [CollaborationProposalController::class, 'respond'])->name('proposals.respond');

    // Modul Pengelolaan Status Kemitraan Bilateral (FR-17 / KSA-92)
    Route::get('/partnerships', [PartnershipController::class, 'index'])->name('partnerships.index');
    Route::post('/partnerships/{proposal}/transition', [PartnershipController::class, 'transition'])->name('partnerships.transition');
    Route::post('/partnerships/{proposal}/transition/respond', [PartnershipController::class, 'respondTransition'])->name('partnerships.transition.respond');

    // Modul Catatan Perkembangan & Progres Kemitraan (FR-25 / KSA-100)
    Route::get('/partnerships/{proposal}/updates', [CollaborationUpdateController::class, 'index'])->name('partnerships.updates.index');
    Route::post('/partnerships/{proposal}/updates', [CollaborationUpdateController::class, 'store'])->name('partnerships.updates.store');

    // Modul Pencatatan Hasil Kolaborasi (FR-30.1 / KSA-108)
    Route::get('/partnerships/{proposal}/result', [CollaborationResultController::class, 'show'])->name('partnerships.result.show');
    Route::post('/partnerships/{proposal}/result', [CollaborationResultController::class, 'store'])->name('partnerships.result.store');

    // Modul Fasilitasi & Mediasi Kemitraan (FR-28)
    Route::post('/proposals/{proposal}/mediation', [MediationController::class, 'store'])
        ->name('proposals.mediation.store');

    // Modul Kesepakatan & Target Kemitraan (FR-24 / KSA-96)
    Route::get('/collaborations', [CollaborationController::class, 'index'])->name('collaborations.index');
    Route::get('/collaborations/create', [CollaborationController::class, 'create'])->name('collaborations.create');
    Route::post('/collaborations', [CollaborationController::class, 'store'])->name('collaborations.store');
    Route::get('/collaborations/{collaboration}', [CollaborationController::class, 'show'])->name('collaborations.show');
    Route::put('/collaborations/{collaboration}', [CollaborationController::class, 'update'])->name('collaborations.update');
    Route::get('/proposals/{proposal}/collaboration', [CollaborationController::class, 'showByProposal'])->name('proposals.collaboration.show');
    Route::post('/proposals/{proposal}/collaboration', [CollaborationController::class, 'storeByProposal'])->name('proposals.collaboration.store');

    // Pendaftaran Program Pemerintah & Monitoring Status (FR-14.2 / KSA-116)
    Route::post('/programs/{program}/apply', [ProgramApplicationController::class, 'store'])->name('programs.apply');
    Route::get('/my-programs', [ProgramApplicationController::class, 'index'])->name('program-applications.index');

    // Undangan Khusus (VIP) & Respon Kehadiran Penerima (FR-26.2 / KSA-124)
    Route::get('/my-invitations', [ProgramInvitationController::class, 'index'])->name('program-invitations.index');
    Route::patch('/my-invitations/{application}/respond', [ProgramInvitationController::class, 'respond'])->name('program-invitations.respond');
});

/*
|--------------------------------------------------------------------------
| Grup Rute Modul Berdasarkan Role & Ownership (KSA-12, KSA-35)
|--------------------------------------------------------------------------
*/

// Modul UMKM (Hanya Role 'umkm')
Route::middleware(['auth', 'role:umkm'])
    ->prefix('umkm')
    ->name('umkm.')
    ->group(function () {
        Route::get('/dashboard', StockDashboardController::class)->name('dashboard');
        Route::get('/inventory', [RestockController::class, 'index'])->name('inventory.index');
        Route::post('/inventory/sales', [StockSaleController::class, 'store'])->name('inventory.sales.store');
        Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::get('/sales/report', [SalesReportController::class, 'index'])->name('sales.report');
        Route::get('/sales/report/export', [SalesReportController::class, 'export'])->name('sales.report.export');
        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');
        Route::get('/offerings', [DigitalOfferingCatalogController::class, 'index'])->name('offerings.index');
        Route::get('/verification', [VerificationRequestController::class, 'index'])->name('verification.index');
        Route::post('/verification', [VerificationRequestController::class, 'store'])->name('verification.store');
        Route::post('/inventory/{variant}/restocks', [RestockController::class, 'store'])->name('inventory.restocks.store');
        Route::get('/business/{business}', [BusinessProfileController::class, 'show'])
            ->can('view', 'business')
            ->name('business.show');
        Route::put('/business/{business}', fn (Business $business) => response()->json(['message' => 'Profil usaha berhasil diperbarui']))
            ->can('update', 'business')
            ->name('business.update');
        Route::delete('/business/{business}', fn (Business $business) => response()->json(['message' => 'Profil usaha berhasil dihapus']))
            ->can('delete', 'business')
            ->name('business.destroy');
    });

// Modul Mitra Industri (Hanya Role 'mitra')
Route::middleware(['auth', 'role:mitra'])
    ->prefix('mitra')
    ->name('mitra.')
    ->group(function () {
        Route::get('/dashboard', function (Request $request) {
            $user = $request->user();
            $pendingVipInvitationsCount = $user->partnerProfile
                ? ProgramApplication::query()
                    ->where('partner_profile_id', $user->partnerProfile->id)
                    ->where('entry_type', ProgramApplication::ENTRY_VIP_INVITATION)
                    ->where('status', ProgramApplication::STATUS_PENDING)
                    ->count()
                : 0;

            return Inertia::render('Dashboard', [
                'role' => $user->role,
                'pendingVipInvitationsCount' => $pendingVipInvitationsCount,
            ]);
        })->name('dashboard');

        // Profil Organisasi Mitra (FR-16 / KSA-72)
        Route::get('/profile', [PartnerProfileController::class, 'edit'])->name('profile.edit');
        Route::post('/profile', [PartnerProfileController::class, 'store'])->name('profile.store');
        Route::get('/profile/{partnerProfile}', [PartnerProfileController::class, 'show'])
            ->can('view', 'partnerProfile')
            ->name('profile.show');
        Route::put('/profile/{partnerProfile}', [PartnerProfileController::class, 'update'])
            ->can('update', 'partnerProfile')
            ->name('profile.update');
        Route::delete('/profile/{partnerProfile}', [PartnerProfileController::class, 'destroy'])
            ->can('delete', 'partnerProfile')
            ->name('profile.destroy');

        // Publikasi Penawaran Solusi Digital Mitra (FR-18.1 / KSA-76)
        Route::get('/offerings', [MitraDigitalOfferingController::class, 'index'])->name('offerings.index');
        Route::post('/offerings', [MitraDigitalOfferingController::class, 'store'])->name('offerings.store');
        Route::put('/offerings/{digitalOffering}', [MitraDigitalOfferingController::class, 'update'])->name('offerings.update');
        Route::post('/offerings/{digitalOffering}/publish', [MitraDigitalOfferingController::class, 'togglePublish'])->name('offerings.publish');
        Route::post('/offerings/{digitalOffering}/archive', [MitraDigitalOfferingController::class, 'archive'])->name('offerings.archive');
    });

// Modul Pemerintah Daerah (Hanya Role 'pemda')
Route::middleware(['auth', 'role:pemda'])
    ->prefix('pemda')
    ->name('pemda.')
    ->group(function () {
        Route::get('/dashboard', [PemdaDashboardController::class, 'index'])->name('dashboard');

        Route::get('/monitoring', [PemdaDashboardController::class, 'monitoring'])->name('monitoring');

        Route::get('/partnership-results', [CollaborationResultController::class, 'recap'])->name('partnership-results.index');
        Route::get('/umkm-recap', [PemdaUmkmRecapController::class, 'index'])->name('umkm-recap.index');
        Route::get('/umkm-recap/export', [PemdaUmkmRecapController::class, 'export'])->name('umkm-recap.export');
        Route::get('/verifications', [PemdaVerificationController::class, 'index'])->name('verifications.index');
        Route::patch('/verifications/{verificationRequest}', [PemdaVerificationController::class, 'decide'])->name('verifications.decide');
        Route::get('/umkm/{business}', fn (Business $business) => response()->json($business))
            ->can('view', 'business')
            ->name('umkm.show');

        // Modul Fasilitasi & Mediasi Kemitraan (FR-28)
        Route::get('/mediation', [MediationController::class, 'index'])
            ->name('mediation.index');

        Route::patch('/mediation/{mediationRequest}', [MediationController::class, 'update'])
            ->name('mediation.update');

        // Pengelolaan & Publikasi Program/Event Pemda (FR-13 / KSA-112)
        Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
        Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
        Route::put('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
        Route::patch('/programs/{program}/status', [ProgramController::class, 'updateStatus'])->name('programs.status');
        Route::delete('/programs/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');
        Route::get('/programs/{program}/applicants', [ProgramSelectionController::class, 'index'])->name('programs.applicants.index');
        Route::get('/programs/{program}/participants', [ProgramSelectionController::class, 'participants'])->name('programs.participants.index');
        Route::patch('/programs/{program}/applicants-bulk', [ProgramSelectionController::class, 'bulkDecide'])->name('programs.applicants.bulk');
        Route::patch('/programs/{program}/applicants/{application}', [ProgramSelectionController::class, 'decide'])->name('programs.applicants.decide');
        Route::post('/programs/{program}/invitations', [ProgramInvitationController::class, 'store'])->name('programs.invitations.store');
    });

// Modul Superadmin (Hanya Role 'admin')
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', fn (Request $request) => Inertia::render('Dashboard', [
            'role' => $request->user()->role,
        ]))->name('dashboard');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit_logs.index');

        // Manajemen Pengguna & Pembuatan Akun Pemda (KSA-38, KSA-39, KSA-40)
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users/pemda', [UserManagementController::class, 'storePemda'])->name('users.pemda.store');
        Route::patch('/users/{user}/status', [UserManagementController::class, 'updateStatus'])->name('users.status');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');

        // Panel Supervisi Entitas Sistem & Operasi Lintas Modul (KSA-148, KSA-149, KSA-150)
        Route::get('/supervision', [SupervisionController::class, 'index'])->name('supervision.index');
        Route::patch('/businesses/{business}/publication', [SupervisionController::class, 'toggleBusinessPublication'])
            ->name('businesses.publication');
        Route::post('/business-categories', [SupervisionController::class, 'storeCategory'])
            ->name('categories.store');
    });

Route::post('/_evaluator/switch', [EvaluatorController::class, 'switchRole'])->name('evaluator.switch');

require __DIR__.'/auth.php';
