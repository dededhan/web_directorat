@extends('admin_hackaton.index')

@section('contentadmin_hackaton')
    <div class="space-y-8">
        {{-- Breadcrumb & Header --}}
        <div class="border-b-4 border-gray-950 pb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <p class="mb-2 text-sm font-bold uppercase tracking-[0.18em] text-gray-600">
                    <a href="{{ route('admin_hackaton.sessions.index') }}" class="hover:underline">Admin Hackaton / Sesi</a> /
                    <a href="{{ route('admin_hackaton.sessions.show', $session) }}" class="hover:underline">{{ $session->nama_sesi }}</a> /
                    Ranking
                </p>
                <h1 class="text-3xl font-black text-gray-950 sm:text-4xl">Ranking Nilai Proposal</h1>
                <p class="mt-2 text-base text-gray-700">Rekap kelengkapan <strong>Tahap 1 (Administratif)</strong> dan peringkat <strong>Tahap 2 (Penilaian Substantif 0–100)</strong>.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin_hackaton.sessions.rubric.index', $session) }}" class="bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-3 transition flex items-center gap-2">
                    <i class="fas fa-sliders-h"></i> Rubrik Review
                </a>
                <a href="{{ route('admin_hackaton.submissions.scores.export', array_filter(['session' => $session, 'tahap_id' => $selectedTahap?->id, 'kategori' => request('kategori'), 'status' => request('status')])) }}" class="bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-3 transition flex items-center gap-2">
                    <i class="fas fa-file-excel"></i> Export Excel ({{ $submissions->count() }})
                </a>
                <a href="{{ route('admin_hackaton.sessions.show', $session) }}" class="bg-white hover:bg-gray-100 text-gray-950 text-xs font-bold uppercase tracking-wider px-4 py-3 transition flex items-center gap-2 border border-black">
                    <i class="fas fa-arrow-left"></i> Kembali ke Sesi
                </a>
            </div>
        </div>

        {{-- Tahap Filter Tabs --}}
        @if ($tahapList->isNotEmpty())
            <div class="flex flex-wrap border-b-2 border-gray-950">
                @foreach ($tahapList as $thp)
                    <a href="{{ route('admin_hackaton.submissions.scores', array_filter(['session' => $session, 'tahap_id' => $thp->id, 'kategori' => request('kategori'), 'status' => request('status')])) }}"
                        class="px-5 py-3 text-xs font-black uppercase tracking-wider border-r-2 border-t-2 border-l-2 border-gray-950 transition {{ $selectedTahap?->id === $thp->id ? 'bg-gray-950 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' }}">
                        Tahap {{ $thp->tahap_ke }}: {{ $thp->nama_tahap }}
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Filter Tema & Status Proposal --}}
        <div class="border-2 border-gray-950 bg-white p-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-500 mr-1">Filter Tema:</span>
                <a href="{{ route('admin_hackaton.submissions.scores', array_filter(['session' => $session, 'tahap_id' => $selectedTahap?->id, 'status' => request('status')])) }}"
                    class="px-3 py-1.5 text-xs font-bold uppercase tracking-wider border {{ !request('kategori') ? 'bg-gray-950 text-white border-gray-950' : 'bg-white text-gray-700 border-gray-300 hover:border-black' }}">
                    Semua ({{ ($dFarmCount ?? 0) + ($dMarcCount ?? 0) }})
                </a>
                <a href="{{ route('admin_hackaton.submissions.scores', array_filter(['session' => $session, 'tahap_id' => $selectedTahap?->id, 'kategori' => 'd-farm', 'status' => request('status')])) }}"
                    class="px-3 py-1.5 text-xs font-bold uppercase tracking-wider border {{ request('kategori') === 'd-farm' ? 'bg-amber-500 text-gray-950 border-amber-600' : 'bg-amber-50 text-amber-900 border-amber-200 hover:border-amber-400' }}">
                    <i class="fas fa-wheat-awn mr-1"></i> D-FARM ({{ $dFarmCount ?? 0 }})
                </a>
                <a href="{{ route('admin_hackaton.submissions.scores', array_filter(['session' => $session, 'tahap_id' => $selectedTahap?->id, 'kategori' => 'd-marc', 'status' => request('status')])) }}"
                    class="px-3 py-1.5 text-xs font-bold uppercase tracking-wider border {{ in_array(request('kategori'), ['d-marc', 'd-tech']) ? 'bg-rose-600 text-white border-rose-700' : 'bg-rose-50 text-rose-900 border-rose-200 hover:border-rose-400' }}">
                    <i class="fas fa-heart-pulse mr-1"></i> D-MARC ({{ $dMarcCount ?? 0 }})
                </a>
            </div>

            <form method="GET" action="{{ route('admin_hackaton.submissions.scores', $session) }}" class="flex flex-wrap items-center gap-2">
                @if ($selectedTahap)
                    <input type="hidden" name="tahap_id" value="{{ $selectedTahap->id }}">
                @endif
                @if (request('kategori'))
                    <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                @endif
                <label for="filter_status" class="text-xs font-bold uppercase tracking-wider text-gray-500">Status Proposal:</label>
                <select id="filter_status" name="status" onchange="this.form.submit()"
                    class="border-2 border-gray-950 px-3 py-1.5 text-xs font-bold bg-white focus:outline-none">
                    <option value="">-- Semua Status --</option>
                    @foreach ($statusOptions as $sVal => $sLabel)
                        <option value="{{ $sVal }}" {{ request('status') === $sVal ? 'selected' : '' }}>{{ $sLabel }}</option>
                    @endforeach
                </select>
                @if (request('kategori') || request('status'))
                    <a href="{{ route('admin_hackaton.submissions.scores', array_filter(['session' => $session, 'tahap_id' => $selectedTahap?->id])) }}"
                        class="px-3 py-1.5 text-xs font-bold uppercase tracking-wider bg-gray-200 hover:bg-gray-300 text-gray-900 border border-gray-400 transition">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Table Ranking --}}
        <div class="border-2 border-gray-950 bg-white overflow-hidden">
            <div class="border-b-2 border-gray-950 bg-gray-100 px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-bold text-gray-900 uppercase tracking-wider text-sm flex items-center gap-2">
                    <i class="fas fa-trophy text-amber-500"></i> Peringkat Penilaian Reviewer
                </h2>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-900 border border-emerald-400">
                            <i class="fas fa-check-circle text-emerald-700"></i> Sudah Menilai
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 text-amber-900 border border-amber-400">
                            <i class="fas fa-clock text-amber-700"></i> Menunggu
                        </span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-rose-100 text-rose-800 border border-rose-300">
                            <i class="fas fa-exclamation-triangle text-rose-600"></i> Konflik
                        </span>
                    </div>
                    <span class="bg-gray-950 text-white text-xs font-bold px-2.5 py-1">{{ $submissions->count() }} Proposal</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b-2 border-gray-950 bg-white text-xs uppercase tracking-wider text-gray-700">
                            <th class="p-4 w-12 text-center">Rank</th>
                            <th class="p-4">Pengusul / Ketua</th>
                            <th class="p-4">Nama Produk &amp; Tema</th>
                            <th class="p-4 text-center">Tahap 1: Administratif</th>
                            @foreach ($kriterias as $k)
                                <th class="p-4 text-center min-w-[120px]" title="{{ $k->nama }}">
                                    {{ $k->kode }}<br>
                                    <span class="text-[10px] text-gray-400">({{ number_format($k->bobot, 0) }}%)</span>
                                </th>
                            @endforeach
                            <th class="p-4 text-center min-w-[160px]">Nilai Proposal<br><span class="text-[10px] text-gray-400">(0–100)</span></th>
                            <th class="p-4 text-left min-w-[230px]">Reviewer</th>
                            <th class="p-4 text-center min-w-[190px]">Status Proposal</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        @forelse ($submissions as $sub)
                            @php
                                $sm = $scoreMap[$sub->id] ?? [];
                                $admin = $sm['admin'] ?? null;
                                $substantif = $sm['substantif'] ?? null;
                                $total = $sm['total'] ?? null;
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <td class="p-4 text-center font-black text-gray-950">
                                    @if ($loop->iteration === 1 && !is_null($total))
                                        <span class="inline-flex items-center justify-center w-7 h-7 bg-amber-400 text-gray-950 font-black text-xs border border-black">1</span>
                                    @elseif ($loop->iteration === 2 && !is_null($total))
                                        <span class="inline-flex items-center justify-center w-7 h-7 bg-gray-300 text-gray-950 font-black text-xs border border-black">2</span>
                                    @elseif ($loop->iteration === 3 && !is_null($total))
                                        <span class="inline-flex items-center justify-center w-7 h-7 bg-amber-700 text-white font-black text-xs border border-black">3</span>
                                    @else
                                        {{ $loop->iteration }}
                                    @endif
                                </td>
                                <td class="p-4">
                                    <div class="font-bold text-gray-950">{{ $sub->user->name ?? '-' }}</div>
                                    <div class="text-xs text-gray-500">{{ $sub->user->email ?? '-' }}</div>
                                </td>
                                <td class="p-4">
                                    <div class="font-bold text-gray-900">{{ $sub->identitas?->nama_produk ?? '— Belum Diisi —' }}</div>
                                    <div class="text-xs text-gray-500">{{ $sub->kategori_label }} &bull; {{ $sub->identitas?->skema_inovasi ?? '-' }}</div>
                                </td>
                                <td class="p-4 text-center text-xs">
                                    @if ($admin)
                                        <div class="font-black text-gray-950">
                                            {{ $admin['terpenuhi'] }} / {{ $admin['total'] }} ({{ number_format($admin['persentase'], 1) }}%)
                                        </div>
                                        @if (($admin['reviewer_count'] ?? 1) > 1)
                                            <div class="text-[10px] text-gray-500">Rata-rata {{ $admin['reviewer_count'] }} reviewer</div>
                                        @endif
                                        @if ($admin['all_wajib'])
                                            <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">Wajib Lengkap</span>
                                        @else
                                            <span class="inline-block mt-1 px-2 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">Wajib {{ $admin['wajib_terpenuhi'] }}/{{ $admin['wajib_total'] }}</span>
                                        @endif
                                    @else
                                        <span class="text-gray-400 italic">Belum dinilai</span>
                                    @endif
                                </td>
                                @foreach ($kriterias as $k)
                                    @php
                                        $kVal = $substantif['per_kriteria'][$k->id] ?? null;
                                    @endphp
                                    <td class="p-4 text-center text-xs font-bold align-top min-w-[120px]">
                                        @if ($kVal !== null)
                                            <span class="inline-block px-2 py-1 bg-gray-100 border border-gray-300" title="Rata-rata skala 4: {{ number_format($kVal['avg_4'], 2) }}">
                                                {{ number_format($kVal['kontribusi_100'], 2) }}
                                            </span>
                                            @if (!empty($substantif['reviewer_rows']))
                                                <div class="mt-1.5 pt-1 border-t border-gray-200 space-y-0.5 text-[10px] font-normal text-left">
                                                    @foreach ($substantif['reviewer_rows'] as $rr)
                                                        @php
                                                            $rk = $rr['per_kriteria'][$k->id] ?? null;
                                                        @endphp
                                                        <div class="flex items-center justify-between gap-1.5"
                                                            title="{{ $rr['reviewer_name'] }}: {{ $rk !== null ? number_format($rk['kontribusi_100'], 2) . ' (Skala 4: ' . number_format($rk['avg_4'], 2) . ')' : ($rr['status'] === 'conflict' ? 'Konflik Kepentingan' : 'Menunggu penilaian') }}">
                                                            <span class="truncate max-w-[70px] text-gray-600">{{ $rr['reviewer_name'] }}</span>
                                                            @if ($rk !== null)
                                                                <span class="font-bold text-gray-900 shrink-0">{{ number_format($rk['kontribusi_100'], 2) }}</span>
                                                            @elseif ($rr['status'] === 'conflict')
                                                                <span class="font-bold text-rose-700 shrink-0">Konflik</span>
                                                            @else
                                                                <span class="font-semibold text-amber-700 shrink-0">—</span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="p-4 text-center align-top min-w-[160px]">
                                    @if (!is_null($total))
                                        <span class="inline-flex items-center px-3 py-1 font-black text-sm bg-gray-950 text-white">
                                            {{ number_format($total, 2) }}
                                        </span>
                                        <div class="text-[10px] text-gray-500 font-semibold mt-1">
                                            Skala 4: {{ number_format($substantif['rata_rata_skala_4'] ?? 0, 2) }}
                                            @if (($substantif['reviewer_count'] ?? 1) > 1)
                                                &bull; {{ $substantif['reviewer_count'] }} rev
                                            @endif
                                        </div>
                                        @if (!empty($substantif['reviewer_rows']))
                                            <div class="mt-2 pt-1.5 border-t border-gray-200 space-y-0.5 text-[10px] text-left">
                                                @foreach ($substantif['reviewer_rows'] as $rr)
                                                    <div class="flex items-center justify-between gap-2"
                                                        title="{{ $rr['reviewer_name'] }}: {{ !is_null($rr['total_nilai']) ? number_format($rr['total_nilai'], 2) . ' (Skala 4: ' . number_format($rr['rata_rata_skala_4'], 2) . ')' : ($rr['status'] === 'conflict' ? 'Konflik Kepentingan' : 'Menunggu penilaian') }}">
                                                        <span class="truncate max-w-[95px] text-gray-600">{{ $rr['reviewer_name'] }}</span>
                                                        @if (!is_null($rr['total_nilai']))
                                                            <span class="font-black text-gray-950 shrink-0">{{ number_format($rr['total_nilai'], 2) }}</span>
                                                        @elseif ($rr['status'] === 'conflict')
                                                            <span class="font-bold text-rose-700 shrink-0">Konflik</span>
                                                        @else
                                                            <span class="font-semibold text-amber-700 shrink-0">Menunggu</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    @elseif (($sm['sub_assigns'] ?? collect())->contains(fn($a) => $a->hasConflict()))
                                        <span class="inline-block px-2 py-1 text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">Konflik Kepentingan</span>
                                    @else
                                        <span class="text-xs text-gray-400 italic">Belum dinilai</span>
                                    @endif
                                </td>
                                @php
                                    $adminAssigns = $sm['admin_assigns'] ?? collect();
                                    $subAssigns = $sm['sub_assigns'] ?? collect();
                                    $adminReviewsByReviewer = $sm['admin_reviews_by_reviewer'] ?? collect();
                                    $subReviewsByReviewer = $sm['sub_reviews_by_reviewer'] ?? collect();
                                    $admTotal = $adminAssigns->count();
                                    $admDone = $adminAssigns->filter(fn($a) => $adminReviewsByReviewer->has($a->user_id))->count();
                                    $subTotal = $subAssigns->count();
                                    $subDone = $subAssigns->filter(fn($a) => $subReviewsByReviewer->has($a->user_id))->count();
                                @endphp
                                <td class="p-4 text-left text-[11px] text-gray-700 space-y-2 min-w-[230px]">
                                    <div class="flex flex-wrap items-center gap-1">
                                        <span class="font-bold text-gray-600 mr-0.5">
                                            Adm
                                            @if ($admTotal > 0)
                                                <span class="{{ $admDone === $admTotal ? 'text-emerald-700' : 'text-amber-700' }}">({{ $admDone }}/{{ $admTotal }})</span>
                                            @endif:
                                        </span>
                                        @forelse ($adminAssigns as $assign)
                                            @php
                                                $revResult = $adminReviewsByReviewer->get($assign->user_id);
                                                $revName = $assign->reviewer->name ?? '-';
                                            @endphp
                                            @if ($revResult)
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 font-semibold bg-emerald-100 text-emerald-900 border border-emerald-400"
                                                    title="Sudah menilai ({{ $revResult->terpenuhi_count }}/{{ $revResult->total_items }} &bull; {{ number_format($revResult->persentase, 1) }}%)">
                                                    <i class="fas fa-check-circle text-emerald-700 text-[10px]"></i>
                                                    <span>{{ $revName }}</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 font-semibold bg-amber-100 text-amber-900 border border-amber-400"
                                                    title="Menunggu penilaian administratif">
                                                    <i class="fas fa-clock text-amber-700 text-[10px]"></i>
                                                    <span>{{ $revName }}</span>
                                                </span>
                                            @endif
                                        @empty
                                            <span class="text-gray-400">—</span>
                                        @endforelse
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1">
                                        <span class="font-bold text-gray-600 mr-0.5">
                                            Sub
                                            @if ($subTotal > 0)
                                                <span class="{{ $subDone === $subTotal ? 'text-emerald-700' : 'text-amber-700' }}">({{ $subDone }}/{{ $subTotal }})</span>
                                            @endif:
                                        </span>
                                        @forelse ($subAssigns as $assign)
                                            @php
                                                $revResult = $subReviewsByReviewer->get($assign->user_id);
                                                $revName = $assign->reviewer->name ?? '-';
                                            @endphp
                                            @if ($revResult)
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 font-semibold bg-emerald-100 text-emerald-900 border border-emerald-400"
                                                    title="Sudah menilai (NP: {{ number_format($revResult->total_nilai, 2) }})">
                                                    <i class="fas fa-check-circle text-emerald-700 text-[10px]"></i>
                                                    <span>{{ $revName }}</span>
                                                </span>
                                            @elseif ($assign->hasConflict())
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 font-semibold bg-rose-100 text-rose-800 border border-rose-300"
                                                    title="Konflik kepentingan{{ $assign->konflik_alasan ? ': ' . $assign->konflik_alasan : '' }}">
                                                    <i class="fas fa-exclamation-triangle text-rose-600 text-[10px]"></i>
                                                    <span>{{ $revName }}</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 font-semibold bg-amber-100 text-amber-900 border border-amber-400"
                                                    title="Menunggu penilaian substantif">
                                                    <i class="fas fa-clock text-amber-700 text-[10px]"></i>
                                                    <span>{{ $revName }}</span>
                                                </span>
                                            @endif
                                        @empty
                                            <span class="text-gray-400">—</span>
                                        @endforelse
                                    </div>
                                </td>
                                @php
                                    $rawStatus = is_object($sub->status) ? $sub->status->value : (string) $sub->status;
                                    $statusSelectStyle = match ($rawStatus) {
                                        'draft' => 'bg-gray-100 text-gray-800 border-gray-400',
                                        'diajukan' => 'bg-sky-100 text-sky-900 border-sky-400',
                                        'menunggu_direview' => 'bg-amber-100 text-amber-900 border-amber-400',
                                        'sedang_direview' => 'bg-indigo-100 text-indigo-900 border-indigo-400',
                                        'perbaikan_diperlukan' => 'bg-rose-100 text-rose-900 border-rose-400',
                                        'proses_tahap_selanjutnya' => 'bg-teal-100 text-teal-900 border-teal-400',
                                        'selesai' => 'bg-emerald-100 text-emerald-900 border-emerald-400',
                                        default => 'bg-white text-gray-900 border-gray-400',
                                    };
                                @endphp
                                <td class="p-4 text-center">
                                    <form action="{{ route('admin_hackaton.submissions.updateStatus', [$session, $sub]) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" data-current="{{ $rawStatus }}"
                                            onchange="if (['draft', 'perbaikan_diperlukan'].includes(this.value) && !confirm('Mengubah status ke ' + this.options[this.selectedIndex].text + ' akan membuka kunci pengisian formulir pengusul. Lanjutkan?')) { this.value = this.dataset.current; return; } this.form.submit();"
                                            class="w-full border-2 px-2 py-1.5 text-xs font-bold focus:outline-none cursor-pointer {{ $statusSelectStyle }}">
                                            @foreach ($statusOptions as $sVal => $sLabel)
                                                <option value="{{ $sVal }}" {{ $rawStatus === $sVal ? 'selected' : '' }}>{{ $sLabel }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                                <td class="p-4 text-right whitespace-nowrap">
                                    <a href="{{ route('admin_hackaton.submissions.show', [$session, $sub]) }}" class="bg-gray-950 text-white text-xs font-bold uppercase tracking-wider px-3 py-2 hover:bg-gray-800 transition">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 8 + count($kriterias) }}" class="p-8 text-center text-gray-500 italic">
                                    Belum ada data proposal untuk dinilai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
