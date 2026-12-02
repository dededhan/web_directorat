<?php

namespace App\Models\DirektoratOffice;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficeWeeklyPlan extends Model
{
    protected $table = 'office_weekly_plans';

    protected $fillable = [
        'minggu',
        'tahun',
        'periode',
        'subdirektorat',
        'program_kerja',
        'target_output',
        'target_nilai',
        'realisasi_nilai',
        'pic_id',
        'pic_name',
        'deadline',
        'prioritas',
        'status',
    ];

    protected $casts = [
        'deadline' => 'date',
        'target_nilai' => 'integer',
        'realisasi_nilai' => 'integer',
        'tahun' => 'integer',
    ];

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(OfficeWeeklyReport::class, 'weekly_plan_id');
    }

    public function getProgressPercentAttribute(): int
    {
        if ($this->target_nilai <= 0) {
            return 0;
        }

        return (int) min(100, round(($this->realisasi_nilai / $this->target_nilai) * 100));
    }
}
