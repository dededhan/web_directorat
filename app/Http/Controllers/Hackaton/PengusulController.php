<?php

namespace App\Http\Controllers\Hackaton;

use App\Http\Controllers\Controller;
use App\Models\HackatonSession;
use App\Models\HackatonSubmission;
use App\Models\HackatonSubmissionIdentitas;
use App\Models\HackatonSubmissionMember;
use App\Models\HackatonSubmissionTahap;
use App\Models\HackatonSubmissionFieldValue;
use App\Models\HackatonTahapField;
use App\Models\HackatonStatusLog;
use App\Models\HackatonProgressLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PengusulController extends Controller
{
    /**
     * Active sessions list for pengusul (dosen & tendik).
     */
    public function sessions()
    {
        $sessions = HackatonSession::where('status', 'active')
            ->with('tahap')
            ->withCount('submissions')
            ->latest()
            ->paginate(12);

        return view('subdirektorat-inovasi.hackaton.pengusul.sessions.index', compact('sessions'));
    }

    /**
     * Show session detail with 3 Tahap overview.
     */
    public function showSession(HackatonSession $session)
    {
        abort_if($session->status !== 'active', 404);

        $session->load('tahap.fields');

        $submissions = HackatonSubmission::where('hackaton_session_id', $session->id)
            ->where('user_id', Auth::id())
            ->get();

        $submissionDFarm = $submissions->first(fn($s) => $s->kategori === 'd-farm' || str_contains($s->tema ?? '', 'D-FARM'));
        $submissionDTech = $submissions->first(fn($s) => in_array($s->kategori, ['d-tech', 'd-marc']) || str_contains($s->tema ?? '', 'D-MARC') || str_contains($s->tema ?? '', 'D-TECH'));
        $submissionDMarc = $submissionDTech;

        $existingSubmission = $submissions->first();

        return view('subdirektorat-inovasi.hackaton.pengusul.sessions.show', compact('session', 'submissions', 'submissionDFarm', 'submissionDTech', 'submissionDMarc', 'existingSubmission'));
    }

    /**
     * List user's own submissions across all sessions.
     */
    public function mySubmissions()
    {
        $submissions = HackatonSubmission::where('user_id', Auth::id())
            ->with(['session', 'submissionTahap.tahap', 'reviewers', 'members'])
            ->latest()
            ->paginate(10);

        return view('subdirektorat-inovasi.hackaton.pengusul.submissions.index', compact('submissions'));
    }

    /**
     * Store new submission + auto-create 3 submission_tahap rows.
     */
    public function store(Request $request, HackatonSession $session)
    {
        abort_if($session->status !== 'active', 404);

        $request->validate([
            'tema'     => 'required|string|max:255',
            'kategori' => 'nullable|string|in:d-farm,d-tech,d-marc',
        ], [
            'tema.required' => 'Silakan pilih tema inovasi terlebih dahulu sebelum mendaftarkan proposal.',
        ]);

        $kategoriInput = $request->kategori;
        $isDFarm = ($kategoriInput === 'd-farm') || str_contains($request->tema, 'D-FARM');
        $kategori = $isDFarm ? 'd-farm' : 'd-tech';
        $kategoriLabel = $isDFarm ? 'D-FARM' : 'D-MARC';

        $existing = HackatonSubmission::where('hackaton_session_id', $session->id)
            ->where('user_id', Auth::id())
            ->where(function ($q) use ($isDFarm) {
                if ($isDFarm) {
                    $q->where('kategori', 'd-farm')
                      ->orWhere('tema', 'like', '%D-FARM%');
                } else {
                    $q->whereIn('kategori', ['d-tech', 'd-marc'])
                      ->orWhere('tema', 'like', '%D-MARC%')
                      ->orWhere('tema', 'like', '%D-TECH%');
                }
            })
            ->first();

        if ($existing) {
            return redirect()
                ->route('hackaton.submissions.show', $existing)
                ->with('error', "Anda sudah memiliki proposal untuk kategori {$kategoriLabel} pada sesi ini.");
        }

        $submission = DB::transaction(function () use ($session, $request, $kategori, $kategoriLabel) {
            $submission = HackatonSubmission::create([
                'hackaton_session_id' => $session->id,
                'user_id'             => Auth::id(),
                'kategori'            => $kategori,
                'tema'                => $request->tema,
                'status'              => 'draft',
            ]);

            foreach ($session->tahap as $tahap) {
                HackatonSubmissionTahap::create([
                    'hackaton_submission_id' => $submission->id,
                    'hackaton_tahap_id'      => $tahap->id,
                    'status'                 => 'belum_diisi',
                    'admin_status'           => 'menunggu',
                ]);
            }

            $user = Auth::user();
            $user->load('profile.fakultas', 'profile.prodi');

            $institusi = null;
            $fakultasName = $user->profile?->fakultas?->name ?? $user->profile?->fakultas_name;
            $prodiName = $user->profile?->prodi?->name ?? $user->profile?->prodi_name;
            if ($fakultasName) {
                $institusi = $fakultasName;
                if ($prodiName) {
                    $institusi .= ' / ' . $prodiName;
                }
            } elseif ($user->profile?->institusi) {
                $institusi = $user->profile->institusi;
            }

            $tipe = str_replace('hackaton_', '', $user->role);
            if (!in_array($tipe, HackatonSubmissionMember::TIPE_OPTIONS)) {
                $tipe = 'dosen';
            }

            $defaultPeranIc = $request->input('peran_ic', 'Hacker');
            if (!in_array($defaultPeranIc, HackatonSubmissionMember::PERAN_IC_OPTIONS)) {
                $defaultPeranIc = 'Hacker';
            }

            $submission->members()->create([
                'user_id'            => $user->id,
                'peran'              => 'Ketua',
                'peran_ic'           => $defaultPeranIc,
                'tipe_anggota'       => $tipe,
                'nama_lengkap'       => $user->name,
                'nik_nim_nip'        => $user->profile?->identifier_number,
                'institusi_fakultas' => $institusi,
                'approval_status'    => 'not_required',
            ]);

            HackatonStatusLog::logSubmissionStatus(
                $submission->id,
                null,
                'draft',
                "Proposal Hackaton ({$kategoriLabel}) baru dibuat",
                Auth::id()
            );

            return $submission;
        });

        return redirect()
            ->route('hackaton.submissions.show', $submission)
            ->with('success', "Proposal Hackaton ({$kategoriLabel}) berhasil dibuat! Silakan lengkapi Identitas Tim dan Tahap 1.");
    }


    /**
     * Show submission detail with 3-Tahap progress tracker.
     */
    public function showSubmission(HackatonSubmission $submission)
    {
        $user = Auth::user();
        $isOwner = $submission->user_id === $user->id;
        $isMember = $submission->members()->where('user_id', $user->id)->exists();
        $isAdmin = in_array($user->role ?? '', ['admin_hackaton', 'superadmin']) || ($user->hasRole('admin_hackaton') ?? false);
        $isReviewer = $submission->reviewers()->where('users.id', $user->id)->exists();

        abort_unless($isOwner || $isMember || $isAdmin || $isReviewer, 403, 'Anda tidak memiliki akses ke proposal ini.');

        $submission->load([
            'session',
            'submissionTahap.tahap.fields',
            'members.user.profile.fakultas',
            'members.user.profile.prodi',
            'identitas',
            'user.profile.fakultas',
            'user.profile.prodi',
            'reviewers',
            'reviews.reviewer',
            'reviews.tahap',
            'substantifReviews' => fn($q) => $q->orderBy('id'),
            'statusLogs.tahap',
            'statusLogs.causer',
        ]);

        $fieldValuesByTahap = HackatonSubmissionFieldValue::where('hackaton_submission_id', $submission->id)
            ->get()
            ->groupBy('hackaton_tahap_id');

        $isFilledFieldValue = static function ($value): bool {
            if ($value === null) {
                return false;
            }

            $value = is_string($value) ? trim($value) : $value;

            return $value !== '' && $value !== '[]' && $value !== '{}';
        };

        foreach ($submission->submissionTahap as $submissionTahap) {
            $totalFields = $submissionTahap->tahap?->fields->count() ?? 0;
            $filledFields = ($fieldValuesByTahap->get($submissionTahap->hackaton_tahap_id) ?? collect())
                ->filter(fn ($fieldValue) => $isFilledFieldValue($fieldValue->value))
                ->count();

            $submissionTahap->setAttribute('total_fields_count', $totalFields);
            $submissionTahap->setAttribute('filled_fields_count', $filledFields);
            $submissionTahap->setAttribute(
                'fields_completion_percentage',
                $totalFields > 0 ? (int) round(($filledFields / $totalFields) * 100) : 0
            );
        }

        $totalTahap = $submission->submissionTahap->count();
        $completedTahap = $submission->submissionTahap->filter(
            fn ($submissionTahap) => $submissionTahap->submitted_at
                || in_array($submissionTahap->admin_status, ['disetujui', 'selesai'])
        )->count();
        $tahapCompletionPercentage = $totalTahap > 0
            ? (int) round(($completedTahap / $totalTahap) * 100)
            : 0;

        $hasReviewer = $submission->reviewers->isNotEmpty();

        $ketuaMember = $submission->members->firstWhere('peran', 'Ketua');
        $anggotaMembers = $submission->members->where('peran', '!=', 'Ketua')->values();

        $defaultKetuaNama = $ketuaMember?->nama_lengkap ?? $submission->user?->name ?? '';
        $defaultKetuaNik = $ketuaMember?->nik_nim_nip ?? $submission->user?->profile?->identifier_number ?? '';

        $defaultKetuaInstansi = $ketuaMember?->institusi_fakultas;
        if (empty($defaultKetuaInstansi) && $submission->user?->profile) {
            $prodi = $submission->user->profile->prodi?->name ?? $submission->user->profile->prodi_name;
            $fakultas = $submission->user->profile->fakultas?->name ?? $submission->user->profile->fakultas_name;
            $parts = array_filter([$prodi, $fakultas, 'Universitas Negeri Jakarta']);
            $defaultKetuaInstansi = implode(' / ', $parts);
        }
        if (empty($defaultKetuaInstansi)) {
            $defaultKetuaInstansi = 'Universitas Negeri Jakarta';
        }

        $defaultKetuaPekerjaan = $ketuaMember ? ($ketuaMember->getTipeLabel() . ' UNJ') : 'Dosen UNJ';
        $defaultKetuaNoHp = $submission->user?->profile?->no_hp ?? '';
        $defaultKetuaEmail = $submission->user?->email ?? '';

        $defaultAnggotaList = [];
        foreach ($anggotaMembers as $m) {
            $roleLabel = $m->getTipeLabel() ?? 'Anggota Tim';
            $inst = $m->institusi_fakultas ? ' / ' . $m->institusi_fakultas : ' / Dosen UNJ';
            $defaultAnggotaList[] = $m->nama_lengkap . $inst;
        }

        $lembarPengesahanInitial = [
            'judul_inovasi' => $submission->identitas?->nama_produk ?? ('Proposal: ' . ($submission->session?->nama_sesi ?? 'Inovasi')),
            'kategori_focus_challenge' => $submission->tema_label ?? $submission->tema ?? ($submission->session?->nama_sesi ?? 'DeepTech Challenge'),
            'ketua_nama' => $defaultKetuaNama,
            'ketua_nik_nim_nip' => $defaultKetuaNik,
            'ketua_instansi' => $defaultKetuaInstansi,
            'ketua_pekerjaan' => $defaultKetuaPekerjaan,
            'ketua_no_hp' => $defaultKetuaNoHp,
            'ketua_email' => $defaultKetuaEmail,
            'anggota_tim' => !empty($defaultAnggotaList) ? $defaultAnggotaList : [''],
            'tanggal_tempat' => 'Jakarta, ' . \Carbon\Carbon::now()->translatedFormat('d F Y'),
            'mengetahui_jabatan' => 'Dekan / Pimpinan Instansi',
            'mengetahui_nama' => '',
            'mengetahui_nip' => '',
            'ketua_ttd_nama' => $defaultKetuaNama,
            'ketua_ttd_nip' => $defaultKetuaNik,
        ];

        $substantifNotesByTahap = $submission->substantifReviews
            ->filter(fn($rev) => filled($rev->catatan_akhir))
            ->groupBy('hackaton_tahap_id')
            ->map(function ($reviews) {
                return $reviews->values()->map(function ($rev, $idx) {
                    return [
                        'label'         => 'Reviewer ' . ($idx + 1),
                        'catatan_akhir' => trim((string) $rev->catatan_akhir),
                        'updated_at'    => $rev->updated_at?->format('d M Y, H:i'),
                    ];
                })->all();
            })
            ->all();

        return view('subdirektorat-inovasi.hackaton.pengusul.submissions.show', compact(
            'submission',
            'hasReviewer',
            'lembarPengesahanInitial',
            'completedTahap',
            'totalTahap',
            'tahapCompletionPercentage',
            'substantifNotesByTahap'
        ));
    }

    /**
     * Download an admin-provided stage template using its configured display name.
     */
    public function downloadTemplate(HackatonTahapField $field)
    {
        abort_unless($field->template_file, 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($field->template_file), 404);

        $downloadName = $field->template_file_name ?: basename($field->template_file);
        $extension = pathinfo($field->template_file, PATHINFO_EXTENSION);

        if ($extension && !Str::endsWith(strtolower($downloadName), '.' . strtolower($extension))) {
            $downloadName .= '.' . $extension;
        }

        $downloadName = preg_replace('/[^\pL\pN\s._-]+/u', '', $downloadName) ?: basename($field->template_file);

        return response()->download($disk->path($field->template_file), $downloadName);
    }

    /**
     * Display the progress logbook for the submission owner.
     */
    public function progressLogs(HackatonSubmission $submission)
    {
        $this->ensureProgressLogOwner($submission);

        $submission->load(['session', 'identitas', 'progressLogs.user', 'progressLogs.tahap']);

        return view('subdirektorat-inovasi.hackaton.pengusul.progress-logs.index', compact('submission'));
    }

    /**
     * Store a progress log. The percentage cannot decrease from the
     * highest percentage already recorded for the submission.
     */
    public function storeProgressLog(Request $request, HackatonSubmission $submission)
    {
        $this->ensureProgressLogOwner($submission);

        $highestProgress = (int) ($submission->progressLogs()->max('capaian_persen') ?? 0);
        $validated = $request->validate([
            'nama_kegiatan'     => 'required|string|max:255',
            'tanggal'           => 'required|date',
            'capaian_persen'    => ['required', 'integer', 'min:' . max(1, $highestProgress), 'max:100'],
            'hackaton_tahap_id' => 'nullable|exists:hackaton_tahap,id',
        ], [
            'capaian_persen.min' => "Capaian tidak boleh lebih rendah dari {$highestProgress}% sebelumnya.",
        ]);

        $this->ensureTahapBelongsToSubmission($submission, $validated['hackaton_tahap_id'] ?? null);

        $submission->progressLogs()->create([
            ...$validated,
            'user_id' => Auth::id(),
        ]);

        return redirect()
            ->route('hackaton.submissions.progress_logs.index', $submission)
            ->with('success', 'Progress log berhasil ditambahkan.');
    }

    /**
     * Display the edit form for a progress log.
     */
    public function editProgressLog(HackatonSubmission $submission, HackatonProgressLog $progressLog)
    {
        $this->ensureProgressLogOwner($submission);
        $this->ensureProgressLogBelongsToSubmission($submission, $progressLog);

        $submission->load(['session', 'identitas']);

        return view('subdirektorat-inovasi.hackaton.pengusul.progress-logs.edit', compact('submission', 'progressLog'));
    }

    /**
     * Update a progress log without allowing its percentage to decrease.
     */
    public function updateProgressLog(Request $request, HackatonSubmission $submission, HackatonProgressLog $progressLog)
    {
        $this->ensureProgressLogOwner($submission);
        $this->ensureProgressLogBelongsToSubmission($submission, $progressLog);

        $highestOtherProgress = (int) ($submission->progressLogs()
            ->where('id', '!=', $progressLog->id)
            ->max('capaian_persen') ?? 0);
        $minimumProgress = max((int) $progressLog->capaian_persen, $highestOtherProgress, 1);

        $validated = $request->validate([
            'nama_kegiatan'     => 'required|string|max:255',
            'tanggal'           => 'required|date',
            'capaian_persen'    => ['required', 'integer', 'min:' . $minimumProgress, 'max:100'],
            'hackaton_tahap_id' => 'nullable|exists:hackaton_tahap,id',
        ], [
            'capaian_persen.min' => "Capaian tidak boleh lebih rendah dari {$minimumProgress}% yang sudah tercatat.",
        ]);

        $this->ensureTahapBelongsToSubmission($submission, $validated['hackaton_tahap_id'] ?? null);

        $progressLog->update($validated);

        return redirect()
            ->route('hackaton.submissions.progress_logs.index', $submission)
            ->with('success', 'Progress log berhasil diperbarui.');
    }

    /**
     * Delete a progress log owned by the current user.
     */
    public function destroyProgressLog(HackatonSubmission $submission, HackatonProgressLog $progressLog)
    {
        $this->ensureProgressLogOwner($submission);
        $this->ensureProgressLogBelongsToSubmission($submission, $progressLog);

        $progressLog->delete();

        return redirect()
            ->route('hackaton.submissions.progress_logs.index', $submission)
            ->with('success', 'Progress log berhasil dihapus.');
    }

    private function ensureProgressLogOwner(HackatonSubmission $submission): void
    {
        $this->authorizeEdit($submission);
    }

    private function ensureProgressLogBelongsToSubmission(HackatonSubmission $submission, HackatonProgressLog $progressLog): void
    {
        abort_if($progressLog->hackaton_submission_id !== $submission->id, 404);
    }

    private function ensureTahapBelongsToSubmission(HackatonSubmission $submission, ?int $tahapId): void
    {
        if ($tahapId === null) {
            return;
        }

        abort_unless(
            $submission->session()
                ->whereHas('tahap', fn ($query) => $query->whereKey($tahapId))
                ->exists(),
            422,
            'Tahap tidak sesuai dengan sesi proposal ini.'
        );
    }

    /**
     * Show dedicated Lembar Pengesahan page.
     */
    public function showLembarPengesahan(HackatonSubmission $submission)
    {
        $user = Auth::user();
        $isOwner = $submission->user_id === $user->id;
        $isMember = $submission->members()->where('user_id', $user->id)->exists();
        $isAdmin = in_array($user->role ?? '', ['admin_hackaton', 'superadmin']) || ($user->hasRole('admin_hackaton') ?? false);
        $isReviewer = $submission->reviewers()->where('users.id', $user->id)->exists();

        abort_unless($isOwner || $isMember || $isAdmin || $isReviewer, 403, 'Anda tidak memiliki akses ke proposal ini.');

        $submission->load([
            'session',
            'members.user.profile.fakultas',
            'members.user.profile.prodi',
            'identitas',
            'user.profile.fakultas',
            'user.profile.prodi',
        ]);

        $ketuaMember = $submission->members->firstWhere('peran', 'Ketua');
        $anggotaMembers = $submission->members->where('peran', '!=', 'Ketua')->values();

        $defaultKetuaNama = $ketuaMember?->nama_lengkap ?? $submission->user?->name ?? '';
        $defaultKetuaNik = $ketuaMember?->nik_nim_nip ?? $submission->user?->profile?->identifier_number ?? '';

        $defaultKetuaInstansi = $ketuaMember?->institusi_fakultas;
        if (empty($defaultKetuaInstansi) && $submission->user?->profile) {
            $prodi = $submission->user->profile->prodi?->name ?? $submission->user->profile->prodi_name;
            $fakultas = $submission->user->profile->fakultas?->name ?? $submission->user->profile->fakultas_name;
            $parts = array_filter([$prodi, $fakultas, 'Universitas Negeri Jakarta']);
            $defaultKetuaInstansi = implode(' / ', $parts);
        }
        if (empty($defaultKetuaInstansi)) {
            $defaultKetuaInstansi = 'Universitas Negeri Jakarta';
        }

        $defaultKetuaPekerjaan = $ketuaMember ? ($ketuaMember->getTipeLabel() . ' UNJ') : 'Dosen UNJ';
        $defaultKetuaNoHp = $submission->user?->profile?->no_hp ?? '';
        $defaultKetuaEmail = $submission->user?->email ?? '';

        $defaultAnggotaList = [];
        foreach ($anggotaMembers as $m) {
            $roleLabel = $m->getTipeLabel() ?? 'Anggota Tim';
            $inst = $m->institusi_fakultas ? ' / ' . $m->institusi_fakultas : ' / Dosen UNJ';
            $defaultAnggotaList[] = $m->nama_lengkap . $inst;
        }

        $lembarInitial = [
            'judul_inovasi' => $submission->identitas?->nama_produk ?? ('Proposal: ' . ($submission->session?->nama_sesi ?? 'Inovasi')),
            'kategori_focus_challenge' => $submission->tema_label ?? $submission->tema ?? ($submission->session?->nama_sesi ?? 'DeepTech Challenge'),
            'ketua_nama' => $defaultKetuaNama,
            'ketua_nik_nim_nip' => $defaultKetuaNik,
            'ketua_instansi' => $defaultKetuaInstansi,
            'ketua_pekerjaan' => $defaultKetuaPekerjaan,
            'ketua_no_hp' => $defaultKetuaNoHp,
            'ketua_email' => $defaultKetuaEmail,
            'anggota_tim' => !empty($defaultAnggotaList) ? $defaultAnggotaList : [''],
            'tanggal_tempat' => 'Jakarta, ' . \Carbon\Carbon::now()->translatedFormat('d F Y'),
            'mengetahui_jabatan' => 'Dekan / Pimpinan Instansi',
            'mengetahui_nama' => '',
            'mengetahui_nip' => '',
            'ketua_ttd_nama' => $defaultKetuaNama,
            'ketua_ttd_nip' => $defaultKetuaNik,
        ];

        return view('subdirektorat-inovasi.hackaton.pengusul.submissions.lembar_pengesahan', compact('submission', 'lembarInitial'));
    }

    /**
     * Generate Lembar Pengesahan as PDF.
     */
    public function generateLembarPengesahanPdf(Request $request, HackatonSubmission $submission)
    {
        $user = Auth::user();
        $isOwner = $submission->user_id === $user->id;
        $isMember = $submission->members()->where('user_id', $user->id)->exists();
        $isAdmin = in_array($user->role ?? '', ['admin_hackaton', 'superadmin']) || ($user->hasRole('admin_hackaton') ?? false);
        $isReviewer = $submission->reviewers()->where('users.id', $user->id)->exists();

        abort_unless($isOwner || $isMember || $isAdmin || $isReviewer, 403, 'Anda tidak memiliki akses ke dokumen submission ini.');

        $submission->load([
            'session',
            'identitas',
            'user.profile.fakultas',
            'user.profile.prodi',
            'members.user.profile.fakultas',
            'members.user.profile.prodi',
        ]);

        $ketuaMember = $submission->members->firstWhere('peran', 'Ketua');
        $anggotaMembers = $submission->members->where('peran', '!=', 'Ketua')->values();

        // Defaults from submission if input is empty
        $defaultJudul = $submission->identitas?->nama_produk ?? ('Proposal: ' . ($submission->session?->nama_sesi ?? 'Inovasi'));
        $defaultKategori = $submission->tema_label ?? $submission->tema ?? ($submission->session?->nama_sesi ?? 'Focus Challenge');
        
        $defaultKetuaNama = $ketuaMember?->nama_lengkap ?? $submission->user?->name ?? '';
        $defaultKetuaNik = $ketuaMember?->nik_nim_nip ?? $submission->user?->profile?->identifier_number ?? '';

        $defaultKetuaInstansi = $ketuaMember?->institusi_fakultas;
        if (empty($defaultKetuaInstansi) && $submission->user?->profile) {
            $prodi = $submission->user->profile->prodi?->name ?? $submission->user->profile->prodi_name;
            $fakultas = $submission->user->profile->fakultas?->name ?? $submission->user->profile->fakultas_name;
            $parts = array_filter([$prodi, $fakultas, 'Universitas Negeri Jakarta']);
            $defaultKetuaInstansi = implode(' / ', $parts);
        }
        if (empty($defaultKetuaInstansi)) {
            $defaultKetuaInstansi = 'Universitas Negeri Jakarta';
        }

        $defaultKetuaPekerjaan = $ketuaMember ? ($ketuaMember->getTipeLabel() . ' UNJ') : 'Dosen UNJ';
        $defaultKetuaNoHp = $submission->user?->profile?->no_hp ?? '';
        $defaultKetuaEmail = $submission->user?->email ?? '';

        $defaultAnggotaList = [];
        foreach ($anggotaMembers as $m) {
            $roleLabel = $m->getTipeLabel() ?? 'Anggota Tim';
            $inst = $m->institusi_fakultas ? ' / ' . $m->institusi_fakultas : ' / Dosen UNJ';
            $defaultAnggotaList[] = $m->nama_lengkap . $inst;
        }

        $judul_inovasi = $request->input('judul_inovasi', $defaultJudul);
        $kategori_focus_challenge = $request->input('kategori_focus_challenge', $defaultKategori);

        $ketua_nama = $request->input('ketua_nama', $defaultKetuaNama);
        $ketua_nik_nim_nip = $request->input('ketua_nik_nim_nip', $defaultKetuaNik);
        $ketua_instansi = $request->input('ketua_instansi', $defaultKetuaInstansi);
        $ketua_pekerjaan = $request->input('ketua_pekerjaan', $defaultKetuaPekerjaan);
        $ketua_no_hp = $request->input('ketua_no_hp', $defaultKetuaNoHp);
        $ketua_email = $request->input('ketua_email', $defaultKetuaEmail);

        $rawAnggota = $request->input('anggota_tim');
        if (is_array($rawAnggota)) {
            $anggota_tim = array_values(array_filter(array_map('trim', $rawAnggota), fn($val) => filled($val)));
        } else {
            $anggota_tim = $defaultAnggotaList;
        }

        $tanggal_tempat = $request->input('tanggal_tempat', 'Jakarta, ' . \Carbon\Carbon::now()->translatedFormat('d F Y'));

        $mengetahui_jabatan = $request->input('mengetahui_jabatan', 'Dekan / Pimpinan Instansi');
        $mengetahui_nama = $request->input('mengetahui_nama', '');
        $mengetahui_nip = $request->input('mengetahui_nip', '');

        $ketua_ttd_nama = $request->input('ketua_ttd_nama', $ketua_nama);
        $ketua_ttd_nip = $request->input('ketua_ttd_nip', $ketua_nik_nim_nip);

        // Base64 Logo UNJ for PDF
        $logoBase64 = null;
        $logoPath = public_path('images/logos/Logo Baru UNJ.png');
        if (!file_exists($logoPath)) {
            $logoPath = public_path('images/logoditisip.png');
        }
        if (file_exists($logoPath)) {
            $mime = mime_content_type($logoPath) ?: 'image/png';
            $logoBase64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($logoPath));
        }

        $data = compact(
            'submission',
            'judul_inovasi',
            'kategori_focus_challenge',
            'ketua_nama',
            'ketua_nik_nim_nip',
            'ketua_instansi',
            'ketua_pekerjaan',
            'ketua_no_hp',
            'ketua_email',
            'anggota_tim',
            'tanggal_tempat',
            'mengetahui_jabatan',
            'mengetahui_nama',
            'mengetahui_nip',
            'ketua_ttd_nama',
            'ketua_ttd_nip',
            'logoBase64'
        );

        $pdf = Pdf::loadView('subdirektorat-inovasi.hackaton.pengusul.submissions.lembar_pengesahan_pdf', $data);
        $pdf->setPaper('a4', 'portrait');

        $safeTitle = Str::slug($judul_inovasi ?: 'Proposal-Hackathon', '-');
        $filename = 'Lembar-Pengesahan-' . ($safeTitle ?: 'Hackathon') . '.pdf';

        if ($request->has('download') && $request->input('download') == '1') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Show dedicated Pakta Integritas page.
     */
    public function showPaktaIntegritas(HackatonSubmission $submission)
    {
        $user = Auth::user();
        $isOwner = $submission->user_id === $user->id;
        $isMember = $submission->members()->where('user_id', $user->id)->exists();
        $isAdmin = in_array($user->role ?? '', ['admin_hackaton', 'superadmin']) || ($user->hasRole('admin_hackaton') ?? false);
        $isReviewer = $submission->reviewers()->where('users.id', $user->id)->exists();

        abort_unless($isOwner || $isMember || $isAdmin || $isReviewer, 403, 'Anda tidak memiliki akses ke proposal ini.');

        $submission->load([
            'session',
            'members.user.profile.fakultas',
            'members.user.profile.prodi',
            'identitas',
            'user.profile.fakultas',
            'user.profile.prodi',
        ]);

        $ketuaMember = $submission->members->firstWhere('peran', 'Ketua');

        $defaultNama = $ketuaMember?->nama_lengkap ?? $submission->user?->name ?? '';
        $defaultNik = $ketuaMember?->nik_nim_nip ?? $submission->user?->profile?->identifier_number ?? '';

        $defaultInstansi = $ketuaMember?->institusi_fakultas;
        if (empty($defaultInstansi) && $submission->user?->profile) {
            $prodi = $submission->user->profile->prodi?->name ?? $submission->user->profile->prodi_name;
            $fakultas = $submission->user->profile->fakultas?->name ?? $submission->user->profile->fakultas_name;
            $parts = array_filter([$prodi, $fakultas, 'Universitas Negeri Jakarta']);
            $defaultInstansi = implode(' / ', $parts);
        }
        if (empty($defaultInstansi)) {
            $defaultInstansi = 'Universitas Negeri Jakarta';
        }

        $defaultNamaTim = !empty($submission->identitas?->nama_produk)
            ? ('Tim ' . Str::limit($submission->identitas->nama_produk, 30))
            : ('Tim ' . ($defaultNama ?: 'Pengusul'));

        $defaultJudul = $submission->identitas?->nama_produk ?? ('Proposal: ' . ($submission->session?->nama_sesi ?? 'Inovasi'));
        $defaultTahun = date('Y');

        $paktaInitial = [
            'tahun' => $defaultTahun,
            'nama_lengkap' => $defaultNama,
            'nik_nim_nip' => $defaultNik,
            'institusi' => $defaultInstansi,
            'nama_tim' => $defaultNamaTim,
            'judul_inovasi' => $defaultJudul,
            'tanggal_tempat' => 'Jakarta, ' . \Carbon\Carbon::now()->translatedFormat('d F Y'),
            'penandatangan_nama' => $defaultNama,
            'penandatangan_nik' => $defaultNik,
        ];

        return view('subdirektorat-inovasi.hackaton.pengusul.submissions.pakta_integritas', compact('submission', 'paktaInitial'));
    }

    /**
     * Generate Pakta Integritas as PDF.
     */
    public function generatePaktaIntegritasPdf(Request $request, HackatonSubmission $submission)
    {
        $user = Auth::user();
        $isOwner = $submission->user_id === $user->id;
        $isMember = $submission->members()->where('user_id', $user->id)->exists();
        $isAdmin = in_array($user->role ?? '', ['admin_hackaton', 'superadmin']) || ($user->hasRole('admin_hackaton') ?? false);
        $isReviewer = $submission->reviewers()->where('users.id', $user->id)->exists();

        abort_unless($isOwner || $isMember || $isAdmin || $isReviewer, 403, 'Anda tidak memiliki akses ke dokumen submission ini.');

        $submission->load([
            'session',
            'identitas',
            'user.profile.fakultas',
            'user.profile.prodi',
            'members.user.profile.fakultas',
            'members.user.profile.prodi',
        ]);

        $ketuaMember = $submission->members->firstWhere('peran', 'Ketua');

        $defaultNama = $ketuaMember?->nama_lengkap ?? $submission->user?->name ?? '';
        $defaultNik = $ketuaMember?->nik_nim_nip ?? $submission->user?->profile?->identifier_number ?? '';

        $defaultInstansi = $ketuaMember?->institusi_fakultas;
        if (empty($defaultInstansi) && $submission->user?->profile) {
            $prodi = $submission->user->profile->prodi?->name ?? $submission->user->profile->prodi_name;
            $fakultas = $submission->user->profile->fakultas?->name ?? $submission->user->profile->fakultas_name;
            $parts = array_filter([$prodi, $fakultas, 'Universitas Negeri Jakarta']);
            $defaultInstansi = implode(' / ', $parts);
        }
        if (empty($defaultInstansi)) {
            $defaultInstansi = 'Universitas Negeri Jakarta';
        }

        $defaultNamaTim = !empty($submission->identitas?->nama_produk)
            ? ('Tim ' . Str::limit($submission->identitas->nama_produk, 30))
            : ('Tim ' . ($defaultNama ?: 'Pengusul'));

        $defaultJudul = $submission->identitas?->nama_produk ?? ('Proposal: ' . ($submission->session?->nama_sesi ?? 'Inovasi'));
        $defaultTahun = date('Y');

        $tahun = $request->input('tahun', $defaultTahun);
        $nama_lengkap = $request->input('nama_lengkap', $defaultNama);
        $nik_nim_nip = $request->input('nik_nim_nip', $defaultNik);
        $institusi = $request->input('institusi', $defaultInstansi);
        $nama_tim = $request->input('nama_tim', $defaultNamaTim);
        $judul_inovasi = $request->input('judul_inovasi', $defaultJudul);

        $tanggal_tempat = $request->input('tanggal_tempat', 'Jakarta, ' . \Carbon\Carbon::now()->translatedFormat('d F Y'));
        $penandatangan_nama = $request->input('penandatangan_nama', $nama_lengkap);
        $penandatangan_nik = $request->input('penandatangan_nik', $nik_nim_nip);

        $data = compact(
            'submission',
            'tahun',
            'nama_lengkap',
            'nik_nim_nip',
            'institusi',
            'nama_tim',
            'judul_inovasi',
            'tanggal_tempat',
            'penandatangan_nama',
            'penandatangan_nik'
        );

        $pdf = Pdf::loadView('subdirektorat-inovasi.hackaton.pengusul.submissions.pakta_integritas_pdf', $data);
        $pdf->setPaper('a4', 'portrait');

        $safeTitle = Str::slug($judul_inovasi ?: 'Proposal-Hackathon', '-');
        $filename = 'Pakta-Integritas-' . ($safeTitle ?: 'Hackathon') . '.pdf';

        if ($request->has('download') && $request->input('download') == '1') {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Authorize that the current user is Ketua or an approved Anggota (or Admin).
     */
    private function authorizeEdit(HackatonSubmission $submission): void
    {
        $user = Auth::user();
        $isAdmin = in_array($user->role ?? '', ['admin_hackaton', 'superadmin']) || ($user->hasRole('admin_hackaton') ?? false);

        abort_unless($submission->canUserEdit($user->id) || $isAdmin, 403, 'Hanya Ketua Tim atau Anggota Tim yang terdaftar yang dapat mengubah proposal ini.');
    }

    /**
     * Show identitas tim page.
     */
    public function showIdentitas(HackatonSubmission $submission)
    {
        $this->authorizeEdit($submission);

        $user = Auth::user()->load('profile.fakultas', 'profile.prodi');
        $submission->load(['session', 'identitas', 'members.user.profile.fakultas', 'members.user.profile.prodi']);

        $fakultasName = $user->profile?->fakultas?->name ?? $user->profile?->fakultas_name ?? '-';
        $prodiName    = $user->profile?->prodi?->name ?? $user->profile?->prodi_name ?? '-';
        $ketuaName    = $submission->user?->name ?? $user->name;

        $session = $submission->session;
        $minAnggota = $session->min_anggota ?? 1;
        $maxAnggota = $session->max_anggota ?? 4;
        $currentCount = $submission->members->count();

        $skemaOptions = [
            'Hilirisasi Produk Riset Inovasi',
            'Hilirisasi Produk Kolaborasi Dosen dan Alumni',
            'Hibah Komersialisasi Produk / Jasa Kepakaran Dosen (Income generating)',
            'Kolaborasi DUDI (Industri)',
        ];

        return view(
            'subdirektorat-inovasi.hackaton.pengusul.submissions.identitas',
            compact('submission', 'fakultasName', 'prodiName', 'ketuaName', 'skemaOptions', 'minAnggota', 'maxAnggota', 'currentCount')
        );
    }

    /**
     * Save identitas tim.
     */
    public function saveIdentitas(Request $request, HackatonSubmission $submission)
    {
        $this->authorizeEdit($submission);

        $peranIcOptions = implode(',', HackatonSubmissionMember::PERAN_IC_OPTIONS);

        $validated = $request->validate([
            'nama_produk'         => 'required|string|max:255',
            'skema_inovasi'       => 'required|string|max:255',
            'bidang_utama_produk' => 'required|string|max:255',
            'ketua_peran_ic'      => "nullable|in:{$peranIcOptions}",
        ]);

        HackatonSubmissionIdentitas::updateOrCreate(
            ['hackaton_submission_id' => $submission->id],
            [
                'nama_produk'         => $validated['nama_produk'],
                'skema_inovasi'       => $validated['skema_inovasi'],
                'bidang_utama_produk' => $validated['bidang_utama_produk'],
            ]
        );

        if (!empty($validated['ketua_peran_ic'])) {
            $ketuaMember = $submission->members()->where('peran', 'Ketua')->first();
            if ($ketuaMember) {
                $ketuaMember->update(['peran_ic' => $validated['ketua_peran_ic']]);
            }
        }

        if ($request->filled('tema')) {
            $isDFarm = str_contains($request->tema, 'D-FARM');
            $newKategori = $isDFarm ? 'd-farm' : 'd-tech';
            $hasConflict = HackatonSubmission::where('hackaton_session_id', $submission->hackaton_session_id)
                ->where('user_id', $submission->user_id)
                ->where('id', '!=', $submission->id)
                ->where(function ($q) use ($isDFarm) {
                    if ($isDFarm) {
                        $q->where('kategori', 'd-farm')
                          ->orWhere('tema', 'like', '%D-FARM%');
                    } else {
                        $q->whereIn('kategori', ['d-tech', 'd-marc'])
                          ->orWhere('tema', 'like', '%D-MARC%')
                          ->orWhere('tema', 'like', '%D-TECH%');
                    }
                })
                ->exists();

            if ($hasConflict) {
                return back()->with('error', 'Tidak dapat mengubah tema ke kategori yang sudah Anda daftarkan di sesi ini.');
            }

            $submission->update([
                'tema'     => $request->tema,
                'kategori' => $newKategori,
            ]);
        }

        return back()->with('success', 'Identitas inovasi berhasil disimpan.');
    }

    /**
     * Show a specific Tahap form.
     */
    public function showTahap(HackatonSubmission $submission, $tahapId)
    {
        $this->authorizeEdit($submission);

        $submission->load(['session', 'identitas', 'members']);
        if (!$submission->identitasIsComplete()) {
            $minAnggota = $submission->session?->min_anggota ?: 1;
            return redirect()
                ->route('hackaton.submissions.identitas', $submission)
                ->with('error', "Identitas Tim & Anggota belum lengkap. Harap lengkapi nama produk, skema, bidang inovasi, dan minimal {$minAnggota} anggota tim sebelum mengisi form tahap.");
        }

        $submissionTahap = HackatonSubmissionTahap::where('hackaton_submission_id', $submission->id)
            ->where('hackaton_tahap_id', $tahapId)
            ->firstOrFail();

        $submissionTahap->load(['tahap.sections.fields', 'tahap.unsectionedFields']);

        $fieldValues = HackatonSubmissionFieldValue::where('hackaton_submission_id', $submission->id)
            ->where('hackaton_tahap_id', $tahapId)
            ->get()
            ->keyBy('hackaton_tahap_field_id');

        return view('subdirektorat-inovasi.hackaton.pengusul.submissions.tahap', compact('submission', 'submissionTahap', 'fieldValues'));
    }

    /**
     * Save Tahap as draft.
     */
    public function saveTahap(Request $request, HackatonSubmission $submission, $tahapId)
    {
        $this->authorizeEdit($submission);

        $submission->load(['session', 'identitas', 'members']);
        if (!$submission->identitasIsComplete()) {
            return redirect()
                ->route('hackaton.submissions.identitas', $submission)
                ->with('error', 'Tahap tidak dapat disimpan karena Identitas Tim & Anggota belum lengkap.');
        }

        $submissionTahap = HackatonSubmissionTahap::where('hackaton_submission_id', $submission->id)
            ->where('hackaton_tahap_id', $tahapId)
            ->firstOrFail();

        abort_unless($submissionTahap->isEditable(), 403, 'Tahap ini tidak dapat diedit saat ini.');

        $this->persistFieldValues($request, $submission, $tahapId);

        $submissionTahap->update(['status' => 'draft']);

        return back()->with('success', 'Draf berhasil disimpan.');
    }

    /**
     * Submit Tahap final.
     */
    public function submitTahap(Request $request, HackatonSubmission $submission, $tahapId)
    {
        $this->authorizeEdit($submission);

        $submissionTahap = HackatonSubmissionTahap::where('hackaton_submission_id', $submission->id)
            ->where('hackaton_tahap_id', $tahapId)
            ->firstOrFail();

        abort_unless($submissionTahap->isEditable(), 403, 'Tahap ini tidak dapat disubmit saat ini.');

        // 1. Simpan input form yang dikirim terlebih dahulu
        $this->persistFieldValues($request, $submission, $tahapId);

        // 2. Validasi Prasyarat: Identitas Tim & Anggota harus lengkap
        $submission->load(['session', 'identitas', 'members']);
        if (!$submission->identitasIsComplete()) {
            $minAnggota = $submission->session?->min_anggota ?: 1;
            return back()
                ->withInput()
                ->with('error', "Tahap tidak dapat diajukan karena Identitas Tim & Produk belum lengkap. Harap lengkapi data produk dan minimal {$minAnggota} anggota tim.");
        }

        // 3. Validasi Prasyarat: Seluruh kolom wajib (is_required) pada tahap ini harus terisi / terunggah
        $fields = HackatonTahapField::where('hackaton_tahap_id', $tahapId)->get();
        $savedValues = HackatonSubmissionFieldValue::where('hackaton_submission_id', $submission->id)
            ->where('hackaton_tahap_id', $tahapId)
            ->get()
            ->keyBy('hackaton_tahap_field_id');

        $missingFields = [];
        $fieldErrors = [];

        foreach ($fields as $field) {
            if (!$field->is_required) {
                continue;
            }

            $key = "field_{$field->id}";
            $saved = $savedValues->get($field->id);
            $val = $saved?->value;

            $isFilled = true;
            if ($val === null) {
                $isFilled = false;
            } elseif (is_string($val)) {
                $trimmed = trim($val);
                if ($trimmed === '' || $trimmed === '[]' || $trimmed === '{}') {
                    $isFilled = false;
                }
            } elseif (is_array($val) && empty($val)) {
                $isFilled = false;
            }

            if (!$isFilled) {
                $missingFields[] = $field->field_label;
                $fieldErrors[$key] = "Kolom '{$field->field_label}' wajib diisi atau diunggah sebelum submit.";
            }
        }

        if (!empty($missingFields)) {
            $tahapKe = $submissionTahap->tahap->tahap_ke ?? '?';
            $msg = "Tahap {$tahapKe} belum dapat disubmit! Harap lengkapi seluruh isian wajib berikut: " . implode(', ', $missingFields) . '.';
            return back()
                ->withInput()
                ->withErrors($fieldErrors)
                ->with('error', $msg);
        }

        $submissionTahap->update([
            'status'       => 'diajukan',
            'submitted_at' => now(),
            'admin_status' => 'menunggu',
        ]);

        $submission->update(['status' => 'diajukan']);

        $tahapKe = $submissionTahap->tahap->tahap_ke ?? '?';
        $actorName = Auth::user()->name;
        $actorRole = Auth::id() === $submission->user_id ? 'Ketua Tim' : 'Anggota Tim (' . $actorName . ')';

        HackatonStatusLog::logTahapStatus(
            $submission->id,
            $tahapId,
            'draft',
            'diajukan',
            "Tahap {$tahapKe} diajukan oleh {$actorRole}",
            Auth::id(),
            Auth::user()->role
        );

        return redirect()
            ->route('hackaton.submissions.show', $submission)
            ->with('success', "Tahap {$tahapKe} berhasil diajukan! Seluruh persyaratan telah terpenuhi.");
    }

    /**
     * Helper to save uploaded files & field values.
     */
    private function persistFieldValues(Request $request, HackatonSubmission $submission, int $tahapId): void
    {
        $fields = \App\Models\HackatonTahapField::where('hackaton_tahap_id', $tahapId)->get();

        foreach ($fields as $field) {
            $key = "field_{$field->id}";

            if ($field->field_type === 'file') {
                if ($request->hasFile($key)) {
                    $file = $request->file($key);
                    $path = $file->store("hackaton/submissions/{$submission->id}/tahap_{$tahapId}", 'public');

                    HackatonSubmissionFieldValue::updateOrCreate(
                        [
                            'hackaton_submission_id'  => $submission->id,
                            'hackaton_tahap_id'       => $tahapId,
                            'hackaton_tahap_field_id' => $field->id,
                        ],
                        ['value' => $path]
                    );
                }
            } elseif ($field->field_type === 'checkbox') {
                $rawVals = $request->input($key, []);
                $val = is_array($rawVals) && !empty($rawVals) ? json_encode(array_values($rawVals)) : null;

                HackatonSubmissionFieldValue::updateOrCreate(
                    [
                        'hackaton_submission_id'  => $submission->id,
                        'hackaton_tahap_id'       => $tahapId,
                        'hackaton_tahap_field_id' => $field->id,
                    ],
                    ['value' => $val]
                );
            } else {
                if ($request->exists($key)) {
                    $raw = $request->input($key);
                    $val = is_string($raw) ? trim($raw) : $raw;
                    $val = ($val === '') ? null : $val;

                    HackatonSubmissionFieldValue::updateOrCreate(
                        [
                            'hackaton_submission_id'  => $submission->id,
                            'hackaton_tahap_id'       => $tahapId,
                            'hackaton_tahap_field_id' => $field->id,
                        ],
                        ['value' => $val]
                    );
                }
            }
        }
    }

    /**
     * Team submissions where the user is an Anggota (not Ketua).
     */
    public function memberSubmissions()
    {
        $memberOf = HackatonSubmissionMember::where('user_id', Auth::id())
            ->where('peran', '!=', 'Ketua')
            ->with(['submission.session', 'submission.submissionTahap.tahap', 'submission.user', 'submission.members'])
            ->latest()
            ->paginate(10);

        return view('subdirektorat-inovasi.hackaton.pengusul.submissions.member-index', compact('memberOf'));
    }

    /**
     * View for member - redirect to interactive editor if approved.
     */
    public function showMemberSubmission(HackatonSubmission $submission)
    {
        if ($submission->canUserEdit(Auth::id())) {
            return redirect()->route('hackaton.submissions.show', $submission);
        }

        $member = HackatonSubmissionMember::where('hackaton_submission_id', $submission->id)
            ->where('user_id', Auth::id())
            ->where('peran', '!=', 'Ketua')
            ->first();

        abort_if(!$member, 403, 'Anda bukan anggota tim dari proposal ini.');
        abort_if($member->approval_status === 'pending', 403, 'Anda belum menerima undangan perkumpulan ini.');
        abort_if($member->approval_status === 'rejected', 403, 'Anda sudah menolak undangan ini.');

        $submission->load([
            'session',
            'submissionTahap.tahap',
            'members.user',
            'identitas',
            'reviewers',
            'reviews.reviewer',
            'reviews.tahap',
            'substantifReviews' => fn($q) => $q->orderBy('id'),
            'statusLogs.tahap',
            'statusLogs.causer',
        ]);

        $hasReviewer = $submission->reviewers->isNotEmpty();

        return view('subdirektorat-inovasi.hackaton.pengusul.submissions.member-show', compact('submission', 'hasReviewer'));
    }

    /**
     * Show a tahap for member - redirect to editable form if approved.
     */
    public function showMemberTahap(HackatonSubmission $submission, $tahapId)
    {
        if ($submission->canUserEdit(Auth::id())) {
            return redirect()->route('hackaton.submissions.tahap', [$submission, $tahapId]);
        }

        $member = HackatonSubmissionMember::where('hackaton_submission_id', $submission->id)
            ->where('user_id', Auth::id())
            ->where('peran', '!=', 'Ketua')
            ->first();

        abort_if(!$member, 403, 'Anda bukan anggota tim dari proposal ini.');
        abort_if(!in_array($member->approval_status, ['approved', 'not_required']), 403, 'Anda belum memiliki akses ke proposal ini.');

        $submissionTahap = HackatonSubmissionTahap::where('hackaton_submission_id', $submission->id)
            ->where('hackaton_tahap_id', $tahapId)
            ->firstOrFail();

        $submissionTahap->load(['tahap.sections.fields', 'tahap.unsectionedFields']);

        $fieldValues = HackatonSubmissionFieldValue::where('hackaton_submission_id', $submission->id)
            ->where('hackaton_tahap_id', $tahapId)
            ->get()
            ->keyBy('hackaton_tahap_field_id');

        $submission->load('session');

        return view('subdirektorat-inovasi.hackaton.pengusul.submissions.tahap', [
            'submission'      => $submission,
            'submissionTahap' => $submissionTahap,
            'fieldValues'     => $fieldValues,
            'isReadOnly'      => true,
        ]);
    }
}
