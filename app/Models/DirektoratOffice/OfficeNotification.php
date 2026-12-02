<?php

namespace App\Models\DirektoratOffice;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeNotification extends Model
{
    protected $table = 'office_notifications';

    protected $fillable = [
        'user_id',
        'letter_id',
        'type',
        'title',
        'message',
        'url',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function letter(): BelongsTo
    {
        return $this->belongsTo(OfficeLetter::class, 'letter_id');
    }
}
