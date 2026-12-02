@extends('direktorat_office.layout')

@section('title', 'Buat Surat Keluar — DITISIP Office')
@section('page_title', 'Buat Surat Keluar')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    {{-- Header --}}
    <div class="flex flex-col gap-2 border-b border-[#E2E8F0] pb-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-lg font-semibold text-[#1E293B]">Buat Surat Keluar</h1>
            <p class="text-xs text-[#64748B]">Lengkapi data surat keluar secara terstruktur untuk disimpan sebagai draft atau dikirim untuk pemeriksaan.</p>
        </div>
        <a href="{{ route('direktorat_office.surat.index') }}" class="inline-flex items-center gap-1.5 rounded-md border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-medium text-[#64748B] hover:bg-slate-50">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            <span>Kembali ke Daftar</span>
        </a>
    </div>

    <form method="POST" action="{{ route('direktorat_office.surat.store') }}" enctype="multipart/form-data" class="space-y-5 text-xs">
        @csrf

        {{-- Bagian 1: Informasi Utama Surat --}}
        <div class="rounded-md border border-[#E2E8F0] bg-white p-5 space-y-4">
            <div class="border-b border-[#E2E8F0] pb-2.5">
                <h2 class="text-sm font-semibold text-[#1E293B]">1. Informasi Utama Surat</h2>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block font-medium text-[#1E293B]">Keperluan Surat <span class="text-[#DC2626]">*</span></label>
                    <input type="text" name="keperluan_surat" value="{{ old('keperluan_surat') }}" required
                           placeholder="Contoh: Undangan Rapat / Penugasan Tim"
                           class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Jenis Surat <span class="text-[#DC2626]">*</span></label>
                    <select name="jenis_surat" required class="mt-1.5 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2 focus:border-[#147D75] focus:outline-none">
                        @foreach(['Surat Undangan', 'Surat Tugas', 'Surat Permohonan', 'Nota Dinas', 'Surat Pengantar', 'Surat Keterangan'] as $type)
                            <option value="{{ $type }}" {{ old('jenis_surat') === $type ? 'selected' : '' }}>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block font-medium text-[#1E293B]">Nomor Surat <span class="text-[#64748B] font-normal">(Opsional)</span></label>
                    <input type="text" name="nomor_surat" value="{{ old('nomor_surat') }}" placeholder="Saran: {{ $suggestedNomor }}"
                           class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Perihal <span class="text-[#DC2626]">*</span></label>
                    <input type="text" name="perihal" value="{{ old('perihal') }}" required placeholder="Perihal resmi surat"
                           class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block font-medium text-[#1E293B]">Prioritas <span class="text-[#DC2626]">*</span></label>
                    <select name="prioritas" required class="mt-1.5 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2 focus:border-[#147D75] focus:outline-none">
                        <option value="Normal">Normal</option>
                        <option value="Segera">Segera</option>
                        <option value="Sangat Segera">Sangat Segera</option>
                    </select>
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Tenggat Waktu</label>
                    <input type="date" name="tenggat_waktu" value="{{ old('tenggat_waktu', now()->addDays(5)->toDateString()) }}"
                           class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
            </div>
        </div>

        {{-- Bagian 2: Detail Agenda & Pelaksanaan --}}
        <div class="rounded-md border border-[#E2E8F0] bg-white p-5 space-y-4">
            <div class="border-b border-[#E2E8F0] pb-2.5">
                <h2 class="text-sm font-semibold text-[#1E293B]">2. Detail Pelaksanaan &amp; Agenda</h2>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block font-medium text-[#1E293B]">Tanggal</label>
                    <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat', now()->toDateString()) }}"
                           class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Waktu</label>
                    <input type="text" name="waktu_surat" value="{{ old('waktu_surat') }}" placeholder="Contoh: 09.00 - 11.30 WIB"
                           class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block font-medium text-[#1E293B]">Agenda</label>
                    <input type="text" name="agenda" value="{{ old('agenda') }}" placeholder="Agenda kegiatan atau pembahasan"
                           class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Tempat</label>
                    <input type="text" name="tempat" value="{{ old('tempat') }}" placeholder="Contoh: Ruang Rapat DITISIP Lt. 2"
                           class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block font-medium text-[#1E293B]">Undangan / Pihak yang Diundang</label>
                <textarea name="pihak_diundang" rows="2" placeholder="Daftar pihak yang diundang..."
                          class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">{{ old('pihak_diundang') }}</textarea>
            </div>
        </div>

        {{-- Bagian 3: Pengirim, Tujuan & Pemeriksa --}}
        <div class="rounded-md border border-[#E2E8F0] bg-white p-5 space-y-4">
            <div class="border-b border-[#E2E8F0] pb-2.5">
                <h2 class="text-sm font-semibold text-[#1E293B]">3. Unit Pengusul, Tujuan &amp; Pemeriksa</h2>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block font-medium text-[#1E293B]">Unit Pengusul <span class="text-[#DC2626]">*</span></label>
                    <input type="text" name="unit" value="{{ old('unit', 'Direktorat DITISIP') }}" required
                           class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
                <div>
                    <label class="block font-medium text-[#1E293B]">Tujuan / Penerima Surat <span class="text-[#DC2626]">*</span></label>
                    <input type="text" name="tujuan_penerima" value="{{ old('tujuan_penerima') }}" required placeholder="Kepada Yth..."
                           class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block font-medium text-[#1E293B]">Unit Pemeriksa (Reviewer)</label>
                <select name="reviewer_unit" class="mt-1.5 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2 focus:border-[#147D75] focus:outline-none">
                    <option value="">-- Sesuaikan Kebutuhan Surat --</option>
                    @foreach($reviewerUnits as $ru)
                        <option value="{{ $ru }}" {{ old('reviewer_unit') === $ru ? 'selected' : '' }}>{{ $ru }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Bagian 4: Naskah Surat & Lampiran --}}
        <div class="rounded-md border border-[#E2E8F0] bg-white p-5 space-y-4">
            <div class="border-b border-[#E2E8F0] pb-2.5">
                <h2 class="text-sm font-semibold text-[#1E293B]">4. Naskah Surat &amp; Lampiran</h2>
            </div>

            <div>
                <label class="block font-medium text-[#1E293B]">Ringkasan Isi Surat <span class="text-[#DC2626]">*</span></label>
                <textarea name="ringkasan_isi" rows="2" required class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">{{ old('ringkasan_isi') }}</textarea>
            </div>

            <div>
                <label class="block font-medium text-[#1E293B]">Naskah / Isi Surat Resmi</label>
                <textarea name="isi_surat" rows="6" placeholder="Tuliskan isi naskah surat resmi di sini..."
                          class="mt-1.5 w-full rounded-md border border-[#E2E8F0] p-3 font-mono text-xs focus:border-[#147D75] focus:outline-none">{{ old('isi_surat') }}</textarea>
            </div>

            <div>
                <label class="block font-medium text-[#1E293B]">Lampiran Pendukung <span class="text-[#64748B] font-normal">(Opsional, PDF/DOC/IMG maks 5MB)</span></label>
                <input type="file" name="lampiran" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="mt-1.5 w-full rounded-md border border-[#E2E8F0] px-3 py-1.5">
            </div>

            <div class="flex flex-wrap justify-end gap-2 border-t border-[#E2E8F0] pt-4">
                <button type="submit" name="submit_mode" value="draft"
                        class="rounded-md border border-[#E2E8F0] bg-white px-4 py-2 font-medium text-[#1E293B] hover:bg-slate-50">
                    Simpan Draft
                </button>
                <button type="submit" name="submit_mode" value="review"
                        class="rounded-md bg-[#172B4D] px-4 py-2 font-medium text-white hover:bg-slate-800">
                    Kirim untuk Review
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
