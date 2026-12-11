<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kelompok TA (ta_groups, ERD v1.8.1). Model privat fitur Grouping: fitur lain dan Modul 2
 * membaca kelompok lewat GroupAccessGate (GroupSummary), bukan model ini (R2).
 *
 * @property int $id
 * @property int $study_program_id
 * @property int $academic_period_id
 * @property string $name
 * @property int $sequence_number
 * @property string $official_code
 * @property string|null $current_title
 * @property string $room_stage
 * @property int $config_version
 * @property array<string, mixed> $config_snapshot
 * @property bool $is_published
 * @property CarbonImmutable|null $published_at publikasi PEMBIMBING (langkah 7)
 * @property CarbonImmutable|null $group_published_at publikasi KELOMPOK ke anggota (langkah 4); NULL = draf
 * @property int $created_by
 */
final class Group extends Model
{
    protected $table = 'ta_groups';

    protected $fillable = [
        'study_program_id', 'academic_period_id', 'name', 'sequence_number', 'official_code',
        'current_title', 'room_stage', 'config_version', 'config_snapshot', 'created_by', 'group_published_at',
    ];

    protected $attributes = ['room_stage' => 'a', 'is_published' => false];

    protected function casts(): array
    {
        return [
            'study_program_id' => 'integer',
            'academic_period_id' => 'integer',
            'sequence_number' => 'integer',
            'config_version' => 'integer',
            'config_snapshot' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'immutable_datetime',
            'group_published_at' => 'immutable_datetime',
            'created_by' => 'integer',
        ];
    }

    /** Kelompok belum dipublikasikan Koordinator TA: belum terlihat oleh anggotanya (12 Des 2026). */
    public function isDraft(): bool
    {
        return $this->group_published_at === null;
    }

    /** @return HasMany<GroupMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class, 'ta_group_id');
    }

    /** @return HasMany<GroupMember, $this> */
    public function activeMembers(): HasMany
    {
        return $this->members()->where('is_active', true)->orderBy('id');
    }

    /** @return HasMany<GroupLecturer, $this> */
    public function lecturers(): HasMany
    {
        return $this->hasMany(GroupLecturer::class, 'ta_group_id');
    }

    /** @return HasMany<GroupLecturer, $this> */
    public function activeLecturers(): HasMany
    {
        return $this->lecturers()->where('is_active', true);
    }

    public function parameter(string $key, mixed $default = null): mixed
    {
        return data_get($this->config_snapshot, "parameters.$key", $default);
    }
}
