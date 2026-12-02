@extends('direktorat_office.layout')

@section('title', 'Daftar Surat — DITISIP Office')
@section('page_title', 'Daftar Surat')

@section('content')
<div x-data="{ createModal: false }" class="space-y-4">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1E293B]">Daftar Surat</h1>
            <p class="text-xs text-[#64748B]">Pengelolaan persuratan resmi direktorat dari tahap pengajuan hingga arsip cetak.</p>
        </div>

        @if(auth()->check() && app(\App\Services\DirektoratOffice\OfficeRoleService::class)->can(auth()->user(), 'create_outgoing_letter'))
            <a href="{{ route('direktorat_office.surat.create') }}"
               class="inline-flex items-center gap-2 rounded-md bg-[#172B4D] px-3.5 py-2 text-xs font-medium text-white transition hover:bg-slate-800">
                <i data-lucide="plus" class="h-4 w-4"></i>
                <span>Buat Surat Keluar</span>
            </a>
        @elseif(auth()->check())
            <button @click="createModal = true"
                    class="inline-flex items-center gap-2 rounded-md bg-[#172B4D] px-3.5 py-2 text-xs font-medium text-white transition hover:bg-slate-800">
                <i data-lucide="plus" class="h-4 w-4"></i>
                <span>Ajukan Permintaan Surat</span>
            </button>
        @endif
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-md border border-[#E2E8F0] bg-white p-3.5">
        <form method="GET" action="{{ route('direktorat_office.surat.index') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nomor surat, kode, atau perihal..."
                       class="w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
            </div>

            <div>
                <select name="stage" class="w-full rounded-md border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
                    <option value="all" {{ $activeStage === 'all' ? 'selected' : '' }}>Semua Status ({{ $stageCounts['all'] ?? 0 }})</option>
                    @foreach($stages as $key => $st)
                        <option value="{{ $key }}" {{ $activeStage === $key ? 'selected' : '' }}>{{ $st['label'] }} ({{ $stageCounts[$key] ?? 0 }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <select name="jenis_surat" class="w-full rounded-md border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
                    <option value="">Semua Jenis Surat</option>
                    @foreach($availableTypes as $type)
                        <option value="{{ $type }}" {{ $jenisSurat === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <input type="date" name="tanggal" value="{{ $tanggal }}"
                       class="w-full rounded-md border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-md bg-[#147D75] px-3 py-1.5 text-xs font-medium text-white transition hover:bg-teal-800">
                    Filter
                </button>
                @if($search || $activeStage !== 'all' || $jenisSurat || $tanggal || $unit)
                    <a href="{{ route('direktorat_office.surat.index') }}" class="rounded-md border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#64748B] hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Document Management Table --}}
    <div class="rounded-md border border-[#E2E8F0] bg-white">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3">Nomor</th>
                        <th class="px-4 py-3">Nomor Surat</th>
                        <th class="px-4 py-3">Perihal</th>
                        <th class="px-4 py-3">Jenis Surat</th>
                        <th class="px-4 py-3">Pemohon</th>
                        <th class="px-4 py-3">PIC</th>
                        <th class="px-4 py-3">Tanggal Pengajuan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] bg-white">
                    @forelse($letters as $letter)
                        @php
                            $st = $stages[$letter->stage] ?? $stages['request'];
                            $statusBadge = match($letter->stage) {
                                'print' => 'bg-emerald-50 text-[#15803D] border-emerald-200',
                                'revisi' => 'bg-red-50 text-[#DC2626] border-red-200',
                                'review', 'approve' => 'bg-amber-50 text-[#D97706] border-amber-200',
                                default => 'bg-slate-100 text-[#1E293B] border-[#E2E8F0]',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-4 py-3 font-medium text-[#172B4D] whitespace-nowrap">
                                <a href="{{ route('direktorat_office.surat.show', $letter->id) }}" class="hover:underline">
                                    {{ $letter->kode_tracking }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-[#1E293B] whitespace-nowrap">
                                {{ $letter->nomor_surat ?? '—' }}
                            </td>
                            <td class="px-4 py-3 max-w-xs">
                                <a href="{{ route('direktorat_office.surat.show', $letter->id) }}" class="font-medium text-[#1E293B] hover:text-[#147D75]">
                                    {{ $letter->perihal }}
                                </a>
                                @if($letter->isOverdue())
                                    <span class="ml-1.5 inline-block rounded bg-red-50 px-1.5 py-0.5 text-[10px] font-medium text-[#DC2626]">Terlambat</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[#64748B] whitespace-nowrap">{{ $letter->jenis_surat }}</td>
                            <td class="px-4 py-3 text-[#1E293B] whitespace-nowrap">{{ $letter->requester?->name ?? $letter->unit }}</td>
                            <td class="px-4 py-3 text-[#64748B] whitespace-nowrap">{{ $letter->pic?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-[#64748B] whitespace-nowrap">{{ $letter->tanggal_pengajuan?->format('d M Y') ?? '-' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-medium {{ $statusBadge }}">
                                    {{ $st['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div x-data="{ openMenu: false }" class="relative inline-block text-left">
                                    <button @click="openMenu = !openMenu" type="button"
                                            class="inline-flex items-center gap-1 rounded border border-[#E2E8F0] bg-white px-2.5 py-1 text-[11px] font-medium text-[#1E293B] hover:bg-slate-50">
                                        <span>Tindakan</span>
                                        <i data-lucide="chevron-down" class="h-3 w-3 text-[#64748B]"></i>
                                    </button>
                                    <div x-show="openMenu" x-cloak @click.away="openMenu = false"
                                         class="absolute right-0 z-30 mt-1 w-40 rounded-md border border-[#E2E8F0] bg-white py-1 shadow-md text-left">
                                        <a href="{{ route('direktorat_office.surat.show', $letter->id) }}" class="block px-3 py-1.5 text-xs text-[#1E293B] hover:bg-slate-50">
                                            Detail &amp; Proses
                                        </a>
                                        <a href="{{ route('direktorat_office.lacak.index', ['letter' => $letter->id]) }}" class="block px-3 py-1.5 text-xs text-[#147D75] font-medium hover:bg-slate-50">
                                            Lacak Progres
                                        </a>
                                        <a href="{{ route('direktorat_office.surat.pdf', $letter->id) }}" target="_blank" class="block px-3 py-1.5 text-xs text-[#1E293B] hover:bg-slate-50">
                                            Preview PDF
                                        </a>
                                        <a href="{{ route('direktorat_office.surat.pdf', ['letter' => $letter->id, 'download' => 1]) }}" class="block px-3 py-1.5 text-xs text-[#1E293B] hover:bg-slate-50">
                                            Unduh PDF
                                        </a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-12 text-center text-xs text-[#64748B]">
                                Tidak ada data surat yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($letters->hasPages())
            <div class="border-t border-[#E2E8F0] bg-white px-4 py-3">
                {{ $letters->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Buat Permintaan Surat --}}
    <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
        <div @click.away="createModal = false" class="w-full max-w-lg rounded-md border border-[#E2E8F0] bg-white p-5 shadow-lg">
            <div class="flex items-center justify-between border-b border-[#E2E8F0] pb-3">
                <h3 class="text-sm font-semibold text-[#1E293B]">Buat Permintaan Surat Baru</h3>
                <button @click="createModal = false" class="text-[#64748B] hover:text-[#1E293B]"><i data-lucide="x" class="h-4 w-4"></i></button>
            </div>
            <form method="POST" action="{{ route('direktorat_office.surat.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-medium text-[#1E293B]">Jenis Surat</label>
                    <select name="jenis_surat" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                        <option>Surat Tugas</option>
                        <option>Surat Undangan</option>
                        <option>Surat Permohonan</option>
                        <option>Nota Dinas</option>
                        <option>Surat Pengantar</option>
                        <option>Surat Keterangan</option>
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Perihal</label>
                    <input type="text" name="perihal" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block font-medium text-[#1E293B]">Unit Pengusul</label>
                        <input type="text" name="unit" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-medium text-[#1E293B]">Tujuan Penerima</label>
                        <input type="text" name="tujuan_penerima" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block font-medium text-[#1E293B]">Prioritas</label>
                        <select name="prioritas" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                            <option value="Normal">Normal</option>
                            <option value="Segera">Segera</option>
                            <option value="Sangat Segera">Sangat Segera</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium text-[#1E293B]">Tenggat Waktu</label>
                        <input type="date" name="tenggat_waktu" value="{{ now()->addDays(5)->toDateString() }}" class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Ringkasan Isi Surat</label>
                    <textarea name="ringkasan_isi" rows="3" required class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none"></textarea>
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Lampiran Pendukung (Opsional)</label>
                    <input type="file" name="lampiran" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-1.5">
                </div>
                <div class="flex justify-end gap-2 border-t border-[#E2E8F0] pt-3">
                    <button type="button" @click="createModal = false" class="rounded-md border border-[#E2E8F0] px-3.5 py-2 font-medium text-[#64748B] hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-md bg-[#172B4D] px-4 py-2 font-medium text-white hover:bg-slate-800">Kirim Permintaan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
