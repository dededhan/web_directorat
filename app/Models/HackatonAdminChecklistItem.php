<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HackatonAdminChecklistItem extends Model
{
    use HasFactory;

    protected $table = 'hackaton_admin_checklist_items';

    protected $guarded = ['id'];

    protected $casts = [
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

    public function reviewItems()
    {
        return $this->hasMany(HackatonAdminReviewItem::class, 'hackaton_admin_checklist_item_id');
    }

    public function isWajib(): bool
    {
        return $this->sifat === 'wajib';
    }
}
