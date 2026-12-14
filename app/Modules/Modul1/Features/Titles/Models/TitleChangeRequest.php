<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan ganti judul (title_change_requests, FR-M03-08). Judul lama tetap tercatat sebagai riwayat. */
final class TitleChangeRequest extends Model
{
    public const STATUS = ['pending' => ['warning', 'Menunggu pembimbing'], 'approved' => ['success', 'Disetujui'], 'rejected' => ['danger', 'Ditolak']];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['decided_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
