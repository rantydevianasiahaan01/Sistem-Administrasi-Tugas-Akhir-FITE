<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\FeedbackSheetStatus;
use App\Modules\Modul2\Features\Assessment\Http\Requests\SubmitFeedbackSheetRequest;
use App\Modules\Modul2\Features\Assessment\Services\FeedbackSheetService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

it('menyimpan draf lembar masukan tanpa isi maupun file', function () {
    $service = new FeedbackSheetService;

    $draft = $service->saveDraft(
        latest: null,
        lecturerId: 6,
        lecturerRole: 'examiner_1',
        content: null,
        feedbackFileId: null,
    );

    expect($draft->version)->toBe(1)
        ->and($draft->status)->toBe(FeedbackSheetStatus::Draft)
        ->and($draft->submittedAt)->toBeNull();
});

it('mengirim lembar masukan versi pertama dan menaikkan versi saat unggah ulang', function () {
    $service = new FeedbackSheetService;
    $at = new DateTimeImmutable('2026-12-05T11:00:00+07:00');

    $v1 = $service->submit(null, 6, 'examiner_1', 'Perbaiki bab 2', 201, $at);
    $v2 = $service->submit($v1, 6, 'examiner_1', null, 202, $at);

    expect($v1->version)->toBe(1)
        ->and($v1->status)->toBe(FeedbackSheetStatus::Submitted)
        ->and($v1->submittedAt)->toEqual($at)
        ->and($v2->version)->toBe(2)
        ->and($v2->feedbackFileId)->toBe(202)
        ->and($v2->content)->toBeNull();
});

it('menolak kirim lembar masukan bila isi dan file keduanya kosong (422)', function () {
    $service = new FeedbackSheetService;

    expect(fn () => $service->submit(null, 6, 'examiner_1', '   ', null))
        ->toThrow(ValidationException::class);
});

it('menolak peran dosen tidak dikenal (409)', function () {
    $service = new FeedbackSheetService;

    try {
        $service->submit(null, 2, 'coordinator', 'ok', null);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('invalid_lecturer_role');
    }
});

it('mengambil versi terkirim terbaru per dosen dan mengabaikan draf', function () {
    $service = new FeedbackSheetService;

    $d1v1 = $service->submit(null, 4, 'supervisor_1', 'v1', 301);
    $d1v2 = $service->submit($d1v1, 4, 'supervisor_1', 'v2', 302);
    $d1v3Draft = $service->saveDraft($d1v2, 4, 'supervisor_1', 'draf v3', null);
    $d2v1 = $service->submit(null, 6, 'examiner_1', null, 303);

    $latest = $service->latestSubmittedPerLecturer([$d1v1, $d1v2, $d1v3Draft, $d2v1]);

    expect($latest)->toHaveCount(2)
        ->and($latest[4])->toEqual($d1v2)
        ->and($latest[6])->toEqual($d2v1);
});

it('memvalidasi SubmitFeedbackSheetRequest untuk PDF/DOCX maksimal 10 MB atau isi teks', function () {
    $request = new SubmitFeedbackSheetRequest;

    $validPdf = Validator::make([
        'file' => UploadedFile::fake()->create('masukan.pdf', 512, 'application/pdf'),
    ], $request->rules(), $request->messages());
    $request->withValidator($validPdf);
    expect($validPdf->passes())->toBeTrue();

    $validDocx = Validator::make([
        'file' => UploadedFile::fake()->create('masukan.docx', 512, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
    ], $request->rules(), $request->messages());
    $request->withValidator($validDocx);
    expect($validDocx->passes())->toBeTrue();

    $invalidEmpty = Validator::make(['content' => '   '], $request->rules(), $request->messages());
    $request->withValidator($invalidEmpty);
    expect($invalidEmpty->fails())->toBeTrue()
        ->and($invalidEmpty->errors()->has('content'))->toBeTrue();

    $invalidType = Validator::make([
        'file' => UploadedFile::fake()->image('foto.jpg'),
    ], $request->rules(), $request->messages());
    $request->withValidator($invalidType);
    expect($invalidType->fails())->toBeTrue()
        ->and($invalidType->errors()->has('file'))->toBeTrue();
});
