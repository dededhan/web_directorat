<?php

namespace App\Http\Controllers\DirektoratOffice;

use App\Http\Controllers\Controller;
use App\Models\DirektoratOffice\OfficeLetter;
use App\Models\DirektoratOffice\OfficeLetterLog;
use App\Models\DirektoratOffice\OfficeOutgoingArchive;
use App\Models\User;
use App\Services\DirektoratOffice\AiLetterAssistantService;
use App\Services\DirektoratOffice\OfficeNotificationService;
use App\Services\DirektoratOffice\OfficeRoleService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SuratController extends Controller
{
    public function __construct(
        private readonly OfficeRoleService $roleService,
        private readonly AiLetterAssistantService $aiService,
        private readonly OfficeNotificationService $notificationService
    ) {
    }

    public function index(Request $request)
    {
        $stages = DashboardController::getLetterStages();
        $scopedBase = OfficeLetter::query();
        $this->applyRequesterScope($scopedBase);

        $allLetters = (clone $scopedBase)->select('id', 'stage', 'jenis_surat', 'unit')->get();

        $stageCounts = array_fill_keys(array_keys($stages), 0);
        foreach ($allLetters as $l) {
            if (isset($stageCounts[$l->stage])) {
                $stageCounts[$l->stage]++;
            }
        }
        $stageCounts['all'] = $allLetters->count();

        $activeStage = $request->query('stage', 'all');
        $search = trim((string) $request->query('q', ''));
        $jenisSurat = trim((string) $request->query('jenis_surat', ''));
        $tanggal = trim((string) $request->query('tanggal', ''));
        $unit = trim((string) $request->query('unit', ''));

        $query = OfficeLetter::with(['requester', 'pic', 'reviewer', 'approver'])
            ->latest('id');
        $this->applyRequesterScope($query);

        if ($activeStage !== 'all') {
            $query->where('stage', $activeStage);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode_tracking', 'like', "%{$search}%")
                    ->orWhere('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('perihal', 'like', "%{$search}%");
            });
        }
        if ($jenisSurat !== '') {
            $query->where('jenis_surat', $jenisSurat);
        }
        if ($tanggal !== '') {
            $query->whereDate('tanggal_pengajuan', $tanggal);
        }
        if ($unit !== '') {
            $query->where('unit', $unit);
        }

        $letters = $query->paginate(12)->withQueryString();
        $availableTypes = $allLetters->pluck('jenis_surat')->unique()->filter()->values();
        $availableUnits = $allLetters->pluck('unit')->unique()->filter()->values();
        $officeRole = $this->roleService->getOfficeRole(auth()->user());

        return view('direktorat_office.surat.index', compact(
            'stages',
            'letters',
            'stageCounts',
            'activeStage',
            'search',
            'jenisSurat',
            'tanggal',
            'unit',
            'availableTypes',
            'availableUnits',
            'officeRole'
        ));
    }

    public function show(OfficeLetter $letter)
    {
        $this->authorizeLetterAccess($letter);

        $letter->load(['requester', 'pic', 'reviewer', 'approver', 'logs.user']);
        $stages = DashboardController::getLetterStages();
        $reviewers = User::whereIn('role', ['reviewer', 'reviewer_hibah', 'admin', 'admin_direktorat', 'direktur'])->get();
        $officeRole = $this->roleService->getOfficeRole(auth()->user());

        return view('direktorat_office.surat.show', compact(
            'letter',
            'stages',
            'reviewers',
            'officeRole'
        ));
    }

    public function create()
    {
        if (! auth()->check()) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk membuat surat keluar.');
        }

        if (! $this->roleService->can(auth()->user(), 'create_outgoing_letter')) {
            abort(403, 'Akses ditolak: Hanya Admin atau PIC Persuratan yang memiliki izin membuat surat keluar.');
        }

        $nextNum = (OfficeLetter::max('id') ?? 0) + 1;
        $suggestedNomor = sprintf('B/%03d/UN39.14/TU.00/%s', $nextNum + 400, now()->format('Y'));
        $reviewers = User::whereIn('role', ['reviewer', 'reviewer_hibah', 'admin', 'admin_direktorat', 'direktur'])->get();
        $reviewerUnits = ['Subdit Inovasi', 'Subdit Pemeringkatan', 'Direktorat'];

        return view('direktorat_office.surat.create', compact('suggestedNomor', 'reviewers', 'reviewerUnits'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (! auth()->check() || ! $this->roleService->can(auth()->user(), 'create_request')) {
            abort(403, 'Anda tidak memiliki izin mengajukan permintaan surat.');
        }

        $validated = $request->validate([
            'jenis_surat' => 'required|string|max:80',
            'keperluan_surat' => 'nullable|string|max:255',
            'nomor_surat' => 'nullable|string|max:100|unique:office_letters,nomor_surat',
            'perihal' => 'required|string|max:255',
            'tanggal_surat' => 'nullable|date',
            'waktu_surat' => 'nullable|string|max:80',
            'agenda' => 'nullable|string|max:255',
            'tempat' => 'nullable|string|max:255',
            'pihak_diundang' => 'nullable|string',
            'unit' => 'required|string|max:120',
            'tujuan_penerima' => 'required|string|max:255',
            'ringkasan_isi' => 'required|string',
            'isi_surat' => 'nullable|string',
            'prioritas' => 'required|in:Normal,Segera,Sangat Segera',
            'penandatangan' => 'nullable|string|max:150',
            'tenggat_waktu' => 'nullable|date',
            'reviewer_unit' => 'nullable|string|max:80',
            'reviewer_id' => 'nullable|exists:users,id',
            'submit_mode' => 'nullable|in:draft,review',
            'lampiran' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ]);

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('direktorat_office/surat', 'public');
        }

        $nextNum = (OfficeLetter::max('id') ?? 0) + 1;
        $kodeTracking = sprintf('REQ-%s-%03d', now()->format('Y'), $nextNum);
        $submitMode = $validated['submit_mode'] ?? 'draft';
        $initialStage = $submitMode === 'review' ? 'review' : 'request';

        $letter = DB::transaction(function () use ($validated, $kodeTracking, $lampiranPath, $initialStage) {
            // Tidak ada tanda tangan otomatis ketika surat baru dibuat
            $letter = OfficeLetter::create([
                'kode_tracking' => $kodeTracking,
                'nomor_surat' => $validated['nomor_surat'] ?? null,
                'jenis_surat' => $validated['jenis_surat'],
                'keperluan_surat' => $validated['keperluan_surat'] ?? null,
                'perihal' => $validated['perihal'],
                'tanggal_surat' => $validated['tanggal_surat'] ?? now()->toDateString(),
                'waktu_surat' => $validated['waktu_surat'] ?? null,
                'agenda' => $validated['agenda'] ?? null,
                'tempat' => $validated['tempat'] ?? null,
                'pihak_diundang' => $validated['pihak_diundang'] ?? null,
                'unit' => $validated['unit'],
                'tujuan_penerima' => $validated['tujuan_penerima'],
                'ringkasan_isi' => $validated['ringkasan_isi'],
                'isi_surat' => $validated['isi_surat'] ?? null,
                'lampiran_path' => $lampiranPath,
                'prioritas' => $validated['prioritas'],
                'stage' => $initialStage,
                'penandatangan' => $validated['penandatangan'] ?? 'Direktur DITISIP UNJ',
                'tanggal_pengajuan' => now()->toDateString(),
                'tenggat_waktu' => $validated['tenggat_waktu'] ?? now()->addDays(5)->toDateString(),
                'requester_id' => auth()->id(),
                'pic_id' => auth()->id(),
                'reviewer_id' => $validated['reviewer_id'] ?? null,
                'reviewer_unit' => $validated['reviewer_unit'] ?? null,
                'approved_at' => null,
                'approver_id' => null,
                'is_locked' => false,
            ]);

            OfficeLetterLog::create([
                'letter_id' => $letter->id,
                'user_id' => auth()->id(),
                'action' => $initialStage === 'review' ? 'submitted_review' : 'created',
                'from_stage' => null,
                'to_stage' => $initialStage,
                'note' => $initialStage === 'review'
                    ? 'Surat keluar dibuat dan langsung dikirim untuk review.'
                    : 'Draft surat keluar disimpan.',
            ]);

            return $letter;
        });

        $this->notificationService->notifyLetterStageChange(
            $letter,
            $initialStage === 'review' ? 'reviewer_assigned' : 'new_request',
            ($initialStage === 'review' ? 'Siap Review: ' : 'Draft Surat Baru: ') . $letter->kode_tracking,
            "{$letter->perihal} ({$letter->unit})."
        );

        return redirect()->route('direktorat_office.surat.show', $letter->id)
            ->with('success', "Surat {$letter->kode_tracking} berhasil disimpan.");
    }

    public function updateDraft(Request $request, OfficeLetter $letter): RedirectResponse
    {
        if ($letter->is_locked) {
            return back()->with('error', 'Dokumen final sudah dikunci dan diarsipkan. Tidak dapat diubah.');
        }

        if (! auth()->check() || ! $this->roleService->can(auth()->user(), 'draft_letter')) {
            abort(403, 'Anda tidak memiliki izin menyusun draf surat.');
        }

        $validated = $request->validate([
            'isi_surat' => 'required|string',
            'reviewer_id' => 'nullable|exists:users,id',
            'nomor_surat' => 'nullable|string|max:100',
            'lampiran' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
        ]);

        $updateData = [
            'isi_surat' => $validated['isi_surat'],
            'pic_id' => $letter->pic_id ?? auth()->id(),
            'reviewer_id' => $validated['reviewer_id'] ?? $letter->reviewer_id,
            'nomor_surat' => $validated['nomor_surat'] ?: $letter->nomor_surat,
        ];

        if ($request->hasFile('lampiran')) {
            if ($letter->lampiran_path) {
                Storage::disk('public')->delete($letter->lampiran_path);
            }
            $updateData['lampiran_path'] = $request->file('lampiran')->store('direktorat_office/surat', 'public');
        }

        $letter->update($updateData);

        OfficeLetterLog::create([
            'letter_id' => $letter->id,
            'user_id' => auth()->id(),
            'action' => 'draft_updated',
            'from_stage' => $letter->stage,
            'to_stage' => $letter->stage,
            'note' => 'Draf isi surat diperbarui oleh PIC.',
        ]);

        if (! empty($validated['reviewer_id'])) {
            $this->notificationService->notifyUser(
                (int) $validated['reviewer_id'],
                'reviewer_assigned',
                "Penugasan Reviewer: {$letter->kode_tracking}",
                "Anda ditugaskan untuk mereview surat {$letter->perihal}.",
                $letter->id,
                route('direktorat_office.surat.index', ['stage' => $letter->stage])
            );
        }

        return back()->with('success', "Draf surat {$letter->kode_tracking} berhasil disimpan.");
    }

    public function transition(Request $request, OfficeLetter $letter): RedirectResponse
    {
        if (! auth()->check()) {
            abort(403);
        }

        $action = $request->input('action');
        $note = trim((string) $request->input('note', ''));
        $fromStage = $letter->stage;

        switch ($action) {
            case 'submit_review':
                if (! $this->roleService->can(auth()->user(), 'submit_review')) {
                    abort(403);
                }
                $letter->update([
                    'stage' => 'review',
                    'pic_id' => $letter->pic_id ?? auth()->id(),
                    'catatan_reviewer' => $note ?: $this->aiService->suggestReviewerNote($letter->jenis_surat, $letter->unit),
                ]);
                $this->notificationService->notifyLetterStageChange(
                    $letter,
                    'reviewer_assigned',
                    "Siap Review: {$letter->kode_tracking}",
                    "Surat {$letter->perihal} siap diperiksa oleh Reviewer."
                );
                break;

            case 'request_revision':
                if (! $this->roleService->can(auth()->user(), 'request_revision')) {
                    abort(403);
                }
                $request->validate(['note' => 'required|string|min:5']);
                $letter->update([
                    'stage' => 'revisi',
                    'reviewer_id' => $letter->reviewer_id ?? auth()->id(),
                    'catatan_reviewer' => $note,
                ]);
                $this->notificationService->notifyLetterStageChange(
                    $letter,
                    'revision_requested',
                    "Permintaan Revisi: {$letter->kode_tracking}",
                    "Catatan revisi: {$note}"
                );
                break;

            case 'send_to_approval':
                if (! $this->roleService->can(auth()->user(), 'review_letter')) {
                    abort(403);
                }
                $letter->update([
                    'stage' => 'approve',
                    'reviewer_id' => $letter->reviewer_id ?? auth()->id(),
                    'catatan_reviewer' => $note ?: 'Lolos review tata naskah. Diajukan untuk approval Direktur.',
                ]);
                $this->notificationService->notifyLetterStageChange(
                    $letter,
                    'approval_requested',
                    "Menunggu Approval: {$letter->kode_tracking}",
                    "Surat {$letter->perihal} menunggu persetujuan Direktur."
                );
                break;

            case 'approve':
                if (! $this->roleService->can(auth()->user(), 'approve_letter')) {
                    abort(403, 'Hanya Direktur atau Admin yang dapat menyetujui surat.');
                }
                $nomorSurat = $letter->nomor_surat ?: sprintf('B/%03d/UN39.14/TU.00/%s', $letter->id + 400, now()->format('Y'));
                $letter->update([
                    'stage' => 'print',
                    'nomor_surat' => $nomorSurat,
                    'approver_id' => auth()->id(),
                    'approved_at' => now(),
                    'catatan_reviewer' => $note ?: 'Disetujui Direktur. Nomor surat resmi diterbitkan.',
                ]);
                $this->notificationService->notifyLetterStageChange(
                    $letter,
                    'letter_completed',
                    "Surat Disetujui & Siap Cetak: {$letter->kode_tracking}",
                    "Nomor surat {$nomorSurat} telah terbit."
                );
                break;

            case 'resubmit':
                if (! $this->roleService->can(auth()->user(), 'create_request') && ! $this->roleService->can(auth()->user(), 'submit_review')) {
                    abort(403);
                }
                $this->authorizeLetterAccess($letter);
                $letter->update([
                    'stage' => 'review',
                    'catatan_reviewer' => $note ?: 'Surat telah direvisi dan diajukan ulang untuk review.',
                ]);
                $this->notificationService->notifyLetterStageChange(
                    $letter,
                    'reviewer_assigned',
                    "Pengajuan Ulang Revisi: {$letter->kode_tracking}",
                    "Surat {$letter->perihal} telah direvisi dan siap direview kembali."
                );
                break;

            case 'mark_printed':
                if (! $this->roleService->can(auth()->user(), 'print_letter')) {
                    abort(403);
                }
                if (! $letter->approved_at) {
                    return back()->with('error', 'Surat yang belum disetujui Direktur tidak boleh masuk tahap cetak final.');
                }

                DB::transaction(function () use ($letter) {
                    $pdf = Pdf::loadView('direktorat_office.surat.pdf', compact('letter'))
                        ->setPaper('a4', 'portrait');
                    $pdfPath = 'direktorat_office/archives/' . $letter->kode_tracking . '.pdf';
                    Storage::disk('public')->put($pdfPath, $pdf->output());

                    $letter->update([
                        'stage' => 'print',
                        'printed_at' => now(),
                        'is_locked' => true,
                    ]);

                    OfficeOutgoingArchive::updateOrCreate(
                        ['letter_id' => $letter->id],
                        [
                            'nomor_surat' => $letter->nomor_surat ?? $letter->kode_tracking,
                            'perihal' => $letter->perihal,
                            'keperluan_surat' => $letter->keperluan_surat,
                            'jenis_surat' => $letter->jenis_surat,
                            'tanggal_surat' => $letter->tanggal_surat ?? $letter->tanggal_pengajuan,
                            'tujuan_penerima' => $letter->tujuan_penerima,
                            'pembuat_surat' => $letter->requester?->name ?? $letter->pic?->name ?? $letter->unit,
                            'tanggal_persetujuan' => $letter->approved_at,
                            'pdf_path' => $pdfPath,
                            'archived_at' => now(),
                        ]
                    );
                });
                break;

            default:
                return back()->with('error', 'Aksi alur surat tidak dikenali.');
        }

        OfficeLetterLog::create([
            'letter_id' => $letter->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'from_stage' => $fromStage,
            'to_stage' => $letter->stage,
            'note' => $note ?: "Status berubah dari {$fromStage} ke {$letter->stage}.",
        ]);

        return back()->with('success', "Status surat {$letter->kode_tracking} berhasil diperbarui ke tahap {$letter->stage}.");
    }

    public function aiDraft(Request $request): JsonResponse
    {
        if (! auth()->check() || ! $this->roleService->can(auth()->user(), 'use_ai_assistant')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'jenis_surat' => 'required|string',
            'perihal' => 'required|string',
            'tujuan_penerima' => 'required|string',
            'unit' => 'nullable|string',
            'ringkasan_isi' => 'nullable|string',
        ]);

        $result = $this->aiService->generateDraft($validated);

        return response()->json($result);
    }

    public function pdf(Request $request, OfficeLetter $letter)
    {
        $this->authorizeLetterAccess($letter);

        $pdf = Pdf::loadView('direktorat_office.surat.pdf', compact('letter'))
            ->setPaper('a4', 'portrait');

        $filename = ($letter->kode_tracking ?: 'surat') . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    public function arsip(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $tanggal = trim((string) $request->query('tanggal', ''));
        $jenisSurat = trim((string) $request->query('jenis_surat', ''));

        $query = OfficeOutgoingArchive::with('letter')->latest('archived_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_surat', 'like', "%{$search}%")
                    ->orWhere('perihal', 'like', "%{$search}%");
            });
        }
        if ($tanggal !== '') {
            $query->whereDate('tanggal_surat', $tanggal);
        }
        if ($jenisSurat !== '') {
            $query->where('jenis_surat', $jenisSurat);
        }

        $archives = $query->paginate(15)->withQueryString();
        $availableTypes = OfficeOutgoingArchive::distinct()->pluck('jenis_surat')->filter()->values();

        return view('direktorat_office.surat.arsip', compact('archives', 'search', 'tanggal', 'jenisSurat', 'availableTypes'));
    }

    public function track(Request $request)
    {
        $officeRole = $this->roleService->getOfficeRole(auth()->user());

        $search = trim((string) $request->query('q', ''));
        $statusFilter = $request->query('status', 'all');
        $selectedId = $request->query('letter');

        $baseQuery = OfficeLetter::with(['requester', 'pic', 'reviewer', 'approver', 'logs.user'])
            ->latest('id');
        $this->applyRequesterScope($baseQuery);

        $allScopedLetters = (clone $baseQuery)->get();
        $tabCounts = [
            'all' => $allScopedLetters->count(),
            'proses' => $allScopedLetters->whereIn('stage', ['request', 'review', 'approve'])->count(),
            'revisi' => $allScopedLetters->where('stage', 'revisi')->count(),
            'selesai' => $allScopedLetters->where('stage', 'print')->count(),
        ];

        $letters = $allScopedLetters->filter(function (OfficeLetter $letter) use ($statusFilter, $search) {
            if ($statusFilter === 'proses' && ! in_array($letter->stage, ['request', 'review', 'approve'], true)) {
                return false;
            }
            if ($statusFilter === 'revisi' && $letter->stage !== 'revisi') {
                return false;
            }
            if ($statusFilter === 'selesai' && $letter->stage !== 'print') {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(implode(' ', [
                    $letter->kode_tracking,
                    $letter->nomor_surat ?? '',
                    $letter->perihal,
                    $letter->unit,
                ]));

                return str_contains($haystack, $needle);
            }

            return true;
        })->values();

        $selectedLetter = $selectedId
            ? ($letters->firstWhere('id', (int) $selectedId) ?? $allScopedLetters->firstWhere('id', (int) $selectedId))
            : $letters->first();

        return view('direktorat_office.surat.lacak', compact(
            'letters',
            'selectedLetter',
            'tabCounts',
            'statusFilter',
            'search',
            'officeRole'
        ));
    }

    public function downloadAttachment(OfficeLetter $letter)
    {
        $this->authorizeLetterAccess($letter);

        if (! $letter->lampiran_path || ! Storage::disk('public')->exists($letter->lampiran_path)) {
            abort(404, 'Dokumen lampiran tidak ditemukan.');
        }

        return Storage::disk('public')->download($letter->lampiran_path);
    }

    /**
     * Restrict letter queries to the logged-in requester's own submissions.
     */
    private function applyRequesterScope($query): void
    {
        if ($this->roleService->getOfficeRole(auth()->user()) !== OfficeRoleService::ROLE_REQUESTER) {
            return;
        }

        if (auth()->check()) {
            $query->where('requester_id', auth()->id());
        } else {
            $query->whereRaw('1 = 0');
        }
    }

    /**
     * Ensure requester accounts can only view or access their own letters.
     */
    private function authorizeLetterAccess(OfficeLetter $letter): void
    {
        if ($this->roleService->getOfficeRole(auth()->user()) !== OfficeRoleService::ROLE_REQUESTER) {
            return;
        }

        if (! auth()->check() || (int) $letter->requester_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki izin mengakses surat milik akun lain.');
        }
    }
}
