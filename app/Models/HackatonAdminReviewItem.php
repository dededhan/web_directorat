<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HackatonAdminReviewItem extends Model
{
    use HasFactory;

    protected $table = 'hackaton_admin_review_items';

    protected $guarded = ['id'];

    protected $casts = [
        'is_ada' => 'boolean',
    ];

    public function review()
    {
        return $this->belongsTo(HackatonAdminReview::class, 'hackaton_admin_review_id');
    }

    public function checklistItem()
    {
        return $this->belongsTo(HackatonAdminChecklistItem::class, 'hackaton_admin_checklist_item_id');
    }
}
