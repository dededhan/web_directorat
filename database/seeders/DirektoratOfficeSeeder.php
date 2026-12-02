<?php

namespace Database\Seeders;

use App\Models\DirektoratOffice\OfficeLetter;
use App\Models\DirektoratOffice\OfficeLetterLog;
use App\Models\DirektoratOffice\OfficeNotification;
use App\Models\DirektoratOffice\OfficeWeeklyPlan;
use App\Models\DirektoratOffice\OfficeWeeklyReport;
use App\Models\User;
use Illuminate\Database\Seeder;

class DirektoratOfficeSeeder extends Seeder
{
    public function run(): void
    {
        if (OfficeLetter::count() > 0) {
            return;
        }

        $firstUser = User::first();
        $userId = $firstUser?->id;

        $letters = [
            [
                'kode_tracking' => 'REQ-2026-045',
                'nomor_surat' => 'B/412/UN39.14/KS.01/2026',
                'jenis_surat' => 'Surat Keterangan',
                'perihal' => 'Keterangan Kemitraan Industri Program Hackathon Deep Tech',
                'unit' => 'Inkubator Bisnis & Hilirisasi',
                'tujuan_penerima' => 'PT Mitra Teknologi Nusantara',
                'ringkasan_isi' => 'Surat keterangan resmi keikutsertaan mitra industri sebagai penyedia problem statement dan mentor Hackathon Deep Tech UNJ 2026.',
                'isi_surat' => "<p>Dengan hormat,</p><p>Sehubungan dengan penyelenggaraan Program <strong>Hackathon Deep Tech UNJ 2026</strong> oleh Direktorat Inovasi dan Hilirisasi, Sistem Informasi dan Pemeringkatan (DITISIP) Universitas Negeri Jakarta, bersama ini kami menerangkan bahwa <strong>PT Mitra Teknologi Nusantara</strong> telah berpartisipasi aktif sebagai Mitra Industri penyedia problem statement dan mentor teknis.</p><p>Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>",
                'prioritas' => 'Normal',
                'stage' => 'print',
                'penandatangan' => 'Direktur DITISIP UNJ',
                'tanggal_pengajuan' => now()->subDays(7)->toDateString(),
                'tenggat_waktu' => now()->subDays(2)->toDateString(),
                'approved_at' => now()->subDays(3),
                'printed_at' => now()->subDays(2),
                'requester_id' => $userId,
                'pic_id' => $userId,
                'reviewer_id' => $userId,
                'approver_id' => $userId,
                'catatan_reviewer' => 'Selesai dicetak dan dikirim melalui pos/email resmi direktorat.',
            ],
            [
                'kode_tracking' => 'REQ-2026-047',
                'nomor_surat' => 'B/418/UN39.14/HK.02/2026',
                'jenis_surat' => 'Surat Tugas',
                'perihal' => 'Penugasan Tim Verifikator Hilirisasi & Paten Kampus',
                'unit' => 'Subdit Inovasi dan Hilirisasi',
                'tujuan_penerima' => 'Tim Reviewer KATSINOV UNJ',
                'ringkasan_isi' => 'Menugaskan tim verifikator untuk melakukan penilaian kesiapan teknologi (KATSINOV) pada 12 produk inovasi dosen periode November 2026.',
                'isi_surat' => "<p>Direktur Direktorat Inovasi dan Hilirisasi, Sistem Informasi dan Pemeringkatan (DITISIP) Universitas Negeri Jakarta menugaskan kepada Tim Reviewer KATSINOV UNJ untuk melaksanakan penilaian tingkat kesiapan teknologi (KATSINOV) pada 12 produk inovasi dosen periode November 2026.</p><p>Surat tugas ini berlaku sejak tanggal ditetapkan dan dilaksanakan dengan penuh tanggung jawab.</p>",
                'prioritas' => 'Segera',
                'stage' => 'print',
                'penandatangan' => 'Direktur DITISIP UNJ',
                'tanggal_pengajuan' => now()->subDays(5)->toDateString(),
                'tenggat_waktu' => now()->subDays(1)->toDateString(),
                'approved_at' => now()->subDays(2),
                'printed_at' => now()->subDay(),
                'requester_id' => $userId,
                'pic_id' => $userId,
                'reviewer_id' => $userId,
                'approver_id' => $userId,
                'catatan_reviewer' => 'Format tata naskah, lampiran daftar nama, dan nomor surat telah terverifikasi.',
            ],
            [
                'kode_tracking' => 'REQ-2026-048',
                'nomor_surat' => 'B/421/UN39.14/TU.00/2026',
                'jenis_surat' => 'Surat Undangan',
                'perihal' => 'Undangan Rapat Koordinasi Pemeringkatan THE & QS 2026',
                'unit' => 'Subdit Sistem Informasi dan Pemeringkatan',
                'tujuan_penerima' => 'Para Dekan & Koordinator Data Fakultas',
                'ringkasan_isi' => 'Mengundang pimpinan fakultas untuk sinkronisasi data publikasi, sitasi, dan responden internasional menjelang penutupan siklus data.',
                'isi_surat' => "<p>Yth. Para Dekan dan Koordinator Data Fakultas<br>Universitas Negeri Jakarta</p><p>Dengan hormat, kami mengundang Bapak/Ibu untuk menghadiri Rapat Koordinasi Pemeringkatan THE &amp; QS 2026 guna melakukan sinkronisasi data publikasi, sitasi, dan responden internasional.</p><p>Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.</p>",
                'prioritas' => 'Segera',
                'stage' => 'approve',
                'penandatangan' => 'Direktur DITISIP UNJ',
                'tanggal_pengajuan' => now()->subDays(4)->toDateString(),
                'tenggat_waktu' => now()->addDays(1)->toDateString(),
                'approved_at' => now()->subHours(6),
                'requester_id' => $userId,
                'pic_id' => $userId,
                'reviewer_id' => $userId,
                'approver_id' => $userId,
                'catatan_reviewer' => 'Disetujui Direktur. Menunggu pencetakan nomor final dan distribusi ke fakultas.',
            ],
            [
                'kode_tracking' => 'REQ-2026-049',
                'nomor_surat' => null,
                'jenis_surat' => 'Surat Permohonan',
                'perihal' => 'Permohonan Narasumber Workshop Equity & SDG Impact',
                'unit' => 'Unit Program EQUITY',
                'tujuan_penerima' => 'Kementerian Pendidikan Tinggi, Sains, dan Teknologi',
                'ringkasan_isi' => 'Permohonan kesediaan narasumber kebijakan hilirisasi dan pelaporan capaian SDGs perguruan tinggi.',
                'isi_surat' => "<p>Yth. Direktur Jenderal Pendidikan Tinggi<br>Kementerian Pendidikan Tinggi, Sains, dan Teknologi</p><p>Dengan hormat, dalam rangka meningkatkan kapasitas pelaporan capaian SDGs dan hilirisasi riset di Universitas Negeri Jakarta, kami memohon kesediaan narasumber untuk mengisi Workshop Equity &amp; SDG Impact.</p>",
                'prioritas' => 'Normal',
                'stage' => 'revisi',
                'penandatangan' => 'Direktur DITISIP UNJ',
                'tanggal_pengajuan' => now()->subDays(4)->toDateString(),
                'tenggat_waktu' => now()->subDays(1)->toDateString(), // Overdue!
                'requester_id' => $userId,
                'pic_id' => $userId,
                'reviewer_id' => $userId,
                'catatan_reviewer' => 'Mohon perbaiki gelar narasumber pada paragraf kedua dan lampirkan rundown acara terbaru.',
            ],
            [
                'kode_tracking' => 'REQ-2026-050',
                'nomor_surat' => null,
                'jenis_surat' => 'Nota Dinas',
                'perihal' => 'Pengajuan Pemeliharaan Server & Integrasi SSO Modul Surat',
                'unit' => 'Divisi Sistem Informasi',
                'tujuan_penerima' => 'Kepala Pusat Teknologi Informasi dan Komunikasi',
                'ringkasan_isi' => 'Koordinasi teknis alokasi endpoint SSO UNJ dan sertifikat SSL untuk portal layanan surat resmi direktorat.',
                'isi_surat' => "<p>Sehubungan dengan pengembangan modul layanan DITISIP Office, bersama ini kami mengajukan permohonan koordinasi teknis alokasi endpoint SSO UNJ dan pembaruan sertifikat SSL untuk kelancaran integrasi sistem.</p>",
                'prioritas' => 'Sangat Segera',
                'stage' => 'review',
                'penandatangan' => 'Kasubdit Sistem Informasi',
                'tanggal_pengajuan' => now()->subDays(2)->toDateString(),
                'tenggat_waktu' => now()->addDays(2)->toDateString(),
                'requester_id' => $userId,
                'pic_id' => $userId,
                'reviewer_id' => $userId,
                'catatan_reviewer' => 'Sedang diperiksa kesesuaian jadwal maintenance dan spesifikasi kebutuhan.',
            ],
            [
                'kode_tracking' => 'REQ-2026-051',
                'nomor_surat' => null,
                'jenis_surat' => 'Surat Pengantar',
                'perihal' => 'Pengantar Pengajuan HKI & Paten Sederhana Batch IV',
                'unit' => 'Subdit Inovasi dan Hilirisasi',
                'tujuan_penerima' => 'Direktorat Jenderal Kekayaan Intelektual',
                'ringkasan_isi' => 'Pengantar berkas pendaftaran 8 paten sederhana dan 5 hak cipta perangkat lunak karya sivitas akademika UNJ.',
                'isi_surat' => null,
                'prioritas' => 'Normal',
                'stage' => 'request',
                'penandatangan' => 'Direktur DITISIP UNJ',
                'tanggal_pengajuan' => now()->toDateString(),
                'tenggat_waktu' => now()->addDays(5)->toDateString(),
                'requester_id' => $userId,
                'catatan_reviewer' => null,
            ],
        ];

        foreach ($letters as $data) {
            $letter = OfficeLetter::create($data);

            OfficeLetterLog::create([
                'letter_id' => $letter->id,
                'user_id' => $userId,
                'action' => 'created',
                'from_stage' => null,
                'to_stage' => 'request',
                'note' => 'Pengajuan surat dibuat melalui sistem DITISIP Office.',
            ]);

            if ($letter->stage !== 'request') {
                OfficeLetterLog::create([
                    'letter_id' => $letter->id,
                    'user_id' => $userId,
                    'action' => 'stage_updated',
                    'from_stage' => 'request',
                    'to_stage' => $letter->stage,
                    'note' => $letter->catatan_reviewer ?? 'Proses dilanjutkan ke tahap ' . $letter->stage,
                ]);
            }
        }

        // Weekly Plans
        $plans = [
            [
                'minggu' => 'Minggu 47',
                'tahun' => 2026,
                'periode' => '23–29 Nov 2026',
                'subdirektorat' => 'Inovasi dan Hilirisasi',
                'program_kerja' => 'Kurasi 12 Proposal KATSINOV & Verifikasi Lapangan',
                'target_output' => '12 Berita Acara Penilaian KATSINOV selesai',
                'target_nilai' => 12,
                'realisasi_nilai' => 8,
                'pic_id' => $userId,
                'pic_name' => 'Dr. Andi Pratama',
                'deadline' => now()->addDays(2)->toDateString(),
                'prioritas' => 'Tinggi',
                'status' => 'Berjalan',
            ],
            [
                'minggu' => 'Minggu 47',
                'tahun' => 2026,
                'periode' => '23–29 Nov 2026',
                'subdirektorat' => 'Sistem Informasi & Pemeringkatan',
                'program_kerja' => 'Validasi Data Responden Akademik & Employer QS',
                'target_output' => '250 responden baru terverifikasi per fakultas',
                'target_nilai' => 250,
                'realisasi_nilai' => 274,
                'pic_id' => $userId,
                'pic_name' => 'Siti Rahmawati, M.Kom.',
                'deadline' => now()->subDay()->toDateString(),
                'prioritas' => 'Tinggi',
                'status' => 'Selesai',
            ],
            [
                'minggu' => 'Minggu 47',
                'tahun' => 2026,
                'periode' => '23–29 Nov 2026',
                'subdirektorat' => 'Divisi Sistem Informasi',
                'program_kerja' => 'Peluncuran Modul E-Office Surat & Kinerja',
                'target_output' => 'Sistem E-Office terintegrasi database siap uji coba',
                'target_nilai' => 100,
                'realisasi_nilai' => 100,
                'pic_id' => $userId,
                'pic_name' => 'Rizky Hidayat, M.T.',
                'deadline' => now()->toDateString(),
                'prioritas' => 'Tinggi',
                'status' => 'Selesai',
            ],
            [
                'minggu' => 'Minggu 47',
                'tahun' => 2026,
                'periode' => '23–29 Nov 2026',
                'subdirektorat' => 'Unit Program EQUITY',
                'program_kerja' => 'Monitoring Laporan Kemajuan Hibah Modul Ajar & Comdev',
                'target_output' => '90% penerima hibah mengunggah logbook minggu berjalan',
                'target_nilai' => 90,
                'realisasi_nilai' => 65,
                'pic_id' => $userId,
                'pic_name' => 'Bagas Wijaya, S.T.',
                'deadline' => now()->addDays(3)->toDateString(),
                'prioritas' => 'Sedang',
                'status' => 'Berjalan',
            ],
            [
                'minggu' => 'Minggu 48',
                'tahun' => 2026,
                'periode' => '30 Nov–6 Des 2026',
                'subdirektorat' => 'Sekretariat Direktorat',
                'program_kerja' => 'Digitalisasi Penomoran Surat Keluar & Arsip Triwulan IV',
                'target_output' => '100% surat keluar Desember terbit lewat alur E-Office',
                'target_nilai' => 100,
                'realisasi_nilai' => 20,
                'pic_id' => $userId,
                'pic_name' => 'Nadia Kusuma, M.Si.',
                'deadline' => now()->addDays(7)->toDateString(),
                'prioritas' => 'Sedang',
                'status' => 'Terjadwal',
            ],
        ];

        $createdPlans = [];
        foreach ($plans as $planData) {
            $createdPlans[] = OfficeWeeklyPlan::create($planData);
        }

        // Weekly Reports
        $reports = [
            [
                'weekly_plan_id' => $createdPlans[1]->id,
                'minggu' => 'Minggu 47',
                'tahun' => 2026,
                'tanggal_lapor' => now()->subDays(1)->toDateString(),
                'subdirektorat' => 'Sistem Informasi & Pemeringkatan',
                'kegiatan_terlaksana' => 'Rekonsiliasi data responden QS Academic & Employer bersama 8 fakultas.',
                'capaian_output' => '274 data responden tervalidasi (109% dari target mingguan)',
                'kendala' => '2 prodi masih melengkapi kontak mitra industri internasional.',
                'pelapor_id' => $userId,
                'pelapor_name' => 'Siti Rahmawati, M.Kom.',
                'status_verifikasi' => 'Terverifikasi',
                'verified_by' => $userId,
            ],
            [
                'weekly_plan_id' => $createdPlans[2]->id,
                'minggu' => 'Minggu 47',
                'tahun' => 2026,
                'tanggal_lapor' => now()->toDateString(),
                'subdirektorat' => 'Divisi Sistem Informasi',
                'kegiatan_terlaksana' => 'Integrasi database, alur persuratan 5 tahap, dan modul kinerja.',
                'capaian_output' => 'Modul E-Office terintegrasi siap uji coba pimpinan',
                'kendala' => 'Tidak ada kendala signifikan.',
                'pelapor_id' => $userId,
                'pelapor_name' => 'Rizky Hidayat, M.T.',
                'status_verifikasi' => 'Terverifikasi',
                'verified_by' => $userId,
            ],
            [
                'weekly_plan_id' => $createdPlans[0]->id,
                'minggu' => 'Minggu 47',
                'tahun' => 2026,
                'tanggal_lapor' => now()->toDateString(),
                'subdirektorat' => 'Inovasi dan Hilirisasi',
                'kegiatan_terlaksana' => 'Desk evaluation & penugasan tim validator untuk 12 inovasi KATSINOV.',
                'capaian_output' => '8 dari 12 inovasi selesai dinilai, 4 dijadwalkan visitasi.',
                'kendala' => 'Penyesuaian jadwal visitasi laboratorium fakultas teknik.',
                'pelapor_id' => $userId,
                'pelapor_name' => 'Dr. Andi Pratama',
                'status_verifikasi' => 'Menunggu Cek',
            ],
        ];

        foreach ($reports as $reportData) {
            OfficeWeeklyReport::create($reportData);
        }

        if ($userId) {
            $firstLetter = OfficeLetter::where('kode_tracking', 'REQ-2026-049')->first();
            OfficeNotification::create([
                'user_id' => $userId,
                'letter_id' => $firstLetter?->id,
                'type' => 'revision_requested',
                'title' => 'Permintaan Revisi Surat REQ-2026-049',
                'message' => 'Surat Permohonan Narasumber Workshop Equity & SDG Impact memerlukan revisi dan telah melewati tenggat waktu.',
                'url' => route('direktorat_office.surat.index', ['stage' => 'revisi']),
            ]);
        }
    }
}
