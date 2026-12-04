<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Models\User;
use App\Modules\Modul1\Features\Announcements\Models\AnnouncementAttachment;

/** Hak unduh lampiran pengumuman: siapa pun yang boleh melihat pengumumannya (tag modul1.file_access). */
final class AnnouncementFileAccess implements FileAccessResolver
{
    public function __construct(private readonly AnnouncementManager $manager) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $attachment = AnnouncementAttachment::query()->where('file_id', $fileId)->first(['announcement_id']);
        if ($attachment === null) {
            return null; // bukan lampiran pengumuman
        }
        $user = User::query()->find($userId);
        if ($user === null || ! $user->is_active) {
            return false;
        }

        return $this->manager->visibleTo($user, includeExpired: true)->whereKey($attachment->announcement_id)->exists();
    }
}
