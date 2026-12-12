<?php

declare(strict_types=1);

// S-10.6 — Seeder Laravel: urutan DatabaseSeeder, id ContractSampleSeeder = SampleData,
// sequence identity maju (M21), dan implementasi asli memberi hasil yang sama dengan Fake.

use App\Contracts\Modul1\Common\ResourceNotFoundException;
use App\Contracts\Modul1\Fakes;
use App\Contracts\Modul1\Fakes\SampleData as S;
use App\Contracts\Modul1\Timeline\WindowPhase;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Configuration\Services\SnapshotConfigurationReader;
use App\Modules\Modul1\Features\Grouping\Services\DatabaseGroupAccessGate;
use App\Modules\Modul1\Features\MasterData\Services\DatabasePeriodReader;
use App\Modules\Modul1\Features\MasterData\Services\DatabaseRoomReader;
use App\Modules\Modul1\Features\Timeline\Services\WindowService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->seed(DatabaseSeeder::class);
});

it('mengisi peran, prodi, dan pengguna contoh dengan id SampleData', function () {
    expect(DB::table('roles')->pluck('name')->sort()->values()->all())
        ->toBe(['baaf', 'dosen', 'koordinator', 'mahasiswa'])
        ->and(DB::table('study_programs')->orderBy('id')->pluck('code', 'id')->all())
        ->toBe([1 => 'S1IF', 2 => 'S1SI', 3 => 'S1TE']);

    foreach (S::USERS as $id => $u) {
        $user = User::query()->find($id);
        // NIM mahasiswa berhuruf kapital (revisi 9 Des 2026), akun lain sama dengan SampleData.
        expect($user?->username)->toBe($user->account_type === AccountType::Student ? strtoupper($u['username']) : $u['username'])
            ->and($user->hasRole($user->account_type->roleName()))->toBeTrue();
    }

    expect(User::query()->find(S::K1)->account_type)->toBe(AccountType::Coordinator)
        ->and(User::query()->find(S::D1)->account_type)->toBe(AccountType::Lecturer);
});

it('kelompok TAIF-1..4 sesuai skenario §5.3', function () {
    $groups = DB::table('ta_groups')->orderBy('id')->get()->keyBy('id');

    expect($groups->pluck('official_code')->all())->toBe(['TAIF-1', 'TAIF-2', 'TAIF-3', 'TAIF-4'])
        ->and((bool) $groups[3]->is_published)->toBeFalse();

    foreach (S::GROUPS as $groupId => $g) {
        $approvedMoms = DB::table('minutes_of_meetings')->where('ta_group_id', $groupId)->where('status', 'approved')->count();
        expect($approvedMoms)->toBe($g['guidance'])
            ->and(DB::table('group_members')->where('ta_group_id', $groupId)->pluck('student_id')->all())->toBe($g['members']);
    }

    expect(DB::table('group_lecturers')->where('ta_group_id', 4)->whereIn('role', ['examiner_1', 'examiner_2'])->pluck('lecturer_id')->all())
        ->toEqualCanonicalizing([S::D3, S::D4])
        ->and(DB::table('similarity_checks')->where('ta_group_id', 2)->value('status'))->toBe('pending')
        ->and(DB::table('document_submissions')->where('ta_group_id', 3)->distinct()->pluck('status')->all())->toBe(['not_uploaded']);
});

it('sequence identity maju setelah id eksplisit (M21)', function () {
    $userId = DB::table('users')->insertGetId([
        'username' => 'uji.sequence', 'name' => 'Uji', 'account_type' => 'baaf', 'password' => 'x',
    ]);

    expect($userId)->toBeGreaterThan(DB::table('users')->where('username', '<>', 'uji.sequence')->max('id'));
});

it('DatabaseSeeder aman dijalankan ulang', function () {
    $before = DB::table('users')->count();
    $this->seed(DatabaseSeeder::class);

    expect(DB::table('users')->count())->toBe($before);
});

it('PeriodReader asli = Fake', function () {
    $real = app(DatabasePeriodReader::class);
    $fake = new Fakes\FakePeriodReader;

    expect($real->activePeriod(S::STUDY_PROGRAM_ID))->toEqual($fake->activePeriod(S::STUDY_PROGRAM_ID))
        ->and($real->forStudyProgram(S::STUDY_PROGRAM_ID))->toEqual($fake->forStudyProgram(S::STUDY_PROGRAM_ID))
        ->and($real->studyProgram(1))->toEqual($fake->studyProgram(1))
        ->and($real->studyPrograms())->toEqual($fake->studyPrograms());
});

it('GroupAccessGate asli = Fake', function () {
    // Modul2RevisionDemoSeeder (Kelompok 5, dijalankan DatabaseSeeder) menambah Penguji 1/2 ke kelompok contoh 1
    // untuk demo revisi. Baris itu bukan bagian ContractSampleSeeder, jadi dikeluarkan sebelum dibandingkan dengan Fake.
    DB::table('group_lecturers')->whereIn('role', ['examiner_1', 'examiner_2'])
        ->whereIn('ta_group_id', collect(S::GROUPS)->filter(fn (array $g) => ($g['examiners'] ?? []) === [])->keys())
        ->delete();

    // Seeder menulis NIM mahasiswa berhuruf kapital (revisi 9 Des 2026); Fake memakai SampleData apa adanya.
    // Perbandingan isi ringkasan dilakukan dengan username SampleData.
    foreach (S::USERS as $id => $u) {
        DB::table('users')->where('id', $id)->update(['username' => $u['username']]);
    }

    $real = app(DatabaseGroupAccessGate::class);
    $fake = new Fakes\FakeGroupAccessGate;
    $users = [...array_keys(S::USERS), 9999];

    foreach (array_keys(S::GROUPS) as $groupId) {
        expect($real->summary($groupId))->toEqual($fake->summary($groupId));
        foreach ($users as $userId) {
            expect($real->rolesIn($groupId, $userId))->toBe($fake->rolesIn($groupId, $userId))
                ->and($real->isMember($groupId, $userId))->toBe($fake->isMember($groupId, $userId))
                ->and($real->isPrimarySupervisor($groupId, $userId))->toBe($fake->isPrimarySupervisor($groupId, $userId))
                ->and($real->isSecondarySupervisor($groupId, $userId))->toBe($fake->isSecondarySupervisor($groupId, $userId))
                ->and($real->isExaminer($groupId, $userId))->toBe($fake->isExaminer($groupId, $userId))
                ->and($real->isCoordinatorOf($groupId, $userId))->toBe($fake->isCoordinatorOf($groupId, $userId));
        }
    }
    foreach ($users as $userId) {
        expect($real->summariesFor($userId))->toEqual($fake->summariesFor($userId))
            ->and($real->summariesFor($userId, S::PERIOD_ID + 1))->toEqual($fake->summariesFor($userId, S::PERIOD_ID + 1));
    }
    expect($real->rolesIn(999, S::K1))->toBe([])
        ->and(fn () => $real->summary(999))->toThrow(ResourceNotFoundException::class);
});

it('RoomReader asli = Fake', function () {
    $real = app(DatabaseRoomReader::class);
    $fake = new Fakes\FakeRoomReader;

    expect($real->all())->toEqual($fake->all())
        ->and($real->all(activeOnly: false))->toEqual($fake->all(activeOnly: false))
        ->and($real->find(3))->toEqual($fake->find(3))
        ->and($real->find(999))->toBeNull();
});

it('ConfigurationReader asli = Fake', function () {
    $real = app(SnapshotConfigurationReader::class);
    $fake = new Fakes\FakeConfigurationReader;

    foreach (array_keys(S::GROUPS) as $groupId) {
        expect($real->snapshotForGroup($groupId))->toEqual($fake->snapshotForGroup($groupId));
        foreach ([S::STAGE_SEMPRO, S::STAGE_SIDANG] as $stageId) {
            expect($real->requiredDocumentsForStage($groupId, $stageId))
                ->toEqual($fake->requiredDocumentsForStage($groupId, $stageId));
        }
    }
});

it('TimelineWindowService asli = Fake (fase per tahap)', function () {
    $real = app(WindowService::class);
    $fake = new Fakes\FakeTimelineWindowService;
    $now = new DateTimeImmutable;

    foreach (array_keys(S::GROUPS) as $groupId) {
        foreach ([S::STAGE_SEMPRO, S::STAGE_SIDANG] as $stageId) {
            expect($real->windowForStage($groupId, $stageId, $now))->toEqual($fake->windowForStage($groupId, $stageId, $now))
                ->and($real->activitiesForStage($groupId, $stageId))->toEqual($fake->activitiesForStage($groupId, $stageId));
        }
    }

    expect($real->windowForStage(4, S::STAGE_SIDANG, $now)->phase)->toBe(WindowPhase::Extra);
});
