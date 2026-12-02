<?php

namespace App\Models\DirektoratOffice;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeWeeklyReport extends Model
{
    protected $table = 'office_weekly_reports';

    protected $fillable = [
        'weekly_plan_id',
        'minggu',
        'tahun',
        'tanggal_lapor',
        'subdirektorat',
        'kegiatan_terlaksana',
        'capaian_output',
        'kendala',
        'tindak_lanjut',
        'lampiran_path',
        'pelapor_id',
        'pelapor_name',
        'status_verifikasi',
        'catatan_verifikasi',
        'verified_by',
    ];

    protected $casts = [
        'tanggal_lapor' => 'date',
        'tahun' => 'integer',
    ];

    public function weeklyPlan(): BelongsTo
    {
        return $this->belongsTo(OfficeWeeklyPlan::class, 'weekly_plan_id');
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
