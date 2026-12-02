@extends('direktorat_office.layout')

@section('title', 'Kinerja Direktorat — DITISIP Office')
@section('page_title', 'Kinerja Direktorat')

@section('content')
<div x-data="{
    tab: '{{ $activeTab }}',
    planModal: false,
    reportModal: false
}" class="space-y-4">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1E293B]">Kinerja Direktorat</h1>
            <p class="text-xs text-[#64748B]">Pemantauan rencana kerja mingguan, laporan kegiatan, dan rekapitulasi capaian.</p>
        </div>

        @auth
            <div class="flex flex-wrap items-center gap-2">
                <button @click="planModal = true" class="inline-flex items-center gap-1.5 rounded-md bg-[#172B4D] px-3.5 py-2 text-xs font-medium text-white hover:bg-slate-800">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                    <span>Buat Rencana Kerja</span>
                </button>
                <button @click="reportModal = true" class="inline-flex items-center gap-1.5 rounded-md border border-[#E2E8F0] bg-white px-3.5 py-2 text-xs font-medium text-[#1E293B] hover:bg-slate-50">
                    <i data-lucide="file-text" class="h-3.5 w-3.5 text-[#147D75]"></i>
                    <span>Kirim Laporan</span>
                </button>
            </div>
        @endauth
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-md border border-[#E2E8F0] bg-white p-3.5">
        <form method="GET" action="{{ route('direktorat_office.kinerja.index') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
            <input type="hidden" name="tab" :value="tab">
            <select name="minggu" class="rounded-md border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
                <option value="">Semua Periode Minggu</option>
                @foreach($availableWeeks as $wk)
                    <option value="{{ $wk }}" {{ $filterMinggu === $wk ? 'selected' : '' }}>{{ $wk }}</option>
                @endforeach
            </select>
            <select name="unit" class="rounded-md border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
                <option value="">Semua Unit / Subdirektorat</option>
                @foreach($availableUnits as $un)
                    <option value="{{ $un }}" {{ $filterUnit === $un ? 'selected' : '' }}>{{ $un }}</option>
                @endforeach
            </select>
            <input type="text" name="pic" value="{{ $filterPic }}" placeholder="Filter nama PIC..."
                   class="rounded-md border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-md bg-[#147D75] px-3 py-1.5 text-xs font-medium text-white hover:bg-teal-800">
                    Terapkan Filter
                </button>
                @if($filterMinggu || $filterUnit || $filterPic)
                    <a href="{{ route('direktorat_office.kinerja.index') }}" class="rounded-md border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#64748B] hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-1 border-b border-[#E2E8F0] text-xs">
        <button @click="tab = 'rencana'"
                :class="tab === 'rencana' ? 'border-b-2 border-[#147D75] text-[#147D75] font-semibold' : 'text-[#64748B] hover:text-[#1E293B]'"
                class="px-4 py-2.5 transition">
            Rencana Mingguan ({{ $weeklyPlans->count() }})
        </button>
        <button @click="tab = 'laporan'"
                :class="tab === 'laporan' ? 'border-b-2 border-[#147D75] text-[#147D75] font-semibold' : 'text-[#64748B] hover:text-[#1E293B]'"
                class="px-4 py-2.5 transition">
            Laporan Mingguan ({{ $weeklyReports->count() }})
        </button>
        <button @click="tab = 'rekap'"
                :class="tab === 'rekap' ? 'border-b-2 border-[#147D75] text-[#147D75] font-semibold' : 'text-[#64748B] hover:text-[#1E293B]'"
                class="px-4 py-2.5 transition">
            Rekapitulasi Kinerja
        </button>
    </div>

    {{-- Tab 1: Rencana Mingguan --}}
    <div x-show="tab === 'rencana'" class="overflow-hidden rounded-md border border-[#E2E8F0] bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3">Nama Kegiatan</th>
                        <th class="px-4 py-3">PIC</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Target</th>
                        <th class="px-4 py-3">Progres</th>
                        <th class="px-4 py-3">Status &amp; Pembaruan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] bg-white">
                    @forelse($weeklyPlans as $plan)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 align-top max-w-xs">
                                <div class="font-medium text-[#1E293B]">{{ $plan->program_kerja }}</div>
                                <div class="mt-0.5 text-[11px] text-[#64748B]">{{ $plan->subdirektorat }}</div>
                            </td>
                            <td class="px-4 py-3 align-top text-[#1E293B] whitespace-nowrap">{{ $plan->pic_name }}</td>
                            <td class="px-4 py-3 align-top text-[#64748B] whitespace-nowrap">
                                <div>{{ $plan->minggu }}</div>
                                <div class="text-[11px]">{{ $plan->periode }}</div>
                            </td>
                            <td class="px-4 py-3 align-top text-[#64748B] max-w-xs">{{ $plan->target_output }}</td>
                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                <div class="font-medium text-[#1E293B]">{{ $plan->realisasi_nilai }} / {{ $plan->target_nilai }} ({{ $plan->progress_percent }}%)</div>
                                <div class="mt-1 h-1.5 w-28 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full bg-[#147D75]" style="width: {{ $plan->progress_percent }}%"></div>
                                </div>
                            </td>
                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                <form method="POST" action="{{ route('direktorat_office.kinerja.plans.update', $plan->id) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PUT')
                                    <input type="number" name="realisasi_nilai" value="{{ $plan->realisasi_nilai }}" min="0"
                                           class="w-16 rounded border border-[#E2E8F0] px-2 py-1 text-xs">
                                    <select name="status" class="rounded border border-[#E2E8F0] px-2 py-1 text-xs">
                                        @foreach(['Terjadwal', 'Berjalan', 'Selesai', 'Tertunda'] as $st)
                                            <option value="{{ $st }}" {{ $plan->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                    @auth
                                        <button type="submit" class="rounded bg-[#172B4D] px-2.5 py-1 text-[11px] font-medium text-white hover:bg-slate-800">
                                            Simpan
                                        </button>
                                    @endauth
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-[#64748B]">Belum ada rencana kerja mingguan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tab 2: Laporan Mingguan --}}
    <div x-show="tab === 'laporan'" x-cloak class="overflow-hidden rounded-md border border-[#E2E8F0] bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">PIC</th>
                        <th class="px-4 py-3">Hasil Pekerjaan &amp; Kendala</th>
                        <th class="px-4 py-3">Tanggal Pengiriman</th>
                        <th class="px-4 py-3">Status Verifikasi</th>
                        <th class="px-4 py-3 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] bg-white">
                    @forelse($weeklyReports as $rep)
                        @php
                            $verBadge = match($rep->status_verifikasi) {
                                'Terverifikasi' => 'bg-emerald-50 text-[#15803D] border-emerald-200',
                                'Perlu Perbaikan' => 'bg-red-50 text-[#DC2626] border-red-200',
                                default => 'bg-amber-50 text-[#D97706] border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                <div class="font-medium text-[#1E293B]">{{ $rep->minggu }}</div>
                                <div class="text-[11px] text-[#64748B]">{{ $rep->subdirektorat }}</div>
                            </td>
                            <td class="px-4 py-3 align-top text-[#1E293B] whitespace-nowrap">{{ $rep->pelapor_name }}</td>
                            <td class="px-4 py-3 align-top max-w-md">
                                <div class="font-medium text-[#1E293B]">{{ $rep->kegiatan_terlaksana }}</div>
                                <div class="mt-0.5 text-[11px] text-[#15803D]">Capaian: {{ $rep->capaian_output }}</div>
                                @if($rep->kendala)
                                    <div class="mt-0.5 text-[11px] text-[#64748B]">Kendala: {{ $rep->kendala }}</div>
                                @endif
                                @if($rep->tindak_lanjut)
                                    <div class="mt-0.5 text-[11px] text-[#64748B]">Tindak Lanjut: {{ $rep->tindak_lanjut }}</div>
                                @endif
                                @if($rep->lampiran_path)
                                    <a href="{{ route('direktorat_office.kinerja.reports.attachment', $rep->id) }}" class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-[#147D75] hover:underline">
                                        <i data-lucide="paperclip" class="h-3 w-3"></i> Unduh Dokumen
                                    </a>
                                @endif
                            </td>
                            <td class="px-4 py-3 align-top text-[#64748B] whitespace-nowrap">{{ $rep->tanggal_lapor?->format('d M Y') ?? '-' }}</td>
                            <td class="px-4 py-3 align-top whitespace-nowrap">
                                <span class="inline-flex rounded border px-2 py-0.5 text-[11px] font-medium {{ $verBadge }}">
                                    {{ $rep->status_verifikasi }}
                                </span>
                            </td>
                            <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                                @auth
                                    <form method="POST" action="{{ route('direktorat_office.kinerja.reports.verify', $rep->id) }}" class="inline-flex items-center gap-1">
                                        @csrf
                                        <button type="submit" name="status_verifikasi" value="Terverifikasi" class="rounded border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-medium text-[#15803D] hover:bg-emerald-100">
                                            Verifikasi
                                        </button>
                                        <button type="submit" name="status_verifikasi" value="Perlu Perbaikan" class="rounded border border-red-200 bg-red-50 px-2 py-1 text-[11px] font-medium text-[#DC2626] hover:bg-red-100">
                                            Perbaikan
                                        </button>
                                    </form>
                                @endauth
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-[#64748B]">Belum ada laporan kerja mingguan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Tab 3: Rekapitulasi Kinerja --}}
    <div x-show="tab === 'rekap'" x-cloak class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="rounded-md border border-[#E2E8F0] bg-white p-5">
            <h3 class="text-sm font-semibold text-[#1E293B]">Tabel Capaian per Subdirektorat</h3>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-semibold uppercase text-[#64748B]">
                        <tr>
                            <th class="px-3 py-2">Unit</th>
                            <th class="px-3 py-2">Selesai</th>
                            <th class="px-3 py-2">Progres</th>
                            <th class="px-3 py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @foreach($progressRecap as $rec)
                            <tr>
                                <td class="px-3 py-2.5 font-medium text-[#1E293B]">{{ $rec['subdirektorat'] }}</td>
                                <td class="px-3 py-2.5 text-[#64748B]">{{ $rec['selesai'] }} / {{ $rec['total_rencana'] }}</td>
                                <td class="px-3 py-2.5 font-semibold text-[#147D75]">{{ $rec['persentase'] }}%</td>
                                <td class="px-3 py-2.5 text-[#1E293B]">{{ $rec['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-md border border-[#E2E8F0] bg-white p-5">
            <h3 class="text-sm font-semibold text-[#1E293B]">Grafik Progres Mingguan</h3>
            <div class="mt-4 h-64">
                <canvas id="kinerjaProgressChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Modal Rencana Kerja --}}
    <div x-show="planModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="planModal = false" class="w-full max-w-lg rounded-md border border-[#E2E8F0] bg-white p-5 shadow-lg">
            <h3 class="border-b border-[#E2E8F0] pb-3 text-sm font-semibold text-[#1E293B]">Buat Rencana Kerja Mingguan</h3>
            <form method="POST" action="{{ route('direktorat_office.kinerja.plans.store') }}" class="mt-4 space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-[#1E293B]">Minggu</label>
                        <input type="text" name="minggu" value="Minggu 48" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-medium text-[#1E293B]">Periode</label>
                        <input type="text" name="periode" value="30 Nov–6 Des 2026" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Subdirektorat / Unit</label>
                    <input type="text" name="subdirektorat" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Nama Kegiatan / Program Kerja</label>
                    <input type="text" name="program_kerja" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Target Output</label>
                    <input type="text" name="target_output" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block font-medium text-[#1E293B]">Target Nilai</label>
                        <input type="number" name="target_nilai" value="100" min="1" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-medium text-[#1E293B]">PIC</label>
                        <input type="text" name="pic_name" value="{{ auth()->user()?->name }}" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-medium text-[#1E293B]">Prioritas</label>
                        <select name="prioritas" class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                            <option>Tinggi</option>
                            <option selected>Sedang</option>
                            <option>Rendah</option>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="status" value="Berjalan">
                <div class="flex justify-end gap-2 border-t border-[#E2E8F0] pt-3">
                    <button type="button" @click="planModal = false" class="rounded-md border border-[#E2E8F0] px-3.5 py-2 font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="rounded-md bg-[#172B4D] px-4 py-2 font-medium text-white">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Laporan Mingguan --}}
    <div x-show="reportModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="reportModal = false" class="w-full max-w-lg rounded-md border border-[#E2E8F0] bg-white p-5 shadow-lg">
            <h3 class="border-b border-[#E2E8F0] pb-3 text-sm font-semibold text-[#1E293B]">Kirim Laporan Kerja Mingguan</h3>
            <form method="POST" action="{{ route('direktorat_office.kinerja.reports.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-medium text-[#1E293B]">Minggu</label>
                        <input type="text" name="minggu" value="Minggu 47" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-medium text-[#1E293B]">Subdirektorat / Unit</label>
                        <input type="text" name="subdirektorat" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                    </div>
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Kegiatan Terlaksana</label>
                    <textarea name="kegiatan_terlaksana" rows="3" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2"></textarea>
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Capaian Output</label>
                    <input type="text" name="capaian_output" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Kendala (Opsional)</label>
                    <textarea name="kendala" rows="2" class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2"></textarea>
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Tindak Lanjut (Opsional)</label>
                    <textarea name="tindak_lanjut" rows="2" class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2"></textarea>
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Dokumen Pendukung (Opsional)</label>
                    <input type="file" name="lampiran" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-1.5">
                </div>
                <div class="flex justify-end gap-2 border-t border-[#E2E8F0] pt-3">
                    <button type="button" @click="reportModal = false" class="rounded-md border border-[#E2E8F0] px-3.5 py-2 font-medium text-[#64748B]">Batal</button>
                    <button type="submit" class="rounded-md bg-[#172B4D] px-4 py-2 font-medium text-white">Kirim Laporan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('kinerjaProgressChart');
    if (!ctx) return;

    const chartData = @json($chartData);
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartData.labels,
            datasets: [{
                label: 'Rata-rata Progres (%)',
                data: chartData.progress,
                borderColor: '#147D75',
                backgroundColor: 'rgba(20, 125, 117, 0.08)',
                fill: true,
                tension: 0.25,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, max: 100 }
            }
        }
    });
});
</script>
@endpush
