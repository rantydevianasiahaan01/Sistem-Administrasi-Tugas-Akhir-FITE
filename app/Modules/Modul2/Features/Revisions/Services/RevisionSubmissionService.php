<?php

declare(strict_types=1);

namespace App\Modules\Modul2\Features\Revisions\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheet;
use App\Modules\Modul2\Features\Revisions\Data\RevisionResponse;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Data\RevisionSubmissionRecord;
use App\Modules\Modul2\Features\Revisions\Data\RevisionSubmissionResult;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Validation\ValidationException;

/**
 * F09.2 (v2.1): unggah dokumen revisi disertai tanggapan per lembar masukan (BR-15).
 *
 * - Satu dokumen revisi per versi; setiap lembar masukan aktif wajib ditanggapi (422).
 * - Catatan umum opsional.
 * - Kiriman diterima untuk unggahan pertama, atau setelah revisi dikembalikan dosen (409 selain itu).
 * - Versi lama beserta tanggapannya tidak diubah; kiriman baru selalu menjadi versi berikutnya.
 * - Tanggapan terikat pada versi lembar masukan, sehingga lembar yang diunggah ulang wajib ditanggapi lagi.
 * - Otorisasi (mahasiswa anggota kelompok) dipasang di Policy setelah GroupAccessGate dan tabel Modul 2 tersedia.
 */
final class RevisionSubmissionService
{
    /** @var array<string, string> */
    private const ROLE_LABELS = [
        'supervisor_1' => 'Pembimbing 1',
        'supervisor_2' => 'Pembimbing 2',
        'examiner_1' => 'Penguji 1',
        'examiner_2' => 'Penguji 2',
    ];

    public function __construct(
        private readonly RevisionListService $revisionList = new RevisionListService,
    ) {}

    /**
     * @param  list<FeedbackSheet>  $feedbackSheets  seluruh lembar masukan pada jadwal terkait
     * @param  list<RevisionResponse>  $responses
     * @param  RevisionSubmissionRecord|null  $latest  versi kiriman terakhir, bila ada
     *
     * @throws RuleViolationException 409 bila revisi selesai, sedang diperiksa, atau daftar revisi belum tersedia
     * @throws ValidationException 422 bila tanggapan kurang, kosong, ganda, atau merujuk lembar yang tidak berlaku
     */
    public function submit(
        RevisionStatus $currentStatus,
        array $feedbackSheets,
        int $fileId,
        array $responses,
        int $submittedBy,
        ?string $note = null,
        ?RevisionSubmissionRecord $latest = null,
        ?DateTimeImmutable $at = null,
    ): RevisionSubmissionResult {
        $this->assertCanSubmit($currentStatus, $latest);

        $activeSheets = $this->revisionList->activeFeedbackSheets($feedbackSheets);

        if ($activeSheets === []) {
            throw RuleViolationException::because([
                new Reason('revision_list_unavailable', 'Daftar revisi belum tersedia karena belum ada lembar masukan yang dikirim.'),
            ]);
        }

        $matched = $this->matchResponses($activeSheets, $responses);
        $trimmedNote = trim((string) $note);
        $normalizedNote = $trimmedNote === '' ? null : $trimmedNote;
        $timestamp = $at ?? new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $nextStatus = RevisionStatus::InProgress;

        return new RevisionSubmissionResult(
            submission: new RevisionSubmissionRecord(
                version: $latest === null ? 1 : $latest->version + 1,
                fileId: $fileId,
                note: $normalizedNote,
                responses: $matched,
                submittedBy: $submittedBy,
                submittedAt: $timestamp,
            ),
            from: $currentStatus,
            to: $nextStatus,
            historyEntry: [
                'at' => $timestamp->format(DateTimeImmutable::ATOM),
                'by' => $submittedBy,
                'action' => 'submit_revision',
                'note' => $normalizedNote,
                'from' => $currentStatus->value,
                'to' => $nextStatus->value,
            ],
        );
    }

    private function assertCanSubmit(RevisionStatus $currentStatus, ?RevisionSubmissionRecord $latest): void
    {
        if ($currentStatus === RevisionStatus::Completed) {
            throw RuleViolationException::because([
                new Reason('revision_completed', 'Revisi sudah selesai dan tidak dapat diunggah lagi.'),
            ]);
        }

        if ($currentStatus === RevisionStatus::InProgress && $latest !== null) {
            throw RuleViolationException::because([
                new Reason('revision_under_review', 'Dokumen revisi sebelumnya masih diperiksa dosen.'),
            ]);
        }
    }

    /**
     * Cocokkan tanggapan dengan lembar aktif; hasilnya mengikuti urutan lembar.
     *
     * @param  list<FeedbackSheet>  $activeSheets
     * @param  list<RevisionResponse>  $responses
     * @return list<RevisionResponse>
     */
    private function matchResponses(array $activeSheets, array $responses): array
    {
        $activeVersions = [];
        foreach ($activeSheets as $sheet) {
            $activeVersions[$sheet->lecturerId] = $sheet->version;
        }

        $errors = [];
        $byLecturer = [];

        foreach ($responses as $response) {
            if (($activeVersions[$response->lecturerId] ?? null) !== $response->feedbackVersion) {
                $errors[] = 'Ada tanggapan untuk lembar masukan yang sudah tidak berlaku. Muat ulang daftar revisi.';

                continue;
            }

            if (isset($byLecturer[$response->lecturerId])) {
                $errors[] = 'Setiap lembar masukan hanya boleh ditanggapi satu kali.';

                continue;
            }

            if (trim($response->response) !== '') {
                $byLecturer[$response->lecturerId] = new RevisionResponse(
                    $response->lecturerId,
                    $response->feedbackVersion,
                    trim($response->response),
                );
            }
        }

        $matched = [];
        foreach ($activeSheets as $sheet) {
            if (isset($byLecturer[$sheet->lecturerId])) {
                $matched[] = $byLecturer[$sheet->lecturerId];

                continue;
            }

            $label = self::ROLE_LABELS[$sheet->lecturerRole] ?? $sheet->lecturerRole;
            $errors[] = "Lembar masukan {$label} belum ditanggapi.";
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['responses' => array_values(array_unique($errors))]);
        }

        return $matched;
    }
}
