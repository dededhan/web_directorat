<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HackatonSubstantifItem extends Model
{
    use HasFactory;

    protected $table = 'hackaton_substantif_items';

    protected $guarded = ['id'];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function kriteria()
    {
        return $this->belongsTo(HackatonSubstantifKriteria::class, 'hackaton_substantif_kriteria_id');
    }

    public function reviewScores()
    {
        return $this->hasMany(HackatonSubstantifReviewScore::class, 'hackaton_substantif_item_id');
    }
}
