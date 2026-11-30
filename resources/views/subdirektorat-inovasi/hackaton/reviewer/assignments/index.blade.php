@extends('subdirektorat-inovasi.hackaton.layout')

@section('title', 'Tugas Penilaian Reviewer | Hackaton UNJ')

@section('content_hackaton')
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Tugas Penilaian Reviewer</h1>
                <p class="text-sm text-gray-500 mt-0.5">Daftar proposal &amp; tahapan Hackaton yang ditugaskan kepada Anda secara spesifik per Tahap.</p>
            </div>
            <a href="{{ route('hackaton.reviewer.dashboard') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Dashboard
            </a>
        </div>

        {{-- Submissions List --}}
        <div class="space-y-4">
            @forelse($submissions as $sub)
                @php
                    $myAssignments = $sub->reviewerAssignments->sortBy(fn($a) => ($a->tahap->tahap_ke ?? 0) * 10 + ($a->review_type === 'administratif' ? 1 : 2));
                    $firstTahapId = $myAssignments->first()?->hackaton_tahap_id;
                @endphp
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition">
                    <div class="p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        {{-- Main Info --}}
                        <div class="flex-1 min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-gray-900 truncate">
                                    {{ $sub->identitas->nama_produk ?? $sub->session->nama_sesi }}
                                </h3>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-700">
                                    {{ $sub->kategori_label }}
                                </span>
                            </div>

                            <p class="text-xs text-gray-500 flex flex-wrap items-center gap-2">
                                <span><i class="fas fa-layer-group text-gray-400 mr-1"></i> {{ $sub->session->nama_sesi }}</span>
                                <span>•</span>
                                <span><i class="fas fa-user text-gray-400 mr-1"></i> Ketua: <strong>{{ $sub->user->name ?? '—' }}</strong></span>
                                <span>•</span>
                                <span>ID: #{{ $sub->id }}</span>
                            </p>

                            {{-- Per-Tahap Assigned Badges --}}
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                @foreach ($myAssignments as $assign)
                                    @php
                                        $tLabel = $assign->tahap ? "Tahap {$assign->tahap->tahap_ke}" : 'Tahap';
                                    @endphp
                                    @if ($assign->review_type === 'administratif')
                                        @php
                                            $aRev = $sub->adminReviews->firstWhere('hackaton_tahap_id', $assign->hackaton_tahap_id);
                                        @endphp
                                        <a href="{{ route('hackaton.reviewer.assignments.show', [$sub, 'tahap_id' => $assign->hackaton_tahap_id]) }}"
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold border transition {{ $aRev ? 'bg-emerald-100 text-emerald-800 border-emerald-200 hover:bg-emerald-200' : 'bg-amber-100 text-amber-900 border-amber-200 hover:bg-amber-200' }}">
                                            <i class="fas {{ $aRev ? 'fa-check-circle' : 'fa-clipboard-check' }} mr-1.5"></i>
                                            {{ $tLabel }} · Administratif:
                                            {{ $aRev ? "{$aRev->terpenuhi_count}/{$aRev->total_items} (" . number_format($aRev->persentase, 1) . '%)' : 'Menunggu' }}
                                        </a>
                                    @else
                                        @php
                                            $sRev = $sub->substantifReviews->firstWhere('hackaton_tahap_id', $assign->hackaton_tahap_id);
                                        @endphp
                                        @if ($assign->hasConflict())
                                            <a href="{{ route('hackaton.reviewer.assignments.show', [$sub, 'tahap_id' => $assign->hackaton_tahap_id]) }}"
                                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200 hover:bg-rose-200 transition">
                                                <i class="fas fa-ban mr-1.5"></i>
                                                {{ $tLabel }} · Substantif: Konflik Kepentingan
                                            </a>
                                        @else
                                            <a href="{{ route('hackaton.reviewer.assignments.show', [$sub, 'tahap_id' => $assign->hackaton_tahap_id]) }}"
                                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold border transition {{ $sRev ? 'bg-indigo-100 text-indigo-900 border-indigo-200 hover:bg-indigo-200' : 'bg-blue-100 text-blue-900 border-blue-200 hover:bg-blue-200' }}">
                                                <i class="fas {{ $sRev ? 'fa-star' : 'fa-clock' }} mr-1.5"></i>
                                                {{ $tLabel }} · Substantif:
                                                {{ $sRev ? 'NP ' . number_format($sRev->total_nilai, 2) . '/100' : 'Menunggu' }}
                                            </a>
                                        @endif
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        {{-- Action Button --}}
                        <div class="flex-shrink-0">
                            <a href="{{ route('hackaton.reviewer.assignments.show', [$sub, 'tahap_id' => $firstTahapId]) }}"
                                class="inline-flex items-center justify-center px-5 py-2.5 bg-gray-950 hover:bg-gray-800 text-white text-xs font-bold rounded-xl transition shadow">
                                <i class="fas fa-edit mr-1.5"></i> Buka &amp; Nilai Proposal
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                    <div class="w-16 h-16 bg-amber-50 text-amber-500 rounded-2xl flex items-center justify-center mx-auto mb-4 text-2xl">
                        <i class="fas fa-clipboard-check"></i>
                    </div>
                    <h3 class="text-base font-bold text-gray-800">Belum Ada Tugas Penilaian</h3>
                    <p class="text-xs text-gray-400 mt-1 max-w-md mx-auto">
                        Saat ini administrator belum mengalokasikan proposal Hackaton ke akun reviewer Anda.
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if ($submissions->hasPages())
            <div class="mt-4">
                {{ $submissions->links() }}
            </div>
        @endif

    </div>
@endsection
