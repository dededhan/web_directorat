<?php

namespace App\Http\Controllers\AdminEquity;

use App\Http\Controllers\Controller;
use App\Models\Fakultas;
use App\Models\InsentifArtikelQ1Report;
use App\Models\InsentifArtikelQ1Session;
use Illuminate\Http\Request;

class InsentifArtikelQ1SessionController extends Controller
{
    public function index()
    {
        $sessions = InsentifArtikelQ1Session::withCount('reports')->latest()->paginate(10);
        return view('admin_equity.insentif_artikel_q1.index', compact('sessions'));
    }

    public function create()
    {
        return view('admin_equity.insentif_artikel_q1.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_sesi' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'periode_awal' => 'required|date',
            'periode_akhir' => 'required|date|after_or_equal:periode_awal',
        ]);
        $validated['status'] = 'Buka';

        InsentifArtikelQ1Session::create($validated);

        return redirect()
            ->route('admin_equity.insentif_artikel_q1.index')
            ->with('success', 'Sesi Insentif Artikel Q1 berhasil dibuat!');
    }

    public function show(Request $request, $id)
    {
        $session = InsentifArtikelQ1Session::findOrFail($id);
        $fakultas = Fakultas::orderBy('name')->get();
        $jenisArtikelOptions = InsentifArtikelQ1Report::JENIS_ARTIKEL_OPTIONS;

        $query = InsentifArtikelQ1Report::with(['user.profile.prodi.fakultas', 'user.profile.fakultas'])
            ->where('insentif_artikel_q1_session_id', $id);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('judul_artikel', 'like', "%{$search}%")
                    ->orWhere('nama_jurnal', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('user.profile', function ($profileQuery) use ($search) {
                        $profileQuery->where('identifier_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('jenis_artikel')) {
            $query->where('jenis_artikel', $request->input('jenis_artikel'));
        }

        if ($request->filled('prodi_id')) {
            $query->whereHas('user.profile', function ($profileQuery) use ($request) {
                $profileQuery->where('prodi_id', $request->prodi_id);
            });
        } elseif ($request->filled('fakultas_id')) {
            $fakultasId = $request->fakultas_id;
            $query->where(function ($q) use ($fakultasId) {
                $q->whereHas('user.profile', function ($profileQuery) use ($fakultasId) {
                    $profileQuery->where('fakultas_id', $fakultasId);
                })->orWhereHas('user.profile.prodi', function ($prodiQuery) use ($fakultasId) {
                    $prodiQuery->where('fakultas_id', $fakultasId);
                });
            });
        }

        $reports = $query->latest()->paginate(10)->withQueryString();

        return view('admin_equity.insentif_artikel_q1.show', [
            'session' => $session,
            'reports' => $reports,
            'fakultas' => $fakultas,
            'jenisArtikelOptions' => $jenisArtikelOptions,
            'request' => $request->all(),
        ]);
    }

    public function edit($id)
    {
        $session = InsentifArtikelQ1Session::findOrFail($id);
        return view('admin_equity.insentif_artikel_q1.edit', compact('session'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'nama_sesi' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'periode_awal' => 'required|date',
            'periode_akhir' => 'required|date|after_or_equal:periode_awal',
            'status' => 'required|in:Buka,Tutup',
        ]);

        $session = InsentifArtikelQ1Session::findOrFail($id);
        $session->update($validated);

        return redirect()
            ->route('admin_equity.insentif_artikel_q1.index')
            ->with('success', 'Sesi Insentif Artikel Q1 berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $session = InsentifArtikelQ1Session::findOrFail($id);
        $session->delete();

        return redirect()
            ->route('admin_equity.insentif_artikel_q1.index')
            ->with('success', 'Sesi Insentif Artikel Q1 berhasil dihapus!');
    }
}
