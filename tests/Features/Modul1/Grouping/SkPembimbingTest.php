<?php

declare(strict_types=1);

// Grouping S6 — FR-M03-07 (ekspor data SK Pembimbing .xlsx; kelompok yang belum siap dilewati dan
// dilaporkan lewat header X-Skipped-Groups). Acuan: Route API v3 §7.3 `GET /exports/supervisor-sk`.

use App\Models\AccountType;
use App\Modules\Modul1\Features\Grouping\Livewire\SupervisorSk;
use App\Shared\Spreadsheet\SpreadsheetReader;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

/** Kelompok dengan anggota + P1 (+P2), opsional dipublikasikan. */
function skGroup(object $t, string $name, array $students, ?int $p1, ?int $p2 = null, bool $published = true, ?int $period = null, ?int $program = null): int
{
    $g = Seed::group($program ?? $t->if, $period ?? $t->period, $t->koor->id, ['version' => 1], $name);
    foreach ($students as $s) {
        DB::table('group_members')->insert([
            'ta_group_id' => $g, 'student_id' => $s->id, 'is_active' => true, 'joined_at' => now(),
            'ta_registration_id' => Seed::registration($s->id, $period ?? $t->period, [], 'eligible'),
        ]);
    }
    foreach (array_filter(['supervisor_1' => $p1, 'supervisor_2' => $p2]) as $role => $id) {
        DB::table('group_lecturers')->insert([
            'ta_group_id' => $g, 'lecturer_id' => $id, 'role' => $role, 'assigned_by' => $t->koor->id,
            'assigned_at' => now(), 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
    DB::table('ta_groups')->where('id', $g)->update([
        'current_title' => "Judul $name", 'is_published' => $published, 'published_at' => $published ? now() : null,
    ]);

    return $g;
}

/** @return list<array<string, string>> isi .xlsx yang diunduh (header dinormalkan huruf kecil + garis bawah) */
function skRows(TestResponse $res): array
{
    $path = $res->baseResponse->getFile()->getPathname();

    return array_map(fn ($r) => $r['values'], app(SpreadsheetReader::class)->read($path, 'xlsx'));
}

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->period = Seed::period($this->if);
    $this->oldPeriod = (int) DB::table('academic_periods')->insertGetId([ // semester lain: UNIQUE (prodi, nama, semester)
        'study_program_id' => $this->if, 'name' => '2025/2026', 'semester' => 'even', 'start_date' => '2026-02-01',
        'end_date' => '2026-06-30', 'status' => 'inactive', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->periodTe = Seed::period($this->te);

    $this->koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if, '19800101');
    $this->dosen2 = Seed::user(AccountType::Lecturer, $this->if, '19850202');
    DB::table('users')->where('id', $this->dosen->id)->update(['name' => 'Dr. Andi']);
    DB::table('users')->where('id', $this->dosen2->id)->update(['name' => 'Dr. Budi']);
    $this->mhs = [];
    foreach (['11s21001', '11s21002', '11s21003', '11s21004'] as $nim) {
        $this->mhs[] = Seed::user(AccountType::Student, $this->if, $nim);
    }
    DB::table('users')->where('id', $this->mhs[0]->id)->update(['name' => 'Ani', 'class' => '13IF1']);

    $this->g1 = skGroup($this, 'TAIF-1', [$this->mhs[0], $this->mhs[1]], $this->dosen->id, $this->dosen2->id);
    $this->g2 = skGroup($this, 'TAIF-2', [$this->mhs[2]], $this->dosen2->id);
    $this->g3 = skGroup($this, 'TAIF-3', [$this->mhs[3]], $this->dosen->id, null, false);   // belum dipublikasikan
    $this->g4 = skGroup($this, 'TAIF-4', [], $this->dosen->id);                               // tanpa anggota
});

describe('GET /exports/supervisor-sk (FR-M03-07)', function () {
    it('Koordinator: periode aktif prodinya; satu baris per mahasiswa; kelompok belum siap dilaporkan (AC1–AC2)', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);

        $res = $this->get('/api/v1/exports/supervisor-sk')->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertHeader('X-Skipped-Groups', 'TAIF-3,TAIF-4')
            ->assertHeader('X-Exported-Groups', '2')
            ->assertDownload('Data_SK_Pembimbing_IF_2026_2027_Ganjil.xlsx');

        $rows = skRows($res);
        expect($rows)->toHaveCount(3)
            ->and($rows[0])->toMatchArray([
                'no' => '1', 'kode_kelompok' => 'TAIF-1', 'nim' => '11s21001', 'nama_mahasiswa' => 'Ani', 'kelas' => '13IF1',
                'judul_ta' => 'Judul TAIF-1', 'nip_kode_pembimbing_1' => '19800101', 'pembimbing_1' => 'Dr. Andi',
                'nip_kode_pembimbing_2' => '19850202', 'pembimbing_2' => 'Dr. Budi',
            ])
            ->and($rows[1]['nim'])->toBe('11s21002')
            ->and($rows[2])->toMatchArray(['kode_kelompok' => 'TAIF-2', 'pembimbing_1' => 'Dr. Budi', 'pembimbing_2' => '']);
    });

    it('BAAF: wajib period_id, boleh prodi mana pun; Koordinator prodi lain 403; periode tidak ada 404', function () {
        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->getJson('/api/v1/exports/supervisor-sk')->assertUnprocessable()->assertJsonValidationErrors('period_id');
        $this->get("/api/v1/exports/supervisor-sk?period_id={$this->period}")->assertOk()->assertHeader('X-Exported-Groups', '2');
        $this->getJson('/api/v1/exports/supervisor-sk?period_id=999999')->assertNotFound();

        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->getJson("/api/v1/exports/supervisor-sk?period_id={$this->period}")->assertForbidden();

        foreach ([$this->dosen, $this->mhs[0]] as $u) {
            Sanctum::actingAs($u, ['modul1:*']);
            $this->getJson("/api/v1/exports/supervisor-sk?period_id={$this->period}")->assertForbidden();
        }
    });

    it('tanpa kelompok yang siap = 409 no_published_groups; pembimbing lama yang dicabut tidak ikut', function () {
        Sanctum::actingAs($this->koor, ['modul1:*']);
        $this->getJson("/api/v1/exports/supervisor-sk?period_id={$this->oldPeriod}")->assertConflict()
            ->assertJsonPath('reasons.0.code', 'no_published_groups');

        // Pembimbing 2 TAIF-1 dicabut → kolom Pembimbing 2 kosong.
        DB::table('group_lecturers')->where('ta_group_id', $this->g1)->where('role', 'supervisor_2')
            ->update(['is_active' => false, 'revoked_at' => now()]);
        $rows = skRows($this->get('/api/v1/exports/supervisor-sk')->assertOk());
        expect($rows[0]['pembimbing_2'])->toBe('');

        // Pembimbing 1 dicabut → kelompok dilewati.
        DB::table('group_lecturers')->where('ta_group_id', $this->g2)->where('role', 'supervisor_1')
            ->update(['is_active' => false, 'revoked_at' => now()]);
        $this->get('/api/v1/exports/supervisor-sk')->assertOk()->assertHeader('X-Skipped-Groups', 'TAIF-2,TAIF-3,TAIF-4');
    });
});

describe('halaman /sk-pembimbing', function () {
    it('Koordinator dan BAAF membuka halaman + unduh web; lainnya 403', function () {
        $this->actingAs($this->koor)->get('/sk-pembimbing')->assertOk()->assertSee('Data SK Pembimbing');
        $this->actingAs($this->baaf)->get('/sk-pembimbing')->assertOk();
        $this->actingAs($this->dosen)->get('/sk-pembimbing')->assertForbidden();
        $this->actingAs($this->mhs[0])->get('/sk-pembimbing')->assertForbidden();

        $this->actingAs($this->koor)->get("/sk-pembimbing/unduh?period_id={$this->period}")->assertOk()
            ->assertHeader('X-Skipped-Groups', 'TAIF-3,TAIF-4');
        $this->actingAs($this->koorTe)->get("/sk-pembimbing/unduh?period_id={$this->period}")->assertForbidden();
    });

    it('Livewire: pratinjau baris + kelompok dilewati + tautan unduh dan pengumuman; BAAF memilih prodi', function () {
        Livewire::actingAs($this->koor)->test(SupervisorSk::class)
            ->assertSet('studyProgramId', $this->if)
            ->assertSet('periodId', $this->period)
            ->assertSee('2 kelompok · 3 mahasiswa siap diekspor')
            ->assertSee('TAIF-3 (TAIF-3): Pembimbing belum dipublikasikan')
            ->assertSee('TAIF-4 (TAIF-4): Tidak ada anggota aktif')
            ->assertSee('Judul TAIF-1')
            ->assertSee('Unduh .xlsx')
            ->assertSee(route('m1.supervisors.sk.download', ['period_id' => $this->period]), false)
            ->set('periodId', $this->oldPeriod)
            ->assertSee('Belum ada data SK')
            ->assertDontSee('Unduh .xlsx');

        // Koordinator tidak bisa berpindah ke prodi/periode lain.
        Livewire::actingAs($this->koor)->test(SupervisorSk::class)->set('studyProgramId', $this->te)->assertForbidden();
        Livewire::actingAs($this->koor)->test(SupervisorSk::class)->set('periodId', $this->periodTe)->assertForbidden();

        Livewire::actingAs($this->baaf)->test(SupervisorSk::class)
            ->set('studyProgramId', $this->te)
            ->assertSet('periodId', $this->periodTe)
            ->assertSee('Belum ada data SK')
            ->set('studyProgramId', $this->if)
            ->assertSet('periodId', $this->period)
            ->assertSee('3 mahasiswa siap diekspor');
    });
});
