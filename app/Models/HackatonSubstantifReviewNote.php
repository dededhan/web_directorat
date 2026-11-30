<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HackatonSubstantifReviewNote extends Model
{
    use HasFactory;

    protected $table = 'hackaton_substantif_review_notes';

    protected $guarded = ['id'];

    public function review()
    {
        return $this->belongsTo(HackatonSubstantifReview::class, 'hackaton_substantif_review_id');
    }

    public function kriteria()
    {
        return $this->belongsTo(HackatonSubstantifKriteria::class, 'hackaton_substantif_kriteria_id');
    }
}
