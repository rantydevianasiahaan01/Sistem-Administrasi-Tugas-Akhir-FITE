<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan perubahan kelompok (group_change_requests, FR-M03-09): ganti pembimbing atau anggota. */
final class GroupChangeRequest extends Model
{
    public const TYPES = ['supervisor_change' => 'Ganti pembimbing', 'member_change' => 'Perubahan anggota'];

    public const STATUS = ['pending' => ['warning', 'Menunggu Koordinator'], 'approved' => ['success', 'Disetujui'], 'rejected' => ['danger', 'Ditolak']];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['proposal' => 'array', 'decided_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'ta_group_id');
    }
}
