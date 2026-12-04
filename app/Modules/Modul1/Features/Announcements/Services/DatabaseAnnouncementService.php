<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Services;

use App\Contracts\Modul1\Announcements\AnnouncementDraft;
use App\Contracts\Modul1\Announcements\AnnouncementRef;
use App\Contracts\Modul1\Announcements\AnnouncementService;
use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;

/** Kontrak publik AnnouncementService (dipakai Modul 2, mis. SK Penguji berlampiran PDF). */
final class DatabaseAnnouncementService implements AnnouncementService
{
    public function __construct(private readonly AnnouncementManager $manager) {}

    public function publish(AnnouncementDraft $draft, ?UploadedFile $attachment, int $actorId): AnnouncementRef
    {
        $actor = User::query()->find($actorId);
        if ($actor === null || ! $actor->is_active || $this->manager->categoriesFor($actor) === []) {
            throw NotAuthorizedException::for('menerbitkan pengumuman');
        }

        $announcement = $this->manager->create($actor, [
            'category' => $draft->category,
            'title' => $draft->title,
            'content' => $draft->body,
            'target_type' => $draft->studyProgramIds === [] ? 'all' : 'program',
            'program_ids' => $draft->studyProgramIds,
            'expires_at' => $draft->expiresAt->format('Y-m-d'),
            'is_pinned' => $draft->pinned,
        ], $attachment);

        return new AnnouncementRef($announcement->id, $announcement->title, new DateTimeImmutable($announcement->published_at->toIso8601String()));
    }
}
