<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Notifications\Http\Controllers;

use App\Modules\Modul1\Features\Notifications\Models\Notification;
use App\Modules\Modul1\Features\Notifications\Services\NotificationInbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** /notifications (FR-M00-07; Route API v3 §4.4). Semua akun, hanya milik sendiri. */
final class NotificationController
{
    public function __construct(private readonly NotificationInbox $inbox) {}

    /** Filter `unread=1`; terbaru di atas; 20 per halaman. */
    public function index(Request $request): JsonResponse
    {
        $page = $this->inbox->paginate((int) $request->user()->id, $request->boolean('unread'));

        return response()->json([
            'data' => $page->getCollection()->map(fn (Notification $n) => $this->inbox->present($n))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'unread_count' => $this->inbox->unreadCount((int) $request->user()->id),
            ],
        ]);
    }

    /** AC1: angka lonceng (klien memanggil ulang tiap 30 detik). */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['data' => ['unread_count' => $this->inbox->unreadCount((int) $request->user()->id)]]);
    }

    /** AC2–AC3: tandai dibaca; milik orang lain = 403. */
    public function read(Request $request, Notification $notification): JsonResponse
    {
        Gate::authorize('update', $notification);

        return response()->json(['data' => $this->inbox->present($this->inbox->markRead($notification))]);
    }

    /** AC2: tandai semua dibaca. */
    public function readAll(Request $request): JsonResponse
    {
        $updated = $this->inbox->markAllRead((int) $request->user()->id);

        return response()->json(['data' => ['updated' => $updated, 'unread_count' => 0]]);
    }
}
