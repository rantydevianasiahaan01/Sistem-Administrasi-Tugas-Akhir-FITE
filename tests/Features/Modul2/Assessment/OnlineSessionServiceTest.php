<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\Assessment\Services\OnlineSessionService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// F08.10: aturan tautan rekaman sidang daring (tanpa database).
uses(TestCase::class);

it('menerima tautan rekaman https setelah sidang dilaksanakan dan memangkas spasi (AC-F08.10-02)', function (): void {
    $rules = new OnlineSessionService;

    expect($rules->prepareRecording(true, true, '  https://zoom.us/rec/share/abc123  '))->toBe('https://zoom.us/rec/share/abc123')
        ->and($rules->prepareRecording(true, true, 'http://drive.example.ac.id/rekaman?id=7'))->toBe('http://drive.example.ac.id/rekaman?id=7');
});

it('menganggap tautan kosong sebagai penghapusan rekaman', function (): void {
    expect((new OnlineSessionService)->prepareRecording(true, false, '   '))->toBeNull()
        ->and((new OnlineSessionService)->prepareRecording(true, true, null))->toBeNull();
});

it('menolak tautan rekaman yang tidak valid (AC-F08.10-03)', function (string $tautan): void {
    expect(fn () => (new OnlineSessionService)->prepareRecording(true, true, $tautan))->toThrow(ValidationException::class);
})->with([
    'bukan URL' => ['rekaman sidang'],
    'tanpa skema' => ['zoom.us/rec/abc'],
    'skema ftp' => ['ftp://zoom.us/rec/abc'],
    'skema javascript' => ['javascript:alert(1)'],
    'tanpa nama domain' => ['https://localhost/rec'],
    'mengandung spasi' => ['https://zoom.us/rec/a b'],
    'lebih dari 500 karakter' => ['https://zoom.us/rec/'.str_repeat('a', 500)],
]);

it('menolak tautan rekaman sebelum sidang dilaksanakan', function (): void {
    try {
        (new OnlineSessionService)->prepareRecording(true, false, 'https://zoom.us/rec/abc');
        $this->fail('Seharusnya ditolak.');
    } catch (ValidationException $e) {
        expect($e->errors()['recording_url'][0])->toBe('Tautan rekaman baru dapat disimpan setelah sidang dilaksanakan.');
    }
});

it('menolak rekaman untuk jadwal tanpa tautan Zoom', function (): void {
    try {
        (new OnlineSessionService)->prepareRecording(false, true, 'https://zoom.us/rec/abc');
        $this->fail('Seharusnya ditolak.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe('schedule_not_online');
    }
});
