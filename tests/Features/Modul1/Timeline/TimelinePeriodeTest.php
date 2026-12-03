<?php

declare(strict_types=1);

// T4-35 — Timeline periode: minggu 1–22, jendela Normal/Tambahan, input manual, impor .xlsx/.csv,
// tampilan MHS/BAAF, kontrak TimelineWindowService (FR-M01-03 AC1–AC6).

use App\Contracts\Modul1\Timeline\TimelineWindowService;
use App\Contracts\Modul1\Timeline\WindowClosedException;
use App\Contracts\Modul1\Timeline\WindowPhase;
use App\Models\AccountType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);            // mulai Senin 2026-08-17
    $this->periodTe = Seed::period($this->te);
    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
    $this->mhsTe = Seed::user(AccountType::Student, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->sempro = Seed::stage($this->if, $this->period, 'Seminar Proposal');
    $this->base = "/api/v1/config/study-programs/{$this->if}/periods/{$this->period}/timeline";
});

function csvUpload(string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'tl').'.csv';
    file_put_contents($path, $content);

    return new UploadedFile($path, 'timeline.csv', 'text/csv', null, true);
}

it('minggu 1–22 terhitung otomatis dari tanggal mulai periode (AC1)', function () {
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->getJson($this->base)->assertOk()
        ->assertJsonCount(22, 'data.weeks')
        ->assertJsonPath('data.weeks.0', ['week' => 1, 'start' => '2026-08-17', 'end' => '2026-08-23'])
        ->assertJsonPath('data.weeks.21.start', '2027-01-11')
        ->assertJsonPath('data.can_edit', true);
});

it('kegiatan TA tanpa tanggal memakai jendela Normal = minggunya; Tambahan disimpan (AC1)', function () {
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->postJson("{$this->base}/activities", [
        'name' => 'Pengumpulan Proposal', 'activity_type' => 'ta_activity', 'week_number' => 10, 'stage_id' => $this->sempro,
        'extra_open_at' => '2026-10-26 08:00', 'extra_close_at' => '2026-10-28 23:59',
    ])->assertCreated()
        ->assertJsonPath('data.normal_open_at', '2026-10-19T00:00:00+07:00')
        ->assertJsonPath('data.normal_close_at', '2026-10-25T23:59:59+07:00')
        ->assertJsonPath('data.extra_close_at', '2026-10-28T23:59:00+07:00');
});

it('tutup < buka, Tambahan tanpa pasangan, atau tahap prodi lain → 422 (AC3)', function () {
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $stageTe = Seed::stage($this->te, $this->periodTe, 'Sempro TE');

    $this->postJson("{$this->base}/activities", ['name' => 'X', 'activity_type' => 'ta_activity', 'week_number' => 3,
        'normal_open_at' => '2026-09-05 08:00', 'normal_close_at' => '2026-09-01 08:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('normal_close_at');
    $this->postJson("{$this->base}/activities", ['name' => 'X', 'activity_type' => 'ta_activity', 'week_number' => 3,
        'extra_open_at' => '2026-09-10 08:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('extra_open_at');
    $this->postJson("{$this->base}/activities", ['name' => 'X', 'activity_type' => 'ta_activity', 'week_number' => 3, 'stage_id' => $stageTe])
        ->assertUnprocessable()->assertJsonValidationErrors('stage_id');
});

it('impor .csv: baris valid tersimpan, baris salah ditolak dengan nomor dan alasan (AC2, AC3)', function () {
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $csv = "Nama Kegiatan;Tipe;Minggu;Tahap;Buka Normal;Tutup Normal;Buka Tambahan;Tutup Tambahan\n"
        ."Pengumpulan Proposal;ta_activity;10;Seminar Proposal;2026-10-19 08:00;2026-10-25 23:59;2026-10-26 08:00;2026-10-28 23:59\n"
        ."Libur Natal;info;19;;2026-12-25;2026-12-26;;\n"
        ."Salah tanggal;ta_activity;11;;2026-11-05;2026-11-01;;\n"
        ."Tahap asing;ta_activity;12;Sidang Akhir;;;;\n"
        .";ta_activity;abc;;;;;\n";

    $res = $this->post("{$this->base}/import", ['file' => csvUpload($csv)], ['Accept' => 'application/json'])->assertOk();

    expect($res->json('data.imported'))->toBe(2)
        ->and(collect($res->json('data.rejected'))->pluck('row')->all())->toBe([4, 5, 6])
        ->and($res->json('data.rejected.0.reasons.0'))->toContain('tutup Normal')
        ->and($res->json('data.rejected.1.reasons.0'))->toContain('Sidang Akhir')
        ->and(DB::table('timeline_activities')->where('academic_period_id', $this->period)->count())->toBe(2);
});

it('impor mode replace mengganti seluruh kegiatan periode', function () {
    Sanctum::actingAs($this->koor, ['modul1:*']);
    $this->postJson("{$this->base}/activities", ['name' => 'Lama', 'activity_type' => 'info', 'week_number' => 1])->assertCreated();
    $csv = "nama_kegiatan,tipe,minggu\nBaru,info,2\n";
    $this->post("{$this->base}/import", ['file' => csvUpload($csv), 'mode' => 'replace'], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('data.imported', 1);
    expect(DB::table('timeline_activities')->pluck('name')->all())->toBe(['Baru']);
});

it('mahasiswa melihat timeline prodinya tanpa tombol ubah; prodi lain 403 (AC4)', function () {
    Sanctum::actingAs($this->mhs, ['modul1:*']);
    $this->getJson($this->base)->assertOk()->assertJsonPath('data.can_edit', false);
    $this->getJson('/api/v1/timeline')->assertOk()->assertJsonPath('data.period_id', $this->period);

    Sanctum::actingAs($this->mhsTe, ['modul1:*']);
    $this->getJson($this->base)->assertForbidden();
});

it('BAAF melihat timeline semua prodi, baca saja (AC4)', function () {
    Sanctum::actingAs($this->baaf, ['modul1:*']);
    $this->getJson('/api/v1/timelines')->assertOk()
        ->assertJsonCount(2, 'data')->assertJsonPath('meta.can_edit', false);
    $this->getJson($this->base)->assertOk()->assertJsonPath('data.can_edit', false);
});

it('BAAF, mahasiswa, atau Koordinator prodi lain yang mengubah/mengimpor → 403 (AC6)', function () {
    $koorTe = Seed::user(AccountType::Coordinator, $this->te);
    foreach ([$this->baaf, $this->mhs, $koorTe] as $u) {
        Sanctum::actingAs($u, ['modul1:*']);
        $this->postJson("{$this->base}/activities", ['name' => 'X', 'activity_type' => 'info', 'week_number' => 1])->assertForbidden();
        $this->post("{$this->base}/import", ['file' => csvUpload("nama_kegiatan\nX\n")], ['Accept' => 'application/json'])->assertForbidden();
    }
});

it('TimelineWindowService: fase Normal/Tambahan/tutup dan assertOpen (kontrak Modul 2, AC5)', function () {
    DB::table('timeline_activities')->insert([
        'academic_period_id' => $this->period, 'stage_id' => $this->sempro, 'activity_type' => 'ta_activity',
        'name' => 'Pengumpulan Proposal', 'week_number' => 10,
        'normal_open_at' => '2026-10-19 00:00:00+07', 'normal_close_at' => '2026-10-25 23:59:59+07',
        'extra_open_at' => '2026-10-26 08:00:00+07', 'extra_close_at' => '2026-10-28 23:59:59+07',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $group = Seed::group($this->if, $this->period, $this->koor->id, ['version' => 1, 'stages' => []]);
    $svc = app(TimelineWindowService::class);
    $at = fn (string $t) => new DateTimeImmutable($t);

    expect($svc->windowForStage($group, $this->sempro, $at('2026-10-18 12:00+07:00'))->phase)->toBe(WindowPhase::NotOpen)
        ->and($svc->windowForStage($group, $this->sempro, $at('2026-10-20 12:00+07:00'))->phase)->toBe(WindowPhase::Normal)
        ->and($svc->windowForStage($group, $this->sempro, $at('2026-10-27 12:00+07:00'))->phase)->toBe(WindowPhase::Extra)
        ->and($svc->isOpen($group, $this->sempro, $at('2026-10-29 00:00+07:00')))->toBeFalse()
        ->and($svc->between($this->period, $at('2026-10-01'), $at('2026-10-31')))->toHaveCount(1);

    expect(fn () => $svc->assertOpen($group, $this->sempro, $at('2026-10-30 00:00+07:00')))
        ->toThrow(WindowClosedException::class, 'sudah ditutup');
});
