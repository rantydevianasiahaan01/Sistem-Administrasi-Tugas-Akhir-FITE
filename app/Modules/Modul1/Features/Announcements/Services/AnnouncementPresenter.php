<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Services;

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\User;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;

/** Bentuk JSON pengumuman (Route API §4.4), dipakai API, Livewire, dan AnnouncementFeed. */
final class AnnouncementPresenter
{
    public function __construct(private readonly FileAccessService $files) {}

    public static function status(Announcement $a): string
    {
        return match (true) {
            ! $a->isPublished() => 'draft',
            $a->isExpired() => 'expired',
            default => 'published',
        };
    }

    /** @return array<string, mixed> */
    public function present(Announcement $a, User $viewer): array
    {
        $a->loadMissing(['targets', 'activeAttachment']);
        $author = User::query()->whereKey($a->created_by)->first(['id', 'name']);

        return [
            'id' => $a->id,
            'category' => $a->category,
            'category_label' => $a->categoryLabel(),
            'title' => $a->title,
            'body' => $a->content,
            'target_type' => $a->target_type,
            'study_program_ids' => $a->programIds(),
            'is_pinned' => $a->is_pinned,
            'expires_at' => $a->expires_at->toDateString(),
            'published_place' => $a->published_place,
            'published_at' => $a->published_at?->toIso8601String(),
            'status' => self::status($a),
            'created_by' => $author?->only(['id', 'name']),
            'attachment' => $this->attachment($a, $viewer),
            'can_edit' => $a->created_by === $viewer->id && AnnouncementManager::canAuthor($viewer),
        ];
    }

    /** @return array<string, mixed>|null */
    public function attachment(Announcement $a, User $viewer): ?array
    {
        $attachment = $a->activeAttachment;
        if ($attachment === null) {
            return null;
        }
        try {
            $meta = $this->files->metadata($attachment->file_id, $viewer->id);
        } catch (ContractException) {
            return null;
        }

        return [
            'file_id' => $attachment->file_id,
            'original_name' => $meta->originalName,
            'size' => $meta->size,
            'uploaded_at' => $attachment->uploaded_at->toIso8601String(),
        ];
    }
}
