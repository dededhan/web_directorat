<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HackatonSubmissionReviewer extends Model
{
    protected $table = 'hackaton_submission_reviewer';

    protected $guarded = ['id'];

    protected $casts = [
        'bebas_konflik'        => 'boolean',
        'konflik_responded_at' => 'datetime',
    ];

    public const TYPE_ADMINISTRATIF = 'administratif';
    public const TYPE_SUBSTANTIF = 'substantif';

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
        return $this->belongsTo(User::class, 'user_id');
    }

    public function hasConflict(): bool
    {
        return $this->bebas_konflik === false;
    }

    public function isConflictCleared(): bool
    {
        return $this->bebas_konflik === true;
    }
}
