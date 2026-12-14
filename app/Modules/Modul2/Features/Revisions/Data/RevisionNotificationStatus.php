<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Data;

/**
 * Status pengiriman notifikasi tenggat (ERD Modul 2 v2.1 revision_notifications.status).
 * Baris failed dicoba ulang pada pemeriksaan berikutnya.
 */
enum RevisionNotificationStatus: string
{
    case Sent = 'sent';
    case Failed = 'failed';
}
