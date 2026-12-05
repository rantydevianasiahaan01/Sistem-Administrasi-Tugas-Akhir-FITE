<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

use DateTimeImmutable;

/**
 * Catatan hasil pengiriman notifikasi tenggat atau eskalasi (baris revision_notifications, F09.4).
 */
final readonly class RevisionNotificationRecord
{
    public function __construct(
        public RevisionNotificationType $type,
        public int $recipientId,
        public RevisionNotificationStatus $status,
        public DateTimeImmutable $sentAt,
    ) {}

    public function isSent(): bool
    {
        return $this->status === RevisionNotificationStatus::Sent;
    }
}
