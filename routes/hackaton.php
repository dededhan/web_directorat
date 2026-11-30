<?php

use App\Http\Controllers\Hackaton\Admin\DashboardController as HackatonDashboardController;
use App\Http\Controllers\Hackaton\Admin\RegistrationController as HackatonAdminRegistrationController;
use App\Http\Controllers\Hackaton\Admin\SessionController as HackatonAdminSessionController;
use App\Http\Controllers\Hackaton\Admin\TahapController as HackatonAdminTahapController;
use App\Http\Controllers\Hackaton\Admin\RubricController as HackatonAdminRubricController;
use App\Http\Controllers\Hackaton\Admin\SubmissionAdminController as HackatonAdminSubmissionController;
use App\Http\Controllers\Hackaton\Admin\AccountManagementController as HackatonAdminAccountController;
use App\Http\Controllers\Hackaton\Admin\AnnouncementController as HackatonAdminAnnouncementController;
use App\Http\Controllers\Hackaton\ParticipantDashboardController;
use App\Http\Controllers\Hackaton\PengusulController;
use App\Http\Controllers\Hackaton\MemberController;
use App\Http\Controllers\Hackaton\ReviewerController;
use App\Http\Controllers\Hackaton\RegistrationController;
use App\Models\HackatonAnnouncement;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Hackathon Routes
|--------------------------------------------------------------------------
*/

// ── Public Info & Registration ──────────────────────────────────────────
Route::get('subdirektorat-inovasi/hackathon', function () {
    $announcements = HackatonAnnouncement::active()->latest()->get();
    return view('subdirektorat-inovasi.hackaton.index', compact('announcements'));
})->name('hackaton.info');
Route::redirect('subdirektorat-inovasi/hackaton', '/subdirektorat-inovasi/hackathon', 301);

Route::get('hackathon', function () {
    return redirect()->route('hackaton.info');
});
Route::get('hackaton', function () {
    return redirect()->route('hackaton.info');
});

Route::prefix('hackathon/register')
    ->name('hackaton.register.')
    ->group(function () {
        Route::get('/', [RegistrationController::class, 'showForm'])->name('form');
        Route::post('/', [RegistrationController::class, 'register'])->name('submit');
    });
Route::redirect('hackaton/register', '/hackathon/register', 301);

// Shareable link for Katsinov Verification (Redirects into internal dashboard view)
Route::get('hackathon/katsinov/share/{token}', [\App\Http\Controllers\Hackaton\KatsinovAssessmentController::class, 'showPublic'])
    ->name('hackaton.katsinov.show_public')
    ->middleware(['auth', 'katsinov.viewer']);
Route::redirect('hackaton/katsinov/share/{token}', '/hackathon/katsinov/share/{token}', 301);

// ── Admin Hackathon Panel ────────────────────────────────────────────────
Route::prefix('admin-hackathon')
    ->name('admin_hackaton.')
    ->middleware(['auth', 'role:admin_hackaton'])
    ->group(function () {
        // Dashboard
        Route::get('dashboard', [HackatonDashboardController::class, 'index'])->name('dashboard');

        // Pendaftaran Peserta (Registrations)
        Route::get('registrations', [HackatonAdminRegistrationController::class, 'index'])
            ->name('registrations.index');
        Route::patch('registrations/{registration}/approve', [HackatonAdminRegistrationController::class, 'approve'])
            ->name('registrations.approve');
        Route::patch('registrations/{registration}/decline', [HackatonAdminRegistrationController::class, 'decline'])
            ->name('registrations.decline');

        // Sessions CRUD
        Route::resource('sessions', HackatonAdminSessionController::class);
        Route::patch('sessions/{session}/activate', [HackatonAdminSessionController::class, 'activate'])
            ->name('sessions.activate');
        Route::patch('sessions/{session}/close', [HackatonAdminSessionController::class, 'close'])
            ->name('sessions.close');

        // Per-Session Review Rubric & Checklist Configuration (Tahap 1 Administratif & Tahap 2 Substantif)
        Route::prefix('sessions/{session}/rubric')->name('sessions.rubric.')->group(function () {
            Route::get('/', [HackatonAdminRubricController::class, 'index'])->name('index');

            // Tahap 1: Administratif Checklist Items
            Route::post('admin-items', [HackatonAdminRubricController::class, 'storeAdminItem'])->name('admin_items.store');
            Route::put('admin-items/{item}', [HackatonAdminRubricController::class, 'updateAdminItem'])->name('admin_items.update');
            Route::delete('admin-items/{item}', [HackatonAdminRubricController::class, 'destroyAdminItem'])->name('admin_items.destroy');
            Route::post('admin-items/load-default', [HackatonAdminRubricController::class, 'loadDefaultAdminItems'])->name('admin_items.load_default');

            // Tahap 2: Substantif Kriteria & Butir
            Route::post('kriterias', [HackatonAdminRubricController::class, 'storeKriteria'])->name('kriterias.store');
            Route::put('kriterias/{kriteria}', [HackatonAdminRubricController::class, 'updateKriteria'])->name('kriterias.update');
            Route::delete('kriterias/{kriteria}', [HackatonAdminRubricController::class, 'destroyKriteria'])->name('kriterias.destroy');
            Route::post('kriterias/{kriteria}/items', [HackatonAdminRubricController::class, 'storeSubstantifItem'])->name('items.store');
            Route::put('items/{item}', [HackatonAdminRubricController::class, 'updateSubstantifItem'])->name('items.update');
            Route::delete('items/{item}', [HackatonAdminRubricController::class, 'destroySubstantifItem'])->name('items.destroy');
            Route::post('substantif/load-default', [HackatonAdminRubricController::class, 'loadDefaultSubstantifRubric'])->name('substantif.load_default');
        });

        // Tahap & Form Builder
        Route::post('sessions/{session}/tahap', [HackatonAdminTahapController::class, 'store'])
            ->name('tahap.store');
        Route::get('tahap/{tahap}/edit', [HackatonAdminTahapController::class, 'edit'])
            ->name('tahap.edit');
        Route::put('tahap/{tahap}', [HackatonAdminTahapController::class, 'update'])
            ->name('tahap.update');
        Route::delete('tahap/{tahap}', [HackatonAdminTahapController::class, 'destroy'])
            ->name('tahap.destroy');

        Route::post('tahap/{tahap}/fields', [HackatonAdminTahapController::class, 'storeField'])
            ->name('tahap.fields.store');
        Route::put('fields/{field}', [HackatonAdminTahapController::class, 'updateField'])
            ->name('tahap.fields.update');
        Route::delete('fields/{field}', [HackatonAdminTahapController::class, 'destroyField'])
            ->name('tahap.fields.destroy');
        Route::patch('tahap/{tahap}/fields/reorder', [HackatonAdminTahapController::class, 'reorderFields'])
            ->name('tahap.fields.reorder');
        Route::patch('fields/{field}/move', [HackatonAdminTahapController::class, 'moveField'])
            ->name('tahap.fields.move');
        Route::patch('tahap/{tahap}/fields/{field}/move-order/{direction}', [HackatonAdminTahapController::class, 'moveFieldOrder'])
            ->name('tahap.fields.move_order')
            ->where('direction', 'up|down');

        Route::post('tahap/{tahap}/sections', [HackatonAdminTahapController::class, 'storeSection'])
            ->name('tahap.sections.store');
        Route::put('sections/{section}', [HackatonAdminTahapController::class, 'updateSection'])
            ->name('tahap.sections.update');
        Route::delete('sections/{section}', [HackatonAdminTahapController::class, 'destroySection'])
            ->name('tahap.sections.destroy');
        Route::patch('tahap/{tahap}/sections/reorder', [HackatonAdminTahapController::class, 'reorderSections'])
            ->name('tahap.sections.reorder');

        // Submissions Management (scoped per session)
        Route::get('sessions/{session}/submissions', [HackatonAdminSubmissionController::class, 'index'])
            ->name('submissions.index');
        Route::get('sessions/{session}/submissions/export', [HackatonAdminSubmissionController::class, 'exportSubmissions'])
            ->name('submissions.export');
        Route::get('sessions/{session}/submissions/export-zip', [HackatonAdminSubmissionController::class, 'exportSubmissionsZip'])
            ->name('submissions.export_zip');
        Route::get('sessions/{session}/submissions/scores', [HackatonAdminSubmissionController::class, 'scores'])
            ->name('submissions.scores');
        Route::get('sessions/{session}/submissions/scores/export', [HackatonAdminSubmissionController::class, 'exportExcel'])
            ->name('submissions.scores.export');
        Route::get('sessions/{session}/submissions/{submission}/export', [HackatonAdminSubmissionController::class, 'exportSingleSubmission'])
            ->name('submissions.export_single');
        Route::get('sessions/{session}/submissions/{submission}/export-zip', [HackatonAdminSubmissionController::class, 'exportSingleSubmissionZip'])
            ->name('submissions.export_single_zip');
        Route::get('sessions/{session}/submissions/{submission}', [HackatonAdminSubmissionController::class, 'show'])
            ->name('submissions.show');
        Route::delete('sessions/{session}/submissions/{submission}', [HackatonAdminSubmissionController::class, 'destroy'])
            ->name('submissions.destroy');
        Route::patch('sessions/{session}/submissions/{submission}/status', [HackatonAdminSubmissionController::class, 'updateStatus'])
            ->name('submissions.updateStatus');
        Route::patch('sessions/{session}/submissions/{submission}/assign-reviewer', [HackatonAdminSubmissionController::class, 'assignReviewer'])
            ->name('submissions.assignReviewer');
        Route::patch('submission-tahap/{submissionTahap}/status', [HackatonAdminSubmissionController::class, 'updateTahapStatus'])
            ->name('submissions.updateTahapStatus');

        // Member Management by Admin
        Route::patch('sessions/{session}/submissions/{submission}/members/{member}/approve', [HackatonAdminSubmissionController::class, 'approveMember'])
            ->name('submissions.members.approve');
        Route::patch('sessions/{session}/submissions/{submission}/members/{member}/reject', [HackatonAdminSubmissionController::class, 'rejectMember'])
            ->name('submissions.members.reject');
        Route::post('sessions/{session}/submissions/{submission}/members', [HackatonAdminSubmissionController::class, 'storeMember'])
            ->name('submissions.members.store');
        Route::put('sessions/{session}/submissions/{submission}/members/{member}', [HackatonAdminSubmissionController::class, 'updateMember'])
            ->name('submissions.members.update');
        Route::delete('sessions/{session}/submissions/{submission}/members/{member}', [HackatonAdminSubmissionController::class, 'destroyMember'])
            ->name('submissions.members.destroy');
        Route::get('members/search', [HackatonAdminSubmissionController::class, 'searchUsers'])
            ->name('members.search');

        // Accounts Management
        Route::get('accounts', [HackatonAdminAccountController::class, 'index'])
            ->name('accounts.index');
        Route::get('accounts/create', [HackatonAdminAccountController::class, 'create'])
            ->name('accounts.create');
        Route::post('accounts', [HackatonAdminAccountController::class, 'store'])
            ->name('accounts.store');
        Route::get('accounts/{user}/edit', [HackatonAdminAccountController::class, 'edit'])
            ->name('accounts.edit');
        Route::put('accounts/{user}', [HackatonAdminAccountController::class, 'update'])
            ->name('accounts.update');
        Route::delete('accounts/{user}', [HackatonAdminAccountController::class, 'destroy'])
            ->name('accounts.destroy');

        // Announcements Management
        Route::get('announcements', [HackatonAdminAnnouncementController::class, 'index'])
            ->name('announcements.index');
        Route::post('announcements', [HackatonAdminAnnouncementController::class, 'store'])
            ->name('announcements.store');
        Route::put('announcements/{announcement}', [HackatonAdminAnnouncementController::class, 'update'])
            ->name('announcements.update');
        Route::patch('announcements/{announcement}/toggle', [HackatonAdminAnnouncementController::class, 'toggle'])
            ->name('announcements.toggle');
        Route::delete('announcements/{announcement}', [HackatonAdminAnnouncementController::class, 'destroy'])
            ->name('announcements.destroy');
    });

// Fallback redirects for legacy admin URL
Route::redirect('admin-hackaton', '/admin-hackathon', 301);
Route::redirect('admin-hackaton/{any}', '/admin-hackathon/{any}', 301)->where('any', '.*');

// ── Portal Terpadu Semua Role Peserta & Reviewer ────────────────────────
$allParticipantAndReviewerRoles = 'hackaton_dosen,hackaton_dosen_eksternal,hackaton_tendik,hackaton_alumni,hackaton_peneliti,hackaton_dudi,hackaton_mahasiswa,reviewer_hackaton,reviewer_inovchalenge,reviewer_equity,dosen,tendik,admin_hackaton,superadmin,admin,admin_inovasi,admin_inovchalenge,admin_direktorat,mahasiswa,alumni,dudi,peneliti,registered_user';

Route::prefix('hackathon')
    ->name('hackaton.')
    ->middleware(['auth', "role:{$allParticipantAndReviewerRoles}", 'hackaton.phone'])
    ->group(function () {

        // Dashboard Terpadu (Dinamis Menyesuaikan Role)
        Route::get('dashboard', [ParticipantDashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('templates/{field}/download', [PengusulController::class, 'downloadTemplate'])
            ->name('templates.download');
        Route::put('dashboard/phone', [ParticipantDashboardController::class, 'updatePhone'])
            ->name('phone.update');
        Route::put('dashboard/profile', [ParticipantDashboardController::class, 'updateProfile'])
            ->name('profile.update');

        // Kolaborator Undangan Tim (Approve / Reject)
        Route::patch('invitations/{member}/approve', [ParticipantDashboardController::class, 'approveInvitation'])
            ->name('invitations.approve');
        Route::patch('invitations/{member}/reject', [ParticipantDashboardController::class, 'rejectInvitation'])
            ->name('invitations.reject');

        // Read-only views for team members
        Route::get('team-submissions/{submission}', [ParticipantDashboardController::class, 'showSubmission'])
            ->name('team.show');
        Route::get('team-submissions/{submission}/tahap/{tahapId}', [ParticipantDashboardController::class, 'showTahap'])
            ->name('team.tahap');

        // Katsinov Self-Assessment View-Only & PDF (Accessible by Pengusul/Team, Reviewer, and Admin)
        Route::get('katsinov/{katsinov}', [\App\Http\Controllers\Hackaton\KatsinovAssessmentController::class, 'show'])
            ->name('katsinov.show')
            ->middleware('katsinov.viewer')
            ->whereNumber('katsinov');
        Route::get('katsinov/{katsinov}/download-pdf', [\App\Http\Controllers\Hackaton\KatsinovAssessmentController::class, 'downloadPdf'])
            ->name('katsinov.download_pdf')
            ->middleware('katsinov.viewer')
            ->whereNumber('katsinov');

        // ── Khusus Pengusul (Semua Role Peserta & Admin) ─────────────────────
        Route::middleware(['role:hackaton_dosen,hackaton_dosen_eksternal,hackaton_tendik,hackaton_alumni,hackaton_peneliti,hackaton_dudi,hackaton_mahasiswa,dosen,tendik,admin_hackaton,superadmin'])->group(function () {
            // Sessions browsing
            Route::get('sessions', [PengusulController::class, 'sessions'])
                ->name('sessions.index');
            Route::get('sessions/{session}', [PengusulController::class, 'showSession'])
                ->name('sessions.show');

            // Submissions
            Route::get('submissions', [PengusulController::class, 'mySubmissions'])
                ->name('submissions.index');
            Route::post('sessions/{session}/submissions', [PengusulController::class, 'store'])
                ->name('submissions.store');
            Route::get('submissions/{submission}', [PengusulController::class, 'showSubmission'])
                ->name('submissions.show');

            // Logbook kegiatan/progres Ketua Tim
            Route::get('submissions/{submission}/progress-logs', [PengusulController::class, 'progressLogs'])
                ->name('submissions.progress_logs.index');
            Route::post('submissions/{submission}/progress-logs', [PengusulController::class, 'storeProgressLog'])
                ->name('submissions.progress_logs.store');
            Route::get('submissions/{submission}/progress-logs/{progressLog}/edit', [PengusulController::class, 'editProgressLog'])
                ->name('submissions.progress_logs.edit');
            Route::put('submissions/{submission}/progress-logs/{progressLog}', [PengusulController::class, 'updateProgressLog'])
                ->name('submissions.progress_logs.update');
            Route::delete('submissions/{submission}/progress-logs/{progressLog}', [PengusulController::class, 'destroyProgressLog'])
                ->name('submissions.progress_logs.destroy');
            Route::get('submissions/{submission}/lembar-pengesahan', [PengusulController::class, 'showLembarPengesahan'])
                ->name('submissions.lembar_pengesahan');
            Route::match(['get', 'post'], 'submissions/{submission}/lembar-pengesahan/pdf', [PengusulController::class, 'generateLembarPengesahanPdf'])
                ->name('submissions.lembar_pengesahan.pdf');

            Route::get('submissions/{submission}/pakta-integritas', [PengusulController::class, 'showPaktaIntegritas'])
                ->name('submissions.pakta_integritas');
            Route::match(['get', 'post'], 'submissions/{submission}/pakta-integritas/pdf', [PengusulController::class, 'generatePaktaIntegritasPdf'])
                ->name('submissions.pakta_integritas.pdf');

            // Identitas Tim (Gate step)
            Route::get('submissions/{submission}/identitas', [PengusulController::class, 'showIdentitas'])
                ->name('submissions.identitas');
            Route::post('submissions/{submission}/identitas', [PengusulController::class, 'saveIdentitas'])
                ->name('submissions.identitas.save');

            // Form Tahap
            Route::get('submissions/{submission}/tahap/{tahapId}', [PengusulController::class, 'showTahap'])
                ->name('submissions.tahap');
            Route::post('submissions/{submission}/tahap/{tahapId}/save', [PengusulController::class, 'saveTahap'])
                ->name('submissions.tahap.save');
            Route::post('submissions/{submission}/tahap/{tahapId}/submit', [PengusulController::class, 'submitTahap'])
                ->name('submissions.tahap.submit');

            // Team Members Management
            Route::post('submissions/{submission}/members', [MemberController::class, 'store'])
                ->name('members.store');
            Route::put('submissions/{submission}/members/{member}', [MemberController::class, 'update'])
                ->name('members.update');
            Route::delete('submissions/{submission}/members/{member}', [MemberController::class, 'destroy'])
                ->name('members.destroy');
            Route::get('members/search', [MemberController::class, 'searchUsers'])
                ->name('members.search');

            // Anggota Tim read-only
            Route::get('my-team-submissions', [PengusulController::class, 'memberSubmissions'])
                ->name('members.team_index');

            // Katsinov Self-Assessment Generator
            Route::prefix('katsinov')->name('katsinov.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Hackaton\KatsinovAssessmentController::class, 'index'])->name('index');
                Route::get('/create', [\App\Http\Controllers\Hackaton\KatsinovAssessmentController::class, 'create'])->name('create');
                Route::get('/{katsinov}/edit', [\App\Http\Controllers\Hackaton\KatsinovAssessmentController::class, 'edit'])->name('edit');
                Route::post('/store', [\App\Http\Controllers\Hackaton\KatsinovAssessmentController::class, 'store'])->name('store');
                Route::post('/{katsinov}/signature', [\App\Http\Controllers\Hackaton\KatsinovAssessmentController::class, 'saveSignature'])->name('signature.save');
                Route::get('/{katsinov}/download-pdf', [\App\Http\Controllers\Hackaton\KatsinovAssessmentController::class, 'downloadPdf'])->name('download_pdf');
                Route::delete('/{katsinov}', [\App\Http\Controllers\Hackaton\KatsinovAssessmentController::class, 'destroy'])->name('destroy');
            });
        });


        // ── Khusus Reviewer ─────────────────────────────────────────────
        Route::middleware(['role:reviewer_hackaton,reviewer_inovchalenge,admin_hackaton'])->prefix('reviewer')->name('reviewer.')->group(function () {
            Route::get('dashboard', [ReviewerController::class, 'dashboard'])
                ->name('dashboard');
            Route::get('assignments', [ReviewerController::class, 'index'])
                ->name('assignments.index');
            Route::get('assignments/{submission}', [ReviewerController::class, 'show'])
                ->name('assignments.show');
            Route::post('assignments/{submission}/tahap/{tahap}/administratif', [ReviewerController::class, 'storeAdministratif'])
                ->name('assignments.administratif.store');
            Route::post('assignments/{submission}/tahap/{tahap}/substantif/conflict', [ReviewerController::class, 'respondConflict'])
                ->name('assignments.substantif.conflict');
            Route::post('assignments/{submission}/tahap/{tahap}/substantif', [ReviewerController::class, 'storeSubstantif'])
                ->name('assignments.substantif.store');
        });
    });

// Fallback redirects for legacy participant/portal URLs
Route::redirect('hackaton/{any}', '/hackathon/{any}', 301)->where('any', '.*');
