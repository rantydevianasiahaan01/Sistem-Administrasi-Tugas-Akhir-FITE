<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Models;

use App\Modules\Modul1\Features\Announcements\Data\AnnouncementCategory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengumuman (FR-M00-08, FR-M00-13). Target prodi di tabel pivot announcement_study_program
 * (diisi lewat AnnouncementManager, bukan relasi ke model fitur lain).
 *
 * @property int $id
 * @property AnnouncementCategory $category
 * @property string $title
 * @property string $content
 * @property string $target_type all|program
 * @property bool $is_pinned
 * @property CarbonImmutable $expires_at
 * @property string $published_place label pembuat, mis. "BAAF FITE", "Koordinator TA S1IF"
 * @property CarbonImmutable $published_at
 * @property int $created_by
 */
final class Announcement extends Model
{
    protected $table = 'announcements';

    protected $fillable = [
        'category', 'title', 'content', 'target_type', 'is_pinned', 'expires_at',
        'published_place', 'published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'category' => AnnouncementCategory::class,
            'is_pinned' => 'boolean',
            'expires_at' => 'immutable_date',
            'published_at' => 'immutable_datetime',
            'created_by' => 'integer',
        ];
    }

    /** @return HasMany<AnnouncementAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(AnnouncementAttachment::class);
    }

    public function isExpired(?CarbonImmutable $today = null): bool
    {
        $today ??= CarbonImmutable::today('Asia/Jakarta');

        return $this->expires_at->lt($today);
    }
}
