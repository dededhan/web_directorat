@extends('direktorat_office.layout')

@section('title', 'Lacak Status Surat — DITISIP Office')
@section('page_title', 'Lacak Status Surat')

@section('content')
<div class="space-y-4">
    {{-- Page Header --}}
    <div class="flex flex-col gap-3 border-b border-[#E2E8F0] pb-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1E293B]">Lacak Status Surat</h1>
            <p class="text-xs text-[#64748B]">Pantau perjalanan surat dari pengajuan, pemeriksaan review, revisi, approval hingga siap cetak.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('direktorat_office.surat.index', ['stage' => 'request']) }}"
               class="inline-flex items-center gap-1.5 rounded-md bg-[#147D75] px-3.5 py-2 text-xs font-medium text-white transition hover:bg-teal-800">
                <i data-lucide="file-plus-2" class="h-3.5 w-3.5"></i>
                <span>Ajukan Surat</span>
            </a>
            <a href="{{ route('direktorat_office.surat.index') }}"
               class="inline-flex items-center gap-1.5 rounded-md border border-[#E2E8F0] bg-white px-3.5 py-2 text-xs font-medium text-[#1E293B] transition hover:bg-slate-50">
                <i data-lucide="files" class="h-3.5 w-3.5"></i>
                <span>Daftar Surat</span>
            </a>
        </div>
    </div>

    {{-- Shopee-style Filter Tabs + Search Bar --}}
    <div class="rounded-md border border-[#E2E8F0] bg-white p-3.5">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                @php
                    $tabs = [
                        'all' => ['label' => 'Semua', 'count' => $tabCounts['all'] ?? 0],
                        'proses' => ['label' => 'Sedang Diproses', 'count' => $tabCounts['proses'] ?? 0],
                        'revisi' => ['label' => 'Perlu Revisi', 'count' => $tabCounts['revisi'] ?? 0],
                        'selesai' => ['label' => 'Selesai / Siap Cetak', 'count' => $tabCounts['selesai'] ?? 0],
                    ];
                @endphp
                @foreach($tabs as $key => $tab)
                    @php
                        $isActive = $statusFilter === $key;
                    @endphp
                    <a href="{{ route('direktorat_office.lacak.index', array_filter(['status' => $key, 'q' => $search])) }}"
                       class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 font-medium transition {{ $isActive ? 'bg-[#172B4D] text-white' : 'bg-slate-100 text-[#64748B] hover:bg-slate-200 hover:text-[#1E293B]' }}">
                        <span>{{ $tab['label'] }}</span>
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-white text-[#1E293B]' }}">
                            {{ $tab['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('direktorat_office.lacak.index') }}" class="flex w-full items-center gap-2 lg:w-80">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="relative flex-1">
                    <i data-lucide="search" class="pointer-events-none absolute left-2.5 top-2 h-3.5 w-3.5 text-[#64748B]"></i>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode tracking, no. surat, perihal..."
                           class="w-full rounded-md border border-[#E2E8F0] bg-white py-1.5 pl-8 pr-3 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
                </div>
                <button type="submit" class="rounded-md bg-[#147D75] px-3 py-1.5 text-xs font-medium text-white hover:bg-teal-800">
                    Lacak
                </button>
                @if($search)
                    <a href="{{ route('direktorat_office.lacak.index', ['status' => $statusFilter]) }}"
                       class="rounded-md border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#64748B] hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </form>
        </div>
    </div>

    @guest
        <div class="rounded-md border border-[#E2E8F0] bg-white p-8 text-center">
            <i data-lucide="lock" class="mx-auto h-8 w-8 text-[#64748B]"></i>
            <h2 class="mt-3 text-sm font-semibold text-[#1E293B]">Masuk untuk Melacak Permintaan Surat Anda</h2>
            <p class="mt-1 text-xs text-[#64748B]">Silakan masuk menggunakan akun UNJ Anda untuk memantau progres pengajuan surat secara real-time.</p>
            <button type="button" data-bs-toggle="modal" data-bs-target="#loginModal"
                    class="mt-4 inline-flex items-center gap-1.5 rounded-md bg-[#172B4D] px-4 py-2 text-xs font-medium text-white hover:bg-slate-800">
                <span>Masuk Akun</span>
            </button>
        </div>
    @else
        {{-- Master-Detail Courier Tracking Grid --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            {{-- Left Sidebar List ("Daftar Resi / Surat") --}}
            <div class="lg:col-span-4">
                <div class="rounded-md border border-[#E2E8F0] bg-white overflow-hidden">
                    <div class="flex items-center justify-between border-b border-[#E2E8F0] bg-slate-50 px-4 py-3">
                        <span class="text-xs font-semibold text-[#1E293B]">Daftar Pengajuan Surat</span>
                        <span class="text-[11px] text-[#64748B]">{{ $letters->count() }} surat</span>
                    </div>

                    <div class="max-h-[680px] divide-y divide-[#E2E8F0] overflow-y-auto">
                        @forelse($letters as $item)
                            @php
                                $isSelected = $selectedLetter && $selectedLetter->id === $item->id;
                                $badgeClass = match ($item->stage) {
                                    'print' => 'bg-emerald-50 text-[#15803D] border-emerald-200',
                                    'revisi' => 'bg-rose-50 text-[#DC2626] border-rose-200',
                                    'approve' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                    'review' => 'bg-amber-50 text-[#D97706] border-amber-200',
                                    default => 'bg-sky-50 text-sky-700 border-sky-200',
                                };
                            @endphp
                            <a href="{{ route('direktorat_office.lacak.index', array_filter(['letter' => $item->id, 'status' => $statusFilter, 'q' => $search])) }}"
                               class="block px-4 py-3.5 transition {{ $isSelected ? 'bg-teal-50/50 border-l-4 border-l-[#147D75]' : 'hover:bg-slate-50' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-[#172B4D]">{{ $item->kode_tracking }}</span>
                                    <span class="inline-flex items-center rounded border px-2 py-0.5 text-[10px] font-semibold uppercase {{ $badgeClass }}">
                                        {{ $item->stage }}
                                    </span>
                                </div>
                                <div class="mt-1 line-clamp-2 text-xs font-medium text-[#1E293B]">
                                    {{ $item->perihal }}
                                </div>
                                <div class="mt-2 flex items-center justify-between text-[11px] text-[#64748B]">
                                    <span class="truncate pr-2">{{ $item->jenis_surat }} · {{ $item->unit }}</span>
                                    <span class="shrink-0">{{ $item->tanggal_pengajuan?->format('d M Y') ?? '-' }}</span>
                                </div>
                            </a>
                        @empty
                            <div class="px-4 py-10 text-center text-xs text-[#64748B]">
                                <i data-lucide="inbox" class="mx-auto h-7 w-7 text-slate-300"></i>
                                <p class="mt-2 font-medium text-[#1E293B]">Belum ada surat untuk dilacak</p>
                                <p class="mt-0.5 text-[11px]">Ajukan permintaan surat baru untuk mulai memantau progresnya di sini.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Right Main Tracking Panel (Shopee Order Tracking Detail) --}}
            <div class="space-y-4 lg:col-span-8">
                @if($selectedLetter)
                    @php
                        $statusHeaderClass = match ($selectedLetter->stage) {
                            'print' => 'bg-emerald-50 text-[#15803D] border-emerald-200',
                            'revisi' => 'bg-rose-50 text-[#DC2626] border-rose-200',
                            'approve' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                            'review' => 'bg-amber-50 text-[#D97706] border-amber-200',
                            default => 'bg-sky-50 text-sky-700 border-sky-200',
                        };
                    @endphp

                    {{-- Top Tracking Banner --}}
                    <div class="rounded-md border border-[#E2E8F0] bg-white p-4 sm:p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-[#64748B]">
                                    <span>No. Tracking: <strong class="text-[#172B4D]">{{ $selectedLetter->kode_tracking }}</strong></span>
                                    <span>&bull;</span>
                                    <span>No. Surat: <strong class="text-[#1E293B]">{{ $selectedLetter->nomor_surat ?? 'Belum terbit' }}</strong></span>
                                </div>
                                <h2 class="mt-1.5 text-base font-semibold text-[#1E293B]">{{ $selectedLetter->perihal }}</h2>
                            </div>

                            <div class="flex flex-col items-start gap-2 sm:items-end">
                                <span class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-semibold {{ $statusHeaderClass }}">
                                    <i data-lucide="truck" class="h-3.5 w-3.5"></i>
                                    <span>{{ $selectedLetter->courierStatusLabel() }}</span>
                                </span>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('direktorat_office.surat.show', $selectedLetter->id) }}"
                                       class="inline-flex items-center gap-1 rounded border border-[#E2E8F0] bg-white px-2.5 py-1 text-[11px] font-medium text-[#1E293B] hover:bg-slate-50">
                                        <i data-lucide="eye" class="h-3 w-3"></i>
                                        <span>Detail Surat</span>
                                    </a>
                                    @if($selectedLetter->stage === 'print')
                                        <a href="{{ route('direktorat_office.surat.pdf', ['letter' => $selectedLetter->id, 'download' => 1]) }}"
                                           class="inline-flex items-center gap-1 rounded bg-[#172B4D] px-2.5 py-1 text-[11px] font-medium text-white hover:bg-slate-800">
                                            <i data-lucide="download" class="h-3 w-3"></i>
                                            <span>Unduh PDF</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Shipping-style Summary Strip --}}
                        <div class="mt-4 grid grid-cols-2 gap-3 border-t border-[#E2E8F0] pt-3.5 text-xs sm:grid-cols-4">
                            <div>
                                <div class="text-[11px] text-[#64748B]">Unit Pengusul</div>
                                <div class="mt-0.5 font-medium text-[#1E293B]">{{ $selectedLetter->unit }}</div>
                            </div>
                            <div>
                                <div class="text-[11px] text-[#64748B]">Tujuan Penerima</div>
                                <div class="mt-0.5 font-medium text-[#1E293B]">{{ $selectedLetter->tujuan_penerima }}</div>
                            </div>
                            <div>
                                <div class="text-[11px] text-[#64748B]">PIC / Pemeriksa</div>
                                <div class="mt-0.5 font-medium text-[#1E293B]">
                                    {{ $selectedLetter->reviewer?->name ?? $selectedLetter->pic?->name ?? 'Menunggu penugasan' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[11px] text-[#64748B]">Estimasi / Tenggat</div>
                                <div class="mt-0.5 font-medium {{ $selectedLetter->isOverdue() ? 'text-[#DC2626]' : 'text-[#1E293B]' }}">
                                    {{ $selectedLetter->tenggat_waktu?->format('d M Y') ?? '-' }}
                                    @if($selectedLetter->isOverdue())
                                        <span class="ml-1 text-[10px] font-semibold">(Terlambat)</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 5-Step Shopee Progress Stepper --}}
                    @include('direktorat_office.partials.courier_stepper', ['letter' => $selectedLetter])

                    {{-- Vertical Courier Checkpoints --}}
                    @include('direktorat_office.partials.courier_timeline', [
                        'letter' => $selectedLetter,
                        'heading' => 'Lacak Perjalanan Surat',
                    ])
                @else
                    <div class="rounded-md border border-[#E2E8F0] bg-white p-10 text-center text-xs text-[#64748B]">
                        <i data-lucide="package-search" class="mx-auto h-9 w-9 text-slate-300"></i>
                        <h3 class="mt-3 text-sm font-semibold text-[#1E293B]">Pilih atau Cari Surat untuk Dilacak</h3>
                        <p class="mt-1">Klik salah satu pengajuan di daftar sebelah kiri untuk melihat status perjalanan ala kurir.</p>
                    </div>
                @endif
            </div>
        </div>
    @endguest
</div>
@endsection
