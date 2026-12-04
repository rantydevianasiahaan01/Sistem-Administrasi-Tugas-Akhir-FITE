<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Services;

use App\Models\User;
use App\Modules\Modul1\Contracts\Announcements\AnnouncementFeed;
use App\Shared\Support\TanggalWib;

/** Pengumuman untuk Beranda (kontrak internal → Dashboard). */
final class DatabaseAnnouncementFeed implements AnnouncementFeed
{
    public function __construct(private readonly AnnouncementManager $manager) {}

    public function latestFor(int $userId, int $limit = 5): array
    {
        $user = User::query()->find($userId);
        if ($user === null) {
            return [];
        }
        $items = $this->manager->visibleTo($user)->limit($limit)->get();
        $attachments = $this->manager->activeAttachments($items->pluck('id')->all());

        return $items->map(fn ($a) => [
            'id' => $a->id,
            'kategori' => $a->category->label(),
            'disematkan' => $a->is_pinned,
            'tanggal' => TanggalWib::tanggal($a->published_at),
            'judul' => $a->title,
            'isi' => $a->content,
            'lampiran' => isset($attachments[$a->id]) ? ['nama' => $attachments[$a->id]['nama'], 'ukuran' => $attachments[$a->id]['ukuran']] : null,
        ])->values()->all();
    }
}
