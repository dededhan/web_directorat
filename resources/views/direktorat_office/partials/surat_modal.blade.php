{{-- Shared Modal: Detail & Print Preview Surat Resmi Kampus --}}
<div x-show="detailModalOpen"
     x-cloak
     @keydown.escape.window="detailModalOpen = false"
     class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-xs">
    <div @click.away="detailModalOpen = false"
         class="relative w-full max-w-4xl overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-6 py-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="rounded-md bg-[#186862]/10 px-2.5 py-0.5 text-xs font-bold text-[#186862]" x-text="selectedLetter?.kode_tracking"></span>
                    <span class="text-xs font-medium text-slate-500" x-text="selectedLetter?.jenis_surat"></span>
                </div>
                <h3 class="mt-1 text-base font-bold text-slate-900" x-text="selectedLetter?.perihal"></h3>
            </div>
            <button type="button"
                    @click="detailModalOpen = false"
                    class="rounded-lg p-2 text-slate-400 hover:bg-slate-200 hover:text-slate-700">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="max-h-[78vh] overflow-y-auto p-6 space-y-6">
            {{-- 5-Stage Progress Stepper --}}
            <div>
                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    Progres Alur Surat Resmi (Request → Review → Revisi → Approve → Print)
                </p>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                    <template x-for="st in stageOrder" :key="st.key">
                        <div class="rounded-xl border p-3 transition"
                             :class="isStageReached(selectedLetter?.stage, st.key)
                                 ? (selectedLetter?.stage === st.key ? 'border-[#186862] bg-teal-50 ring-2 ring-[#186862]/20' : 'border-emerald-200 bg-emerald-50/70')
                                 : 'border-slate-200 bg-slate-50 opacity-60'">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold uppercase tracking-wide"
                                      :class="isStageReached(selectedLetter?.stage, st.key) ? 'text-[#186862]' : 'text-slate-500'"
                                      x-text="st.step + '. ' + st.label"></span>
                                <i class="fas text-xs"
                                   :class="selectedLetter?.stage === st.key ? 'fa-spinner text-[#186862]' : (isStageReached(selectedLetter?.stage, st.key) ? 'fa-check-circle text-emerald-600' : 'fa-circle text-slate-300')"></i>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- Metadata Grid --}}
            <div class="grid grid-cols-1 gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase text-slate-400">Pengusul / Unit</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-900" x-text="selectedLetter?.pengusul"></p>
                    <p class="text-xs text-slate-600" x-text="selectedLetter?.unit"></p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase text-slate-400">Tujuan Penerima</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-900" x-text="selectedLetter?.tujuan_penerima"></p>
                    <p class="text-xs text-slate-600" x-text="'Tanggal: ' + (selectedLetter?.tanggal_pengajuan || '-')"></p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase text-slate-400">Penandatangan &amp; Nomor</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-900" x-text="selectedLetter?.penandatangan"></p>
                    <p class="text-xs font-mono text-[#186862]" x-text="selectedLetter?.nomor_surat ? selectedLetter.nomor_surat : 'Belum terbit (menunggu Approve)'"></p>
                </div>
            </div>

            {{-- Catatan Reviewer --}}
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-xs font-bold text-amber-900"><i class="fas fa-comment-dots mr-1.5"></i>Catatan Review / Status Terkini</p>
                <p class="mt-1 text-sm text-amber-800" x-text="selectedLetter?.catatan_reviewer"></p>
            </div>

            {{-- Printable Official Campus Letter Sheet Preview --}}
            <div id="printable-letter-sheet" class="rounded-xl border border-slate-300 bg-white p-6 sm:p-8 shadow-xs">
                <div class="flex items-center gap-4 border-b-4 border-double border-slate-900 pb-4">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/4/46/Lambang_baru_UNJ.png" alt="Logo UNJ" class="h-16 w-16 flex-shrink-0 object-contain">
                    <div class="flex-1 text-center leading-tight">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-700">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</p>
                        <p class="text-sm font-extrabold uppercase text-slate-900">Universitas Negeri Jakarta</p>
                        <p class="text-xs font-bold uppercase text-[#186862]">Direktorat Inovasi dan Hilirisasi, Sistem Informasi dan Pemeringkatan</p>
                        <p class="mt-1 text-[10px] text-slate-500">Jl. Rawamangun Muka, Jakarta Timur 13220 · Laman: ditisip.unj.ac.id</p>
                    </div>
                </div>

                <div class="mt-5 space-y-4 text-sm text-slate-800">
                    <div class="flex flex-col justify-between gap-2 sm:flex-row">
                        <div class="space-y-1 text-xs">
                            <p><span class="inline-block w-20 font-semibold">Nomor</span>: <span class="font-mono" x-text="selectedLetter?.nomor_surat || '[Menunggu Penomoran Otomatis]'"></span></p>
                            <p><span class="inline-block w-20 font-semibold">Sifat</span>: <span x-text="selectedLetter?.prioritas || 'Normal'"></span></p>
                            <p><span class="inline-block w-20 font-semibold">Hal</span>: <span class="font-semibold" x-text="selectedLetter?.perihal"></span></p>
                        </div>
                        <div class="text-xs text-slate-600 sm:text-right">
                            <p>Jakarta, <span x-text="selectedLetter?.tanggal_pengajuan"></span></p>
                        </div>
                    </div>

                    <div class="pt-2 text-xs">
                        <p>Yth. <span class="font-semibold" x-text="selectedLetter?.tujuan_penerima"></span></p>
                        <p>di Tempat</p>
                    </div>

                    <p class="text-xs leading-relaxed text-slate-700" x-text="selectedLetter?.ringkasan_isi"></p>

                    <div class="flex justify-end pt-6">
                        <div class="w-56 text-xs">
                            <p class="font-semibold" x-text="selectedLetter?.penandatangan"></p>
                            <div class="my-3 flex h-14 items-center justify-center rounded-lg border border-dashed border-slate-300 bg-slate-50 text-[10px] text-slate-400">
                                <span x-text="(selectedLetter?.stage === 'approve' || selectedLetter?.stage === 'print') ? '✓ Terotorisasi / Siap TTE' : 'Menunggu Persetujuan'"></span>
                            </div>
                            <p class="font-semibold text-slate-700">Direktorat ISIP UNJ</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-6 py-3.5">
            <span class="text-xs text-slate-500">
                <i class="fas fa-info-circle mr-1 text-[#186862]"></i>
                Preview tata letak surat resmi &amp; alur persetujuan (Fase Dashboard).
            </span>
            <div class="flex items-center gap-2">
                <button type="button"
                        @click="window.print()"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#186862] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#13524d]">
                    <i class="fas fa-print"></i>
                    <span>Cetak / Print Preview</span>
                </button>
                <button type="button"
                        @click="detailModalOpen = false"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Preview Modal: Request Surat Baru (Blueprint UI) --}}
<div x-show="newRequestModalOpen"
     x-cloak
     @keydown.escape.window="newRequestModalOpen = false"
     class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/60 p-4 backdrop-blur-xs">
    <div @click.away="newRequestModalOpen = false"
         class="w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-200 bg-[#186862] px-6 py-4 text-white">
            <div>
                <h3 class="text-base font-bold">Form Request Surat Resmi Kampus</h3>
                <p class="text-xs text-teal-100">Alur: Request → Review → Revisi → Approve → Print</p>
            </div>
            <button type="button" @click="newRequestModalOpen = false" class="rounded-lg p-1.5 text-teal-100 hover:bg-white/10 hover:text-white">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="space-y-4 p-6">
            <div class="rounded-xl border border-teal-200 bg-teal-50 p-3 text-xs text-teal-900">
                <i class="fas fa-layer-group mr-1.5 text-[#186862]"></i>
                <strong>Tahap Dashboard (Fase 1):</strong> Pratinjau struktur isian pengajuan surat sebelum dihubungkan ke modul database &amp; penomoran otomatis.
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Jenis Surat</label>
                    <select class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-[#186862] focus:outline-none">
                        <option>Surat Tugas</option>
                        <option>Surat Undangan</option>
                        <option>Surat Permohonan</option>
                        <option>Nota Dinas</option>
                        <option>Surat Pengantar</option>
                        <option>Surat Keterangan</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Prioritas</label>
                    <select class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-[#186862] focus:outline-none">
                        <option>Normal</option>
                        <option>Segera</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Perihal Surat</label>
                <input type="text" placeholder="Contoh: Permohonan Narasumber Workshop Hilirisasi"
                       class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#186862] focus:outline-none">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Unit Pengusul</label>
                    <input type="text" placeholder="Subdit Inovasi / Pemeringkatan"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#186862] focus:outline-none">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Tujuan Penerima</label>
                    <input type="text" placeholder="Instansi / Fakultas / Pejabat tujuan"
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#186862] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Ringkasan Isi / Keperluan</label>
                <textarea rows="3" placeholder="Tuliskan poin utama isi surat resmi yang diajukan..."
                          class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-[#186862] focus:outline-none"></textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-6 py-3.5">
            <button type="button" @click="newRequestModalOpen = false" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                Tutup
            </button>
            <button type="button" @click="newRequestModalOpen = false" class="inline-flex items-center gap-1.5 rounded-xl bg-[#186862] px-4 py-2 text-xs font-semibold text-white hover:bg-[#13524d]">
                <i class="fas fa-check"></i>
                <span>Siap Diimplementasikan di Fase CRUD</span>
            </button>
        </div>
    </div>
</div>
