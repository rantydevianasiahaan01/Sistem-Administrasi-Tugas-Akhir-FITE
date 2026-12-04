<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Notifications\Services;

use App\Modules\Modul1\Features\Notifications\Models\Notification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;

/**
 * Kotak notifikasi milik pengguna (FR-M00-07 AC1–AC3): daftar, angka lonceng, tandai dibaca.
 * Dipakai bersama oleh API (NotificationController) dan halaman web (Livewire Index, Bell).
 */
final class NotificationInbox
{
    public const PER_PAGE = 20;

    /** @return LengthAwarePaginator<int, Notification> */
    public function paginate(int $userId, bool $unreadOnly = false, int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        return Notification::query()->ownedBy($userId)
            ->when($unreadOnly, fn ($q) => $q->unread())
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($perPage);
    }

    /** @return Collection<int, Notification> */
    public function latest(int $userId, int $limit = 5): Collection
    {
        return Notification::query()->ownedBy($userId)->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get();
    }

    public function unreadCount(int $userId): int
    {
        return Notification::query()->ownedBy($userId)->unread()->count();
    }

    /** Pemilik sudah diperiksa pemanggil (NotificationPolicy). Idempoten: waktu baca pertama dipertahankan. */
    public function markRead(Notification $notification): Notification
    {
        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return $notification;
    }

    /** @return int jumlah yang baru ditandai dibaca */
    public function markAllRead(int $userId): int
    {
        return Notification::query()->ownedBy($userId)->unread()->update(['read_at' => now(), 'updated_at' => now()]);
    }

    /** URL tujuan dari route_name + route_params; null bila rute belum ada (fitur tujuan belum dibuat). */
    public function targetUrl(Notification $notification): ?string
    {
        $name = $notification->data['route_name'] ?? null;
        if (! is_string($name) || $name === '' || ! Route::has($name)) {
            return null;
        }

        try {
            return route($name, (array) ($notification->data['route_params'] ?? []));
        } catch (UrlGenerationException) {
            return null;
        }
    }

    /** @return array<string, mixed> bentuk JSON (Route API §4.4) */
    public function present(Notification $n): array
    {
        return [
            'id' => $n->id,
            'type' => $n->type,
            'title' => (string) ($n->data['title'] ?? ''),
            'body' => (string) ($n->data['body'] ?? ''),
            'target_url' => $this->targetUrl($n),
            'group_id' => $n->data['group_id'] ?? null,
            'context' => $n->data['context'] ?? [],
            'is_read' => $n->read_at !== null,
            'read_at' => $n->read_at?->toIso8601String(),
            'created_at' => $n->created_at->toIso8601String(),
        ];
    }
}
