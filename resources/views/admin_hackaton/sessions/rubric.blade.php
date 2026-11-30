@extends('admin_hackaton.index')

@section('contentadmin_hackaton')
    @php
        $initialTab = session('active_tab', request('tab', 'administratif'));
        if (!in_array($initialTab, ['administratif', 'substantif'])) {
            $initialTab = 'administratif';
        }
        $totalBobotExact = abs($totalBobot - 100) < 0.01;
        $adminItems = $selectedTahap ? $selectedTahap->adminChecklistItems : collect();
        $kriterias = $selectedTahap ? $selectedTahap->substantifKriterias : collect();
        $totalSubstantifItems = $kriterias->sum(fn($k) => $k->items->count());
    @endphp

    <div class="space-y-8"
        x-data="{
            activeTab: '{{ $initialTab }}',
            showAddAdminModal: false,
            showEditAdminModal: false,
            editAdminAction: '',
            editAdminKomponen: '',
            editAdminKetentuan: '',
            editAdminSifat: 'wajib',
            editAdminUrutan: 1,

            showAddKriteriaModal: false,
            showEditKriteriaModal: false,
            editKriteriaAction: '',
            editKriteriaKode: '',
            editKriteriaNama: '',
            editKriteriaBobot: 0,
            editKriteriaUrutan: 1,

            showAddItemModal: false,
            addItemAction: '',
            addItemKriteriaLabel: '',

            showEditItemModal: false,
            editItemAction: '',
            editItemKode: '',
            editItemButir: '',
            editItemAcuan: '',
            editItemUrutan: 1,

            openEditAdmin(action, item) {
                this.editAdminAction = action;
                this.editAdminKomponen = item.komponen;
                this.editAdminKetentuan = item.ketentuan;
                this.editAdminSifat = item.sifat;
                this.editAdminUrutan = item.urutan;
                this.showEditAdminModal = true;
            },
            openEditKriteria(action, k) {
                this.editKriteriaAction = action;
                this.editKriteriaKode = k.kode;
                this.editKriteriaNama = k.nama;
                this.editKriteriaBobot = k.bobot;
                this.editKriteriaUrutan = k.urutan;
                this.showEditKriteriaModal = true;
            },
            openAddItem(action, label) {
                this.addItemAction = action;
                this.addItemKriteriaLabel = label;
                this.showAddItemModal = true;
            },
            openEditItem(action, item) {
                this.editItemAction = action;
                this.editItemKode = item.kode || '';
                this.editItemButir = item.butir_penilaian;
                this.editItemAcuan = item.acuan_penilaian;
                this.editItemUrutan = item.urutan;
                this.showEditItemModal = true;
            }
        }">

        {{-- Breadcrumb & Header --}}
        <div class="border-b-4 border-gray-950 pb-6 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
            <div>
                <p class="mb-2 text-sm font-bold uppercase tracking-[0.18em] text-gray-600">
                    <a href="{{ route('admin_hackaton.sessions.index') }}" class="hover:underline">Admin Hackaton / Sesi</a> /
                    <a href="{{ route('admin_hackaton.sessions.show', $session) }}" class="hover:underline">{{ $session->nama_sesi }}</a> /
                    Rubrik Review
                </p>
                <h1 class="text-3xl font-black text-gray-950 sm:text-4xl">Konfigurasi Rubrik Review per Tahap</h1>
                <p class="mt-2 text-sm text-gray-700">
                    Pilih <strong>Tahap</strong> di bawah untuk mengatur item <strong>Review Administratif</strong> dan kriteria/bobot <strong>Penilaian Substantif</strong> secara independen per tahap.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin_hackaton.submissions.index', $session) }}"
                    class="bg-amber-400 hover:bg-amber-500 text-gray-950 text-xs font-bold uppercase tracking-wider px-4 py-3 border border-black transition flex items-center gap-2">
                    <i class="fas fa-file-alt"></i> Daftar Proposal
                </a>
                <a href="{{ route('admin_hackaton.sessions.show', $session) }}"
                    class="bg-white hover:bg-gray-100 text-gray-950 text-xs font-bold uppercase tracking-wider px-4 py-3 border border-black transition flex items-center gap-2">
                    <i class="fas fa-arrow-left"></i> Kembali ke Sesi
                </a>
            </div>
        </div>

        {{-- Tahap Selector Bar --}}
        @if ($tahapList->isNotEmpty())
            <div class="border-2 border-gray-950 bg-gray-100 p-4 space-y-2">
                <p class="text-[10px] font-black uppercase tracking-wider text-gray-600">Pilih Tahap yang Dikonfigurasi (Rubrik Independen per Tahap):</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($tahapList as $t)
                        <a href="{{ route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $t->id]) }}"
                            class="px-4 py-2.5 text-xs font-black uppercase tracking-wider border-2 border-gray-950 transition flex items-center gap-2 {{ $selectedTahap?->id === $t->id ? 'bg-gray-950 text-white' : 'bg-white text-gray-800 hover:bg-amber-100' }}">
                            <span>Tahap {{ $t->tahap_ke }}: {{ $t->nama_tahap }}</span>
                            <span class="px-1.5 py-0.5 text-[10px] {{ $selectedTahap?->id === $t->id ? 'bg-amber-400 text-gray-950' : 'bg-gray-200 text-gray-700' }}">
                                {{ $t->admin_checklist_items_count }} Adm · {{ $t->substantif_kriterias_count }} Set
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @else
            <div class="border-2 border-dashed border-gray-400 bg-gray-50 p-8 text-center">
                <p class="font-bold text-sm text-gray-700">Sesi ini belum memiliki Tahap.</p>
                <p class="text-xs text-gray-500 mt-1">Tambahkan minimal 1 Tahap terlebih dahulu di halaman detail sesi sebelum mengonfigurasi rubrik.</p>
            </div>
        @endif

        {{-- Flash Messages --}}
        @if (session('success'))
            <div class="border-2 border-emerald-700 bg-emerald-50 text-emerald-900 px-5 py-3 text-xs font-bold flex items-center gap-2">
                <i class="fas fa-check-circle"></i> {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="border-2 border-rose-700 bg-rose-50 text-rose-900 px-5 py-3 text-xs font-bold flex items-center gap-2">
                <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="border-2 border-rose-700 bg-rose-50 text-rose-900 px-5 py-3 text-xs space-y-1">
                <p class="font-bold"><i class="fas fa-exclamation-circle mr-1"></i> Terdapat kesalahan input:</p>
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($selectedTahap)
        {{-- Summary Strip --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="border-2 border-gray-950 bg-white p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Administratif · Tahap {{ $selectedTahap->tahap_ke }}</p>
                <p class="mt-2 text-2xl font-black text-gray-950">
                    {{ $adminItems->count() }} <span class="text-sm font-semibold text-gray-600">Item Ceklis</span>
                </p>
                <p class="text-xs text-gray-500 mt-1">
                    {{ $adminItems->where('sifat', 'wajib')->count() }} Wajib &bull;
                    {{ $adminItems->where('sifat', 'opsional')->count() }} Opsional
                </p>
            </div>

            <div class="border-2 border-gray-950 bg-white p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Substantif · Tahap {{ $selectedTahap->tahap_ke }}</p>
                <p class="mt-2 text-2xl font-black text-gray-950">
                    {{ $kriterias->count() }} <span class="text-sm font-semibold text-gray-600">Kriteria</span>
                    <span class="text-gray-300 mx-1">/</span>
                    {{ $totalSubstantifItems }} <span class="text-sm font-semibold text-gray-600">Butir</span>
                </p>
                <p class="text-xs text-gray-500 mt-1">Skala penilaian 1–4 per butir (maks 100%)</p>
            </div>

            <div class="border-2 {{ $totalBobotExact ? 'border-emerald-700 bg-emerald-50' : 'border-amber-600 bg-amber-50' }} p-5">
                <p class="text-[11px] font-bold uppercase tracking-wider {{ $totalBobotExact ? 'text-emerald-800' : 'text-amber-800' }}">Total Bobot Substantif</p>
                <p class="mt-2 text-2xl font-black {{ $totalBobotExact ? 'text-emerald-950' : 'text-amber-950' }}">
                    {{ number_format($totalBobot, 0) }}%
                </p>
                <p class="text-xs mt-1 {{ $totalBobotExact ? 'text-emerald-700 font-semibold' : 'text-amber-800 font-semibold' }}">
                    @if ($totalBobotExact)
                        <i class="fas fa-check-circle mr-1"></i> Bobot sudah tepat 100%
                    @else
                        <i class="fas fa-exclamation-triangle mr-1"></i> Idealnya total bobot = 100% (saat ini {{ number_format($totalBobot, 1) }}%)
                    @endif
                </p>
            </div>
        </div>

        {{-- Tabs Navigation --}}
        <div class="flex flex-wrap border-b-2 border-gray-950">
            <button type="button" @click="activeTab = 'administratif'"
                class="px-6 py-3.5 text-xs font-black uppercase tracking-wider border-r-2 border-t-2 border-l-2 border-gray-950 transition flex items-center gap-2"
                :class="activeTab === 'administratif' ? 'bg-gray-950 text-white' : 'bg-white text-gray-700 hover:bg-gray-100'">
                <i class="fas fa-clipboard-check"></i>
                <span>Review Administratif ({{ $adminItems->count() }})</span>
            </button>
            <button type="button" @click="activeTab = 'substantif'"
                class="px-6 py-3.5 text-xs font-black uppercase tracking-wider border-r-2 border-t-2 border-gray-950 transition flex items-center gap-2"
                :class="activeTab === 'substantif' ? 'bg-gray-950 text-white' : 'bg-white text-gray-700 hover:bg-gray-100'">
                <i class="fas fa-star"></i>
                <span>Penilaian Substantif ({{ $kriterias->count() }} Set / {{ number_format($totalBobot, 0) }}%)</span>
            </button>
        </div>

        {{-- TAB 1: REVIEW ADMINISTRATIF --}}
        <div x-show="activeTab === 'administratif'" x-cloak class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-black text-gray-950">Ceklis Kelengkapan Berkas — Tahap {{ $selectedTahap->tahap_ke }}: {{ $selectedTahap->nama_tahap }}</h2>
                    <p class="text-xs text-gray-600 mt-0.5">Reviewer hanya memilih ceklis <strong>Ada / Tidak</strong> dan catatan per item. Hasil otomatis dihitung sebagai <em>Terpenuhi / Total (%)</em>.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form action="{{ route('admin_hackaton.sessions.rubric.admin_items.load_default', $session) }}" method="POST"
                        onsubmit="return confirm('{{ $adminItems->isNotEmpty() ? 'Ganti seluruh item administratif Tahap ' . $selectedTahap->tahap_ke . ' dengan 12 item template default?' : 'Muat 12 item template default Review Administratif ke Tahap ' . $selectedTahap->tahap_ke . '?' }}')">
                        @csrf
                        <input type="hidden" name="hackaton_tahap_id" value="{{ $selectedTahap->id }}">
                        <input type="hidden" name="replace" value="{{ $adminItems->isNotEmpty() ? '1' : '0' }}">
                        <button type="submit"
                            class="border-2 border-gray-950 bg-amber-300 hover:bg-amber-400 text-gray-950 text-xs font-bold uppercase tracking-wider px-4 py-2.5 transition flex items-center gap-2">
                            <i class="fas fa-magic"></i> Muat Template Default (12 Item)
                        </button>
                    </form>
                    <button type="button" @click="showAddAdminModal = true"
                        class="bg-gray-950 hover:bg-gray-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2.5 transition flex items-center gap-2">
                        <i class="fas fa-plus"></i> Tambah Item
                    </button>
                </div>
            </div>

            <div class="border-2 border-gray-950 bg-white overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b-2 border-gray-950 bg-gray-100 uppercase tracking-wider text-gray-800">
                                <th class="p-4 w-14 text-center">No</th>
                                <th class="p-4 w-1/4">a. Komponen</th>
                                <th class="p-4">b. Ketentuan</th>
                                <th class="p-4 w-28 text-center">c. Sifat</th>
                                <th class="p-4 w-36 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse ($adminItems as $item)
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="p-4 text-center font-black text-gray-950">{{ $item->urutan }}</td>
                                    <td class="p-4 font-bold text-gray-950">{{ $item->komponen }}</td>
                                    <td class="p-4 text-gray-700 leading-relaxed">{{ $item->ketentuan }}</td>
                                    <td class="p-4 text-center">
                                        @if ($item->sifat === 'wajib')
                                            <span class="inline-block px-2.5 py-1 text-[10px] font-black uppercase bg-rose-100 text-rose-800 border border-rose-300">Wajib</span>
                                        @else
                                            <span class="inline-block px-2.5 py-1 text-[10px] font-black uppercase bg-gray-100 text-gray-700 border border-gray-300">Opsional</span>
                                        @endif
                                    </td>
                                    <td class="p-4 text-right whitespace-nowrap space-x-1">
                                        <button type="button"
                                            @click='openEditAdmin(@json(route("admin_hackaton.sessions.rubric.admin_items.update", [$session, $item])), @json($item))'
                                            class="border border-gray-950 bg-white hover:bg-gray-100 text-gray-950 px-2.5 py-1.5 font-bold uppercase text-[10px]">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form action="{{ route('admin_hackaton.sessions.rubric.admin_items.destroy', [$session, $item]) }}" method="POST" class="inline"
                                            onsubmit="return confirm('Hapus item administratif ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="border border-rose-500 bg-white hover:bg-rose-50 text-rose-700 px-2.5 py-1.5 font-bold uppercase text-[10px]">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-10 text-center text-gray-500">
                                        <p class="font-bold text-sm text-gray-700 mb-1">Belum ada item Review Administratif.</p>
                                        <p class="text-xs">Klik <strong>Muat Template Default (12 Item)</strong> atau <strong>Tambah Item</strong> untuk mulai mengonfigurasi.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- TAB 2: PENILAIAN SUBSTANTIF --}}
        <div x-show="activeTab === 'substantif'" x-cloak class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-black text-gray-950">Set Kriteria &amp; Butir Substantif — Tahap {{ $selectedTahap->tahap_ke }}: {{ $selectedTahap->nama_tahap }}</h2>
                    <p class="text-xs text-gray-600 mt-0.5">
                        Rumus otomatis: <strong>Kontribusi = (Total Nilai Butir / (Jumlah Butir × 4)) × Bobot%</strong>. Nilai Proposal = jumlah seluruh kontribusi (0–100).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form action="{{ route('admin_hackaton.sessions.rubric.substantif.load_default', $session) }}" method="POST"
                        onsubmit="return confirm('{{ $kriterias->isNotEmpty() ? 'Ganti seluruh kriteria substantif Tahap ' . $selectedTahap->tahap_ke . ' dengan Template Default 2026 (K1-K5, 29 butir)?' : 'Muat Template Default 2026 (K1-K5, 29 butir) ke Tahap ' . $selectedTahap->tahap_ke . '?' }}')">
                        @csrf
                        <input type="hidden" name="hackaton_tahap_id" value="{{ $selectedTahap->id }}">
                        <input type="hidden" name="replace" value="{{ $kriterias->isNotEmpty() ? '1' : '0' }}">
                        <button type="submit"
                            class="border-2 border-gray-950 bg-amber-300 hover:bg-amber-400 text-gray-950 text-xs font-bold uppercase tracking-wider px-4 py-2.5 transition flex items-center gap-2">
                            <i class="fas fa-magic"></i> Muat Template Default 2026 (K1–K5)
                        </button>
                    </form>
                    <button type="button" @click="showAddKriteriaModal = true"
                        class="bg-gray-950 hover:bg-gray-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-2.5 transition flex items-center gap-2">
                        <i class="fas fa-plus"></i> Tambah Kriteria (Set)
                    </button>
                </div>
            </div>

            @forelse ($kriterias as $kriteria)
                <div class="border-2 border-gray-950 bg-white overflow-hidden">
                    {{-- Kriteria Header --}}
                    <div class="border-b-2 border-gray-950 bg-gray-100 px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="bg-gray-950 text-white font-black text-xs px-3 py-1.5">{{ $kriteria->kode }}</span>
                            <div>
                                <h3 class="font-black text-gray-950 text-sm">{{ $kriteria->nama }}</h3>
                                <p class="text-[11px] text-gray-600 font-semibold">
                                    Bobot: <strong class="text-gray-950">{{ number_format($kriteria->bobot, 1) }}%</strong>
                                    &bull; {{ $kriteria->items->count() }} Butir
                                    &bull; Skor Maksimal: {{ $kriteria->items->count() * 4 }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button"
                                @click='openAddItem(@json(route("admin_hackaton.sessions.rubric.items.store", [$session, $kriteria])), @json($kriteria->kode . " — " . $kriteria->nama))'
                                class="bg-gray-950 hover:bg-gray-800 text-white text-[11px] font-bold uppercase px-3 py-1.5 transition">
                                <i class="fas fa-plus mr-1"></i> Tambah Butir
                            </button>
                            <button type="button"
                                @click='openEditKriteria(@json(route("admin_hackaton.sessions.rubric.kriterias.update", [$session, $kriteria])), @json($kriteria))'
                                class="border border-gray-950 bg-white hover:bg-gray-200 text-gray-950 text-[11px] font-bold uppercase px-3 py-1.5 transition">
                                <i class="fas fa-edit mr-1"></i> Edit Set
                            </button>
                            <form action="{{ route('admin_hackaton.sessions.rubric.kriterias.destroy', [$session, $kriteria]) }}" method="POST" class="inline"
                                onsubmit="return confirm('Hapus kriteria {{ $kriteria->kode }} beserta seluruh butirnya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="border border-rose-500 bg-white hover:bg-rose-50 text-rose-700 text-[11px] font-bold uppercase px-2.5 py-1.5 transition">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Butir Table --}}
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-gray-300 bg-white uppercase tracking-wider text-gray-600 text-[11px]">
                                    <th class="p-3.5 w-16 text-center">ID</th>
                                    <th class="p-3.5 w-1/3">a. Butir Penilaian</th>
                                    <th class="p-3.5">b. Acuan Penilaian (Nilai 1–4)</th>
                                    <th class="p-3.5 w-32 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse ($kriteria->items as $item)
                                    <tr class="hover:bg-gray-50 align-top">
                                        <td class="p-3.5 text-center font-black text-gray-900">{{ $item->kode ?: $item->urutan }}</td>
                                        <td class="p-3.5 font-bold text-gray-950">{{ $item->butir_penilaian }}</td>
                                        <td class="p-3.5 text-gray-700 leading-relaxed">{{ $item->acuan_penilaian }}</td>
                                        <td class="p-3.5 text-right whitespace-nowrap space-x-1">
                                            <button type="button"
                                                @click='openEditItem(@json(route("admin_hackaton.sessions.rubric.items.update", [$session, $item])), @json($item))'
                                                class="border border-gray-950 bg-white hover:bg-gray-100 text-gray-950 px-2 py-1 font-bold uppercase text-[10px]">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form action="{{ route('admin_hackaton.sessions.rubric.items.destroy', [$session, $item]) }}" method="POST" class="inline"
                                                onsubmit="return confirm('Hapus butir penilaian ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="border border-rose-500 bg-white hover:bg-rose-50 text-rose-700 px-2 py-1 font-bold uppercase text-[10px]">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="p-6 text-center text-gray-400 italic">
                                            Belum ada butir penilaian di kriteria {{ $kriteria->kode }}. Klik "Tambah Butir" di atas.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="border-2 border-dashed border-gray-400 bg-gray-50 p-10 text-center space-y-2">
                    <p class="font-bold text-sm text-gray-700">Belum ada kriteria Penilaian Substantif.</p>
                    <p class="text-xs text-gray-500">Klik <strong>Muat Template Default 2026 (K1–K5)</strong> untuk memuat rubrik DeepTech UNJ 2026 secara instan, atau buat kriteria kustom sendiri.</p>
                </div>
            @endforelse
        </div>

        {{-- MODAL: Tambah Item Administratif --}}
        <div x-show="showAddAdminModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/70">
            <div class="bg-white border-2 border-gray-950 max-w-lg w-full p-6 space-y-4" @click.away="showAddAdminModal = false">
                <div class="flex items-center justify-between border-b-2 border-gray-950 pb-3">
                    <h3 class="font-black text-sm uppercase tracking-wider">Tambah Item Ceklis Administratif</h3>
                    <button type="button" @click="showAddAdminModal = false" class="text-gray-500 hover:text-black"><i class="fas fa-times"></i></button>
                </div>
                <form action="{{ route('admin_hackaton.sessions.rubric.admin_items.store', $session) }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="hackaton_tahap_id" value="{{ $selectedTahap->id }}">
                    <div>
                        <label class="block font-bold uppercase mb-1">Komponen *</label>
                        <input type="text" name="komponen" required class="w-full border-2 border-gray-950 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold uppercase mb-1">Ketentuan *</label>
                        <textarea name="ketentuan" rows="3" required class="w-full border-2 border-gray-950 px-3 py-2"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold uppercase mb-1">Sifat *</label>
                            <select name="sifat" class="w-full border-2 border-gray-950 px-3 py-2 bg-white font-bold">
                                <option value="wajib">Wajib</option>
                                <option value="opsional">Tidak Wajib (Opsional)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold uppercase mb-1">Urutan</label>
                            <input type="number" name="urutan" min="1" value="{{ $adminItems->count() + 1 }}" class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
                        <button type="button" @click="showAddAdminModal = false" class="px-4 py-2 font-bold uppercase border border-gray-400">Batal</button>
                        <button type="submit" class="px-5 py-2 font-bold uppercase bg-gray-950 text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL: Edit Item Administratif --}}
        <div x-show="showEditAdminModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/70">
            <div class="bg-white border-2 border-gray-950 max-w-lg w-full p-6 space-y-4" @click.away="showEditAdminModal = false">
                <div class="flex items-center justify-between border-b-2 border-gray-950 pb-3">
                    <h3 class="font-black text-sm uppercase tracking-wider">Edit Item Ceklis Administratif</h3>
                    <button type="button" @click="showEditAdminModal = false" class="text-gray-500 hover:text-black"><i class="fas fa-times"></i></button>
                </div>
                <form :action="editAdminAction" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-bold uppercase mb-1">Komponen *</label>
                        <input type="text" name="komponen" x-model="editAdminKomponen" required class="w-full border-2 border-gray-950 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold uppercase mb-1">Ketentuan *</label>
                        <textarea name="ketentuan" x-model="editAdminKetentuan" rows="3" required class="w-full border-2 border-gray-950 px-3 py-2"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold uppercase mb-1">Sifat *</label>
                            <select name="sifat" x-model="editAdminSifat" class="w-full border-2 border-gray-950 px-3 py-2 bg-white font-bold">
                                <option value="wajib">Wajib</option>
                                <option value="opsional">Tidak Wajib (Opsional)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold uppercase mb-1">Urutan</label>
                            <input type="number" name="urutan" x-model="editAdminUrutan" min="1" class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
                        <button type="button" @click="showEditAdminModal = false" class="px-4 py-2 font-bold uppercase border border-gray-400">Batal</button>
                        <button type="submit" class="px-5 py-2 font-bold uppercase bg-gray-950 text-white">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL: Tambah Kriteria Substantif --}}
        <div x-show="showAddKriteriaModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/70">
            <div class="bg-white border-2 border-gray-950 max-w-lg w-full p-6 space-y-4" @click.away="showAddKriteriaModal = false">
                <div class="flex items-center justify-between border-b-2 border-gray-950 pb-3">
                    <h3 class="font-black text-sm uppercase tracking-wider">Tambah Kriteria (Set) Substantif</h3>
                    <button type="button" @click="showAddKriteriaModal = false" class="text-gray-500 hover:text-black"><i class="fas fa-times"></i></button>
                </div>
                <form action="{{ route('admin_hackaton.sessions.rubric.kriterias.store', $session) }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="hackaton_tahap_id" value="{{ $selectedTahap->id }}">
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-bold uppercase mb-1">Kode *</label>
                            <input type="text" name="kode" required placeholder="K{{ $kriterias->count() + 1 }}" class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold uppercase mb-1">Bobot (%) *</label>
                            <input type="number" name="bobot" step="0.5" min="0" max="100" required placeholder="20" class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold uppercase mb-1">Urutan</label>
                            <input type="number" name="urutan" min="1" value="{{ $kriterias->count() + 1 }}" class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold uppercase mb-1">Nama Kriteria *</label>
                        <input type="text" name="nama" required placeholder="Contoh: Problem-solution fit" class="w-full border-2 border-gray-950 px-3 py-2">
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
                        <button type="button" @click="showAddKriteriaModal = false" class="px-4 py-2 font-bold uppercase border border-gray-400">Batal</button>
                        <button type="submit" class="px-5 py-2 font-bold uppercase bg-gray-950 text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL: Edit Kriteria Substantif --}}
        <div x-show="showEditKriteriaModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/70">
            <div class="bg-white border-2 border-gray-950 max-w-lg w-full p-6 space-y-4" @click.away="showEditKriteriaModal = false">
                <div class="flex items-center justify-between border-b-2 border-gray-950 pb-3">
                    <h3 class="font-black text-sm uppercase tracking-wider">Edit Kriteria Substantif</h3>
                    <button type="button" @click="showEditKriteriaModal = false" class="text-gray-500 hover:text-black"><i class="fas fa-times"></i></button>
                </div>
                <form :action="editKriteriaAction" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block font-bold uppercase mb-1">Kode *</label>
                            <input type="text" name="kode" x-model="editKriteriaKode" required class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold uppercase mb-1">Bobot (%) *</label>
                            <input type="number" name="bobot" x-model="editKriteriaBobot" step="0.5" min="0" max="100" required class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold uppercase mb-1">Urutan</label>
                            <input type="number" name="urutan" x-model="editKriteriaUrutan" min="1" class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold uppercase mb-1">Nama Kriteria *</label>
                        <input type="text" name="nama" x-model="editKriteriaNama" required class="w-full border-2 border-gray-950 px-3 py-2">
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
                        <button type="button" @click="showEditKriteriaModal = false" class="px-4 py-2 font-bold uppercase border border-gray-400">Batal</button>
                        <button type="submit" class="px-5 py-2 font-bold uppercase bg-gray-950 text-white">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL: Tambah Butir Penilaian --}}
        <div x-show="showAddItemModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/70">
            <div class="bg-white border-2 border-gray-950 max-w-lg w-full p-6 space-y-4" @click.away="showAddItemModal = false">
                <div class="flex items-center justify-between border-b-2 border-gray-950 pb-3">
                    <div>
                        <h3 class="font-black text-sm uppercase tracking-wider">Tambah Butir Penilaian</h3>
                        <p class="text-[11px] text-gray-500 mt-0.5" x-text="addItemKriteriaLabel"></p>
                    </div>
                    <button type="button" @click="showAddItemModal = false" class="text-gray-500 hover:text-black"><i class="fas fa-times"></i></button>
                </div>
                <form :action="addItemAction" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold uppercase mb-1">Kode Butir (Opsional)</label>
                            <input type="text" name="kode" placeholder="Contoh: 1.9" class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold uppercase mb-1">Urutan (Opsional)</label>
                            <input type="number" name="urutan" min="1" class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold uppercase mb-1">Butir Penilaian *</label>
                        <input type="text" name="butir_penilaian" required class="w-full border-2 border-gray-950 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold uppercase mb-1">Acuan Penilaian (Nilai 1–4) *</label>
                        <textarea name="acuan_penilaian" rows="3" required class="w-full border-2 border-gray-950 px-3 py-2"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
                        <button type="button" @click="showAddItemModal = false" class="px-4 py-2 font-bold uppercase border border-gray-400">Batal</button>
                        <button type="submit" class="px-5 py-2 font-bold uppercase bg-gray-950 text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL: Edit Butir Penilaian --}}
        <div x-show="showEditItemModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/70">
            <div class="bg-white border-2 border-gray-950 max-w-lg w-full p-6 space-y-4" @click.away="showEditItemModal = false">
                <div class="flex items-center justify-between border-b-2 border-gray-950 pb-3">
                    <h3 class="font-black text-sm uppercase tracking-wider">Edit Butir Penilaian</h3>
                    <button type="button" @click="showEditItemModal = false" class="text-gray-500 hover:text-black"><i class="fas fa-times"></i></button>
                </div>
                <form :action="editItemAction" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold uppercase mb-1">Kode Butir</label>
                            <input type="text" name="kode" x-model="editItemKode" class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                        <div>
                            <label class="block font-bold uppercase mb-1">Urutan</label>
                            <input type="number" name="urutan" x-model="editItemUrutan" min="1" class="w-full border-2 border-gray-950 px-3 py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold uppercase mb-1">Butir Penilaian *</label>
                        <input type="text" name="butir_penilaian" x-model="editItemButir" required class="w-full border-2 border-gray-950 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold uppercase mb-1">Acuan Penilaian (Nilai 1–4) *</label>
                        <textarea name="acuan_penilaian" x-model="editItemAcuan" rows="3" required class="w-full border-2 border-gray-950 px-3 py-2"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-200">
                        <button type="button" @click="showEditItemModal = false" class="px-4 py-2 font-bold uppercase border border-gray-400">Batal</button>
                        <button type="submit" class="px-5 py-2 font-bold uppercase bg-gray-950 text-white">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
@endsection
