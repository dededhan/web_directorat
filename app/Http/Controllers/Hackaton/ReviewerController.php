<?php

namespace App\Http\Controllers\Hackaton;

use App\Http\Controllers\Controller;
use App\Models\HackatonAdminReview;
use App\Models\HackatonAdminReviewItem;
use App\Models\HackatonStatusLog;
use App\Models\HackatonSubmission;
use App\Models\HackatonSubmissionFieldValue;
use App\Models\HackatonSubmissionReviewer;
use App\Models\HackatonSubstantifReview;
use App\Models\HackatonSubstantifReviewNote;
use App\Models\HackatonSubstantifReviewScore;
use App\Models\HackatonTahap;
use App\Services\HackatonRubricService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReviewerController extends Controller
{
    public function __construct(protected HackatonRubricService $rubricService)
    {
    }

    /**
     * Reviewer dashboard stats (counted per submission + tahap + review_type assignment).
     */
    public function dashboard()
    {
        $userId = Auth::id();

        $assignments = HackatonSubmissionReviewer::with([
            'submission.adminReviews',
            'submission.substantifReviews',
        ])
            ->where('user_id', $userId)
            ->get();

        $assigned = $assignments->count();
        $reviewed = $assignments->filter(function ($assign) use ($userId) {
            if ($assign->review_type === HackatonSubmissionReviewer::TYPE_ADMINISTRATIF) {
                return $assign->submission?->adminReviews
                    ?->first(fn($r) => $r->hackaton_tahap_id === $assign->hackaton_tahap_id && $r->reviewer_id === $userId) !== null;
            }
            return $assign->submission?->substantifReviews
                ?->first(fn($r) => $r->hackaton_tahap_id === $assign->hackaton_tahap_id && $r->reviewer_id === $userId) !== null;
        })->count();

        $pending = max(0, $assigned - $reviewed);

        $adminAssigned = $assignments->where('review_type', HackatonSubmissionReviewer::TYPE_ADMINISTRATIF)->count();
        $substantifAssigned = $assignments->where('review_type', HackatonSubmissionReviewer::TYPE_SUBSTANTIF)->count();

        return view('subdirektorat-inovasi.hackaton.reviewer.dashboard', compact(
            'assigned',
            'reviewed',
            'pending',
            'adminAssigned',
            'substantifAssigned'
        ));
    }

    /**
     * List assigned submissions with per-Tahap stage badges and status.
     */
    public function index()
    {
        $userId = Auth::id();

        $submissions = HackatonSubmission::whereHas('reviewerAssignments', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        })
            ->with([
                'session',
                'user',
                'identitas',
                'submissionTahap.tahap',
                'reviewerAssignments' => fn($q) => $q->where('user_id', $userId)->with('tahap'),
                'adminReviews'        => fn($q) => $q->where('reviewer_id', $userId),
                'substantifReviews'   => fn($q) => $q->where('reviewer_id', $userId),
            ])
            ->latest()
            ->paginate(15);

        return view('subdirektorat-inovasi.hackaton.reviewer.assignments.index', compact('submissions'));
    }

    /**
     * Show submission detail + evaluation form scoped to the reviewer's assigned HackatonTahap.
     */
    public function show(Request $request, HackatonSubmission $submission)
    {
        $userId = Auth::id();
        $isAdmin = Auth::user()->role === 'admin_hackaton';

        $submission->load([
            'session.tahap.adminChecklistItems',
            'session.tahap.substantifKriterias.items',
            'user',
            'identitas',
            'submissionTahap.tahap.fields',
            'submissionTahap.tahap.sections.fields',
            'submissionTahap.tahap.unsectionedFields',
            'members.user',
            'adminReviews.items',
            'substantifReviews.scores',
            'substantifReviews.notes',
            'statusLogs.tahap',
            'statusLogs.causer',
        ]);

        $myAllAssignments = $submission->reviewerAssignments()
            ->where('user_id', $userId)
            ->get();

        abort_unless(
            $myAllAssignments->isNotEmpty() || $isAdmin,
            403,
            'Anda tidak ditugaskan untuk proposal ini.'
        );

        // Determine which HackatonTahap(s) this reviewer is allowed to evaluate
        if ($isAdmin) {
            $assignedTahapList = $submission->session->tahap;
        } else {
            $assignedTahapIds = $myAllAssignments->pluck('hackaton_tahap_id')->filter()->unique()->values();
            $assignedTahapList = $submission->session->tahap
                ->whereIn('id', $assignedTahapIds)
                ->values();
        }

        abort_if($assignedTahapList->isEmpty(), 403, 'Belum ada tahap yang ditugaskan untuk Anda pada proposal ini.');

        // Pick active HackatonTahap from query, flash session, or first assigned tahap
        $requestedTahapId = $request->filled('tahap_id')
            ? (int) $request->tahap_id
            : (session('active_tahap_id') ? (int) session('active_tahap_id') : null);

        $activeTahap = $requestedTahapId
            ? ($assignedTahapList->firstWhere('id', $requestedTahapId) ?? $assignedTahapList->first())
            : $assignedTahapList->first();

        // Assignments specifically for $activeTahap (NOT shared with other Tahap!)
        $tahapAssignments = $myAllAssignments
            ->where('hackaton_tahap_id', $activeTahap->id)
            ->keyBy('review_type');

        $adminAssignment = $tahapAssignments->get(HackatonSubmissionReviewer::TYPE_ADMINISTRATIF);
        $substantifAssignment = $tahapAssignments->get(HackatonSubmissionReviewer::TYPE_SUBSTANTIF);

        $canReviewAdmin = $adminAssignment !== null || $isAdmin;
        $canReviewSubstantif = $substantifAssignment !== null || $isAdmin;

        $submittedTahap = $submission->submissionTahap
            ->sortBy(fn($st) => $st->tahap->tahap_ke ?? 0);

        foreach ($submittedTahap as $st) {
            $st->loadedFieldValues = HackatonSubmissionFieldValue::where('hackaton_submission_id', $submission->id)
                ->where('hackaton_tahap_id', $st->hackaton_tahap_id)
                ->get()
                ->keyBy('hackaton_tahap_field_id');
        }

        $checklistItems = $activeTahap->adminChecklistItems;
        $kriterias = $activeTahap->substantifKriterias;

        $adminReview = $submission->adminReviews->first(
            fn($r) => $r->hackaton_tahap_id === $activeTahap->id && $r->reviewer_id === $userId
        );
        $adminReviewItemsMap = $adminReview
            ? $adminReview->items->keyBy('hackaton_admin_checklist_item_id')
            : collect();

        $substantifReview = $submission->substantifReviews->first(
            fn($r) => $r->hackaton_tahap_id === $activeTahap->id && $r->reviewer_id === $userId
        );
        $substantifScoresMap = $substantifReview
            ? $substantifReview->scores->pluck('nilai', 'hackaton_substantif_item_id')->all()
            : [];
        $substantifNotesMap = $substantifReview
            ? $substantifReview->notes->pluck('catatan', 'hackaton_substantif_kriteria_id')->all()
            : [];

        $substantifSummary = $this->rubricService->calculateSubstantifSummary($kriterias, $substantifScoresMap);

        return view('subdirektorat-inovasi.hackaton.reviewer.assignments.show', compact(
            'submission',
            'submittedTahap',
            'assignedTahapList',
            'activeTahap',
            'canReviewAdmin',
            'canReviewSubstantif',
            'adminAssignment',
            'substantifAssignment',
            'checklistItems',
            'kriterias',
            'adminReview',
            'adminReviewItemsMap',
            'substantifReview',
            'substantifScoresMap',
            'substantifNotesMap',
            'substantifSummary'
        ));
    }

    /**
     * Store or update Review Administratif for a SPECIFIC HackatonTahap.
     */
    public function storeAdministratif(Request $request, HackatonSubmission $submission, HackatonTahap $tahap)
    {
        abort_if($tahap->hackaton_session_id !== $submission->hackaton_session_id, 404);

        $userId = Auth::id();
        $isAdmin = Auth::user()->role === 'admin_hackaton';

        $isAssigned = $submission->reviewerAssignments()
            ->where('user_id', $userId)
            ->where('hackaton_tahap_id', $tahap->id)
            ->where('review_type', HackatonSubmissionReviewer::TYPE_ADMINISTRATIF)
            ->exists();

        abort_unless($isAssigned || $isAdmin, 403, "Anda tidak ditugaskan untuk Review Administratif Tahap {$tahap->tahap_ke} proposal ini.");

        $checklistItems = $tahap->adminChecklistItems()->get();
        if ($checklistItems->isEmpty()) {
            return back()->with('error', "Admin belum mengonfigurasi item Review Administratif untuk Tahap {$tahap->tahap_ke}.");
        }

        $validated = $request->validate([
            'items'           => 'nullable|array',
            'items.*.is_ada'  => 'nullable|boolean',
            'items.*.catatan' => 'nullable|string|max:1000',
            'catatan_umum'    => 'nullable|string|max:3000',
        ]);

        $inputItems = $validated['items'] ?? [];
        $totalItems = $checklistItems->count();
        $terpenuhiCount = 0;
        $wajibTotal = 0;
        $wajibTerpenuhi = 0;

        foreach ($checklistItems as $cItem) {
            $isAda = !empty($inputItems[$cItem->id]['is_ada']);
            if ($isAda) {
                $terpenuhiCount++;
            }
            if ($cItem->isWajib()) {
                $wajibTotal++;
                if ($isAda) {
                    $wajibTerpenuhi++;
                }
            }
        }

        $persentase = $totalItems > 0 ? round(($terpenuhiCount / $totalItems) * 100, 2) : 0.0;

        DB::transaction(function () use (
            $submission,
            $tahap,
            $userId,
            $checklistItems,
            $inputItems,
            $totalItems,
            $terpenuhiCount,
            $persentase,
            $wajibTotal,
            $wajibTerpenuhi,
            $validated
        ) {
            $review = HackatonAdminReview::updateOrCreate(
                [
                    'hackaton_submission_id' => $submission->id,
                    'hackaton_tahap_id'      => $tahap->id,
                    'reviewer_id'            => $userId,
                ],
                [
                    'total_items'     => $totalItems,
                    'terpenuhi_count' => $terpenuhiCount,
                    'persentase'      => $persentase,
                    'wajib_total'     => $wajibTotal,
                    'wajib_terpenuhi' => $wajibTerpenuhi,
                    'catatan_umum'    => $validated['catatan_umum'] ?? null,
                ]
            );

            foreach ($checklistItems as $cItem) {
                $isAda = !empty($inputItems[$cItem->id]['is_ada']);
                $catatan = isset($inputItems[$cItem->id]['catatan']) ? trim((string) $inputItems[$cItem->id]['catatan']) : null;

                HackatonAdminReviewItem::updateOrCreate(
                    [
                        'hackaton_admin_review_id'         => $review->id,
                        'hackaton_admin_checklist_item_id' => $cItem->id,
                    ],
                    [
                        'is_ada'  => $isAda,
                        'catatan' => $catatan !== '' ? $catatan : null,
                    ]
                );
            }
        });

        return redirect()
            ->route('hackaton.reviewer.assignments.show', [$submission, 'tahap_id' => $tahap->id])
            ->with('success', "Review Administratif Tahap {$tahap->tahap_ke} tersimpan: {$terpenuhiCount} / {$totalItems} ({$persentase}%).")
            ->with('active_review_tab', 'administratif')
            ->with('active_tahap_id', $tahap->id);
    }

    /**
     * Respond to Bebas Konflik Kepentingan declaration for a SPECIFIC HackatonTahap.
     */
    public function respondConflict(Request $request, HackatonSubmission $submission, HackatonTahap $tahap)
    {
        abort_if($tahap->hackaton_session_id !== $submission->hackaton_session_id, 404);

        $userId = Auth::id();

        $assignment = $submission->reviewerAssignments()
            ->where('user_id', $userId)
            ->where('hackaton_tahap_id', $tahap->id)
            ->where('review_type', HackatonSubmissionReviewer::TYPE_SUBSTANTIF)
            ->first();

        abort_unless($assignment !== null, 403, "Anda tidak ditugaskan untuk Penilaian Substantif Tahap {$tahap->tahap_ke} proposal ini.");

        $validated = $request->validate([
            'bebas_konflik'  => 'required|boolean',
            'konflik_alasan' => 'required_if:bebas_konflik,0|nullable|string|max:1000',
        ]);

        $bebasKonflik = (bool) $validated['bebas_konflik'];

        $assignment->update([
            'bebas_konflik'        => $bebasKonflik,
            'konflik_alasan'       => $bebasKonflik ? null : trim((string) $validated['konflik_alasan']),
            'konflik_responded_at' => now(),
        ]);

        if (!$bebasKonflik) {
            HackatonStatusLog::logSubmissionStatus(
                $submission->id,
                is_object($submission->status) ? $submission->status->value : $submission->status,
                is_object($submission->status) ? $submission->status->value : $submission->status,
                "Reviewer Substantif Tahap {$tahap->tahap_ke} (" . Auth::user()->name . ') menolak penugasan karena konflik kepentingan: ' . $assignment->konflik_alasan,
                $userId,
                'reviewer'
            );

            return redirect()
                ->route('hackaton.reviewer.assignments.show', [$submission, 'tahap_id' => $tahap->id])
                ->with('success', "Pernyataan konflik kepentingan Tahap {$tahap->tahap_ke} berhasil dicatat. Admin akan menugaskan reviewer pengganti.")
                ->with('active_review_tab', 'substantif')
                ->with('active_tahap_id', $tahap->id);
        }

        return redirect()
            ->route('hackaton.reviewer.assignments.show', [$submission, 'tahap_id' => $tahap->id])
            ->with('success', "Pernyataan bebas konflik kepentingan Tahap {$tahap->tahap_ke} dikonfirmasi. Silakan lanjutkan penilaian.")
            ->with('active_review_tab', 'substantif')
            ->with('active_tahap_id', $tahap->id);
    }

    /**
     * Store or update Penilaian Substantif (K1-K5, Nilai 1-4) for a SPECIFIC HackatonTahap.
     */
    public function storeSubstantif(Request $request, HackatonSubmission $submission, HackatonTahap $tahap)
    {
        abort_if($tahap->hackaton_session_id !== $submission->hackaton_session_id, 404);

        $userId = Auth::id();
        $isAdmin = Auth::user()->role === 'admin_hackaton';

        $assignment = $submission->reviewerAssignments()
            ->where('user_id', $userId)
            ->where('hackaton_tahap_id', $tahap->id)
            ->where('review_type', HackatonSubmissionReviewer::TYPE_SUBSTANTIF)
            ->first();

        abort_unless($assignment !== null || $isAdmin, 403, "Anda tidak ditugaskan untuk Penilaian Substantif Tahap {$tahap->tahap_ke} proposal ini.");

        if ($assignment && $assignment->hasConflict()) {
            return back()->with('error', 'Penugasan ini telah ditolak karena konflik kepentingan.');
        }

        $kriterias = $tahap->substantifKriterias()->with('items')->get();
        $allItems = $kriterias->flatMap->items;

        if ($allItems->isEmpty()) {
            return back()->with('error', "Admin belum mengonfigurasi rubrik Penilaian Substantif untuk Tahap {$tahap->tahap_ke}.");
        }

        $rules = [
            'scores'        => 'required|array',
            'notes'         => 'nullable|array',
            'notes.*'       => 'nullable|string|max:3000',
            'catatan_akhir' => 'nullable|string|max:5000',
        ];
        foreach ($allItems as $item) {
            $rules["scores.{$item->id}"] = 'required|integer|min:1|max:4';
        }

        $validated = $request->validate($rules, [
            'scores.*.required' => 'Seluruh butir penilaian (1–4) wajib diisi sebelum menyimpan.',
        ]);

        $scoresByItemId = [];
        foreach ($allItems as $item) {
            $scoresByItemId[$item->id] = (int) $validated['scores'][$item->id];
        }

        $summary = $this->rubricService->calculateSubstantifSummary($kriterias, $scoresByItemId);

        DB::transaction(function () use (
            $submission,
            $tahap,
            $userId,
            $assignment,
            $kriterias,
            $scoresByItemId,
            $validated,
            $summary
        ) {
            if ($assignment && $assignment->bebas_konflik === null) {
                $assignment->update([
                    'bebas_konflik'        => true,
                    'konflik_responded_at' => now(),
                ]);
            }

            $review = HackatonSubstantifReview::updateOrCreate(
                [
                    'hackaton_submission_id' => $submission->id,
                    'hackaton_tahap_id'      => $tahap->id,
                    'reviewer_id'            => $userId,
                ],
                [
                    'total_nilai'       => $summary['total_nilai'],
                    'rata_rata_skala_4' => $summary['rata_rata_skala_4'],
                    'catatan_akhir'     => filled($validated['catatan_akhir'] ?? null) ? trim($validated['catatan_akhir']) : null,
                ]
            );

            foreach ($scoresByItemId as $itemId => $nilai) {
                HackatonSubstantifReviewScore::updateOrCreate(
                    [
                        'hackaton_substantif_review_id' => $review->id,
                        'hackaton_substantif_item_id'   => $itemId,
                    ],
                    [
                        'nilai' => $nilai,
                    ]
                );
            }

            $notesInput = $validated['notes'] ?? [];
            foreach ($kriterias as $kriteria) {
                $noteText = isset($notesInput[$kriteria->id]) ? trim((string) $notesInput[$kriteria->id]) : null;
                HackatonSubstantifReviewNote::updateOrCreate(
                    [
                        'hackaton_substantif_review_id'   => $review->id,
                        'hackaton_substantif_kriteria_id' => $kriteria->id,
                    ],
                    [
                        'catatan' => $noteText !== '' ? $noteText : null,
                    ]
                );
            }
        });

        return redirect()
            ->route('hackaton.reviewer.assignments.show', [$submission, 'tahap_id' => $tahap->id])
            ->with('success', "Penilaian Substantif Tahap {$tahap->tahap_ke} berhasil disimpan. Nilai Proposal: " . number_format($summary['total_nilai'], 2) . ' / 100.')
            ->with('active_review_tab', 'substantif')
            ->with('active_tahap_id', $tahap->id);
    }
}
