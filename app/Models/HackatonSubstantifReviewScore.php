<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HackatonSubstantifReviewScore extends Model
{
    use HasFactory;

    protected $table = 'hackaton_substantif_review_scores';

    protected $guarded = ['id'];

    protected $casts = [
        'nilai' => 'integer',
    ];

    public function review()
    {
        return $this->belongsTo(HackatonSubstantifReview::class, 'hackaton_substantif_review_id');
    }

    public function item()
    {
        return $this->belongsTo(HackatonSubstantifItem::class, 'hackaton_substantif_item_id');
    }
}
