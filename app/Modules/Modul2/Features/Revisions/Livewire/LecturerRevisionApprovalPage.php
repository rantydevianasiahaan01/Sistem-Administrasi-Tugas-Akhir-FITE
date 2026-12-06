<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use App\Modules\Modul2\Features\Revisions\Services\RevisionApprovalService;
use App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * F09.3: halaman dosen (penguji dan pembimbing) untuk menyetujui atau mengembalikan revisi mahasiswa.
 * Dosen hanya melihat revisi pada kelompok tempat ia memiliki lembar masukan terkirim.
 */
final class LecturerRevisionApprovalPage extends Component
{
    #[Url(as: 'tab', except: 'menunggu')]
    public string $tab = 'menunggu';

    #[Url(as: 'revisi', except: null)]
    public ?int $revisionId = null;

    /** 'setujui' atau 'kembalikan' saat dialog keputusan terbuka. */
    public ?string $dialog = null;

    public string $catatan = '';

    public ?string $galat = null;

    public ?string $berhasil = null;

    public function mount(RevisionWorkspace $workspace): void
    {
        $this->lecturer();

        if (! in_array($this->tab, ['menunggu', 'riwayat'], true)) {
            $this->tab = 'menunggu';
        }

        if ($this->revisionId !== null) {
            $this->revisionFor($workspace, $this->revisionId);
        }
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = in_array($tab, ['menunggu', 'riwayat'], true) ? $tab : 'menunggu';
        $this->tutupDetail();
    }

    public function bukaDetail(RevisionWorkspace $workspace, int $revisionId): void
    {
        $this->revisionFor($workspace, $revisionId);
        $this->revisionId = $revisionId;
        $this->tutupDialog();
        $this->berhasil = null;
    }

    public function tutupDetail(): void
    {
        $this->revisionId = null;
        $this->tutupDialog();
    }

    public function bukaDialog(string $jenis): void
    {
        if (in_array($jenis, ['setujui', 'kembalikan'], true)) {
            $this->dialog = $jenis;
            $this->catatan = '';
            $this->galat = null;
            $this->resetValidation();
        }
    }

    public function tutupDialog(): void
    {
        $this->dialog = null;
        $this->catatan = '';
        $this->galat = null;
        $this->resetValidation();
    }

    public function putuskan(RevisionWorkspace $workspace, RevisionApprovalService $service): void
    {
        $lecturer = $this->lecturer();
        $revision = $this->revisionFor($workspace, (int) $this->revisionId);
        $role = $workspace->lecturerRole($revision, $lecturer->id);
        $decisions = $workspace->decisionsByRole($revision);
        $required = $workspace->requiredRoles($revision);
        $this->galat = null;

        try {
            $result = match ($this->dialog) {
                'setujui' => $service->approve(
                    $revision->status, $workspace->latestSubmission($revision) !== null, (string) $role, $lecturer->id,
                    $decisions, $this->catatan, $required,
                ),
                'kembalikan' => $service->requestChanges(
                    $revision->status, $workspace->latestSubmission($revision) !== null, (string) $role, $lecturer->id,
                    $this->catatan, $decisions, $required,
                ),
                default => null,
            };
        } catch (ValidationException $e) {
            $this->addError('catatan', $e->errors()['note'][0] ?? 'Catatan wajib diisi.');

            return;
        } catch (RuleViolationException $e) {
            $this->galat = $e->reasons[0]->message ?? $e->getMessage();

            return;
        }

        if ($result === null) {
            return;
        }

        $workspace->saveDecision($revision, $result);

        $this->berhasil = match (true) {
            $result->isCompleted => 'Revisi disetujui. Seluruh dosen telah menyetujui, revisi dinyatakan selesai.',
            $result->requiresNewRound => 'Revisi dikembalikan. Mahasiswa dapat mengirim versi baru.',
            default => 'Persetujuan Anda tercatat. Menunggu dosen lain.',
        };
        $this->tutupDialog();
    }

    public function render(RevisionWorkspace $workspace): View
    {
        $lecturer = $this->lecturer();
        $gate = app(GroupAccessGate::class);

        $all = $workspace->forLecturer($lecturer->id);
        $rows = $all->map(function (Revision $revision) use ($workspace, $gate, $lecturer): array {
            $group = $gate->summary($revision->ta_group_id);

            return [
                'revision' => $revision,
                'group' => $group,
                'menunggu' => $workspace->awaitsDecisionOf($revision, $lecturer->id),
                'latest' => $workspace->latestSubmission($revision),
                'role' => $workspace->lecturerRole($revision, $lecturer->id),
            ];
        });

        $detail = null;
        if ($this->revisionId !== null) {
            $revision = $this->revisionFor($workspace, $this->revisionId);
            $detail = [
                'revision' => $revision,
                'group' => $gate->summary($revision->ta_group_id),
                'lecturers' => $workspace->lecturers($revision),
                'minutes' => $workspace->minutes($revision),
                'submissions' => $workspace->submissions($revision),
                'decisions' => $workspace->decisions($revision),
                'menunggu' => $workspace->awaitsDecisionOf($revision, $lecturer->id),
                'role' => $workspace->lecturerRole($revision, $lecturer->id),
            ];
        }

        return view('modul2-revisions::livewire.lecturer-revision-approval-page', [
            'menunggu' => $rows->where('menunggu', true)->values(),
            'riwayat' => $rows->where('menunggu', false)->values(),
            'detail' => $detail,
        ]);
    }

    private function lecturer(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->account_type === AccountType::Lecturer, 403);

        return $user;
    }

    /** Revisi yang boleh dilihat dosen ini; 403 bila ia bukan dosen penilai kelompok tersebut. */
    private function revisionFor(RevisionWorkspace $workspace, int $revisionId): Revision
    {
        $revision = Revision::query()->find($revisionId) ?? abort(404);
        abort_unless($workspace->lecturerRole($revision, $this->lecturer()->id) !== null, 403, 'Anda bukan dosen penilai kelompok ini.');

        return $revision;
    }
}
