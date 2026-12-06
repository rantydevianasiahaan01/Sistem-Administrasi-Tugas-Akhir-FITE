<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Batch impor Excel oleh BAAF (UC-M00-12). Model privat fitur UserManagement.
 *
 * @property int $id
 * @property int $imported_by
 * @property string $file_name
 * @property int $total_rows
 * @property int $success_count
 * @property int $failed_count
 * @property array<int, array{row:int, reasons:list<string>}>|null $failed_rows
 * @property string $status queued|done|failed
 * @property CarbonImmutable|null $credentials_downloaded_at
 * @property CarbonImmutable|null $credentials_purged_at
 */
final class UserImport extends Model
{
    protected $table = 'user_imports';

    protected $fillable = [
        'imported_by', 'file_name', 'total_rows', 'success_count', 'failed_count',
        'failed_rows', 'status', 'credentials_downloaded_at', 'credentials_purged_at',
    ];

    protected function casts(): array
    {
        return [
            'failed_rows' => 'array',
            'credentials_downloaded_at' => 'immutable_datetime',
            'credentials_purged_at' => 'immutable_datetime',
        ];
    }
}
