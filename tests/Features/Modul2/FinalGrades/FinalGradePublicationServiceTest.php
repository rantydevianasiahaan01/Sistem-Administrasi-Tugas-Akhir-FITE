<?php

declare(strict_types=1);

use App\Contracts\Modul1\Common\RuleViolationException;
use App\Modules\Modul2\Features\FinalGrades\Services\FinalGradePublicationService;
use Tests\TestCase;

// F10.4: aturan finalisasi dan publikasi nilai akhir (tanpa database).
uses(TestCase::class);

function cobaFinalisasi(array $ubah = []): void
{
    (new FinalGradePublicationService)->assertCanFinalize(...array_merge([
        'state' => 'draft', 'finalStageCompleted' => true, 'finalStageName' => 'Sidang TA-II',
        'phasesWithoutAdministration' => [], 'missingComponents' => [], 'configurationErrors' => [], 'hasGradablePhase' => true,
    ], $ubah));
}

it('mengizinkan finalisasi bila semua syarat terpenuhi (AC-F10.4-01)', function (): void {
    cobaFinalisasi();
    expect(true)->toBeTrue();
});

it('menolak finalisasi dan menyebut seluruh syarat yang kurang (AC-F10.4-03)', function (): void {
    try {
        cobaFinalisasi([
            'finalStageCompleted' => false,
            'phasesWithoutAdministration' => ['TA-I', 'TA-II'],
            'missingComponents' => ['TA-II' => ['Nilai Sidang', 'Nilai Bimbingan']],
            'configurationErrors' => ['Total bobot komponen nilai akhir harus 100%.'],
        ]);
        $this->fail('Seharusnya ditolak.');
    } catch (RuleViolationException $e) {
        expect(array_map(fn ($r): string => $r->code, $e->reasons))->toBe([
            'final_stage_not_completed', 'administration_score_missing', 'administration_score_missing', 'grade_component_missing', 'grade_configuration_invalid',
        ])->and(collect($e->reasons)->pluck('message')->implode(' '))
            ->toContain('Kelompok belum menyelesaikan Sidang TA-II.')
            ->toContain('Nilai administrasi TA-I belum terisi')
            ->toContain('Komponen TA-II belum tersedia: Nilai Sidang, Nilai Bimbingan.');
    }
});

it('menolak finalisasi bila tidak ada fase yang direkap atau nilai sudah difinalisasi', function (array $ubah, string $kode): void {
    try {
        cobaFinalisasi($ubah);
        $this->fail('Seharusnya ditolak.');
    } catch (RuleViolationException $e) {
        expect($e->reasons[0]->code)->toBe($kode);
    }
})->with([
    'tanpa fase' => [['hasGradablePhase' => false], 'no_gradable_phase'],
    'sudah difinalisasi' => [['state' => 'finalized'], 'final_grade_already_finalized'],
    'sudah dipublikasikan' => [['state' => 'published'], 'final_grade_already_finalized'],
]);

it('hanya mengizinkan publikasi untuk nilai yang sudah difinalisasi dan belum dipublikasikan', function (): void {
    $rules = new FinalGradePublicationService;

    $rules->assertCanPublish('finalized');

    foreach (['draft' => 'final_grade_not_finalized', 'published' => 'final_grade_already_published'] as $keadaan => $kode) {
        try {
            $rules->assertCanPublish($keadaan);
            $this->fail('Seharusnya ditolak.');
        } catch (RuleViolationException $e) {
            expect($e->reasons[0]->code)->toBe($kode);
        }
    }
});
