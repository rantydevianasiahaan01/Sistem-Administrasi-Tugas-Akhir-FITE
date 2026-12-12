<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Services\FeedbackSheetService;
use App\Modules\Modul2\Features\Revisions\Data\RevisionResponse;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Http\Requests\SubmitRevisionRequest;
use App\Modules\Modul2\Features\Revisions\Services\RevisionSubmissionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// Validator dan pesan ValidationException memakai translator; lang/id/validation.php membaca config()
// (UkuranBerkas::batasServerByte), jadi tes ini butuh aplikasi Laravel yang ter-boot (tanpa database).
uses(TestCase::class);

/** Dua lembar masukan aktif: Pembimbing 1 (dosen 4) dan Penguji 2 (dosen 7). */
function revisionSheets(): array
{
    $feedback = new FeedbackSheetService;

    return [
        $feedback->submit(null, 4, 'supervisor_1', 'perbaiki bab 1', 101),
        $feedback->submit(null, 7, 'examiner_2', 'perbaiki bab 3', 102),
    ];
}

function revisionResponses(): array
{
    return [
        new RevisionResponse(4, 1, 'Bab 1 sudah diperbaiki.'),
        new RevisionResponse(7, 1, 'Bab 3 sudah diperbaiki.'),
    ];
}

function submissionErrors(Closure $action): array
{
    try {
        $action();
    } catch (ValidationException $e) {
        return $e->errors()['responses'];
    }

    throw new RuntimeException('Seharusnya melempar ValidationException.');
}

function submissionReason(Closure $action): string
{
    try {
        $action();
    } catch (RuleViolationException $e) {
        return $e->reasons[0]->code;
    }

    throw new RuntimeException('Seharusnya melempar RuleViolationException.');
}

it('menyimpan dokumen revisi dengan tanggapan lengkap dan memasukkannya ke antrean pemeriksaan (AC-F09.2-01)', function () {
    $at = new DateTimeImmutable('2026-12-06T10:00:00+07:00');

    $result = (new RevisionSubmissionService)->submit(
        RevisionStatus::InProgress, revisionSheets(), 500, array_reverse(revisionResponses()), 11, 'Sudah direvisi', null, $at,
    );

    expect($result->to)->toBe(RevisionStatus::InProgress)
        ->and($result->submission->version)->toBe(1)
        ->and($result->submission->fileId)->toBe(500)
        ->and($result->submission->note)->toBe('Sudah direvisi')
        ->and($result->submission->submittedBy)->toBe(11)
        ->and($result->submission->submittedAt)->toEqual($at)
        ->and($result->submission->responses)->toEqual(revisionResponses())
        ->and($result->historyEntry['action'])->toBe('submit_revision');
});

it('menolak kiriman bila ada lembar masukan yang belum ditanggapi dan menyebut lembarnya (AC-F09.2-02)', function (array $responses) {
    $errors = submissionErrors(fn () => (new RevisionSubmissionService)->submit(
        RevisionStatus::InProgress, revisionSheets(), 500, $responses, 11,
    ));

    expect($errors)->toBe(['Lembar masukan Penguji 2 belum ditanggapi.']);
})->with([
    'tidak dikirim' => [[new RevisionResponse(4, 1, 'Sudah.')]],
    'hanya spasi' => [[new RevisionResponse(4, 1, 'Sudah.'), new RevisionResponse(7, 1, '   ')]],
]);

it('membuat versi baru setelah revisi dikembalikan tanpa mengubah versi lama (AC-F09.2-03)', function () {
    $service = new RevisionSubmissionService;
    $v1 = $service->submit(RevisionStatus::InProgress, revisionSheets(), 500, revisionResponses(), 11)->submission;

    $result = $service->submit(RevisionStatus::Returned, revisionSheets(), 501, revisionResponses(), 11, null, $v1);

    expect($result->from)->toBe(RevisionStatus::Returned)
        ->and($result->to)->toBe(RevisionStatus::InProgress)
        ->and($result->submission->version)->toBe(2)
        ->and($result->submission->fileId)->toBe(501)
        ->and($v1->version)->toBe(1)
        ->and($v1->fileId)->toBe(500)
        ->and($v1->responses)->toHaveCount(2);
});

it('menerima revisi tanpa catatan umum (AC-F09.2-04)', function (?string $note) {
    $result = (new RevisionSubmissionService)->submit(
        RevisionStatus::InProgress, revisionSheets(), 500, revisionResponses(), 11, $note,
    );

    expect($result->submission->note)->toBeNull();
})->with([null, '', '   ']);

it('mewajibkan tanggapan baru untuk lembar masukan yang diunggah ulang dosen (AC-F09.2-05)', function () {
    $sheets = revisionSheets();
    $sheets[] = (new FeedbackSheetService)->submit($sheets[1], 7, 'examiner_2', 'perbaiki bab 3 dan 4', 103);
    $service = new RevisionSubmissionService;

    $errors = submissionErrors(fn () => $service->submit(RevisionStatus::Returned, $sheets, 501, revisionResponses(), 11));

    expect($errors)->toContain('Lembar masukan Penguji 2 belum ditanggapi.')
        ->and($errors)->toHaveCount(2);

    $result = $service->submit(RevisionStatus::Returned, $sheets, 501, [
        new RevisionResponse(4, 1, 'Sudah.'),
        new RevisionResponse(7, 2, 'Bab 3 dan 4 sudah diperbaiki.'),
    ], 11);

    expect($result->submission->responses[1]->feedbackVersion)->toBe(2);
});

it('menolak dua tanggapan untuk lembar yang sama (422)', function () {
    $errors = submissionErrors(fn () => (new RevisionSubmissionService)->submit(
        RevisionStatus::InProgress, revisionSheets(), 500, [...revisionResponses(), new RevisionResponse(4, 1, 'Lagi.')], 11,
    ));

    expect($errors)->toBe(['Setiap lembar masukan hanya boleh ditanggapi satu kali.']);
});

it('menolak unggahan saat revisi sudah selesai atau masih diperiksa (409)', function () {
    $service = new RevisionSubmissionService;
    $v1 = $service->submit(RevisionStatus::InProgress, revisionSheets(), 500, revisionResponses(), 11)->submission;

    expect(submissionReason(fn () => $service->submit(RevisionStatus::Completed, revisionSheets(), 501, revisionResponses(), 11, null, $v1)))
        ->toBe('revision_completed')
        ->and(submissionReason(fn () => $service->submit(RevisionStatus::InProgress, revisionSheets(), 501, revisionResponses(), 11, null, $v1)))
        ->toBe('revision_under_review');
});

it('menolak unggahan bila belum ada lembar masukan terkirim (409)', function () {
    expect(submissionReason(fn () => (new RevisionSubmissionService)->submit(RevisionStatus::InProgress, [], 500, [], 11)))
        ->toBe('revision_list_unavailable');
});

it('memvalidasi dokumen revisi PDF maksimal 10 MB dan tanggapan pada form', function () {
    $rules = (new SubmitRevisionRequest)->rules();
    $responses = [['lecturer_id' => 4, 'feedback_version' => 1, 'response' => 'Sudah.']];

    $valid = Validator::make(['file' => UploadedFile::fake()->create('revisi.pdf', 10240, 'application/pdf'), 'responses' => $responses], $rules);
    $tooBig = Validator::make(['file' => UploadedFile::fake()->create('revisi.pdf', 10241, 'application/pdf'), 'responses' => $responses], $rules);
    $wrongType = Validator::make(['file' => UploadedFile::fake()->create('revisi.docx', 10), 'responses' => $responses], $rules);
    $empty = Validator::make([], $rules);

    expect($valid->passes())->toBeTrue()
        ->and($tooBig->errors()->has('file'))->toBeTrue()
        ->and($wrongType->errors()->has('file'))->toBeTrue()
        ->and($empty->errors()->keys())->toContain('file', 'responses');
});
