<?php

declare(strict_types=1);

// Optimasi: memo baca per request. Data tidak boleh basi setelah query tulis, dan halaman daftar tidak boleh N+1.

use App\Contracts\Modul1\Configuration\ConfigurationReader;
use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\AccountType;
use App\Modules\Modul1\Contracts\Configuration\ConfigurationSnapshotBuilder;
use App\Modules\Modul1\Contracts\Grouping\GroupReader;
use App\Shared\Support\RequestMemo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    Seed::profile($this->if, $this->period);
    $snap = app(ConfigurationSnapshotBuilder::class)->current($this->if, $this->period)->snapshot;
    $this->groups = [];
    foreach (range(1, 6) as $i) {
        $g = Seed::group($this->if, $this->period, $this->koor->id, $snap, "TAIF-$i");
        $s = Seed::user(AccountType::Student, $this->if);
        DB::table('group_members')->insert(['ta_group_id' => $g, 'student_id' => $s->id, 'is_active' => true, 'joined_at' => now(),
            'ta_registration_id' => Seed::registration($s->id, $this->period, [], 'eligible')]);
        $this->groups[$g] = $s;
    }
});

it('mendeteksi query tulis', function (string $sql, bool $write) {
    expect(RequestMemo::isWrite($sql))->toBe($write);
})->with([
    ['select * from users', false],
    ['  INSERT into x values (1)', true],
    ['update ta_groups set name = ?', true],
    ['delete from topics', true],
    ['with t as (select 1) update x set a = 1', true],
    ['with t as (select 1) select * from t', false],
    ['select pg_advisory_xact_lock(?, ?)', false],
]);

it('ringkasan & hak akses dimemo, lalu segar kembali setelah query tulis apa pun', function () {
    $gate = app(GroupAccessGate::class);
    [$g, $s] = [array_key_first($this->groups), reset($this->groups)];

    expect($gate->summary($g)->currentTitle)->toBeNull()->and($gate->isMember($g, $s->id))->toBeTrue()
        ->and($gate->isCoordinatorOf($g, $this->koor->id))->toBeTrue();
    DB::enableQueryLog();
    $gate->summary($g);
    $gate->isMember($g, $s->id);
    $gate->isCoordinatorOf($g, $this->koor->id);
    expect(DB::getQueryLog())->toHaveCount(0); // semuanya dari memo

    DB::table('ta_groups')->where('id', $g)->update(['current_title' => 'Judul Baru']);
    DB::table('group_members')->where('ta_group_id', $g)->update(['is_active' => false]);
    expect($gate->summary($g)->currentTitle)->toBe('Judul Baru')->and($gate->isMember($g, $s->id))->toBeFalse();
});

it('periode dimemo dan segar setelah diubah', function () {
    $periods = app(PeriodReader::class);
    expect($periods->find($this->period)->name)->not->toBe('Ganti');
    DB::table('academic_periods')->where('id', $this->period)->update(['name' => 'Ganti']);
    expect($periods->find($this->period)->name)->toBe('Ganti');
});

it('halaman daftar: meringkas N kelompok memakai jumlah query tetap (tanpa N+1)', function () {
    $count = function (): int {
        app(RequestMemo::class)->flush();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $gate = app(GroupAccessGate::class);
        foreach (app(GroupReader::class)->groupIdsInProgram($this->if, $this->period) as $id) {
            $gate->summary($id);
            $gate->isCoordinatorOf($id, $this->koor->id);
            app(ConfigurationReader::class)->snapshotForGroup($id);
        }

        return count(DB::getQueryLog());
    };

    $six = $count();
    foreach (range(7, 12) as $i) {
        Seed::group($this->if, $this->period, $this->koor->id, [], "TAIF-$i");
    }
    expect($count())->toBe($six)->and($six)->toBeLessThanOrEqual(8);
});
