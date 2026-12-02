<?php

namespace App\Models\DirektoratOffice;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeLetterLog extends Model
{
    protected $table = 'office_letter_logs';

    protected $fillable = [
        'letter_id',
        'user_id',
        'action',
        'from_stage',
        'to_stage',
        'note',
    ];

    public function letter(): BelongsTo
    {
        return $this->belongsTo(OfficeLetter::class, 'letter_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function courierTitle(): string
    {
        return match ($this->action) {
            'created' => 'Permintaan surat diterima sistem',
            'submitted_review', 'submit_review' => 'Surat diteruskan ke tahap Review',
            'draft_updated' => 'Draf isi surat diperbarui oleh PIC',
            'request_revision' => 'Dikembalikan untuk revisi dokumen',
            'resubmit' => 'Hasil revisi diajukan ulang untuk review',
            'send_to_approval' => 'Lolos review · Menunggu approval Direktur',
            'approve' => 'Disetujui Direktur & nomor surat diterbitkan',
            'mark_printed' => 'Surat dicetak & disimpan ke Arsip Resmi',
            'stage_updated' => match ($this->to_stage) {
                'review' => 'Surat masuk tahap Review',
                'revisi' => 'Surat dikembalikan untuk Revisi',
                'approve' => 'Surat diajukan ke tahap Approval',
                'print' => 'Surat disetujui & siap cetak',
                default => 'Status surat diperbarui',
            },
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }
}
