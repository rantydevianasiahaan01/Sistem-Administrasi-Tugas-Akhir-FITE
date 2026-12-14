<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Revisions\Data\RevisionNotificationType;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Http\Requests\SetRevisionDueDateRequest;
use App\Modules\Modul2\Features\Revisions\Services\RevisionDeadlineService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

it('menetapkan dan mengubah tenggat revisi oleh Ketua Sidang dengan catatan riwayat dan notifikasi mahasiswa', function () {
    $service = new RevisionDeadlineService;
    $examDate = new DateTimeImmutable('2026-12-05', new DateTimeZone('Asia/Jakarta'));
    $firstDue = new DateTimeImmutable('2026-12-12', new DateTimeZone('Asia/Jakarta'));
    $updatedDue = new DateTimeImmutable('2026-12-19', new DateTimeZone('Asia/Jakarta'));
    $at1 = new DateTimeImmutable('2026-12-05T16:00:00+07:00');
    $at2 = new DateTimeImmutable('2026-12-10T09:00:00+07:00');

    $setResult = $service->setDueDate(
        status: RevisionStatus::InProgress,
        currentDueDate: null,
        newDueDate: $firstDue,
        examDate: $examDate,
        actorId: 4,
        actorRole: 'supervisor_1',
        at: $at1,
    );

    expect($setResult->isUpdate())->toBeFalse()
        ->and($setResult->dueDate->format('Y-m-d'))->toBe('2026-12-12')
        ->and($setResult->dueSetBy)->toBe(4)
        ->and($setResult->dueSetAt)->toEqual($at1)
        ->and($setResult->notifyStudents)->toBeTrue()
        ->and($setResult->historyEntry['action'])->toBe('set_due_date')
        ->and($setResult->historyEntry['from'])->toBeNull()
        ->and($setResult->historyEntry['to'])->toBe('2026-12-12');

    $updateResult = $service->setDueDate(
        status: RevisionStatus::InProgress,
        currentDueDate: $setResult->dueDate,
        newDueDate: $updatedDue,
        examDate: $examDate,
        actorId: 4,
        actorRole: 'supervisor_1',
        note: 'Tambahan waktu sesuai arahan sidang',
        at: $at2,
    );

    expect($updateResult->isUpdate())->toBeTrue()
        ->and($updateResult->previousDueDate?->format('Y-m-d'))->toBe('2026-12-12')
        ->and($updateResult->dueDate->format('Y-m-d'))->toBe('2026-12-19')
        ->and($updateResult->notifyStudents)->toBeTrue()
        ->and($updateResult->historyEntry['action'])->toBe('update_due_date')
        ->and($updateResult->historyEntry['note'])->toBe('Tambahan waktu sesuai arahan sidang')
        ->and($updateResult->historyEntry['from'])->toBe('2026-12-12')
        ->and($updateResult->historyEntry['to'])->toBe('2026-12-19');
});

it('menolak penetapan tenggat oleh dosen selain Pembimbing 1 (409)', function (string $role) {
    $service = new RevisionDeadlineService;
    $examDate = new DateTimeImmutable('2026-12-05', new DateTimeZone('Asia/Jakarta'));
    $due = new DateTimeImmutable('2026-12-12', new DateTimeZone('Asia/Jakarta'));

    try {
        $service->setDueDate(RevisionStatus::InProgress, null, $due, $examDate, 6, $role);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('only_chair_can_set_due_date');
    }
})->with(['supervisor_2', 'examiner_1', 'examiner_2']);

it('menolak tenggat yang lebih awal dari tanggal pelaksanaan sidang (422)', function () {
    $service = new RevisionDeadlineService;
    $examDate = new DateTimeImmutable('2026-12-05', new DateTimeZone('Asia/Jakarta'));
    $invalidDue = new DateTimeImmutable('2026-12-04', new DateTimeZone('Asia/Jakarta'));

    expect(fn () => $service->setDueDate(
        RevisionStatus::InProgress,
        null,
        $invalidDue,
        $examDate,
        4,
        'supervisor_1',
    ))->toThrow(ValidationException::class);
});

it('menolak perubahan tenggat bila revisi sudah selesai (409)', function () {
    $service = new RevisionDeadlineService;
    $examDate = new DateTimeImmutable('2026-12-05', new DateTimeZone('Asia/Jakarta'));
    $due = new DateTimeImmutable('2026-12-12', new DateTimeZone('Asia/Jakarta'));

    try {
        $service->setDueDate(RevisionStatus::Completed, null, $due, $examDate, 4, 'supervisor_1');
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('revision_already_completed');
    }
});

it('tidak mengirim pengingat maupun eskalasi ketika tenggat belum ditetapkan', function () {
    $service = new RevisionDeadlineService;
    $today = new DateTimeImmutable('2026-12-10', new DateTimeZone('Asia/Jakarta'));

    $result = $service->evaluate(
        dueDate: null,
        status: RevisionStatus::InProgress,
        hasSubmission: false,
        today: $today,
        studentIds: [11, 12],
        chairId: 4,
    );

    expect($result->shouldSendReminder())->toBeFalse()
        ->and($result->shouldSendEscalation())->toBeFalse();
});

it('mengirim pengingat saat tenggat mendekat bila belum ada unggahan, dan tidak mengirim jika sudah diunggah', function () {
    $service = new RevisionDeadlineService;
    $due = new DateTimeImmutable('2026-12-12', new DateTimeZone('Asia/Jakarta'));
    $approaching = new DateTimeImmutable('2026-12-10', new DateTimeZone('Asia/Jakarta'));

    $needsReminder = $service->evaluate($due, RevisionStatus::InProgress, false, $approaching, [11, 12], 4);
    expect($needsReminder->shouldSendReminder())->toBeTrue()
        ->and($needsReminder->reminderRecipientIds)->toBe([11, 12])
        ->and($needsReminder->shouldSendEscalation())->toBeFalse();

    $alreadySubmitted = $service->evaluate($due, RevisionStatus::InProgress, true, $approaching, [11, 12], 4);
    expect($alreadySubmitted->shouldSendReminder())->toBeFalse()
        ->and($alreadySubmitted->shouldSendEscalation())->toBeFalse();
});

it('mengirim eskalasi ke Ketua Sidang setelah tenggat lewat dan mencoba ulang bila sebelumnya gagal', function () {
    $service = new RevisionDeadlineService;
    $due = new DateTimeImmutable('2026-12-12', new DateTimeZone('Asia/Jakarta'));
    $overdue = new DateTimeImmutable('2026-12-13', new DateTimeZone('Asia/Jakarta'));

    $failedAttempt = $service->recordNotificationAttempt(RevisionNotificationType::Escalation, 4, false);
    $retry = $service->evaluate($due, RevisionStatus::InProgress, false, $overdue, [11, 12], 4, [$failedAttempt]);

    expect($failedAttempt->isSent())->toBeFalse()
        ->and($retry->shouldSendEscalation())->toBeTrue()
        ->and($retry->escalationRecipientId)->toBe(4)
        ->and($retry->shouldSendReminder())->toBeFalse();

    $sentAttempt = $service->recordNotificationAttempt(RevisionNotificationType::Escalation, 4, true);
    $afterSent = $service->evaluate($due, RevisionStatus::InProgress, false, $overdue, [11, 12], 4, [$failedAttempt, $sentAttempt]);

    expect($sentAttempt->isSent())->toBeTrue()
        ->and($afterSent->shouldSendEscalation())->toBeFalse();
});

it('memvalidasi SetRevisionDueDateRequest untuk format tanggal dan catatan opsional', function () {
    $request = new SetRevisionDueDateRequest;

    $valid = Validator::make([
        'due_date' => '2026-12-20',
        'note' => 'Tenggat akhir perbaikan',
    ], $request->rules(), $request->messages());
    expect($valid->passes())->toBeTrue();

    $invalid = Validator::make([
        'due_date' => '20-12-2026',
    ], $request->rules(), $request->messages());
    expect($invalid->fails())->toBeTrue()
        ->and($invalid->errors()->has('due_date'))->toBeTrue();
});
