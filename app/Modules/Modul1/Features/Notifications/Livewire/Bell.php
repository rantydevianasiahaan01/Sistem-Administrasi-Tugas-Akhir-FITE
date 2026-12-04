<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Notifications\Livewire;

use App\Modules\Modul1\Features\Notifications\Livewire\Concerns\OpensNotifications;
use App\Modules\Modul1\Features\Notifications\Services\NotificationInbox;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Lonceng di header global (FR-M00-07 AC1): angka belum dibaca + 5 notifikasi terbaru,
 * diperbarui tiap 30 detik (`wire:poll.30s`). Dipasang di x-modul1.app-header.
 */
final class Bell extends Component
{
    use OpensNotifications;

    public function render(NotificationInbox $inbox): View
    {
        $userId = (int) Auth::id();

        return view('modul1-notifications::livewire.bell', [
            'unread' => $inbox->unreadCount($userId),
            'items' => $inbox->latest($userId),
        ]);
    }
}
