<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Livewire;

use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementAudience;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Halaman /pengumuman (FR-M00-13): pengumuman terbit untuk akun ini, disematkan di atas, filter kategori. */
final class Index extends Component
{
    use WithPagination;

    #[Url(as: 'kategori')]
    public string $category = '';

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function render(AnnouncementAudience $audience, AnnouncementPresenter $presenter): View
    {
        $user = Auth::user();
        $items = $audience->visibleTo($user)
            ->when(array_key_exists($this->category, Announcement::CATEGORIES), fn ($q) => $q->where('category', $this->category))
            ->with(['targets', 'activeAttachment'])->paginate(10);

        return view('modul1-announcements::livewire.index', [
            'items' => $items,
            'rows' => $items->getCollection()->map(fn (Announcement $a) => $presenter->present($a, $user))->all(),
            'categories' => Announcement::CATEGORIES,
            'canManage' => $user->can('manage', Announcement::class),
        ]);
    }
}
