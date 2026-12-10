<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InsentifArtikelQ1Session extends Model
{
    use HasFactory;

    protected $table = 'insentif_artikel_q1_sessions';

    protected $fillable = [
        'nama_sesi',
        'deskripsi',
        'periode_awal',
        'periode_akhir',
        'status',
    ];

    public function reports()
    {
        return $this->hasMany(InsentifArtikelQ1Report::class, 'insentif_artikel_q1_session_id');
    }

    public function getComputedStatusAttribute(): string
    {
        $now = Carbon::now();
        $periodeAkhir = Carbon::parse($this->periode_akhir)->endOfDay();

        if ($this->status === 'Tutup' || $now->gt($periodeAkhir)) {
            return 'Tutup';
        }

        return 'Buka';
    }
}
