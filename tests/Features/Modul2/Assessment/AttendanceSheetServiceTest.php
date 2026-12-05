<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Http\Requests\UploadAttendanceSheetRequest;
use App\Modules\Modul2\Features\Assessment\Services\AttendanceSheetService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class);

it('mengunggah daftar hadir versi pertama ketika sidang belum ditutup', function () {
    $service = new AttendanceSheetService;
    $at = new DateTimeImmutable('2026-12-05T10:00:00+07:00');

    $sheet = $service->upload(
        latest: null,
        fileId: 101,
        uploadedBy: 4,
        isSessionClosed: false,
        at: $at,
    );

    expect($sheet->version)->toBe(1)
        ->and($sheet->fileId)->toBe(101)
        ->and($sheet->uploadedBy)->toBe(4)
        ->and($sheet->uploadedAt)->toEqual($at);
});

it('mengizinkan unggah ulang selama sidang belum ditutup dan menaikkan nomor versi', function () {
    $service = new AttendanceSheetService;

    $v1 = $service->upload(null, 101, 4, false);
    $v2 = $service->upload($v1, 102, 4, false);

    expect($v2->version)->toBe(2)
        ->and($v2->fileId)->toBe(102)
        ->and($service->latest([$v1, $v2]))->toEqual($v2)
        ->and($service->latest([]))->toBeNull();
});

it('menolak unggah daftar hadir ketika sidang sudah ditutup (409)', function () {
    $service = new AttendanceSheetService;

    try {
        $service->upload(null, 101, 4, true);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('session_closed');
    }
});

it('memvalidasi UploadAttendanceSheetRequest untuk PDF/JPG/PNG maksimal 10 MB', function () {
    $request = new UploadAttendanceSheetRequest;

    foreach ([
        UploadedFile::fake()->create('hadir.pdf', 512, 'application/pdf'),
        UploadedFile::fake()->image('hadir.jpg'),
        UploadedFile::fake()->image('hadir.png'),
    ] as $file) {
        $valid = Validator::make(['file' => $file], $request->rules(), $request->messages());
        expect($valid->passes())->toBeTrue();
    }

    $invalidType = Validator::make([
        'file' => UploadedFile::fake()->create('hadir.docx', 512, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
    ], $request->rules(), $request->messages());

    $missing = Validator::make([], $request->rules(), $request->messages());

    expect($invalidType->fails())->toBeTrue()
        ->and($invalidType->errors()->has('file'))->toBeTrue()
        ->and($missing->fails())->toBeTrue()
        ->and($missing->errors()->has('file'))->toBeTrue();
});
