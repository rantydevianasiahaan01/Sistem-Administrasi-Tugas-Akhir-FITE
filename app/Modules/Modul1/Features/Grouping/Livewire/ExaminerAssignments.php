<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Grouping\Livewire;

use App\Contracts\Modul1\Common\NotAuthorizedException;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Examiners\ExaminerConflictException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Modules\Modul1\Features\Grouping\Services\ExaminerPlanningService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Koordinator TA · Penetapan Penguji (revisi 9 Des 2026; prototipe HTML v6 #/koor/penguji).
 * Filter Semua · Belum ditetapkan · Draf · Dipublikasikan; Tetapkan/Ubah lewat modal (Simpan draf / Publikasikan);
 * Publikasikan draf; Batalkan. Kelompok yang pembimbingnya belum dipublikasikan: "Belum dapat ditetapkan".
 */
final class ExaminerAssignments extends Component
{
    #[Url(as: 'status', except: 'semua')]
    public string $filter = 'semua';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public ?int $periodId = null;

    public ?int $editingId = null;

    public string $examiner1 = '';

    public string $examiner2 = '';

    public string $notice = '';

    public string $problem = '';

    public function mount(PeriodReader $periods): void
    {
        abort_unless(auth()->user()?->isCoordinator(), 403);
        $this->periodId = $periods->activePeriod((int) auth()->user()->study_program_id)?->id;
    }

    public function edit(int $groupId, ExaminerPlanningService $planning): void
    {
        $row = collect($this->overview($planning)['rows'])->firstWhere('id', $groupId);
        abort_if($row === null, 404);
        $this->editingId = $groupId;
        [$a, $b] = $row['draft_ids'] ?? $row['published_ids'] ?? ['', ''];
        $this->examiner1 = (string) $a;
        $this->examiner2 = (string) $b;
        $this->resetErrorBag();
        $this->dispatch('buka-modal', 'penguji');
    }

    public function saveDraft(ExaminerPlanningService $planning): void
    {
        $this->run(fn () => $planning->saveDraft((int) $this->editingId, (int) $this->examiner1, (int) $this->examiner2, auth()->user()),
            'Draf penguji disimpan. Belum terlihat oleh dosen dan mahasiswa sampai dipublikasikan.', true);
    }

    public function publish(ExaminerPlanningService $planning): void
    {
        $this->run(fn () => $planning->publish((int) $this->editingId, (int) $this->examiner1 ?: null, (int) $this->examiner2 ?: null, auth()->user()),
            'Penguji dipublikasikan. Kedua dosen penguji sudah diberi tahu.', true);
    }

    public function publishDraft(int $groupId, ExaminerPlanningService $planning): void
    {
        $this->run(fn () => $planning->publish($groupId, null, null, auth()->user()), 'Draf penguji dipublikasikan. Kedua dosen penguji sudah diberi tahu.');
    }

    public function cancel(int $groupId, ExaminerPlanningService $planning): void
    {
        $this->run(fn () => $planning->cancel($groupId, auth()->user()), 'Penetapan penguji dibatalkan.');
    }

    private function run(callable $aksi, string $berhasil, bool $tutupModal = false): void
    {
        $this->notice = '';
        $this->problem = '';
        try {
            $aksi();
            $this->notice = $berhasil;
            if ($tutupModal) {
                $this->dispatch('tutup-modal', 'penguji');
                $this->editingId = null;
            }
        } catch (ValidationException $e) {
            $pesan = collect($e->errors())->flatten()->first() ?? 'Data tidak valid.';
            if ($tutupModal) {
                $this->addError('examiner1', $pesan);
            } else {
                $this->problem = $pesan;
            }
        } catch (ExaminerConflictException|RuleViolationException $e) {
            if ($tutupModal) {
                $this->addError('examiner1', $e->getMessage());
            } else {
                $this->problem = $e->getMessage();
            }
        } catch (NotAuthorizedException) {
            abort(403);
        }
    }

    /** @return array{rows: list<array<string, mixed>>, blocked: list<array{id:int, name:string, title:?string}>} */
    private function overview(ExaminerPlanningService $planning): array
    {
        return $this->periodId === null ? ['rows' => [], 'blocked' => []]
            : $planning->overview((int) auth()->user()->study_program_id, $this->periodId);
    }

    public function render(ExaminerPlanningService $planning): View
    {
        $data = $this->overview($planning);
        $rows = collect($data['rows']);
        $counts = ['semua' => $rows->count()] + ['belum' => 0, 'draf' => 0, 'terbit' => 0];
        foreach ($rows as $r) {
            $counts[$r['status']]++;
        }
        $q = mb_strtolower(trim($this->search));
        $shown = $rows
            ->when($this->filter !== 'semua', fn ($c) => $c->where('status', $this->filter))
            ->when($q !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower(implode(' ', [
                $r['name'], $r['title'], ...$r['supervisors'], ...($r['published'] ?? []), ...($r['draft'] ?? []),
            ])), $q)))
            ->values();
        $editing = $this->editingId !== null ? $rows->firstWhere('id', $this->editingId) : null;

        return view('modul1-grouping::livewire.examiner-assignments', [
            'rows' => $shown, 'counts' => $counts, 'blocked' => $data['blocked'], 'editing' => $editing,
            'candidates' => auth()->user()->study_program_id ? $planning->candidateLabels((int) auth()->user()->study_program_id) : [],
        ]);
    }
}
