@extends('admin_equity.index')

@section('title', 'Kelola Mitra EQUITY UNJ')

@section('content')
@php
    $totalMitra = $partners->count();
    $totalNegara = $partners->pluck('negara')->unique()->count();
    $totalInstitusi = $partners->pluck('institusi')->unique()->count();
@endphp

<div class="px-6 py-4"
     x-data="equityPartnerManager({{ Js::from($countryIsoMap) }})">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Mitra Program EQUITY UNJ</h1>
            <p class="text-sm text-gray-600 mt-1">
                Kelola daftar mitra yang ditampilkan di bawah Berita &amp; Informasi Terkini pada halaman publik EQUITY.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin_equity.partners.template') }}"
               class="inline-flex items-center px-3.5 py-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-medium rounded-lg shadow-sm transition">
                <i class='bx bx-download text-lg mr-1.5'></i>
                Template CSV
            </a>
            <button type="button"
                    @click="importModalOpen = true"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-md transition">
                <i class='bx bx-import text-lg mr-1.5'></i>
                Import / Paste CSV
            </button>
            <button type="button"
                    @click="openCreateModal()"
                    class="inline-flex items-center px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold rounded-lg shadow-md transition">
                <i class='bx bx-plus text-lg mr-1.5'></i>
                Tambah Mitra
            </button>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="mb-4 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg flex items-center justify-between">
            <div class="flex items-center">
                <i class='bx bx-check-circle text-2xl mr-3'></i>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-green-600 hover:text-green-800">
                <i class='bx bx-x text-2xl'></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg flex items-center justify-between">
            <div class="flex items-center">
                <i class='bx bx-error text-2xl mr-3'></i>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-800">
                <i class='bx bx-x text-2xl'></i>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg">
            <ul class="list-disc list-inside text-sm space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 flex items-center space-x-4">
            <div class="h-12 w-12 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center">
                <i class='bx bxs-user-detail text-2xl'></i>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase">Total Mitra</p>
                <p class="text-2xl font-bold text-gray-800">{{ $totalMitra }}</p>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 flex items-center space-x-4">
            <div class="h-12 w-12 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i class='bx bxs-buildings text-2xl'></i>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase">Universitas / Institusi</p>
                <p class="text-2xl font-bold text-gray-800">{{ $totalInstitusi }}</p>
            </div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 flex items-center space-x-4">
            <div class="h-12 w-12 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                <i class='bx bx-globe text-2xl'></i>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase">Negara</p>
                <p class="text-2xl font-bold text-gray-800">{{ $totalNegara }}</p>
            </div>
        </div>
    </div>

    {{-- Search & Actions Bar --}}
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <i class='bx bx-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-lg'></i>
                <input type="text"
                       x-model="search"
                       placeholder="Cari negara, institusi, atau nama mitra..."
                       class="w-full pl-9 pr-4 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
            </div>

            @if($totalMitra > 0)
                <form action="{{ route('admin_equity.partners.clear') }}" method="POST"
                      onsubmit="return confirm('Yakin ingin menghapus SEMUA ({{ $totalMitra }}) data mitra?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition">
                        <i class='bx bx-trash mr-1 text-base'></i>
                        Hapus Semua Data
                    </button>
                </form>
            @endif
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-14">No</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Negara</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Kode ISO</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Universitas / Institusi</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Mitra</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($partners as $index => $partner)
                        <tr class="hover:bg-gray-50 transition-colors"
                            x-show="matchesSearch({{ Js::from(mb_strtolower($partner->negara . ' ' . $partner->kode_iso . ' ' . $partner->institusi . ' ' . $partner->nama_mitra)) }})">
                            <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">
                                <div class="flex items-center gap-2">
                                    @if($partner->flag_url)
                                        <img src="{{ $partner->flag_url }}"
                                             alt="{{ $partner->negara }}"
                                             class="w-6 h-4 object-cover rounded-sm shadow-sm flex-shrink-0"
                                             loading="lazy">
                                    @elseif($partner->bendera)
                                        <span class="text-lg leading-none">{{ $partner->bendera }}</span>
                                    @endif
                                    <span>{{ $partner->negara }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($partner->kode_iso)
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded bg-gray-100 text-gray-700">
                                        {{ $partner->kode_iso }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-800">{{ $partner->institusi }}</td>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $partner->nama_mitra }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($partner->is_active)
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        Aktif
                                    </span>
                                @else
                                    <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-600">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-2">
                                    <button type="button"
                                            @click="openEditModal({{ Js::from([
                                                'id' => $partner->id,
                                                'negara' => $partner->negara,
                                                'kode_iso' => $partner->kode_iso ?? '',
                                                'bendera' => $partner->bendera ?? '',
                                                'institusi' => $partner->institusi,
                                                'nama_mitra' => $partner->nama_mitra,
                                                'order' => $partner->order,
                                                'is_active' => $partner->is_active,
                                                'update_url' => route('admin_equity.partners.update', $partner),
                                            ]) }})"
                                            class="text-yellow-600 hover:text-yellow-900"
                                            title="Edit">
                                        <i class='bx bx-edit text-xl'></i>
                                    </button>
                                    <form action="{{ route('admin_equity.partners.destroy', $partner) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('Hapus mitra {{ addslashes($partner->nama_mitra) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900" title="Hapus">
                                            <i class='bx bx-trash text-xl'></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <i class='bx bx-globe text-6xl text-gray-300 mb-3'></i>
                                <p class="text-gray-600 text-base font-medium">Belum ada data mitra EQUITY.</p>
                                <p class="text-gray-400 text-sm mt-1">Klik "Import / Paste CSV" atau "Tambah Mitra" untuk mulai mengisi data.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal: Create / Edit Partner --}}
    <div x-show="formModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
         @keydown.escape.window="formModalOpen = false">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden" @click.away="formModalOpen = false">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-800" x-text="isEditing ? 'Edit Data Mitra' : 'Tambah Mitra Baru'"></h3>
                <button type="button" @click="formModalOpen = false" class="text-gray-400 hover:text-gray-600">
                    <i class='bx bx-x text-2xl'></i>
                </button>
            </div>
            <form :action="formAction" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="isEditing">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Negara <span class="text-red-500">*</span></label>
                        <input type="text" name="negara" x-model="form.negara" @input="autoFillIso()" required
                               placeholder="Contoh: Malaysia, Jepang, Indonesia"
                               class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kode ISO</label>
                        <div class="flex items-center gap-2">
                            <input type="text" name="kode_iso" x-model="form.kode_iso" maxlength="10"
                                   placeholder="MY"
                                   class="w-full px-3 py-2 text-sm uppercase border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                            <template x-if="form.kode_iso && form.kode_iso.length === 2">
                                <img :src="'https://flagcdn.com/w40/' + form.kode_iso.toLowerCase() + '.png'"
                                     class="w-7 h-5 object-cover rounded-sm shadow-sm flex-shrink-0"
                                     alt="Flag">
                            </template>
                        </div>
                        <p class="text-[11px] text-gray-400 mt-1">Otomatis terisi dari negara</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Universitas / Institusi <span class="text-red-500">*</span></label>
                    <input type="text" name="institusi" x-model="form.institusi" required
                           placeholder="Contoh: International Islamic University Malaysia"
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Mitra <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_mitra" x-model="form.nama_mitra" required
                           placeholder="Contoh: Prof. Dr. Betania Kartika Muflih"
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                </div>

                <div class="grid grid-cols-2 gap-4 items-center">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Urutan</label>
                        <input type="number" name="order" x-model="form.order" min="0"
                               class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                    </div>
                    <div class="pt-5">
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                                   class="rounded border-gray-300 text-teal-600 focus:ring-teal-500 h-4 w-4">
                            <span class="ml-2 text-sm text-gray-700">Tampilkan di halaman publik</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-4 border-t border-gray-100">
                    <button type="button" @click="formModalOpen = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 rounded-lg shadow transition">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Import / Paste CSV --}}
    <div x-show="importModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
         @keydown.escape.window="importModalOpen = false">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto" @click.away="importModalOpen = false">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                <div>
                    <h3 class="text-lg font-bold text-gray-800">Import / Generate Data Mitra dari CSV</h3>
                    <p class="text-xs text-gray-500 mt-0.5">File CSV diproses langsung ke database &amp; tidak disimpan di server.</p>
                </div>
                <button type="button" @click="importModalOpen = false" class="text-gray-400 hover:text-gray-600">
                    <i class='bx bx-x text-2xl'></i>
                </button>
            </div>

            <form action="{{ route('admin_equity.partners.import') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf

                {{-- Mode Tabs --}}
                <div class="flex border-b border-gray-200">
                    <button type="button"
                            @click="importTab = 'paste'"
                            :class="importTab === 'paste' ? 'border-indigo-600 text-indigo-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700'"
                            class="px-4 py-2 text-sm border-b-2 transition">
                        <i class='bx bx-paste mr-1'></i> Paste Data CSV / Excel
                    </button>
                    <button type="button"
                            @click="importTab = 'file'"
                            :class="importTab === 'file' ? 'border-indigo-600 text-indigo-600 font-semibold' : 'border-transparent text-gray-500 hover:text-gray-700'"
                            class="px-4 py-2 text-sm border-b-2 transition">
                        <i class='bx bx-upload mr-1'></i> Unggah File CSV
                    </button>
                </div>

                {{-- Tab: Paste --}}
                <div x-show="importTab === 'paste'" class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">
                        Tempel isi CSV (format <code>Mitra_EQUITY_UNJ.csv</code> atau cukup <code>Negara,Universitas / Institusi,Nama Mitra</code>)
                    </label>
                    <textarea name="csv_text" rows="8"
                              placeholder="No,Bendera,Negara,Kode ISO,Universitas / Institusi,Nama Mitra&#10;1,🇲🇾,Malaysia,MY,International Islamic University Malaysia,Irwandi Jaswir&#10;2,🇮🇩,Indonesia,ID,Universitas Indonesia,&quot;Chairul Hudaya, Ph.D.&quot;"
                              class="w-full px-3 py-2 text-xs font-mono border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none"></textarea>
                    <p class="text-xs text-gray-500">
                        Mendukung pemisah koma (<code>,</code>), titik koma (<code>;</code>), maupun salin-tempel langsung dari Excel/Google Sheets (Tab). Bendera &amp; Kode ISO akan otomatis terisi jika dikosongkan.
                    </p>
                </div>

                {{-- Tab: Upload File --}}
                <div x-show="importTab === 'file'" class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">Pilih File CSV</label>
                    <input type="file" name="csv_file" accept=".csv,.txt"
                           class="w-full text-sm text-gray-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-gray-300 rounded-lg p-1.5">
                    <p class="text-xs text-gray-500">
                        Belum punya formatnya?
                        <a href="{{ route('admin_equity.partners.template') }}" class="text-indigo-600 hover:underline font-medium">Download Template CSV</a>.
                    </p>
                </div>

                {{-- Quick Format & Flag/ISO Info --}}
                @php
                    $commonFlags = [
                        ['ID', 'Indonesia'], ['MY', 'Malaysia'], ['SG', 'Singapura'], ['TH', 'Thailand'],
                        ['PH', 'Filipina'], ['JP', 'Jepang'], ['CN', 'Tiongkok'], ['TW', 'Taiwan'],
                        ['KR', 'Korea Selatan'], ['HK', 'Hong Kong'], ['IN', 'India'], ['PK', 'Pakistan'],
                        ['JO', 'Yordania'], ['AT', 'Austria'], ['CZ', 'Ceko'], ['AU', 'Australia'],
                        ['US', 'Amerika Serikat'], ['GB', 'Inggris'], ['DE', 'Jerman'], ['NL', 'Belanda'],
                    ];
                @endphp
                <div x-data="{ showIsoRef: false }" class="bg-indigo-50/70 border border-indigo-100 rounded-lg p-3.5 text-xs text-gray-700 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-semibold text-indigo-900 flex items-center gap-1.5">
                            <i class='bx bx-info-circle text-base text-indigo-600'></i>
                            Panduan Format &amp; Kode ISO / Bendera
                        </p>
                        <button type="button"
                                @click="showIsoRef = !showIsoRef"
                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-700 hover:text-indigo-900">
                            <i class='bx bx-flag text-sm'></i>
                            <span x-text="showIsoRef ? 'Sembunyikan Daftar ISO' : 'Lihat Daftar Kode ISO'"></span>
                            <i class='bx text-sm' :class="showIsoRef ? 'bx-chevron-up' : 'bx-chevron-down'"></i>
                        </button>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-gray-600">
                        <li>Format lengkap (6 kolom): <code>No, Bendera, Negara, Kode ISO, Universitas / Institusi, Nama Mitra</code></li>
                        <li>Format ringkas (3 kolom wajib): <code>Negara, Universitas / Institusi, Nama Mitra</code></li>
                        <li><strong>Bendera &amp; Kode ISO otomatis terisi</strong> dari nama negara (Indonesia / Inggris). Jika ingin isi manual, gunakan 2 huruf Kode ISO (contoh: <code>ID</code>, <code>MY</code>, <code>JP</code>, <code>SG</code>, <code>US</code>).</li>
                        <li>Gunakan tanda kutip <code>"..."</code> bila nama mitra mengandung koma/gelar (contoh: <code>"Chairul Hudaya, Ph.D."</code>).</li>
                    </ul>

                    <div x-show="showIsoRef" x-cloak class="pt-2 border-t border-indigo-100 grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                        @foreach($commonFlags as [$iso, $name])
                            <div class="flex items-center gap-1.5 text-[11px] bg-white px-2 py-1 rounded border border-indigo-100">
                                <img src="https://flagcdn.com/w40/{{ strtolower($iso) }}.png" alt="{{ $iso }}" class="w-4 h-3 object-cover rounded-[2px] flex-shrink-0" loading="lazy">
                                <span class="font-mono font-bold text-gray-900">{{ $iso }}</span>
                                <span class="truncate text-gray-600">{{ $name }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Import Mode --}}
                <div class="bg-gray-50 rounded-lg p-3.5 border border-gray-200">
                    <p class="text-xs font-semibold text-gray-700 uppercase mb-2">Mode Import</p>
                    <div class="flex flex-col sm:flex-row gap-4">
                        <label class="inline-flex items-center cursor-pointer text-sm text-gray-700">
                            <input type="radio" name="import_mode" value="append" checked class="text-indigo-600 focus:ring-indigo-500">
                            <span class="ml-2">Tambahkan ke data yang ada</span>
                        </label>
                        <label class="inline-flex items-center cursor-pointer text-sm text-gray-700">
                            <input type="radio" name="import_mode" value="replace" class="text-red-600 focus:ring-red-500">
                            <span class="ml-2">Ganti semua data lama</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="importModalOpen = false"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow transition">
                        <i class='bx bx-check mr-1'></i> Generate &amp; Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function equityPartnerManager(countryIsoMap) {
        return {
            search: '',
            formModalOpen: false,
            importModalOpen: false,
            importTab: 'paste',
            isEditing: false,
            formAction: '{{ route('admin_equity.partners.store') }}',
            form: {
                negara: '',
                kode_iso: '',
                bendera: '',
                institusi: '',
                nama_mitra: '',
                order: {{ $totalMitra + 1 }},
                is_active: true,
            },
            matchesSearch(text) {
                if (!this.search.trim()) return true;
                return text.includes(this.search.trim().toLowerCase());
            },
            autoFillIso() {
                const key = (this.form.negara || '').trim().toLowerCase();
                if (countryIsoMap[key]) {
                    this.form.kode_iso = countryIsoMap[key];
                }
            },
            openCreateModal() {
                this.isEditing = false;
                this.formAction = '{{ route('admin_equity.partners.store') }}';
                this.form = {
                    negara: '',
                    kode_iso: '',
                    bendera: '',
                    institusi: '',
                    nama_mitra: '',
                    order: {{ $totalMitra + 1 }},
                    is_active: true,
                };
                this.formModalOpen = true;
            },
            openEditModal(partner) {
                this.isEditing = true;
                this.formAction = partner.update_url;
                this.form = {
                    negara: partner.negara,
                    kode_iso: partner.kode_iso,
                    bendera: partner.bendera,
                    institusi: partner.institusi,
                    nama_mitra: partner.nama_mitra,
                    order: partner.order,
                    is_active: Boolean(partner.is_active),
                };
                this.formModalOpen = true;
            },
        };
    }
</script>
@endpush
@endsection
