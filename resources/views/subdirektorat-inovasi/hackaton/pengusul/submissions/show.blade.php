@extends('subdirektorat-inovasi.hackaton.layout')

@section('title', ($submission->identitas?->nama_produk ?? 'Detail Proposal') . ' | Hackaton UNJ')

@section('content_hackaton')
    <div class="max-w-4xl mx-auto space-y-6">
        {{-- Header & Breadcrumb --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-gray-500 mb-1">
                    @if ($submission->user_id === auth()->id())
                        <a href="{{ route('hackaton.submissions.index') }}" class="hover:text-amber-600">Proposal Saya</a>
                    @else
                        <a href="{{ route('hackaton.members.team_index') }}" class="hover:text-amber-600">Proposal Tim Lain</a>
                    @endif
                    <i class="fas fa-chevron-right text-[10px]"></i>
                    <span class="text-gray-800 font-medium">{{ Str::limit($submission->identitas?->nama_produk ?? 'Detail', 30) }}</span>
                </nav>
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-2xl font-bold text-gray-900">
                        {{ $submission->identitas?->nama_produk ?? 'Proposal: ' . $submission->session->nama_sesi }}
                    </h1>
                    @if ($submission->user_id !== auth()->id())
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-900 border border-purple-200">
                            <i class="fas fa-users mr-1"></i> Anggota Tim (Akses Edit Kolaboratif)
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-gray-500">
                    Sesi: <strong>{{ $submission->session->nama_sesi }}</strong> • Ketua Tim: <strong>{{ $submission->user?->name }}</strong>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('hackaton.submissions.progress_logs.index', $submission) }}" class="inline-flex items-center px-4 py-2 bg-black hover:bg-emerald-800 text-xs font-bold rounded-xl text-white transition shadow-sm">
                    <i class="fas fa-book mr-1.5 text-sm"></i> Logbook Kegiatan
                </a>
                <a href="{{ route('hackaton.submissions.lembar_pengesahan', $submission) }}" class="inline-flex items-center px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-xs font-bold rounded-xl text-white transition shadow-sm border border-emerald-800">
                    <i class="fas fa-file-signature mr-1.5 text-sm"></i> Lembar Pengesahan
                </a>
                <a href="{{ route('hackaton.submissions.pakta_integritas', $submission) }}" class="inline-flex items-center px-4 py-2 bg-indigo-700 hover:bg-indigo-800 text-xs font-bold rounded-xl text-white transition shadow-sm border border-indigo-800">
                    <i class="fas fa-file-contract mr-1.5 text-sm"></i> Pakta Integritas
                </a>
                <a href="{{ route('hackaton.katsinov.create', ['submission_id' => $submission->id]) }}" class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-xs font-bold rounded-xl text-white transition shadow-sm border border-amber-700">
                    <i class="fas fa-award mr-1.5 text-sm"></i> KATSINOV
                </a>
                <a href="{{ $submission->user_id === auth()->id() ? route('hackaton.submissions.index') : route('hackaton.members.team_index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 text-xs font-semibold rounded-xl text-gray-700 hover:bg-gray-50 transition shadow-sm">
                    <i class="fas fa-arrow-left mr-1.5"></i> Kembali
                </a>
            </div>
        </div>

        {{-- Tema Inovasi Terpilih --}}
        @if ($submission->tema)
            @php
                $isDFarm = $submission->isDFarm();
            @endphp
            <div class="bg-gradient-to-r {{ $isDFarm ? 'from-amber-500/10 via-amber-500/5 to-transparent border-amber-300' : 'from-rose-500/10 via-rose-500/5 to-transparent border-rose-300' }} rounded-2xl border p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm bg-white">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-xl {{ $isDFarm ? 'bg-gradient-to-br from-amber-500 to-orange-600 text-white' : 'bg-gradient-to-br from-rose-500 to-red-600 text-white' }} flex items-center justify-center text-xl shadow-sm shrink-0">
                        <i class="fas {{ $isDFarm ? 'fa-wheat-awn' : 'fa-heart-pulse' }}"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded {{ $isDFarm ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-900' }}">
                                FOKUS TEMA TERPILIH
                            </span>
                        </div>
                        <h2 class="text-sm font-bold text-gray-900 mt-1">{{ $submission->tema_label ?? $submission->tema }}</h2>
                    </div>
                </div>
                <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold {{ $isDFarm ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-rose-100 text-rose-900 border border-rose-300' }} self-start sm:self-auto">
                    <i class="fas fa-tag mr-1.5 text-[10px]"></i> Kategori {{ $submission->kategori_label }}
                </span>
            </div>
        @endif

        {{-- Gatekeeper: Identitas Tim & Anggota --}}
        <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl {{ $submission->identitasIsComplete() ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }} flex items-center justify-center text-xl shrink-0">
                    <i class="fas {{ $submission->identitasIsComplete() ? 'fa-id-card' : 'fa-exclamation-triangle' }}"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-gray-900">Identitas Tim & Produk</h2>
                        @if ($submission->identitasIsComplete())
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Lengkap</span>
                        @else
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Wajib Dilengkapi</span>
                        @endif
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $submission->members->count() }} Anggota Tim terdaftar (Termasuk Ketua).
                        @if (!$submission->identitasIsComplete())
                            Lengkapi identitas produk & minimal 1 anggota tim untuk membuka pengisian Tahap 1.
                        @endif
                    </p>
                </div>
            </div>

            <a href="{{ route('hackaton.submissions.identitas', $submission) }}" class="inline-flex items-center px-5 py-2.5 bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold rounded-xl transition shadow">
                <i class="fas fa-edit mr-1.5"></i> Kelola Identitas & Anggota
            </a>
        </div>

        {{-- Lembar Pengesahan Card --}}
        <div class="bg-white rounded-2xl border border-emerald-200 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-gradient-to-r from-emerald-50/40 via-white to-white">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center text-xl shrink-0 border border-emerald-300">
                    <i class="fas fa-file-signature"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-gray-900">Lembar Pengesahan Proposal</h2>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300">Template PDF Resmi</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        Ketik dan sesuaikan isian Judul Inovasi, Kategori Focus Challenge, Ketua Tim, Anggota Tim, serta Pengesahan Mengetahui untuk mencetak Lembar Pengesahan ke dalam format PDF resmi.
                    </p>
                </div>
            </div>

            <a href="{{ route('hackaton.submissions.lembar_pengesahan', $submission) }}" class="inline-flex items-center px-5 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold rounded-xl transition shadow shrink-0">
                <i class="fas fa-file-signature mr-2"></i> Template Lembar Pengesahan
            </a>
        </div>

        {{-- Pakta Integritas Card --}}
        <div class="bg-white rounded-2xl border border-indigo-200 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-gradient-to-r from-indigo-50/40 via-white to-white">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-indigo-100 text-indigo-800 flex items-center justify-center text-xl shrink-0 border border-indigo-300">
                    <i class="fas fa-file-contract"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-gray-900">Lembar Pakta Integritas</h2>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 border border-indigo-300">Template PDF Resmi</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        Ketik dan sesuaikan isian Nama Lengkap, NIM/NIP/NIK, Institusi, Nama Tim, Judul Inovasi, serta tanda tangan Materai Rp10.000 untuk mencetak Lembar Pakta Integritas ke dalam format PDF resmi.
                    </p>
                </div>
            </div>

            <a href="{{ route('hackaton.submissions.pakta_integritas', $submission) }}" class="inline-flex items-center px-5 py-2.5 bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-bold rounded-xl transition shadow shrink-0">
                <i class="fas fa-file-contract mr-2"></i> Template Pakta Integritas
            </a>
        </div>

        {{-- KATSINOV Self-Assessment Card --}}
        @php
            $katsinovAss = $submission->katsinovAssessment;
        @endphp
        <div class="bg-[#047857] rounded-2xl border border-emerald-600 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 text-white">
            <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-xl bg-white/20 text-white flex items-center justify-center text-xl shrink-0 border border-white/30">
                    <i class="fas fa-award"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-white">Pengukuran Mandiri KATSINOV</h2>
                        @if($katsinovAss)
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white/20 text-white border border-white/30">
                                Level {{ $katsinovAss->achieved_level }} ({{ number_format($katsinovAss->overall_percentage, 1) }}%)
                            </span>
                        @else
                            <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-amber-400 text-gray-900">
                                Belum Diisi
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-white/95 mt-1 leading-relaxed">
                        Ukur tingkat kesiapan inovasi (Level 1 s/d 6) secara mandiri tanpa reviewer untuk menghasilkan dokumen resmi bertanda tangan peserta (diunggah pada form Tahap 1: <em class="underline decoration-white/40">Hasil Katsinov</em>).
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                @if($katsinovAss)
                    <a href="{{ route('hackaton.katsinov.show', $katsinovAss->id) }}" class="inline-flex items-center px-4 py-2.5 bg-white/20 hover:bg-white/30 text-white text-xs font-bold rounded-xl transition border border-white/30">
                        <i class="fas fa-eye mr-1.5"></i> Lihat Detail
                    </a>
                    <a href="{{ route('hackaton.katsinov.download_pdf', $katsinovAss->id) }}" class="inline-flex items-center px-4 py-2.5 bg-white hover:bg-gray-100 text-gray-900 text-xs font-bold rounded-xl transition shadow">
                        <i class="fas fa-file-pdf mr-1.5 text-emerald-700"></i> Unduh PDF
                    </a>
                    <a href="{{ route('hackaton.katsinov.edit', $katsinovAss->id) }}" class="inline-flex items-center px-4 py-2.5 bg-black/40 hover:bg-black/60 text-white border border-white/30 text-xs font-bold rounded-xl transition">
                        <i class="fas fa-edit mr-1.5"></i> Edit Assessment
                    </a>
                @else
                    <a href="{{ route('hackaton.katsinov.create', ['submission_id' => $submission->id]) }}" class="inline-flex items-center px-5 py-2.5 bg-white hover:bg-gray-100 text-gray-900 text-xs font-bold rounded-xl transition shadow">
                        <i class="fas fa-play mr-2 text-emerald-700"></i> Mulai Self-Assessment
                    </a>
                @endif
            </div>
        </div>

        {{-- Tahap Cards --}}
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i class="fas fa-tasks text-amber-500"></i> Progres Pengisian & Evaluasi Tahapan ({{ $totalTahap }} Tahap)
                </h2>
                <span class="text-xs font-bold text-gray-600">
                    {{ $completedTahap }}/{{ $totalTahap }} tahap selesai ({{ $tahapCompletionPercentage }}%)
                </span>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3 mb-2">
                    <div>
                        <p class="text-xs font-bold text-gray-900">Progres keseluruhan</p>
                        <p class="text-[11px] text-gray-500 mt-0.5">Tahap dihitung selesai setelah formulir disubmit.</p>
                    </div>
                    <span class="text-sm font-black text-amber-600">{{ $tahapCompletionPercentage }}%</span>
                </div>
                <div class="h-2.5 bg-gray-100 rounded-full overflow-hidden" role="progressbar"
                    aria-label="Progres keseluruhan tahapan"
                    aria-valuenow="{{ $tahapCompletionPercentage }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="h-full bg-gradient-to-r from-amber-400 to-orange-500 rounded-full transition-all"
                        style="width: {{ $tahapCompletionPercentage }}%"></div>
                </div>
                <p class="text-[11px] text-gray-500 mt-2">{{ $completedTahap }} dari {{ $totalTahap }} tahap telah diselesaikan.</p>
            </div>

            <div class="space-y-4">
                @foreach ($submission->submissionTahap->sortBy(fn($st) => $st->tahap->tahap_ke ?? 0) as $st)
                    @php
                        $tk = $st->tahap->tahap_ke ?? $loop->iteration;
                        $tracking = $st->getTrackingStatus($hasReviewer ?? false);
                        $isPrevLolos = $st->isPreviousTahapLolos();
                        $identitasReady = $submission->identitasIsComplete();
                        $isLocked = !$identitasReady || ($tk > 1 && !$isPrevLolos) || $st->tahap->isUpcoming();
                    @endphp

                    <div class="bg-white rounded-2xl border {{ $isLocked ? 'border-gray-200 opacity-80' : 'border-gray-300' }} p-6 shadow-sm space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl {{ $isLocked ? 'bg-gray-200 text-gray-500' : 'bg-gray-900 text-white' }} font-black text-sm flex items-center justify-center">
                                    {{ $tk }}
                                </span>
                                <div>
                                    <h3 class="font-bold text-gray-900 text-base">Tahap {{ $tk }}: {{ $st->tahap->nama_tahap }}</h3>
                                    <p class="text-xs text-gray-500">
                                        {{ $st->filled_fields_count }}/{{ $st->total_fields_count }} Isian Form terisi
                                        <span class="font-bold text-amber-600">({{ $st->fields_completion_percentage }}%)</span>
                                    </p>
                                </div>
                            </div>

                            <div class="w-full sm:w-32">
                                <div class="flex items-center justify-between text-[10px] font-bold text-gray-500 mb-1">
                                    <span>Progres isian</span>
                                    <span>{{ $st->fields_completion_percentage }}%</span>
                                </div>
                                <div class="h-1.5 bg-gray-100 rounded-full overflow-hidden" role="progressbar"
                                    aria-label="Progres isian Tahap {{ $tk }}"
                                    aria-valuenow="{{ $st->fields_completion_percentage }}" aria-valuemin="0" aria-valuemax="100">
                                    <div class="h-full bg-amber-400 rounded-full transition-all"
                                        style="width: {{ $st->fields_completion_percentage }}%"></div>
                                </div>
                            </div>

                            <div>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold
                                    @if ($tracking['key'] === 'lolos') bg-emerald-100 text-emerald-800
                                    @elseif ($tracking['key'] === 'perbaikan') bg-amber-100 text-amber-800
                                    @elseif ($tracking['key'] === 'sedang_direview') bg-purple-100 text-purple-800
                                    @elseif ($tracking['key'] === 'menunggu_review') bg-blue-100 text-blue-800
                                    @elseif ($tracking['key'] === 'draft') bg-amber-100 text-amber-800
                                    @else bg-gray-100 text-gray-600 @endif">
                                    {{ $tracking['label'] }}
                                </span>
                            </div>
                        </div>

                        {{-- Locked Warning or Admin Notes --}}
                        @if ($isLocked)
                            <div class="p-3.5 bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-600 flex items-center gap-2">
                                <i class="fas fa-lock text-gray-400"></i>
                                @if (!$identitasReady)
                                    <span>Tahap ini terkunci. Harap lengkapi <strong>Identitas Tim & Anggota</strong> terlebih dahulu.</span>
                                @elseif ($st->tahap->isUpcoming())
                                    <span>Tahap ini belum dibuka. Periode dimulai pada {{ $st->tahap->periode_awal?->format('d M Y H:i') }}.</span>
                                @else
                                    <span>Tahap ini terkunci. Anda harus dinyatakan <strong>Lolos Tahap {{ $tk - 1 }}</strong> terlebih dahulu oleh admin.</span>
                                @endif
                            </div>
                        @endif

                        @if ($st->admin_status === 'perbaikan' && $st->catatan_admin)
                            <div class="p-4 bg-amber-50 rounded-xl border border-amber-300 text-xs text-amber-900 space-y-1">
                                <p class="font-bold flex items-center gap-1.5">
                                    <i class="fas fa-redo text-amber-600"></i> Catatan Perbaikan dari Admin:
                                </p>
                                <p class="text-gray-800 whitespace-pre-line">{{ $st->catatan_admin }}</p>
                            </div>
                        @elseif (in_array($st->admin_status, ['disetujui', 'selesai']) && $st->catatan_admin)
                            <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-300 text-xs text-emerald-900 space-y-1">
                                <p class="font-bold flex items-center gap-1.5">
                                    <i class="fas fa-check-circle text-emerald-600"></i> Catatan Evaluasi Admin:
                                </p>
                                <p class="text-gray-800 whitespace-pre-line">{{ $st->catatan_admin }}</p>
                            </div>
                        @endif

                        @php
                            $tahapSubstantifNotes = $substantifNotesByTahap[$st->hackaton_tahap_id] ?? [];
                        @endphp
                        @if (!empty($tahapSubstantifNotes))
                            <div class="p-4 bg-indigo-50 rounded-xl border border-indigo-200 text-xs text-indigo-950 space-y-2.5">
                                <p class="font-bold flex items-center gap-1.5 text-indigo-900">
                                    <i class="fas fa-comments text-indigo-600"></i> Ulasan Akhir Reviewer Substantif:
                                </p>
                                <div class="space-y-2">
                                    @foreach ($tahapSubstantifNotes as $sNote)
                                        <div class="bg-white rounded-lg border border-indigo-100 p-3 space-y-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800">
                                                    <i class="fas fa-user-secret mr-1"></i> {{ $sNote['label'] }}
                                                </span>
                                                @if (!empty($sNote['updated_at']))
                                                    <span class="text-[10px] text-gray-400">{{ $sNote['updated_at'] }}</span>
                                                @endif
                                            </div>
                                            <p class="text-gray-800 whitespace-pre-line leading-relaxed">{{ $sNote['catatan_akhir'] }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Action Button --}}
                        <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs text-gray-500">
                                    @if ($st->submitted_at)
                                        Disubmit: {{ $st->submitted_at->format('d M Y, H:i') }}
                                    @else
                                        Status: Belum disubmit
                                    @endif
                                </span>
                                @if (!$isLocked && $st->isEditable())
                                    @if ($st->fields_completion_percentage < 100)
                                        <span class="text-[11px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">
                                            <i class="fas fa-exclamation-circle text-[9px] mr-0.5"></i> {{ $st->total_fields_count - $st->filled_fields_count }} kolom belum lengkap
                                        </span>
                                    @else
                                        <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">
                                            <i class="fas fa-check text-[9px] mr-0.5"></i> Siap Disubmit
                                        </span>
                                    @endif
                                @endif
                            </div>

                            @if (!$isLocked)
                                @if ($st->isEditable())
                                    <a href="{{ route('hackaton.submissions.tahap', [$submission, $st->hackaton_tahap_id]) }}"
                                        class="inline-flex items-center px-4 py-2 bg-amber-500 hover:bg-amber-600 text-gray-900 text-xs font-bold rounded-xl transition shadow-sm">
                                        <i class="fas fa-edit mr-1.5"></i> {{ $st->status === 'draft' ? 'Lanjutkan Pengisian' : 'Isi Form Tahap' }}
                                    </a>
                                @else
                                    <a href="{{ route('hackaton.submissions.tahap', [$submission, $st->hackaton_tahap_id]) }}"
                                        class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                                        <i class="fas fa-eye mr-1.5"></i> Lihat Isian (Terkunci)
                                    </a>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Activity Timeline / Logs --}}
        @if ($submission->statusLogs->isNotEmpty())
            <div class="bg-white rounded-2xl border border-gray-200 p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-history text-amber-500"></i> Riwayat Aktivitas & Catatan
                </h3>
                <div class="divide-y divide-gray-100 text-xs">
                    @foreach ($submission->statusLogs as $log)
                        <div class="py-3 flex items-start gap-3">
                            <span class="w-2 h-2 rounded-full bg-amber-500 mt-1.5 shrink-0"></span>
                            <div class="space-y-0.5 flex-1">
                                <p class="font-bold text-gray-900">{{ $log->getParticipantKeterangan() }}</p>
                                <p class="text-gray-400 text-[11px]">
                                    {{ $log->created_at->format('d M Y, H:i') }} • Oleh: {{ $log->getParticipantCauserLabel() }} ({{ ucfirst($log->causer_role ?? 'user') }})
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endsection
