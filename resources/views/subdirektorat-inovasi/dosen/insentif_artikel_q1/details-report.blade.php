@extends('subdirektorat-inovasi.dosen.index')

@php
if (!function_exists('getStatusInfoQ1DosenDetail')) {
    function getStatusInfoQ1DosenDetail($status) {
        switch ($status) {
            case 'diajukan':
                return ['color' => 'blue', 'icon' => 'bx-info-circle', 'text' => 'Diajukan'];
            case 'diverifikasi':
                return ['color' => 'yellow', 'icon' => 'bx-search-alt', 'text' => 'Diverifikasi'];
            case 'disetujui':
                return ['color' => 'green', 'icon' => 'bx-check-circle', 'text' => 'Disetujui'];
            case 'ditolak':
                return ['color' => 'red', 'icon' => 'bx-x-circle', 'text' => 'Ditolak'];
            default:
                return ['color' => 'gray', 'icon' => 'bx-question-mark', 'text' => ucfirst($status)];
        }
    }
}
$statusInfo = getStatusInfoQ1DosenDetail($report->status);
$fakultasName = $report->user?->profile?->fakultas?->name
    ?? $report->user?->profile?->prodi?->fakultas?->name
    ?? '-';
@endphp

@section('content')
<div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- Breadcrumb dan Header --}}
        <header class="mb-10">
            <nav class="text-sm text-gray-500 mb-3" aria-label="Breadcrumb">
                <ol class="list-none p-0 inline-flex items-center space-x-2">
                    <li><a href="{{ route('subdirektorat-inovasi.dosen.dashboard') }}" class="hover:text-teal-600 transition-colors duration-200">Home</a></li>
                    <li><i class='bx bx-chevron-right text-base text-gray-400'></i></li>
                    <li><a href="{{ route('subdirektorat-inovasi.dosen.insentif_artikel_q1.manajemen') }}" class="hover:text-teal-600 transition-colors duration-200">Insentif Artikel Q1</a></li>
                    <li><i class='bx bx-chevron-right text-base text-gray-400'></i></li>
                    <li class="font-medium text-gray-800">Detail Usulan</li>
                </ol>
            </nav>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl lg:text-3xl font-bold text-gray-800">Detail Usulan Insentif Artikel Q1</h1>
                    <p class="mt-2 text-gray-600 text-base">Sesi: <strong class="text-teal-700">{{ $report->session->nama_sesi }}</strong></p>
                </div>
                <div class="flex items-center gap-3 flex-shrink-0">
                    <a href="{{ route('subdirektorat-inovasi.dosen.insentif_artikel_q1.manajemen') }}"
                       class="inline-flex items-center px-4 py-2.5 bg-gray-200 text-gray-800 font-semibold rounded-xl hover:bg-gray-300 transition-all">
                        <i class='bx bx-arrow-back mr-2 text-lg'></i>
                        Kembali
                    </a>
                    @if (in_array($report->status, ['diajukan', 'ditolak']))
                        <a href="{{ route('subdirektorat-inovasi.dosen.insentif_artikel_q1.edit', $report) }}"
                           class="inline-flex items-center px-4 py-2.5 bg-gradient-to-r from-yellow-500 to-yellow-600 text-white font-semibold rounded-xl hover:from-yellow-600 hover:to-yellow-700 transition-all shadow-md">
                            <i class='bx bx-edit-alt mr-2 text-lg'></i>
                            Edit Usulan
                        </a>
                    @endif
                </div>
            </div>
        </header>

        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
            {{-- Header Card --}}
            <div class="bg-gradient-to-r from-teal-500 to-teal-600 px-6 lg:px-8 py-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 text-white">
                    <div>
                        <h2 class="text-xl lg:text-2xl font-bold flex items-center">
                            <i class='bx bxs-book-bookmark mr-3 text-2xl'></i>
                            Usulan Insentif Artikel Di Jurnal Berputasi Q1
                        </h2>
                        <p class="mt-2 text-teal-100">Diajukan pada {{ $report->created_at?->isoFormat('D MMMM Y, HH:mm') }}</p>
                    </div>
                    <div class="flex-shrink-0">
                        <div class="bg-{{ $statusInfo['color'] }}-100 text-{{ $statusInfo['color'] }}-800 px-4 py-2.5 rounded-xl border-2 border-{{ $statusInfo['color'] }}-200">
                            <p class="text-xs font-bold uppercase tracking-wide">Status Usulan</p>
                            <p class="text-sm font-semibold flex items-center">
                                <i class='bx {{ $statusInfo['icon'] }} mr-1'></i>
                                {{ $statusInfo['text'] }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-6 lg:p-8 space-y-8">
                @if (!empty($report->catatan_admin))
                    <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded-lg shadow-sm">
                        <div class="flex items-start">
                            <i class='bx bx-message-detail text-blue-400 text-xl flex-shrink-0'></i>
                            <div class="ml-3">
                                <h3 class="text-sm font-bold text-blue-800">Catatan dari Admin</h3>
                                <p class="text-sm text-blue-700 mt-1 whitespace-pre-wrap">{{ $report->catatan_admin }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Identitas Pengusul --}}
                <div class="bg-gray-50 border border-gray-200 rounded-xl p-5">
                    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide mb-4 flex items-center">
                        <i class='bx bx-user-circle text-teal-600 text-xl mr-2'></i>
                        Identitas Pengusul
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Lengkap serta Gelar</label>
                            <p class="text-gray-900 font-semibold">{{ $report->user->name ?? '-' }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Fakultas</label>
                            <p class="text-gray-900 font-semibold">{{ $fakultasName }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">NIDN / NUPTK / NIDK</label>
                            <p class="text-gray-900 font-semibold">{{ $report->user?->profile?->identifier_number ?? '-' }}</p>
                        </div>
                    </div>
                </div>

                {{-- Detail Artikel --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 text-sm">
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Judul Artikel</label>
                        <p class="text-gray-900 font-semibold text-base leading-relaxed">{{ $report->judul_artikel }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Nama Jurnal Q1</label>
                        <p class="text-gray-800 font-medium">{{ $report->nama_jurnal }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Jenis Artikel</label>
                        <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold bg-teal-50 text-teal-800 border border-teal-200">
                            {{ $report->jenis_artikel_label }}
                        </span>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Tanggal Terbit</label>
                        <p class="text-gray-800">{{ $report->tanggal_terbit?->isoFormat('D MMMM Y') ?? '-' }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Sebagai Luaran</label>
                        <p class="text-gray-800 font-medium">{{ $report->sebagai_luaran_display }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">Sebagai Luaran Tahun</label>
                        <p class="text-gray-800 font-medium">{{ $report->sebagai_luaran_tahun }}</p>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">SDGs</label>
                        <div class="flex flex-wrap gap-2">
                            @forelse ($report->sdgs ?? [] as $sdg)
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-800 border border-indigo-200">
                                    {{ $sdg }}
                                </span>
                            @empty
                                <span class="text-gray-400">-</span>
                            @endforelse
                        </div>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">URL Artikel</label>
                        <a href="{{ $report->url_artikel }}" target="_blank" rel="noopener noreferrer"
                           class="text-teal-600 hover:text-teal-800 hover:underline break-all inline-flex items-center gap-1">
                            <span>{{ $report->url_artikel }}</span>
                            <i class='bx bx-link-external text-base'></i>
                        </a>
                    </div>
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-bold uppercase text-gray-500 mb-2">URL ID Scopus</label>
                        <a href="{{ $report->url_id_scopus }}" target="_blank" rel="noopener noreferrer"
                           class="text-teal-600 hover:text-teal-800 hover:underline break-all inline-flex items-center gap-1">
                            <span>{{ $report->url_id_scopus }}</span>
                            <i class='bx bx-link-external text-base'></i>
                        </a>
                    </div>
                </div>

                {{-- Dokumen Pendukung --}}
                <div class="border-t-2 border-gray-100 pt-6">
                    <h4 class="text-sm font-bold text-gray-800 mb-4 flex items-center">
                        <i class='bx bx-cloud-download text-blue-500 mr-2'></i>
                        Dokumen Pendukung
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <a href="{{ asset('storage/' . $report->surat_pernyataan_path) }}"
                           target="_blank"
                           class="flex items-center p-4 bg-gradient-to-br from-red-50 to-red-100 border-2 border-red-200 rounded-xl hover:from-red-100 hover:to-red-200 transition-all duration-200 group">
                            <i class='bx bxs-file-pdf text-red-500 text-3xl mr-3 group-hover:scale-110 transition-transform'></i>
                            <div>
                                <p class="font-semibold text-gray-800 text-sm">Surat Pernyataan</p>
                                <p class="text-xs text-gray-500">Klik untuk melihat PDF</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
