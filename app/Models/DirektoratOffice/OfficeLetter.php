<?php

namespace App\Models\DirektoratOffice;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficeLetter extends Model
{
    protected $table = 'office_letters';

    protected $fillable = [
        'kode_tracking',
        'nomor_surat',
        'jenis_surat',
        'keperluan_surat',
        'perihal',
        'tanggal_surat',
        'waktu_surat',
        'agenda',
        'tempat',
        'pihak_diundang',
        'unit',
        'tujuan_penerima',
        'ringkasan_isi',
        'isi_surat',
        'lampiran_path',
        'prioritas',
        'stage',
        'penandatangan',
        'tanggal_pengajuan',
        'tenggat_waktu',
        'approved_at',
        'printed_at',
        'requester_id',
        'pic_id',
        'reviewer_id',
        'reviewer_unit',
        'approver_id',
        'catatan_reviewer',
        'is_locked',
    ];

    protected $casts = [
        'tanggal_pengajuan' => 'date',
        'tanggal_surat' => 'date',
        'tenggat_waktu' => 'date',
        'approved_at' => 'datetime',
        'printed_at' => 'datetime',
        'is_locked' => 'boolean',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OfficeLetterLog::class, 'letter_id')->latest();
    }

    public function outgoingArchive()
    {
        return $this->hasOne(OfficeOutgoingArchive::class, 'letter_id');
    }

    public function isOverdue(): bool
    {
        if (! $this->tenggat_waktu || $this->stage === 'print') {
            return false;
        }

        return $this->tenggat_waktu->isPast() && ! $this->tenggat_waktu->isToday();
    }

    public function isDueSoon(): bool
    {
        if (! $this->tenggat_waktu || $this->stage === 'print' || $this->isOverdue()) {
            return false;
        }

        return $this->tenggat_waktu->diffInDays(now(), false) >= -2;
    }

    /**
     * Build Shopee/courier-style 5-step progress states for this letter.
     */
    public function courierSteps(): array
    {
        $logs = $this->relationLoaded('logs') ? $this->logs : $this->logs()->get();
        $stageRank = [
            'request' => 1,
            'review' => 2,
            'revisi' => 3,
            'approve' => 4,
            'print' => 5,
        ];
        $currentRank = $stageRank[$this->stage] ?? 1;

        $findStageTime = function (string $stage) use ($logs) {
            $match = $logs->firstWhere('to_stage', $stage);

            return $match?->created_at;
        };

        $hasRevisiLog = $logs->contains('to_stage', 'revisi') || $this->stage === 'revisi';

        $definitions = [
            'request' => [
                'label' => 'Pengajuan',
                'sublabel' => 'Permintaan masuk',
                'icon' => 'file-plus-2',
                'time' => $findStageTime('request') ?? $this->created_at,
            ],
            'review' => [
                'label' => 'Review',
                'sublabel' => 'Pemeriksaan naskah',
                'icon' => 'file-search',
                'time' => $findStageTime('review'),
            ],
            'revisi' => [
                'label' => 'Revisi',
                'sublabel' => 'Perbaikan dokumen',
                'icon' => 'file-edit',
                'time' => $findStageTime('revisi'),
            ],
            'approve' => [
                'label' => 'Approve',
                'sublabel' => 'Persetujuan Direktur',
                'icon' => 'file-check-2',
                'time' => $this->approved_at ?? $findStageTime('approve'),
            ],
            'print' => [
                'label' => 'Cetak & Arsip',
                'sublabel' => 'Dokumen resmi PDF',
                'icon' => 'printer',
                'time' => $this->printed_at ?? ($this->stage === 'print' ? $this->approved_at : null),
            ],
        ];

        $steps = [];
        foreach ($definitions as $key => $def) {
            $rank = $stageRank[$key];
            if ($key === 'revisi' && $this->stage !== 'revisi' && ! $hasRevisiLog && $currentRank > 3) {
                $state = 'skipped';
            } elseif ($this->stage === $key) {
                $state = $key === 'revisi' ? 'revisi' : 'current';
            } elseif ($currentRank > $rank) {
                $state = 'done';
            } else {
                $state = 'pending';
            }

            $steps[$key] = [
                'key' => $key,
                'step' => $rank,
                'label' => $def['label'],
                'sublabel' => $def['sublabel'],
                'icon' => $def['icon'],
                'time' => $def['time'],
                'state' => $state,
            ];
        }

        return $steps;
    }

    /**
     * Human-readable current courier status banner label.
     */
    public function courierStatusLabel(): string
    {
        return match ($this->stage) {
            'request' => 'Menunggu Diproses PIC',
            'review' => 'Sedang Di-review',
            'revisi' => 'Perlu Revisi Pemohon',
            'approve' => 'Menunggu Approval Direktur',
            'print' => $this->is_locked ? 'Selesai & Diarsipkan' : 'Disetujui · Siap Cetak',
            default => ucfirst($this->stage),
        };
    }
}
