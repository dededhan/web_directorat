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
    protected int $maxAnggota = 0;
    protected int $maxSubReviewers = 0;

    public function __construct(HackatonSession $session, $kriterias, $submissions, array $scoreMap)
    {
        $this->session = $session;
        $this->kriterias = $kriterias;
        $this->submissions = $submissions;
        $this->scoreMap = $scoreMap;
        $this->maxAnggota = (int) (collect($submissions)->max(function ($sub) {
            return ($sub->members ?? collect())->filter(fn($m) => $m->peran !== 'Ketua')->count();
        }) ?? 0);
        $this->maxSubReviewers = (int) (collect($scoreMap)->max(function ($sm) {
            return count($sm['substantif']['reviewer_rows'] ?? []);
        }) ?? 0);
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
            'No HP Ketua',
            'Email Ketua',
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

        for ($i = 1; $i <= $this->maxSubReviewers; $i++) {
            $headings[] = "Reviewer {$i}";
            foreach ($this->kriterias as $kriteria) {
                $headings[] = "{$kriteria->kode} (Rev {$i})";
            }
            $headings[] = "Nilai Proposal (Rev {$i})";
        }

        $headings[] = 'Status Proposal';

        for ($i = 1; $i <= $this->maxAnggota; $i++) {
            $headings[] = "Anggota {$i}";
            $headings[] = "No HP Anggota {$i}";
            $headings[] = "Email Anggota {$i}";
        }

        return $headings;
    }

    public function map($submission): array
    {
        $this->rank++;
        $sm = $this->scoreMap[$submission->id] ?? [];
        $admin = $sm['admin'] ?? null;
        $substantif = $sm['substantif'] ?? null;

        $members = $submission->members ?? collect();
        $ketuaMember = $members->firstWhere('peran', 'Ketua');
        $ketuaNama = $submission->user?->name ?: ($ketuaMember?->nama_lengkap ?: '-');
        $ketuaNoHp = $submission->user?->phone_number
            ?: ($submission->user?->profile?->no_hp
            ?: ($ketuaMember?->user?->phone_number
            ?: ($ketuaMember?->user?->profile?->no_hp ?: '-')));
        $ketuaEmail = $submission->user?->email
            ?: ($ketuaMember?->user?->email ?: '-');

        $row = [
            $this->rank,
            $ketuaNama,
            $ketuaNoHp,
            $ketuaEmail,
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

        $statusLabel = is_object($submission->status) && method_exists($submission->status, 'label')
            ? $submission->status->label()
            : ucfirst(str_replace('_', ' ', (string) ($submission->status ?? '-')));

        $row[] = $substantif ? number_format($substantif['total_nilai'], 2) : '-';
        $row[] = $substantif ? number_format($substantif['rata_rata_skala_4'], 2) : '-';
        $row[] = ($sm['admin_assigns'] ?? collect())->pluck('reviewer.name')->filter()->join(', ') ?: '-';
        $row[] = ($sm['sub_assigns'] ?? collect())->pluck('reviewer.name')->filter()->join(', ') ?: '-';

        $reviewerRows = $substantif['reviewer_rows'] ?? [];
        for ($i = 0; $i < $this->maxSubReviewers; $i++) {
            $rr = $reviewerRows[$i] ?? null;
            if (!$rr) {
                $row[] = '-';
                foreach ($this->kriterias as $kriteria) {
                    $row[] = '-';
                }
                $row[] = '-';
                continue;
            }

            $row[] = $rr['reviewer_name'] ?? '-';
            foreach ($this->kriterias as $kriteria) {
                $kScore = $rr['per_kriteria'][$kriteria->id]['kontribusi_100'] ?? null;
                if ($kScore !== null) {
                    $row[] = number_format($kScore, 2);
                } elseif (($rr['status'] ?? null) === 'conflict') {
                    $row[] = 'Konflik';
                } elseif (($rr['status'] ?? null) === 'pending') {
                    $row[] = 'Menunggu';
                } else {
                    $row[] = '-';
                }
            }

            if (isset($rr['total_nilai']) && $rr['total_nilai'] !== null) {
                $row[] = number_format($rr['total_nilai'], 2);
            } elseif (($rr['status'] ?? null) === 'conflict') {
                $row[] = 'Konflik';
            } elseif (($rr['status'] ?? null) === 'pending') {
                $row[] = 'Menunggu';
            } else {
                $row[] = '-';
            }
        }

        $row[] = $statusLabel;

        $anggotaList = $members->filter(fn($m) => $m->peran !== 'Ketua')->values();
        for ($i = 0; $i < $this->maxAnggota; $i++) {
            $member = $anggotaList->get($i);
            if ($member) {
                $row[] = $member->nama_lengkap ?: ($member->user?->name ?? '-');
                $row[] = $member->user?->phone_number ?: ($member->user?->profile?->no_hp ?: '-');
                $row[] = $member->user?->email ?: '-';
            } else {
                $row[] = '-';
                $row[] = '-';
                $row[] = '-';
            }
        }

        return $row;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
