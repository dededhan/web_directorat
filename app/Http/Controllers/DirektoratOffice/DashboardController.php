<?php

namespace App\Http\Controllers\DirektoratOffice;

use App\Http\Controllers\Controller;
use App\Models\DirektoratOffice\OfficeLetter;
use App\Models\DirektoratOffice\OfficeLetterLog;
use App\Models\DirektoratOffice\OfficeWeeklyPlan;
use App\Models\DirektoratOffice\OfficeWeeklyReport;
use App\Services\DirektoratOffice\OfficeRoleService;

class DashboardController extends Controller
{
    public function __construct(private readonly OfficeRoleService $roleService)
    {
    }

    /**
     * Display the unified E-Office dashboard for official letters and directorate performance.
     */
    public function index()
    {
        $stages = self::getLetterStages();
        $officeRole = $this->roleService->getOfficeRole(auth()->user());
        $officeRoleLabel = $this->roleService->getRoleLabel(auth()->user());

        // Requester/tamu hanya melihat panduan alur persuratan di dashboard utama, bukan data internal direktorat.
        if ($officeRole === OfficeRoleService::ROLE_REQUESTER) {
            return view('direktorat_office.dashboard', [
                'stages' => $stages,
                'letters' => collect(),
                'stageCounts' => array_fill_keys(array_keys($stages), 0) + ['all' => 0],
                'weeklyPlans' => collect(),
                'weeklyReports' => collect(),
                'progressRecap' => [],
                'chartData' => ['labels' => [], 'rencana' => [], 'laporan' => [], 'progress' => []],
                'recentLogs' => collect(),
                'summary' => [],
                'officeRole' => $officeRole,
                'officeRoleLabel' => $officeRoleLabel,
            ]);
        }

        $letters = OfficeLetter::with(['requester', 'pic', 'reviewer', 'approver', 'logs.user'])
            ->latest('id')
            ->get();

        $stageCounts = $this->computeStageCounts($letters, $stages);

        $weeklyPlans = OfficeWeeklyPlan::latest('id')->get();
        $weeklyReports = OfficeWeeklyReport::latest('id')->get();
        $progressRecap = KinerjaController::buildProgressRecap($weeklyPlans);
        $chartData = KinerjaController::buildWeeklyChartData($weeklyPlans, $weeklyReports);
        $recentLogs = OfficeLetterLog::with(['letter', 'user'])->latest()->take(8)->get();

        $summary = $this->buildSummary($letters, $weeklyPlans, $weeklyReports, $progressRecap);

        return view('direktorat_office.dashboard', compact(
            'stages',
            'letters',
            'stageCounts',
            'weeklyPlans',
            'weeklyReports',
            'progressRecap',
            'chartData',
            'recentLogs',
            'summary',
            'officeRole',
            'officeRoleLabel'
        ));
    }

    public static function getLetterStages(): array
    {
        return [
            'request' => [
                'key' => 'request',
                'step' => 1,
                'label' => 'Request',
                'description' => 'Pengajuan draf & data surat dari unit pengusul',
                'icon' => 'fas fa-paper-plane',
                'badge_class' => 'bg-sky-100 text-sky-800 border-sky-200',
                'dot_class' => 'bg-sky-500',
                'ring_class' => 'ring-sky-500/20 border-sky-400',
            ],
            'review' => [
                'key' => 'review',
                'step' => 2,
                'label' => 'Review',
                'description' => 'Pemeriksaan format tata naskah & substansi',
                'icon' => 'fas fa-magnifying-glass',
                'badge_class' => 'bg-amber-100 text-amber-800 border-amber-200',
                'dot_class' => 'bg-amber-500',
                'ring_class' => 'ring-amber-500/20 border-amber-400',
            ],
            'revisi' => [
                'key' => 'revisi',
                'step' => 3,
                'label' => 'Revisi',
                'description' => 'Perbaikan catatan dari verifikator/pimpinan',
                'icon' => 'fas fa-pen-to-square',
                'badge_class' => 'bg-rose-100 text-rose-800 border-rose-200',
                'dot_class' => 'bg-rose-500',
                'ring_class' => 'ring-rose-500/20 border-rose-400',
            ],
            'approve' => [
                'key' => 'approve',
                'step' => 4,
                'label' => 'Approve',
                'description' => 'Persetujuan akhir & otorisasi penandatangan',
                'icon' => 'fas fa-circle-check',
                'badge_class' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                'dot_class' => 'bg-indigo-500',
                'ring_class' => 'ring-indigo-500/20 border-indigo-400',
            ],
            'print' => [
                'key' => 'print',
                'step' => 5,
                'label' => 'Print',
                'description' => 'Penomoran resmi terbit, siap cetak & kirim',
                'icon' => 'fas fa-print',
                'badge_class' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'dot_class' => 'bg-emerald-500',
                'ring_class' => 'ring-emerald-500/20 border-emerald-400',
            ],
        ];
    }

    private function computeStageCounts($letters, array $stages): array
    {
        $counts = array_fill_keys(array_keys($stages), 0);
        foreach ($letters as $letter) {
            if (isset($counts[$letter->stage])) {
                $counts[$letter->stage]++;
            }
        }
        $counts['all'] = $letters->count();

        return $counts;
    }

    private function buildSummary($letters, $plans, $reports, array $recap): array
    {
        $overdueCount = $letters->filter(fn (OfficeLetter $l) => $l->isOverdue())->count();

        return [
            'total_surat' => $letters->count(),
            'surat_proses' => $letters->whereIn('stage', ['request', 'review', 'revisi'])->count(),
            'menunggu_review' => $letters->where('stage', 'review')->count(),
            'menunggu_approval' => $letters->where('stage', 'approve')->count(),
            'surat_selesai' => $letters->where('stage', 'print')->count(),
            'surat_terlambat' => $overdueCount,
            'total_rencana' => $plans->count(),
            'rencana_selesai' => $plans->where('status', 'Selesai')->count(),
            'total_laporan' => $reports->count(),
            'laporan_terverifikasi' => $reports->where('status_verifikasi', 'Terverifikasi')->count(),
            'rata_progress' => (int) round(collect($recap)->avg('persentase') ?? 0),
            'periode_aktif' => 'Minggu ke-47 (23–29 Nov 2026)',
        ];
    }
}
