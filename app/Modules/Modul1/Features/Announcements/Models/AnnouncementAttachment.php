<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Lampiran PDF pengumuman. Hanya satu yang aktif; lampiran baru menonaktifkan yang lama (replaced_at).
 *
 * @property int $id
 * @property int $announcement_id
 * @property int $file_id
 * @property bool $is_active
 */
final class AnnouncementAttachment extends Model
{
    protected $table = 'announcement_attachments';

    public $timestamps = false;

    protected $fillable = ['announcement_id', 'file_id', 'is_active', 'uploaded_at', 'replaced_at'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'uploaded_at' => 'immutable_datetime',
            'replaced_at' => 'immutable_datetime',
        ];
    }
}
