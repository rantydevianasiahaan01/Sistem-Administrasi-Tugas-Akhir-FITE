<?php

declare(strict_types=1);

namespace App\Contracts\Modul1\Fakes;

use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;

/**
 * Mencatat notifikasi di memori (per instance), tanpa database.
 * dedupeKey yang sama untuk pengguna yang sama tidak dicatat dua kali.
 */
final class FakeNotificationService implements NotificationService
{
    /** @var list<array{userId: int, data: NotificationData}> */
    private array $sent = [];

    public function notify(int $userId, NotificationData $data): void
    {
        if ($data->dedupeKey !== null) {
            foreach ($this->sent as $s) {
                if ($s['userId'] === $userId && $s['data']->dedupeKey === $data->dedupeKey) {
                    return;
                }
            }
        }

        $this->sent[] = ['userId' => $userId, 'data' => $data];
    }

    public function notifyMany(array $userIds, NotificationData $data): void
    {
        foreach (array_unique($userIds) as $userId) {
            $this->notify($userId, $data);
        }
    }

    public function notifyGroup(int $groupId, array $roles, NotificationData $data): void
    {
        $candidates = [...array_keys(SampleData::USERS)];
        $wanted = array_map(static fn (GroupRole $r): string => $r->value, $roles);

        foreach ($candidates as $userId) {
            $userRoles = array_map(static fn (GroupRole $r): string => $r->value, SampleData::rolesIn($groupId, $userId));
            if (array_intersect($wanted, $userRoles) !== []) {
                $this->notify($userId, $data);
            }
        }
    }

    /** @return list<array{userId: int, data: NotificationData}> notifikasi yang tercatat (untuk tes) */
    public function sent(): array
    {
        return $this->sent;
    }

    /** @return list<NotificationData> */
    public function sentTo(int $userId): array
    {
        return array_values(array_map(
            static fn (array $s): NotificationData => $s['data'],
            array_filter($this->sent, static fn (array $s): bool => $s['userId'] === $userId),
        ));
    }
}
