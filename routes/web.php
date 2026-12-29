<?php

use App\Http\Controllers\Admin\SupervisionController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CollaborationResultController;
use App\Http\Controllers\Dev\EvaluatorController;
use App\Http\Controllers\Inventory\RestockController;
use App\Http\Controllers\Inventory\StockDashboardController;
use App\Http\Controllers\Inventory\StockSaleController;
use App\Http\Controllers\Koneksa\AccountController;
use App\Http\Controllers\Koneksa\NotificationController;
use App\Http\Controllers\Koneksa\OnboardingController;
use App\Http\Controllers\Koneksa\OrgController;
use App\Http\Controllers\Koneksa\PartnershipController as KoneksaPartnershipController;
use App\Http\Controllers\Koneksa\PemdaController;
use App\Http\Controllers\Koneksa\ProposalController;
use App\Http\Controllers\Koneksa\PublicController;
use App\Http\Controllers\Koneksa\UploadController;
use App\Http\Controllers\Mediation\MediationController;
use App\Http\Controllers\Mitra\DigitalOfferingController as MitraDigitalOfferingController;
use App\Http\Controllers\Pemda\PemdaUmkmRecapController;
use App\Http\Controllers\Pemda\PemdaVerificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Program\ProgramApplicationController;
use App\Http\Controllers\Program\ProgramController;
use App\Http\Controllers\Program\ProgramInvitationController;
use App\Http\Controllers\Program\ProgramSelectionController;
use App\Http\Controllers\Program\PublicProgramController;
use App\Http\Controllers\Sale\SaleController;
use App\Http\Controllers\Sale\SalesReportController;
use App\Http\Controllers\Umkm\DigitalOfferingCatalogController;
use App\Http\Controllers\Umkm\VerificationRequestController;
use App\Models\Business;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'landing'])->name('landing');

$umkmPublicPath = '/umkm';
$programsPath = '/programs';
$programItemPath = '/programs/{program}';
$dashboardPath = '/dashboard';
$pemdaPath = '/pemda';
$appProfilePath = '/app/profil';
$profilePath = '/profile';
$offeringsPath = '/offerings';

/*
|--------------------------------------------------------------------------
| Direktori Publik UMKM & Detail Profil (FR-10 / KSA-156, FR-11 / KSA-68)
|--------------------------------------------------------------------------
*/
Route::get($umkmPublicPath, [PublicController::class, 'directory'])->name('directory');
Route::get('/umkm/{slug}', [PublicController::class, 'profile'])
    // Segmen modul UMKM (/umkm/inventory, /umkm/sales, ...) bukan slug profil.
    ->where('slug', '(?!(?:dashboard|inventory|sales|products|offerings|verification|business)(?:/|$))[a-z0-9\-]+')
    ->name('directory.show');
// URL lama tetap berfungsi dengan mengarahkan ke URL referensi.
Route::redirect('/businesses', $umkmPublicPath)->name('businesses.index');
Route::redirect('/direktori', $umkmPublicPath)->name('direktori.index');
Route::get('/businesses/{business}', fn (Business $business) => redirect('/umkm/'.$business->slug))->name('public.businesses.show');
Route::get('/direktori/{business}', fn (Business $business) => redirect('/umkm/'.$business->slug))->name('direktori.show');

/*
|--------------------------------------------------------------------------
| Katalog Program Pemerintah Publik & Detail (FR-14.1 / KSA-116)
|--------------------------------------------------------------------------
*/
Route::get($programsPath, [PublicProgramController::class, 'index'])->name('programs.index');
Route::get($programItemPath, [PublicProgramController::class, 'show'])->name('programs.show');

Route::get($dashboardPath, fn (Request $request) => redirect(
    in_array($request->user()->role, [User::ROLE_PEMDA, User::ROLE_ADMIN], true) ? $pemdaPath : '/app'
))->middleware('auth')->name('dashboard');

/*
|--------------------------------------------------------------------------
| Alur referensi KONEKSA: onboarding, area UMKM/Mitra (/app) dan Pemda (/pemda)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () use ($appProfilePath) {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->middleware('role:umkm,mitra')->name('onboarding');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->middleware('role:umkm,mitra')->name('onboarding.store');
    // Simpan profil dipakai onboarding (belum punya organisasi) maupun halaman profil.
    Route::post($appProfilePath, [OrgController::class, 'saveProfile'])->middleware('role:umkm,mitra')->name('app.profile.save');

    // Pengaturan akun tetap bisa dibuka saat wajib ganti password.
    Route::get('/app/akun', [AccountController::class, 'show'])->name('account');
    Route::get('/pemda/akun', [AccountController::class, 'show'])->name('pemda.account');
    Route::delete('/akun/sesi', [AccountController::class, 'revokeOthers'])->name('account.sessions.revoke-others');
    Route::delete('/akun/sesi/{session}', [AccountController::class, 'revoke'])->name('account.sessions.revoke');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->middleware('role')->name('notifications.index');
    Route::post('/notifikasi/baca', [NotificationController::class, 'markRead'])->middleware('role')->name('notifications.read');
    Route::post('/uploads', [UploadController::class, 'store'])->middleware(['role:umkm,mitra', 'throttle:30,1'])->name('uploads.store');
});

Route::middleware(['auth', 'role:umkm,mitra', 'org'])->prefix('app')->name('app.')->group(function () {
    Route::get('/', [OrgController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [OrgController::class, 'profile'])->name('profile');
    Route::post('/profil/publikasi', [OrgController::class, 'publish'])->name('profile.publish');

    Route::get('/produk', [OrgController::class, 'products'])->name('products');
    Route::post('/produk', [OrgController::class, 'storeProduct'])->name('products.store');
    Route::put('/produk/{product}', [OrgController::class, 'updateProduct'])->name('products.update');
    Route::post('/produk/{product}/arsip', [OrgController::class, 'archiveProduct'])->name('products.archive');

    Route::get('/kebutuhan', [OrgController::class, 'needs'])->name('needs');
    Route::post('/kebutuhan', [OrgController::class, 'storeNeed'])->name('needs.store');
    Route::put('/kebutuhan/{need}', [OrgController::class, 'updateNeed'])->name('needs.update');
    Route::post('/kebutuhan/{need}/status', [OrgController::class, 'needStatus'])->name('needs.status');

    Route::get('/mitra', [OrgController::class, 'findMitra'])->name('find-mitra');
    Route::get('/cari', [OrgController::class, 'findUmkm'])->name('find-umkm');
    Route::get('/cari/{slug}', [OrgController::class, 'umkmDetail'])->name('find-umkm.show');

    Route::get('/proposal', [ProposalController::class, 'index'])->name('proposals');
    Route::post('/proposal', [ProposalController::class, 'store'])->middleware('throttle:20,1')->name('proposals.store');
    Route::get('/proposal/{proposal}', [ProposalController::class, 'show'])->name('proposals.show');
    Route::post('/proposal/{proposal}/respons', [ProposalController::class, 'respond'])->name('proposals.respond');
    Route::post('/proposal/{proposal}/tarik', [ProposalController::class, 'withdraw'])->name('proposals.withdraw');

    Route::get('/kemitraan', [KoneksaPartnershipController::class, 'index'])->name('partnerships');
    Route::get('/kemitraan/{partnership}', [KoneksaPartnershipController::class, 'show'])->name('partnerships.show');
    Route::post('/kemitraan/{partnership}/kesepakatan', [KoneksaPartnershipController::class, 'proposeAgreement'])->name('partnerships.agreement');
    Route::post('/kemitraan/{partnership}/kesepakatan/setujui', [KoneksaPartnershipController::class, 'approveAgreement'])->name('partnerships.agreement.approve');
    Route::post('/kemitraan/{partnership}/progres', [KoneksaPartnershipController::class, 'addProgress'])->name('partnerships.progress');
    Route::post('/kemitraan/{partnership}/selesai', [KoneksaPartnershipController::class, 'requestCompletion'])->name('partnerships.completion');
    Route::post('/kemitraan/{partnership}/selesai/setujui', [KoneksaPartnershipController::class, 'approveCompletion'])->name('partnerships.completion.approve');
    Route::post('/kemitraan/{partnership}/selesai/tolak', [KoneksaPartnershipController::class, 'rejectCompletion'])->name('partnerships.completion.reject');
    Route::post('/kemitraan/{partnership}/batal', [KoneksaPartnershipController::class, 'cancel'])->name('partnerships.cancel');
});

Route::middleware(['auth', 'role:pemda,admin'])->prefix('pemda')->name('monitoring.')->group(function () {
    Route::get('/', [PemdaController::class, 'dashboard'])->name('dashboard');
    Route::get('/pelaku-usaha', [PemdaController::class, 'accounts'])->name('accounts');
    Route::get('/pelaku-usaha/{user}', [PemdaController::class, 'account'])->name('accounts.show');
    Route::post('/pelaku-usaha/{user}/status', [PemdaController::class, 'setAccountStatus'])->name('accounts.status');
    Route::post('/organisasi/{org}/verifikasi', [PemdaController::class, 'verify'])->name('orgs.verify');
    Route::get('/kemitraan', [PemdaController::class, 'partnerships'])->name('partnerships');
    Route::get('/kemitraan/{partnership}', [PemdaController::class, 'partnership'])->name('partnerships.show');
    Route::post('/kemitraan/{partnership}/pengingat', [PemdaController::class, 'remind'])->name('partnerships.remind');
    Route::get('/direktori', [PemdaController::class, 'directory'])->name('directory');
    Route::get('/direktori/{slug}', [PemdaController::class, 'directoryShow'])->name('directory.show');
});

Route::middleware('auth')->group(function () use ($appProfilePath, $profilePath) {
    // URL lama diarahkan ke halaman alur referensi.
    Route::redirect('/business-profile', $appProfilePath)->name('business-profile.edit');
    Route::get($profilePath, fn (Request $request) => redirect(in_array($request->user()->role, [User::ROLE_PEMDA, User::ROLE_ADMIN], true) ? '/pemda/akun' : '/app/akun'))->name('profile.edit');
    Route::patch($profilePath, [ProfileController::class, 'update'])->name('profile.update');
    Route::delete($profilePath, [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::redirect('/proposals', '/app/proposal')->name('proposals.index');
    Route::redirect('/partnerships', '/app/kemitraan')->name('partnerships.index');

    // Proposal dari katalog Solusi Digital Mitra (FR-18.2) tetap memakai endpoint ini.

    // Modul Fasilitasi & Mediasi Kemitraan (FR-28)
    Route::post('/proposals/{proposal}/mediation', [MediationController::class, 'store'])
        ->middleware('role:umkm,mitra')
        ->name('proposals.mediation.store');

    // Pendaftaran Program Pemerintah & Monitoring Status (FR-14.2 / KSA-116)
    Route::post('/programs/{program}/apply', [ProgramApplicationController::class, 'store'])->middleware('role')->name('programs.apply');
    Route::get('/my-programs', [ProgramApplicationController::class, 'index'])->middleware('role')->name('program-applications.index');

    // Undangan Khusus (VIP) & Respon Kehadiran Penerima (FR-26.2 / KSA-124)
    Route::get('/my-invitations', [ProgramInvitationController::class, 'index'])->middleware('role')->name('program-invitations.index');
    Route::patch('/my-invitations/{application}/respond', [ProgramInvitationController::class, 'respond'])->middleware('role')->name('program-invitations.respond');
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
    ->group(function () use ($dashboardPath, $offeringsPath) {
        Route::get($dashboardPath, StockDashboardController::class)->name('dashboard');
        Route::get('/inventory', [RestockController::class, 'index'])->name('inventory.index');
        Route::post('/inventory/sales', [StockSaleController::class, 'store'])->name('inventory.sales.store');
        Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::get('/sales/report', [SalesReportController::class, 'index'])->name('sales.report');
        Route::get('/sales/report/export', [SalesReportController::class, 'export'])->name('sales.report.export');
        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
        Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
        Route::redirect('/products', '/app/produk')->name('products.index');
        Route::get($offeringsPath, [DigitalOfferingCatalogController::class, 'index'])->name('offerings.index');
        Route::get('/verification', [VerificationRequestController::class, 'index'])->name('verification.index');
        Route::post('/verification', [VerificationRequestController::class, 'store'])->name('verification.store');
        Route::post('/inventory/{variant}/restocks', [RestockController::class, 'store'])->name('inventory.restocks.store');
    });

// Modul Mitra Industri (Hanya Role 'mitra')
Route::middleware(['auth', 'role:mitra'])
    ->prefix('mitra')
    ->name('mitra.')
    ->group(function () use ($dashboardPath, $profilePath, $appProfilePath, $offeringsPath) {
        Route::redirect($dashboardPath, '/app')->name('dashboard');

        // Profil Organisasi Mitra (FR-16 / KSA-72)
        Route::redirect($profilePath, $appProfilePath)->name('profile.edit');

        // Publikasi Penawaran Solusi Digital Mitra (FR-18.1 / KSA-76)
        Route::get($offeringsPath, [MitraDigitalOfferingController::class, 'index'])->name('offerings.index');
        Route::post($offeringsPath, [MitraDigitalOfferingController::class, 'store'])->name('offerings.store');
        Route::put('/offerings/{digitalOffering}', [MitraDigitalOfferingController::class, 'update'])->name('offerings.update');
        Route::post('/offerings/{digitalOffering}/publish', [MitraDigitalOfferingController::class, 'togglePublish'])->name('offerings.publish');
        Route::post('/offerings/{digitalOffering}/archive', [MitraDigitalOfferingController::class, 'archive'])->name('offerings.archive');
    });

// Modul Pemerintah Daerah (Hanya Role 'pemda')
Route::middleware(['auth', 'role:pemda'])
    ->prefix('pemda')
    ->name('pemda.')
    ->group(function () use ($dashboardPath, $pemdaPath, $programsPath, $programItemPath) {
        Route::redirect($dashboardPath, $pemdaPath)->name('dashboard');

        Route::redirect('/monitoring', '/pemda/kemitraan')->name('monitoring');

        Route::get('/partnership-results', [CollaborationResultController::class, 'recap'])->name('partnership-results.index');
        Route::get('/umkm-recap', [PemdaUmkmRecapController::class, 'index'])->name('umkm-recap.index');
        Route::get('/umkm-recap/export', [PemdaUmkmRecapController::class, 'export'])->name('umkm-recap.export');
        Route::get('/verifications', [PemdaVerificationController::class, 'index'])->name('verifications.index');
        Route::patch('/verifications/{verificationRequest}', [PemdaVerificationController::class, 'decide'])->name('verifications.decide');
        Route::get('/umkm/{business}', fn (Business $business) => redirect('/pemda/pelaku-usaha/'.$business->user_id))
            ->can('view', 'business')
            ->name('umkm.show');

        // Modul Fasilitasi & Mediasi Kemitraan (FR-28)
        Route::get('/mediation', [MediationController::class, 'index'])
            ->name('mediation.index');

        Route::patch('/mediation/{mediationRequest}', [MediationController::class, 'update'])
            ->name('mediation.update');

        // Pengelolaan & Publikasi Program/Event Pemda (FR-13 / KSA-112)
        Route::get($programsPath, [ProgramController::class, 'index'])->name('programs.index');
        Route::post($programsPath, [ProgramController::class, 'store'])->name('programs.store');
        Route::put($programItemPath, [ProgramController::class, 'update'])->name('programs.update');
        Route::patch('/programs/{program}/status', [ProgramController::class, 'updateStatus'])->name('programs.status');
        Route::delete($programItemPath, [ProgramController::class, 'destroy'])->name('programs.destroy');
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
    ->group(function () use ($dashboardPath, $pemdaPath) {
        Route::redirect($dashboardPath, $pemdaPath)->name('dashboard');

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
