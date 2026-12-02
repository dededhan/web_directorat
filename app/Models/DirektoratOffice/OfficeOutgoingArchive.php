<?php

namespace App\Models\DirektoratOffice;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeOutgoingArchive extends Model
{
    protected $table = 'office_outgoing_archives';

    protected $fillable = [
        'letter_id',
        'nomor_surat',
        'perihal',
        'keperluan_surat',
        'jenis_surat',
        'tanggal_surat',
        'tujuan_penerima',
        'pembuat_surat',
        'tanggal_persetujuan',
        'pdf_path',
        'archived_at',
    ];

    protected $casts = [
        'tanggal_surat' => 'date',
        'tanggal_persetujuan' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function letter(): BelongsTo
    {
        return $this->belongsTo(OfficeLetter::class, 'letter_id');
    }
}
