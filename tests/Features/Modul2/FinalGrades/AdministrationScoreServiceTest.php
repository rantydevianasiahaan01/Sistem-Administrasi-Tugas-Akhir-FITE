<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\FinalGrades\Services\AdministrationScoreService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

// F10.1: aturan input nilai administrasi (tanpa database).
uses(TestCase::class);

function siapkanNilaiAdministrasi(array $skor, array $catatan = [], bool $selesai = true, bool $terkonfigurasi = true, bool $final = false, array $mahasiswa = [1, 2]): array
{
    return (new AdministrationScoreService)->prepare($selesai, $terkonfigurasi, $final, $mahasiswa, $skor, $catatan);
}

it('menerima skor 0 sampai 100 beserta catatan opsional (AC-F10.1-01)', function (): void {
    $hasil = siapkanNilaiAdministrasi([1 => '85', 2 => '82,456'], [1 => '  Berkas lengkap.  ', 2 => '']);

    expect($hasil)->toHaveCount(2)
        ->and($hasil[0]->studentId)->toBe(1)->and($hasil[0]->score)->toBe(85.0)->and($hasil[0]->note)->toBe('Berkas lengkap.')
        ->and($hasil[1]->score)->toBe(82.46)->and($hasil[1]->note)->toBeNull();

    expect(siapkanNilaiAdministrasi([1 => 0, 2 => 100]))->toHaveCount(2);
});

it('menolak skor kosong, bukan angka, atau di luar rentang (AC-F10.1-02)', function (array $skor, string $kunci): void {
    try {
        siapkanNilaiAdministrasi($skor);
        $this->fail('Seharusnya ditolak.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey($kunci);
    }
})->with([
    'di atas 100' => [[1 => 100.01, 2 => 80], 'scores.1'],
    'negatif' => [[1 => 80, 2 => -1], 'scores.2'],
    'kosong' => [[1 => '', 2 => 80], 'scores.1'],
    'tidak diisi' => [[1 => 80], 'scores.2'],
    'bukan angka' => [[1 => 'delapan puluh', 2 => 80], 'scores.1'],
]);

it('menolak catatan lebih dari 500 karakter', function (): void {
    expect(fn () => siapkanNilaiAdministrasi([1 => 80, 2 => 80], [2 => str_repeat('a', 501)]))->toThrow(ValidationException::class);
});

it('menolak bila syarat belum terpenuhi atau nilai akhir sudah difinalisasi', function (array $keadaan, string $kode): void {
    try {
        siapkanNilaiAdministrasi([1 => 80, 2 => 80], [], ...$keadaan);
        $this->fail('Seharusnya ditolak.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe($kode);
    }
})->with([
    'kegiatan terakhir belum selesai' => [['selesai' => false], 'final_stage_not_completed'],
    'rubrik belum dikonfigurasi' => [['terkonfigurasi' => false], 'administration_rubric_missing'],
    'sudah difinalisasi (AC-F10.1-03)' => [['final' => true], 'final_grade_finalized'],
    'tanpa mahasiswa aktif' => [['mahasiswa' => []], 'no_active_student'],
]);
