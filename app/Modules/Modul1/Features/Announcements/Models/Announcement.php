<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pengumuman (tabel announcements, ERD v1.8.1 + migrasi 09: published_at boleh NULL = draf).
 * Model privat fitur Announcements (R2); fitur lain membaca lewat AnnouncementFeed (internal)
 * dan Modul 2 menerbitkan lewat AnnouncementService (publik).
 *
 * @property int $id
 * @property string $category fite|baaf|coordinator|info
 * @property string $title
 * @property string $content
 * @property string $target_type all|program
 * @property bool $is_pinned
 * @property CarbonImmutable $expires_at
 * @property string $published_place
 * @property CarbonImmutable|null $published_at
 * @property int $created_by
 * @property CarbonImmutable|null $updated_at
 */
final class Announcement extends Model
{
    /** Urutan = urutan pilihan di formulir (revisi 9 Des 2026: Info, Mahasiswa, Dosen, FITE). */
    public const CATEGORIES = [
        'info' => 'Info',
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'fite' => 'FITE',
        'coordinator' => 'Koordinator TA',
        'baaf' => 'BAAF',
    ];

    /** Kategori yang hanya tampil bagi peran tertentu (selain pembuat & BAAF). */
    public const UNTUK_PERAN = [
        'mahasiswa' => ['student'],
        'dosen' => ['lecturer', 'coordinator'],
    ];

    protected $table = 'announcements';

    protected $fillable = [
        'category', 'title', 'content', 'target_type', 'is_pinned', 'expires_at',
        'published_place', 'published_at', 'created_by',
    ];

    protected $attributes = ['target_type' => 'all', 'is_pinned' => false];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'expires_at' => 'immutable_date',
            'published_at' => 'immutable_datetime',
            'created_by' => 'integer',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<AnnouncementTarget, $this> */
    public function targets(): HasMany
    {
        return $this->hasMany(AnnouncementTarget::class, 'announcement_id');
    }

    /** @return HasMany<AnnouncementAttachment, $this> */
    public function attachments(): HasMany
    {
        return $this->hasMany(AnnouncementAttachment::class, 'announcement_id');
    }

    /** @return HasOne<AnnouncementAttachment, $this> */
    public function activeAttachment(): HasOne
    {
        return $this->hasOne(AnnouncementAttachment::class, 'announcement_id')->where('is_active', true)->latestOfMany('uploaded_at');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    /** Lewat Exp. Date: berlaku sampai akhir tanggal `expires_at` (WIB). */
    public function isExpired(?CarbonImmutable $today = null): bool
    {
        $today ??= self::today();

        return $this->expires_at->lt($today);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    /** @return list<int> */
    public function programIds(): array
    {
        return $this->targets->pluck('study_program_id')->map(fn ($id) => (int) $id)->sort()->values()->all();
    }

    /** Tanggal hari ini menurut WIB (Exp. Date bertipe date). */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::todayString());
    }

    /** "Y-m-d" hari ini menurut WIB, untuk dibandingkan dengan kolom date `expires_at`. */
    public static function todayString(): string
    {
        return CarbonImmutable::now('Asia/Jakarta')->toDateString();
    }
}
