@extends('direktorat_office.layout')

@section('title', 'Dashboard Utama — DITISIP Office')
@section('page_title', 'Dashboard Utama')

@section('content')
    @php
        $isRequesterView = ($officeRole ?? \App\Services\DirektoratOffice\OfficeRoleService::ROLE_REQUESTER)
            === \App\Services\DirektoratOffice\OfficeRoleService::ROLE_REQUESTER;
    @endphp

    {{-- Simple Institutional Page Header --}}
    <div class="flex flex-col gap-3 border-b border-[#E2E8F0] pb-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1E293B]">Dashboard Administrasi DITISIP</h1>
            <p class="text-xs text-[#64748B]">
                @if($isRequesterView)
                    Panduan alur pengajuan dan pemantauan surat resmi direktorat · Periode {{ now()->translatedFormat('F Y') }}
                @else
                    Ringkasan persuratan resmi dan capaian kinerja direktorat · Periode {{ now()->translatedFormat('F Y') }}
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if($isRequesterView)
                <a href="{{ route('direktorat_office.lacak.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-md border border-[#E2E8F0] bg-white px-3.5 py-2 text-xs font-medium text-[#1E293B] transition hover:bg-slate-50">
                    <i data-lucide="truck" class="h-3.5 w-3.5 text-[#147D75]"></i>
                    <span>Lacak Surat</span>
                </a>
                <a href="{{ route('direktorat_office.surat.index', ['stage' => 'request']) }}"
                   class="inline-flex items-center gap-1.5 rounded-md bg-[#147D75] px-3.5 py-2 text-xs font-medium text-white transition hover:bg-teal-800">
                    <i data-lucide="file-plus-2" class="h-3.5 w-3.5"></i>
                    <span>Permintaan Surat</span>
                </a>
            @endif
            <a href="{{ route('direktorat_office.surat.index') }}"
               class="inline-flex items-center gap-1.5 rounded-md bg-[#172B4D] px-3.5 py-2 text-xs font-medium text-white transition hover:bg-slate-800">
                <i data-lucide="files" class="h-3.5 w-3.5"></i>
                <span>Daftar Surat</span>
            </a>
            @if(!$isRequesterView)
                <a href="{{ route('direktorat_office.kinerja.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-md border border-[#E2E8F0] bg-white px-3.5 py-2 text-xs font-medium text-[#1E293B] transition hover:bg-slate-50">
                    <i data-lucide="bar-chart-3" class="h-3.5 w-3.5 text-[#147D75]"></i>
                    <span>Kinerja Direktorat</span>
                </a>
            @endif
        </div>
    </div>

    @if($isRequesterView)
        {{-- Panduan Alur Persuratan untuk Akun Requester --}}
        <div class="space-y-3">
            <h2 class="text-sm font-semibold text-[#1E293B]">Panduan Alur Sistem Persuratan Digital</h2>
            <div class="overflow-hidden rounded-md border border-[#E2E8F0] bg-[#FAF8F3]">
                <img src="{{ asset('images/direktorat_office/alur-persuratan.webp') }}"
                     alt="Alur Sistem Persuratan Digital: Dari Pengajuan Hingga Cetak"
                     class="mx-auto block h-auto w-full max-w-6xl object-contain"
                     loading="eager"
                     decoding="async">
            </div>
        </div>
    @else
        {{-- 5 Concise KPI Cards --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @php
            $kpis = [
                ['label' => 'Total Surat', 'value' => $summary['total_surat'], 'icon' => 'files'],
                ['label' => 'Dalam Proses', 'value' => $summary['surat_proses'], 'icon' => 'clock'],
                ['label' => 'Menunggu Review', 'value' => $summary['menunggu_review'], 'icon' => 'file-search'],
                ['label' => 'Menunggu Approval', 'value' => $summary['menunggu_approval'], 'icon' => 'file-check-2'],
                ['label' => 'Selesai', 'value' => $summary['surat_selesai'], 'icon' => 'check-circle-2'],
            ];
        @endphp

        @foreach($kpis as $kpi)
            <div class="rounded-md border border-[#E2E8F0] bg-white p-4">
                <div class="flex items-center justify-between text-xs text-[#64748B]">
                    <span class="font-medium">{{ $kpi['label'] }}</span>
                    <i data-lucide="{{ $kpi['icon'] }}" class="h-4 w-4 text-[#147D75]"></i>
                </div>
                <div class="mt-2 text-2xl font-semibold text-[#1E293B]">{{ $kpi['value'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Actionable Letters + Performance Summary --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- Daftar Surat yang Membutuhkan Tindakan --}}
        <div class="rounded-md border border-[#E2E8F0] bg-white lg:col-span-2">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] px-4 py-3">
                <div>
                    <h2 class="text-sm font-semibold text-[#1E293B]">Surat Membutuhkan Tindakan</h2>
                    <p class="text-[11px] text-[#64748B]">Daftar surat aktif pada tahap Request, Review, Revisi, dan Approval</p>
                </div>
                <a href="{{ route('direktorat_office.surat.index') }}" class="text-xs font-medium text-[#147D75] hover:underline">
                    Lihat Semua
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-semibold uppercase text-[#64748B]">
                        <tr>
                            <th class="px-4 py-2.5">Nomor</th>
                            <th class="px-4 py-2.5">Perihal</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @forelse($letters->whereIn('stage', ['request', 'review', 'revisi', 'approve'])->take(6) as $l)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-[#172B4D] whitespace-nowrap">{{ $l->kode_tracking }}</td>
                                <td class="px-4 py-2.5 text-[#1E293B]">
                                    {{ $l->perihal }}
                                    @if($l->isOverdue())
                                        <span class="ml-1 rounded bg-red-50 px-1.5 py-0.5 text-[10px] font-medium text-[#DC2626]">Terlambat</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 uppercase text-[11px] font-medium text-[#64748B]">{{ $l->stage }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <a href="{{ route('direktorat_office.surat.show', $l->id) }}" class="text-xs font-medium text-[#147D75] hover:underline">
                                        Proses
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-[#64748B]">Tidak ada surat yang menunggu tindakan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Ringkasan Progres Kinerja --}}
        <div class="rounded-md border border-[#E2E8F0] bg-white p-4">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-3">
                <h2 class="text-sm font-semibold text-[#1E293B]">Ringkasan Progres Kinerja</h2>
                <span class="text-xs font-semibold text-[#147D75]">{{ $summary['rata_progress'] }}%</span>
            </div>

            <div class="mt-3 grid grid-cols-2 gap-3 text-xs">
                <div class="rounded border border-[#E2E8F0] bg-slate-50 p-3">
                    <div class="text-[#64748B]">Rencana Selesai</div>
                    <div class="mt-1 text-base font-semibold text-[#1E293B]">{{ $summary['rencana_selesai'] }} / {{ $summary['total_rencana'] }}</div>
                </div>
                <div class="rounded border border-[#E2E8F0] bg-slate-50 p-3">
                    <div class="text-[#64748B]">Laporan Terverifikasi</div>
                    <div class="mt-1 text-base font-semibold text-[#15803D]">{{ $summary['laporan_terverifikasi'] }} / {{ $summary['total_laporan'] }}</div>
                </div>
            </div>

            <div class="mt-4 space-y-3 text-xs">
                @foreach($progressRecap as $rec)
                    <div>
                        <div class="flex justify-between">
                            <span class="font-medium text-[#1E293B] truncate pr-2">{{ $rec['subdirektorat'] }}</span>
                            <span class="font-semibold text-[#147D75]">{{ $rec['persentase'] }}%</span>
                        </div>
                        <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full bg-[#147D75]" style="width: {{ $rec['persentase'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Statistik & Aktivitas Terbaru --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="rounded-md border border-[#E2E8F0] bg-white p-4">
            <h2 class="text-sm font-semibold text-[#1E293B]">Statistik Kinerja Mingguan</h2>
            <p class="text-[11px] text-[#64748B]">Perbandingan rencana kerja dan laporan masuk per minggu</p>
            <div class="mt-3 h-56">
                <canvas id="officePerformanceChart"></canvas>
            </div>
        </div>

        <div class="rounded-md border border-[#E2E8F0] bg-white p-4">
            <h2 class="text-sm font-semibold text-[#1E293B]">Aktivitas Terbaru</h2>
            <p class="text-[11px] text-[#64748B]">Log perubahan status persuratan</p>
            <div class="mt-3 divide-y divide-[#E2E8F0] max-h-56 overflow-y-auto text-xs">
                @forelse($recentLogs as $log)
                    <div class="py-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-medium text-[#1E293B]">{{ $log->letter?->kode_tracking ?? '-' }} — {{ $log->letter?->perihal ?? 'Surat' }}</span>
                            <span class="text-[10px] text-[#64748B]">{{ $log->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-[#64748B]">{{ $log->note }} ({{ $log->user?->name ?? 'Sistem' }})</p>
                    </div>
                @empty
                    <p class="py-6 text-center text-[#64748B]">Belum ada aktivitas terbaru.</p>
                @endforelse
            </div>
        </div>
    </div>
    @endif
@endsection

@if(!($officeRole === \App\Services\DirektoratOffice\OfficeRoleService::ROLE_REQUESTER))
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('officePerformanceChart');
    if (!ctx) return;

    const chartData = @json($chartData);
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartData.labels,
            datasets: [
                {
                    label: 'Rencana Kerja',
                    data: chartData.rencana,
                    backgroundColor: '#172B4D',
                    borderRadius: 3,
                },
                {
                    label: 'Laporan Masuk',
                    data: chartData.laporan,
                    backgroundColor: '#147D75',
                    borderRadius: 3,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, grid: { color: '#F1F5F9' } },
                x: { grid: { display: false } }
            }
        }
    });
});
</script>
@endpush
@endif
