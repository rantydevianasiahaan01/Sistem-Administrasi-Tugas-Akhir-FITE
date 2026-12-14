<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Titles\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Models\User;
use App\Modules\Modul1\Features\Titles\Models\Topic;
use App\Modules\Modul1\Features\Titles\Services\TopicService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Koordinator · Verifikasi Topik Dosen (Figma K04, FR-M03-01 AC1–AC2). */
final class CoordinatorTopics extends Component
{
    #[Url]
    public string $status = 'pending';

    public ?int $tolakId = null;

    public string $alasan = '';

    public string $notice = '';

    public function verifikasi(int $id, TopicService $svc): void
    {
        $this->act(fn () => $svc->verify($this->user(), $this->topic($id)), 'Topik diverifikasi dan tampil ke mahasiswa.');
    }

    public function bukaTolak(int $id): void
    {
        [$this->tolakId, $this->alasan] = [$id, ''];
        $this->resetErrorBag();
        $this->dispatch('buka-modal', 'tolak-topik');
    }

    public function tolak(TopicService $svc): void
    {
        $this->act(fn () => $svc->reject($this->user(), $this->topic((int) $this->tolakId), $this->alasan), 'Topik ditolak.', 'tolak-topik');
    }

    public function tutup(int $id, TopicService $svc): void
    {
        $this->act(fn () => $svc->close($this->user(), $this->topic($id)), 'Topik ditutup.');
    }

    public function render(TopicService $svc): View
    {
        $u = $this->user();
        abort_unless($u->isCoordinator() && $u->study_program_id !== null, 403);
        $all = $svc->forProgram((int) $u->study_program_id);

        return view('modul1-titles::livewire.coordinator-topics', [
            'topics' => $this->status === '' ? $all : $all->where('status', $this->status)->values(),
            'counts' => $all->countBy('status')->all(),
        ]);
    }

    private function act(callable $fn, string $notice, ?string $modal = null): void
    {
        $this->resetErrorBag();
        try {
            $fn();
        } catch (ValidationException $e) {
            $this->addError('alasan', collect($e->errors())->flatten()->first());

            return;
        } catch (RuleViolationException $e) {
            $this->addError('aksi', $e->reasons[0]->message ?? $e->getMessage());

            return;
        }
        $this->notice = $notice;
        if ($modal) {
            $this->dispatch('tutup-modal', $modal);
        }
    }

    private function topic(int $id): Topic
    {
        return Topic::query()->where('study_program_id', $this->user()->study_program_id)->findOrFail($id);
    }

    private function user(): User
    {
        /** @var User $u */
        $u = Auth::user();

        return $u;
    }
}
