<?php

declare(strict_types=1);

use Database\Seeders\Modul2SubmissionDemoSeeder;
use Tests\TestCase;

uses(TestCase::class);

// Temuan demo M06 no. 2 dan 3: username Pembimbing 1 demo sesuai namanya, dan menu Anak Penguji untuk semua dosen.

it('username demo Pembimbing 1 TAIF-1 adalah rosni.panjaitan', function () {
    expect(Modul2SubmissionDemoSeeder::SUPERVISOR_USERNAME)->toBe('rosni.panjaitan');
});

it('menu Anak Penguji dosen tidak lagi bergantung pada penugasan penguji', function () {
    $anak = collect(config('modul1.menu.dosen'))->firstWhere('label', 'Seminar & Sidang')['children'];
    $penguji = collect($anak)->firstWhere('label', 'Anak Penguji');

    expect($penguji['route'])->toBe('m2.examination.index')
        ->and($penguji)->not->toHaveKey('can');
})->uses(TestCase::class);
