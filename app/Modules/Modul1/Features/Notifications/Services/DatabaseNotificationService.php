<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Notifications\Services;

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Notifications\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Implementasi asli kontrak publik NotificationService (FR-M00-07; Spesifikasi Kontrak §3.7).
 *
 * - Penerima dihitung SAAT dipanggil (data yang dilihat transaksi pemanggil), baris notifikasi
 *   ditulis SETELAH commit (`DB::afterCommit`, R6/K3). Bila transaksi pemanggil dibatalkan,
 *   tidak ada notifikasi; tanpa transaksi, langsung ditulis.
 * - Hanya akun yang ada dan aktif yang menerima.
 * - `dedupeKey` sama untuk penerima yang sama tidak dicatat dua kali (kunci advisory per
 *   penerima + kunci, sama dengan perilaku Fake).
 * - Rute tujuan disimpan sebagai `route_name` + `route_params`; `target_url` dihitung saat dibaca
 *   (NotificationPresenter), jadi rute yang belum terdaftar tidak menggagalkan pengiriman.
 */
final class DatabaseNotificationService implements NotificationService
{
    public function __construct(private readonly GroupAccessGate $groups) {}

    public function notify(int $userId, NotificationData $data): void
    {
        $this->notifyMany([$userId], $data);
    }

    public function notifyMany(array $userIds, NotificationData $data): void
    {
        $recipients = array_values(array_unique(array_map('intval', $userIds)));
        if ($recipients === []) {
            return;
        }

        DB::afterCommit(fn () => $this->write($recipients, $data));
    }

    public function notifyGroup(int $groupId, array $roles, NotificationData $data): void
    {
        if ($roles === []) {
            return;
        }

        try {
            $summary = $this->groups->summary($groupId);
        } catch (ResourceNotFoundException) {
            Log::warning('modul1.notifications: kelompok tidak ditemukan', ['group_id' => $groupId, 'type' => $data->type]);

            return;
        }

        $wanted = array_map(static fn (GroupRole $r): string => $r->value, $roles);
        $candidates = [
            ...array_map(static fn ($m) => $m->studentId, $summary->members),
            ...array_map(static fn ($l) => $l->lecturerId, $summary->lecturers),
        ];
        if (in_array(GroupRole::Coordinator->value, $wanted, true)) {
            array_push($candidates, ...User::query()->where('account_type', AccountType::Coordinator)
                ->where('study_program_id', $summary->studyProgramId)->where('is_active', true)->pluck('id')->all());
        }
        if (in_array(GroupRole::Baaf->value, $wanted, true)) {
            array_push($candidates, ...User::query()->where('account_type', AccountType::Baaf)
                ->where('is_active', true)->pluck('id')->all());
        }

        // Peran ditentukan GroupAccessGate (mis. pembimbing baru berperan setelah publikasi).
        $recipients = array_filter(array_unique($candidates), function (int $userId) use ($groupId, $wanted): bool {
            $held = array_map(static fn (GroupRole $r): string => $r->value, $this->groups->rolesIn($groupId, $userId));

            return array_intersect($wanted, $held) !== [];
        });

        $this->notifyMany(array_values($recipients), $data);
    }

    /** @param list<int> $userIds */
    private function write(array $userIds, NotificationData $data): void
    {
        $active = User::query()->whereIn('id', $userIds)->where('is_active', true)->pluck('id')->all();
        if ($active === []) {
            return;
        }

        DB::transaction(function () use ($active, $data) {
            $now = now();
            $rows = [];
            foreach ($active as $userId) {
                if ($data->dedupeKey !== null && $this->alreadySent((int) $userId, $data->dedupeKey)) {
                    continue;
                }
                $rows[] = [
                    'id' => (string) Str::uuid(),
                    'type' => $data->type,
                    'notifiable_type' => User::class,
                    'notifiable_id' => $userId,
                    'data' => json_encode([
                        'type' => $data->type,
                        'title' => $data->title,
                        'body' => $data->body,
                        'route_name' => $data->routeName,
                        'route_params' => $data->routeParams,
                        'group_id' => $data->groupId,
                        'dedupe_key' => $data->dedupeKey,
                        'context' => $data->context,
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'read_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            // Batas parameter PostgreSQL (65.535): sisipkan per 500 baris (mis. pengumuman ke semua prodi).
            foreach (array_chunk($rows, 500) as $chunk) {
                Notification::query()->insert($chunk);
            }
        });
    }

    private function alreadySent(int $userId, string $dedupeKey): bool
    {
        DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ["modul1.notifications:$userId:$dedupeKey"]);

        return Notification::query()->ownedBy($userId)->where('data->dedupe_key', $dedupeKey)->exists();
    }
}
