<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Models;

use App\Modules\Modul2\Features\Revisions\Data\RevisionNotificationStatus;
use App\Modules\Modul2\Features\Revisions\Data\RevisionNotificationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengingat dan eskalasi revisi (F09.4). Tabel: revision_notifications (ERD Modul 2 v2.1). */
final class RevisionNotification extends Model
{
    protected $table = 'revision_notifications';

    protected $fillable = ['revision_id', 'type', 'recipient_id', 'status', 'sent_at'];

    protected function casts(): array
    {
        return [
            'revision_id' => 'integer',
            'type' => RevisionNotificationType::class,
            'recipient_id' => 'integer',
            'status' => RevisionNotificationStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(Revision::class, 'revision_id');
    }
}
