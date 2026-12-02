{{-- Reusable Directorate Performance Check Section (Weekly Plans, Weekly Reports, Progress Recap) --}}
@php
    $chartId = $chartCanvasId ?? 'kinerjaWeeklyChart';
@endphp

<section x-data="{
        activeTab: @js($activeTab ?? 'rencana'),
        unitFilter: 'all',
        plans: @js($weeklyPlans),
        reports: @js($weeklyReports),
        recaps: @js($progressRecap),
        get filteredPlans() {
            return this.unitFilter === 'all' ? this.plans : this.plans.filter(p => p.subdirektorat === this.unitFilter);
        },
        get filteredReports() {
            return this.unitFilter === 'all' ? this.reports : this.reports.filter(r => r.subdirektorat === this.unitFilter);
        },
        get filteredRecaps() {
            return this.unitFilter === 'all' ? this.recaps : this.recaps.filter(c => c.subdirektorat === this.unitFilter);
        },
        get units() {
            return [...new Set(this.recaps.map(r => r.subdirektorat))];
        }
    }"
    class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">

    {{-- Header --}}
    <div class="flex flex-col gap-4 border-b border-slate-200 bg-slate-50/70 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                    <i class="fas fa-chart-line"></i>
                </span>
                <h2 class="text-lg font-bold text-slate-900">Cek Kinerja Direktorat</h2>
            </div>
            <p class="mt-1 text-xs text-slate-600">
                Pemantauan <strong>Rencana per Minggu</strong>, <strong>Laporan per Minggu</strong>, dan <strong>Rekapan Progress</strong> unit kerja DITISIP.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <select x-model="unitFilter"
                    aria-label="Filter Subdirektorat"
                    class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 focus:border-[#186862] focus:outline-none">
                <option value="all">Semua Subdirektorat / Unit</option>
                <template x-for="unit in units" :key="unit">
                    <option :value="unit" x-text="unit"></option>
                </template>
            </select>

            @if (!request()->routeIs('direktorat_office.kinerja.*'))
                <a href="{{ route('direktorat_office.kinerja.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    <span>Buka Halaman Kinerja</span>
                    <i class="fas fa-arrow-right text-[10px]"></i>
                </a>
            @endif
        </div>
    </div>

    <div class="p-6 space-y-6">
        {{-- Chart & Quick Progress Overview Grid --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Weekly Trend Chart --}}
            <div class="lg:col-span-7 rounded-xl border border-slate-200 bg-slate-50/50 p-5">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Tren Rencana vs Laporan Mingguan</h3>
                        <p class="text-xs text-slate-500">6 minggu terakhir (Minggu 42 – Minggu 47)</p>
                    </div>
                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                        Rata-rata {{ collect($progressRecap)->avg('persentase') ? round(collect($progressRecap)->avg('persentase')) : 0 }}% Tercapai
                    </span>
                </div>
                <div class="relative h-64">
                    <canvas id="{{ $chartId }}"></canvas>
                </div>
            </div>

            {{-- Progress Recap Summary Bars --}}
            <div class="lg:col-span-5 rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Ringkasan Capaian per Unit</h3>
                        <p class="text-xs text-slate-500">Akumulasi realisasi target kerja</p>
                    </div>
                    <button type="button"
                            @click="activeTab = 'rekapan'"
                            class="text-xs font-semibold text-[#186862] hover:underline">
                        Detail Rekapan →
                    </button>
                </div>
                <div class="space-y-4">
                    @foreach ($progressRecap as $recap)
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-800 truncate pr-2">{{ $recap['subdirektorat'] }}</span>
                                <span class="font-bold tabular-nums text-slate-900">{{ $recap['persentase'] }}%</span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full transition-all {{ $recap['persentase'] >= 85 ? 'bg-emerald-500' : ($recap['persentase'] >= 75 ? 'bg-[#186862]' : 'bg-amber-500') }}"
                                     style="width: {{ $recap['persentase'] }}%"></div>
                            </div>
                            <div class="mt-1 flex items-center justify-between text-[11px] text-slate-500">
                                <span>{{ $recap['selesai'] }}/{{ $recap['total_rencana'] }} target selesai</span>
                                <span class="font-semibold {{ $recap['status'] === 'Perlu Perhatian' ? 'text-amber-700' : 'text-emerald-700' }}">{{ $recap['status'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 3-Tab Switcher: Rencana per Minggu | Laporan per Minggu | Rekapan Progress --}}
        <div class="space-y-4">
            <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
                <button type="button"
                        @click="activeTab = 'rencana'"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition"
                        :class="activeTab === 'rencana' ? 'bg-[#186862] text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">
                    <i class="fas fa-calendar-week"></i>
                    <span>Rencana per Minggu</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px]"
                          :class="activeTab === 'rencana' ? 'bg-white/20 text-white' : 'bg-white text-slate-700'"
                          x-text="filteredPlans.length"></span>
                </button>

                <button type="button"
                        @click="activeTab = 'laporan'"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition"
                        :class="activeTab === 'laporan' ? 'bg-[#186862] text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">
                    <i class="fas fa-file-signature"></i>
                    <span>Laporan per Minggu</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px]"
                          :class="activeTab === 'laporan' ? 'bg-white/20 text-white' : 'bg-white text-slate-700'"
                          x-text="filteredReports.length"></span>
                </button>

                <button type="button"
                        @click="activeTab = 'rekapan'"
                        class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition"
                        :class="activeTab === 'rekapan' ? 'bg-[#186862] text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Rekapan Progress</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px]"
                          :class="activeTab === 'rekapan' ? 'bg-white/20 text-white' : 'bg-white text-slate-700'"
                          x-text="filteredRecaps.length"></span>
                </button>
            </div>

            {{-- Tab 1: Rencana per Minggu --}}
            <div x-show="activeTab === 'rencana'" x-cloak class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Minggu &amp; Periode</th>
                            <th class="px-4 py-3">Subdirektorat</th>
                            <th class="px-4 py-3">Rencana Program Kerja &amp; Target Output</th>
                            <th class="px-4 py-3">PIC &amp; Tenggat</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <template x-for="plan in filteredPlans" :key="plan.id">
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="font-bold text-slate-900" x-text="plan.minggu"></div>
                                    <div class="text-[11px] text-slate-500" x-text="plan.periode"></div>
                                </td>
                                <td class="px-4 py-3.5 font-semibold text-slate-800" x-text="plan.subdirektorat"></td>
                                <td class="px-4 py-3.5 max-w-md">
                                    <p class="font-semibold text-slate-900" x-text="plan.program_kerja"></p>
                                    <p class="mt-0.5 text-[11px] text-slate-600" x-text="'Target: ' + plan.target_output"></p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="font-medium text-slate-800" x-text="plan.pic"></div>
                                    <div class="text-[11px] text-slate-500" x-text="'Batas: ' + plan.deadline"></div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold"
                                          :class="plan.status === 'Selesai'
                                              ? 'bg-emerald-100 text-emerald-800'
                                              : (plan.status === 'Berjalan' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-700')"
                                          x-text="plan.status"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Tab 2: Laporan per Minggu --}}
            <div x-show="activeTab === 'laporan'" x-cloak class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Minggu &amp; Tanggal</th>
                            <th class="px-4 py-3">Subdirektorat &amp; Pelapor</th>
                            <th class="px-4 py-3">Realisasi Kegiatan &amp; Capaian</th>
                            <th class="px-4 py-3">Kendala / Tindak Lanjut</th>
                            <th class="px-4 py-3">Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <template x-for="report in filteredReports" :key="report.id">
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="font-bold text-slate-900" x-text="report.minggu"></div>
                                    <div class="text-[11px] text-slate-500" x-text="report.tanggal_lapor"></div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-slate-900" x-text="report.subdirektorat"></div>
                                    <div class="text-[11px] text-slate-500" x-text="report.pelapor"></div>
                                </td>
                                <td class="px-4 py-3.5 max-w-md">
                                    <p class="font-semibold text-slate-900" x-text="report.kegiatan_terlaksana"></p>
                                    <p class="mt-0.5 text-[11px] font-medium text-[#186862]" x-text="'Capaian: ' + report.capaian_output"></p>
                                </td>
                                <td class="px-4 py-3.5 max-w-xs text-slate-600" x-text="report.kendala"></td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold"
                                          :class="report.status_verifikasi === 'Terverifikasi'
                                              ? 'bg-emerald-100 text-emerald-800'
                                              : 'bg-amber-100 text-amber-800'"
                                          x-text="report.status_verifikasi"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            {{-- Tab 3: Rekapan Progress --}}
            <div x-show="activeTab === 'rekapan'" x-cloak class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Subdirektorat / Unit</th>
                            <th class="px-4 py-3">Fokus Program</th>
                            <th class="px-4 py-3 text-center">Total</th>
                            <th class="px-4 py-3 text-center">Selesai</th>
                            <th class="px-4 py-3 text-center">Berjalan</th>
                            <th class="px-4 py-3 text-center">Tertunda</th>
                            <th class="px-4 py-3 w-48">Progress</th>
                            <th class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <template x-for="row in filteredRecaps" :key="row.subdirektorat">
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5 font-bold text-slate-900" x-text="row.subdirektorat"></td>
                                <td class="px-4 py-3.5 text-slate-600" x-text="row.program"></td>
                                <td class="px-4 py-3.5 text-center font-semibold text-slate-800" x-text="row.total_rencana"></td>
                                <td class="px-4 py-3.5 text-center font-bold text-emerald-700" x-text="row.selesai"></td>
                                <td class="px-4 py-3.5 text-center font-bold text-sky-700" x-text="row.berjalan"></td>
                                <td class="px-4 py-3.5 text-center font-bold text-rose-600" x-text="row.tertunda"></td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full"
                                                 :class="row.persentase >= 85 ? 'bg-emerald-500' : (row.persentase >= 75 ? 'bg-[#186862]' : 'bg-amber-500')"
                                                 :style="'width: ' + row.persentase + '%'"></div>
                                        </div>
                                        <span class="w-10 text-right font-bold tabular-nums text-slate-900" x-text="row.persentase + '%'"></span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold"
                                          :class="row.status === 'Perlu Perhatian' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'">
                                        <span x-text="row.status"></span>
                                        <span class="opacity-75" x-text="'(' + row.tren + ')'"></span>
                                    </span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const canvas = document.getElementById(@js($chartId));
        if (!canvas || typeof Chart === 'undefined') return;

        const chartData = @js($chartData);
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: chartData.labels,
                datasets: [
                    {
                        label: 'Rencana Mingguan',
                        data: chartData.rencana,
                        backgroundColor: 'rgba(24, 104, 98, 0.25)',
                        borderColor: '#186862',
                        borderWidth: 1.5,
                        borderRadius: 6,
                        yAxisID: 'y',
                    },
                    {
                        label: 'Laporan Terealisasi',
                        data: chartData.laporan,
                        backgroundColor: '#186862',
                        borderRadius: 6,
                        yAxisID: 'y',
                    },
                    {
                        type: 'line',
                        label: 'Capaian Progress (%)',
                        data: chartData.progress,
                        borderColor: '#f59e0b',
                        backgroundColor: 'rgba(245, 158, 11, 0.15)',
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointRadius: 4,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: 'Jumlah Item', font: { size: 11 } },
                        grid: { color: 'rgba(148, 163, 184, 0.15)' }
                    },
                    y1: {
                        beginAtZero: true,
                        max: 100,
                        position: 'right',
                        title: { display: true, text: 'Progress (%)', font: { size: 11 } },
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });
    });
</script>
@endpush
