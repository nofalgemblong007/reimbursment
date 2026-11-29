<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\ApprovalDocumentController;
use App\Http\Controllers\Atasan\ReviewController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\Karyawan\ClaimController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Pengelola\UserManagementController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check() && Auth::user()->is_active) {
        return redirect()->to(Auth::user()->dashboardRoute());
    }
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    // Shared Profile (all 4 roles)
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profil/foto/{user}', [ProfileController::class, 'avatar'])->name('profile.avatar');

    // In-App Notifications
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // Approval Documents & Authorized Attachments (Karyawan, Atasan & Finance)
    Route::middleware('role:karyawan,atasan,finance')->group(function () {
        Route::get('/dokumen/{claim}/cetak/{category?}', [ApprovalDocumentController::class, 'show'])->name('documents.print');
        Route::get('/dokumen/{claim}/unduh', [ApprovalDocumentController::class, 'downloadPdf'])->name('documents.download');
        Route::post('/dokumen/{claim}/retry-pdf', [ApprovalDocumentController::class, 'retryPdf'])->name('documents.retry-pdf');
        Route::get('/lampiran/{attachment}', [ApprovalDocumentController::class, 'viewAttachment'])->name('attachments.view');
    });

    // 1. PORTAL KARYAWAN (Landing: /karyawan/reimburse)
    Route::prefix('karyawan')
        ->name('karyawan.')
        ->middleware('role:karyawan')
        ->group(function () {
            Route::get('/reimburse', [ClaimController::class, 'dashboard'])->name('dashboard');
            Route::get('/pengajuan', [ClaimController::class, 'index'])->name('claims.index');
            Route::get('/pengajuan/buat', [ClaimController::class, 'create'])->name('claims.create');
            Route::post('/pengajuan', [ClaimController::class, 'store'])->name('claims.store');
            Route::get('/pengajuan/{claim}', [ClaimController::class, 'show'])->name('claims.show');
            Route::get('/pengajuan/{claim}/edit', [ClaimController::class, 'edit'])->name('claims.edit');
            Route::put('/pengajuan/{claim}', [ClaimController::class, 'update'])->name('claims.update');
            Route::delete('/pengajuan/{claim}', [ClaimController::class, 'destroy'])->name('claims.destroy');
            Route::post('/hitung-jarak-maps', [ClaimController::class, 'calculateMapsDistance'])->name('maps.distance');
            Route::get('/dokumen-disetujui', [ClaimController::class, 'approvedDocuments'])->name('documents.index');
        });

    // 2. PORTAL ATASAN (Landing: /atasan/pemeriksaan)
    Route::prefix('atasan')
        ->name('atasan.')
        ->middleware('role:atasan')
        ->group(function () {
            Route::get('/pemeriksaan', [ReviewController::class, 'dashboard'])->name('dashboard');
            Route::get('/antrean', [ReviewController::class, 'index'])->name('claims.index');
            Route::get('/riwayat', [ReviewController::class, 'history'])->name('history.index');
            Route::get('/dokumen-disetujui', [ReviewController::class, 'approvedDocuments'])->name('documents.index');
            Route::get('/pengajuan/{claim}', [ReviewController::class, 'show'])->name('claims.show');
            Route::post('/pengajuan/{claim}/keputusan', [ReviewController::class, 'decide'])->name('claims.decide');
        });

    // 3. PORTAL FINANCE (Landing: /finance/pemeriksaan) — Verifikasi Bukti & Analisis ELA
    Route::prefix('finance')
        ->name('finance.')
        ->middleware('role:finance')
        ->group(function () {
            Route::get('/pemeriksaan', [FinanceController::class, 'dashboard'])->name('dashboard');
            Route::get('/antrean', [FinanceController::class, 'index'])->name('claims.index');
            Route::get('/riwayat', [FinanceController::class, 'history'])->name('history.index');
            Route::get('/dokumen-disetujui', [FinanceController::class, 'approvedDocuments'])->name('documents.index');
            Route::get('/pengajuan/{claim}', [FinanceController::class, 'show'])->name('claims.show');
            Route::post('/pengajuan/{claim}/keputusan', [FinanceController::class, 'decide'])->name('claims.decide');
            Route::get('/ela-scanner', [FinanceController::class, 'elaScanner'])->name('ela.scanner');
            Route::post('/ela-scanner/analyze', [FinanceController::class, 'analyzeUploadedEla'])->name('ela.analyze-upload');
            Route::post('/ela/{attachment}/analyze', [FinanceController::class, 'analyzeEla'])->name('ela.analyze');
            Route::get('/ela/{attachment}/image', [FinanceController::class, 'elaImage'])->name('ela.image');
        });

    // 4. PORTAL ADMIN (Landing: /admin/dashboard) — Master Data & Laporan (tanpa hak ACC atau kelola akun)
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function () {
            Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
            Route::get('/kategori', [AdminController::class, 'categories'])->name('categories.index');
            Route::put('/kategori', [AdminController::class, 'updateCategories'])->name('categories.update');
            Route::get('/tarif', [AdminController::class, 'rates'])->name('rates.index');
            Route::put('/tarif', [AdminController::class, 'updateRates'])->name('rates.update');
            Route::get('/laporan', [AdminController::class, 'reports'])->name('reports.index');
            Route::get('/pengaturan', [AdminController::class, 'settings'])->name('settings.index');
            Route::put('/pengaturan', [AdminController::class, 'updateSettings'])->name('settings.update');
        });

    // 4. PORTAL PENGELOLA AKUN (Landing: /manajemen-akun/dashboard, wajib permission manage_accounts)
    Route::prefix('manajemen-akun')
        ->name('pengelola.')
        ->middleware(['role:pengelola', 'permission:manage_accounts'])
        ->group(function () {
            Route::get('/dashboard', [UserManagementController::class, 'dashboard'])->name('dashboard');
            Route::get('/pengguna', [UserManagementController::class, 'index'])->name('users.index');
            Route::get('/pengguna/tambah', [UserManagementController::class, 'create'])->name('users.create');
            Route::post('/pengguna', [UserManagementController::class, 'store'])->name('users.store');
            Route::get('/pengguna/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
            Route::put('/pengguna/{user}', [UserManagementController::class, 'update'])->name('users.update');
            Route::patch('/pengguna/{user}/toggle-aktif', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');
            Route::delete('/pengguna/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
            Route::post('/pengguna/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');
            Route::get('/hari-libur', [UserManagementController::class, 'holidays'])->name('holidays.index');
            Route::post('/hari-libur', [UserManagementController::class, 'storeHoliday'])->name('holidays.store');
            Route::delete('/hari-libur/{holiday}', [UserManagementController::class, 'destroyHoliday'])->name('holidays.destroy');
            Route::get('/riwayat-akun', [UserManagementController::class, 'auditLogs'])->name('audit.index');
        });
});
