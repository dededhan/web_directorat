<?php

namespace App\Http\Controllers\AdminEquity;

use App\Http\Controllers\Controller;
use App\Models\InsentifArtikelQ1Report;
use Illuminate\Http\Request;

class InsentifArtikelQ1ReportAdminController extends Controller
{
    public function show($id)
    {
        $report = InsentifArtikelQ1Report::with([
            'user.profile.prodi.fakultas',
            'user.profile.fakultas',
            'session',
        ])->findOrFail($id);

        return view('admin_equity.insentif_artikel_q1.report-detail', compact('report'));
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:diajukan,diverifikasi,disetujui,ditolak',
            'catatan_admin' => 'nullable|string',
        ]);

        $report = InsentifArtikelQ1Report::findOrFail($id);
        $report->update($validated);

        return redirect()->back()->with('success', 'Status usulan berhasil diperbarui!');
    }
}
