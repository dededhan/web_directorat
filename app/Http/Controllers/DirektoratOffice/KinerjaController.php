<?php

namespace App\Http\Controllers\DirektoratOffice;

use App\Http\Controllers\Controller;
use App\Models\DirektoratOffice\OfficeWeeklyPlan;
use App\Models\DirektoratOffice\OfficeWeeklyReport;
use App\Services\DirektoratOffice\OfficeRoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class KinerjaController extends Controller
{
    public function __construct(private readonly OfficeRoleService $roleService)
    {
    }

    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'rencana');
        $filterMinggu = $request->query('minggu', '');
        $filterUnit = $request->query('unit', '');
        $filterPic = $request->query('pic', '');

        $plansQuery = OfficeWeeklyPlan::query()->latest('id');
        $reportsQuery = OfficeWeeklyReport::query()->latest('id');

        if ($filterMinggu !== '') {
            $plansQuery->where('minggu', $filterMinggu);
            $reportsQuery->where('minggu', $filterMinggu);
        }
        if ($filterUnit !== '') {
            $plansQuery->where('subdirektorat', $filterUnit);
            $reportsQuery->where('subdirektorat', $filterUnit);
        }
        if ($filterPic !== '') {
            $plansQuery->where('pic_name', 'like', "%{$filterPic}%");
            $reportsQuery->where('pelapor_name', 'like', "%{$filterPic}%");
        }

        $weeklyPlans = $plansQuery->get();
        $weeklyReports = $reportsQuery->get();

        $allPlans = OfficeWeeklyPlan::all();
        $allReports = OfficeWeeklyReport::all();

        $progressRecap = self::buildProgressRecap($weeklyPlans->isNotEmpty() ? $weeklyPlans : $allPlans);
        $chartData = self::buildWeeklyChartData($allPlans, $allReports);

        $availableWeeks = $allPlans->pluck('minggu')->unique()->values();
        $availableUnits = $allPlans->pluck('subdirektorat')->unique()->values();
        $officeRole = $this->roleService->getOfficeRole(auth()->user());

        return view('direktorat_office.kinerja.index', compact(
            'weeklyPlans',
            'weeklyReports',
            'progressRecap',
            'chartData',
            'activeTab',
            'filterMinggu',
            'filterUnit',
            'filterPic',
            'availableWeeks',
            'availableUnits',
            'officeRole'
        ));
    }

    public function storePlan(Request $request): RedirectResponse
    {
        if (! auth()->check() || ! $this->roleService->can(auth()->user(), 'manage_kinerja')) {
            abort(403);
        }

        $validated = $request->validate([
            'minggu' => 'required|string|max:30',
            'periode' => 'required|string|max:60',
            'subdirektorat' => 'required|string|max:120',
            'program_kerja' => 'required|string|max:255',
            'target_output' => 'required|string|max:255',
            'target_nilai' => 'required|integer|min:1',
            'realisasi_nilai' => 'nullable|integer|min:0',
            'pic_name' => 'required|string|max:120',
            'deadline' => 'nullable|date',
            'prioritas' => 'required|in:Tinggi,Sedang,Rendah',
            'status' => 'required|in:Terjadwal,Berjalan,Selesai,Tertunda',
        ]);

        OfficeWeeklyPlan::create([
            ...$validated,
            'tahun' => (int) now()->format('Y'),
            'realisasi_nilai' => $validated['realisasi_nilai'] ?? 0,
            'pic_id' => auth()->id(),
        ]);

        return redirect()->route('direktorat_office.kinerja.index', ['tab' => 'rencana'])
            ->with('success', 'Rencana kerja mingguan berhasil ditambahkan.');
    }

    public function updatePlan(Request $request, OfficeWeeklyPlan $plan): RedirectResponse
    {
        if (! auth()->check() || ! $this->roleService->can(auth()->user(), 'manage_kinerja')) {
            abort(403);
        }

        $validated = $request->validate([
            'realisasi_nilai' => 'required|integer|min:0',
            'status' => 'required|in:Terjadwal,Berjalan,Selesai,Tertunda',
        ]);

        $plan->update($validated);

        return back()->with('success', 'Progres rencana kerja berhasil diperbarui.');
    }

    public function storeReport(Request $request): RedirectResponse
    {
        if (! auth()->check() || ! $this->roleService->can(auth()->user(), 'manage_kinerja')) {
            abort(403);
        }

        $validated = $request->validate([
            'weekly_plan_id' => 'nullable|exists:office_weekly_plans,id',
            'minggu' => 'required|string|max:30',
            'subdirektorat' => 'required|string|max:120',
            'kegiatan_terlaksana' => 'required|string',
            'capaian_output' => 'required|string|max:255',
            'kendala' => 'nullable|string',
            'tindak_lanjut' => 'nullable|string',
            'lampiran' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:5120',
        ]);

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('direktorat_office/kinerja', 'public');
        }

        OfficeWeeklyReport::create([
            ...collect($validated)->except('lampiran')->all(),
            'lampiran_path' => $lampiranPath,
            'tahun' => (int) now()->format('Y'),
            'tanggal_lapor' => now()->toDateString(),
            'pelapor_id' => auth()->id(),
            'pelapor_name' => auth()->user()->name,
            'status_verifikasi' => 'Menunggu Cek',
        ]);

        return redirect()->route('direktorat_office.kinerja.index', ['tab' => 'laporan'])
            ->with('success', 'Laporan kerja mingguan berhasil dikirim.');
    }

    public function verifyReport(Request $request, OfficeWeeklyReport $report): RedirectResponse
    {
        if (! auth()->check() || ! $this->roleService->can(auth()->user(), 'verify_report')) {
            abort(403);
        }

        $validated = $request->validate([
            'status_verifikasi' => 'required|in:Terverifikasi,Perlu Perbaikan',
            'catatan_verifikasi' => 'nullable|string',
        ]);

        $report->update([
            'status_verifikasi' => $validated['status_verifikasi'],
            'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
            'verified_by' => auth()->id(),
        ]);

        return back()->with('success', 'Status verifikasi laporan berhasil diperbarui.');
    }

    public function downloadAttachment(OfficeWeeklyReport $report)
    {
        if (! $report->lampiran_path || ! Storage::disk('public')->exists($report->lampiran_path)) {
            abort(404, 'Dokumen pendukung tidak ditemukan.');
        }

        return Storage::disk('public')->download($report->lampiran_path);
    }

    public static function buildProgressRecap(Collection $plans): array
    {
        return $plans->groupBy('subdirektorat')->map(function (Collection $group, string $unit) {
            $total = $group->count();
            $selesai = $group->where('status', 'Selesai')->count();
            $berjalan = $group->where('status', 'Berjalan')->count();
            $tertunda = $group->where('status', 'Tertunda')->count();
            $avgPct = (int) round($group->avg(fn (OfficeWeeklyPlan $p) => $p->progress_percent) ?? 0);

            $status = match (true) {
                $avgPct >= 90 => 'Tercapai',
                $avgPct >= 70 => 'On Track',
                default => 'Perlu Perhatian',
            };

            return [
                'subdirektorat' => $unit,
                'program' => $group->first()->program_kerja ?? '-',
                'total_rencana' => $total,
                'selesai' => $selesai,
                'berjalan' => $berjalan,
                'tertunda' => $tertunda,
                'persentase' => $avgPct,
                'status' => $status,
            ];
        })->values()->all();
    }

    public static function buildWeeklyChartData(Collection $plans, Collection $reports): array
    {
        $weeks = $plans->pluck('minggu')->merge($reports->pluck('minggu'))->unique()->sort()->values();

        if ($weeks->isEmpty()) {
            return [
                'labels' => ['Minggu 47'],
                'rencana' => [0],
                'laporan' => [0],
                'progress' => [0],
            ];
        }

        $labels = [];
        $rencana = [];
        $laporan = [];
        $progress = [];

        foreach ($weeks as $week) {
            $weekPlans = $plans->where('minggu', $week);
            $weekReports = $reports->where('minggu', $week);

            $labels[] = $week;
            $rencana[] = $weekPlans->count();
            $laporan[] = $weekReports->count();
            $progress[] = (int) round($weekPlans->avg(fn (OfficeWeeklyPlan $p) => $p->progress_percent) ?? 0);
        }

        return compact('labels', 'rencana', 'laporan', 'progress');
    }
}
