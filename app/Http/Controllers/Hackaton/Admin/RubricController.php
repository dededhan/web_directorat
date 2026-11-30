<?php

namespace App\Http\Controllers\Hackaton\Admin;

use App\Http\Controllers\Controller;
use App\Models\HackatonAdminChecklistItem;
use App\Models\HackatonSession;
use App\Models\HackatonSubstantifItem;
use App\Models\HackatonSubstantifKriteria;
use App\Models\HackatonTahap;
use App\Services\HackatonRubricService;
use Illuminate\Http\Request;

class RubricController extends Controller
{
    public function __construct(protected HackatonRubricService $rubricService)
    {
    }

    /**
     * Resolve the target HackatonTahap belonging to $session (from request or first tahap).
     */
    protected function resolveTahap(Request $request, HackatonSession $session): ?HackatonTahap
    {
        $tahapId = $request->input('hackaton_tahap_id')
            ?? $request->query('tahap_id')
            ?? session('active_rubric_tahap_id');

        if ($tahapId) {
            $found = $session->tahap()->where('id', (int) $tahapId)->first();
            if ($found) {
                return $found;
            }
        }

        return $session->tahap()->orderBy('tahap_ke')->first();
    }

    /**
     * Show per-Tahap Rubric & Checklist configuration (Administratif & Substantif).
     */
    public function index(Request $request, HackatonSession $session)
    {
        $tahapList = $session->tahap()
            ->withCount(['adminChecklistItems', 'substantifKriterias'])
            ->get();

        $selectedTahap = $this->resolveTahap($request, $session);

        if ($selectedTahap) {
            $selectedTahap->load([
                'adminChecklistItems',
                'substantifKriterias.items',
            ]);
        }

        $totalBobot = $selectedTahap
            ? (float) $selectedTahap->substantifKriterias->sum('bobot')
            : 0.0;

        return view('admin_hackaton.sessions.rubric', compact(
            'session',
            'tahapList',
            'selectedTahap',
            'totalBobot'
        ));
    }

    // ── Review Administratif (Kelengkapan Berkas) per Tahap ─────────────────

    public function storeAdminItem(Request $request, HackatonSession $session)
    {
        $validated = $request->validate([
            'hackaton_tahap_id' => 'required|integer|exists:hackaton_tahap,id',
            'komponen'          => 'required|string|max:255',
            'ketentuan'         => 'required|string|max:2000',
            'sifat'             => 'required|in:wajib,opsional',
            'urutan'            => 'nullable|integer|min:1|max:999',
        ]);

        $tahap = $session->tahap()->where('id', $validated['hackaton_tahap_id'])->firstOrFail();
        $urutan = $validated['urutan'] ?? (($tahap->adminChecklistItems()->max('urutan') ?? 0) + 1);

        $tahap->adminChecklistItems()->create([
            'hackaton_session_id' => $session->id,
            'komponen'            => $validated['komponen'],
            'ketentuan'           => $validated['ketentuan'],
            'sifat'               => $validated['sifat'],
            'urutan'              => $urutan,
        ]);

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $tahap->id])
            ->with('success', "Item ceklis administratif berhasil ditambahkan ke Tahap {$tahap->tahap_ke}.")
            ->with('active_tab', 'administratif');
    }

    public function updateAdminItem(Request $request, HackatonSession $session, HackatonAdminChecklistItem $item)
    {
        abort_if($item->hackaton_session_id !== $session->id, 404);

        $validated = $request->validate([
            'komponen'  => 'required|string|max:255',
            'ketentuan' => 'required|string|max:2000',
            'sifat'     => 'required|in:wajib,opsional',
            'urutan'    => 'nullable|integer|min:1|max:999',
        ]);

        $item->update([
            'komponen'  => $validated['komponen'],
            'ketentuan' => $validated['ketentuan'],
            'sifat'     => $validated['sifat'],
            'urutan'    => $validated['urutan'] ?? $item->urutan,
        ]);

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $item->hackaton_tahap_id])
            ->with('success', 'Item ceklis administratif berhasil diperbarui.')
            ->with('active_tab', 'administratif');
    }

    public function destroyAdminItem(HackatonSession $session, HackatonAdminChecklistItem $item)
    {
        abort_if($item->hackaton_session_id !== $session->id, 404);

        $tahapId = $item->hackaton_tahap_id;
        $item->delete();

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $tahapId])
            ->with('success', 'Item ceklis administratif berhasil dihapus.')
            ->with('active_tab', 'administratif');
    }

    public function loadDefaultAdminItems(Request $request, HackatonSession $session)
    {
        $tahap = $this->resolveTahap($request, $session);
        abort_if(!$tahap, 422, 'Sesi belum memiliki Tahap.');

        $replace = $request->boolean('replace', false);
        $count = $this->rubricService->seedDefaultAdminChecklist($tahap, $replace);

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $tahap->id])
            ->with('success', "{$count} item template default Review Administratif berhasil dimuat ke Tahap {$tahap->tahap_ke}.")
            ->with('active_tab', 'administratif');
    }

    // ── Penilaian Substantif (Kriteria K1-K5 & Butir) per Tahap ─────────────

    public function storeKriteria(Request $request, HackatonSession $session)
    {
        $validated = $request->validate([
            'hackaton_tahap_id' => 'required|integer|exists:hackaton_tahap,id',
            'kode'              => 'required|string|max:20',
            'nama'              => 'required|string|max:255',
            'bobot'             => 'required|numeric|min:0|max:100',
            'urutan'            => 'nullable|integer|min:1|max:999',
        ]);

        $tahap = $session->tahap()->where('id', $validated['hackaton_tahap_id'])->firstOrFail();
        $urutan = $validated['urutan'] ?? (($tahap->substantifKriterias()->max('urutan') ?? 0) + 1);

        $tahap->substantifKriterias()->create([
            'hackaton_session_id' => $session->id,
            'kode'                => strtoupper(trim($validated['kode'])),
            'nama'                => $validated['nama'],
            'bobot'               => $validated['bobot'],
            'urutan'              => $urutan,
        ]);

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $tahap->id])
            ->with('success', "Kriteria penilaian substantif berhasil ditambahkan ke Tahap {$tahap->tahap_ke}.")
            ->with('active_tab', 'substantif');
    }

    public function updateKriteria(Request $request, HackatonSession $session, HackatonSubstantifKriteria $kriteria)
    {
        abort_if($kriteria->hackaton_session_id !== $session->id, 404);

        $validated = $request->validate([
            'kode'   => 'required|string|max:20',
            'nama'   => 'required|string|max:255',
            'bobot'  => 'required|numeric|min:0|max:100',
            'urutan' => 'nullable|integer|min:1|max:999',
        ]);

        $kriteria->update([
            'kode'   => strtoupper(trim($validated['kode'])),
            'nama'   => $validated['nama'],
            'bobot'  => $validated['bobot'],
            'urutan' => $validated['urutan'] ?? $kriteria->urutan,
        ]);

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $kriteria->hackaton_tahap_id])
            ->with('success', "Kriteria {$kriteria->kode} berhasil diperbarui.")
            ->with('active_tab', 'substantif');
    }

    public function destroyKriteria(HackatonSession $session, HackatonSubstantifKriteria $kriteria)
    {
        abort_if($kriteria->hackaton_session_id !== $session->id, 404);

        $kode = $kriteria->kode;
        $tahapId = $kriteria->hackaton_tahap_id;
        $kriteria->delete();

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $tahapId])
            ->with('success', "Kriteria {$kode} beserta seluruh butirnya berhasil dihapus.")
            ->with('active_tab', 'substantif');
    }

    public function storeSubstantifItem(Request $request, HackatonSession $session, HackatonSubstantifKriteria $kriteria)
    {
        abort_if($kriteria->hackaton_session_id !== $session->id, 404);

        $validated = $request->validate([
            'kode'            => 'nullable|string|max:20',
            'butir_penilaian' => 'required|string|max:255',
            'acuan_penilaian' => 'required|string|max:2000',
            'urutan'          => 'nullable|integer|min:1|max:999',
        ]);

        $urutan = $validated['urutan'] ?? (($kriteria->items()->max('urutan') ?? 0) + 1);
        $defaultKode = preg_replace('/[^0-9]/', '', $kriteria->kode)
            ? preg_replace('/[^0-9]/', '', $kriteria->kode) . '.' . $urutan
            : $kriteria->kode . '.' . $urutan;

        $kriteria->items()->create([
            'kode'            => filled($validated['kode'] ?? null) ? trim($validated['kode']) : $defaultKode,
            'butir_penilaian' => $validated['butir_penilaian'],
            'acuan_penilaian' => $validated['acuan_penilaian'],
            'urutan'          => $urutan,
        ]);

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $kriteria->hackaton_tahap_id])
            ->with('success', "Butir penilaian berhasil ditambahkan ke {$kriteria->kode}.")
            ->with('active_tab', 'substantif');
    }

    public function updateSubstantifItem(Request $request, HackatonSession $session, HackatonSubstantifItem $item)
    {
        $item->load('kriteria');
        abort_if($item->kriteria?->hackaton_session_id !== $session->id, 404);

        $validated = $request->validate([
            'kode'            => 'nullable|string|max:20',
            'butir_penilaian' => 'required|string|max:255',
            'acuan_penilaian' => 'required|string|max:2000',
            'urutan'          => 'nullable|integer|min:1|max:999',
        ]);

        $item->update([
            'kode'            => filled($validated['kode'] ?? null) ? trim($validated['kode']) : $item->kode,
            'butir_penilaian' => $validated['butir_penilaian'],
            'acuan_penilaian' => $validated['acuan_penilaian'],
            'urutan'          => $validated['urutan'] ?? $item->urutan,
        ]);

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $item->kriteria->hackaton_tahap_id])
            ->with('success', 'Butir penilaian substantif berhasil diperbarui.')
            ->with('active_tab', 'substantif');
    }

    public function destroySubstantifItem(HackatonSession $session, HackatonSubstantifItem $item)
    {
        $item->load('kriteria');
        abort_if($item->kriteria?->hackaton_session_id !== $session->id, 404);

        $tahapId = $item->kriteria->hackaton_tahap_id;
        $item->delete();

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $tahapId])
            ->with('success', 'Butir penilaian substantif berhasil dihapus.')
            ->with('active_tab', 'substantif');
    }

    public function loadDefaultSubstantifRubric(Request $request, HackatonSession $session)
    {
        $tahap = $this->resolveTahap($request, $session);
        abort_if(!$tahap, 422, 'Sesi belum memiliki Tahap.');

        $replace = $request->boolean('replace', false);
        $count = $this->rubricService->seedDefaultSubstantifRubric($tahap, $replace);

        return redirect()
            ->route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $tahap->id])
            ->with('success', "Template Default 2026 ({$count} Kriteria K1–K5, 29 Butir) berhasil dimuat ke Tahap {$tahap->tahap_ke}.")
            ->with('active_tab', 'substantif');
    }
}
