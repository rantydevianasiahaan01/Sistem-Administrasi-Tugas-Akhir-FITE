<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Livewire;

use App\Modules\Modul1\Features\Announcements\Data\AnnouncementCategory;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementManager;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/** Daftar pengumuman (Figma M12/D13) untuk Mahasiswa dan Dosen: tayang, sesuai prodi, disematkan di atas. */
final class Feed extends Component
{
    public string $search = '';

    public string $category = '';

    public function render(AnnouncementManager $manager): View
    {
        $items = $manager->visibleTo(Auth::user())
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w->where('title', 'ilike', '%'.$this->search.'%')->orWhere('content', 'ilike', '%'.$this->search.'%')))
            ->when($this->category !== '', fn ($q) => $q->where('category', $this->category))
            ->limit(100)->get();

        return view('modul1-announcements::livewire.feed', [
            'items' => $items,
            'attachments' => $manager->activeAttachments($items->pluck('id')->all()),
            'categories' => AnnouncementCategory::cases(),
        ]);
    }
}
