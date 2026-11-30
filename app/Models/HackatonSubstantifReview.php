<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HackatonSubstantifReview extends Model
{
    use HasFactory;

    protected $table = 'hackaton_substantif_reviews';

    protected $guarded = ['id'];

    protected $casts = [
        'total_nilai'     => 'float',
        'rata_rata_skala_4' => 'float',
    ];

    public function submission()
    {
        return $this->belongsTo(HackatonSubmission::class, 'hackaton_submission_id');
    }

    public function tahap()
    {
        return $this->belongsTo(HackatonTahap::class, 'hackaton_tahap_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function scores()
    {
        return $this->hasMany(HackatonSubstantifReviewScore::class, 'hackaton_substantif_review_id');
    }

    public function notes()
    {
        return $this->hasMany(HackatonSubstantifReviewNote::class, 'hackaton_substantif_review_id');
    }
}
