<?php

use App\Http\Controllers\DirektoratOffice\DashboardController;
use App\Http\Controllers\DirektoratOffice\KinerjaController;
use App\Http\Controllers\DirektoratOffice\NotificationController;
use App\Http\Controllers\DirektoratOffice\SuratController;
use Illuminate\Support\Facades\Route;

Route::prefix('direktorat-office')
    ->name('direktorat_office.')
    ->middleware(['web'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Manajemen Persuratan
        Route::get('/surat', [SuratController::class, 'index'])->name('surat.index');
        Route::get('/lacak', [SuratController::class, 'track'])->name('lacak.index');
        Route::get('/surat/create', [SuratController::class, 'create'])->name('surat.create');
        Route::post('/surat', [SuratController::class, 'store'])->name('surat.store');
        Route::get('/surat/{letter}', [SuratController::class, 'show'])->name('surat.show');
        Route::get('/arsip-surat-keluar', [SuratController::class, 'arsip'])->name('arsip.index');
        Route::put('/surat/{letter}/draft', [SuratController::class, 'updateDraft'])->name('surat.update_draft');
        Route::post('/surat/{letter}/transition', [SuratController::class, 'transition'])->name('surat.transition');
        Route::post('/surat/ai-draft', [SuratController::class, 'aiDraft'])->name('surat.ai_draft');
        Route::get('/surat/{letter}/pdf', [SuratController::class, 'pdf'])->name('surat.pdf');
        Route::get('/surat/{letter}/attachment', [SuratController::class, 'downloadAttachment'])->name('surat.attachment');

        // Manajemen Kinerja
        Route::get('/kinerja', [KinerjaController::class, 'index'])->name('kinerja.index');
        Route::post('/kinerja/plans', [KinerjaController::class, 'storePlan'])->name('kinerja.plans.store');
        Route::put('/kinerja/plans/{plan}', [KinerjaController::class, 'updatePlan'])->name('kinerja.plans.update');
        Route::post('/kinerja/reports', [KinerjaController::class, 'storeReport'])->name('kinerja.reports.store');
        Route::post('/kinerja/reports/{report}/verify', [KinerjaController::class, 'verifyReport'])->name('kinerja.reports.verify');
        Route::get('/kinerja/reports/{report}/attachment', [KinerjaController::class, 'downloadAttachment'])->name('kinerja.reports.attachment');

        // Notifikasi
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read_all');
    });
