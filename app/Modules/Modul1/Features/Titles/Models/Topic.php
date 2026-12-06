<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Topik yang ditawarkan dosen (topics, FR-M03-01). Tampil ke mahasiswa setelah diverifikasi Koordinator. */
final class Topic extends Model
{
    public const STATUS = ['pending' => ['warning', 'Menunggu verifikasi'], 'verified' => ['success', 'Terverifikasi'],
        'rejected' => ['danger', 'Ditolak'], 'closed' => ['neutral', 'Ditutup']];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['verified_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }
}
