<?php

namespace App\Http\Controllers\DirektoratOffice;

use App\Http\Controllers\Controller;
use App\Models\DirektoratOffice\OfficeNotification;
use Illuminate\Http\RedirectResponse;

class NotificationController extends Controller
{
    public function markRead(OfficeNotification $notification): RedirectResponse
    {
        if (auth()->check() && $notification->user_id === auth()->id()) {
            $notification->update(['read_at' => now()]);
        }

        if ($notification->url) {
            return redirect($notification->url);
        }

        return back();
    }

    public function markAllRead(): RedirectResponse
    {
        if (auth()->check()) {
            OfficeNotification::where('user_id', auth()->id())
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        return back()->with('success', 'Semua notifikasi ditandai telah dibaca.');
    }
}
