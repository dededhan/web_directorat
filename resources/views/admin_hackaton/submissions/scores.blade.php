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
                <a href="{{ route('admin_hackaton.submissions.scores.export', ['session' => $session, 'tahap_id' => $selectedTahap?->id]) }}" class="bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold uppercase tracking-wider px-4 py-3 transition flex items-center gap-2">
                    <i class="fas fa-file-excel"></i> Export Excel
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
                    <a href="{{ route('admin_hackaton.submissions.scores', ['session' => $session, 'tahap_id' => $thp->id]) }}"
                        class="px-5 py-3 text-xs font-black uppercase tracking-wider border-r-2 border-t-2 border-l-2 border-gray-950 transition {{ $selectedTahap?->id === $thp->id ? 'bg-gray-950 text-white' : 'bg-white text-gray-700 hover:bg-gray-100' }}">
                        Tahap {{ $thp->tahap_ke }}: {{ $thp->nama_tahap }}
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Table Ranking --}}
        <div class="border-2 border-gray-950 bg-white overflow-hidden">
            <div class="border-b-2 border-gray-950 bg-gray-100 px-6 py-4 flex items-center justify-between">
                <h2 class="font-bold text-gray-900 uppercase tracking-wider text-sm flex items-center gap-2">
                    <i class="fas fa-trophy text-amber-500"></i> Peringkat Penilaian Reviewer
                </h2>
                <span class="bg-gray-950 text-white text-xs font-bold px-2.5 py-1">{{ $submissions->count() }} Proposal</span>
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
                                <th class="p-4 text-center" title="{{ $k->nama }}">
                                    {{ $k->kode }}<br>
                                    <span class="text-[10px] text-gray-400">({{ number_format($k->bobot, 0) }}%)</span>
                                </th>
                            @endforeach
                            <th class="p-4 text-center">Nilai Proposal<br><span class="text-[10px] text-gray-400">(0–100)</span></th>
                            <th class="p-4 text-center">Reviewer</th>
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
                                    <td class="p-4 text-center text-xs font-bold">
                                        @if ($kVal !== null)
                                            <span class="px-2 py-1 bg-gray-100 border border-gray-300" title="Rata-rata skala 4: {{ number_format($kVal['avg_4'], 2) }}">
                                                {{ number_format($kVal['kontribusi_100'], 2) }}
                                            </span>
                                        @else
                                            <span class="text-gray-300">-</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="p-4 text-center">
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
                                    @elseif (($sm['sub_assigns'] ?? collect())->contains(fn($a) => $a->hasConflict()))
                                        <span class="inline-block px-2 py-1 text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-300">Konflik Kepentingan</span>
                                    @else
                                        <span class="text-xs text-gray-400 italic">Belum dinilai</span>
                                    @endif
                                </td>
                                <td class="p-4 text-center text-[11px] text-gray-700 space-y-1">
                                    <div>
                                        <span class="font-bold text-gray-500">Adm:</span>
                                        {{ ($sm['admin_assigns'] ?? collect())->pluck('reviewer.name')->filter()->join(', ') ?: '—' }}
                                    </div>
                                    <div>
                                        <span class="font-bold text-gray-500">Sub:</span>
                                        {{ ($sm['sub_assigns'] ?? collect())->pluck('reviewer.name')->filter()->join(', ') ?: '—' }}
                                    </div>
                                </td>
                                <td class="p-4 text-right whitespace-nowrap">
                                    <a href="{{ route('admin_hackaton.submissions.show', [$session, $sub]) }}" class="bg-gray-950 text-white text-xs font-bold uppercase tracking-wider px-3 py-2 hover:bg-gray-800 transition">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 7 + count($kriterias) }}" class="p-8 text-center text-gray-500 italic">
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
