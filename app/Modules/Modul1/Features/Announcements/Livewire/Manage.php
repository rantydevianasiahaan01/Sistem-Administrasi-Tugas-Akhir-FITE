<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\User;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementManager;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementPresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Halaman /kelola/pengumuman (FR-M00-08, FR-M00-13; Route API §4.6). Koordinator TA dan BAAF
 * mengelola pengumuman buatannya: draf, ubah, terbitkan, sematkan, lampiran PDF, hapus.
 * Semua aksi lewat AnnouncementManager (aturan sama dengan API).
 */
final class Manage extends Component
{
    use WithFileUploads;
    use WithPagination;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $category = '';

    public string $title = '';

    public string $body = '';

    public string $targetType = 'all';

    /** @var list<int|string> */
    public array $programIds = [];

    public string $expiresAt = '';

    public string $publishedPlace = '';

    public bool $pinned = false;

    /** @var mixed Livewire TemporaryUploadedFile */
    public $attachment = null;

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(): void
    {
        Gate::authorize('manage', Announcement::class);
        $this->resetForm();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $a = $this->own($id);
        $this->resetForm();
        $this->editingId = $a->id;
        $this->category = $a->category;
        $this->title = $a->title;
        $this->body = $a->content;
        $this->targetType = $a->target_type;
        $this->programIds = $a->programIds();
        $this->expiresAt = $a->expires_at->toDateString();
        $this->publishedPlace = $a->published_place;
        $this->pinned = $a->is_pinned;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    /** Simpan sebagai draf (baru) atau simpan perubahan; lampiran ikut diunggah bila dipilih. */
    public function save(AnnouncementManager $manager, bool $publish = false): void
    {
        $this->notice = $this->problem = null;
        $user = $this->user();
        $input = [
            'category' => $this->category, 'title' => $this->title, 'body' => $this->body,
            'target_type' => $user->isCoordinator() ? 'program' : $this->targetType,
            'study_program_ids' => $user->isCoordinator() ? [$user->study_program_id] : array_map('intval', $this->programIds),
            'expires_at' => $this->expiresAt, 'published_place' => $this->publishedPlace, 'is_pinned' => $this->pinned,
        ];

        try {
            // Satu transaksi: bila lampiran atau penerbitan gagal, draf tidak tersimpan setengah jadi.
            $a = DB::transaction(function () use ($manager, $user, $input, $publish) {
                $a = $this->editingId === null
                    ? $manager->create($user, $input)
                    : $manager->update($this->own($this->editingId), $user, $input);
                if ($this->attachment !== null) {
                    $manager->attach($a, $user, $this->attachment, 'attachment');
                }

                return $publish ? $manager->publish($a, $user) : $a;
            });
        } catch (ValidationException $e) {
            $this->setErrorBag($this->mapErrors($e->errors()));

            return;
        } catch (NotAuthorizedException $e) {
            $this->problem = $e->getMessage();

            return;
        }

        $this->notice = $publish ? "Pengumuman \"{$a->title}\" diterbitkan." : 'Pengumuman "'.($a->title ?: 'tanpa judul').'" disimpan.';
        $this->resetForm();
    }

    public function saveAndPublish(AnnouncementManager $manager): void
    {
        $this->save($manager, true);
    }

    public function publish(int $id, AnnouncementManager $manager): void
    {
        $this->run(fn () => $manager->publish($this->own($id), $this->user()), 'Pengumuman diterbitkan.');
    }

    public function togglePin(int $id, AnnouncementManager $manager): void
    {
        $a = $this->own($id);
        $this->run(fn () => $manager->pin($a, $this->user(), ! $a->is_pinned), $a->is_pinned ? 'Sematan dilepas.' : 'Pengumuman disematkan.');
    }

    public function removeAttachment(int $id, int $fileId, AnnouncementManager $manager): void
    {
        $this->run(fn () => $manager->detach($this->own($id), $this->user(), $fileId), 'Lampiran dihapus.');
    }

    public function delete(int $id, AnnouncementManager $manager): void
    {
        $this->run(fn () => $manager->delete($this->own($id), $this->user()), 'Pengumuman dihapus.');
    }

    public function render(PeriodReader $periods, AnnouncementPresenter $presenter): View
    {
        $user = $this->user();
        $items = Announcement::query()->where('created_by', $user->id)
            ->with(['targets', 'activeAttachment'])->orderByDesc('updated_at')->orderByDesc('id')->paginate(10);

        return view('modul1-announcements::livewire.manage', [
            'items' => $items,
            'rows' => $items->getCollection()->map(fn (Announcement $a) => $presenter->present($a, $user))->all(),
            'categories' => array_intersect_key(Announcement::CATEGORIES, array_flip(AnnouncementManager::categoriesFor($user))),
            'programs' => $periods->studyPrograms(),
            'isCoordinator' => $user->isCoordinator(),
            'today' => Announcement::todayString(),
        ]);
    }

    private function run(callable $action, string $notice): void
    {
        $this->notice = $this->problem = null;
        try {
            $action();
            $this->notice = $notice;
        } catch (ValidationException $e) {
            $this->problem = collect($e->errors())->flatten()->implode(' ');
        } catch (NotAuthorizedException $e) {
            $this->problem = $e->getMessage();
        }
    }

    private function own(int $id): Announcement
    {
        $a = Announcement::query()->findOrFail($id);
        Gate::authorize('update', $a);

        return $a;
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'title', 'body', 'programIds', 'publishedPlace', 'pinned', 'attachment']);
        $this->resetErrorBag();
        $user = $this->user();
        $this->category = AnnouncementManager::categoriesFor($user)[0];
        $this->targetType = $user->isCoordinator() ? 'program' : 'all';
        $this->expiresAt = now('Asia/Jakarta')->addDays(14)->toDateString();
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @return array<string, list<string>>
     */
    private function mapErrors(array $errors): array
    {
        $map = [
            'target_type' => 'targetType', 'study_program_ids' => 'programIds', 'expires_at' => 'expiresAt',
            'published_place' => 'publishedPlace', 'is_pinned' => 'pinned', 'file' => 'attachment',
        ];
        $out = [];
        foreach ($errors as $key => $messages) {
            $base = explode('.', $key)[0];
            $out[$map[$base] ?? $base] = $messages;
        }

        return $out;
    }
}
