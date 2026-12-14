<?php

namespace App\Http\Controllers\Hackaton\Admin;

use App\Exports\Hackaton\SubmissionFieldValuesExport;
use App\Http\Controllers\Controller;
use App\Models\HackatonSession;
use App\Models\HackatonSubmission;
use App\Models\HackatonSubmissionMember;
use App\Models\HackatonSubmissionTahap;
use App\Models\HackatonSubmissionFieldValue;
use App\Models\HackatonSubmissionReviewer;
use App\Models\HackatonReview;
use App\Models\HackatonStatusLog;
use App\Models\User;
use App\Services\HackatonRubricService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class SubmissionAdminController extends Controller
{
    /**
     * Build filtered query for session submissions (shared by index & export).
     */
    protected function buildFilteredSubmissionsQuery(Request $request, HackatonSession $session)
    {
        $query = HackatonSubmission::with([
            'user.profile.fakultas',
            'identitas',
            'submissionTahap.tahap',
            'members',
            'reviewers',
            'reviews',
        ])
            ->withCount('reviewers')
            ->where('hackaton_session_id', $session->id);

        // Search by user name, email, phone, product name, bidang, or member name
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%");
                })
                ->orWhereHas('identitas', function ($iq) use ($search) {
                    $iq->where('nama_produk', 'like', "%{$search}%")
                        ->orWhere('bidang_utama_produk', 'like', "%{$search}%");
                })
                ->orWhereHas('members', function ($mq) use ($search) {
                    $mq->where('nama_lengkap', 'like', "%{$search}%");
                });
            });
        }

        // Filter by category (d-farm / d-marc / d-tech)
        if ($request->filled('kategori')) {
            $kategori = $request->kategori;
            $query->where(function ($q) use ($kategori) {
                if ($kategori === 'd-farm') {
                    $q->where('kategori', 'd-farm')
                      ->orWhere('tema', 'like', '%D-FARM%');
                } else {
                    $q->whereIn('kategori', ['d-tech', 'd-marc'])
                      ->orWhere('tema', 'like', '%D-MARC%')
                      ->orWhere('tema', 'like', '%D-TECH%');
                }
            });
        }

        // Filter by submission status (including 'submitted' shortcut for non-draft/submitted proposals)
        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'submitted') {
                $query->where(function ($q) {
                    $q->where('status', '!=', 'draft')
                      ->orWhereHas('submissionTahap', function ($tq) {
                          $tq->where('status', 'diajukan');
                      });
                });
            } else {
                $query->where('status', $status);
            }
        }

        // Filter by Ketua / Pengusul role
        if ($request->filled('role')) {
            $role = $request->role;
            $roleMatches = match ($role) {
                'hackaton_dosen' => ['hackaton_dosen', 'dosen'],
                'hackaton_tendik' => ['hackaton_tendik', 'tendik'],
                default => [$role],
            };
            $query->whereHas('user', function ($uq) use ($roleMatches) {
                $uq->whereIn('role', $roleMatches);
            });
        }

        // Filter by Skema Inovasi
        if ($request->filled('skema')) {
            $skema = $request->skema;
            $query->whereHas('identitas', function ($iq) use ($skema) {
                $iq->where('skema_inovasi', $skema);
            });
        }

        // Filter by Tahap & Tahap Status
        if ($request->filled('tahap_id') || $request->filled('tahap_status')) {
            $tahapId = $request->tahap_id;
            $tahapStatus = $request->tahap_status;

            $query->whereHas('submissionTahap', function ($tq) use ($tahapId, $tahapStatus) {
                if ($tahapId) {
                    $tq->where('hackaton_tahap_id', $tahapId);
                }
                if ($tahapStatus) {
                    match ($tahapStatus) {
                        'diajukan' => $tq->where('status', 'diajukan'),
                        'draft' => $tq->where('status', 'draft'),
                        'belum_diisi' => $tq->where('status', 'belum_diisi'),
                        'lolos' => $tq->whereIn('admin_status', ['disetujui', 'selesai']),
                        'perbaikan' => $tq->where('admin_status', 'perbaikan'),
                        'menunggu_admin' => $tq->where('status', 'diajukan')->where('admin_status', 'menunggu'),
                        default => null,
                    };
                }
            });
        }

        // Filter by Reviewer assignment
        if ($request->filled('reviewer_status')) {
            $revStatus = $request->reviewer_status;
            if ($revStatus === 'assigned') {
                $query->has('reviewers');
            } elseif ($revStatus === 'unassigned') {
                $query->doesntHave('reviewers');
            } elseif (is_numeric($revStatus)) {
                $query->whereHas('reviewers', function ($rq) use ($revStatus) {
                    $rq->where('users.id', (int) $revStatus);
                });
            }
        }

        return $query;
    }

    /**
     * List submissions for a specific session.
     */
    public function index(Request $request, HackatonSession $session)
    {
        $query = $this->buildFilteredSubmissionsQuery($request, $session);

        $exportableSubmissions = (clone $query)->latest()->get();
        $submissions = $query->latest()->paginate(15)->withQueryString();

        $dFarmCount = HackatonSubmission::where('hackaton_session_id', $session->id)
            ->where(fn($q) => $q->where('kategori', 'd-farm')->orWhere('tema', 'like', '%D-FARM%'))
            ->count();
        $dMarcCount = HackatonSubmission::where('hackaton_session_id', $session->id)
            ->where(fn($q) => $q->whereIn('kategori', ['d-tech', 'd-marc'])->orWhere('tema', 'like', '%D-TECH%')->orWhere('tema', 'like', '%D-MARC%'))
            ->count();
        $dTechCount = $dMarcCount;

        $session->load('tahap');
        $hasReviewerMap = [];
        foreach ($submissions as $sub) {
            $hasReviewerMap[$sub->id] = $sub->reviewers->isNotEmpty();
        }

        $skemaList = \App\Models\HackatonSubmissionIdentitas::whereHas('submission', function ($q) use ($session) {
            $q->where('hackaton_session_id', $session->id);
        })
            ->whereNotNull('skema_inovasi')
            ->where('skema_inovasi', '!=', '')
            ->distinct()
            ->pluck('skema_inovasi');

        $availableReviewers = User::whereIn('role', ['reviewer_hackaton', 'reviewer_inovchalenge', 'admin_hackaton'])
            ->orderBy('name')
            ->get();

        $exportZipItems = $exportableSubmissions->map(function (HackatonSubmission $sub) use ($session) {
            $isDFarm = $sub->kategori === 'd-farm' || str_contains($sub->tema ?? '', 'D-FARM');
            $kategori = $isDFarm ? 'D-FARM' : 'D-MARC';
            return [
                'id'           => $sub->id,
                'ketua'        => $sub->user?->name ?? 'Pengusul',
                'email'        => $sub->user?->email ?? '-',
                'produk'       => $sub->identitas?->nama_produk ?: 'Belum Diisi',
                'kategori'     => $kategori,
                'singleZipUrl' => route('admin_hackaton.submissions.export_single_zip', [$session, $sub]),
            ];
        })->values()->all();

        return view('admin_hackaton.submissions.index', compact(
            'submissions',
            'exportableSubmissions',
            'exportZipItems',
            'session',
            'hasReviewerMap',
            'dFarmCount',
            'dTechCount',
            'dMarcCount',
            'skemaList',
            'availableReviewers'
        ));
    }

    /**
     * Export filtered submissions list to Excel.
     */
    public function exportSubmissions(Request $request, HackatonSession $session)
    {
        $submissions = $this->buildFilteredSubmissionsQuery($request, $session)
            ->latest()
            ->get();

        $slug = \Illuminate\Support\Str::slug($session->nama_sesi);
        $fileName = "Proposal-Hackaton-{$slug}-" . now()->format('Ymd-His') . '.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\Hackaton\SubmissionsExport($session, $submissions),
            $fileName
        );
    }

    /**
     * Export a single submitted proposal detail to Excel.
     */
    public function exportSingleSubmission(HackatonSession $session, HackatonSubmission $submission)
    {
        abort_if($submission->hackaton_session_id !== $session->id, 404);

        $submission->load([
            'session',
            'user',
            'submissionTahap.tahap.fields',
            'submissionTahap.tahap.sections.fields',
            'submissionTahap.tahap.unsectionedFields',
            'members.user',
            'reviewers',
            'reviews.reviewer',
            'reviews.tahap',
            'identitas',
        ]);

        foreach ($submission->submissionTahap as $st) {
            $st->loadedFieldValues = HackatonSubmissionFieldValue::where('hackaton_submission_id', $submission->id)
                ->where('hackaton_tahap_id', $st->hackaton_tahap_id)
                ->get()
                ->keyBy('hackaton_tahap_field_id');
        }

        $produkSlug = \Illuminate\Support\Str::slug($submission->identitas?->nama_produk ?: ($submission->user?->name ?: 'proposal'));
        $fileName = "Detail-Proposal-{$produkSlug}-" . now()->format('Ymd-His') . '.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\Hackaton\SingleSubmissionExport($submission),
            $fileName
        );
    }

    /**
     * Export a single submission's uploaded files (renamed by Kategori, Nama Produk, Tahap, Field)
     * plus its dynamic field answers Excel into a ZIP archive.
     */
    public function exportSingleSubmissionZip(Request $request, HackatonSession $session, HackatonSubmission $submission)
    {
        abort_if($submission->hackaton_session_id !== $session->id, 404);

        $tahapId = $request->filled('tahap_id') ? (int) $request->input('tahap_id') : null;

        $submission->load([
            'session',
            'user.profile.fakultas',
            'members',
            'identitas',
            'submissionTahap.tahap',
        ]);

        $tempDir = storage_path('app/temp_exports');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $tempZipPath = $tempDir . '/hackaton_sub_' . $submission->id . '_' . uniqid() . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tempZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Gagal membuat arsip ZIP.');
        }

        $this->populateSubmissionZip($zip, $session, $submission, $tahapId, '');
        $zip->close();

        $isDFarm = $submission->kategori === 'd-farm' || str_contains($submission->tema ?? '', 'D-FARM');
        $kategori = $isDFarm ? 'D-FARM' : 'D-MARC';
        $produk = SubmissionFieldValuesExport::sanitizeSegment(
            $submission->identitas?->nama_produk ?: ('Proposal-' . $submission->id),
            'Proposal-' . $submission->id,
            50
        );
        $ketua = SubmissionFieldValuesExport::sanitizeSegment(
            $submission->user?->name ?: 'Pengusul',
            'Pengusul',
            40
        );

        $tahapSuffix = '';
        if ($tahapId) {
            $tahapObj = $session->tahap()->find($tahapId);
            if ($tahapObj) {
                $tahapSuffix = '_Tahap-' . $tahapObj->tahap_ke;
            }
        }

        $downloadName = "{$kategori}_{$produk}_{$ketua}{$tahapSuffix}.zip";

        return response()->download($tempZipPath, $downloadName)->deleteFileAfterSend(true);
    }

    /**
     * Bulk export submissions' uploaded files (renamed by Kategori, Nama Produk, Tahap, Field)
     * and dynamic field answers Excel into a ZIP archive, separated per pengusul.
     */
    public function exportSubmissionsZip(Request $request, HackatonSession $session)
    {
        $query = $this->buildFilteredSubmissionsQuery($request, $session);

        if ($request->filled('submission_ids')) {
            $ids = array_filter((array) $request->input('submission_ids'), fn($v) => is_numeric($v));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
            }
        }

        $submissions = $query->latest()->get();

        if ($submissions->isEmpty()) {
            return back()->with('error', 'Tidak ada proposal yang sesuai filter untuk diexport ke ZIP.');
        }

        $tahapId = $request->filled('tahap_id') ? (int) $request->input('tahap_id') : null;
        $packMode = $request->input('pack_mode', 'folders'); // 'folders' or 'nested_zip'

        $tempDir = storage_path('app/temp_exports');
        if (!is_dir($tempDir)) {
            @mkdir($tempDir, 0775, true);
        }

        $masterZipPath = $tempDir . '/hackaton_bulk_' . $session->id . '_' . uniqid() . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($masterZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Gagal membuat arsip ZIP.');
        }

        $nestedTempFiles = [];
        $masterRenamedMap = [];

        foreach ($submissions as $idx => $sub) {
            $num = sprintf('%02d', $idx + 1);
            $isDFarm = $sub->kategori === 'd-farm' || str_contains($sub->tema ?? '', 'D-FARM');
            $kategori = $isDFarm ? 'D-FARM' : 'D-MARC';
            $produk = SubmissionFieldValuesExport::sanitizeSegment(
                $sub->identitas?->nama_produk ?: ('Proposal-' . $sub->id),
                'Proposal-' . $sub->id,
                45
            );
            $ketua = SubmissionFieldValuesExport::sanitizeSegment(
                $sub->user?->name ?: 'Pengusul',
                'Pengusul',
                35
            );

            $personBaseName = "{$num}_{$ketua}_{$kategori}_{$produk}";

            if ($packMode === 'nested_zip') {
                $subZipPath = $tempDir . '/nested_' . $sub->id . '_' . uniqid() . '.zip';
                $subZip = new ZipArchive();
                if ($subZip->open($subZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                    $subMap = $this->populateSubmissionZip($subZip, $session, $sub, $tahapId, '');
                    $subZip->close();
                    $masterRenamedMap[$sub->id] = $subMap[$sub->id] ?? [];

                    if (file_exists($subZipPath)) {
                        $zip->addFile($subZipPath, "{$personBaseName}.zip");
                        $nestedTempFiles[] = $subZipPath;
                    }
                }
            } else {
                $subMap = $this->populateSubmissionZip($zip, $session, $sub, $tahapId, "{$personBaseName}/");
                $masterRenamedMap[$sub->id] = $subMap[$sub->id] ?? [];
            }
        }

        $tahapSuffix = '';
        if ($tahapId) {
            $tahapObj = $session->tahap()->find($tahapId);
            if ($tahapObj) {
                $tahapSuffix = '_Tahap-' . $tahapObj->tahap_ke;
            }
        }

        $masterExcelBytes = \Maatwebsite\Excel\Facades\Excel::raw(
            new SubmissionFieldValuesExport($session, $submissions, $tahapId, $masterRenamedMap),
            \Maatwebsite\Excel\Excel::XLSX
        );
        $zip->addFromString("Rekap_Seluruh_Isian_Field{$tahapSuffix}.xlsx", $masterExcelBytes);

        $zip->close();

        foreach ($nestedTempFiles as $nf) {
            @unlink($nf);
        }

        $sessionSlug = SubmissionFieldValuesExport::sanitizeSegment($session->nama_sesi, 'Sesi-Hackaton', 40);
        $downloadName = "Laporan-Berkas-Hackaton_{$sessionSlug}{$tahapSuffix}_" . now()->format('Ymd-His') . '.zip';

        return response()->download($masterZipPath, $downloadName)->deleteFileAfterSend(true);
    }

    /**
     * Populate a ZipArchive with a single submission's renamed uploaded files
     * and its dynamic field values Excel sheet.
     *
     * @return array<int, array<int, string>> Renamed file map [submission_id][field_id] => filename
     */
    protected function populateSubmissionZip(
        ZipArchive $zip,
        HackatonSession $session,
        HackatonSubmission $submission,
        ?int $tahapId = null,
        string $prefixDir = ''
    ): array {
        $tahapQuery = $session->tahap()
            ->with(['fields' => fn($q) => $q->orderBy('urutan')->orderBy('id')])
            ->orderBy('tahap_ke');

        if ($tahapId) {
            $tahapQuery->where('id', $tahapId);
        }

        $tahapList = $tahapQuery->get();

        $fvQuery = HackatonSubmissionFieldValue::where('hackaton_submission_id', $submission->id);
        if ($tahapId) {
            $fvQuery->where('hackaton_tahap_id', $tahapId);
        }
        $fieldValues = $fvQuery->get()->keyBy('hackaton_tahap_field_id');

        $renamedMap = [$submission->id => []];
        $usedNames = [];

        foreach ($tahapList as $tahap) {
            $tahapKe = $tahap->tahap_ke ?? 1;

            foreach ($tahap->fields as $field) {
                if ($field->field_type !== 'file') {
                    continue;
                }

                $fv = $fieldValues->get($field->id);
                $rawPath = $fv?->value ? trim((string) $fv->value) : '';
                if ($rawPath === '') {
                    continue;
                }

                $fullPath = null;
                if (Storage::disk('public')->exists($rawPath)) {
                    $fullPath = Storage::disk('public')->path($rawPath);
                } elseif (file_exists(public_path('storage/' . $rawPath))) {
                    $fullPath = public_path('storage/' . $rawPath);
                }

                $dupIndex = 1;
                do {
                    $candidateName = SubmissionFieldValuesExport::formatRenamedFilename(
                        $submission,
                        $tahapKe,
                        $field->field_label,
                        $rawPath,
                        $dupIndex > 1 ? $dupIndex : null
                    );
                    $dupIndex++;
                } while (isset($usedNames[strtolower($candidateName)]));

                $usedNames[strtolower($candidateName)] = true;
                $renamedMap[$submission->id][$field->id] = $candidateName;

                if ($fullPath && is_file($fullPath)) {
                    $zip->addFile($fullPath, $prefixDir . $candidateName);
                }
            }
        }

        $isDFarm = $submission->kategori === 'd-farm' || str_contains($submission->tema ?? '', 'D-FARM');
        $kategori = $isDFarm ? 'D-FARM' : 'D-MARC';
        $produk = SubmissionFieldValuesExport::sanitizeSegment(
            $submission->identitas?->nama_produk ?: ('Proposal-' . $submission->id),
            'Proposal-' . $submission->id,
            45
        );
        $tahapSuffix = '';
        if ($tahapId && $tahapList->isNotEmpty()) {
            $tahapSuffix = '_Tahap-' . ($tahapList->first()->tahap_ke ?? 1);
        }

        $singleExcelBytes = \Maatwebsite\Excel\Facades\Excel::raw(
            new SubmissionFieldValuesExport($session, [$submission], $tahapId, $renamedMap),
            \Maatwebsite\Excel\Excel::XLSX
        );
        $zip->addFromString(
            $prefixDir . "Rekap_Isian_{$kategori}_{$produk}{$tahapSuffix}.xlsx",
            $singleExcelBytes
        );

        return $renamedMap;
    }

    /**
     * Show submission detail — per-Tahap accordion with field values, anggota, reviews.
     */
    public function show(HackatonSession $session, HackatonSubmission $submission)
    {
        abort_if($submission->hackaton_session_id !== $session->id, 404);

        $session->load([
            'tahap.adminChecklistItems',
            'tahap.substantifKriterias.items',
        ]);
        $existingTahapIds = $submission->submissionTahap()->pluck('hackaton_tahap_id')->all();
        foreach ($session->tahap as $thp) {
            if (!in_array($thp->id, $existingTahapIds)) {
                HackatonSubmissionTahap::create([
                    'hackaton_submission_id' => $submission->id,
                    'hackaton_tahap_id'      => $thp->id,
                    'status'                 => 'belum_diisi',
                    'admin_status'           => 'menunggu',
                ]);
            }
        }

        $submission->load([
            'session',
            'user',
            'submissionTahap.tahap.fields',
            'submissionTahap.tahap.sections.fields',
            'submissionTahap.tahap.unsectionedFields',
            'members.user',
            'reviewers',
            'reviewerAssignments.reviewer',
            'adminReviews.reviewer',
            'adminReviews.items.checklistItem',
            'substantifReviews.reviewer',
            'substantifReviews.scores',
            'substantifReviews.notes',
            'reviews.reviewer',
            'reviews.tahap',
            'identitas',
            'katsinovAssessment',
            'statusLogs.tahap',
            'statusLogs.causer',
        ]);

        foreach ($submission->submissionTahap as $st) {
            $st->loadedFieldValues = HackatonSubmissionFieldValue::where('hackaton_submission_id', $submission->id)
                ->where('hackaton_tahap_id', $st->hackaton_tahap_id)
                ->get()
                ->keyBy('hackaton_tahap_field_id');
        }

        $availableReviewers = User::whereIn('role', ['reviewer_hackaton', 'reviewer_inovchalenge', 'admin_hackaton'])
            ->orderBy('name')
            ->get();

        $hasReviewer = $submission->reviewerAssignments->isNotEmpty();

        // Group assignments & reviews per HackatonTahap (multiple reviewers supported per type)
        $assignmentsByTahap = [];
        foreach ($submission->reviewerAssignments as $assign) {
            $assignmentsByTahap[$assign->hackaton_tahap_id][$assign->review_type] ??= collect();
            $assignmentsByTahap[$assign->hackaton_tahap_id][$assign->review_type]->push($assign);
        }

        $adminReviewsByTahap = $submission->adminReviews->groupBy('hackaton_tahap_id');
        $substantifReviewsByTahap = $submission->substantifReviews->groupBy('hackaton_tahap_id');

        $rubricService = app(HackatonRubricService::class);
        $tahapById = $session->tahap->keyBy('id');
        $substantifSummariesByReviewId = [];
        foreach ($submission->substantifReviews as $sRev) {
            $tahapKriterias = $tahapById->get($sRev->hackaton_tahap_id)?->substantifKriterias ?? collect();
            $scoresByItem = $sRev->scores
                ->pluck('nilai', 'hackaton_substantif_item_id')
                ->all();
            $substantifSummariesByReviewId[$sRev->id] = $rubricService
                ->calculateSubstantifSummary($tahapKriterias, $scoresByItem);
        }

        return view('admin_hackaton.submissions.show', compact(
            'submission',
            'availableReviewers',
            'session',
            'hasReviewer',
            'assignmentsByTahap',
            'adminReviewsByTahap',
            'substantifReviewsByTahap',
            'substantifSummariesByReviewId'
        ));
    }

    /**
     * Assign multiple Reviewers for Administratif and/or Substantif for a SPECIFIC HackatonTahap.
     */
    public function assignReviewer(Request $request, HackatonSession $session, HackatonSubmission $submission)
    {
        abort_if($submission->hackaton_session_id !== $session->id, 404);

        $validated = $request->validate([
            'hackaton_tahap_id'           => 'required|integer|exists:hackaton_tahap,id',
            'administratif_reviewer_ids'  => 'nullable|array',
            'administratif_reviewer_ids.*' => 'integer|exists:users,id',
            'substantif_reviewer_ids'     => 'nullable|array',
            'substantif_reviewer_ids.*'   => 'integer|exists:users,id',
        ]);

        $tahap = $session->tahap()->where('id', $validated['hackaton_tahap_id'])->firstOrFail();

        $newAdminIds = collect($validated['administratif_reviewer_ids'] ?? [])
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        $newSubIds = collect($validated['substantif_reviewer_ids'] ?? [])
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        // 1. Sync Administratif reviewers for THIS Tahap
        $currentAdminAssigns = $submission->reviewerAssignments()
            ->where('hackaton_tahap_id', $tahap->id)
            ->where('review_type', HackatonSubmissionReviewer::TYPE_ADMINISTRATIF)
            ->get();
        $currentAdminIds = $currentAdminAssigns->pluck('user_id');

        $removedAdminIds = $currentAdminIds->diff($newAdminIds);
        if ($removedAdminIds->isNotEmpty()) {
            $hasSubmittedAdmin = $submission->adminReviews()
                ->where('hackaton_tahap_id', $tahap->id)
                ->whereIn('reviewer_id', $removedAdminIds)
                ->exists();
            if ($hasSubmittedAdmin) {
                return back()
                    ->with('error', "Tidak dapat menghapus Reviewer Administratif Tahap {$tahap->tahap_ke} yang sudah menyimpan hasil review.")
                    ->with('active_tahap_ke', $tahap->tahap_ke);
            }
        }

        // 2. Sync Substantif reviewers for THIS Tahap
        $currentSubAssigns = $submission->reviewerAssignments()
            ->where('hackaton_tahap_id', $tahap->id)
            ->where('review_type', HackatonSubmissionReviewer::TYPE_SUBSTANTIF)
            ->get()
            ->keyBy('user_id');
        $currentSubIds = $currentSubAssigns->keys();

        $removedSubIds = $currentSubIds->diff($newSubIds);
        if ($removedSubIds->isNotEmpty()) {
            // Allow removing a reviewer if they declared conflict of interest; block if they already submitted scores
            $nonConflictRemoved = $removedSubIds->filter(fn($uid) => $currentSubAssigns->get($uid)?->bebas_konflik !== false);
            if ($nonConflictRemoved->isNotEmpty()) {
                $hasSubmittedSub = $submission->substantifReviews()
                    ->where('hackaton_tahap_id', $tahap->id)
                    ->whereIn('reviewer_id', $nonConflictRemoved)
                    ->exists();
                if ($hasSubmittedSub) {
                    return back()
                        ->with('error', "Tidak dapat menghapus Reviewer Substantif Tahap {$tahap->tahap_ke} yang sudah menyimpan hasil penilaian.")
                        ->with('active_tahap_ke', $tahap->tahap_ke);
                }
            }
        }

        $adminChanged = $removedAdminIds->isNotEmpty() || $newAdminIds->diff($currentAdminIds)->isNotEmpty();
        $subChanged = $removedSubIds->isNotEmpty() || $newSubIds->diff($currentSubIds)->isNotEmpty();

        if ($removedAdminIds->isNotEmpty()) {
            $submission->reviewerAssignments()
                ->where('hackaton_tahap_id', $tahap->id)
                ->where('review_type', HackatonSubmissionReviewer::TYPE_ADMINISTRATIF)
                ->whereIn('user_id', $removedAdminIds)
                ->delete();
        }
        foreach ($newAdminIds->diff($currentAdminIds) as $uid) {
            HackatonSubmissionReviewer::firstOrCreate([
                'hackaton_submission_id' => $submission->id,
                'hackaton_tahap_id'      => $tahap->id,
                'user_id'                => $uid,
                'review_type'            => HackatonSubmissionReviewer::TYPE_ADMINISTRATIF,
            ]);
        }

        if ($removedSubIds->isNotEmpty()) {
            $submission->reviewerAssignments()
                ->where('hackaton_tahap_id', $tahap->id)
                ->where('review_type', HackatonSubmissionReviewer::TYPE_SUBSTANTIF)
                ->whereIn('user_id', $removedSubIds)
                ->delete();
        }
        foreach ($newSubIds->diff($currentSubIds) as $uid) {
            HackatonSubmissionReviewer::firstOrCreate(
                [
                    'hackaton_submission_id' => $submission->id,
                    'hackaton_tahap_id'      => $tahap->id,
                    'user_id'                => $uid,
                    'review_type'            => HackatonSubmissionReviewer::TYPE_SUBSTANTIF,
                ],
                [
                    'bebas_konflik'        => null,
                    'konflik_alasan'       => null,
                    'konflik_responded_at' => null,
                ]
            );
        }

        if ($adminChanged || $subChanged) {
            $adminNames = $newAdminIds->isNotEmpty()
                ? User::whereIn('id', $newAdminIds)->pluck('name')->join(', ')
                : 'Belum ditugaskan';
            $subNames = $newSubIds->isNotEmpty()
                ? User::whereIn('id', $newSubIds)->pluck('name')->join(', ')
                : 'Belum ditugaskan';

            HackatonStatusLog::logSubmissionStatus(
                $submission->id,
                is_object($submission->status) ? $submission->status->value : $submission->status,
                ($newAdminIds->isNotEmpty() || $newSubIds->isNotEmpty())
                    ? 'sedang_direview'
                    : (is_object($submission->status) ? $submission->status->value : $submission->status),
                "Penugasan reviewer Tahap {$tahap->tahap_ke} ({$tahap->nama_tahap}) diperbarui oleh admin (Administratif: {$adminNames}; Substantif: {$subNames})",
                Auth::id(),
                'admin'
            );
        }

        return back()
            ->with('success', "Penugasan reviewer Tahap {$tahap->tahap_ke} berhasil diperbarui.")
            ->with('active_tahap_ke', $tahap->tahap_ke);
    }

    /**
     * Update overall submission status.
     */
    public function updateStatus(Request $request, HackatonSession $session, HackatonSubmission $submission)
    {
        $request->validate([
            'status'       => 'required|in:draft,diajukan,menunggu_direview,sedang_direview,perbaikan_diperlukan,proses_tahap_selanjutnya,selesai',
            'catatan'      => 'nullable|string|max:1000',
            'unlock_tahap' => 'nullable|boolean',
        ]);

        $oldStatus = is_object($submission->status) ? $submission->status->value : $submission->status;
        $newStatus = $request->status;
        $submission->update(['status' => $newStatus]);

        // If changed to draft and unlock_tahap is requested (or default true), reset submitted stages so participant can edit
        if ($newStatus === 'draft' && $request->boolean('unlock_tahap', true)) {
            $submission->submissionTahap()
                ->where('status', 'diajukan')
                ->update([
                    'status'       => 'draft',
                    'admin_status' => 'menunggu',
                    'submitted_at' => null,
                ]);
        } elseif ($newStatus === 'perbaikan_diperlukan') {
            $latestSubmitted = $submission->submissionTahap()
                ->where('status', 'diajukan')
                ->latest('updated_at')
                ->first();
            if ($latestSubmitted) {
                $latestSubmitted->update([
                    'status'        => 'draft',
                    'admin_status'  => 'perbaikan',
                    'catatan_admin' => $request->catatan ?: $latestSubmitted->catatan_admin,
                ]);
            }
        }

        $logKeterangan = 'Status proposal diubah dari ' . ucfirst(str_replace('_', ' ', $oldStatus)) . ' menjadi ' . ucfirst(str_replace('_', ' ', $newStatus)) . ' oleh admin';
        if ($request->catatan) {
            $logKeterangan .= ': ' . $request->catatan;
        }

        HackatonStatusLog::logSubmissionStatus(
            $submission->id,
            $oldStatus,
            $newStatus,
            $logKeterangan,
            Auth::id(),
            'admin'
        );

        return back()->with('success', 'Status proposal berhasil diperbarui menjadi ' . ucfirst(str_replace('_', ' ', $newStatus)) . '.');
    }

    /**
     * Update per-Tahap admin_status + catatan_admin + nominal_evaluasi.
     */
    public function updateTahapStatus(Request $request, HackatonSubmissionTahap $submissionTahap)
    {
        $request->validate([
            'admin_status'     => 'required|in:menunggu,disetujui,perbaikan,selesai,kembali_ke_draft',
            'tahap_status'     => 'nullable|in:diajukan,draft,belum_diisi',
            'catatan_admin'    => 'nullable|string|max:2000',
            'nominal_evaluasi' => 'nullable|numeric|min:0',
        ]);

        $oldAdminStatus = $submissionTahap->admin_status;
        $tahapKe = $submissionTahap->tahap->tahap_ke ?? '?';
        $submissionId = $submissionTahap->hackaton_submission_id;
        $tahapId = $submissionTahap->hackaton_tahap_id;
        $submission = $submissionTahap->submission;

        // Opsi: Kembalikan ke Draft (Reset Pengajuan Tahap Ini agar bisa diedit pengusul)
        if ($request->admin_status === 'kembali_ke_draft' || ($request->tahap_status === 'draft' && $request->admin_status === 'menunggu')) {
            $submissionTahap->update([
                'status'           => 'draft',
                'admin_status'     => 'menunggu',
                'submitted_at'     => null,
                'catatan_admin'    => $request->catatan_admin,
                'nominal_evaluasi' => $request->has('nominal_evaluasi') ? $request->nominal_evaluasi : $submissionTahap->nominal_evaluasi,
            ]);

            // Jika tidak ada tahap lain yang berstatus diajukan, kembalikan status proposal induk ke 'draft'
            $otherSubmitted = HackatonSubmissionTahap::where('hackaton_submission_id', $submissionId)
                ->where('id', '!=', $submissionTahap->id)
                ->where('status', 'diajukan')
                ->exists();

            if (!$otherSubmitted && $submission) {
                $submission->update(['status' => 'draft']);
            }

            $keterangan = "Tahap {$tahapKe} dikembalikan ke status Draft (sebelum diajukan) oleh admin. Formulir telah dibuka kembali untuk pengusul.";
            if ($request->catatan_admin) {
                $keterangan .= ' Catatan: ' . $request->catatan_admin;
            }

            HackatonStatusLog::logTahapStatus(
                $submissionId,
                $tahapId,
                $oldAdminStatus,
                'draft',
                $keterangan,
                Auth::id(),
                'admin'
            );

            return back()->with('success', "Tahap {$tahapKe} berhasil dikembalikan ke status Draft. Formulir telah dibuka kembali untuk pengusul.");
        }

        $effectiveAdminStatus = in_array($request->admin_status, ['menunggu', 'disetujui', 'perbaikan', 'selesai'])
            ? $request->admin_status
            : 'menunggu';

        $dataToUpdate = [
            'admin_status'     => $effectiveAdminStatus,
            'catatan_admin'    => $request->catatan_admin,
            'nominal_evaluasi' => $request->has('nominal_evaluasi') ? $request->nominal_evaluasi : $submissionTahap->nominal_evaluasi,
        ];

        if ($request->filled('tahap_status')) {
            $dataToUpdate['status'] = $request->tahap_status;
        }

        $submissionTahap->update($dataToUpdate);

        $keterangan = 'Status Tahap ' . $tahapKe . ' diubah menjadi ' . ucfirst($effectiveAdminStatus) . ' oleh admin';
        if ($request->catatan_admin) {
            $keterangan .= ': ' . $request->catatan_admin;
        }
        HackatonStatusLog::logTahapStatus(
            $submissionId,
            $tahapId,
            $oldAdminStatus,
            $effectiveAdminStatus,
            $keterangan,
            Auth::id(),
            'admin'
        );

        if ($effectiveAdminStatus === 'perbaikan') {
            $submissionTahap->update(['status' => 'draft']);

            if ($submission) {
                $submission->update(['status' => 'perbaikan_diperlukan']);
                HackatonStatusLog::logSubmissionStatus(
                    $submissionId,
                    is_object($submission->status) ? $submission->status->value : $submission->status,
                    'perbaikan_diperlukan',
                    "Proposal memerlukan perbaikan pada Tahap {$tahapKe}",
                    Auth::id(),
                    'admin'
                );
            }

            HackatonStatusLog::logTahapStatus(
                $submissionId,
                $tahapId,
                $oldAdminStatus,
                'perbaikan',
                "Tahap {$tahapKe} memerlukan perbaikan. Silakan revisi dan submit ulang.",
                Auth::id(),
                'admin'
            );
        }

        if (in_array($effectiveAdminStatus, ['disetujui', 'selesai'])) {
            $sessionId = $submissionTahap->tahap->hackaton_session_id;
            $nextTahap = \App\Models\HackatonTahap::where('hackaton_session_id', $sessionId)
                ->where('tahap_ke', $tahapKe + 1)
                ->first();

            if ($nextTahap) {
                $notifMsg = "Selamat! Anda dinyatakan lolos Tahap {$tahapKe}. Silakan lanjutkan ke Tahap " . ($tahapKe + 1) . ".";
                if ($submission) {
                    $submission->update(['status' => 'proses_tahap_selanjutnya']);
                }
            } else {
                $notifMsg = "Selamat! Anda dinyatakan lolos Tahap {$tahapKe}. Semua tahap telah selesai.";
                if ($submission) {
                    $submission->update(['status' => 'selesai']);
                }
            }

            HackatonStatusLog::logTahapStatus(
                $submissionId,
                $tahapId,
                $oldAdminStatus,
                $effectiveAdminStatus,
                $notifMsg,
                Auth::id(),
                'admin'
            );
        }

        return back()->with('success', "Keputusan Tahap {$tahapKe} berhasil disimpan.");
    }

    /**
     * Build score ranking dataset for a session scoped to a selected HackatonTahap.
     */
    protected function buildScoreBoardData(
        HackatonSession $session,
        ?int $tahapId = null,
        ?string $kategori = null,
        ?string $status = null
    ): array {
        $session->load(['tahap.substantifKriterias.items', 'tahap.adminChecklistItems']);
        $tahapList = $session->tahap;
        $selectedTahap = $tahapId
            ? $tahapList->firstWhere('id', $tahapId)
            : $tahapList->first();

        $kriterias = $selectedTahap?->substantifKriterias ?? collect();
        $rubricService = app(HackatonRubricService::class);

        $submissionsQuery = HackatonSubmission::with([
            'user.profile',
            'identitas',
            'members.user.profile',
            'reviewerAssignments.reviewer',
            'adminReviews.reviewer',
            'substantifReviews.scores',
            'substantifReviews.reviewer',
        ])
            ->where('hackaton_session_id', $session->id);

        if (filled($kategori)) {
            $submissionsQuery->where(function ($q) use ($kategori) {
                if ($kategori === 'd-farm') {
                    $q->where('kategori', 'd-farm')
                        ->orWhere('tema', 'like', '%D-FARM%');
                } else {
                    $q->whereIn('kategori', ['d-tech', 'd-marc'])
                        ->orWhere('tema', 'like', '%D-MARC%')
                        ->orWhere('tema', 'like', '%D-TECH%');
                }
            });
        }

        if (filled($status)) {
            $submissionsQuery->where('status', $status);
        }

        $submissions = $submissionsQuery->get();

        $scoreMap = [];
        foreach ($submissions as $sub) {
            $selectedId = $selectedTahap?->id;

            $adminRevs = $selectedId
                ? $sub->adminReviews->where('hackaton_tahap_id', $selectedId)->values()
                : $sub->adminReviews;

            $subRevs = $selectedId
                ? $sub->substantifReviews->where('hackaton_tahap_id', $selectedId)->values()
                : $sub->substantifReviews;

            $adminAssigns = $selectedId
                ? $sub->reviewerAssignments->filter(fn($a) => $a->hackaton_tahap_id === $selectedId && $a->review_type === HackatonSubmissionReviewer::TYPE_ADMINISTRATIF)->values()
                : collect();

            $subAssigns = $selectedId
                ? $sub->reviewerAssignments->filter(fn($a) => $a->hackaton_tahap_id === $selectedId && $a->review_type === HackatonSubmissionReviewer::TYPE_SUBSTANTIF)->values()
                : collect();

            $adminData = null;
            if ($adminRevs->isNotEmpty()) {
                $firstAdmin = $adminRevs->first();
                $adminData = [
                    'reviewer_count'  => $adminRevs->count(),
                    'terpenuhi'       => round($adminRevs->avg('terpenuhi_count'), 1),
                    'total'           => $firstAdmin->total_items,
                    'persentase'      => round((float) $adminRevs->avg('persentase'), 2),
                    'wajib_terpenuhi' => (int) $adminRevs->min('wajib_terpenuhi'),
                    'wajib_total'     => $firstAdmin->wajib_total,
                    'all_wajib'       => $adminRevs->every(fn($r) => $r->allWajibFulfilled()),
                ];
            }

            $subRevsByReviewer = $subRevs->keyBy('reviewer_id');

            $substantifData = null;
            if ($subRevs->isNotEmpty()) {
                $summaryByReviewerId = [];
                $summaries = $subRevs->map(function ($sRev) use ($rubricService, $kriterias, &$summaryByReviewerId) {
                    $scoresByItem = $sRev->scores
                        ->pluck('nilai', 'hackaton_substantif_item_id')
                        ->all();
                    $summary = $rubricService->calculateSubstantifSummary($kriterias, $scoresByItem);
                    $summaryByReviewerId[$sRev->reviewer_id] = $summary;
                    return $summary;
                });

                $avgPerKriteria = [];
                foreach ($kriterias as $k) {
                    $avgPerKriteria[$k->id] = [
                        'kontribusi_100' => round($summaries->avg(fn($s) => $s['per_kriteria'][$k->id]['kontribusi_100'] ?? 0), 2),
                        'avg_4'          => round($summaries->avg(fn($s) => $s['per_kriteria'][$k->id]['avg_4'] ?? 0), 2),
                    ];
                }

                $reviewerRows = [];
                $seenReviewerIds = [];
                foreach ($subAssigns as $assign) {
                    $uid = $assign->user_id;
                    $seenReviewerIds[] = $uid;
                    $summary = $summaryByReviewerId[$uid] ?? null;
                    $reviewerRows[] = [
                        'reviewer_id'       => $uid,
                        'reviewer_name'     => $assign->reviewer->name ?? '-',
                        'status'            => $summary ? 'reviewed' : ($assign->hasConflict() ? 'conflict' : 'pending'),
                        'per_kriteria'      => $summary['per_kriteria'] ?? null,
                        'total_nilai'       => $summary['total_nilai'] ?? null,
                        'rata_rata_skala_4' => $summary['rata_rata_skala_4'] ?? null,
                    ];
                }
                foreach ($subRevs as $sRev) {
                    $uid = $sRev->reviewer_id;
                    if (in_array($uid, $seenReviewerIds, true)) {
                        continue;
                    }
                    $summary = $summaryByReviewerId[$uid] ?? null;
                    $reviewerRows[] = [
                        'reviewer_id'       => $uid,
                        'reviewer_name'     => $sRev->reviewer->name ?? '-',
                        'status'            => 'reviewed',
                        'per_kriteria'      => $summary['per_kriteria'] ?? null,
                        'total_nilai'       => $summary['total_nilai'] ?? null,
                        'rata_rata_skala_4' => $summary['rata_rata_skala_4'] ?? null,
                    ];
                }

                $substantifData = [
                    'reviewer_count'    => $subRevs->count(),
                    'per_kriteria'      => $avgPerKriteria,
                    'total_nilai'       => round((float) $summaries->avg('total_nilai'), 2),
                    'rata_rata_skala_4' => round((float) $summaries->avg('rata_rata_skala_4'), 2),
                    'reviewer_rows'     => $reviewerRows,
                ];
            }

            $scoreMap[$sub->id] = [
                'admin'                     => $adminData,
                'substantif'                => $substantifData,
                'total'                     => $substantifData['total_nilai'] ?? null,
                'admin_assigns'             => $adminAssigns,
                'sub_assigns'               => $subAssigns,
                'admin_reviews_by_reviewer' => $adminRevs->keyBy('reviewer_id'),
                'sub_reviews_by_reviewer'   => $subRevsByReviewer,
            ];
        }

        $submissions = $submissions->sort(function ($a, $b) use ($scoreMap) {
            $aScore = $scoreMap[$a->id]['total'] ?? -1;
            $bScore = $scoreMap[$b->id]['total'] ?? -1;
            if ($aScore !== $bScore) {
                return $bScore <=> $aScore;
            }
            $aAdmin = $scoreMap[$a->id]['admin']['persentase'] ?? -1;
            $bAdmin = $scoreMap[$b->id]['admin']['persentase'] ?? -1;
            return $bAdmin <=> $aAdmin;
        })->values();

        return [$tahapList, $selectedTahap, $kriterias, $submissions, $scoreMap];
    }

    /**
     * Score ranking page.
     */
    public function scores(Request $request, HackatonSession $session)
    {
        $tahapId  = $request->filled('tahap_id') ? (int) $request->tahap_id : null;
        $kategori = $request->filled('kategori') ? $request->string('kategori')->toString() : null;
        $status   = $request->filled('status') ? $request->string('status')->toString() : null;

        [$tahapList, $selectedTahap, $kriterias, $submissions, $scoreMap] = $this->buildScoreBoardData(
            $session,
            $tahapId,
            $kategori,
            $status
        );

        $statusOptions = collect(\App\Enums\HackatonStatusEnum::cases())
            ->mapWithKeys(fn($s) => [$s->value => $s->label()])
            ->all();

        $dFarmCount = HackatonSubmission::where('hackaton_session_id', $session->id)
            ->where(fn($q) => $q->where('kategori', 'd-farm')->orWhere('tema', 'like', '%D-FARM%'))
            ->count();
        $dMarcCount = HackatonSubmission::where('hackaton_session_id', $session->id)
            ->where(fn($q) => $q->whereIn('kategori', ['d-tech', 'd-marc'])->orWhere('tema', 'like', '%D-TECH%')->orWhere('tema', 'like', '%D-MARC%'))
            ->count();

        return view('admin_hackaton.submissions.scores', compact(
            'session',
            'tahapList',
            'selectedTahap',
            'kriterias',
            'submissions',
            'scoreMap',
            'statusOptions',
            'dFarmCount',
            'dMarcCount'
        ));
    }

    public function exportExcel(Request $request, HackatonSession $session)
    {
        $tahapId  = $request->filled('tahap_id') ? (int) $request->tahap_id : null;
        $kategori = $request->filled('kategori') ? $request->string('kategori')->toString() : null;
        $status   = $request->filled('status') ? $request->string('status')->toString() : null;

        [$tahapList, $selectedTahap, $kriterias, $submissions, $scoreMap] = $this->buildScoreBoardData(
            $session,
            $tahapId,
            $kategori,
            $status
        );

        $tahapSuffix = $selectedTahap ? '-Tahap-' . $selectedTahap->tahap_ke : '';
        $kategoriSuffix = $kategori ? '-' . strtoupper($kategori) : '';
        $fileName = 'Scores-Hackaton' . $tahapSuffix . $kategoriSuffix . '-' . now()->format('Ymd-His') . '.xlsx';
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\Hackaton\ScoresExport($session, $kriterias, $submissions, $scoreMap),
            $fileName
        );
    }

    /**
     * Delete a submission (admin only).
     */
    public function destroy(HackatonSession $session, HackatonSubmission $submission)
    {
        abort_if($submission->hackaton_session_id !== $session->id, 404);

        $submission->delete();

        return back()->with('success', 'Submission berhasil dihapus.');
    }

    /**
     * Approve a pending team member.
     */
    public function approveMember(HackatonSession $session, HackatonSubmission $submission, HackatonSubmissionMember $member)
    {
        abort_if($member->hackaton_submission_id !== $submission->id, 404);
        abort_if($member->approval_status !== 'pending', 422, 'Anggota ini tidak dalam status pending.');

        $member->update([
            'approval_status' => 'approved',
            'responded_at'    => now(),
        ]);

        HackatonStatusLog::logSubmissionStatus(
            $submission->id,
            is_object($submission->status) ? $submission->status->value : $submission->status,
            is_object($submission->status) ? $submission->status->value : $submission->status,
            "Anggota {$member->nama_lengkap} ({$member->getTipeLabel()}) disetujui oleh admin",
            Auth::id(),
            'admin'
        );

        return back()->with('success', "Anggota {$member->nama_lengkap} berhasil disetujui.");
    }

    /**
     * Reject a pending team member.
     */
    public function rejectMember(HackatonSession $session, HackatonSubmission $submission, HackatonSubmissionMember $member)
    {
        abort_if($member->hackaton_submission_id !== $submission->id, 404);
        abort_if($member->approval_status !== 'pending', 422, 'Anggota ini tidak dalam status pending.');

        $member->update([
            'approval_status' => 'rejected',
            'responded_at'    => now(),
        ]);

        HackatonStatusLog::logSubmissionStatus(
            $submission->id,
            is_object($submission->status) ? $submission->status->value : $submission->status,
            is_object($submission->status) ? $submission->status->value : $submission->status,
            "Anggota {$member->nama_lengkap} ({$member->getTipeLabel()}) ditolak oleh admin",
            Auth::id(),
            'admin'
        );

        return back()->with('success', "Anggota {$member->nama_lengkap} berhasil ditolak.");
    }

    /**
     * Admin adds a team member.
     */
    public function storeMember(Request $request, HackatonSession $session, HackatonSubmission $submission)
    {
        abort_if($submission->hackaton_session_id !== $session->id, 404);

        $tipeOptions = implode(',', HackatonSubmissionMember::TIPE_OPTIONS);
        $peranIcOptions = implode(',', HackatonSubmissionMember::PERAN_IC_OPTIONS);

        $validated = $request->validate([
            'tipe_anggota'       => "required|in:{$tipeOptions}",
            'nama_lengkap'       => 'required|string|max:255',
            'nik_nim_nip'        => 'required|string|max:100',
            'institusi_fakultas' => 'nullable|string|max:255',
            'user_id'            => 'nullable|exists:users,id',
            'peran_ic'           => "required|in:{$peranIcOptions}",
            'deskripsi_peran'    => 'required|string|max:1000',
        ]);

        if (!empty($validated['user_id'])) {
            $already = HackatonSubmissionMember::where('user_id', $validated['user_id'])
                ->where('hackaton_submission_id', $submission->id)
                ->exists();
            if ($already) {
                return back()->with('error', 'User ini sudah terdaftar di tim ini.');
            }
        }

        $submission->members()->create([
            'user_id'            => $validated['user_id'] ?? null,
            'peran'              => 'Anggota',
            'peran_ic'           => $validated['peran_ic'],
            'deskripsi_peran'    => $validated['deskripsi_peran'],
            'tipe_anggota'       => $validated['tipe_anggota'],
            'nama_lengkap'       => $validated['nama_lengkap'],
            'nik_nim_nip'        => $validated['nik_nim_nip'] ?? null,
            'institusi_fakultas' => $validated['institusi_fakultas'] ?? null,
            'approval_status'    => 'approved',
            'responded_at'       => now(),
        ]);

        return back()->with('success', 'Anggota berhasil ditambahkan oleh Admin.');
    }

    /**
     * Admin updates a team member.
     */
    public function updateMember(Request $request, HackatonSession $session, HackatonSubmission $submission, HackatonSubmissionMember $member)
    {
        abort_if($member->hackaton_submission_id !== $submission->id, 404);

        $peranIcOptions = implode(',', HackatonSubmissionMember::PERAN_IC_OPTIONS);

        $validated = $request->validate([
            'nama_lengkap'       => 'required|string|max:255',
            'nik_nim_nip'        => 'nullable|string|max:100',
            'institusi_fakultas' => 'nullable|string|max:255',
            'peran_ic'           => "required|in:{$peranIcOptions}",
            'deskripsi_peran'    => 'nullable|string|max:1000',
        ]);

        $member->update($validated);

        return back()->with('success', 'Data anggota berhasil diperbarui.');
    }

    /**
     * Admin deletes a team member.
     */
    public function destroyMember(HackatonSession $session, HackatonSubmission $submission, HackatonSubmissionMember $member)
    {
        abort_if($member->hackaton_submission_id !== $submission->id, 404);
        abort_if($member->peran === 'Ketua', 403, 'Ketua tidak dapat dihapus.');

        $nama = $member->nama_lengkap;
        $member->delete();

        return back()->with('success', "Anggota {$nama} berhasil dihapus.");
    }

    /**
     * Search users for member autocomplete.
     */
    public function searchUsers(Request $request)
    {
        $q = $request->query('q', '');
        $tipe = $request->query('tipe', '');

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $targetRole = HackatonSubmissionMember::TIPE_TO_ROLE[$tipe] ?? null;

        $query = User::with('profile.fakultas', 'profile.prodi')
            ->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            });

        if ($targetRole) {
            $possibleRoles = array_unique(array_filter([$targetRole, strtolower($tipe), 'hackaton_' . strtolower($tipe)]));
            $query->whereIn('role', $possibleRoles);
        }

        $users = $query->limit(10)->get()->map(function ($u) {
            $institusi = null;
            $fakName = $u->profile?->fakultas?->name ?? $u->profile?->fakultas_name;
            $prodiName = $u->profile?->prodi?->name ?? $u->profile?->prodi_name;
            if ($fakName) {
                $institusi = $fakName;
                if ($prodiName) {
                    $institusi .= ' / ' . $prodiName;
                }
            } elseif ($u->profile?->institusi) {
                $institusi = $u->profile->institusi;
            }

            return [
                'id'                 => $u->id,
                'name'               => $u->name,
                'email'              => $u->email,
                'role'               => $u->role,
                'identifier_number'  => $u->profile?->identifier_number,
                'institusi_fakultas' => $institusi,
            ];
        });

        return response()->json($users);
    }
}
