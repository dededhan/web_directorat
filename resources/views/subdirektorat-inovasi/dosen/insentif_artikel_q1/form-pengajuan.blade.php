@extends('subdirektorat-inovasi.dosen.index')

@php
    $fakultasName = $user->profile?->fakultas?->name
        ?? $user->profile?->prodi?->fakultas?->name
        ?? null;
    $identifierNumber = $user->profile?->identifier_number ?? null;
    $isMissingIdentity = empty($fakultasName) || empty($identifierNumber);
    $oldSdgs = old('sdgs', []);
    $oldSebagaiLuaran = old('sebagai_luaran', '');
@endphp

@section('content')
<div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100"
     x-data="{ sebagaiLuaran: @js($oldSebagaiLuaran) }">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- Breadcrumb dan Header --}}
        <header class="mb-10">
            <nav class="text-sm text-gray-500 mb-3" aria-label="Breadcrumb">
                <ol class="list-none p-0 inline-flex items-center space-x-2">
                    <li><a href="{{ route('subdirektorat-inovasi.dosen.dashboard') }}"
                            class="hover:text-teal-600 transition-colors duration-200">Home</a></li>
                    <li><i class='bx bx-chevron-right text-base text-gray-400'></i></li>
                    <li><a href="{{ route('subdirektorat-inovasi.dosen.insentif_artikel_q1.list-sesi') }}"
                            class="hover:text-teal-600 transition-colors duration-200">Insentif Artikel Q1</a></li>
                    <li><i class='bx bx-chevron-right text-base text-gray-400'></i></li>
                    <li class="font-medium text-gray-800">Formulir Pengajuan</li>
                </ol>
            </nav>
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-gray-800">Usulan Insentif Artikel Di Jurnal Berputasi Q1 (Program Equity)</h1>
                <p class="mt-2 text-gray-600 text-base">Sesi aktif: <strong class="text-teal-700">{{ $session->nama_sesi }}</strong></p>
            </div>
        </header>

        {{-- Alert Messages --}}
        @if (session('error'))
            <div class="mb-6 bg-red-50 border-l-4 border-red-400 p-4 rounded-lg shadow-sm" role="alert">
                <div class="flex items-start">
                    <i class='bx bx-error-circle text-red-400 text-xl flex-shrink-0'></i>
                    <div class="ml-3">
                        <h3 class="text-sm font-bold text-red-800">Terjadi Kesalahan</h3>
                        <p class="text-sm text-red-700 mt-1">{{ session('error') }}</p>
                    </div>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 bg-red-50 border-l-4 border-red-400 p-4 rounded-lg shadow-sm" role="alert">
                <div class="flex items-start">
                    <i class='bx bx-error-circle text-red-400 text-xl flex-shrink-0'></i>
                    <div class="ml-3">
                        <h3 class="text-sm font-bold text-red-800">Periksa kembali isian formulir</h3>
                        <ul class="list-disc pl-5 mt-2 text-sm text-red-700 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        {{-- Identitas Pengusul (Read-Only dari Akun Dosen) --}}
        <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden mb-6">
            <div class="bg-gradient-to-r from-gray-700 to-gray-800 px-6 lg:px-8 py-4">
                <div class="flex items-center justify-between text-white">
                    <div class="flex items-center">
                        <i class='bx bx-user-circle text-2xl mr-3'></i>
                        <h2 class="text-lg font-bold">Identitas Pengusul (Otomatis dari Akun)</h2>
                    </div>
                    <a href="{{ route('subdirektorat-inovasi.dosen.manageprofile.edit') }}"
                       class="text-xs font-semibold bg-white/15 hover:bg-white/25 px-3 py-1.5 rounded-lg transition-colors inline-flex items-center">
                        <i class='bx bx-edit-alt mr-1'></i> Ubah Profil
                    </a>
                </div>
            </div>
            <div class="p-6 lg:p-8">
                @if ($isMissingIdentity)
                    <div class="mb-4 bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-lg">
                        <div class="flex items-start">
                            <i class='bx bx-info-circle text-yellow-500 text-xl flex-shrink-0'></i>
                            <div class="ml-3 text-sm text-yellow-800">
                                <p class="font-semibold">Data profil belum lengkap.</p>
                                <p class="mt-1">Beberapa data identitas (Fakultas atau NIDN/NUPTK/NIDK) masih kosong. Silakan lengkapi di
                                    <a href="{{ route('subdirektorat-inovasi.dosen.manageprofile.edit') }}" class="underline font-semibold hover:text-yellow-900">Halaman Profil</a>
                                    agar data pengusul tercatat lengkap.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-200">
                        <p class="text-xs font-bold uppercase text-gray-500 mb-1">Nama Lengkap serta Gelar</p>
                        <p class="text-gray-900 font-semibold text-sm">{{ $user->name ?? '-' }}</p>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-200">
                        <p class="text-xs font-bold uppercase text-gray-500 mb-1">Fakultas</p>
                        <p class="text-gray-900 font-semibold text-sm">{{ $fakultasName ?? 'Belum diisi' }}</p>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-200">
                        <p class="text-xs font-bold uppercase text-gray-500 mb-1">NIDN / NUPTK / NIDK</p>
                        <p class="text-gray-900 font-semibold text-sm">{{ $identifierNumber ?? 'Belum diisi' }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Form --}}
        <form action="{{ route('subdirektorat-inovasi.dosen.insentif_artikel_q1.store', $session->id) }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden mb-6">
                <div class="bg-gradient-to-r from-teal-500 to-teal-600 px-6 lg:px-8 py-6">
                    <div class="flex items-center text-white">
                        <i class='bx bxs-book-bookmark text-2xl mr-3'></i>
                        <h2 class="text-xl lg:text-2xl font-bold">Data Artikel & Publikasi Q1</h2>
                    </div>
                </div>

                <div class="p-6 lg:p-8 space-y-6">
                    {{-- 1. Judul Artikel --}}
                    <div>
                        <label for="judul_artikel" class="block text-sm font-bold text-gray-700 mb-2">
                            1. Judul Artikel <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="judul_artikel" id="judul_artikel" required
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all text-gray-900"
                               placeholder="Masukkan judul lengkap artikel"
                               value="{{ old('judul_artikel') }}">
                        @error('judul_artikel')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>

                    {{-- 2. Nama Jurnal Q1 --}}
                    <div>
                        <label for="nama_jurnal" class="block text-sm font-bold text-gray-700 mb-2">
                            2. Nama Jurnal Q1 <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama_jurnal" id="nama_jurnal" required
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all text-gray-900"
                               placeholder="Masukkan nama jurnal bereputasi Q1"
                               value="{{ old('nama_jurnal') }}">
                        @error('nama_jurnal')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>

                    {{-- 3. Jenis Artikel & 4. Tanggal Terbit --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="jenis_artikel" class="block text-sm font-bold text-gray-700 mb-2">
                                3. Jenis Artikel <span class="text-red-500">*</span>
                            </label>
                            <select name="jenis_artikel" id="jenis_artikel" required
                                    class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all text-gray-900 bg-white">
                                <option value="">-- Pilih Jenis Artikel --</option>
                                @foreach ($jenisArtikelOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(old('jenis_artikel') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('jenis_artikel')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="tanggal_terbit" class="block text-sm font-bold text-gray-700 mb-2">
                                4. Tanggal Terbit <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="tanggal_terbit" id="tanggal_terbit" required
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all text-gray-900"
                                   value="{{ old('tanggal_terbit') }}">
                            @error('tanggal_terbit')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- 5. SDGs (Multiple Choice) --}}
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-2">
                            5. SDGs (Pilih satu atau lebih) <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 p-4 bg-gray-50 rounded-xl border-2 border-gray-200">
                            @foreach ($sdgsOptions as $index => $sdg)
                                <label class="flex items-start space-x-3 p-2.5 bg-white rounded-lg border border-gray-200 hover:border-teal-400 cursor-pointer transition-colors">
                                    <input type="checkbox" name="sdgs[]" value="{{ $sdg }}"
                                           @checked(in_array($sdg, $oldSdgs))
                                           class="mt-0.5 h-4 w-4 text-teal-600 border-gray-300 rounded focus:ring-teal-500">
                                    <span class="text-sm text-gray-800 leading-snug">
                                        <span class="font-semibold text-teal-700">{{ $index + 1 }}.</span> {{ $sdg }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('sdgs')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        @error('sdgs.*')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>

                    {{-- 6. Sebagai Luaran & 7. Sebagai Luaran Tahun --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="md:col-span-2">
                            <label for="sebagai_luaran" class="block text-sm font-bold text-gray-700 mb-2">
                                6. Sebagai Luaran <span class="text-red-500">*</span>
                            </label>
                            <select name="sebagai_luaran" id="sebagai_luaran" required
                                    x-model="sebagaiLuaran"
                                    class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all text-gray-900 bg-white">
                                <option value="">-- Pilih Sumber Penelitian / Luaran --</option>
                                @foreach ($sebagaiLuaranOptions as $option)
                                    <option value="{{ $option }}" @selected($oldSebagaiLuaran === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                            @error('sebagai_luaran')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="sebagai_luaran_tahun" class="block text-sm font-bold text-gray-700 mb-2">
                                7. Sebagai Luaran Tahun <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="sebagai_luaran_tahun" id="sebagai_luaran_tahun" required
                                   min="1990" max="{{ date('Y') + 1 }}"
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all text-gray-900"
                                   placeholder="Contoh: {{ date('Y') }}"
                                   value="{{ old('sebagai_luaran_tahun') }}">
                            @error('sebagai_luaran_tahun')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Conditional: Penelitian Lainnya --}}
                    <div x-show="sebagaiLuaran === 'Penelitian Lainnya'" x-cloak>
                        <label for="sebagai_luaran_lainnya" class="block text-sm font-bold text-gray-700 mb-2">
                            Sebutkan Sumber Penelitian Lainnya <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="sebagai_luaran_lainnya" id="sebagai_luaran_lainnya"
                               :required="sebagaiLuaran === 'Penelitian Lainnya'"
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all text-gray-900"
                               placeholder="Tuliskan sumber dana / jenis penelitian lainnya"
                               value="{{ old('sebagai_luaran_lainnya') }}">
                        @error('sebagai_luaran_lainnya')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>

                    {{-- 8. URL Artikel & 9. URL ID Scopus --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="url_artikel" class="block text-sm font-bold text-gray-700 mb-2">
                                8. URL Artikel <span class="text-red-500">*</span>
                            </label>
                            <input type="url" name="url_artikel" id="url_artikel" required
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all text-gray-900"
                                   placeholder="https://doi.org/... atau URL artikel"
                                   value="{{ old('url_artikel') }}">
                            @error('url_artikel')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="url_id_scopus" class="block text-sm font-bold text-gray-700 mb-2">
                                9. URL ID Scopus <span class="text-red-500">*</span>
                            </label>
                            <input type="url" name="url_id_scopus" id="url_id_scopus" required
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-teal-500 focus:ring-2 focus:ring-teal-200 transition-all text-gray-900"
                                   placeholder="https://www.scopus.com/authid/detail.uri?authorId=..."
                                   value="{{ old('url_id_scopus') }}">
                            @error('url_id_scopus')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- 10. Upload Surat Pernyataan --}}
                    <div>
                        <label for="surat_pernyataan" class="block text-sm font-bold text-gray-700 mb-2">
                            10. Upload Surat Pernyataan (PDF, Maks. 10MB) <span class="text-red-500">*</span>
                        </label>
                        <input type="file" name="surat_pernyataan" id="surat_pernyataan" accept=".pdf,application/pdf" required
                               class="w-full px-4 py-3 border-2 border-dashed border-gray-300 rounded-xl bg-gray-50 hover:border-teal-400 focus:outline-none focus:border-teal-500 text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-teal-600 file:text-white hover:file:bg-teal-700">
                        @error('surat_pernyataan')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                {{-- Form Actions --}}
                <div class="flex items-center justify-end gap-3 p-6 lg:p-8 bg-gray-50 border-t border-gray-100">
                    <a href="{{ route('subdirektorat-inovasi.dosen.insentif_artikel_q1.list-sesi') }}"
                       class="px-6 py-3 bg-gray-200 text-gray-800 font-semibold rounded-xl hover:bg-gray-300 transition-all">
                        Batal
                    </a>
                    <button type="submit"
                            class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-teal-500 to-teal-600 text-white font-semibold rounded-xl hover:from-teal-600 hover:to-teal-700 transform hover:scale-105 transition-all shadow-md">
                        <i class='bx bx-send mr-2 text-lg'></i>
                        Ajukan Usulan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
    [x-cloak] { display: none !important; }
</style>
@endpush
