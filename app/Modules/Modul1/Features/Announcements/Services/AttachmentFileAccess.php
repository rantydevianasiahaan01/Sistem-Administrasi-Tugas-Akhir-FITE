<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Services;

use App\Contracts\Modul1\Files\FileAccessResolver;
use App\Contracts\Modul1\Files\FileAction;
use App\Models\User;
use App\Modules\Modul1\Features\Announcements\Models\AnnouncementAttachment;

/**
 * Hak lihat/unduh lampiran pengumuman (announcement_attachments.file_id), didaftarkan lewat tag
 * modul1.file_access. Lampiran aktif mengikuti hak lihat pengumumannya (AnnouncementAudience);
 * lampiran yang sudah diganti hanya untuk pembuat.
 */
final class AttachmentFileAccess implements FileAccessResolver
{
    public function __construct(private readonly AnnouncementAudience $audience) {}

    public function resolve(int $fileId, int $userId, FileAction $action): ?bool
    {
        $attachments = AnnouncementAttachment::query()->where('file_id', $fileId)->with('announcement')->get();
        if ($attachments->isEmpty()) {
            return null; // bukan lampiran pengumuman
        }

        $user = User::query()->find($userId);
        if ($user === null) {
            return false;
        }

        foreach ($attachments as $attachment) {
            $a = $attachment->announcement;
            if ($a === null) {
                continue;
            }
            if ($a->created_by === $userId) {
                return true;
            }
            if ($attachment->is_active && $this->audience->canView($user, $a)) {
                return true;
            }
        }

        return false;
    }
}
