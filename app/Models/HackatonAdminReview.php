<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HackatonAdminReview extends Model
{
    use HasFactory;

    protected $table = 'hackaton_admin_reviews';

    protected $guarded = ['id'];

    protected $casts = [
        'total_items'     => 'integer',
        'terpenuhi_count' => 'integer',
        'persentase'      => 'float',
        'wajib_total'     => 'integer',
        'wajib_terpenuhi' => 'integer',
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

    public function items()
    {
        return $this->hasMany(HackatonAdminReviewItem::class, 'hackaton_admin_review_id');
    }

    public function allWajibFulfilled(): bool
    {
        return $this->wajib_total === 0 || $this->wajib_terpenuhi >= $this->wajib_total;
    }
}
