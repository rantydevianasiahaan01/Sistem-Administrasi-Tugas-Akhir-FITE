<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Livewire;

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\Groups\GroupRole;
use App\Contracts\Modul1\Notifications\NotificationData;
use App\Contracts\Modul1\Notifications\NotificationService;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Models\Revision;
use App\Modules\Modul2\Features\Revisions\Services\RevisionApprovalService;
use App\Modules\Modul2\Features\Revisions\Services\RevisionDeadlineService;
use App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Temuan demo 22: tab Revisi di Ruang Ujian. Ketua Sidang (Pembimbing 1) menetapkan tenggat revisi langsung di sini;
 * seluruh dosen penilai melihat lembar feedback, respon mahasiswa, dan berkas revisi, lalu menyetujui atau
 * mengembalikan. Menggantikan halaman Persetujuan Revisi terpisah (aturan sama dengan F09.3).
 */
final class RevisionRoomPanel extends Component
{
    #[Locked]
    public int $revisionId;

    public string $tenggat = '';

    /** 'setujui' atau 'kembalikan' saat dialog keputusan terbuka. */
    public ?string $dialog = null;

    public string $catatan = '';

    public ?string $galat = null;

    public ?string $berhasil = null;

    public function mount(int $revisionId, RevisionWorkspace $workspace): void
    {
        $this->revisionId = $revisionId;
        $revision = $this->revision($workspace);
        $this->tenggat = $revision->due_date?->format('Y-m-d') ?? '';
    }

    public function simpanTenggat(RevisionWorkspace $workspace, RevisionDeadlineService $service, NotificationService $notifications): void
    {
        $lecturer = $this->lecturer();
        $revision = $this->revision($workspace);
        $this->galat = null;
        $this->berhasil = null;
        $this->resetValidation();

        $this->validate(
            ['tenggat' => ['required', 'date_format:Y-m-d']],
            ['tenggat.required' => 'Tanggal tenggat revisi wajib diisi.', 'tenggat.date_format' => 'Format tanggal tenggat tidak valid.'],
        );

        try {
            $result = $service->setDueDate(
                status: $revision->status,
                currentDueDate: $revision->due_date?->toDateTimeImmutable(),
                newDueDate: new DateTimeImmutable($this->tenggat, new DateTimeZone('Asia/Jakarta')),
                examDate: $workspace->examDate($revision)->toDateTimeImmutable(),
                actorId: $lecturer->id,
                actorRole: (string) $workspace->lecturerRole($revision, $lecturer->id),
                note: '',
            );
        } catch (ValidationException $e) {
            $this->addError('tenggat', $e->errors()['due_date'][0] ?? 'Tenggat tidak valid.');

            return;
        } catch (RuleViolationException $e) {
            $this->galat = $e->reasons[0]->message ?? $e->getMessage();

            return;
        }

        $workspace->saveDueDate($revision, $result);

        $tanggal = CarbonImmutable::instance($result->dueDate)->locale('id')->translatedFormat('j F Y');
        $notifications->notifyGroup($revision->ta_group_id, [GroupRole::Member], new NotificationData(
            type: 'revision_due_date_set',
            title: $result->isUpdate() ? 'Tenggat revisi diubah' : 'Tenggat revisi ditetapkan',
            body: "Tenggat revisi Anda: {$tanggal}.",
            routeName: 'm2.revisions.index',
            groupId: $revision->ta_group_id,
            dedupeKey: "revision-due-{$revision->id}-{$result->dueDate->format('Y-m-d')}",
        ));

        $this->berhasil = ($result->isUpdate() ? 'Tenggat revisi diubah: ' : 'Tenggat revisi ditetapkan: ')."{$tanggal}. Mahasiswa menerima notifikasi.";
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
        $this->resetValidation();
    }

    public function putuskan(RevisionWorkspace $workspace, RevisionApprovalService $service): void
    {
        $lecturer = $this->lecturer();
        $revision = $this->revision($workspace);
        $role = (string) $workspace->lecturerRole($revision, $lecturer->id);
        $decisions = $workspace->decisionsByRole($revision);
        $required = $workspace->requiredRoles($revision);
        $hasSubmission = $workspace->latestSubmission($revision) !== null;
        $this->galat = null;
        $this->berhasil = null;

        try {
            $result = match ($this->dialog) {
                'setujui' => $service->approve($revision->status, $hasSubmission, $role, $lecturer->id, $decisions, $this->catatan, $required),
                'kembalikan' => $service->requestChanges($revision->status, $hasSubmission, $role, $lecturer->id, $this->catatan, $decisions, $required),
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
        $this->dispatch('menu-lencana-segar');
    }

    public function render(RevisionWorkspace $workspace): View
    {
        $lecturer = $this->lecturer();
        $revision = $this->revision($workspace);
        $submissions = $workspace->submissions($revision);
        $kiriman = $submissions === [] ? null : $submissions[count($submissions) - 1];
        $examDate = $workspace->examDate($revision);

        $pilihan = null;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->tenggat) === 1) {
            $tanggal = CarbonImmutable::parse($this->tenggat, 'Asia/Jakarta')->startOfDay();
            $pilihan = [
                'label' => $tanggal->locale('id')->translatedFormat('l, j F Y'),
                'selisih' => (int) $examDate->startOfDay()->diffInDays($tanggal, false),
            ];
        }

        return view('modul2-revisions::livewire.revision-room-panel', [
            'revision' => $revision,
            'role' => $workspace->lecturerRole($revision, $lecturer->id),
            'lecturerId' => $lecturer->id,
            'lecturers' => $workspace->lecturers($revision),
            'kiriman' => $kiriman,
            'decisions' => $workspace->decisions($revision),
            'menunggu' => $workspace->awaitsDecisionOf($revision, $lecturer->id),
            'examDate' => $examDate,
            'pilihan' => $pilihan,
            'selesai' => $revision->status === RevisionStatus::Completed,
            'terlambat' => $revision->due_date !== null && $revision->status !== RevisionStatus::Completed
                && $revision->due_date->startOfDay()->lt(now('Asia/Jakarta')->startOfDay()),
            'pengingat' => $workspace->notifications($revision), // F09.4: pengingat & eskalasi tenggat
        ]);
    }

    private function lecturer(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->account_type === AccountType::Lecturer, 403);

        return $user;
    }

    /** Revisi ruang ini; 403 bila pengguna bukan dosen penilai kelompoknya. */
    private function revision(RevisionWorkspace $workspace): Revision
    {
        $revision = Revision::query()->find($this->revisionId) ?? abort(404);
        abort_unless($workspace->lecturerRole($revision, $this->lecturer()->id) !== null, 403, 'Anda bukan dosen penilai kelompok ini.');

        return $revision;
    }
}
