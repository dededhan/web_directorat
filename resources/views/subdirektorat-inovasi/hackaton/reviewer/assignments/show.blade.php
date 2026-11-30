@extends('subdirektorat-inovasi.hackaton.layout')

@section('title', 'Evaluasi Proposal Hackaton | ' . ($submission->identitas->nama_produk ?? $submission->session->nama_sesi))

@section('content_hackaton')
    @php
        $defaultReviewTab = session('active_review_tab');
        if (!$defaultReviewTab) {
            $defaultReviewTab = $canReviewAdmin ? 'administratif' : 'substantif';
        } elseif ($defaultReviewTab === 'administratif' && !$canReviewAdmin) {
            $defaultReviewTab = 'substantif';
        } elseif ($defaultReviewTab === 'substantif' && !$canReviewSubstantif) {
            $defaultReviewTab = 'administratif';
        }

        // Prepare Alpine initial state for Tahap 1 Administratif
        $adminItemsState = [];
        foreach ($checklistItems as $cItem) {
            $existing = $adminReviewItemsMap->get($cItem->id);
            $oldVal = old("items.{$cItem->id}.is_ada");
            $isAda = $oldVal !== null ? (bool) $oldVal : (bool) ($existing?->is_ada ?? false);
            $adminItemsState[$cItem->id] = [
                'is_ada' => $isAda,
                'wajib'  => $cItem->sifat === 'wajib',
            ];
        }

        // Prepare Alpine initial state for Tahap 2 Substantif
        $substantifKriteriasJs = [];
        $initialScoresJs = [];
        foreach ($kriterias as $k) {
            $itemIds = [];
            foreach ($k->items as $it) {
                $itemIds[] = $it->id;
                $oldScore = old("scores.{$it->id}");
                $val = $oldScore !== null ? (int) $oldScore : ($substantifScoresMap[$it->id] ?? null);
                $initialScoresJs[$it->id] = $val;
            }
            $substantifKriteriasJs[] = [
                'id'       => $k->id,
                'kode'     => $k->kode,
                'nama'     => $k->nama,
                'bobot'    => (float) $k->bobot,
                'item_ids' => $itemIds,
            ];
        }
    @endphp

    <div class="space-y-6"
        x-data="{
            activeReviewTab: '{{ $defaultReviewTab }}',
            showDocuments: true,
            activeDocTahap: {{ $activeTahap->tahap_ke ?? ($submittedTahap->first()?->tahap->tahap_ke ?? 1) }},
            showPreviewModal: false,
            previewUrl: '',
            previewLabel: '',
            previewType: 'other',
            openPreview(url, label) {
                this.previewUrl = url;
                this.previewLabel = label;
                const ext = (url.split('.').pop() || '').toLowerCase().split('?')[0];
                if (ext === 'pdf') this.previewType = 'pdf';
                else if (['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'].includes(ext)) this.previewType = 'image';
                else this.previewType = 'other';
                this.showPreviewModal = true;
            }
        }">

        {{-- Top Navigation & Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-1">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">
                        PENILAIAN REVIEWER · TAHAP {{ $activeTahap->tahap_ke }}
                    </span>
                    <span class="text-xs text-gray-400">Proposal #{{ $submission->id }}</span>
                    @if ($canReviewAdmin)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                            Tugas: Administratif (Tahap {{ $activeTahap->tahap_ke }})
                        </span>
                    @endif
                    @if ($canReviewSubstantif)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800">
                            Tugas: Substantif (Tahap {{ $activeTahap->tahap_ke }})
                        </span>
                    @endif
                </div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $submission->identitas->nama_produk ?? $submission->session->nama_sesi }}</h1>
                <p class="text-xs text-gray-500 mt-0.5">
                    Sesi: <strong class="text-gray-700">{{ $submission->session->nama_sesi }}</strong>
                    <span class="mx-1.5">•</span>
                    Ketua Tim: <strong class="text-gray-700">{{ $submission->user->name ?? '—' }}</strong> ({{ $submission->user->email ?? '—' }})
                </p>
            </div>
            <a href="{{ route('hackaton.reviewer.assignments.index') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Daftar
            </a>
        </div>

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 text-emerald-900 px-5 py-3 text-xs font-bold flex items-center gap-2">
                <i class="fas fa-check-circle"></i> {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-rose-300 bg-rose-50 text-rose-900 px-5 py-3 text-xs font-bold flex items-center gap-2">
                <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-rose-300 bg-rose-50 text-rose-900 px-5 py-3 text-xs space-y-1">
                <p class="font-bold"><i class="fas fa-exclamation-circle mr-1"></i> Mohon lengkapi input berikut:</p>
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Assigned HackatonTahap Switcher (only shows Tahap(s) assigned to this reviewer) --}}
        @if ($assignedTahapList->count() > 1)
            <div class="bg-white rounded-2xl p-3 shadow-sm border border-gray-200 flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-black uppercase tracking-wider text-gray-500 px-2">Pilih Tahap Tugas Anda:</span>
                @foreach ($assignedTahapList as $t)
                    <a href="{{ route('hackaton.reviewer.assignments.show', [$submission, 'tahap_id' => $t->id]) }}"
                        class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $activeTahap->id === $t->id ? 'bg-gray-950 text-white shadow' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        Tahap {{ $t->tahap_ke }}: {{ $t->nama_tahap }}
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Identitas & Team Summary Card --}}
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
            <div>
                <span class="text-gray-400 font-medium uppercase tracking-wider block mb-1">Nama Produk / Inovasi</span>
                <p class="text-gray-900 font-bold text-sm">{{ $submission->identitas->nama_produk ?? '—' }}</p>
            </div>
            <div>
                <span class="text-gray-400 font-medium uppercase tracking-wider block mb-1">Skema &amp; Bidang</span>
                <p class="text-gray-800 font-semibold">{{ $submission->identitas->skema_inovasi ?? '—' }}</p>
                <p class="text-gray-500 mt-0.5">{{ $submission->identitas->bidang_utama_produk ?? '—' }}</p>
                @if ($submission->tema)
                    <div class="mt-1.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold {{ str_contains($submission->tema, 'D-FARM') ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-rose-100 text-rose-900 border border-rose-300' }}">
                            {{ $submission->tema_label ?? $submission->tema }}
                        </span>
                    </div>
                @endif
            </div>
            <div>
                <span class="text-gray-400 font-medium uppercase tracking-wider block mb-1">Anggota Tim ({{ $submission->members->count() }} Orang)</span>
                <ul class="space-y-0.5 text-[11px] text-gray-700">
                    @foreach ($submission->members->take(4) as $m)
                        <li class="truncate">
                            <strong>{{ $m->nama_lengkap }}</strong>
                            <span class="text-gray-400">({{ $m->peran }} · {{ $m->peran_ic ?? '-' }})</span>
                        </li>
                    @endforeach
                    @if ($submission->members->count() > 4)
                        <li class="text-gray-400 italic">+{{ $submission->members->count() - 4 }} anggota lainnya</li>
                    @endif
                </ul>
            </div>
            <div>
                <span class="text-gray-400 font-medium uppercase tracking-wider block mb-1">Ringkasan Penilaian Anda</span>
                <div class="space-y-1.5">
                    @if ($canReviewAdmin)
                        <div class="text-[11px]">
                            <span class="text-gray-500">Tahap 1:</span>
                            @if ($adminReview)
                                <strong class="text-emerald-700">{{ $adminReview->terpenuhi_count }}/{{ $adminReview->total_items }} ({{ number_format($adminReview->persentase, 1) }}%)</strong>
                            @else
                                <span class="text-amber-700 font-semibold">Belum disimpan</span>
                            @endif
                        </div>
                    @endif
                    @if ($canReviewSubstantif)
                        <div class="text-[11px]">
                            <span class="text-gray-500">Tahap 2:</span>
                            @if ($substantifAssignment?->hasConflict())
                                <strong class="text-rose-700">Ditolak (Konflik)</strong>
                            @elseif ($substantifReview)
                                <strong class="text-indigo-700">NP {{ number_format($substantifReview->total_nilai, 2) }} / 100</strong>
                            @else
                                <span class="text-amber-700 font-semibold">Belum dinilai</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Collapsible Proposal Documents & Form Responses --}}
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <button type="button" @click="showDocuments = !showDocuments"
                class="w-full px-6 py-4 bg-gray-50 hover:bg-gray-100 border-b border-gray-100 flex items-center justify-between transition">
                <span class="text-sm font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-folder-open text-amber-500"></i>
                    Berkas &amp; Isian Proposal Pengusul ({{ $submittedTahap->count() }} Tahap)
                </span>
                <span class="text-xs font-bold text-gray-500 flex items-center gap-1.5">
                    <span x-text="showDocuments ? 'Sembunyikan' : 'Tampilkan'"></span>
                    <i class="fas" :class="showDocuments ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                </span>
            </button>

            <div x-show="showDocuments" x-cloak class="p-6 space-y-4">
                @if ($submittedTahap->isNotEmpty())
                    <div class="flex flex-wrap gap-2 border-b border-gray-200 pb-3">
                        @foreach ($submittedTahap as $st)
                            <button type="button" @click="activeDocTahap = {{ $st->tahap->tahap_ke }}"
                                :class="activeDocTahap === {{ $st->tahap->tahap_ke }} ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                class="px-3.5 py-2 rounded-xl text-xs font-bold transition">
                                Tahap {{ $st->tahap->tahap_ke }}: {{ $st->tahap->nama_tahap }}
                                <span class="ml-1 opacity-75">({{ strtoupper($st->status) }})</span>
                            </button>
                        @endforeach
                    </div>

                    @foreach ($submittedTahap as $st)
                        <div x-show="activeDocTahap === {{ $st->tahap->tahap_ke }}" x-cloak class="space-y-4">
                            @php
                                $allFields = $st->tahap->sections->isNotEmpty()
                                    ? $st->tahap->sections->flatMap->fields->merge($st->tahap->unsectionedFields)
                                    : $st->tahap->fields->sortBy('urutan');
                            @endphp
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @forelse ($allFields as $field)
                                    @php
                                        $valObj = $st->loadedFieldValues[$field->id] ?? null;
                                        $rawVal = $valObj ? $valObj->value : null;
                                    @endphp
                                    <div class="bg-gray-50 rounded-xl p-3.5 border border-gray-100">
                                        <p class="text-[11px] font-bold text-gray-600 mb-1.5">{{ $field->field_label }}</p>
                                        @if ($field->field_type === 'file' && $rawVal)
                                            @php
                                                $fileUrl = asset('storage/' . $rawVal);
                                                $ext = strtolower(pathinfo($rawVal, PATHINFO_EXTENSION));
                                                $isPreviewable = in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg']);
                                            @endphp
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($isPreviewable)
                                                    <button type="button"
                                                        @click="openPreview('{{ addslashes($fileUrl) }}', '{{ addslashes($field->field_label) }}')"
                                                        class="inline-flex items-center px-3 py-1.5 bg-gray-900 text-white text-xs font-bold rounded-lg hover:bg-gray-800 transition">
                                                        <i class="fas fa-eye mr-1.5"></i> Preview
                                                    </button>
                                                @endif
                                                <a href="{{ $fileUrl }}" target="_blank"
                                                    class="inline-flex items-center px-3 py-1.5 bg-amber-50 text-amber-800 text-xs font-bold rounded-lg hover:bg-amber-100 transition border border-amber-200">
                                                    <i class="fas fa-download mr-1.5"></i> Unduh ({{ strtoupper($ext ?: 'FILE') }})
                                                </a>
                                            </div>
                                        @elseif ($field->field_type === 'url' && $rawVal)
                                            <a href="{{ $rawVal }}" target="_blank" rel="noopener noreferrer"
                                                class="text-xs text-blue-600 hover:underline inline-flex items-center gap-1 font-medium break-all">
                                                <i class="fas fa-external-link-alt text-[10px]"></i> {{ $rawVal }}
                                            </a>
                                        @elseif (filled($rawVal))
                                            <p class="text-xs text-gray-800 whitespace-pre-line">{{ $rawVal }}</p>
                                        @else
                                            <p class="text-xs text-gray-400 italic">Tidak ada data diisi</p>
                                        @endif
                                    </div>
                                @empty
                                    <p class="text-xs text-gray-400 italic col-span-full">Tidak ada field pada tahap ini.</p>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                @else
                    <p class="text-xs text-gray-400 italic text-center py-4">Belum ada isian tahap yang tersedia.</p>
                @endif
            </div>
        </div>

        {{-- Stage Evaluation Tabs --}}
        <div class="flex flex-wrap gap-2 border-b-2 border-gray-200">
            @if ($canReviewAdmin)
                <button type="button" @click="activeReviewTab = 'administratif'"
                    :class="activeReviewTab === 'administratif' ? 'border-emerald-600 text-emerald-900 bg-emerald-50 font-black' : 'border-transparent text-gray-500 hover:text-gray-800 font-semibold'"
                    class="px-5 py-3 border-b-2 text-xs uppercase tracking-wider rounded-t-xl transition inline-flex items-center gap-2">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Tahap 1: Review Administratif</span>
                    @if ($adminReview)
                        <span class="px-2 py-0.5 rounded-full text-[10px] bg-emerald-200 text-emerald-900 font-black">
                            {{ $adminReview->terpenuhi_count }}/{{ $adminReview->total_items }} ({{ number_format($adminReview->persentase, 1) }}%)
                        </span>
                    @endif
                </button>
            @endif

            @if ($canReviewSubstantif)
                <button type="button" @click="activeReviewTab = 'substantif'"
                    :class="activeReviewTab === 'substantif' ? 'border-indigo-600 text-indigo-900 bg-indigo-50 font-black' : 'border-transparent text-gray-500 hover:text-gray-800 font-semibold'"
                    class="px-5 py-3 border-b-2 text-xs uppercase tracking-wider rounded-t-xl transition inline-flex items-center gap-2">
                    <i class="fas fa-star"></i>
                    <span>Tahap 2: Penilaian Substantif</span>
                    @if ($substantifReview)
                        <span class="px-2 py-0.5 rounded-full text-[10px] bg-indigo-200 text-indigo-900 font-black">
                            NP: {{ number_format($substantifReview->total_nilai, 2) }}
                        </span>
                    @endif
                </button>
            @endif
        </div>

        {{-- ═══════════════════════════════════════════════════════════════════════ --}}
        {{-- PANEL TAHAP 1: REVIEW ADMINISTRATIF (KELENGKAPAN BERKAS)               --}}
        {{-- ═══════════════════════════════════════════════════════════════════════ --}}
        @if ($canReviewAdmin)
            <div x-show="activeReviewTab === 'administratif'" x-cloak
                x-data="{
                    items: @js($adminItemsState),
                    get totalItems() { return Object.keys(this.items).length; },
                    get terpenuhiCount() {
                        return Object.values(this.items).filter(i => i.is_ada).length;
                    },
                    get persentase() {
                        if (this.totalItems === 0) return '0.0';
                        return ((this.terpenuhiCount / this.totalItems) * 100).toFixed(1);
                    },
                    get wajibTotal() {
                        return Object.values(this.items).filter(i => i.wajib).length;
                    },
                    get wajibTerpenuhi() {
                        return Object.values(this.items).filter(i => i.wajib && i.is_ada).length;
                    }
                }"
                class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">

                <div class="px-6 py-4 border-b border-gray-100 bg-emerald-50/60 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-clipboard-check text-emerald-600"></i>
                            Tahap 1: Review Administratif (Kelengkapan Berkas)
                        </h2>
                        <p class="text-[11px] text-gray-600 mt-0.5">Centang kelengkapan berkas (<strong>Ada / Tidak</strong>) dan tambahkan catatan bila diperlukan. Tidak ada skor angka.</p>
                    </div>

                    {{-- Live Completeness Summary Pill --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="px-3.5 py-2 rounded-xl bg-gray-950 text-white text-xs font-black">
                            Terpenuhi: <span x-text="terpenuhiCount"></span> / <span x-text="totalItems"></span>
                            (<span x-text="persentase"></span>%)
                        </div>
                        <div class="px-3 py-2 rounded-xl text-xs font-bold border"
                            :class="wajibTerpenuhi >= wajibTotal ? 'bg-emerald-100 text-emerald-900 border-emerald-300' : 'bg-amber-100 text-amber-900 border-amber-300'">
                            Wajib: <span x-text="wajibTerpenuhi"></span> / <span x-text="wajibTotal"></span>
                        </div>
                    </div>
                </div>

                @if ($checklistItems->isEmpty())
                    <div class="p-10 text-center text-xs text-gray-500">
                        <i class="fas fa-info-circle text-2xl text-gray-300 mb-2 block"></i>
                        Admin Hackaton belum mengonfigurasi daftar item Review Administratif untuk sesi ini.
                    </div>
                @else
                    <form method="POST" action="{{ route('hackaton.reviewer.assignments.administratif.store', [$submission, $activeTahap]) }}" class="p-6 space-y-5">
                        @csrf

                        <div class="overflow-x-auto border border-gray-200 rounded-xl">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-gray-100 border-b border-gray-200 uppercase text-[10px] font-black text-gray-700">
                                        <th class="p-3.5 w-10 text-center">No</th>
                                        <th class="p-3.5 w-1/5">a. Komponen</th>
                                        <th class="p-3.5 w-1/3">b. Ketentuan</th>
                                        <th class="p-3.5 w-24 text-center">c. Sifat</th>
                                        <th class="p-3.5 w-36 text-center">d. Kelengkapan</th>
                                        <th class="p-3.5">e. Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach ($checklistItems as $cItem)
                                        @php
                                            $existingAns = $adminReviewItemsMap->get($cItem->id);
                                        @endphp
                                        <tr class="hover:bg-gray-50 align-top">
                                            <td class="p-3.5 text-center font-bold text-gray-700">{{ $cItem->urutan }}</td>
                                            <td class="p-3.5 font-bold text-gray-900">{{ $cItem->komponen }}</td>
                                            <td class="p-3.5 text-gray-600 leading-relaxed">{{ $cItem->ketentuan }}</td>
                                            <td class="p-3.5 text-center">
                                                @if ($cItem->sifat === 'wajib')
                                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-black uppercase bg-rose-100 text-rose-800 border border-rose-200">Wajib</span>
                                                @else
                                                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-gray-100 text-gray-600 border border-gray-200">Opsional</span>
                                                @endif
                                            </td>
                                            <td class="p-3.5 text-center">
                                                <input type="hidden" name="items[{{ $cItem->id }}][is_ada]" :value="items[{{ $cItem->id }}].is_ada ? 1 : 0">
                                                <div class="inline-flex rounded-lg border border-gray-300 overflow-hidden">
                                                    <button type="button"
                                                        @click="items[{{ $cItem->id }}].is_ada = true"
                                                        :class="items[{{ $cItem->id }}].is_ada ? 'bg-emerald-600 text-white font-black' : 'bg-white text-gray-600 hover:bg-gray-100'"
                                                        class="px-3 py-1.5 text-[11px] transition">
                                                        <i class="fas fa-check mr-1"></i> Ada
                                                    </button>
                                                    <button type="button"
                                                        @click="items[{{ $cItem->id }}].is_ada = false"
                                                        :class="!items[{{ $cItem->id }}].is_ada ? 'bg-rose-600 text-white font-black' : 'bg-white text-gray-600 hover:bg-gray-100'"
                                                        class="px-3 py-1.5 text-[11px] border-l border-gray-300 transition">
                                                        <i class="fas fa-times mr-1"></i> Tidak
                                                    </button>
                                                </div>
                                            </td>
                                            <td class="p-3.5">
                                                <input type="text" name="items[{{ $cItem->id }}][catatan]"
                                                    value="{{ old("items.{$cItem->id}.catatan", $existingAns?->catatan ?? '') }}"
                                                    placeholder="Catatan item (opsional)..."
                                                    class="w-full text-xs px-3 py-1.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                                Catatan Umum Administratif <span class="text-gray-400 font-normal">(Opsional)</span>
                            </label>
                            <textarea name="catatan_umum" rows="2"
                                placeholder="Ringkasan kelengkapan berkas atau hal yang perlu diperhatikan Admin..."
                                class="w-full text-xs text-gray-900 px-4 py-2.5 rounded-xl border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">{{ old('catatan_umum', $adminReview?->catatan_umum ?? '') }}</textarea>
                        </div>

                        <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-4">
                            <div class="text-xs text-gray-600">
                                Ringkasan: <strong class="text-gray-900"><span x-text="terpenuhiCount"></span> / <span x-text="totalItems"></span> terpenuhi (<span x-text="persentase"></span>%)</strong>
                            </div>
                            <button type="submit"
                                class="inline-flex items-center px-6 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs rounded-xl transition shadow">
                                <i class="fas fa-save mr-2"></i> {{ $adminReview ? 'Perbarui Review Administratif' : 'Simpan Review Administratif' }}
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════════════ --}}
        {{-- PANEL TAHAP 2: PENILAIAN SUBSTANTIF (K1-K5, NILAI 1-4)                 --}}
        {{-- ═══════════════════════════════════════════════════════════════════════ --}}
        @if ($canReviewSubstantif)
            <div x-show="activeReviewTab === 'substantif'" x-cloak class="space-y-6">

                {{-- Step 1: Pernyataan Bebas Konflik Kepentingan --}}
                @if ($substantifAssignment && $substantifAssignment->hasConflict())
                    <div class="bg-rose-50 rounded-2xl border-2 border-rose-300 p-6 space-y-3">
                        <div class="flex items-center gap-2 text-rose-800 font-black text-sm">
                            <i class="fas fa-ban text-lg"></i>
                            <span>Penugasan Ditolak — Konflik Kepentingan</span>
                        </div>
                        <p class="text-xs text-rose-900 leading-relaxed">
                            Anda telah menyatakan adanya konflik kepentingan pada proposal ini. Formulir Penilaian Substantif dinonaktifkan dan Admin Hackaton telah diberitahu untuk menugaskan reviewer pengganti.
                        </p>
                        @if ($substantifAssignment->konflik_alasan)
                            <div class="p-3 bg-white rounded-xl border border-rose-200 text-xs text-gray-800">
                                <strong>Alasan Anda:</strong> {{ $substantifAssignment->konflik_alasan }}
                            </div>
                        @endif
                    </div>
                @elseif ($substantifAssignment && $substantifAssignment->bebas_konflik === null)
                    <div x-data="{ choice: '' }" class="bg-white rounded-2xl shadow-sm border-2 border-amber-400 p-6 space-y-4">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 text-lg">
                                <i class="fas fa-balance-scale"></i>
                            </div>
                            <div>
                                <h2 class="text-sm font-black text-gray-900 uppercase tracking-wider">Pernyataan Bebas Konflik Kepentingan</h2>
                                <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                    Sebelum melakukan Penilaian Substantif, nyatakan apakah Anda <strong>bebas dari konflik kepentingan</strong> terhadap tim pengusul atau proposal ini (mis. bukan anggota tim, pembimbing langsung, atau memiliki kepentingan finansial/personal).
                                </p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('hackaton.reviewer.assignments.substantif.conflict', [$submission, $activeTahap]) }}" class="space-y-4">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <label class="cursor-pointer border-2 rounded-xl p-4 flex items-start gap-3 transition"
                                    :class="choice === '1' ? 'border-emerald-600 bg-emerald-50' : 'border-gray-200 hover:border-gray-400'">
                                    <input type="radio" name="bebas_konflik" value="1" x-model="choice" required class="mt-0.5">
                                    <div>
                                        <p class="font-black text-gray-900">Ya, saya bebas konflik kepentingan</p>
                                        <p class="text-[11px] text-gray-500 mt-0.5">Saya bersedia menilai proposal ini secara objektif dan independen.</p>
                                    </div>
                                </label>

                                <label class="cursor-pointer border-2 rounded-xl p-4 flex items-start gap-3 transition"
                                    :class="choice === '0' ? 'border-rose-600 bg-rose-50' : 'border-gray-200 hover:border-gray-400'">
                                    <input type="radio" name="bebas_konflik" value="0" x-model="choice" required class="mt-0.5">
                                    <div>
                                        <p class="font-black text-rose-900">Tidak, ada konflik kepentingan</p>
                                        <p class="text-[11px] text-rose-700 mt-0.5">Saya menolak penugasan ini agar Admin menugaskan reviewer lain.</p>
                                    </div>
                                </label>
                            </div>

                            <div x-show="choice === '0'" x-cloak>
                                <label class="block text-xs font-bold text-rose-900 mb-1">Alasan Konflik Kepentingan *</label>
                                <textarea name="konflik_alasan" rows="2" :required="choice === '0'"
                                    placeholder="Jelaskan secara singkat alasan konflik kepentingan..."
                                    class="w-full text-xs px-3.5 py-2.5 rounded-xl border border-rose-300 focus:ring-2 focus:ring-rose-500"></textarea>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" :disabled="!choice"
                                    class="px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider transition disabled:opacity-40"
                                    :class="choice === '0' ? 'bg-rose-700 hover:bg-rose-800 text-white' : 'bg-gray-950 hover:bg-gray-800 text-white'">
                                    <span x-text="choice === '0' ? 'Tolak Penugasan' : 'Konfirmasi & Lanjut Menilai'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                @else
                    {{-- Step 2: Interactive Weighted Substantif Rubric (K1-K5) --}}
                    @if ($kriterias->isEmpty())
                        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-10 text-center text-xs text-gray-500">
                            <i class="fas fa-info-circle text-2xl text-gray-300 mb-2 block"></i>
                            Admin Hackaton belum mengonfigurasi rubrik Penilaian Substantif untuk sesi ini.
                        </div>
                    @else
                        <div x-data="{
                                kriterias: @js($substantifKriteriasJs),
                                scores: @js($initialScoresJs),
                                setScore(itemId, val) {
                                    this.scores[itemId] = val;
                                },
                                kriteriaStats(k) {
                                    const count = k.item_ids.length;
                                    const max = count * 4;
                                    let sum = 0;
                                    let filled = 0;
                                    for (const id of k.item_ids) {
                                        const v = Number(this.scores[id] || 0);
                                        if (v >= 1 && v <= 4) {
                                            sum += v;
                                            filled++;
                                        }
                                    }
                                    const avg4 = count > 0 ? (sum / count) : 0;
                                    const kontribusi100 = max > 0 ? ((sum / max) * k.bobot) : 0;
                                    const kontribusi4 = count > 0 ? (avg4 * (k.bobot / 100)) : 0;
                                    return { count, filled, sum, max, avg4, kontribusi100, kontribusi4 };
                                },
                                get totalFilled() {
                                    return this.kriterias.reduce((acc, k) => acc + this.kriteriaStats(k).filled, 0);
                                },
                                get totalItems() {
                                    return this.kriterias.reduce((acc, k) => acc + k.item_ids.length, 0);
                                },
                                get totalNilai100() {
                                    return this.kriterias.reduce((acc, k) => acc + this.kriteriaStats(k).kontribusi100, 0);
                                },
                                get totalNilai4() {
                                    return this.kriterias.reduce((acc, k) => acc + this.kriteriaStats(k).kontribusi4, 0);
                                }
                            }"
                            class="space-y-6">

                            {{-- Legend & Live Score Header --}}
                            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800">
                                            <i class="fas fa-check-circle mr-1"></i> Bebas Konflik Kepentingan
                                        </span>
                                        <span class="text-xs font-bold text-gray-500">
                                            Progres: <span class="text-gray-900" x-text="totalFilled + ' / ' + totalItems + ' butir'"></span>
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-gray-600">
                                        <strong>Skala Nilai:</strong>
                                        <span class="inline-block px-1.5 py-0.5 bg-gray-100 rounded font-semibold">1 = Kurang</span>
                                        <span class="inline-block px-1.5 py-0.5 bg-gray-100 rounded font-semibold">2 = Cukup</span>
                                        <span class="inline-block px-1.5 py-0.5 bg-gray-100 rounded font-semibold">3 = Baik</span>
                                        <span class="inline-block px-1.5 py-0.5 bg-gray-100 rounded font-semibold">4 = Sangat Baik</span>
                                    </p>
                                </div>

                                <div class="flex items-center gap-3">
                                    <div class="px-4 py-2 rounded-xl bg-gray-100 border border-gray-200 text-center">
                                        <p class="text-[10px] font-bold uppercase text-gray-500">Skala 4</p>
                                        <p class="text-base font-black text-gray-900" x-text="totalNilai4.toFixed(2)"></p>
                                    </div>
                                    <div class="px-5 py-2 rounded-xl bg-gray-950 text-white text-center">
                                        <p class="text-[10px] font-bold uppercase text-amber-300">Nilai Proposal (0–100)</p>
                                        <p class="text-xl font-black" x-text="totalNilai100.toFixed(2)"></p>
                                    </div>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('hackaton.reviewer.assignments.substantif.store', [$submission, $activeTahap]) }}" class="space-y-6">
                                @csrf

                                @foreach ($kriterias as $kIdx => $kriteria)
                                    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3">
                                            <div class="flex items-center gap-3">
                                                <span class="px-3 py-1 rounded-lg bg-gray-950 text-white font-black text-xs">{{ $kriteria->kode }}</span>
                                                <div>
                                                    <h3 class="text-sm font-black text-gray-900">{{ $kriteria->nama }}</h3>
                                                    <p class="text-[11px] text-gray-500">
                                                        Bobot: <strong class="text-gray-800">{{ number_format($kriteria->bobot, 1) }}%</strong>
                                                        &bull; {{ $kriteria->items->count() }} butir (Maks skor {{ $kriteria->items->count() * 4 }})
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="text-right text-xs">
                                                <span class="inline-block px-3 py-1 rounded-lg bg-indigo-50 text-indigo-900 border border-indigo-200 font-black">
                                                    Kontribusi: <span x-text="kriteriaStats(kriterias[{{ $kIdx }}]).kontribusi100.toFixed(2)"></span>%
                                                    <span class="font-normal text-indigo-600">/ {{ number_format($kriteria->bobot, 0) }}%</span>
                                                </span>
                                                <span class="ml-1.5 text-[11px] text-gray-500 font-semibold">
                                                    (Rata-rata: <span x-text="kriteriaStats(kriterias[{{ $kIdx }}]).avg4.toFixed(2)"></span>)
                                                </span>
                                            </div>
                                        </div>

                                        <div class="overflow-x-auto">
                                            <table class="w-full text-left border-collapse text-xs">
                                                <thead>
                                                    <tr class="border-b border-gray-200 bg-white uppercase text-[10px] font-black text-gray-600">
                                                        <th class="p-3.5 w-14 text-center">ID</th>
                                                        <th class="p-3.5 w-1/3">a. Butir Penilaian</th>
                                                        <th class="p-3.5">b. Acuan Penilaian</th>
                                                        <th class="p-3.5 w-44 text-center">c. Nilai (1–4)</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100">
                                                    @foreach ($kriteria->items as $item)
                                                        <tr class="hover:bg-amber-50/30 align-top">
                                                            <td class="p-3.5 text-center font-black text-gray-700">{{ $item->kode ?: $item->urutan }}</td>
                                                            <td class="p-3.5 font-bold text-gray-900">{{ $item->butir_penilaian }}</td>
                                                            <td class="p-3.5 text-gray-600 leading-relaxed">{{ $item->acuan_penilaian }}</td>
                                                            <td class="p-3.5 text-center">
                                                                <input type="hidden" name="scores[{{ $item->id }}]" :value="scores[{{ $item->id }}] || ''">
                                                                <div class="inline-flex gap-1.5">
                                                                    @for ($v = 1; $v <= 4; $v++)
                                                                        <button type="button"
                                                                            @click="setScore({{ $item->id }}, {{ $v }})"
                                                                            :class="Number(scores[{{ $item->id }}]) === {{ $v }} ? 'bg-gray-950 text-white border-gray-950 shadow-sm scale-105' : 'bg-white text-gray-700 border-gray-300 hover:border-gray-900'"
                                                                            class="w-9 h-9 rounded-lg border-2 font-black text-xs transition flex items-center justify-center">
                                                                            {{ $v }}
                                                                        </button>
                                                                    @endfor
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>

                                        {{-- Optional Catatan per Kriteria --}}
                                        <div class="px-6 py-4 bg-gray-50/60 border-t border-gray-100">
                                            <label class="block text-[11px] font-bold text-gray-600 uppercase tracking-wider mb-1">
                                                Catatan {{ $kriteria->kode }} <span class="text-gray-400 font-normal">(Opsional)</span>
                                            </label>
                                            <textarea name="notes[{{ $kriteria->id }}]" rows="2"
                                                placeholder="Kekuatan, kelemahan, atau saran untuk {{ $kriteria->kode }} ({{ $kriteria->nama }})..."
                                                class="w-full text-xs text-gray-900 px-3.5 py-2 rounded-xl border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old("notes.{$kriteria->id}", $substantifNotesMap[$kriteria->id] ?? '') }}</textarea>
                                        </div>
                                    </div>
                                @endforeach

                                {{-- HASIL PENILAIAN (Otomatis) --}}
                                <div class="bg-white rounded-2xl shadow-sm border-2 border-gray-950 overflow-hidden">
                                    <div class="px-6 py-4 bg-gray-950 text-white flex items-center justify-between">
                                        <h3 class="text-xs font-black uppercase tracking-wider flex items-center gap-2">
                                            <i class="fas fa-calculator text-amber-400"></i> Hasil Penilaian (Terhitung Otomatis)
                                        </h3>
                                        <span class="text-xs font-bold text-amber-300" x-text="totalFilled + ' / ' + totalItems + ' butir terisi'"></span>
                                    </div>
                                    <div class="overflow-x-auto">
                                        <table class="w-full text-left border-collapse text-xs">
                                            <thead>
                                                <tr class="border-b border-gray-200 bg-gray-50 uppercase text-[10px] font-black text-gray-600">
                                                    <th class="p-3.5">Kriteria</th>
                                                    <th class="p-3.5 text-center">Bobot</th>
                                                    <th class="p-3.5 text-center">Skor / Maks</th>
                                                    <th class="p-3.5 text-center">Rata-rata (1–4)</th>
                                                    <th class="p-3.5 text-center">Kontribusi (%)</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-gray-200">
                                                <template x-for="k in kriterias" :key="k.id">
                                                    <tr>
                                                        <td class="p-3.5 font-bold text-gray-900" x-text="k.kode + ' — ' + k.nama"></td>
                                                        <td class="p-3.5 text-center font-semibold" x-text="k.bobot + '%'"></td>
                                                        <td class="p-3.5 text-center" x-text="kriteriaStats(k).sum + ' / ' + kriteriaStats(k).max"></td>
                                                        <td class="p-3.5 text-center font-semibold" x-text="kriteriaStats(k).avg4.toFixed(2)"></td>
                                                        <td class="p-3.5 text-center font-black text-indigo-900" x-text="kriteriaStats(k).kontribusi100.toFixed(2) + '%'"></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                            <tfoot>
                                                <tr class="border-t-2 border-gray-950 bg-amber-50 font-black">
                                                    <td class="p-4 uppercase text-gray-950">Nilai Proposal (NP)</td>
                                                    <td class="p-4 text-center">{{ number_format($kriterias->sum('bobot'), 0) }}%</td>
                                                    <td class="p-4 text-center">—</td>
                                                    <td class="p-4 text-center text-gray-800" x-text="totalNilai4.toFixed(2) + ' / 4.00'"></td>
                                                    <td class="p-4 text-center text-base text-gray-950" x-text="totalNilai100.toFixed(2) + ' / 100'"></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>

                                    <div class="p-6 border-t border-gray-200 space-y-4">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                                                Catatan Akhir Reviewer <span class="text-gray-400 font-normal">(Opsional — kekuatan, kelemahan, saran)</span>
                                            </label>
                                            <textarea name="catatan_akhir" rows="3"
                                                placeholder="Tuliskan ringkasan penilaian dan rekomendasi akhir untuk proposal ini..."
                                                class="w-full text-xs text-gray-900 px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">{{ old('catatan_akhir', $substantifReview?->catatan_akhir ?? '') }}</textarea>
                                        </div>

                                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2">
                                            <p class="text-xs font-semibold" :class="totalFilled === totalItems ? 'text-emerald-700' : 'text-amber-700'">
                                                <i class="fas" :class="totalFilled === totalItems ? 'fa-check-circle' : 'fa-exclamation-circle'"></i>
                                                <span x-text="totalFilled === totalItems ? 'Semua butir sudah terisi — siap disimpan.' : 'Lengkapi seluruh butir (' + totalFilled + '/' + totalItems + ') sebelum menyimpan.'"></span>
                                            </p>
                                            <button type="submit" :disabled="totalFilled < totalItems"
                                                class="inline-flex items-center justify-center px-6 py-3 bg-gray-950 hover:bg-gray-800 disabled:opacity-40 text-white font-black text-xs uppercase tracking-wider rounded-xl transition shadow">
                                                <i class="fas fa-save mr-2"></i>
                                                {{ $substantifReview ? 'Perbarui Penilaian Substantif' : 'Simpan Penilaian Substantif' }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    @endif
                @endif
            </div>
        @endif

        {{-- Modal Preview Berkas --}}
        <div x-show="showPreviewModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/70 backdrop-blur-sm">
            <div class="bg-white rounded-2xl border-2 border-gray-950 max-w-5xl w-full overflow-hidden flex flex-col max-h-[90vh]"
                @click.away="showPreviewModal = false">
                <div class="flex items-center justify-between border-b border-gray-200 bg-gray-100 px-5 py-3">
                    <h3 class="font-bold text-gray-900 text-xs uppercase tracking-wider truncate" x-text="'Preview: ' + previewLabel"></h3>
                    <div class="flex items-center gap-2">
                        <a :href="previewUrl" target="_blank" class="bg-gray-950 text-white px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-gray-800">
                            <i class="fas fa-external-link-alt mr-1"></i> Tab Baru
                        </a>
                        <button type="button" @click="showPreviewModal = false" class="text-gray-600 hover:text-gray-950 px-2 py-1">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="p-4 bg-gray-50 flex-1 overflow-auto flex items-center justify-center min-h-[65vh]">
                    <template x-if="previewType === 'pdf'">
                        <iframe :src="previewUrl" class="w-full h-[70vh] border border-gray-300 bg-white rounded-lg"></iframe>
                    </template>
                    <template x-if="previewType === 'image'">
                        <img :src="previewUrl" :alt="previewLabel" class="max-h-[70vh] max-w-full object-contain border border-gray-300 bg-white rounded-lg">
                    </template>
                    <template x-if="previewType === 'other'">
                        <div class="text-center space-y-3 p-8">
                            <p class="text-sm text-gray-700 font-semibold">Format berkas ini tidak dapat ditampilkan langsung.</p>
                            <a :href="previewUrl" target="_blank" download class="inline-flex items-center gap-2 bg-gray-950 text-white px-4 py-2 rounded-xl text-xs font-bold">
                                <i class="fas fa-download"></i> Unduh Berkas
                            </a>
                        </div>
                    </template>
                </div>
            </div>
        </div>

    </div>
@endsection
