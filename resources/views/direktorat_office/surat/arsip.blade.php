@extends('direktorat_office.layout')

@section('title', 'Arsip Surat Keluar — DITISIP Office')
@section('page_title', 'Arsip Surat Keluar')

@section('content')
<div class="space-y-4">
    <div>
        <h1 class="text-lg font-semibold text-[#1E293B]">Arsip Surat Keluar</h1>
        <p class="text-xs text-[#64748B]">Database resmi surat keluar yang telah disetujui Direktur dan dicetak.</p>
    </div>

    {{-- Filter Bar --}}
    <div class="rounded-md border border-[#E2E8F0] bg-white p-3.5">
        <form method="GET" action="{{ route('direktorat_office.arsip.index') }}" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nomor surat atau perihal..."
                       class="w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
            </div>
            <div>
                <input type="date" name="tanggal" value="{{ $tanggal }}"
                       class="w-full rounded-md border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
            </div>
            <div>
                <select name="jenis_surat" class="w-full rounded-md border border-[#E2E8F0] bg-white px-2.5 py-1.5 text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">
                    <option value="">Semua Jenis Surat</option>
                    @foreach($availableTypes as $type)
                        <option value="{{ $type }}" {{ $jenisSurat === $type ? 'selected' : '' }}>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 rounded-md bg-[#147D75] px-3 py-1.5 text-xs font-medium text-white hover:bg-teal-800">Filter</button>
                @if($search || $tanggal || $jenisSurat)
                    <a href="{{ route('direktorat_office.arsip.index') }}" class="rounded-md border border-[#E2E8F0] px-2.5 py-1.5 text-xs font-medium text-[#64748B] hover:bg-slate-50">Reset</a>
                @endif
            </div>
        </form>
    </div>

    {{-- Archive Table --}}
    <div class="overflow-hidden rounded-md border border-[#E2E8F0] bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-xs">
                <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">
                    <tr>
                        <th class="px-4 py-3">Nomor Surat</th>
                        <th class="px-4 py-3">Perihal &amp; Keperluan</th>
                        <th class="px-4 py-3">Tanggal Surat</th>
                        <th class="px-4 py-3">Tujuan / Penerima</th>
                        <th class="px-4 py-3">Pembuat Surat</th>
                        <th class="px-4 py-3">Tanggal Persetujuan</th>
                        <th class="px-4 py-3 text-right">Dokumen Final</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0] bg-white">
                    @forelse($archives as $arc)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 font-medium text-[#172B4D] whitespace-nowrap">{{ $arc->nomor_surat }}</td>
                            <td class="px-4 py-3 max-w-xs">
                                <a href="{{ route('direktorat_office.surat.show', $arc->letter_id) }}" class="font-medium text-[#1E293B] hover:text-[#147D75]">
                                    {{ $arc->perihal }}
                                </a>
                                @if($arc->keperluan_surat)
                                    <div class="mt-0.5 text-[11px] text-[#64748B]">{{ $arc->keperluan_surat }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[#64748B] whitespace-nowrap">{{ $arc->tanggal_surat?->format('d M Y') ?? '-' }}</td>
                            <td class="px-4 py-3 text-[#1E293B]">{{ $arc->tujuan_penerima }}</td>
                            <td class="px-4 py-3 text-[#64748B] whitespace-nowrap">{{ $arc->pembuat_surat }}</td>
                            <td class="px-4 py-3 text-[#64748B] whitespace-nowrap">{{ $arc->tanggal_persetujuan?->format('d M Y H:i') ?? '-' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('direktorat_office.surat.pdf', $arc->letter_id) }}" target="_blank" class="text-xs font-medium text-[#147D75] hover:underline">Preview</a>
                                    <a href="{{ route('direktorat_office.surat.pdf', ['letter' => $arc->letter_id, 'download' => 1]) }}" class="rounded border border-[#E2E8F0] px-2 py-1 text-[11px] font-medium text-[#1E293B] hover:bg-slate-50">Unduh PDF</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-[#64748B]">Belum ada surat keluar yang diarsipkan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($archives->hasPages())
            <div class="border-t border-[#E2E8F0] px-4 py-3">{{ $archives->links() }}</div>
        @endif
    </div>
</div>
@endsection
