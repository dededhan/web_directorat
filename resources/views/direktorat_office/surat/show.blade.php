@extends('direktorat_office.layout')

@section('title', $letter->kode_tracking . ' — Detail Surat')
@section('page_title', 'Detail Surat: ' . $letter->kode_tracking)

@section('content')
<div x-data="{ activeTab: 'info' }" class="space-y-4">
    {{-- Breadcrumb & Top Actions --}}
    <div class="flex flex-col gap-3 border-b border-[#E2E8F0] pb-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-[#64748B]">
                <a href="{{ route('direktorat_office.surat.index') }}" class="hover:text-[#1E293B]">Daftar Surat</a>
                <span>/</span>
                <span class="font-medium text-[#1E293B]">{{ $letter->kode_tracking }}</span>
            </div>
            <h1 class="mt-1 text-base font-semibold text-[#1E293B]">{{ $letter->perihal }}</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('direktorat_office.surat.pdf', $letter->id) }}" target="_blank"
               class="inline-flex items-center gap-1.5 rounded-md border border-[#E2E8F0] bg-white px-3 py-1.5 text-xs font-medium text-[#1E293B] hover:bg-slate-50">
                <i data-lucide="printer" class="h-3.5 w-3.5"></i>
                <span>Preview PDF</span>
            </a>
            <a href="{{ route('direktorat_office.surat.pdf', ['letter' => $letter->id, 'download' => 1]) }}"
               class="inline-flex items-center gap-1.5 rounded-md bg-[#172B4D] px-3 py-1.5 text-xs font-medium text-white hover:bg-slate-800">
                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                <span>Unduh PDF</span>
            </a>
        </div>
    </div>

    {{-- 5-Stage Courier-Style Progress Stepper --}}
    @include('direktorat_office.partials.courier_stepper', ['letter' => $letter])

    {{-- Two-Column Layout --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- Left Column (2/3): Tabs for Info/Draft vs PDF Preview --}}
        <div class="space-y-4 lg:col-span-2">
            <div class="flex gap-1 border-b border-[#E2E8F0] text-xs">
                <button @click="activeTab = 'info'"
                        :class="activeTab === 'info' ? 'border-b-2 border-[#147D75] text-[#147D75] font-semibold' : 'text-[#64748B] hover:text-[#1E293B]'"
                        class="px-4 py-2 transition">
                    Informasi &amp; Draf Surat
                </button>
                <button @click="activeTab = 'pdf'"
                        :class="activeTab === 'pdf' ? 'border-b-2 border-[#147D75] text-[#147D75] font-semibold' : 'text-[#64748B] hover:text-[#1E293B]'"
                        class="px-4 py-2 transition">
                    Preview Dokumen PDF
                </button>
            </div>

            {{-- Tab 1: Metadata & Draft --}}
            <div x-show="activeTab === 'info'" class="space-y-4">
                <div class="rounded-md border border-[#E2E8F0] bg-white p-5">
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-xs sm:grid-cols-2">
                        <div>
                            <dt class="text-[#64748B]">Nomor Permintaan</dt>
                            <dd class="mt-0.5 font-medium text-[#1E293B]">{{ $letter->kode_tracking }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">Nomor Surat</dt>
                            <dd class="mt-0.5 font-medium text-[#1E293B]">{{ $letter->nomor_surat ?? 'Belum diterbitkan' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">Jenis &amp; Keperluan</dt>
                            <dd class="mt-0.5 font-medium text-[#1E293B]">{{ $letter->jenis_surat }}{{ $letter->keperluan_surat ? ' · ' . $letter->keperluan_surat : '' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">Pemohon / Unit</dt>
                            <dd class="mt-0.5 font-medium text-[#1E293B]">{{ $letter->requester?->name ?? $letter->unit }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">PIC Persuratan</dt>
                            <dd class="mt-0.5 font-medium text-[#1E293B]">{{ $letter->pic?->name ?? 'Belum ditugaskan' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[#64748B]">Tanggal &amp; Tenggat</dt>
                            <dd class="mt-0.5 font-medium text-[#1E293B]">
                                {{ $letter->tanggal_pengajuan?->format('d M Y') ?? '-' }} · Tenggat: {{ $letter->tenggat_waktu?->format('d M Y') ?? '-' }}
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-[#64748B]">Lampiran</dt>
                            <dd class="mt-0.5">
                                @if($letter->lampiran_path)
                                    <a href="{{ route('direktorat_office.surat.attachment', $letter->id) }}" class="inline-flex items-center gap-1.5 font-medium text-[#147D75] hover:underline">
                                        <i data-lucide="paperclip" class="h-3.5 w-3.5"></i>
                                        <span>Unduh Dokumen Lampiran</span>
                                    </a>
                                @else
                                    <span class="text-[#64748B]">Tidak ada lampiran</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                @auth
                    @php
                        $roleSvc = app(\App\Services\DirektoratOffice\OfficeRoleService::class);
                    @endphp
                    @if(!$letter->is_locked && $roleSvc->can(auth()->user(), 'draft_letter'))
                        <div class="rounded-md border border-[#E2E8F0] bg-white p-5">
                            <h2 class="text-sm font-semibold text-[#1E293B]">Pengelolaan Draf &amp; Penugasan Reviewer</h2>
                            <form method="POST" action="{{ route('direktorat_office.surat.update_draft', $letter->id) }}" enctype="multipart/form-data" class="mt-3 space-y-3 text-xs">
                                @csrf
                                @method('PUT')
                                <div>
                                    <label class="block font-medium text-[#1E293B]">Isi Naskah Surat</label>
                                    <textarea name="isi_surat" rows="6" class="mt-1 w-full rounded-md border border-[#E2E8F0] p-3 font-mono text-xs text-[#1E293B] focus:border-[#147D75] focus:outline-none">{{ old('isi_surat', $letter->isi_surat) }}</textarea>
                                </div>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="block font-medium text-[#1E293B]">Reviewer</label>
                                        <select name="reviewer_id" class="mt-1 w-full rounded-md border border-[#E2E8F0] bg-white px-3 py-2 focus:border-[#147D75] focus:outline-none">
                                            <option value="">-- Pilih Reviewer --</option>
                                            @foreach($reviewers as $rev)
                                                <option value="{{ $rev->id }}" {{ $letter->reviewer_id === $rev->id ? 'selected' : '' }}>{{ $rev->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-medium text-[#1E293B]">Nomor Surat</label>
                                        <input type="text" name="nomor_surat" value="{{ old('nomor_surat', $letter->nomor_surat) }}" class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none">
                                    </div>
                                </div>
                                <div>
                                    <label class="block font-medium text-[#1E293B]">Ganti / Tambah Lampiran</label>
                                    <input type="file" name="lampiran" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-1.5">
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="rounded-md bg-[#147D75] px-4 py-2 font-medium text-white hover:bg-teal-800">
                                        Simpan Draf
                                    </button>
                                </div>
                            </form>
                        </div>
                    @endif
                @endauth
            </div>

            {{-- Tab 2: PDF Preview --}}
            <div x-show="activeTab === 'pdf'" x-cloak class="rounded-md border border-[#E2E8F0] bg-white p-4">
                <div class="overflow-hidden rounded border border-[#E2E8F0] bg-slate-50">
                    <iframe src="{{ route('direktorat_office.surat.pdf', $letter->id) }}" class="h-[600px] w-full" title="Preview PDF Surat"></iframe>
                </div>
            </div>
        </div>

        {{-- Right Column (1/3): Stage-Aware Action Panel + Vertical Timeline --}}
        <div class="space-y-4">
            @auth
                @php
                    $roleSvc = app(\App\Services\DirektoratOffice\OfficeRoleService::class);
                    $canSubmitReview = $roleSvc->can(auth()->user(), 'submit_review');
                    $canReviewLetter = $roleSvc->can(auth()->user(), 'review_letter');
                    $canApproveLetter = $roleSvc->can(auth()->user(), 'approve_letter');
                    $canPrintLetter = $roleSvc->can(auth()->user(), 'print_letter');
                    $canResubmit = $roleSvc->can(auth()->user(), 'create_request') || $canSubmitReview;
                    $hasActionButton = match ($letter->stage) {
                        'request' => $canSubmitReview,
                        'review' => $canReviewLetter,
                        'revisi' => $canResubmit,
                        'approve' => $canApproveLetter,
                        'print' => $canPrintLetter,
                        default => false,
                    };
                @endphp
                <div class="rounded-md border border-[#E2E8F0] bg-white p-5">
                    <h2 class="text-sm font-semibold text-[#1E293B]">Tindakan Alur Surat</h2>
                    <p class="mt-0.5 text-xs text-[#64748B]">Tahap saat ini: <strong class="uppercase text-[#172B4D]">{{ $letter->stage }}</strong></p>

                    @if($letter->is_locked)
                        <div class="mt-3 rounded border border-emerald-200 bg-emerald-50 p-3 text-xs text-[#15803D]">
                            Surat ini telah disetujui, dicetak, dan disimpan ke <strong>Arsip Surat Keluar</strong>.
                        </div>
                    @elseif(!$hasActionButton)
                        <div class="mt-3 rounded border border-[#E2E8F0] bg-slate-50 p-3 text-xs text-[#64748B]">
                            @if($letter->stage === 'request')
                                Permintaan surat sedang menunggu diproses oleh PIC Persuratan.
                            @elseif($letter->stage === 'review')
                                Surat sedang dalam tahap pemeriksaan oleh Tim Reviewer.
                            @elseif($letter->stage === 'approve')
                                Menunggu persetujuan Direktur untuk menerbitkan nomor surat resmi.
                            @elseif($letter->stage === 'print')
                                Surat telah disetujui dan siap diunduh sebagai PDF.
                            @else
                                Tidak ada tindakan yang diperlukan saat ini.
                            @endif
                        </div>
                    @else
                        <form method="POST" action="{{ route('direktorat_office.surat.transition', $letter->id) }}" class="mt-3 space-y-3 text-xs">
                            @csrf
                            <div>
                                <label class="block font-medium text-[#1E293B]">Catatan</label>
                                <textarea name="note" rows="3" placeholder="Tuliskan catatan (wajib diisi jika meminta revisi)..."
                                          class="mt-1 w-full rounded-md border border-[#E2E8F0] px-3 py-2 focus:border-[#147D75] focus:outline-none"></textarea>
                            </div>

                            <div class="space-y-2">
                                @if($letter->stage === 'request' && $canSubmitReview)
                                    <button type="submit" name="action" value="submit_review"
                                            class="w-full rounded-md bg-[#172B4D] px-3 py-2 font-medium text-white hover:bg-slate-800">
                                        Kirim untuk Review
                                    </button>
                                @elseif($letter->stage === 'review' && $canReviewLetter)
                                    <button type="submit" name="action" value="send_to_approval"
                                            class="w-full rounded-md bg-[#147D75] px-3 py-2 font-medium text-white hover:bg-teal-800">
                                        Setujui Review &amp; Ajukan Approval
                                    </button>
                                    <button type="submit" name="action" value="request_revision"
                                            onclick="return confirm('Kembalikan surat ini untuk revisi?')"
                                            class="w-full rounded-md border border-red-200 bg-red-50 px-3 py-2 font-medium text-[#DC2626] hover:bg-red-100">
                                        Kembalikan untuk Revisi
                                    </button>
                                @elseif($letter->stage === 'revisi' && $canResubmit)
                                    <button type="submit" name="action" value="resubmit"
                                            class="w-full rounded-md bg-[#172B4D] px-3 py-2 font-medium text-white hover:bg-slate-800">
                                        Ajukan Ulang Setelah Revisi
                                    </button>
                                @elseif($letter->stage === 'approve' && $canApproveLetter)
                                    <button type="submit" name="action" value="approve"
                                            onclick="return confirm('Setujui surat ini dan terbitkan nomor surat resmi?')"
                                            class="w-full rounded-md bg-[#172B4D] px-3 py-2 font-medium text-white hover:bg-slate-800">
                                        Approve Direktur &amp; Terbitkan Nomor
                                    </button>
                                    <button type="submit" name="action" value="request_revision"
                                            onclick="return confirm('Kembalikan surat ini untuk revisi?')"
                                            class="w-full rounded-md border border-red-200 bg-red-50 px-3 py-2 font-medium text-[#DC2626] hover:bg-red-100">
                                        Kembalikan untuk Revisi
                                    </button>
                                @elseif($letter->stage === 'print' && $canPrintLetter)
                                    <button type="submit" name="action" value="mark_printed"
                                            class="w-full rounded-md bg-[#147D75] px-3 py-2 font-medium text-white hover:bg-teal-800">
                                        Cetak &amp; Simpan ke Arsip Surat Keluar
                                    </button>
                                @endif
                            </div>
                        </form>
                    @endif
                </div>
            @endauth

            {{-- Courier-Style Vertical Timeline --}}
            @include('direktorat_office.partials.courier_timeline', [
                'letter' => $letter,
                'heading' => 'Lacak Proses Surat',
            ])
        </div>
    </div>
</div>
@endsection
