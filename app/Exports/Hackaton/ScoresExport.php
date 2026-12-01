<?php

namespace App\Exports\Hackaton;

use App\Models\HackatonSession;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ScoresExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected HackatonSession $session;
    protected $kriterias;
    protected $submissions;
    protected array $scoreMap;
    protected int $rank = 0;

    public function __construct(HackatonSession $session, $kriterias, $submissions, array $scoreMap)
    {
        $this->session = $session;
        $this->kriterias = $kriterias;
        $this->submissions = $submissions;
        $this->scoreMap = $scoreMap;
    }

    public function collection()
    {
        return collect($this->submissions);
    }

    public function headings(): array
    {
        $headings = [
            'Rank',
            'Nama Ketua / Pengusul',
            'Email',
            'Nama Produk / Inovasi',
            'Tema',
            'Tahap 1 Administratif (Terpenuhi/Total)',
            'Tahap 1 (%)',
            'Status Wajib Tahap 1',
        ];

        foreach ($this->kriterias as $kriteria) {
            $headings[] = "{$kriteria->kode} ({$kriteria->bobot}%)";
        }

        $headings[] = 'Nilai Proposal (0-100)';
        $headings[] = 'Skala 4 (1-4)';
        $headings[] = 'Reviewer Administratif';
        $headings[] = 'Reviewer Substantif';

        return $headings;
    }

    public function map($submission): array
    {
        $this->rank++;
        $sm = $this->scoreMap[$submission->id] ?? [];
        $admin = $sm['admin'] ?? null;
        $substantif = $sm['substantif'] ?? null;

        $row = [
            $this->rank,
            $submission->user->name ?? '-',
            $submission->user->email ?? '-',
            $submission->identitas->nama_produk ?? '-',
            $submission->kategori_label ?? ($submission->tema ?? '-'),
            $admin ? "{$admin['terpenuhi']} / {$admin['total']}" : '-',
            $admin ? number_format($admin['persentase'], 1) . '%' : '-',
            $admin ? ($admin['all_wajib'] ? 'Lengkap' : "Kurang ({$admin['wajib_terpenuhi']}/{$admin['wajib_total']})") : 'Belum Dinilai',
        ];

        foreach ($this->kriterias as $kriteria) {
            $kData = $substantif['per_kriteria'][$kriteria->id] ?? null;
            $row[] = $kData !== null ? number_format($kData['kontribusi_100'], 2) : '-';
        }

        $row[] = $substantif ? number_format($substantif['total_nilai'], 2) : '-';
        $row[] = $substantif ? number_format($substantif['rata_rata_skala_4'], 2) : '-';
        $row[] = ($sm['admin_assigns'] ?? collect())->pluck('reviewer.name')->filter()->join(', ') ?: '-';
        $row[] = ($sm['sub_assigns'] ?? collect())->pluck('reviewer.name')->filter()->join(', ') ?: '-';

        return $row;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
