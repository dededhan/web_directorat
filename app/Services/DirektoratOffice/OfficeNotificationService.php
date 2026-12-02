<?php

namespace App\Services\DirektoratOffice;

use App\Models\DirektoratOffice\OfficeLetter;
use App\Models\DirektoratOffice\OfficeNotification;
use App\Models\User;

class OfficeNotificationService
{
    public function notifyUser(?int $userId, string $type, string $title, string $message, ?int $letterId = null, ?string $url = null): void
    {
        if (! $userId) {
            return;
        }

        OfficeNotification::create([
            'user_id' => $userId,
            'letter_id' => $letterId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'url' => $url,
        ]);
    }

    public function notifyLetterStageChange(OfficeLetter $letter, string $type, string $title, string $message): void
    {
        $recipientIds = collect([
            $letter->requester_id,
            $letter->pic_id,
            $letter->reviewer_id,
            $letter->approver_id,
        ])->filter()->unique();

        // Also notify admins/direktur if approval requested
        if ($type === 'approval_requested') {
            $direkturIds = User::whereIn('role', ['direktur', 'admin', 'admin_direktorat'])->pluck('id');
            $recipientIds = $recipientIds->merge($direkturIds)->unique();
        }

        $url = route('direktorat_office.surat.index', ['stage' => $letter->stage]);

        foreach ($recipientIds as $uid) {
            $this->notifyUser($uid, $type, $title, $message, $letter->id, $url);
        }
    }
}
