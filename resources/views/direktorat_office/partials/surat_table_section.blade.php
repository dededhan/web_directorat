{{-- Reusable Interactive 5-Stage Pipeline & Table for Official Campus Letters --}}
<section x-data="{
        activeStage: @js($activeStage ?? 'all'),
        searchQuery: '',
        detailModalOpen: false,
        newRequestModalOpen: false,
        selectedLetter: null,
        letters: @js($letters),
        stages: @js($stages),
        stageOrder: Object.values(@js($stages)),
        get filteredLetters() {
            const q = this.searchQuery.trim().toLowerCase();
            return this.letters.filter(item => {
                const matchesStage = this.activeStage === 'all' || item.stage === this.activeStage;
                const matchesQuery = !q ||
                    (item.perihal && item.perihal.toLowerCase().includes(q)) ||
                    (item.kode_tracking && item.kode_tracking.toLowerCase().includes(q)) ||
                    (item.nomor_surat && item.nomor_surat.toLowerCase().includes(q)) ||
                    (item.pengusul && item.pengusul.toLowerCase().includes(q)) ||
                    (item.unit && item.unit.toLowerCase().includes(q));
                return matchesStage && matchesQuery;
            });
        },
        openDetail(letter) {
            this.selectedLetter = letter;
            this.detailModalOpen = true;
        },
        isStageReached(currentStage, checkStage) {
            const order = ['request', 'review', 'revisi', 'approve', 'print'];
            const currentIdx = order.indexOf(currentStage);
            const checkIdx = order.indexOf(checkStage);
            if (currentIdx === -1 || checkIdx === -1) return false;
            if (checkStage === 'revisi' && (currentStage === 'approve' || currentStage === 'print')) {
                return false;
            }
            return checkIdx <= currentIdx;
        }
    }"
    class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">

    {{-- Section Header --}}
    <div class="flex flex-col gap-4 border-b border-slate-200 bg-slate-50/70 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[#186862]/10 text-[#186862]">
                    <i class="fas fa-envelope-open-text"></i>
                </span>
                <h2 class="text-lg font-bold text-slate-900">Pembuatan &amp; Pengiriman Surat Resmi Kampus</h2>
            </div>
            <p class="mt-1 text-xs text-slate-600">
                Pantau alur persuratan dari pengajuan hingga siap cetak: <strong>Request → Review → Revisi → Approve → Print</strong>.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button"
                    @click="newRequestModalOpen = true"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#186862] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#13524d]">
                <i class="fas fa-plus"></i>
                <span>Request Surat Baru</span>
            </button>
            @if (!request()->routeIs('direktorat_office.surat.*'))
                <a href="{{ route('direktorat_office.surat.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    <span>Buka Halaman Surat</span>
                    <i class="fas fa-arrow-right text-[10px]"></i>
                </a>
            @endif
        </div>
    </div>

    <div class="p-6 space-y-6">
        {{-- 5-Stage Pipeline Cards --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($stages as $key => $stage)
                <button type="button"
                        @click="activeStage = (activeStage === '{{ $key }}' ? 'all' : '{{ $key }}')"
                        class="group relative flex flex-col justify-between rounded-xl border p-4 text-left transition-all"
                        :class="activeStage === '{{ $key }}'
                            ? 'border-[#186862] bg-teal-50/70 ring-2 ring-[#186862]/20 shadow-xs'
                            : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/70'">
                    <div class="flex items-start justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $stage['badge_class'] }}">
                            <span>{{ $stage['step'] }}. {{ $stage['label'] }}</span>
                        </span>
                        <span class="text-xl font-extrabold tabular-nums text-slate-900">{{ $stageCounts[$key] ?? 0 }}</span>
                    </div>
                    <p class="mt-2.5 text-xs leading-relaxed text-slate-600">{{ $stage['description'] }}</p>
                    <div class="mt-3 flex items-center justify-between text-[11px] font-semibold text-[#186862]">
                        <span x-text="activeStage === '{{ $key }}' ? 'Filter aktif (klik untuk reset)' : 'Filter tahap ini'"></span>
                        <i class="{{ $stage['icon'] }} opacity-75"></i>
                    </div>
                </button>
            @endforeach
        </div>

        {{-- Filter & Search Bar --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button"
                        @click="activeStage = 'all'"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                        :class="activeStage === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">
                    Semua ({{ $stageCounts['all'] ?? 0 }})
                </button>
                @foreach ($stages as $key => $stage)
                    <button type="button"
                            @click="activeStage = '{{ $key }}'"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                            :class="activeStage === '{{ $key }}' ? 'bg-[#186862] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">
                        {{ $stage['label'] }} ({{ $stageCounts[$key] ?? 0 }})
                    </button>
                @endforeach
            </div>

            <div class="relative w-full sm:w-72">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                <input type="search"
                       x-model="searchQuery"
                       placeholder="Cari kode, nomor, perihal, unit..."
                       class="w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs text-slate-700 focus:border-[#186862] focus:outline-none">
            </div>
        </div>

        {{-- Letters Table --}}
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode &amp; Nomor Surat</th>
                        <th class="px-4 py-3">Perihal &amp; Jenis</th>
                        <th class="px-4 py-3">Pengusul / Unit</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Tahap Alur</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <template x-for="letter in filteredLetters" :key="letter.id">
                        <tr class="transition hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <div class="font-bold text-slate-900" x-text="letter.kode_tracking"></div>
                                <div class="mt-0.5 font-mono text-[11px] text-slate-500"
                                     x-text="letter.nomor_surat ? letter.nomor_surat : 'Belum bernomor'"></div>
                            </td>
                            <td class="px-4 py-3.5 max-w-xs">
                                <div class="flex items-center gap-1.5">
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700" x-text="letter.jenis_surat"></span>
                                    <span x-show="letter.prioritas === 'Segera'" class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold text-rose-700">Segera</span>
                                </div>
                                <p class="mt-1 font-semibold text-slate-900 line-clamp-1" x-text="letter.perihal"></p>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-slate-800" x-text="letter.pengusul"></div>
                                <div class="text-[11px] text-slate-500" x-text="letter.unit"></div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-slate-600" x-text="letter.tanggal_pengajuan"></td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold"
                                      :class="stages[letter.stage]?.badge_class || 'bg-slate-100 text-slate-700'">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="stages[letter.stage]?.dot_class || 'bg-slate-400'"></span>
                                    <span x-text="stages[letter.stage]?.label || letter.stage"></span>
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <button type="button"
                                        @click="openDetail(letter)"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-700 transition hover:border-[#186862] hover:text-[#186862]">
                                    <i class="fas" :class="letter.stage === 'print' || letter.stage === 'approve' ? 'fa-print' : 'fa-eye'"></i>
                                    <span x-text="letter.stage === 'print' ? 'Cetak / Detail' : 'Lihat Alur'"></span>
                                </button>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filteredLetters.length === 0">
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                            Tidak ada surat yang sesuai dengan filter atau pencarian saat ini.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    @include('direktorat_office.partials.surat_modal')
</section>
