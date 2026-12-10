<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\InsentifArtikelQ1Report;
use App\Models\InsentifArtikelQ1Session;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class InsentifArtikelQ1DosenController extends Controller
{
    public function listSessions()
    {
        $sessions = InsentifArtikelQ1Session::latest()->get()->filter(function ($session) {
            $now = Carbon::now();
            $periodeAkhir = Carbon::parse($session->periode_akhir)->endOfDay();
            return $session->status === 'Buka' && $now->lte($periodeAkhir);
        });

        return view('subdirektorat-inovasi.dosen.insentif_artikel_q1.list-sesi', compact('sessions'));
    }

    public function manageReports()
    {
        $reports = InsentifArtikelQ1Report::with('session')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        $groupedReports = $reports->groupBy('insentif_artikel_q1_session_id');

        return view('subdirektorat-inovasi.dosen.insentif_artikel_q1.manajemen', [
            'groupedReports' => $groupedReports,
        ]);
    }

    public function createReportForm($sessionId)
    {
        $session = InsentifArtikelQ1Session::findOrFail($sessionId);

        $now = Carbon::now();
        $periodeAkhir = Carbon::parse($session->periode_akhir)->endOfDay();

        if ($session->status !== 'Buka' || $now->gt($periodeAkhir)) {
            return redirect()
                ->route('subdirektorat-inovasi.dosen.insentif_artikel_q1.list-sesi')
                ->with('error', 'Sesi pengajuan ini sudah ditutup.');
        }

        $user = Auth::user()->load(['profile.prodi.fakultas', 'profile.fakultas']);
        $jenisArtikelOptions = InsentifArtikelQ1Report::JENIS_ARTIKEL_OPTIONS;
        $sdgsOptions = InsentifArtikelQ1Report::SDGS_OPTIONS;
        $sebagaiLuaranOptions = InsentifArtikelQ1Report::SEBAGAI_LUARAN_OPTIONS;

        return view('subdirektorat-inovasi.dosen.insentif_artikel_q1.form-pengajuan', compact(
            'session',
            'user',
            'jenisArtikelOptions',
            'sdgsOptions',
            'sebagaiLuaranOptions'
        ));
    }

    public function showDetails(InsentifArtikelQ1Report $report)
    {
        if ($report->user_id !== Auth::id()) {
            abort(403, 'AKSES DITOLAK');
        }

        $report->load(['session', 'user.profile.prodi.fakultas', 'user.profile.fakultas']);

        return view('subdirektorat-inovasi.dosen.insentif_artikel_q1.details-report', compact('report'));
    }
}
