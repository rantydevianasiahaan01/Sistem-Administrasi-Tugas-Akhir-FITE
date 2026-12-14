<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Riwayat pemegang akun Koordinator TA (ERD v1.8.1 [D1]). Menjawab "dosen siapa yang
 * memutuskan" atas nama akun Koordinator pada tanggal tertentu (NFR-09).
 *
 * @property int $id
 * @property int $coordinator_user_id
 * @property int $lecturer_id
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $ended_at
 * @property int $assigned_by
 */
final class CoordinatorAccountHolder extends Model
{
    protected $table = 'coordinator_account_holders';

    protected $fillable = ['coordinator_user_id', 'lecturer_id', 'started_at', 'ended_at', 'assigned_by'];

    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_date',
            'ended_at' => 'immutable_date',
        ];
    }
}
