<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Notifications\Livewire\Concerns;

use App\Modules\Modul1\Features\Notifications\Models\Notification;
use App\Modules\Modul1\Features\Notifications\Services\NotificationInbox;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/** Aksi bersama lonceng dan halaman /notifikasi: buka (tandai dibaca + ke tujuan), tandai semua dibaca. */
trait OpensNotifications
{
    public function open(string $id, NotificationInbox $inbox): void
    {
        $notification = Notification::query()->whereKey($id)->firstOrFail();
        Gate::authorize('update', $notification);

        $inbox->markRead($notification);
        $url = $inbox->targetUrl($notification);
        if ($url !== null) {
            $this->redirect($url, navigate: true);
        }
    }

    public function markAllRead(NotificationInbox $inbox): void
    {
        $inbox->markAllRead((int) Auth::id());
    }
}
