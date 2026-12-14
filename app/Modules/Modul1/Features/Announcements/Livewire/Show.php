<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Livewire;

use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementAudience;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Halaman /pengumuman/{announcement} (FR-M00-13 AC4; Route API §4.6). Di luar target = 403;
 * draf atau kedaluwarsa milik akun lain = 404. Lampiran lewat tombol unduh/pratinjau Files.
 */
final class Show extends Component
{
    public int $announcementId;

    public function mount(int $announcementId, AnnouncementAudience $audience): void
    {
        $a = Announcement::query()->find($announcementId);
        abort_if($a === null, 404);
        $decision = $audience->decide(Auth::user(), $a);
        abort_if($decision === AnnouncementAudience::HIDDEN, 404);
        abort_if($decision === AnnouncementAudience::FORBIDDEN, 403, 'Pengumuman ini tidak ditujukan untuk prodi Anda.');
        $this->announcementId = $a->id;
    }

    public function render(AnnouncementPresenter $presenter): View
    {
        $a = Announcement::query()->findOrFail($this->announcementId);

        return view('modul1-announcements::livewire.show', [
            'a' => $presenter->present($a, Auth::user()),
            'publishedAt' => $a->published_at,
            'expiresAt' => $a->expires_at,
        ]);
    }
}
