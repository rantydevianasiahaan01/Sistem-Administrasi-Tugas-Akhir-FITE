<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Notifications\Livewire;

use App\Modules\Modul1\Features\Notifications\Livewire\Concerns\OpensNotifications;
use App\Modules\Modul1\Features\Notifications\Services\NotificationInbox;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Halaman /notifikasi (FR-M00-07; Route API §4.6): semua notifikasi milik sendiri, filter belum dibaca. */
final class Index extends Component
{
    use OpensNotifications;
    use WithPagination;

    #[Url(as: 'belum-dibaca')]
    public bool $unreadOnly = false;

    public function updatedUnreadOnly(): void
    {
        $this->resetPage();
    }

    public function render(NotificationInbox $inbox): View
    {
        $userId = (int) Auth::id();

        return view('modul1-notifications::livewire.index', [
            'items' => $inbox->paginate($userId, $this->unreadOnly),
            'unread' => $inbox->unreadCount($userId),
        ]);
    }
}
