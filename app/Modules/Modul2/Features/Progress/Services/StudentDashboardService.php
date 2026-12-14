<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Progress\Services;

use App\Contracts\Modul1\Groups\GroupSummary;
use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Models\User;
use App\Modules\Modul2\Features\Submissions\Data\GateCheckItem;
use App\Modules\Modul2\Features\Submissions\Data\StageViewItem;
use App\Modules\Modul2\Features\Submissions\Data\SubmissionStatus;
use App\Modules\Modul2\Features\Submissions\Services\SubmissionService;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Data Dashboard Mahasiswa (/ringkasan-asesmen, F12.1). Status "langkah berikutnya" diambil dari gate dan pengajuan
 * yang sama dengan halaman Pengajuan Seminar/Sidang, sehingga keduanya tidak bisa berbeda. Timeline pribadi dari
 * jendela kegiatan Modul 1; bila data Modul 1 tidak tersedia, halaman menampilkan pesan (AC-F12.1-04).
 * Nilai tidak ditampilkan di dashboard; mahasiswa melihatnya di halaman Nilai setelah dipublikasikan (AC-F12.1-03).
 */
final class StudentDashboardService
{
    public function __construct(
        private readonly SubmissionService $submissions,
        private readonly TimelineWindowService $timeline,
    ) {}

    /**
     * @return array{group: ?GroupSummary, period: ?string, stages: list<array{name: string, phase: string, status: string, tone: string}>, nextStep: ?array{state: string, title: string, body: string, action: string, missing: list<string>}, timeline: list<array{name: string, dates: string, status: string, state: string}>, notifications: list<array{title: string, body: string}>, graduated: bool, unavailable: bool}
     */
    public function forUser(User $user): array
    {
        $base = ['group' => null, 'period' => null, 'stages' => [], 'nextStep' => null, 'timeline' => [],
            'notifications' => $this->notifications($user), 'graduated' => false, 'unavailable' => false];

        try {
            $group = $this->submissions->resolveStudentGroup($user);
            $stages = $group === null ? [] : $this->submissions->stagesForGroup($group);
        } catch (Throwable $e) {
            Log::warning('Dashboard Mahasiswa: data Modul 1 tidak tersedia.', ['error' => $e->getMessage()]);

            return ['unavailable' => true] + $base;
        }

        if ($group === null || $stages === []) {
            return ['group' => $group] + $base;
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

        $graduated = $user->exists && DB::table('graduation_letters')->where('student_id', $user->id)->where('type', 'skl')->exists();

        return [
            'group' => $group,
            'period' => $this->submissions->periodForGroup($group)?->name,
            'stages' => $rows,
            'nextStep' => $graduated ? null : $nextStep,
            'timeline' => $this->timelineFor($group, $stages),
            'graduated' => $graduated,
        ] + $base;
    }

    /**
     * Timeline pribadi dari jendela kegiatan Modul 1 per tahap (AC-F12.1-01).
     *
     * @param  list<StageViewItem>  $stages
     * @return list<array{name: string, dates: string, status: string, state: string}>
     */
    private function timelineFor(GroupSummary $group, array $stages): array
    {
        return array_map(function (StageViewItem $stage) use ($group): array {
            try {
                $window = $this->timeline->windowForStage($group->id, $stage->id);
                $dates = $this->range($window->normalOpenAt, $window->extraCloseAt ?? $window->normalCloseAt);
            } catch (Throwable) {
                $dates = 'Jadwal belum tersedia';
            }

            [$status, $state] = match (true) {
                $stage->isCompleted() => ['Selesai', 'done'],
                $stage->isActive() => ['Sedang berjalan', 'active'],
                default => ['Akan datang', 'upcoming'],
            };

            return ['name' => $stage->name, 'dates' => $dates, 'status' => $status, 'state' => $state];
        }, $stages);
    }

    private function range(?DateTimeImmutable $from, ?DateTimeImmutable $to): string
    {
        if ($from === null || $to === null) {
            return 'Jadwal belum diatur';
        }

        $f = CarbonImmutable::instance($from)->setTimezone('Asia/Jakarta')->locale('id');
        $t = CarbonImmutable::instance($to)->setTimezone('Asia/Jakarta')->locale('id');

        return $f->isSameMonth($t)
            ? $f->format('j').' – '.$t->translatedFormat('j M Y')
            : $f->translatedFormat('j M').' – '.$t->translatedFormat('j M Y');
    }

    /** @return list<array{title: string, body: string}> tiga notifikasi terbaru */
    private function notifications(User $user): array
    {
        if (! $user->exists) {
            return [];
        }

        try {
            return $user->notifications()->latest()->limit(3)->get()
                ->map(fn ($n): array => ['title' => (string) ($n->data['title'] ?? ''), 'body' => (string) ($n->data['body'] ?? '')])
                ->all();
        } catch (Throwable) {
            return [];
        }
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
