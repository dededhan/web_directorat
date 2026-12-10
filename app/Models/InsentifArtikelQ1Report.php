<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsentifArtikelQ1Report extends Model
{
    use HasFactory;

    protected $table = 'insentif_artikel_q1_reports';

    public const JENIS_ARTIKEL_OPTIONS = [
        'penulis_pertama' => 'Penulis Pertama',
        'kolaborasi_nasional' => 'Kolaborasi Nasional',
        'kolaborasi_internasional' => 'Kolaborasi Internasional',
        'artikel_mahasiswa' => 'Artikel Mahasiswa',
    ];

    public const SDGS_OPTIONS = [
        'No poverty',
        'Zero hunger',
        'Good health and well-being',
        'Quality education',
        'Gender equality',
        'Clean water and sanitation',
        'Affordable and clean energy',
        'Decent work and economic growth',
        'Industry, innovation and infrastructure',
        'Reduced inequalities',
        'Sustainable cities and communities',
        'Responsible consumption and production',
        'Climate action',
        'Life below water',
        'Life on land',
        'Peace, justice and strong institutions',
        'Partnership for the goals',
    ];

    public const SEBAGAI_LUARAN_OPTIONS = [
        'Penelitian Sumber Dana Alam',
        'Penelitian sumber dana Universitas (LPPM)',
        'Penelitian Mandiri',
        'Penelitian Kemendiktisaintek',
        'Penelitian BRIN',
        'Penelitian Lainnya',
    ];

    protected $fillable = [
        'insentif_artikel_q1_session_id',
        'user_id',
        'judul_artikel',
        'nama_jurnal',
        'jenis_artikel',
        'tanggal_terbit',
        'sdgs',
        'sebagai_luaran',
        'sebagai_luaran_lainnya',
        'sebagai_luaran_tahun',
        'url_artikel',
        'url_id_scopus',
        'surat_pernyataan_path',
        'status',
        'catatan_admin',
    ];

    protected $casts = [
        'sdgs' => 'array',
        'tanggal_terbit' => 'date',
        'sebagai_luaran_tahun' => 'integer',
    ];

    public function session()
    {
        return $this->belongsTo(InsentifArtikelQ1Session::class, 'insentif_artikel_q1_session_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getJenisArtikelLabelAttribute(): string
    {
        return self::JENIS_ARTIKEL_OPTIONS[$this->jenis_artikel] ?? $this->jenis_artikel;
    }

    public function getSebagaiLuaranDisplayAttribute(): string
    {
        if ($this->sebagai_luaran === 'Penelitian Lainnya' && !empty($this->sebagai_luaran_lainnya)) {
            return 'Penelitian Lainnya: ' . $this->sebagai_luaran_lainnya;
        }

        return $this->sebagai_luaran ?? '-';
    }
}
