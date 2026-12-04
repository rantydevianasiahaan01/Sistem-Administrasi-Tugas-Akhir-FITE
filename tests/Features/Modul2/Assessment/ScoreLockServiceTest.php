<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Data\IntegrityStatus;
use App\Modules\Modul2\Features\Assessment\Data\ScoreLockStatus;
use App\Modules\Modul2\Features\Assessment\Http\Requests\UnlockScoreRequest;
use App\Modules\Modul2\Features\Assessment\Services\ScoreLockService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// ValidationException dan Validator membutuhkan container Laravel.
uses(TestCase::class);

function sampleScorePayload(): array
{
    return [
        'student_id' => 1,
        'assessor_id' => 101,
        'assessor_role' => 'examiner_1',
        'component' => 'defense',
        'items' => [
            ['component_id' => 10, 'score' => 85, 'fact' => 'Deliverables lengkap dan berjalan baik.'],
            ['component_id' => 11, 'score' => 80, 'fact' => 'Penyampaian jelas dan terstruktur.'],
            ['component_id' => 12, 'score' => 78.5, 'fact' => 'Menjawab sebagian besar pertanyaan teknis.'],
        ],
    ];
}

it('mengunci nilai dari draf dengan hash SHA-256 dan entri audit', function () {
    $at = new DateTimeImmutable('2026-12-03T10:00:00+07:00');
    $record = (new ScoreLockService)->lock(
        ScoreLockStatus::Draft,
        sampleScorePayload(),
        actorId: 101,
        at: $at,
    );

    expect($record->from)->toBe(ScoreLockStatus::Draft)
        ->and($record->to)->toBe(ScoreLockStatus::Submitted)
        ->and($record->hashSha256)->toMatch('/^[a-f0-9]{64}$/')
        ->and($record->lockedAt)->toBe($at)
        ->and($record->actorId)->toBe(101)
        ->and($record->historyEntry)->toBe([
            'at' => '2026-12-03T10:00:00+07:00',
            'by' => 101,
            'acting_as' => null,
            'grant_id' => null,
            'action' => 'lock',
            'note' => null,
            'from' => 'draft',
            'to' => 'submitted',
        ]);
});

it('menghasilkan hash SHA-256 yang sama meski urutan kunci array berbeda', function () {
    $service = new ScoreLockService;

    $a = [
        'student_id' => 1,
        'component' => 'defense',
        'items' => [
            ['fact' => 'Baik', 'score' => 85, 'component_id' => 10],
        ],
    ];

    $b = [
        'component' => 'defense',
        'items' => [
            ['component_id' => 10, 'score' => 85.0, 'fact' => 'Baik'],
        ],
        'student_id' => 1,
    ];

    expect($service->computeHash($a))->toBe($service->computeHash($b));
});

it('menolak penguncian ulang bila nilai sudah terkunci (409)', function () {
    try {
        (new ScoreLockService)->lock(ScoreLockStatus::Submitted, sampleScorePayload(), actorId: 101);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('score_already_locked');
    }
});

it('menolak penguncian bila payload nilai kosong (409)', function () {
    try {
        (new ScoreLockService)->lock(ScoreLockStatus::Draft, [], actorId: 101);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('empty_score_payload');
    }
});

it('menolak perubahan saat nilai terkunci dan mengizinkan saat draf atau dibuka (409)', function () {
    $service = new ScoreLockService;

    $service->assertEditable(ScoreLockStatus::Draft);
    $service->assertEditable(ScoreLockStatus::Unlocked);

    try {
        $service->assertEditable(ScoreLockStatus::Submitted);
        $this->fail('Seharusnya melempar RuleViolationException.');
    } catch (RuleViolationException $e) {
        expect($e->httpStatus())->toBe(409)
            ->and($e->reasons[0]->code)->toBe('score_locked');
    }
});

it('memverifikasi integritas sah bila payload tidak berubah', function () {
    $service = new ScoreLockService;
    $payload = sampleScorePayload();
    $record = $service->lock(ScoreLockStatus::Draft, $payload, actorId: 101);

    $check = $service->verify($payload, $record->hashSha256);

    expect($check->isValid())->toBeTrue()
        ->and($check->status)->toBe(IntegrityStatus::Valid)
        ->and($check->expectedHash)->toBe($record->hashSha256)
        ->and($check->actualHash)->toBe($record->hashSha256);
});

it('mendeteksi perubahan diam-diam pada skor atau fakta (tamper)', function (callable $tamper) {
    $service = new ScoreLockService;
    $payload = sampleScorePayload();
    $record = $service->lock(ScoreLockStatus::Draft, $payload, actorId: 101);

    $tamperedPayload = $tamper($payload);
    $check = $service->verify($tamperedPayload, $record->hashSha256);

    expect($check->isValid())->toBeFalse()
        ->and($check->status)->toBe(IntegrityStatus::Tampered)
        ->and($check->expectedHash)->toBe($record->hashSha256)
        ->and($check->actualHash)->not->toBe($record->hashSha256);
})->with([
    'skor diubah' => [function (array $p): array {
        $p['items'][0]['score'] = 95;

        return $p;
    }],
    'fakta diubah' => [function (array $p): array {
        $p['items'][0]['fact'] = 'Deliverables diubah diam-diam.';

        return $p;
    }],
]);

it('mengembalikan status belum dikunci bila hash tersimpan kosong', function (?string $storedHash) {
    $check = (new ScoreLockService)->verify(sampleScorePayload(), $storedHash);

    expect($check->isValid())->toBeFalse()
        ->and($check->status)->toBe(IntegrityStatus::Unlocked)
        ->and($check->expectedHash)->toBeNull();
})->with([null, '', '   ']);

it('membuka kunci nilai terkunci dengan alasan dan mencatat hak akses Koordinator', function () {
    $at = new DateTimeImmutable('2026-12-03T11:30:00+07:00');
    $record = (new ScoreLockService)->unlock(
        ScoreLockStatus::Submitted,
        '  Salah input skor pada butir C.  ',
        actorId: 201,
        at: $at,
        actingAs: 'coordinator_grant',
        grantId: 7,
    );

    expect($record->from)->toBe(ScoreLockStatus::Submitted)
        ->and($record->to)->toBe(ScoreLockStatus::Unlocked)
        ->and($record->reason)->toBe('Salah input skor pada butir C.')
        ->and($record->actorId)->toBe(201)
        ->and($record->actingAs)->toBe('coordinator_grant')
        ->and($record->grantId)->toBe(7)
        ->and($record->historyEntry)->toBe([
            'at' => '2026-12-03T11:30:00+07:00',
            'by' => 201,
            'acting_as' => 'coordinator_grant',
            'grant_id' => 7,
            'action' => 'unlock',
            'note' => 'Salah input skor pada butir C.',
            'from' => 'submitted',
            'to' => 'unlocked',
        ]);
});

it('mewajibkan alasan pembukaan kunci nilai (422)', function (?string $reason) {
    (new ScoreLockService)->unlock(ScoreLockStatus::Submitted, $reason, actorId: 201);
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

it('menghasilkan hash baru saat nilai yang dibuka dikunci kembali', function () {
    $service = new ScoreLockService;
    $initialPayload = sampleScorePayload();
    $firstLock = $service->lock(ScoreLockStatus::Draft, $initialPayload, actorId: 101);

    $unlock = $service->unlock($firstLock->to, 'Koreksi butir tanya jawab', actorId: 201);

    $revisedPayload = $initialPayload;
    $revisedPayload['items'][2]['score'] = 84;
    $secondLock = $service->lock($unlock->to, $revisedPayload, actorId: 101);

    expect($secondLock->from)->toBe(ScoreLockStatus::Unlocked)
        ->and($secondLock->to)->toBe(ScoreLockStatus::Submitted)
        ->and($secondLock->hashSha256)->not->toBe($firstLock->hashSha256)
        ->and($service->verify($revisedPayload, $secondLock->hashSha256)->isValid())->toBeTrue()
        ->and($service->verify($initialPayload, $secondLock->hashSha256)->status)->toBe(IntegrityStatus::Tampered);
});

it('memvalidasi UnlockScoreRequest untuk alasan wajib', function () {
    $request = new UnlockScoreRequest;

    $invalid = Validator::make(['reason' => ''], $request->rules(), $request->messages());
    expect($invalid->fails())->toBeTrue()
        ->and($invalid->errors()->first('reason'))->toBe('Alasan pembukaan kunci nilai wajib diisi.');

    $valid = Validator::make(['reason' => 'Salah ketik nilai butir B1'], $request->rules(), $request->messages());
    expect($valid->fails())->toBeFalse();
});
