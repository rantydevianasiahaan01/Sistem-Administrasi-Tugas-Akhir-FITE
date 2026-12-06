<?php

declare(strict_types=1);

// Kesetaraan Fake vs implementasi asli (S-8.7, M23; Spesifikasi Kontrak v1.0 §5.4).
//
// Setiap skenario dijalankan dua kali: terhadap Fake (data SampleData, tanpa database) dan terhadap
// implementasi asli di atas ContractSampleSeeder (id yang sama). Bila implementasi asli belum terikat,
// kasus 'real' dilewati. Perbandingan untuk PeriodReader, RoomReader, GroupAccessGate,
// ConfigurationReader, dan TimelineWindowService ada di tests/Features/Modul1/Seeders/ContractSampleSeederTest.php.

use App\Contracts\Modul1\Documents\DocumentReader;
use App\Contracts\Modul1\Documents\SubmissionStatus;
use App\Contracts\Modul1\Examiners\ExaminerAssignmentService;
use App\Contracts\Modul1\Examiners\ExaminerCandidateProvider;
use App\Contracts\Modul1\Examiners\ExaminerConflictException;
use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Contracts\Modul1\Progress\ProgressReader;
use App\Contracts\Modul1\Readiness\ReadinessService;
use Database\Seeders\ContractSampleSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StudyProgramSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

/**
 * @template T of object
 *
 * @param  class-string<T>  $contract
 * @return T
 */
function contractImpl(string $contract, string $impl): object
{
    $fake = 'App\Contracts\Modul1\Fakes\Fake'.class_basename($contract);

    if ($impl === 'fake') {
        return new $fake;
    }

    $real = app($contract);
    if ($real instanceof $fake) {
        test()->markTestSkipped('Implementasi asli '.class_basename($contract).' belum terikat.');
    }

    // Hanya skenario §5.3 (id SampleData). DatabaseSeeder juga menjalankan seeder demo (DemoUserSeeder,
    // demo Modul 2) yang menambah dosen dan penugasan di luar skenario.
    test()->seed([RoleSeeder::class, StudyProgramSeeder::class, ContractSampleSeeder::class]);

    return app($contract);
}

$impls = ['fake', 'real'];

describe('ExaminerCandidateProvider', function () use ($impls) {
    it('calon penguji TAIF-1 = dosen prodi tanpa pembimbingnya, urut nama', function (string $impl) {
        $candidates = contractImpl(ExaminerCandidateProvider::class, $impl)->candidatesFor(1);

        expect(array_map(fn ($c) => $c->lecturerId, $candidates))->toEqualCanonicalizing([S::D3, S::D4])
            ->and(array_map(fn ($c) => $c->name, $candidates))
            ->toBe(collect($candidates)->pluck('name')->sort()->values()->all());
    })->with($impls);

    it('beban uji aktif D3 = 1 (penguji TAIF-4)', function (string $impl) {
        $d3 = collect(contractImpl(ExaminerCandidateProvider::class, $impl)->candidatesFor(1))->firstWhere('lecturerId', S::D3);

        expect($d3->activeExaminingCount)->toBe(1);
    })->with($impls);
});

describe('ExaminerAssignmentService', function () use ($impls) {
    it('menolak pembimbing kelompok sebagai penguji (BR-33)', function (string $impl) {
        $service = contractImpl(ExaminerAssignmentService::class, $impl);

        expect(fn () => $service->assign(groupId: 1, examiner1Id: S::D1, examiner2Id: S::D3, actorId: S::K1))
            ->toThrow(ExaminerConflictException::class);
    })->with($impls);

    it('penguji TAIF-4 terbaca D3 dan D4', function (string $impl) {
        $assignment = contractImpl(ExaminerAssignmentService::class, $impl)->current(4);

        expect($assignment?->examiner1Id)->toBe(S::D3)
            ->and($assignment?->examiner2Id)->toBe(S::D4);
    })->with($impls);
});

describe('ReadinessService', function () use ($impls) {
    it('TAIF-1 siap maju Sempro', function (string $impl) {
        $r = contractImpl(ReadinessService::class, $impl)->evaluate(1, S::STAGE_SEMPRO);

        expect($r->ready)->toBeTrue()
            ->and($r->reasons)->toBe([])
            ->and(array_map(fn ($m) => $m->studentId, $r->members))->toEqualCanonicalizing(S::GROUPS[1]['members']);
    })->with($impls);

    it('TAIF-2 belum siap: bimbingan 6 dari 8', function (string $impl) {
        $r = contractImpl(ReadinessService::class, $impl)->evaluate(2, S::STAGE_SEMPRO);

        expect($r->ready)->toBeFalse()
            ->and(array_map(fn ($x) => $x->code, $r->reasons))->toContain('guidance_minimum');
    })->with($impls);

    it('TAIF-3 belum siap: pembimbing belum dipublikasikan', function (string $impl) {
        $r = contractImpl(ReadinessService::class, $impl)->evaluate(3, S::STAGE_SEMPRO);

        expect($r->ready)->toBeFalse()
            ->and(array_map(fn ($x) => $x->code, $r->reasons))->toContain('supervisors_not_published');
    })->with($impls);
});

describe('DocumentReader', function () use ($impls) {
    it('TAIF-1: dokumen Sempro ada dan disetujui', function (string $impl) {
        $docs = contractImpl(DocumentReader::class, $impl)->forStage(1, S::STAGE_SEMPRO);

        expect($docs)->not->toBeEmpty()
            ->and(collect($docs)->every(fn ($d) => $d->status === SubmissionStatus::Approved))->toBeTrue();
    })->with($impls);

    it('TAIF-3: dokumen Sempro belum diunggah', function (string $impl) {
        $docs = contractImpl(DocumentReader::class, $impl)->forStage(3, S::STAGE_SEMPRO);

        expect($docs)->not->toBeEmpty()
            ->and(collect($docs)->every(fn ($d) => $d->status === SubmissionStatus::NotUploaded))->toBeTrue();
    })->with($impls);

    it('kelompok tidak dikenal = []', function (string $impl) {
        expect(contractImpl(DocumentReader::class, $impl)->forStage(999, S::STAGE_SEMPRO))->toBe([]);
    })->with($impls);
});

describe('ProgressReader', function () use ($impls) {
    it('mahasiswa M1 melihat kemajuan TAIF-1 (bimbingan 8)', function (string $impl) {
        $p = contractImpl(ProgressReader::class, $impl)->forStudent(S::M1);

        expect($p?->groupId)->toBe(1)
            ->and($p?->officialCode)->toBe('TAIF-1')
            ->and($p?->supervisorsPublished)->toBeTrue()
            ->and($p?->guidance->validCount)->toBe(8);
    })->with($impls);

    it('Koordinator prodi melihat TAIF-1..4; prodi lain kosong', function (string $impl) {
        $reader = contractImpl(ProgressReader::class, $impl);

        expect(array_map(fn ($p) => $p->groupId, $reader->forCoordinator(S::STUDY_PROGRAM_ID)))->toEqualCanonicalizing([1, 2, 3, 4])
            ->and($reader->forCoordinator(S::STUDY_PROGRAM_ID + 1))->toBe([]);
    })->with($impls);

    it('dosen D3 melihat TAIF-4 (penguji)', function (string $impl) {
        $groups = array_map(fn ($p) => $p->groupId, contractImpl(ProgressReader::class, $impl)->forLecturer(S::D3));

        expect($groups)->toContain(4);
    })->with($impls);
});
