<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Services;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\GateCheckItem;
use App\Modules\Modul2\Features\Submissions\Data\StageViewItem;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;

/**
 * Data Dashboard Mahasiswa (/ringkasan-asesmen). Status "langkah berikutnya" diambil dari gate dan pengajuan
 * yang sama dengan halaman Pengajuan Seminar/Sidang, sehingga keduanya tidak bisa berbeda.
 */
final class StudentDashboardService
{
    public function __construct(private readonly SubmissionService $submissions) {}

    /**
     * @return array{group: ?GroupSummary, period: ?string, stages: list<array{name: string, phase: string, status: string, tone: string}>, nextStep: ?array{state: string, title: string, body: string, action: string, missing: list<string>}}
     */
    public function forUser(User $user): array
    {
        $group = $this->submissions->resolveStudentGroup($user);
        $stages = $group === null ? [] : $this->submissions->stagesForGroup($group);

        if ($group === null || $stages === []) {
            return ['group' => $group, 'period' => null, 'stages' => [], 'nextStep' => null];
        }

        $nextStep = null;
        $rows = [];
        foreach ($stages as $stage) {
            [$status, $tone] = $stage->isCompleted() ? ['Selesai', 'success'] : ['Belum dibuka', 'muted'];

            if ($stage->isActive() && $stage->isBackedByContract) {
                $nextStep = $this->nextStep($group, $stage);
                [$status, $tone] = match ($nextStep['state']) {
                    'ready' => ['Siap diajukan', 'muted'],
                    'rejected' => ['Ditolak · Perlu Perbaikan', 'danger'],
                    'in_progress' => [$nextStep['title'], 'warning'],
                    'approved' => ['Disetujui · Siap Dijadwalkan', 'success'],
                    default => ['Belum memenuhi syarat', 'warning'],
                };
            }

            $rows[] = ['name' => $stage->name, 'phase' => $stage->phaseLabel, 'status' => $status, 'tone' => $tone];
        }

        return [
            'group' => $group,
            'period' => $this->submissions->periodForGroup($group)?->name,
            'stages' => $rows,
            'nextStep' => $nextStep,
        ];
    }

    /**
     * @return array{state: string, title: string, body: string, action: string, missing: list<string>}
     */
    private function nextStep(GroupSummary $group, StageViewItem $stage): array
    {
        $step = static fn (string $state, string $title, string $body, string $action, array $missing = []): array => compact('state', 'title', 'body', 'action', 'missing');
        $submission = $this->submissions->findSubmission($group->id, $stage->id);

        if ($submission?->status === SubmissionStatus::Approved) {
            return $step('approved', "Pengajuan {$stage->name} telah disetujui.", 'Menunggu penjadwalan oleh Koordinator TA dan BAAF.', 'Lihat Pengajuan');
        }

        if ($submission !== null && $submission->isActiveInProgress()) {
            return $step('in_progress', $submission->status->label(), "Pengajuan {$stage->name} sudah terkirim dan sedang diproses.", 'Lihat Status Pengajuan');
        }

        $gate = $this->submissions->evaluateGate($group->id, $stage->id);

        if (! $gate->passed) {
            $missing = array_values(array_map(
                static fn (GateCheckItem $item): string => $item->label.': '.$item->detail,
                array_filter($gate->items, static fn (GateCheckItem $item): bool => ! $item->passed),
            ));

            return $step(
                'blocked',
                "Belum memenuhi syarat {$stage->name}.",
                $gate->errorMessage ?? 'Lengkapi bagian berikut sebelum mengajukan.',
                'Periksa Syarat Maju',
                $missing,
            );
        }

        if ($submission?->status === SubmissionStatus::Rejected) {
            return $step('rejected', "Pengajuan {$stage->name} dikembalikan.", 'Catatan penolakan: '.$submission->rejectionNote, "Ajukan Ulang {$stage->name}");
        }

        [$examiner1, $examiner2] = $this->submissions->examinerPairForBanner($group);

        return $step(
            'ready',
            "Sudah memenuhi syarat {$stage->name}.",
            "Dosen penguji sudah ditetapkan Koordinator TA (Penguji 1: {$examiner1} · Penguji 2: {$examiner2}). Silakan ajukan {$stage->name}.",
            "Ajukan {$stage->name}",
        );
    }
}
