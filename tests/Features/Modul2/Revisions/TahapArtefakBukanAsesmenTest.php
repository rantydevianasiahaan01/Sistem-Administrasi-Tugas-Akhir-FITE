<?php

declare(strict_types=1);

use App\Modules\Modul2\Features\Assessment\Services\ExamRoomWorkspace;
use App\Modules\Modul2\Features\Revisions\Services\RevisionWorkspace;
use Database\Seeders\Modul2GraduationDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// Tahap checklist "Artefak Akhir" (M11) bukan kegiatan asesmen: tidak muncul sebagai tab tahap dan tidak menjadi kegiatan terakhir.
uses(TestCase::class, DatabaseTransactions::class);

it('tahap Artefak Akhir tidak masuk daftar tahap asesmen Ruang Ujian dan Revisi', function (): void {
    $k = RevisiKelompok::buat();
    $grup = DB::table('ta_groups')->where('id', $k['groupId'])->first(['study_program_id', 'academic_period_id']);
    Modul2GraduationDemoSeeder::checklist((int) $grup->study_program_id, (int) $grup->academic_period_id);

    $tahap = array_column(app(ExamRoomWorkspace::class)->stages($k['groupId']), 'name');
    $revisi = array_column(app(RevisionWorkspace::class)->stageOverview($k['groupId']), 'name');

    expect($tahap)->toBe(['Seminar Proposal', 'Sidang TA-I', 'Seminar Hasil', 'Sidang TA-II'])
        ->and($revisi)->not->toContain('Artefak Akhir');
});
