<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Services;

use App\Models\User;
use App\Modules\Modul1\Contracts\Announcements\AnnouncementFeed;
use App\Modules\Modul1\Contracts\Announcements\AnnouncementSummary;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use Illuminate\Support\Str;

/** Kontrak internal AnnouncementFeed untuk Beranda (Dashboard). */
final class DatabaseAnnouncementFeed implements AnnouncementFeed
{
    public function __construct(
        private readonly AnnouncementAudience $audience,
        private readonly AnnouncementPresenter $presenter,
    ) {}

    public function latestFor(int $userId, int $limit = 5): array
    {
        $user = User::query()->find($userId);
        if ($user === null) {
            return [];
        }

        return $this->audience->visibleTo($user)->with('activeAttachment')->limit($limit)->get()
            ->map(function (Announcement $a) use ($user) {
                $attachment = $this->presenter->attachment($a, $user);

                return new AnnouncementSummary(
                    id: $a->id,
                    category: $a->category,
                    categoryLabel: $a->categoryLabel(),
                    title: $a->title,
                    excerpt: Str::limit($a->content, 240),
                    pinned: $a->is_pinned,
                    publishedAt: $a->published_at->toDateTimeImmutable(),
                    expiresAt: $a->expires_at->toDateTimeImmutable(),
                    attachmentFileId: $attachment['file_id'] ?? null,
                    attachmentName: $attachment['original_name'] ?? null,
                    attachmentSize: $attachment['size'] ?? null,
                    url: route('m1.announcements.show', $a->id),
                );
            })->values()->all();
    }
}
