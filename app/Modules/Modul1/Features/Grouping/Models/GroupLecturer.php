<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Models;

use App\Contracts\Modul1\Groups\GroupRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pembimbing dan penguji per kelompok (group_lecturers). Pembimbing ditulis Grouping/Titles
 * (M03-04), penguji ditulis Modul 2 lewat ExaminerAssignmentService (BR-33, R13).
 *
 * @property int $id
 * @property int $ta_group_id
 * @property int $lecturer_id
 * @property string $role supervisor_1 | supervisor_2 | examiner_1 | examiner_2
 * @property bool $is_active
 * @property CarbonImmutable $assigned_at
 */
final class GroupLecturer extends Model
{
    /** group_lecturers.role (skema) → GroupRole (kontrak), urut tampil. */
    public const ROLE_MAP = [
        'supervisor_1' => GroupRole::PrimarySupervisor,
        'supervisor_2' => GroupRole::SecondarySupervisor,
        'examiner_1' => GroupRole::Examiner1,
        'examiner_2' => GroupRole::Examiner2,
    ];

    protected $table = 'group_lecturers';

    protected $fillable = [
        'ta_group_id', 'lecturer_id', 'role', 'source_proposal_id', 'assigned_by', 'assigned_at',
        'is_active', 'revoked_at', 'quota_override_reason',
    ];

    protected function casts(): array
    {
        return [
            'ta_group_id' => 'integer',
            'lecturer_id' => 'integer',
            'is_active' => 'boolean',
            'assigned_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    public function groupRole(): GroupRole
    {
        return self::ROLE_MAP[$this->role];
    }

    /** @return BelongsTo<User, $this> */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }
}
