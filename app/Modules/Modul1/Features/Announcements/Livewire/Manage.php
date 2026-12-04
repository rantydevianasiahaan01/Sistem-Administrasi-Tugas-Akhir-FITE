<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Announcements\Livewire;

use App\Models\User;
use App\Modules\Modul1\Features\Announcements\Models\Announcement;
use App\Modules\Modul1\Features\Announcements\Services\AnnouncementManager;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** Halaman Kelola Pengumuman (Figma K18/B12) untuk Koordinator TA dan BAAF (FR-M00-08, FR-M00-13). */
final class Manage extends Component
{
    use WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $category = '';

    public string $title = '';

    public string $content = '';

    public string $targetType = 'all';

    /** @var list<int|string> */
    public array $programIds = [];

    public string $expiresAt = '';

    public bool $pinned = false;

    /** @var TemporaryUploadedFile|null */
    public $attachment = null;

    public string $search = '';

    public ?string $notice = null;

    public ?string $problem = null;

    public function mount(): void
    {
        Gate::authorize('create', Announcement::class);
    }

    public function create(AnnouncementManager $manager): void
    {
        Gate::authorize('create', Announcement::class);
        $this->resetForm();
        $this->category = $manager->categoriesFor($this->user())[0]->value;
        $this->expiresAt = CarbonImmutable::today('Asia/Jakarta')->addDays(30)->toDateString();
        $this->showForm = true;
    }

    public function edit(int $id, AnnouncementManager $manager): void
    {
        $a = $this->owned($id);
        $this->resetForm();
        $this->editingId = $a->id;
        $this->category = $a->category->value;
        $this->title = $a->title;
        $this->content = $a->content;
        $this->targetType = $a->target_type;
        $this->programIds = $manager->programIdsOf($a);
        $this->expiresAt = $a->expires_at->toDateString();
        $this->pinned = $a->is_pinned;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(AnnouncementManager $manager): void
    {
        $this->notice = $this->problem = null;
        $this->validate([
            'category' => ['required', 'string'],
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'content' => ['required', 'string', 'min:10', 'max:5000'],
            'targetType' => ['required', 'in:all,program'],
            'programIds' => ['array', 'required_if:targetType,program'],
            'expiresAt' => ['required', 'date'],
            'attachment' => ['nullable', 'file', 'mimes:pdf', 'max:'.(AnnouncementManager::MAX_ATTACHMENT_MB * 1024)],
        ], [
            'programIds.required_if' => 'Pilih minimal satu prodi target.',
            'attachment.mimes' => 'Lampiran harus berupa PDF.',
            'attachment.max' => 'Ukuran lampiran maksimal 10 MB.',
        ], [
            'category' => 'kategori', 'title' => 'judul', 'content' => 'isi', 'expiresAt' => 'Exp. Date',
        ]);

        $data = [
            'category' => $this->category,
            'title' => $this->title,
            'content' => $this->content,
            'target_type' => $this->targetType,
            'program_ids' => array_map('intval', $this->programIds),
            'expires_at' => $this->expiresAt,
            'is_pinned' => $this->pinned,
        ];

        if ($this->editingId === null) {
            Gate::authorize('create', Announcement::class);
            $a = $manager->create($this->user(), $data, $this->attachment);
            $this->notice = "Pengumuman \"{$a->title}\" diterbitkan.";
        } else {
            $a = $manager->update($this->owned($this->editingId), $this->user(), $data, $this->attachment);
            $this->notice = "Pengumuman \"{$a->title}\" diperbarui.";
        }
        $this->resetForm();
    }

    public function togglePin(int $id, AnnouncementManager $manager): void
    {
        $a = $manager->togglePin($this->owned($id));
        $this->notice = $a->is_pinned ? "\"{$a->title}\" disematkan di atas." : "Sematan \"{$a->title}\" dilepas.";
    }

    public function delete(int $id, AnnouncementManager $manager): void
    {
        $a = $this->owned($id);
        $manager->delete($a);
        $this->notice = "Pengumuman \"{$a->title}\" dihapus.";
        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    public function render(AnnouncementManager $manager): View
    {
        $user = $this->user();
        $items = $manager->visibleTo($user, includeExpired: true)
            ->when($this->search !== '', fn ($q) => $q->where('title', 'ilike', '%'.$this->search.'%'))
            ->limit(100)->get();
        $ids = $items->pluck('id')->all();

        return view('modul1-announcements::livewire.manage', [
            'items' => $items,
            'programs' => $manager->programCodes($ids),
            'attachments' => $manager->activeAttachments($ids),
            'categories' => $manager->categoriesFor($user),
            'targetPrograms' => $manager->targetPrograms($user),
            'me' => $user,
            'today' => CarbonImmutable::today('Asia/Jakarta'),
        ]);
    }

    private function owned(int $id): Announcement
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
        $this->reset(['showForm', 'editingId', 'category', 'title', 'content', 'targetType', 'programIds', 'expiresAt', 'pinned', 'attachment']);
        $this->resetValidation();
    }
}
