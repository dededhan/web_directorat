@extends('admin_hackaton.index')

@section('contentadmin_hackaton')
    @php
        $sortedSubmissionTahap = $submission->submissionTahap->sortBy(fn($st) => $st->tahap->tahap_ke ?? 0)->values();
        $defaultActiveTahapKe = session('active_tahap_ke', $sortedSubmissionTahap->first()?->tahap?->tahap_ke ?? 1);
    @endphp
    <script>
        window.adminSubmissionDetails = function () {
            return {
                activeTahapTab: {{ (int) $defaultActiveTahapKe }},
                showEditOverallStatusModal: false,
                showAssignReviewer: false,
                showAddMember: false,
                showEditMemberModal: false,
                editMemberAction: '',
                editMemberPeran: '',
                editMemberName: '',
                editMemberIdentifier: '',
                editMemberInstitusi: '',
                editMemberPeranIc: '',
                editMemberDeskripsi: '',
                showFilePreviewModal: false,
                previewFileUrl: '',
                previewFileLabel: '',
                previewFileType: 'other',
                openEditMember(id, peran, name, identifier, institusi, peranIc, deskripsi) {
                    const baseUrl = "{{ route('admin_hackaton.submissions.members.update', [$session, $submission, 'PLACEHOLDER_ID']) }}";
                    this.editMemberAction = baseUrl.replace('PLACEHOLDER_ID', id);
                    this.editMemberPeran = peran;
                    this.editMemberName = name;
                    this.editMemberIdentifier = identifier;
                    this.editMemberInstitusi = institusi;
                    this.editMemberPeranIc = peranIc;
                    this.editMemberDeskripsi = deskripsi;
                    this.showEditMemberModal = true;
                },
                openFilePreview(url, label) {
                    this.previewFileUrl = url;
                    this.previewFileLabel = label;
                    const cleanUrl = (url || '').split('?')[0].toLowerCase();
                    if (cleanUrl.endsWith('.pdf')) {
                        this.previewFileType = 'pdf';
                    } else if (/\.(png|jpg|jpeg|gif|webp|svg)$/.test(cleanUrl)) {
                        this.previewFileType = 'image';
                    } else {
                        this.previewFileType = 'other';
                    }
                    this.showFilePreviewModal = true;
                }
            };
        };
    </script>

    <div class="space-y-8" x-data="adminSubmissionDetails()">
        {{-- Breadcrumb & Header --}}
        <div class="border-b-4 border-gray-950 pb-6 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
            <div>
                <p class="mb-2 text-sm font-bold uppercase tracking-[0.18em] text-gray-600">
                    <a href="{{ route('admin_hackaton.sessions.index') }}" class="hover:underline">Admin Hackaton / Sesi</a> /
                    <a href="{{ route('admin_hackaton.sessions.show', $session) }}" class="hover:underline">{{ $session->nama_sesi }}</a> /
                    <a href="{{ route('admin_hackaton.submissions.index', $session) }}" class="hover:underline">Proposal</a> /
                    Detail
                </p>
                <h1 class="text-3xl font-black text-gray-950 sm:text-4xl">
                    {{ $submission->identitas?->nama_produk ?? 'Proposal: ' . ($submission->user->name ?? 'Tim') }}
                </h1>
                <p class="mt-2 text-base text-gray-700">
                    Ketua Tim / Pengusul: <strong>{{ $submission->user->name }}</strong> ({{ $submission->user->email }})
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('hackaton.submissions.show', $submission) }}" target="_blank" class="border-2 border-gray-950 bg-amber-400 hover:bg-amber-500 text-gray-950 text-xs font-bold uppercase tracking-wider px-4 py-2.5 transition shadow-sm inline-flex items-center">
                    <i class="fas fa-eye mr-1.5"></i> Preview Tampilan Pengusul
                </a>
                <a href="{{ route('admin_hackaton.submissions.export_single', [$session, $submission]) }}" class="border-2 border-emerald-900 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-wider px-4 py-2.5 transition shadow-sm inline-flex items-center">
                    <i class="fas fa-file-excel mr-1.5"></i> Export Proposal (Excel)
                </a>
                <a href="{{ route('admin_hackaton.submissions.export_single_zip', [$session, $submission]) }}" class="border-2 border-indigo-950 bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2.5 transition shadow-sm inline-flex items-center">
                    <i class="fas fa-file-archive mr-1.5"></i> Export Berkas & Isian (ZIP)
                </a>
                <a href="{{ route('hackaton.submissions.lembar_pengesahan', $submission) }}" class="border-2 border-emerald-800 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2.5 transition shadow-sm inline-flex items-center">
                    <i class="fas fa-file-signature mr-1.5"></i> Lembar Pengesahan
                </a>
                <a href="{{ route('hackaton.submissions.pakta_integritas', $submission) }}" class="border-2 border-indigo-800 bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2.5 transition shadow-sm inline-flex items-center">
                    <i class="fas fa-file-contract mr-1.5"></i> Pakta Integritas
                </a>
                <a href="{{ route('admin_hackaton.submissions.index', $session) }}" class="border-2 border-gray-950 bg-white hover:bg-gray-100 text-gray-950 text-xs font-bold uppercase tracking-wider px-4 py-2.5">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar
                </a>
            </div>
        </div>

        {{-- Status & Kontrol Utama Proposal (Admin) --}}
        @php
            $rawStatus = is_object($submission->status) ? $submission->status->value : $submission->status;
            $statusBadge = match ($rawStatus) {
                'draft' => 'bg-amber-100 text-amber-900 border-amber-300',
                'diajukan' => 'bg-blue-100 text-blue-900 border-blue-400',
                'menunggu_direview' => 'bg-indigo-100 text-indigo-900 border-indigo-300',
                'sedang_direview' => 'bg-purple-100 text-purple-900 border-purple-400',
                'perbaikan_diperlukan' => 'bg-rose-100 text-rose-900 border-rose-400',
                'proses_tahap_selanjutnya' => 'bg-emerald-100 text-emerald-900 border-emerald-400',
                'selesai' => 'bg-gray-950 text-white border-gray-950',
                default => 'bg-gray-100 text-gray-800 border-gray-300',
            };
            $statusLabel = match ($rawStatus) {
                'draft' => 'DRAFT (Belum Diajukan / Form Terbuka)',
                'diajukan' => 'DIAJUKAN (Menunggu Evaluasi Admin / Reviewer)',
                'menunggu_direview' => 'MENUNGGU DIREVIEW',
                'sedang_direview' => 'SEDANG DIREVIEW',
                'perbaikan_diperlukan' => 'PERBAIKAN DIPERLUKAN (Revisi Pengusul)',
                'proses_tahap_selanjutnya' => 'PROSES TAHAP SELANJUTNYA',
                'selesai' => 'SELESAI',
                default => ucfirst(str_replace('_', ' ', $rawStatus ?? '-')),
            };
        @endphp
        <div class="border-2 border-gray-950 bg-white p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-sm">
            <div class="space-y-1">
                <span class="text-[10px] font-black uppercase tracking-widest text-gray-500">Status Proposal Keseluruhan</span>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center px-3 py-1 text-xs font-black uppercase tracking-wider border {{ $statusBadge }}">
                        <i class="fas fa-circle text-[8px] mr-1.5 opacity-80"></i> {{ $statusLabel }}
                    </span>
                    <span class="text-xs text-gray-600">
                        &bull; ID Proposal: <strong>#{{ $submission->id }}</strong>
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <button type="button" @click="showEditOverallStatusModal = true"
                    class="border-2 border-gray-950 bg-gray-950 hover:bg-gray-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2 transition inline-flex items-center shadow-sm">
                    <i class="fas fa-sliders-h mr-1.5"></i> Ubah Status Proposal
                </button>
            </div>
        </div>

        {{-- Modal Ubah Status Proposal Keseluruhan --}}
        <div x-show="showEditOverallStatusModal" x-cloak
            class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-sm">
            <div class="bg-white border-2 border-gray-950 max-w-lg w-full p-6 space-y-4 shadow-2xl"
                @click.away="showEditOverallStatusModal = false">
                <div class="flex items-center justify-between border-b-2 border-gray-950 pb-3">
                    <h3 class="font-black text-gray-950 text-base uppercase tracking-wider flex items-center gap-2">
                        <i class="fas fa-sliders-h"></i> Ubah Status Proposal
                    </h3>
                    <button type="button" @click="showEditOverallStatusModal = false" class="text-gray-500 hover:text-gray-950 font-bold text-sm">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form action="{{ route('admin_hackaton.submissions.updateStatus', [$session, $submission]) }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block font-bold uppercase tracking-wider text-gray-800 mb-1">Pilih Status Baru *</label>
                        <select name="status" class="w-full border-2 border-gray-950 px-3 py-2 bg-white font-bold focus:outline-none">
                            <option value="draft" {{ $rawStatus === 'draft' ? 'selected' : '' }}>DRAFT (Kembalikan ke Belum Diajukan / Buka Kunci Edit)</option>
                            <option value="diajukan" {{ $rawStatus === 'diajukan' ? 'selected' : '' }}>DIAJUKAN (Sudah Submit / Kunci Form)</option>
                            <option value="perbaikan_diperlukan" {{ $rawStatus === 'perbaikan_diperlukan' ? 'selected' : '' }}>PERBAIKAN DIPERLUKAN (Buka Kunci untuk Revisi)</option>
                            <option value="menunggu_direview" {{ $rawStatus === 'menunggu_direview' ? 'selected' : '' }}>MENUNGGU DIREVIEW</option>
                            <option value="sedang_direview" {{ $rawStatus === 'sedang_direview' ? 'selected' : '' }}>SEDANG DIREVIEW</option>
                            <option value="proses_tahap_selanjutnya" {{ $rawStatus === 'proses_tahap_selanjutnya' ? 'selected' : '' }}>PROSES TAHAP SELANJUTNYA</option>
                            <option value="selesai" {{ $rawStatus === 'selesai' ? 'selected' : '' }}>SELESAI (Final)</option>
                        </select>
                    </div>

                    <div class="border-2 border-amber-300 bg-amber-50 p-3 space-y-1.5">
                        <label class="flex items-start gap-2 cursor-pointer font-bold text-gray-900">
                            <input type="checkbox" name="unlock_tahap" value="1" checked class="mt-0.5">
                            <span>Buka kunci formulir pengisian tahap bagi pengusul</span>
                        </label>
                        <p class="text-[11px] text-gray-600 pl-5">
                            Jika dicentang dan status diubah ke <strong>Draft</strong> atau <strong>Perbaikan</strong>, seluruh formulir tahap yang berstatus Diajukan otomatis dibuka kembali agar pengusul bisa mengedit data yang kurang.
                        </p>
                    </div>

                    <div>
                        <label class="block font-bold uppercase tracking-wider text-gray-800 mb-1">Catatan Perubahan Status (Opsional)</label>
                        <textarea name="catatan" rows="3" class="w-full border-2 border-gray-950 px-3 py-2 bg-white focus:outline-none"
                            placeholder="Tuliskan alasan perubahan status..."></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-200">
                        <button type="button" @click="showEditOverallStatusModal = false"
                            class="border-2 border-gray-300 bg-white hover:bg-gray-100 text-gray-800 font-bold px-4 py-2 uppercase tracking-wider">
                            Batal
                        </button>
                        <button type="submit"
                            class="border-2 border-gray-950 bg-gray-950 hover:bg-gray-800 text-white font-bold px-5 py-2 uppercase tracking-wider">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Tracker Tahapan Horizontal --}}
        <div class="border-2 border-gray-950 bg-white p-6">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-4">Linimasa Progres Tahapan (Klik tahap untuk melihat isian & berkas)</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($sortedSubmissionTahap as $st)
                    @php
                        $tk = $st->tahap->tahap_ke ?? $loop->iteration;
                        $tracking = $st->getTrackingStatus($hasReviewer ?? false);
                        $fVals = $st->loadedFieldValues ?? collect();
                        $totalFieldsCount = $st->tahap?->fields?->count() ?? 0;
                        $filledFieldsCount = $fVals->filter(fn($fv) => filled($fv->value))->count();
                        $boxBg = match ($tracking['key']) {
                            'lolos' => 'border-emerald-600 bg-emerald-50 text-emerald-900',
                            'perbaikan' => 'border-amber-500 bg-amber-50 text-amber-900',
                            'sedang_direview' => 'border-purple-600 bg-purple-50 text-purple-900',
                            'menunggu_review' => 'border-blue-600 bg-blue-50 text-blue-900',
                            'draft' => 'border-amber-400 bg-amber-50/50 text-amber-800',
                            default => 'border-gray-300 bg-gray-50 text-gray-600'
                        };
                    @endphp
                    <button type="button" @click="activeTahapTab = {{ (int) $tk }}"
                        class="text-left border-2 p-4 flex items-start gap-3 transition hover:border-gray-950 {{ $boxBg }}"
                        :class="activeTahapTab === {{ (int) $tk }} ? 'ring-2 ring-gray-950 border-gray-950' : ''">
                        <span class="w-8 h-8 rounded-none bg-gray-950 text-white font-black text-sm flex items-center justify-center shrink-0">
                            {{ $tk }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold uppercase tracking-wider truncate">Tahap {{ $tk }}: {{ $st->tahap->nama_tahap }}</p>
                            <p class="font-black text-sm mt-0.5">{{ $tracking['label'] }}</p>
                            <p class="text-[11px] font-semibold mt-1 opacity-80">
                                <i class="fas fa-tasks mr-1"></i> {{ $filledFieldsCount }} / {{ $totalFieldsCount }} isian terisi
                            </p>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Identitas Produk & Anggota Tim --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Identitas Produk --}}
            <div class="border-2 border-gray-950 bg-white p-6 space-y-4">
                <div class="border-b border-gray-200 pb-3 flex items-center justify-between">
                    <h2 class="font-bold text-gray-950 uppercase tracking-wider text-xs flex items-center gap-2">
                        <i class="fas fa-id-card"></i> Identitas Tim & Produk
                    </h2>
                    @if ($submission->identitasIsComplete())
                        <span class="text-[10px] font-bold bg-emerald-100 text-emerald-800 px-2 py-0.5 border border-emerald-300">Lengkap</span>
                    @else
                        <span class="text-[10px] font-bold bg-amber-100 text-amber-800 px-2 py-0.5 border border-amber-300">Belum Lengkap</span>
                    @endif
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <span class="font-bold text-gray-500 uppercase tracking-wider text-[10px]">Nama Produk / Inovasi</span>
                        <p class="font-bold text-gray-950 text-sm mt-0.5">{{ $submission->identitas?->nama_produk ?? '— Belum diisi —' }}</p>
                    </div>
                    <div>
                        <span class="font-bold text-gray-500 uppercase tracking-wider text-[10px]">Skema</span>
                        <p class="font-medium text-gray-800 mt-0.5">{{ $submission->identitas?->skema_inovasi ?? '— Belum dipilih —' }}</p>
                    </div>
                    @if ($submission->tema)
                        <div>
                            <span class="font-bold text-gray-500 uppercase tracking-wider text-[10px]">Fokus Tema Inovasi</span>
                            @php
                                $isDFarm = $submission->kategori === 'd-farm' || str_contains($submission->tema, 'D-FARM');
                            @endphp
                            <div class="mt-1">
                                <span class="inline-flex items-center px-2.5 py-1 text-xs font-black {{ $isDFarm ? 'bg-amber-100 text-amber-950 border border-amber-300' : 'bg-rose-100 text-rose-950 border border-rose-300' }}">
                                    <i class="fas {{ $isDFarm ? 'fa-wheat-awn' : 'fa-heart-pulse' }} mr-1.5"></i>
                                    {{ $isDFarm ? 'D-FARM' : 'D-MARC' }} — {{ $submission->tema_label ?? $submission->tema }}
                                </span>
                            </div>
                        </div>
                    @endif
                    <div>
                        <span class="font-bold text-gray-500 uppercase tracking-wider text-[10px]">Bidang Utama</span>
                        <p class="font-medium text-gray-800 mt-0.5">{{ $submission->identitas?->bidang_utama_produk ?? '— Belum diisi —' }}</p>
                    </div>
                </div>
            </div>

            {{-- Anggota Tim --}}
            <div class="border-2 border-gray-950 bg-white p-6 lg:col-span-2 space-y-4">
                <div class="border-b border-gray-200 pb-3 flex items-center justify-between">
                    <h2 class="font-bold text-gray-950 uppercase tracking-wider text-xs flex items-center gap-2">
                        <i class="fas fa-users"></i> Anggota Tim ({{ $submission->members->count() }} Orang)
                    </h2>
                    <button type="button" @click="showAddMember = !showAddMember" class="text-xs font-bold bg-gray-950 text-white px-3 py-1 uppercase hover:bg-gray-800">
                        <i class="fas fa-user-plus mr-1"></i> Tambah Anggota
                    </button>
                </div>

                {{-- Form Tambah Anggota oleh Admin --}}
                <div x-show="showAddMember" x-cloak class="border-2 border-dashed border-gray-950 bg-amber-50 p-4 space-y-3">
                    <form action="{{ route('admin_hackaton.submissions.members.store', [$session, $submission]) }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <label class="block font-bold mb-1">Nama Lengkap *</label>
                                <input type="text" name="nama_lengkap" required class="w-full border-2 border-gray-950 px-2.5 py-1.5 bg-white">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">NIM / NIP / NIK *</label>
                                <input type="text" name="nik_nim_nip" required class="w-full border-2 border-gray-950 px-2.5 py-1.5 bg-white">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Tipe Anggota *</label>
                                <select name="tipe_anggota" class="w-full border-2 border-gray-950 px-2.5 py-1.5 bg-white">
                                    <option value="mahasiswa">Mahasiswa</option>
                                    <option value="dosen">Dosen Internal UNJ</option>
                                    <option value="dosen_eksternal">Dosen Eksternal UNJ</option>
                                    <option value="DUDI">Mitra DUDI (Industri)</option>
                                    <option value="alumni">Alumni</option>
                                    <option value="tendik">Tendik</option>
                                    <option value="peneliti">Peneliti</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                            <div>
                                <label class="block font-bold mb-1">Peran IC *</label>
                                <select name="peran_ic" class="w-full border-2 border-gray-950 px-2.5 py-1.5 bg-white">
                                    <option value="Hacker">Hacker (Teknis/Developer)</option>
                                    <option value="Hustler">Hustler (Bisnis/Manajemen)</option>
                                    <option value="Hipster">Hipster (Desain/UI/UX)</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block font-bold mb-1">Fakultas / Institusi</label>
                                <input type="text" name="institusi_fakultas" class="w-full border-2 border-gray-950 px-2.5 py-1.5 bg-white" placeholder="Contoh: Fakultas Teknik / PT Inovasi">
                            </div>
                        </div>

                        <div class="text-xs">
                            <label class="block font-bold mb-1">Deskripsi Tugas & Peran *</label>
                            <input type="text" name="deskripsi_peran" required class="w-full border-2 border-gray-950 px-2.5 py-1.5 bg-white" placeholder="Tugas spesifik dalam proyek Hackaton...">
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="showAddMember = false" class="px-3 py-1 font-bold text-xs">Batal</button>
                            <button type="submit" class="bg-gray-950 text-white px-4 py-1 text-xs font-bold uppercase">Tambah Anggota</button>
                        </div>
                    </form>
                </div>

                <div class="divide-y divide-gray-200">
                    @foreach ($submission->members as $m)
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-gray-950 text-sm">{{ $m->nama_lengkap }}</span>
                                    <span class="px-2 py-0.5 font-bold uppercase text-[10px] {{ $m->peran === 'Ketua' ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-gray-100 text-gray-700 border border-gray-300' }}">
                                        {{ $m->peran }}
                                    </span>
                                    <span class="px-1.5 py-0.5 font-black text-[10px] bg-purple-100 text-purple-900 border border-purple-300">
                                        {{ $m->peran_ic }}
                                    </span>
                                    <span class="px-1.5 py-0.5 text-[10px] border border-blue-200 bg-blue-50 text-blue-800">
                                        {{ $m->getTipeLabel() }}
                                    </span>
                                </div>
                                <p class="text-gray-500 mt-0.5 text-[11px]">
                                    {{ $m->nik_nim_nip ?? '-' }} • {{ $m->institusi_fakultas ?? '-' }}
                                    @if ($m->deskripsi_peran) — <em>{{ $m->deskripsi_peran }}</em>@endif
                                </p>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                @if ($m->approval_status === 'pending')
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">Menunggu</span>
                                    <form action="{{ route('admin_hackaton.submissions.members.approve', [$session, $submission, $m]) }}" method="POST" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="bg-emerald-600 text-white px-2 py-1 text-[10px] font-bold uppercase hover:bg-emerald-700">Approve</button>
                                    </form>
                                    <form action="{{ route('admin_hackaton.submissions.members.reject', [$session, $submission, $m]) }}" method="POST" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="bg-rose-600 text-white px-2 py-1 text-[10px] font-bold uppercase hover:bg-rose-700">Reject</button>
                                    </form>
                                @elseif ($m->approval_status === 'approved' || $m->approval_status === 'not_required')
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">Disetujui</span>
                                @else
                                    <span class="px-2 py-0.5 text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">Ditolak</span>
                                @endif

                                <button type="button"
                                    @click="openEditMember({{ $m->id }}, '{{ $m->peran }}', '{{ addslashes($m->nama_lengkap) }}', '{{ $m->nik_nim_nip }}', '{{ addslashes(str_replace(["\r", "\n"], ' ', $m->institusi_fakultas ?? '')) }}', '{{ $m->peran_ic }}', '{{ addslashes(str_replace(["\r", "\n"], ' ', $m->deskripsi_peran ?? '')) }}')"
                                    class="text-blue-600 hover:text-blue-800 p-1 text-xs font-bold" title="Edit Anggota / Peran IC">
                                    <i class="fas fa-edit"></i>
                                </button>

                                @if ($m->peran !== 'Ketua')
                                    <form action="{{ route('admin_hackaton.submissions.members.destroy', [$session, $submission, $m]) }}" method="POST" class="inline" onsubmit="return confirm('Hapus anggota ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-rose-600 p-1 hover:text-rose-800" title="Hapus">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Modal Edit Member (Admin) --}}
        <div x-show="showEditMemberModal" x-cloak
            class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-sm">
            <div class="bg-white border-2 border-gray-950 max-w-lg w-full p-6 space-y-4 shadow-xl"
                @click.away="showEditMemberModal = false">
                <div class="flex items-center justify-between border-b-2 border-gray-950 pb-3">
                    <h3 class="font-black text-gray-950 text-sm uppercase tracking-wider" x-text="editMemberPeran === 'Ketua' ? 'Ubah Data Ketua / Peran IC' : 'Ubah Data Anggota'"></h3>
                    <button type="button" @click="showEditMemberModal = false" class="text-gray-500 hover:text-gray-950 font-bold text-sm">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form :action="editMemberAction" method="POST" class="space-y-3 text-xs">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block font-bold text-gray-900 mb-1">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" x-model="editMemberName" required
                            class="w-full border-2 border-gray-950 px-3 py-2 text-xs bg-white">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-gray-900 mb-1">NIM / NIP / NIK</label>
                            <input type="text" name="nik_nim_nip" x-model="editMemberIdentifier"
                                class="w-full border-2 border-gray-950 px-3 py-2 text-xs bg-white">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-900 mb-1">Institusi / Fakultas</label>
                            <input type="text" name="institusi_fakultas" x-model="editMemberInstitusi"
                                class="w-full border-2 border-gray-950 px-3 py-2 text-xs bg-white">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-900 mb-1">Peran IC (Hacker / Hustler / Hipster) *</label>
                        <select name="peran_ic" x-model="editMemberPeranIc" required
                            class="w-full border-2 border-gray-950 px-3 py-2 text-xs bg-white font-bold">
                            <option value="Hacker">Hacker (Teknis / Developer)</option>
                            <option value="Hustler">Hustler (Bisnis / Manajerial)</option>
                            <option value="Hipster">Hipster (Desain / Kreatif)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-900 mb-1">Deskripsi Tugas Spesifik</label>
                        <textarea name="deskripsi_peran" x-model="editMemberDeskripsi" rows="2"
                            class="w-full border-2 border-gray-950 px-3 py-2 text-xs bg-white"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t-2 border-gray-100">
                        <button type="button" @click="showEditMemberModal = false"
                            class="px-3 py-1 font-bold text-xs uppercase border-2 border-gray-300 hover:bg-gray-100">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-4 py-1 bg-gray-950 hover:bg-gray-800 text-white font-bold text-xs uppercase">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Tabs Tahapan Evaluasi & Penilaian --}}
        <div class="space-y-4">
            <div class="flex flex-wrap border-b-2 border-gray-950">
                @foreach ($sortedSubmissionTahap as $st)
                    @php
                        $tk = (int) ($st->tahap->tahap_ke ?? $loop->iteration);
                        $fVals = $st->loadedFieldValues ?? collect();
                        $totalF = $st->tahap?->fields?->count() ?? 0;
                        $filledF = $fVals->filter(fn($fv) => filled($fv->value))->count();
                    @endphp
                    <button type="button" @click="activeTahapTab = {{ $tk }}"
                        class="px-5 py-3 text-xs font-black uppercase tracking-wider border-r-2 border-gray-950 transition flex items-center gap-2"
                        :class="activeTahapTab === {{ $tk }} ? 'bg-gray-950 text-white' : 'bg-white text-gray-700 hover:bg-gray-100'">
                        <span>Tahap {{ $tk }}: {{ $st->tahap->nama_tahap }}</span>
                        <span class="px-1.5 py-0.5 text-[10px] border"
                            :class="activeTahapTab === {{ $tk }} ? 'bg-amber-400 text-gray-950 border-amber-500' : 'bg-gray-100 text-gray-700 border-gray-300'">
                            {{ $filledF }}/{{ $totalF }}
                        </span>
                    </button>
                @endforeach
            </div>

            {{-- Tab Contents --}}
            @foreach ($sortedSubmissionTahap as $st)
                @php
                    $tk = (int) ($st->tahap->tahap_ke ?? $loop->iteration);
                @endphp
                <div x-show="activeTahapTab === {{ $tk }}" x-cloak class="space-y-6">

                    {{-- Form Keputusan Admin per Tahap --}}
                    <div class="border-2 border-gray-950 bg-white p-6 space-y-4">
                        <div class="border-b border-gray-200 pb-3 flex items-center justify-between flex-wrap gap-2">
                            <h3 class="font-bold text-gray-950 uppercase tracking-wider text-xs flex items-center gap-2">
                                <i class="fas fa-gavel"></i> Keputusan & Evaluasi Admin (Tahap {{ $tk }})
                            </h3>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold uppercase px-2 py-0.5 border border-black bg-gray-100">
                                    Admin: {{ ucfirst($st->admin_status) }}
                                </span>
                                <span class="text-xs font-bold uppercase px-2 py-0.5 border {{ $st->status === 'diajukan' ? 'border-blue-500 bg-blue-50 text-blue-800' : 'border-amber-500 bg-amber-50 text-amber-800' }}">
                                    Form: {{ ucfirst($st->status) }}
                                </span>
                            </div>
                        </div>

                        <form action="{{ route('admin_hackaton.submissions.updateTahapStatus', $st) }}" method="POST" class="space-y-4">
                            @csrf
                            @method('PATCH')

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                                <div>
                                    <label class="block font-bold mb-1 uppercase tracking-wider">Keputusan Status Admin *</label>
                                    <select name="admin_status" class="w-full border-2 border-gray-950 px-3 py-2 bg-white font-bold">
                                        <option value="menunggu" {{ $st->admin_status === 'menunggu' ? 'selected' : '' }}>MENUNGGU (Belum Diputuskan / Sedang Dievaluasi)</option>
                                        <option value="disetujui" {{ $st->admin_status === 'disetujui' ? 'selected' : '' }}>DISETUJUI / LOLOS (Buka Tahap Berikutnya)</option>
                                        <option value="perbaikan" {{ $st->admin_status === 'perbaikan' ? 'selected' : '' }}>PERBAIKAN (Kembalikan ke Pengusul untuk Revisi)</option>
                                        <option value="kembali_ke_draft">KEMBALIKAN KE DRAFT (Buka Kunci Pengisian / Batalkan Pengajuan)</option>
                                        <option value="selesai" {{ $st->admin_status === 'selesai' ? 'selected' : '' }}>SELESAI (Final Tahap)</option>
                                    </select>
                                    <p class="text-[11px] text-gray-500 mt-1">
                                        Pilih <strong>PERBAIKAN</strong> atau <strong>KEMBALIKAN KE DRAFT</strong> agar pengusul bisa mengedit data yang kurang.
                                    </p>
                                </div>

                                <div>
                                    <label class="block font-bold mb-1 uppercase tracking-wider">Status Pengisian Formulir (Pengusul)</label>
                                    <select name="tahap_status" class="w-full border-2 border-gray-950 px-3 py-2 bg-white font-bold">
                                        <option value="diajukan" {{ $st->status === 'diajukan' ? 'selected' : '' }}>Diajukan (Formulir Terkunci untuk Pengusul)</option>
                                        <option value="draft" {{ $st->status === 'draft' ? 'selected' : '' }}>Draft (Formulir Terbuka untuk Diedit Pengusul)</option>
                                        <option value="belum_diisi" {{ $st->status === 'belum_diisi' ? 'selected' : '' }}>Belum Diisi</option>
                                    </select>
                                    <p class="text-[11px] text-gray-500 mt-1">
                                        Status terkini: <strong>{{ ucfirst($st->status) }}</strong> @if($st->submitted_at) &bull; Diajukan: {{ $st->submitted_at->format('d/m/Y H:i') }} @endif
                                    </p>
                                </div>
                            </div>

                            <div class="text-xs">
                                <label class="block font-bold mb-1 uppercase tracking-wider">Catatan Admin / Feedback untuk Pengusul</label>
                                <textarea name="catatan_admin" rows="3" class="w-full border-2 border-gray-950 px-3 py-2 bg-white focus:outline-none"
                                    placeholder="Tuliskan catatan perbaikan atau feedback kelulusan...">{{ old('catatan_admin', $st->catatan_admin) }}</textarea>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-gray-100">
                                <div>
                                    @if ($st->status === 'diajukan')
                                        <button type="submit" name="admin_status" value="kembali_ke_draft"
                                            onclick="return confirm('Apakah Anda yakin ingin mengembalikan Tahap {{ $tk }} ke status DRAFT? Pengusul akan dapat mengedit kembali formulir tahap ini.')"
                                            class="inline-flex items-center gap-1.5 border-2 border-amber-500 bg-amber-400 hover:bg-amber-500 text-gray-950 px-4 py-2 text-xs font-bold uppercase tracking-wider transition shadow-sm">
                                            <i class="fas fa-undo"></i> Buka Kunci / Kembalikan ke Draft
                                        </button>
                                    @endif
                                </div>

                                <button type="submit" class="bg-gray-950 text-white px-5 py-2.5 text-xs font-bold uppercase tracking-wider hover:bg-gray-800 transition">
                                    Simpan Keputusan Tahap {{ $tk }}
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Penugasan Reviewer & Hasil Evaluasi Khusus Tahap {{ $tk }} (Mendukung Multiple Reviewer per Jenis) --}}
                    @php
                        $tAdminAssigns = $assignmentsByTahap[$st->hackaton_tahap_id]['administratif'] ?? collect();
                        $tSubAssigns = $assignmentsByTahap[$st->hackaton_tahap_id]['substantif'] ?? collect();
                        $tAdminAssignedIds = $tAdminAssigns->pluck('user_id')->all();
                        $tSubAssignedIds = $tSubAssigns->pluck('user_id')->all();
                        $tAdminReviews = $adminReviewsByTahap[$st->hackaton_tahap_id] ?? collect();
                        $tSubReviews = $substantifReviewsByTahap[$st->hackaton_tahap_id] ?? collect();
                        $tAdminReviewedIds = $tAdminReviews->pluck('reviewer_id')->all();
                        $tSubReviewedIds = $tSubReviews->pluck('reviewer_id')->all();
                    @endphp
                    <div x-data="{ showAssignTahap: false }" class="border-2 border-gray-950 bg-white p-6 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 pb-3">
                            <div>
                                <h3 class="font-bold text-gray-950 uppercase tracking-wider text-xs flex items-center gap-2">
                                    <i class="fas fa-clipboard-check"></i> Penugasan &amp; Hasil Reviewer — Tahap {{ $tk }}: {{ $st->tahap->nama_tahap }}
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">Penugasan reviewer khusus untuk <strong>Tahap {{ $tk }}</strong> (dapat memilih lebih dari 1 reviewer untuk Administratif maupun Substantif).</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $st->hackaton_tahap_id]) }}"
                                    class="text-xs font-bold border border-gray-950 bg-white hover:bg-gray-100 text-gray-950 px-3 py-1.5 uppercase transition">
                                    <i class="fas fa-sliders-h mr-1"></i> Rubrik Tahap {{ $tk }}
                                </a>
                                <button type="button" @click="showAssignTahap = !showAssignTahap"
                                    class="text-xs font-bold bg-gray-950 text-white px-3 py-1.5 uppercase hover:bg-gray-800 transition">
                                    <i class="fas fa-user-tag mr-1"></i> Atur Reviewer Tahap {{ $tk }}
                                </button>
                            </div>
                        </div>

                        {{-- Form Penugasan Multiple Reviewer per Tahap --}}
                        <div x-show="showAssignTahap" x-cloak class="border-2 border-dashed border-gray-950 bg-amber-50 p-5">
                            <form action="{{ route('admin_hackaton.submissions.assignReviewer', [$session, $submission]) }}" method="POST" class="space-y-4">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="hackaton_tahap_id" value="{{ $st->hackaton_tahap_id }}">

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                                    <div>
                                        <label class="block font-black uppercase tracking-wider text-gray-900 mb-1.5">
                                            Reviewer Administratif (Kelengkapan Berkas) — Tahap {{ $tk }}
                                        </label>
                                        <div class="max-h-56 overflow-y-auto border-2 border-gray-950 bg-white divide-y divide-gray-100">
                                            @forelse ($availableReviewers as $rev)
                                                @php
                                                    $checked = in_array($rev->id, $tAdminAssignedIds);
                                                    $alreadyReviewed = in_array($rev->id, $tAdminReviewedIds);
                                                @endphp
                                                <label class="flex items-center gap-2.5 px-3 py-2 cursor-pointer hover:bg-amber-50">
                                                    <input type="checkbox" name="administratif_reviewer_ids[]" value="{{ $rev->id }}"
                                                        {{ $checked ? 'checked' : '' }}
                                                        class="w-4 h-4 border-2 border-gray-950">
                                                    <div class="min-w-0 flex-1">
                                                        <p class="font-bold text-gray-900 truncate">
                                                            {{ $rev->name }}
                                                            @if ($alreadyReviewed)
                                                                <span class="ml-1 text-[10px] font-black text-emerald-700">(Sudah Review)</span>
                                                            @endif
                                                        </p>
                                                        <p class="text-[10px] text-gray-500 truncate">{{ $rev->email }}</p>
                                                    </div>
                                                </label>
                                            @empty
                                                <p class="p-3 text-gray-400 italic">Belum ada akun reviewer tersedia.</p>
                                            @endforelse
                                        </div>
                                        <p class="text-[11px] text-gray-600 mt-1">Centang satu atau lebih reviewer untuk Review Administratif Tahap {{ $tk }}.</p>
                                    </div>

                                    <div>
                                        <label class="block font-black uppercase tracking-wider text-gray-900 mb-1.5">
                                            Reviewer Substantif (Penilaian K1–K5) — Tahap {{ $tk }}
                                        </label>
                                        <div class="max-h-56 overflow-y-auto border-2 border-gray-950 bg-white divide-y divide-gray-100">
                                            @forelse ($availableReviewers as $rev)
                                                @php
                                                    $subAssignRow = $tSubAssigns->firstWhere('user_id', $rev->id);
                                                    $checked = in_array($rev->id, $tSubAssignedIds);
                                                    $alreadyReviewed = in_array($rev->id, $tSubReviewedIds);
                                                @endphp
                                                <label class="flex items-center gap-2.5 px-3 py-2 cursor-pointer hover:bg-amber-50">
                                                    <input type="checkbox" name="substantif_reviewer_ids[]" value="{{ $rev->id }}"
                                                        {{ $checked ? 'checked' : '' }}
                                                        class="w-4 h-4 border-2 border-gray-950">
                                                    <div class="min-w-0 flex-1">
                                                        <p class="font-bold text-gray-900 truncate">
                                                            {{ $rev->name }}
                                                            @if ($subAssignRow?->hasConflict())
                                                                <span class="ml-1 text-[10px] font-black text-rose-700">(Konflik)</span>
                                                            @elseif ($alreadyReviewed)
                                                                <span class="ml-1 text-[10px] font-black text-indigo-700">(Sudah Nilai)</span>
                                                            @endif
                                                        </p>
                                                        <p class="text-[10px] text-gray-500 truncate">{{ $rev->email }}</p>
                                                    </div>
                                                </label>
                                            @empty
                                                <p class="p-3 text-gray-400 italic">Belum ada akun reviewer tersedia.</p>
                                            @endforelse
                                        </div>
                                        <p class="text-[11px] text-gray-600 mt-1">Centang satu atau lebih reviewer untuk Penilaian Substantif Tahap {{ $tk }}.</p>
                                    </div>
                                </div>

                                <div class="flex justify-end gap-2 pt-2 border-t border-amber-200">
                                    <button type="button" @click="showAssignTahap = false" class="px-3 py-1.5 text-xs font-bold uppercase">Batal</button>
                                    <button type="submit" class="bg-gray-950 text-white px-4 py-1.5 text-xs font-bold uppercase hover:bg-gray-800">Simpan Penugasan Tahap {{ $tk }}</button>
                                </div>
                            </form>
                        </div>

                        {{-- Ringkasan Reviewer untuk Tahap ini --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                            {{-- Administratif --}}
                            <div class="border-2 border-gray-950 p-4 bg-gray-50 space-y-2.5">
                                <div class="flex items-center justify-between border-b border-gray-200 pb-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-gray-500">Review Administratif · Tahap {{ $tk }} ({{ $tAdminAssigns->count() }} Reviewer)</span>
                                    @if ($tAdminReviews->isNotEmpty())
                                        <span class="px-2 py-0.5 text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            Rata-rata: {{ number_format($tAdminReviews->avg('persentase'), 1) }}%
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-600">Belum Dinilai</span>
                                    @endif
                                </div>
                                @forelse ($tAdminAssigns as $assign)
                                    @php
                                        $revResult = $tAdminReviews->firstWhere('reviewer_id', $assign->user_id);
                                    @endphp
                                    <div class="flex items-center justify-between gap-2 bg-white border border-gray-200 px-3 py-2">
                                        <div class="min-w-0">
                                            <p class="font-bold text-gray-950 truncate">{{ $assign->reviewer->name ?? '-' }}</p>
                                            <p class="text-[10px] text-gray-500 truncate">{{ $assign->reviewer->email ?? '-' }}</p>
                                        </div>
                                        @if ($revResult)
                                            <span class="shrink-0 px-2 py-0.5 text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                {{ $revResult->terpenuhi_count }}/{{ $revResult->total_items }} ({{ number_format($revResult->persentase, 1) }}%)
                                            </span>
                                        @else
                                            <span class="shrink-0 px-2 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">Menunggu</span>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-gray-400 italic">Belum ada reviewer administratif di Tahap {{ $tk }}.</p>
                                @endforelse
                            </div>

                            {{-- Substantif --}}
                            <div class="border-2 border-gray-950 p-4 bg-gray-50 space-y-2.5">
                                <div class="flex items-center justify-between border-b border-gray-200 pb-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-gray-500">Penilaian Substantif · Tahap {{ $tk }} ({{ $tSubAssigns->count() }} Reviewer)</span>
                                    @if ($tSubReviews->isNotEmpty())
                                        <span class="px-2 py-0.5 text-[10px] font-black bg-gray-950 text-white">
                                            Rata-rata NP: {{ number_format($tSubReviews->avg('total_nilai'), 2) }} / 100
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-gray-200 text-gray-600">Belum Dinilai</span>
                                    @endif
                                </div>
                                @forelse ($tSubAssigns as $assign)
                                    @php
                                        $revResult = $tSubReviews->firstWhere('reviewer_id', $assign->user_id);
                                    @endphp
                                    <div class="bg-white border border-gray-200 px-3 py-2 space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="font-bold text-gray-950 truncate">{{ $assign->reviewer->name ?? '-' }}</p>
                                                <p class="text-[10px] text-gray-500 truncate">{{ $assign->reviewer->email ?? '-' }}</p>
                                            </div>
                                            @if ($revResult)
                                                <span class="shrink-0 px-2 py-0.5 text-[10px] font-black bg-gray-950 text-white">
                                                    NP: {{ number_format($revResult->total_nilai, 2) }}
                                                </span>
                                            @elseif ($assign->hasConflict())
                                                <span class="shrink-0 px-2 py-0.5 text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-300">Konflik</span>
                                            @else
                                                <span class="shrink-0 px-2 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">Menunggu</span>
                                            @endif
                                        </div>
                                        @if ($assign->hasConflict() && $assign->konflik_alasan)
                                            <p class="text-[10px] text-rose-700 bg-rose-50 px-2 py-1 border border-rose-200">
                                                <strong>Alasan:</strong> {{ $assign->konflik_alasan }}
                                            </p>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-gray-400 italic">Belum ada reviewer substantif di Tahap {{ $tk }}.</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- Detail Hasil Review Administratif per Reviewer --}}
                        @foreach ($tAdminReviews as $tAdminReview)
                            <div x-data="{ openAdminDetail: false }" class="border-2 border-gray-300 bg-white">
                                <button type="button" @click="openAdminDetail = !openAdminDetail"
                                    class="w-full px-4 py-3 bg-gray-100 hover:bg-gray-200 flex items-center justify-between text-xs font-black uppercase tracking-wider text-gray-900 transition">
                                    <span><i class="fas fa-list-check mr-1.5"></i> Detail Administratif · {{ $tAdminReview->reviewer->name ?? 'Reviewer' }} ({{ $tAdminReview->terpenuhi_count }}/{{ $tAdminReview->total_items }} — {{ number_format($tAdminReview->persentase, 1) }}%)</span>
                                    <i class="fas" :class="openAdminDetail ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                </button>
                                <div x-show="openAdminDetail" x-cloak class="p-4 space-y-3">
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-left border-collapse text-xs">
                                            <thead>
                                                <tr class="border-b-2 border-gray-950 bg-gray-50 uppercase text-[10px] text-gray-600">
                                                    <th class="p-2.5 w-10 text-center">No</th>
                                                    <th class="p-2.5">Komponen</th>
                                                    <th class="p-2.5 w-20 text-center">Sifat</th>
                                                    <th class="p-2.5 w-24 text-center">Kelengkapan</th>
                                                    <th class="p-2.5">Catatan</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-200">
                                                @foreach ($st->tahap->adminChecklistItems as $cItem)
                                                    @php
                                                        $ans = $tAdminReview->items->firstWhere('hackaton_admin_checklist_item_id', $cItem->id);
                                                    @endphp
                                                    <tr>
                                                        <td class="p-2.5 text-center font-bold">{{ $cItem->urutan }}</td>
                                                        <td class="p-2.5">
                                                            <div class="font-bold text-gray-900">{{ $cItem->komponen }}</div>
                                                            <div class="text-[11px] text-gray-500">{{ $cItem->ketentuan }}</div>
                                                        </td>
                                                        <td class="p-2.5 text-center">
                                                            <span class="px-2 py-0.5 text-[10px] font-bold uppercase {{ $cItem->sifat === 'wajib' ? 'bg-rose-100 text-rose-800' : 'bg-gray-100 text-gray-700' }}">
                                                                {{ $cItem->sifat }}
                                                            </span>
                                                        </td>
                                                        <td class="p-2.5 text-center">
                                                            @if ($ans?->is_ada)
                                                                <span class="px-2 py-0.5 text-[10px] font-black bg-emerald-100 text-emerald-800">ADA</span>
                                                            @else
                                                                <span class="px-2 py-0.5 text-[10px] font-black bg-rose-100 text-rose-800">TIDAK</span>
                                                            @endif
                                                        </td>
                                                        <td class="p-2.5 text-gray-700">{{ $ans?->catatan ?: '—' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    @if ($tAdminReview->catatan_umum)
                                        <div class="p-3 bg-gray-50 border border-gray-200 text-xs">
                                            <span class="font-bold text-gray-900">Catatan Umum Reviewer:</span> {{ $tAdminReview->catatan_umum }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        {{-- Detail Hasil Penilaian Substantif per Reviewer --}}
                        @foreach ($tSubReviews as $tSubReview)
                            @php
                                $tSubSummary = $substantifSummariesByReviewId[$tSubReview->id] ?? null;
                            @endphp
                            @if ($tSubSummary)
                                <div x-data="{ openSubDetail: false }" class="border-2 border-gray-300 bg-white">
                                    <button type="button" @click="openSubDetail = !openSubDetail"
                                        class="w-full px-4 py-3 bg-gray-100 hover:bg-gray-200 flex items-center justify-between text-xs font-black uppercase tracking-wider text-gray-900 transition">
                                        <span><i class="fas fa-star text-amber-500 mr-1.5"></i> Detail Substantif · {{ $tSubReview->reviewer->name ?? 'Reviewer' }} (NP: {{ number_format($tSubSummary['total_nilai'], 2) }} / 100 · Skala 4: {{ number_format($tSubSummary['rata_rata_skala_4'], 2) }})</span>
                                        <i class="fas" :class="openSubDetail ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                                    </button>
                                    <div x-show="openSubDetail" x-cloak class="p-4 space-y-4">
                                        <div class="overflow-x-auto">
                                            <table class="w-full text-left border-collapse text-xs">
                                                <thead>
                                                    <tr class="border-b-2 border-gray-950 bg-gray-50 uppercase text-[10px] text-gray-600">
                                                        <th class="p-2.5">Kriteria</th>
                                                        <th class="p-2.5 text-center">Bobot</th>
                                                        <th class="p-2.5 text-center">Skor / Maks</th>
                                                        <th class="p-2.5 text-center">Rata-rata (1–4)</th>
                                                        <th class="p-2.5 text-center">Kontribusi (%)</th>
                                                        <th class="p-2.5">Catatan Kriteria</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-200">
                                                    @foreach ($st->tahap->substantifKriterias as $k)
                                                        @php
                                                            $ks = $tSubSummary['per_kriteria'][$k->id] ?? null;
                                                            $kNote = $tSubReview->notes->firstWhere('hackaton_substantif_kriteria_id', $k->id)?->catatan;
                                                        @endphp
                                                        <tr>
                                                            <td class="p-2.5 font-bold text-gray-900">{{ $k->kode }} — {{ $k->nama }}</td>
                                                            <td class="p-2.5 text-center font-bold">{{ number_format($k->bobot, 1) }}%</td>
                                                            <td class="p-2.5 text-center">{{ $ks['sum'] ?? 0 }} / {{ $ks['max'] ?? 0 }}</td>
                                                            <td class="p-2.5 text-center font-semibold">{{ number_format($ks['avg_4'] ?? 0, 2) }}</td>
                                                            <td class="p-2.5 text-center font-black text-gray-950">{{ number_format($ks['kontribusi_100'] ?? 0, 2) }}%</td>
                                                            <td class="p-2.5 text-gray-700">{{ $kNote ?: '—' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                                <tfoot>
                                                    <tr class="border-t-2 border-gray-950 bg-gray-100 font-black">
                                                        <td class="p-2.5 uppercase">Total Nilai Proposal (NP)</td>
                                                        <td class="p-2.5 text-center">{{ number_format($st->tahap->substantifKriterias->sum('bobot'), 0) }}%</td>
                                                        <td class="p-2.5 text-center">—</td>
                                                        <td class="p-2.5 text-center">{{ number_format($tSubSummary['rata_rata_skala_4'], 2) }}</td>
                                                        <td class="p-2.5 text-center text-sm">{{ number_format($tSubSummary['total_nilai'], 2) }}</td>
                                                        <td class="p-2.5"></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                        @if ($tSubReview->catatan_akhir)
                                            <div class="p-3 bg-gray-50 border border-gray-200 text-xs">
                                                <span class="font-bold text-gray-900">Catatan Akhir Reviewer:</span> {{ $tSubReview->catatan_akhir }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    {{-- Isian Form Tahap (Field Values) --}}
                    <div class="border-2 border-gray-950 bg-white p-6 space-y-4">
                        <div class="border-b border-gray-200 pb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="font-bold text-gray-950 uppercase tracking-wider text-xs flex items-center gap-2">
                                    <i class="fas fa-file-invoice"></i> Berkas & Isian Pengusul (Tahap {{ $tk }}: {{ $st->tahap->nama_tahap }})
                                </h3>
                                @if ($st->submitted_at)
                                    <p class="text-[11px] text-emerald-700 font-semibold mt-0.5">
                                        <i class="fas fa-check-circle mr-1"></i> Disubmit pada: {{ $st->submitted_at->format('d M Y, H:i') }}
                                    </p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold px-2.5 py-1 border border-gray-300 bg-gray-100 text-gray-700 uppercase">
                                    Status Pengisian: {{ strtoupper($st->status) }}
                                </span>
                                <a href="{{ route('admin_hackaton.submissions.export_single_zip', [$session, $submission, 'tahap_id' => $st->hackaton_tahap_id]) }}"
                                    class="inline-flex items-center gap-1.5 border border-indigo-900 bg-indigo-700 hover:bg-indigo-800 text-white px-3 py-1 text-xs font-bold uppercase transition">
                                    <i class="fas fa-file-archive"></i> Export ZIP Tahap {{ $tk }}
                                </a>
                                <a href="{{ route('hackaton.team.tahap', [$submission, $st->hackaton_tahap_id]) }}" target="_blank"
                                    class="inline-flex items-center gap-1.5 border border-gray-950 bg-amber-100 hover:bg-amber-200 text-gray-950 px-3 py-1 text-xs font-bold uppercase transition">
                                    <i class="fas fa-external-link-alt"></i> Preview Form Tahap {{ $tk }}
                                </a>
                            </div>
                        </div>

                        @php
                            $fValues = $st->loadedFieldValues ?? collect();
                        @endphp

                        @if ($st->tahap->sections->isEmpty() && $st->tahap->unsectionedFields->isEmpty())
                            <p class="text-xs text-gray-400 italic">Belum ada field yang dikonfigurasi pada tahap ini.</p>
                        @endif

                        {{-- Sectioned Fields --}}
                        @foreach ($st->tahap->sections as $sec)
                            <div class="border-2 border-gray-200 overflow-hidden">
                                <div class="bg-gray-100 px-4 py-2 border-b border-gray-200 font-bold text-xs text-gray-900">
                                    {{ $sec->judul }}
                                </div>
                                <div class="divide-y divide-gray-100">
                                    @foreach ($sec->fields as $f)
                                        @php
                                            $valRow = $fValues[$f->id] ?? null;
                                            $val = $valRow?->value;
                                        @endphp
                                        <div class="p-4 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                                            <div class="font-bold text-gray-700">{{ $f->field_label }}</div>
                                            <div class="sm:col-span-2 text-gray-900">
                                                @if ($f->field_type === 'file' && $val)
                                                    @php
                                                        $fileUrl = asset('storage/' . $val);
                                                        $ext = strtolower(pathinfo($val, PATHINFO_EXTENSION));
                                                        $isPreviewable = in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg']);
                                                    @endphp
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        @if ($isPreviewable)
                                                            <button type="button"
                                                                @click="openFilePreview('{{ addslashes($fileUrl) }}', '{{ addslashes($f->field_label) }}')"
                                                                class="inline-flex items-center gap-1.5 font-bold bg-gray-950 text-white px-3 py-1.5 hover:bg-gray-800 transition">
                                                                <i class="fas fa-eye"></i> Preview Berkas
                                                            </button>
                                                        @endif
                                                        <a href="{{ $fileUrl }}" target="_blank" download class="inline-flex items-center gap-1.5 font-bold border border-blue-700 bg-blue-50 text-blue-800 px-3 py-1.5 hover:bg-blue-100 transition">
                                                            <i class="fas fa-download"></i> Unduh Berkas ({{ strtoupper($ext ?: 'FILE') }})
                                                        </a>
                                                    </div>
                                                @elseif ($f->field_type === 'url' && $val)
                                                    <a href="{{ $val }}" target="_blank" class="inline-flex items-center gap-1.5 font-bold text-blue-700 hover:underline break-all">
                                                        <i class="fas fa-external-link-alt"></i> {{ $val }}
                                                    </a>
                                                @elseif (filled($val))
                                                    <p class="whitespace-pre-line leading-relaxed">{{ $val }}</p>
                                                @else
                                                    <span class="text-gray-400 italic">— Belum diisi —</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        {{-- Unsectioned Fields --}}
                        @if ($st->tahap->unsectionedFields->isNotEmpty())
                            <div class="border-2 border-gray-200 overflow-hidden">
                                <div class="bg-gray-100 px-4 py-2 border-b border-gray-200 font-bold text-xs text-gray-900">
                                    Field Umum / Lainnya
                                </div>
                                <div class="divide-y divide-gray-100">
                                    @foreach ($st->tahap->unsectionedFields as $f)
                                        @php
                                            $valRow = $fValues[$f->id] ?? null;
                                            $val = $valRow?->value;
                                        @endphp
                                        <div class="p-4 grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                                            <div class="font-bold text-gray-700">{{ $f->field_label }}</div>
                                            <div class="sm:col-span-2 text-gray-900">
                                                @if ($f->field_type === 'file' && $val)
                                                    @php
                                                        $fileUrl = asset('storage/' . $val);
                                                        $ext = strtolower(pathinfo($val, PATHINFO_EXTENSION));
                                                        $isPreviewable = in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg']);
                                                    @endphp
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        @if ($isPreviewable)
                                                            <button type="button"
                                                                @click="openFilePreview('{{ addslashes($fileUrl) }}', '{{ addslashes($f->field_label) }}')"
                                                                class="inline-flex items-center gap-1.5 font-bold bg-gray-950 text-white px-3 py-1.5 hover:bg-gray-800 transition">
                                                                <i class="fas fa-eye"></i> Preview Berkas
                                                            </button>
                                                        @endif
                                                        <a href="{{ $fileUrl }}" target="_blank" download class="inline-flex items-center gap-1.5 font-bold border border-blue-700 bg-blue-50 text-blue-800 px-3 py-1.5 hover:bg-blue-100 transition">
                                                            <i class="fas fa-download"></i> Unduh Berkas ({{ strtoupper($ext ?: 'FILE') }})
                                                        </a>
                                                    </div>
                                                @elseif ($f->field_type === 'url' && $val)
                                                    <a href="{{ $val }}" target="_blank" class="inline-flex items-center gap-1.5 font-bold text-blue-700 hover:underline break-all">
                                                        <i class="fas fa-external-link-alt"></i> {{ $val }}
                                                    </a>
                                                @elseif (filled($val))
                                                    <p class="whitespace-pre-line leading-relaxed">{{ $val }}</p>
                                                @else
                                                    <span class="text-gray-400 italic">— Belum diisi —</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Modal Preview Berkas --}}
        <div x-show="showFilePreviewModal" x-cloak
            class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-gray-950/70 backdrop-blur-sm">
            <div class="bg-white border-2 border-gray-950 max-w-5xl w-full overflow-hidden flex flex-col max-h-[90vh]"
                @click.away="showFilePreviewModal = false">
                <div class="flex items-center justify-between border-b-2 border-gray-950 bg-gray-100 px-5 py-3">
                    <h3 class="font-black text-gray-950 text-sm uppercase tracking-wider truncate" x-text="'Preview Berkas: ' + previewFileLabel"></h3>
                    <div class="flex items-center gap-2">
                        <a :href="previewFileUrl" target="_blank" class="bg-gray-950 text-white px-3 py-1 text-xs font-bold uppercase hover:bg-gray-800">
                            <i class="fas fa-external-link-alt mr-1"></i> Buka di Tab Baru
                        </a>
                        <button type="button" @click="showFilePreviewModal = false" class="text-gray-600 hover:text-gray-950 font-bold text-sm px-2 py-1">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="p-4 bg-gray-50 flex-1 overflow-auto flex items-center justify-center min-h-[65vh]">
                    <template x-if="previewFileType === 'pdf'">
                        <iframe :src="previewFileUrl" class="w-full h-[70vh] border border-gray-300 bg-white"></iframe>
                    </template>
                    <template x-if="previewFileType === 'image'">
                        <img :src="previewFileUrl" :alt="previewFileLabel" class="max-h-[70vh] max-w-full object-contain border border-gray-300 bg-white">
                    </template>
                    <template x-if="previewFileType === 'other'">
                        <div class="text-center space-y-3 p-8">
                            <p class="text-sm text-gray-700 font-semibold">Format berkas ini tidak dapat ditampilkan langsung di dalam browser.</p>
                            <a :href="previewFileUrl" target="_blank" download class="inline-flex items-center gap-2 bg-gray-950 text-white px-4 py-2 text-xs font-bold uppercase">
                                <i class="fas fa-download"></i> Unduh Berkas
                            </a>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
@endsection
