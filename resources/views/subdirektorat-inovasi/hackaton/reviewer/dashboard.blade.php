@extends('subdirektorat-inovasi.hackaton.layout')

@section('title', 'Dashboard Reviewer | Hackaton UNJ')

@section('content_hackaton')
    <div class="space-y-6">

        {{-- Header Banner --}}
        <div class="border-b-4 border-gray-950 pb-8">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="mb-3 text-sm font-black uppercase tracking-[0.18em] text-emerald-700">Panel Reviewer Hackaton</p>
                    <h1 class="text-4xl font-black tracking-tight text-gray-950 sm:text-5xl">Selamat datang, {{ auth()->user()->name }}.</h1>
                    <p class="mt-3 max-w-2xl text-lg text-gray-700">Kelola tugas Review Administratif (Tahap 1) dan Penilaian Substantif (Tahap 2) untuk proposal tim Hackaton.</p>
                </div>
                <a href="{{ route('hackaton.reviewer.assignments.index') }}" class="inline-flex min-h-12 items-center justify-center bg-emerald-700 px-6 py-3 text-base font-black text-white hover:bg-emerald-800">Mulai penilaian <span aria-hidden="true" class="ml-2">→</span></a>
            </div>
        </div>

        {{-- Stats Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            {{-- Assigned --}}
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Total Tugas Penilaian</p>
                    <p class="text-3xl font-extrabold text-gray-900 mt-2">{{ $assigned }}</p>
                    <p class="text-xs text-gray-500 mt-1">
                        {{ $adminAssigned }} Administratif &bull; {{ $substantifAssigned }} Substantif
                    </p>
                </div>
                <div class="w-14 h-14 border-2 border-gray-950 bg-gray-100 text-gray-950 flex items-center justify-center text-xl">
                    <i class="fas fa-clipboard-list"></i>
                </div>
            </div>

            {{-- Reviewed --}}
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Sudah Selesai</p>
                    <p class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $reviewed }}</p>
                    <p class="text-xs text-gray-500 mt-1">Penilaian sudah tersimpan</p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>

            {{-- Pending --}}
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Menunggu Penilaian</p>
                    <p class="text-3xl font-extrabold text-amber-600 mt-2">{{ $pending }}</p>
                    <p class="text-xs text-gray-500 mt-1">Perlu ditindaklanjuti</p>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                    <i class="fas fa-hourglass-half"></i>
                </div>
            </div>
        </div>

        {{-- Guide & Action --}}
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
            <h2 class="text-base font-bold text-gray-900 mb-3 flex items-center gap-2">
                <i class="fas fa-info-circle text-amber-500"></i> Alur Penilaian Reviewer
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-gray-600">
                <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-amber-100 text-amber-800 font-bold mb-2">1</span>
                    <h3 class="font-bold text-gray-800 mb-1">Tahap 1: Review Administratif</h3>
                    <p>Periksa kelengkapan berkas proposal berdasarkan daftar ceklis (Ada / Tidak) beserta catatan per item. Persentase kelengkapan dihitung otomatis.</p>
                </div>
                <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-amber-100 text-amber-800 font-bold mb-2">2</span>
                    <h3 class="font-bold text-gray-800 mb-1">Konfirmasi Bebas Konflik</h3>
                    <p>Pada penugasan Tahap 2 (Substantif), nyatakan bebas konflik kepentingan sebelum menilai, atau tolak penugasan bila terdapat konflik.</p>
                </div>
                <div class="p-4 bg-gray-50 rounded-xl border border-gray-100">
                    <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-amber-100 text-amber-800 font-bold mb-2">3</span>
                    <h3 class="font-bold text-gray-800 mb-1">Tahap 2: Penilaian Substantif</h3>
                    <p>Beri nilai 1–4 pada setiap butir di kriteria berbobot (K1–K5). Nilai Proposal (0–100) otomatis terakumulasi ke rekap ranking Admin.</p>
                </div>
            </div>
            <div class="mt-6 pt-4 border-t border-gray-100 flex items-center justify-between">
                <p class="text-xs text-gray-500">Ingin melihat daftar proposal yang ditugaskan sekarang?</p>
                <a href="{{ route('hackaton.reviewer.assignments.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold rounded-xl transition">
                    Lihat Semua Penugasan <i class="fas fa-arrow-right ml-1.5"></i>
                </a>
            </div>
        </div>

    </div>
@endsection
