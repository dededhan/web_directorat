<?php

namespace App\Services;

use App\Models\HackatonAdminChecklistItem;
use App\Models\HackatonSession;
use App\Models\HackatonSubstantifItem;
use App\Models\HackatonSubstantifKriteria;
use App\Models\HackatonTahap;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HackatonRubricService
{
    /**
     * Default 12-item Administrative Checklist (Tahap 1: Kelengkapan Berkas).
     */
    public static function defaultAdminChecklist(): array
    {
        return [
            [
                'komponen'  => 'Identitas Tim & Nama Produk',
                'ketentuan' => 'Nama produk/inovasi, skema inovasi, tema (D-FARM / D-MARC), dan bidang utama diisi lengkap dan konsisten.',
                'sifat'     => 'wajib',
            ],
            [
                'komponen'  => 'Komposisi & Jumlah Anggota Tim',
                'ketentuan' => 'Jumlah anggota memenuhi batas minimal/maksimal sesi dan memiliki pembagian peran IC (Hacker, Hustler, Hipster).',
                'sifat'     => 'wajib',
            ],
            [
                'komponen'  => 'Kelengkapan Data Ketua & Anggota',
                'ketentuan' => 'NIM/NIP/NIK, institusi/fakultas, dan status persetujuan seluruh anggota tim lengkap dan valid.',
                'sifat'     => 'wajib',
            ],
            [
                'komponen'  => 'Dokumen Proposal Lengkap (PDF)',
                'ketentuan' => 'Proposal diunggah dalam format PDF sesuai template resmi, terbaca jelas, dan tidak korup.',
                'sifat'     => 'wajib',
            ],
            [
                'komponen'  => 'Lembar Pengesahan',
                'ketentuan' => 'Lembar pengesahan sesuai format resmi dan telah ditandatangani oleh pihak berwenang.',
                'sifat'     => 'wajib',
            ],
            [
                'komponen'  => 'Pakta Integritas / Surat Pernyataan Orisinalitas',
                'ketentuan' => 'Surat pernyataan orisinalitas karya dan komitmen pelaksanaan program ditandatangani Ketua Tim.',
                'sifat'     => 'wajib',
            ],
            [
                'komponen'  => 'Kesesuaian Format & Sistematika Penulisan',
                'ketentuan' => 'Proposal mengikuti struktur bab, jenis huruf, dan batas halaman yang ditetapkan panitia.',
                'sifat'     => 'wajib',
            ],
            [
                'komponen'  => 'Penilaian Mandiri TKT / KATSINOV',
                'ketentuan' => 'Dokumen atau isian tingkat kesiapterapan teknologi (TKT / KATSINOV) awal dilampirkan beserta dasarnya.',
                'sifat'     => 'wajib',
            ],
            [
                'komponen'  => 'Roadmap & Rencana Anggaran Kegiatan (6–12 Bulan)',
                'ketentuan' => 'Terdapat jadwal tahapan kegiatan dan rincian rencana anggaran yang rasional.',
                'sifat'     => 'wajib',
            ],
            [
                'komponen'  => 'Curriculum Vitae (CV) Ketua & Anggota',
                'ketentuan' => 'Biodata/CV singkat ketua dan anggota tim dilampirkan untuk menunjukkan rekam jejak kompetensi.',
                'sifat'     => 'wajib',
            ],
            [
                'komponen'  => 'Surat Dukungan Mitra / Pengguna / Offtaker',
                'ketentuan' => 'Surat kesediaan atau bukti verifikasi kebutuhan dari calon mitra industri, pengguna, atau offtaker.',
                'sifat'     => 'opsional',
            ],
            [
                'komponen'  => 'Lampiran Pendukung Teknis (Prototipe / Video / KI)',
                'ketentuan' => 'Tautan video demo, dokumentasi prototipe awal, atau bukti pendaftaran KI sebelumnya (jika ada).',
                'sifat'     => 'opsional',
            ],
        ];
    }

    /**
     * Default 2026 Substantif Rubric (Tahap 2: K1-K5, 29 items) from
     * docs/hackaton/Lembar_Ceklis_Penilaian_Hackathon_DeepTech_UNJ_2026.csv.
     */
    public static function defaultSubstantifRubric(): array
    {
        return [
            [
                'kode'  => 'K1',
                'nama'  => 'Problem–solution fit',
                'bobot' => 20,
                'items' => [
                    ['kode' => '1.1', 'butir' => 'Masalah dirumuskan jelas dan spesifik', 'acuan' => 'Masalah dinyatakan spesifik dan terukur, bukan umum (mis. keterlambatan deteksi kontaminan pada produk UMKM pangan)'],
                    ['kode' => '1.2', 'butir' => 'Pengguna sasaran teridentifikasi', 'acuan' => 'Pengguna sasaran disebut jelas: siapa dan segmen/jumlahnya'],
                    ['kode' => '1.3', 'butir' => 'Konteks atau lokasi masalah dijelaskan', 'acuan' => 'Tempat, situasi, atau kondisi terjadinya masalah dijelaskan'],
                    ['kode' => '1.4', 'butir' => 'Ada data pendukung kebutuhan', 'acuan' => 'Ada data pendukung dari pengguna/mitra: hasil wawancara, survei, atau data lapangan, bukan hanya rujukan literatur'],
                    ['kode' => '1.5', 'butir' => 'Solusi menjawab langsung masalah', 'acuan' => 'Fitur/komponen solusi terhubung langsung dengan penyebab masalah'],
                    ['kode' => '1.6', 'butir' => 'Argumentasi ilmiah solusi logis', 'acuan' => 'Cara kerja solusi dijelaskan dengan dasar ilmiah yang runtut'],
                    ['kode' => '1.7', 'butir' => 'Kebutuhan terverifikasi oleh pengguna/industri', 'acuan' => 'Ada surat dukungan atau data dari mitra/pengguna nyata'],
                    ['kode' => '1.8', 'butir' => 'Target kinerja solusi terukur', 'acuan' => 'Target dinyatakan dengan angka (mis. akurasi ≥ 90%, waktu uji < 10 menit)'],
                ],
            ],
            [
                'kode'  => 'K2',
                'nama'  => 'Kesesuaian tema dan kedalaman teknis',
                'bobot' => 22,
                'items' => [
                    ['kode' => '2.1', 'butir' => 'Inovasi sesuai fokus tema', 'acuan' => 'D-MARC = alat kesehatan/obat; D-FARM = smart food system. Nilai tinggi bila inovasi berada di inti fokus tema'],
                    ['kode' => '2.2', 'butir' => 'Memakai teknologi deep tech', 'acuan' => 'Inti solusi memakai AI, IoT/IoMT, biosensor, atau proses/material maju, bukan sekadar aplikasi informasi/administrasi'],
                    ['kode' => '2.3', 'butir' => 'Konsep sains/teknologi diterapkan dengan tepat', 'acuan' => 'Konsep teknis benar dan sesuai dengan masalah yang diangkat'],
                    ['kode' => '2.4', 'butir' => 'TKT awal dinyatakan beserta dasarnya', 'acuan' => 'TKT disebut dengan dasar (riset sebelumnya/literatur). Makin tinggi TKT makin tinggi nilai: TKT 1–2 = 1; TKT 3 = 2; TKT 4–5 = 3; TKT ≥ 6 = 4'],
                    ['kode' => '2.5', 'butir' => 'Berkontribusi pada kemandirian nasional', 'acuan' => 'Proposal menjelaskan produk/komponen impor yang berpotensi dapat digantikan produk lokal, atau kontribusinya bagi kemandirian nasional'],
                ],
            ],
            [
                'kode'  => 'K3',
                'nama'  => 'Inovasi dan kelayakan desain arsitektur',
                'bobot' => 28,
                'items' => [
                    ['kode' => '3.1', 'butir' => 'Arsitektur/rancangan sistem digambarkan', 'acuan' => 'Ada diagram atau uraian komponen dan alur kerja sistem'],
                    ['kode' => '3.2', 'butir' => 'Rancangan sistem logis', 'acuan' => 'Hubungan antarkomponen masuk akal dan konsisten dengan tujuan'],
                    ['kode' => '3.3', 'butir' => 'Produk dapat diwujudkan tim dalam masa program', 'acuan' => 'Komponen produk dapat diperoleh dan realistis untuk diterapkan dalam 6–12 bulan (prototipe belum harus jadi)'],
                    ['kode' => '3.4', 'butir' => 'Ada pembeda dibanding produk/solusi di pasar', 'acuan' => 'Proposal membandingkan dengan produk/solusi yang ada dan menunjukkan perbedaan yang berarti'],
                    ['kode' => '3.5', 'butir' => 'Pendekatan baru (orisinalitas)', 'acuan' => 'Pendekatan belum ditemukan di pasar, bukan sekadar modifikasi'],
                ],
            ],
            [
                'kode'  => 'K4',
                'nama'  => 'Rencana hilirisasi dan potensi dampak',
                'bobot' => 20,
                'items' => [
                    ['kode' => '4.1', 'butir' => 'Roadmap kegiatan 6–12 bulan', 'acuan' => 'Tahapan kegiatan 6–12 bulan dijabarkan runtut'],
                    ['kode' => '4.2', 'butir' => 'Timetable kegiatan terstruktur', 'acuan' => 'Ada jadwal per bulan/per tahap dengan keluaran tiap tahap'],
                    ['kode' => '4.3', 'butir' => 'Roadmap memuat validasi pengguna/uji lapangan', 'acuan' => 'Ada rencana uji coba bersama pengguna atau di lapangan'],
                    ['kode' => '4.4', 'butir' => 'Roadmap memuat jalur hilirisasi', 'acuan' => 'Jalur hilirisasi disebut jelas: startup/spin-off, lisensi, atau integrasi industri/pemerintah'],
                    ['kode' => '4.5', 'butir' => 'Calon mitra/offtaker/pengguna teridentifikasi untuk rencana hilirisasi', 'acuan' => 'Nama calon mitra/offtaker disebut; nilai lebih tinggi bila ada surat dukungan'],
                    ['kode' => '4.6', 'butir' => 'Estimasi dampak ekonomi terukur', 'acuan' => 'Dampak ekonomi dinyatakan dengan angka (mis. penghematan biaya, potensi pasar)'],
                    ['kode' => '4.7', 'butir' => 'Estimasi dampak sosial terukur', 'acuan' => 'Dampak sosial dinyatakan dengan angka (mis. jumlah pengguna, penurunan food loss)'],
                ],
            ],
            [
                'kode'  => 'K5',
                'nama'  => 'Penguatan TKDN dan Kekayaan Intelektual',
                'bobot' => 10,
                'items' => [
                    ['kode' => '5.1', 'butir' => 'Komponen lokal teridentifikasi', 'acuan' => 'Disebutkan komponen/bahan lokal/dalam negeri yang dipakai'],
                    ['kode' => '5.2', 'butir' => 'Ada strategi substitusi komponen impor', 'acuan' => 'Ada rencana mengganti komponen impor dengan komponen lokal'],
                    ['kode' => '5.3', 'butir' => 'Ada rencana perlindungan KI berupa paten/hak cipta/desain industri', 'acuan' => 'Ada rencana pengajuan paten, hak cipta, atau desain industri'],
                    ['kode' => '5.4', 'butir' => 'Target TKDN konkret (> 60%)', 'acuan' => 'Ada angka target TKDN; nilai 4 bila target > 60%'],
                ],
            ],
        ];
    }

    /**
     * Seed default 12-item administrative checklist into a specific HackatonTahap.
     */
    public function seedDefaultAdminChecklist(HackatonTahap $tahap, bool $replace = false): int
    {
        return DB::transaction(function () use ($tahap, $replace) {
            if ($replace) {
                $tahap->adminChecklistItems()->delete();
            }

            $startUrutan = ($tahap->adminChecklistItems()->max('urutan') ?? 0) + 1;
            $created = 0;

            foreach (self::defaultAdminChecklist() as $idx => $row) {
                HackatonAdminChecklistItem::create([
                    'hackaton_session_id' => $tahap->hackaton_session_id,
                    'hackaton_tahap_id'   => $tahap->id,
                    'komponen'            => $row['komponen'],
                    'ketentuan'           => $row['ketentuan'],
                    'sifat'               => $row['sifat'],
                    'urutan'              => $startUrutan + $idx,
                ]);
                $created++;
            }

            return $created;
        });
    }

    /**
     * Seed default 2026 K1-K5 Substantif Rubric into a specific HackatonTahap.
     */
    public function seedDefaultSubstantifRubric(HackatonTahap $tahap, bool $replace = false): int
    {
        return DB::transaction(function () use ($tahap, $replace) {
            if ($replace) {
                $tahap->substantifKriterias()->delete();
            }

            $startUrutan = ($tahap->substantifKriterias()->max('urutan') ?? 0) + 1;
            $createdKriterias = 0;

            foreach (self::defaultSubstantifRubric() as $kIdx => $kData) {
                $kriteria = HackatonSubstantifKriteria::create([
                    'hackaton_session_id' => $tahap->hackaton_session_id,
                    'hackaton_tahap_id'   => $tahap->id,
                    'kode'                => $kData['kode'],
                    'nama'                => $kData['nama'],
                    'bobot'               => $kData['bobot'],
                    'urutan'              => $startUrutan + $kIdx,
                ]);

                foreach ($kData['items'] as $iIdx => $itemData) {
                    HackatonSubstantifItem::create([
                        'hackaton_substantif_kriteria_id' => $kriteria->id,
                        'kode'                            => $itemData['kode'],
                        'butir_penilaian'                 => $itemData['butir'],
                        'acuan_penilaian'                 => $itemData['acuan'],
                        'urutan'                          => $iIdx + 1,
                    ]);
                }

                $createdKriterias++;
            }

            return $createdKriterias;
        });
    }

    /**
     * Calculate per-kriteria and total scores for Tahap 2 Penilaian Substantif.
     *
     * Primary (0-100 scale):
     *   kontribusi_100 = (sum / (item_count * 4)) * bobot
     *   total_nilai    = sum(kontribusi_100)
     *
     * Secondary (1-4 scale):
     *   avg_4           = sum / item_count
     *   kontribusi_4    = avg_4 * (bobot / 100)
     *   rata_rata_4     = sum(kontribusi_4)
     *
     * @param Collection $kriterias Collection of HackatonSubstantifKriteria (with items loaded)
     * @param array<int, int> $scoresByItemId Map of [hackaton_substantif_item_id => nilai (1..4)]
     */
    public function calculateSubstantifSummary(Collection $kriterias, array $scoresByItemId): array
    {
        $perKriteria = [];
        $totalNilai = 0.0;
        $totalSkala4 = 0.0;
        $totalItems = 0;
        $filledItems = 0;

        foreach ($kriterias as $kriteria) {
            $items = $kriteria->items;
            $count = $items->count();
            $maxScore = $count * 4;
            $sum = 0;
            $filled = 0;

            foreach ($items as $item) {
                $totalItems++;
                if (isset($scoresByItemId[$item->id]) && $scoresByItemId[$item->id] >= 1 && $scoresByItemId[$item->id] <= 4) {
                    $sum += (int) $scoresByItemId[$item->id];
                    $filled++;
                    $filledItems++;
                }
            }

            $avg4 = $count > 0 && $filled > 0 ? round($sum / $count, 2) : 0.0;
            $bobot = (float) $kriteria->bobot;
            $kontribusi100 = $maxScore > 0 ? round(($sum / $maxScore) * $bobot, 2) : 0.0;
            $kontribusi4 = $count > 0 ? round(($sum / $count) * ($bobot / 100), 2) : 0.0;

            $totalNilai += $kontribusi100;
            $totalSkala4 += $kontribusi4;

            $perKriteria[$kriteria->id] = [
                'kriteria_id'    => $kriteria->id,
                'kode'           => $kriteria->kode,
                'nama'           => $kriteria->nama,
                'bobot'          => $bobot,
                'total_items'    => $count,
                'filled_items'   => $filled,
                'sum'            => $sum,
                'max'            => $maxScore,
                'avg_4'          => $avg4,
                'kontribusi_100' => $kontribusi100,
                'kontribusi_4'   => $kontribusi4,
            ];
        }

        return [
            'per_kriteria'      => $perKriteria,
            'total_nilai'       => round($totalNilai, 2),
            'rata_rata_skala_4' => round($totalSkala4, 2),
            'total_items'       => $totalItems,
            'filled_items'      => $filledItems,
        ];
    }
}
