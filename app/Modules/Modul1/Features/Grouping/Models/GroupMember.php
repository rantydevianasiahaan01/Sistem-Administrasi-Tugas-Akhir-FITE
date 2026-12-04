<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Anggota kelompok (group_members). Satu kelompok aktif per mahasiswa ditegakkan
 * partial unique index group_members_one_active_group_per_student (R10).
 * Anggota yang dikeluarkan tidak dihapus: is_active = false + left_at (riwayat).
 *
 * @property int $id
 * @property int $ta_group_id
 * @property int $student_id
 * @property int $ta_registration_id
 * @property bool $is_active
 * @property CarbonImmutable $joined_at
 * @property CarbonImmutable|null $left_at
 */
final class GroupMember extends Model
{
    public $timestamps = false;

    protected $table = 'group_members';

    protected $fillable = ['ta_group_id', 'student_id', 'ta_registration_id', 'is_active', 'joined_at', 'left_at'];

    protected function casts(): array
    {
        return [
            'ta_group_id' => 'integer',
            'student_id' => 'integer',
            'ta_registration_id' => 'integer',
            'is_active' => 'boolean',
            'joined_at' => 'immutable_datetime',
            'left_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
