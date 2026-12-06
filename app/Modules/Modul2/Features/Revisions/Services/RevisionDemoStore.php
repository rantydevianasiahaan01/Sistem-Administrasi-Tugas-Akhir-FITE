<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Services;

use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheet;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheetStatus;
use App\Modules\Modul2\Features\Revisions\Data\RevisionApprovalDecision;
use App\Modules\Modul2\Features\Revisions\Data\RevisionResponse;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Data\RevisionSubmissionRecord;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Penyimpanan SEMENTARA halaman revisi (cache) berisi data contoh sesuai prototipe Figma.
 * Diganti Eloquent setelah tabel revisions, revision_submissions, dan feedback_sheets dipakai.
 */
final class RevisionDemoStore
{
    /** @var list<array{id:int,role:string,title:string,tableRole:string,summaryRole:string,name:string,shortName:string,file:string,time:string,content:string,sample:string}> */
    private const LECTURERS = [
        [
            'id' => 103, 'role' => 'examiner_1', 'title' => 'Penguji 1 (Ketua Penguji)',
            'tableRole' => 'Penguji 1 · Ketua Penguji', 'summaryRole' => 'Ketua Penguji',
            'name' => 'Samuel Pardede, S.T., M.Kom.', 'shortName' => 'Samuel Pardede',
            'file' => 'Feedback_Penguji_1_Sempro_TAIF-1_terisi.pdf', 'time' => '15:36',
            'content' => 'Metrik evaluasi belum dijelaskan. Tambahkan precision@5, nDCG@10, dan skenario uji.',
            'sample' => 'Ditambahkan subbab 3.4.2 berisi precision@5 dan nDCG@10 serta skenario uji 5-fold.',
        ],
        [
            'id' => 104, 'role' => 'examiner_2', 'title' => 'Penguji 2 (Anggota Penguji)',
            'tableRole' => 'Penguji 2 · Anggota Penguji', 'summaryRole' => 'Anggota Penguji',
            'name' => 'Jaya Santoso, S.Si., M.Si.', 'shortName' => 'Jaya Santoso',
            'file' => 'Feedback_Penguji_2_Sempro_TAIF-1_terisi.pdf', 'time' => '09:12',
            'content' => 'Perlu pembanding. Tambahkan baseline TF-IDF.',
            'sample' => 'Ditambahkan baseline TF-IDF pada Tabel 3.3 dan dibandingkan di Bab 4.',
        ],
        [
            'id' => 101, 'role' => 'supervisor_1', 'title' => 'Pembimbing 1 (Ketua Sidang)',
            'tableRole' => 'Pembimbing 1 · Ketua Sidang', 'summaryRole' => 'Ketua Sidang',
            'name' => 'Dr. Rosni Panjaitan, M.T.', 'shortName' => 'Dr. Rosni Panjaitan',
            'file' => 'Feedback_Pembimbing_1_Sempro_TAIF-1_terisi.pdf', 'time' => '10:05',
            'content' => 'Batasi korpus penelitian dan tuliskan pada batasan masalah.',
            'sample' => 'Korpus dibatasi 412 abstrak TA FITE 2015–2026 (Bab 1.4 butir 2).',
        ],
        [
            'id' => 102, 'role' => 'supervisor_2', 'title' => 'Pembimbing 2',
            'tableRole' => 'Pembimbing 2', 'summaryRole' => 'Pembimbing 2',
            'name' => 'Dr. Tiur Gultom, M.Sc.', 'shortName' => 'Dr. Tiur Gultom',
            'file' => 'Feedback_Pembimbing_2_Sempro_TAIF-1_terisi.pdf', 'time' => '10:40',
            'content' => 'Jelaskan persamaan cosine similarity dan normalisasi L2.',
            'sample' => 'Ditambahkan persamaan cosine similarity dan normalisasi L2 pada Bab 2.3.',
        ],
    ];

    private const RETURN_NOTE = 'Bab 2.3 belum menjelaskan normalisasi L2; lengkapi contoh perhitungan.';

    /** @return list<array<string, mixed>> */
    public function lecturers(int $groupId): array
    {
        $sheetDate = $this->openedAt($groupId)->subDay();

        return array_map(static function (array $row) use ($sheetDate): array {
            $at = $sheetDate->setTimeFromTimeString($row['time']);

            return $row + [
                'submittedAt' => $at,
                'sheet' => new FeedbackSheet($row['id'], $row['role'], $row['content'], null, 1, FeedbackSheetStatus::Submitted, $at->toDateTimeImmutable()),
            ];
        }, self::LECTURERS);
    }

    public function status(int $groupId): RevisionStatus
    {
        return RevisionStatus::from($this->read($groupId)['status']);
    }

    public function openedAt(int $groupId): CarbonImmutable
    {
        return CarbonImmutable::parse($this->read($groupId)['openedAt'])->setTimezone('Asia/Jakarta');
    }

    public function dueDate(int $groupId): ?CarbonImmutable
    {
        $due = $this->read($groupId)['dueDate'];

        return $due === null ? null : CarbonImmutable::parse($due, 'Asia/Jakarta');
    }

    /** @return array<int, array{decision:string, note:?string}> keputusan dosen pada putaran berjalan, per lecturerId */
    public function decisions(int $groupId): array
    {
        return $this->read($groupId)['decisions'];
    }

    /** @return list<array{record:RevisionSubmissionRecord, fileName:string}> */
    public function submissions(int $groupId): array
    {
        return array_map(static fn (array $row): array => [
            'record' => new RevisionSubmissionRecord(
                $row['version'],
                $row['fileId'],
                $row['note'],
                array_map(static fn (array $r): RevisionResponse => new RevisionResponse($r[0], $r[1], $r[2]), $row['responses']),
                $row['by'],
                new \DateTimeImmutable($row['at']),
            ),
            'fileName' => $row['fileName'],
        ], $this->read($groupId)['submissions']);
    }

    public function latest(int $groupId): ?RevisionSubmissionRecord
    {
        $all = $this->submissions($groupId);

        return $all === [] ? null : $all[count($all) - 1]['record'];
    }

    /** Mahasiswa perlu mengunggah: kiriman pertama atau setelah revisi dikembalikan. */
    public function needsUpload(int $groupId): bool
    {
        $status = $this->status($groupId);

        return $status === RevisionStatus::Returned
            || ($status === RevisionStatus::InProgress && $this->read($groupId)['submissions'] === []);
    }

    public function addSubmission(int $groupId, RevisionSubmissionRecord $record, string $fileName): void
    {
        $state = $this->read($groupId);
        $state['submissions'][] = [
            'version' => $record->version,
            'fileId' => $record->fileId,
            'note' => $record->note,
            'responses' => array_map(static fn (RevisionResponse $r): array => [$r->lecturerId, $r->feedbackVersion, $r->response], $record->responses),
            'by' => $record->submittedBy,
            'at' => $record->submittedAt->format(DATE_ATOM),
            'fileName' => $fileName,
        ];
        $state['status'] = RevisionStatus::InProgress->value;
        $state['decisions'] = [];
        $this->write($groupId, $state);
    }

    /** @return array<int, string> contoh tanggapan per lecturerId */
    public function sampleResponses(): array
    {
        return array_column(self::LECTURERS, 'sample', 'id');
    }

    /**
     * Skenario demo untuk meninjau seluruh keadaan desain tanpa halaman dosen.
     */
    public function applyScenario(int $groupId, string $scenario, int $studentId): void
    {
        if (! in_array($scenario, ['reset', 'tanpa-tenggat', 'dikembalikan', 'selesai'], true)) {
            return;
        }

        $this->reset($groupId);

        if ($scenario === 'reset') {
            return;
        }

        if ($scenario === 'tanpa-tenggat') {
            $state = $this->read($groupId);
            $state['dueDate'] = null;
            $this->write($groupId, $state);

            return;
        }

        $responses = array_map(
            static fn (array $row): RevisionResponse => new RevisionResponse($row['id'], 1, $row['sample']),
            self::LECTURERS,
        );
        $this->addSubmission($groupId, new RevisionSubmissionRecord(
            1, 0, 'Perubahan ditandai dengan warna kuning pada berkas revisi.', $responses, $studentId, new \DateTimeImmutable,
        ), 'Proposal_TAIF-1_Revisi.pdf');

        $approval = new RevisionApprovalService;
        $state = $this->read($groupId);

        if ($scenario === 'dikembalikan') {
            $first = self::LECTURERS[0];
            $result = $approval->requestChanges(RevisionStatus::InProgress, true, $first['role'], $first['id'], self::RETURN_NOTE);
            $state['status'] = $result->to->value;
            $state['decisions'][$first['id']] = ['decision' => $result->decision->value, 'note' => $result->note];
        } else {
            $byRole = [];
            foreach (self::LECTURERS as $lecturer) {
                $result = $approval->approve(RevisionStatus::InProgress, true, $lecturer['role'], $lecturer['id'], $byRole);
                $byRole[$lecturer['role']] = RevisionApprovalDecision::Approved;
                $state['status'] = $result->to->value;
                $state['decisions'][$lecturer['id']] = ['decision' => $result->decision->value, 'note' => null];
            }
        }

        $this->write($groupId, $state);
    }

    public function reset(int $groupId): void
    {
        Cache::forget($this->key($groupId));
    }

    /** @return array<string, mixed> */
    private function read(int $groupId): array
    {
        return Cache::rememberForever($this->key($groupId), static function (): array {
            $now = CarbonImmutable::now('Asia/Jakarta');

            return [
                'status' => RevisionStatus::InProgress->value,
                'openedAt' => $now->toIso8601String(),
                'dueDate' => $now->addDays(3)->toDateString(),
                'decisions' => [],
                'submissions' => [],
            ];
        });
    }

    /** @param array<string, mixed> $state */
    private function write(int $groupId, array $state): void
    {
        Cache::forever($this->key($groupId), $state);
    }

    private function key(int $groupId): string
    {
        return "modul2.revisions.demo.v1.{$groupId}";
    }
}
