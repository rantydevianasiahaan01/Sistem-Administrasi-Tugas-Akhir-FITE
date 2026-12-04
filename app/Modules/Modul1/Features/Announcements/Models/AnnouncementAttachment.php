<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lampiran PDF pengumuman (FR-M00-08). Satu lampiran aktif per pengumuman; mengganti lampiran
 * menonaktifkan yang lama (`is_active = false`, `replaced_at`), barisnya tetap untuk jejak.
 * Berkasnya di tabel `files` (fitur Files); di sini hanya `file_id`.
 *
 * @property int $id
 * @property int $announcement_id
 * @property int $file_id
 * @property bool $is_active
 * @property CarbonImmutable $uploaded_at
 * @property CarbonImmutable|null $replaced_at
 */
final class AnnouncementAttachment extends Model
{
    protected $table = 'announcement_attachments';

    public $timestamps = false;

    protected $fillable = ['announcement_id', 'file_id', 'is_active', 'uploaded_at', 'replaced_at'];

    protected function casts(): array
    {
        return [
            'announcement_id' => 'integer',
            'file_id' => 'integer',
            'is_active' => 'boolean',
            'uploaded_at' => 'immutable_datetime',
            'replaced_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Announcement, $this> */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class, 'announcement_id');
    }
}
