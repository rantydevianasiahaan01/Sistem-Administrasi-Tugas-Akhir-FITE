<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Titles\Models\Topic;
use App\Modules\Modul1\Features\Titles\Services\TopicService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** Dosen · Topik TA (FR-M03-01): usulkan, ubah (verifikasi ulang), tutup topik. */
final class LecturerTopics extends Component
{
    public ?int $editId = null;

    public string $title = '';

    public string $field = '';

    public string $description = '';

    public string $notice = '';

    /** Saringan status: semua | pending | verified | rejected | closed. */
    public string $filter = 'semua';

    public function baru(): void
    {
        $this->reset('editId', 'title', 'field', 'description');
        $this->resetErrorBag();
        $this->dispatch('buka-modal', 'topik');
    }

    public function ubah(int $id): void
    {
        $t = $this->mine($id);
        [$this->editId, $this->title, $this->field, $this->description] = [$t->id, $t->title, $t->field, $t->description];
        $this->resetErrorBag();
        $this->dispatch('buka-modal', 'topik');
    }

    public function simpan(TopicService $svc): void
    {
        try {
            $svc->save($this->user(), ['title' => $this->title, 'field' => $this->field, 'description' => $this->description],
                $this->editId ? $this->mine($this->editId) : null);
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        } catch (RuleViolationException $e) {
            $this->addError('title', $e->reasons[0]->message ?? $e->getMessage());

            return;
        }
        $this->notice = 'Topik disimpan dan menunggu verifikasi Koordinator TA.';
        $this->dispatch('tutup-modal', 'topik');
    }

    public function tutup(int $id, TopicService $svc): void
    {
        $svc->close($this->user(), $this->mine($id));
        $this->notice = 'Topik ditutup.';
    }

    public function render(TopicService $svc): View
    {
        abort_unless($this->user()->account_type === AccountType::Lecturer, 403);

        $semua = $svc->forLecturer($this->user()->id);
        if ($this->filter !== 'semua' && ! array_key_exists($this->filter, Topic::STATUS)) {
            $this->filter = 'semua';
        }

        return view('modul1-titles::livewire.lecturer-topics', [
            'semua' => $semua,
            'topics' => $this->filter === 'semua' ? $semua : collect($semua)->where('status', $this->filter)->values(),
        ]);
    }

    private function mine(int $id): Topic
    {
        return Topic::query()->where('lecturer_id', $this->user()->id)->findOrFail($id);
    }

    private function user(): User
    {
        /** @var User $u */
        $u = Auth::user();

        return $u;
    }
}
