<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Notifications\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Notifikasi in-app (tabel `notifications`, bentuk bawaan Laravel; id `uuid`, Route API V7).
 * Model privat fitur Notifications: fitur lain dan Modul 2 hanya MENGIRIM lewat
 * kontrak NotificationService (R2).
 *
 * Isi kolom `data` (jsonb): type, title, body, route_name, route_params, group_id,
 * dedupe_key, context. Kolom `type` = jenis notifikasi dari pengirim (opaque, K6).
 *
 * @property string $id
 * @property string $type
 * @property string $notifiable_type
 * @property int $notifiable_id
 * @property array<string, mixed> $data
 * @property CarbonImmutable|null $read_at
 * @property CarbonImmutable $created_at
 */
final class Notification extends Model
{
    use HasUuids;

    protected $table = 'notifications';

    protected $fillable = ['id', 'type', 'notifiable_type', 'notifiable_id', 'data', 'read_at'];

    protected function casts(): array
    {
        return [
            'notifiable_id' => 'integer',
            'data' => 'array',
            'read_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @param Builder<self> $query */
    public function scopeOwnedBy(Builder $query, int $userId): void
    {
        $query->where('notifiable_type', User::class)->where('notifiable_id', $userId);
    }

    /** @param Builder<self> $query */
    public function scopeUnread(Builder $query): void
    {
        $query->whereNull('read_at');
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->notifiable_type === User::class && $this->notifiable_id === $userId;
    }
}
