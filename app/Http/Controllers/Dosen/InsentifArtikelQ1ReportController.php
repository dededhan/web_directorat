<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\InsentifArtikelQ1Report;
use App\Models\InsentifArtikelQ1Session;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class InsentifArtikelQ1ReportController extends Controller
{
    public function store(Request $request, $sessionId)
    {
        $session = InsentifArtikelQ1Session::findOrFail($sessionId);
        $now = Carbon::now();
        $periodeAkhir = Carbon::parse($session->periode_akhir)->endOfDay();

        if ($session->status !== 'Buka' || $now->gt($periodeAkhir)) {
            return redirect()
                ->route('subdirektorat-inovasi.dosen.insentif_artikel_q1.list-sesi')
                ->with('error', 'Sesi pengajuan ini sudah ditutup.');
        }

        $validated = $request->validate([
            'judul_artikel' => 'required|string|max:255',
            'nama_jurnal' => 'required|string|max:255',
            'jenis_artikel' => ['required', Rule::in(array_keys(InsentifArtikelQ1Report::JENIS_ARTIKEL_OPTIONS))],
            'tanggal_terbit' => 'required|date',
            'sdgs' => 'required|array|min:1',
            'sdgs.*' => ['required', 'string', Rule::in(InsentifArtikelQ1Report::SDGS_OPTIONS)],
            'sebagai_luaran' => ['required', 'string', Rule::in(InsentifArtikelQ1Report::SEBAGAI_LUARAN_OPTIONS)],
            'sebagai_luaran_lainnya' => 'required_if:sebagai_luaran,Penelitian Lainnya|nullable|string|max:255',
            'sebagai_luaran_tahun' => 'required|integer|min:1990|max:' . (date('Y') + 1),
            'url_artikel' => 'required|url|max:1000',
            'url_id_scopus' => 'required|url|max:1000',
            'surat_pernyataan' => 'required|file|mimes:pdf|max:10240',
        ]);

        if ($validated['sebagai_luaran'] !== 'Penelitian Lainnya') {
            $validated['sebagai_luaran_lainnya'] = null;
        }

        $validated['insentif_artikel_q1_session_id'] = $session->id;
        $validated['user_id'] = Auth::id();
        $validated['status'] = 'diajukan';
        $validated['sdgs'] = array_values(array_unique($validated['sdgs']));

        if ($request->hasFile('surat_pernyataan')) {
            $validated['surat_pernyataan_path'] = $request->file('surat_pernyataan')
                ->store('insentif_artikel_q1/surat_pernyataan', 'public');
        }

        unset($validated['surat_pernyataan']);

        InsentifArtikelQ1Report::create($validated);

        return redirect()
            ->route('subdirektorat-inovasi.dosen.insentif_artikel_q1.manajemen')
            ->with('success', 'Usulan insentif artikel Q1 berhasil diajukan!');
    }

    public function edit(InsentifArtikelQ1Report $report)
    {
        if ($report->user_id !== Auth::id()) {
            abort(403, 'AKSES DITOLAK');
        }

        if (!in_array($report->status, ['diajukan', 'ditolak'])) {
            return redirect()
                ->route('subdirektorat-inovasi.dosen.insentif_artikel_q1.manajemen')
                ->with('error', 'Usulan yang sudah diproses tidak dapat diedit.');
        }

        $session = $report->session;
        $user = Auth::user()->load(['profile.prodi.fakultas', 'profile.fakultas']);
        $jenisArtikelOptions = InsentifArtikelQ1Report::JENIS_ARTIKEL_OPTIONS;
        $sdgsOptions = InsentifArtikelQ1Report::SDGS_OPTIONS;
        $sebagaiLuaranOptions = InsentifArtikelQ1Report::SEBAGAI_LUARAN_OPTIONS;

        return view('subdirektorat-inovasi.dosen.insentif_artikel_q1.form-edit', compact(
            'report',
            'session',
            'user',
            'jenisArtikelOptions',
            'sdgsOptions',
            'sebagaiLuaranOptions'
        ));
    }

    public function update(Request $request, InsentifArtikelQ1Report $report)
    {
        if ($report->user_id !== Auth::id()) {
            abort(403, 'AKSES DITOLAK');
        }

        if (!in_array($report->status, ['diajukan', 'ditolak'])) {
            return redirect()
                ->route('subdirektorat-inovasi.dosen.insentif_artikel_q1.manajemen')
                ->with('error', 'Usulan yang sudah diproses tidak dapat diedit.');
        }

        $validated = $request->validate([
            'judul_artikel' => 'required|string|max:255',
            'nama_jurnal' => 'required|string|max:255',
            'jenis_artikel' => ['required', Rule::in(array_keys(InsentifArtikelQ1Report::JENIS_ARTIKEL_OPTIONS))],
            'tanggal_terbit' => 'required|date',
            'sdgs' => 'required|array|min:1',
            'sdgs.*' => ['required', 'string', Rule::in(InsentifArtikelQ1Report::SDGS_OPTIONS)],
            'sebagai_luaran' => ['required', 'string', Rule::in(InsentifArtikelQ1Report::SEBAGAI_LUARAN_OPTIONS)],
            'sebagai_luaran_lainnya' => 'required_if:sebagai_luaran,Penelitian Lainnya|nullable|string|max:255',
            'sebagai_luaran_tahun' => 'required|integer|min:1990|max:' . (date('Y') + 1),
            'url_artikel' => 'required|url|max:1000',
            'url_id_scopus' => 'required|url|max:1000',
            'surat_pernyataan' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        if ($validated['sebagai_luaran'] !== 'Penelitian Lainnya') {
            $validated['sebagai_luaran_lainnya'] = null;
        }

        $validated['sdgs'] = array_values(array_unique($validated['sdgs']));

        if ($request->hasFile('surat_pernyataan')) {
            if ($report->surat_pernyataan_path) {
                Storage::disk('public')->delete($report->surat_pernyataan_path);
            }
            $validated['surat_pernyataan_path'] = $request->file('surat_pernyataan')
                ->store('insentif_artikel_q1/surat_pernyataan', 'public');
        }

        unset($validated['surat_pernyataan']);

        $report->update($validated);

        return redirect()
            ->route('subdirektorat-inovasi.dosen.insentif_artikel_q1.manajemen')
            ->with('success', 'Usulan insentif artikel Q1 berhasil diperbarui!');
    }

    public function destroy(InsentifArtikelQ1Report $report)
    {
        if ($report->user_id !== Auth::id()) {
            abort(403, 'AKSES DITOLAK');
        }

        if (!in_array($report->status, ['diajukan', 'ditolak'])) {
            return redirect()
                ->route('subdirektorat-inovasi.dosen.insentif_artikel_q1.manajemen')
                ->with('error', 'Usulan yang sudah diproses tidak dapat dihapus.');
        }

        if ($report->surat_pernyataan_path) {
            Storage::disk('public')->delete($report->surat_pernyataan_path);
        }

        $report->delete();

        return redirect()
            ->route('subdirektorat-inovasi.dosen.insentif_artikel_q1.manajemen')
            ->with('success', 'Usulan insentif artikel Q1 berhasil dihapus!');
    }
}
