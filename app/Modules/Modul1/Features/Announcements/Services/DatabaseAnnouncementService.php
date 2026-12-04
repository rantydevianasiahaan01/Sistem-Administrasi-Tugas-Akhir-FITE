<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Services;

use App\Contracts\Modul1\Announcements\AnnouncementDraft;
use App\Contracts\Modul1\Announcements\AnnouncementRef;
use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Implementasi asli kontrak publik AnnouncementService (Spesifikasi Kontrak §3.8): buat, lampirkan,
 * dan terbitkan sekaligus. Dipakai untuk SK Pembimbing (Grouping M03-07) dan SK Penguji / berita
 * acara Modul 2 (F07.5).
 *
 * - Pelaku: Koordinator atau BAAF aktif, selain itu NotAuthorizedException.
 * - `studyProgramIds` kosong = semua prodi; untuk Koordinator otomatis = prodinya sendiri.
 * - Lampiran PDF ≤ 10 MB; galat validasi di kolom `attachment`. Kolom lain memakai nama
 *   kolom API (`category`, `title`, `body`, `expires_at`, `target_type`).
 * - Satu transaksi: bila lampiran gagal, pengumuman tidak tersimpan. Notifikasi setelah commit.
 */
final class DatabaseAnnouncementService implements AnnouncementService
{
    public function __construct(private readonly AnnouncementManager $manager) {}

    public function publish(AnnouncementDraft $draft, ?UploadedFile $attachment, int $actorId): AnnouncementRef
    {
        $actor = User::query()->find($actorId) ?? throw NotAuthorizedException::for('menerbitkan pengumuman');
        $this->manager->ensureAuthor($actor);

        $programIds = $draft->studyProgramIds;
        if ($programIds === [] && $actor->isCoordinator()) {
            $programIds = [(int) $actor->study_program_id];
        }

        $announcement = DB::transaction(function () use ($draft, $attachment, $actor, $programIds) {
            $a = $this->manager->create($actor, [
                'category' => $draft->category,
                'title' => $draft->title,
                'body' => $draft->body,
                'target_type' => $programIds === [] ? 'all' : 'program',
                'study_program_ids' => $programIds,
                'expires_at' => $draft->expiresAt->format('Y-m-d'),
                'is_pinned' => $draft->pinned,
            ]);
            if ($attachment !== null) {
                $this->manager->attach($a, $actor, $attachment, 'attachment');
            }

            return $this->manager->publish($a, $actor);
        });

        return new AnnouncementRef($announcement->id, $announcement->title, $announcement->published_at->toDateTimeImmutable());
    }
}
