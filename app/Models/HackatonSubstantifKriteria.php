<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HackatonSubstantifKriteria extends Model
{
    use HasFactory;

    protected $table = 'hackaton_substantif_kriterias';

    protected $guarded = ['id'];

    protected $casts = [
        'bobot'  => 'float',
        'urutan' => 'integer',
    ];

    public function session()
    {
        return $this->belongsTo(HackatonSession::class, 'hackaton_session_id');
    }

    public function tahap()
    {
        return $this->belongsTo(HackatonTahap::class, 'hackaton_tahap_id');
    }

    public function items()
    {
        return $this->hasMany(HackatonSubstantifItem::class, 'hackaton_substantif_kriteria_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function reviewNotes()
    {
        return $this->hasMany(HackatonSubstantifReviewNote::class, 'hackaton_substantif_kriteria_id');
    }
}
