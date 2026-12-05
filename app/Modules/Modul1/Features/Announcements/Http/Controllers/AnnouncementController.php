<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Http\Controllers;

use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementAudience;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementManager;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * /announcements (FR-M00-08, FR-M00-13; Route API v3 §4.4). Aturan bisnis di AnnouncementManager;
 * NotAuthorizedException = 403, ValidationException = 422.
 */
final class AnnouncementController
{
    public function __construct(
        private readonly AnnouncementManager $manager,
        private readonly AnnouncementAudience $audience,
        private readonly AnnouncementPresenter $presenter,
    ) {}

    /**
     * Default: pengumuman terbit, belum lewat Exp. Date, sesuai target prodi; disematkan di atas.
     * `scope=mine` (Koordinator/BAAF): semua pengumuman buatan sendiri termasuk draf dan kedaluwarsa.
     * Filter opsional `category`.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($request->query('scope') === 'mine') {
            $this->manager->ensureAuthor($user);
            $query = Announcement::query()->where('created_by', $user->id)->orderByDesc('updated_at')->orderByDesc('id');
        } else {
            $query = $this->audience->visibleTo($user);
        }
        if ($request->filled('category')) {
            $query->where('category', (string) $request->query('category'));
        }
        $page = $query->with(['targets', 'activeAttachment'])->paginate(20);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Announcement $a) => $this->presenter->present($a, $user))->values(),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(), 'total' => $page->total(),
            ],
        ]);
    }

    /** AC4: di luar target = 403; draf/kedaluwarsa milik akun lain = 404. */
    public function show(Request $request, Announcement $announcement): JsonResponse
    {
        $decision = $this->audience->decide($request->user(), $announcement);
        abort_if($decision === AnnouncementAudience::HIDDEN, 404, 'Pengumuman tidak ditemukan.');
        abort_if($decision === AnnouncementAudience::FORBIDDEN, 403, 'Pengumuman ini tidak ditujukan untuk prodi Anda.');

        return $this->json($announcement, $request);
    }

    /** Membuat draf. */
    public function store(Request $request): JsonResponse
    {
        $a = $this->manager->create($request->user(), $request->all());

        return $this->json($a, $request, 201);
    }

    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        return $this->json($this->manager->update($announcement, $request->user(), $request->all()), $request);
    }

    public function destroy(Request $request, Announcement $announcement): Response
    {
        $this->manager->delete($announcement, $request->user());

        return response()->noContent();
    }

    /** AC1–AC2. */
    public function publish(Request $request, Announcement $announcement): JsonResponse
    {
        return $this->json($this->manager->publish($announcement, $request->user()), $request);
    }

    /** AC3: body `pinned` (boolean). */
    public function pin(Request $request, Announcement $announcement): JsonResponse
    {
        $data = $request->validate(['pinned' => ['required', 'boolean']]);

        return $this->json($this->manager->pin($announcement, $request->user(), (bool) $data['pinned']), $request);
    }

    /** M00-08: multipart `file`, PDF ≤ 10 MB; menggantikan lampiran lama. */
    public function attach(Request $request, Announcement $announcement): JsonResponse
    {
        $request->validate(['file' => ['required', 'file']]);
        $this->manager->attach($announcement, $request->user(), $request->file('file'));

        return $this->json($announcement->unsetRelation('activeAttachment'), $request, 201);
    }

    public function detach(Request $request, Announcement $announcement, int $file): Response
    {
        abort_unless($this->manager->detach($announcement, $request->user(), $file), 404, 'Lampiran tidak ditemukan.');

        return response()->noContent();
    }

    private function json(Announcement $a, Request $request, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $this->presenter->present($a->refresh(), $request->user())], $status);
    }
}
