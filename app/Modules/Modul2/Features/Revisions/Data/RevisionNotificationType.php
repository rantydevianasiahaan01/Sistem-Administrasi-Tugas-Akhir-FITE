<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

/**
 * Jenis notifikasi tenggat revisi (ERD Modul 2 v2.1 revision_notifications.type).
 */
enum RevisionNotificationType: string
{
    case Reminder = 'reminder';
    case Escalation = 'escalation';

    public function label(): string
    {
        return match ($this) {
            self::Reminder => 'Pengingat tenggat',
            self::Escalation => 'Eskalasi keterlambatan',
        };
    }
}
