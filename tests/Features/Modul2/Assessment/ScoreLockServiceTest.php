<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use App\Modules\Modul2\Features\Assessment\Http\Requests\UnlockScoreRequest;
use App\Modules\Modul2\Features\Assessment\Services\ScoreLockService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// ValidationException dan Validator membutuhkan container Laravel.
uses(TestCase::class);

it('mengunci nilai dari draf saat dikirim beserta entri riwayat (AC-F08.9-01)', function () {
    $at = new DateTimeImmutable('2026-12-03T10:00:00+07:00');
    $record = (new ScoreLockService)->lock(ScoreLockStatus::Draft, actorId: 101, at: $at);

    expect($record->from)->toBe(ScoreLockStatus::Draft)
        ->and($record->to)->toBe(ScoreLockStatus::Locked)
        ->and($record->lockedAt)->toBe($at)
        ->and($record->actorId)->toBe(101)
        ->and($record->historyEntry)->toBe([
            'at' => '2026-12-03T10:00:00+07:00',
            'by' => 101,
            'action' => 'lock',
            'note' => null,
            'from' => 'draft',
            'to' => 'locked',
        ]);
});

it('memakai nilai status sesuai ERD Modul 2 v2.0', function () {
    expect(array_map(fn (ScoreLockStatus $s) => $s->value, ScoreLockStatus::cases()))
        ->toBe(['draft', 'locked', 'unlocked']);
});

it('menolak pengiriman ulang bila nilai sudah terkunci (409)', function () {
    try {
        (new ScoreLockService)->lock(ScoreLockStatus::Locked, actorId: 101);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('score_already_locked');
    }
});

it('menolak perubahan saat nilai terkunci dan mengizinkan saat draf atau dibuka (409)', function () {
    $service = new ScoreLockService;

    $service->assertEditable(ScoreLockStatus::Draft);
    $service->assertEditable(ScoreLockStatus::Unlocked);

    try {
        $service->assertEditable(ScoreLockStatus::Locked);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('score_locked');
    }
});

it('membuka kunci nilai dengan alasan yang tercatat di riwayat (AC-F08.9-03)', function () {
    $at = new DateTimeImmutable('2026-12-03T11:30:00+07:00');
    $record = (new ScoreLockService)->unlock(
        ScoreLockStatus::Locked,
        '  Salah input skor pada butir C.  ',
        actorId: 201,
        at: $at,
    );

    expect($record->from)->toBe(ScoreLockStatus::Locked)
        ->and($record->to)->toBe(ScoreLockStatus::Unlocked)
        ->and($record->reason)->toBe('Salah input skor pada butir C.')
        ->and($record->unlockedAt)->toBe($at)
        ->and($record->actorId)->toBe(201)
        ->and($record->historyEntry)->toBe([
            'at' => '2026-12-03T11:30:00+07:00',
            'by' => 201,
            'action' => 'unlock',
            'note' => 'Salah input skor pada butir C.',
            'from' => 'locked',
            'to' => 'unlocked',
        ]);
});

it('mewajibkan alasan pembukaan kunci nilai (422, AC-F08.9-02)', function (?string $reason) {
    (new ScoreLockService)->unlock(ScoreLockStatus::Locked, $reason, actorId: 201);
})->with([null, '', '   '])->throws(ValidationException::class, 'Alasan pembukaan kunci nilai wajib diisi.');

it('menolak pembukaan kunci bila nilai tidak sedang terkunci (409)', function (ScoreLockStatus $status) {
    try {
        (new ScoreLockService)->unlock($status, 'Perlu revisi angka', actorId: 201);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('score_not_locked');
    }
})->with([ScoreLockStatus::Draft, ScoreLockStatus::Unlocked]);

it('mengunci kembali nilai yang dikirim ulang setelah dibuka (AC-F08.9-04)', function () {
    $service = new ScoreLockService;

    $firstLock = $service->lock(ScoreLockStatus::Draft, actorId: 101);
    $unlock = $service->unlock($firstLock->to, 'Koreksi butir tanya jawab', actorId: 201);
    $service->assertEditable($unlock->to);
    $secondLock = $service->lock($unlock->to, actorId: 101);

    expect($secondLock->from)->toBe(ScoreLockStatus::Unlocked)
        ->and($secondLock->to)->toBe(ScoreLockStatus::Locked)
        ->and($secondLock->historyEntry['from'])->toBe('unlocked')
        ->and($secondLock->historyEntry['to'])->toBe('locked');
});

it('memvalidasi UnlockScoreRequest untuk alasan wajib', function () {
    $request = new UnlockScoreRequest;

    $invalid = Validator::make(['reason' => ''], $request->rules(), $request->messages());
    expect($invalid->fails())->toBeTrue()
        ->and($invalid->errors()->first('reason'))->toBe('Alasan pembukaan kunci nilai wajib diisi.');

    $valid = Validator::make(['reason' => 'Salah ketik nilai butir B1'], $request->rules(), $request->messages());
    expect($valid->fails())->toBeFalse();
});
