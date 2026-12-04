<?php

declare(strict_types=1);

// MasterData — FR-M00-04: prodi, periode akademik (satu aktif per prodi, AC3; BAAF tidak
// boleh mengubah, AC4), ruangan (BAAF), kontrak RoomReader, dan halaman Livewire.
// Acuan: Route API v3 §4.3, §4.6.

use App\Contracts\Modul1\MasterData\RoomReader;
use App\Models\AccountType;
use App\Modules\Modul1\Features\MasterData\Livewire\Periods;
use App\Modules\Modul1\Features\MasterData\Livewire\Rooms;
use App\Modules\Modul1\Features\MasterData\Models\AcademicPeriod;
use App\Modules\Modul1\Features\MasterData\Models\Room;
use App\Modules\Modul1\Features\MasterData\Services\DatabaseRoomReader;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->te = Seed::program('TE');
    $this->koorIf = Seed::user(AccountType::Coordinator, $this->if);
    $this->koorTe = Seed::user(AccountType::Coordinator, $this->te);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
});

function periodBody(array $override = []): array
{
    return $override + ['name' => '2026/2027', 'semester' => 'odd', 'start_date' => '2026-08-17', 'end_date' => '2027-01-15'];
}

describe('prodi', function () {
    it('semua peran boleh melihat daftar prodi aktif', function () {
        Sanctum::actingAs($this->mhs, ['modul1:*']);

        $codes = collect($this->getJson('/api/v1/study-programs')->assertOk()->json('data'))->pluck('code');
        expect($codes)->toContain('IF', 'TE');
    });
});

describe('periode akademik', function () {
    it('Koordinator membuat periode prodinya sebagai draf (201)', function () {
        Sanctum::actingAs($this->koorIf, ['modul1:*']);

        $this->postJson('/api/v1/academic-periods', periodBody())
            ->assertCreated()
            ->assertJsonPath('data.study_program_id', $this->if)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.semester_label', 'Ganjil')
            ->assertJsonPath('data.start_date', '2026-08-17');
    });

    it('validasi: tanggal selesai sebelum mulai, nama salah format, semester tidak dikenal → 422', function () {
        Sanctum::actingAs($this->koorIf, ['modul1:*']);

        $this->postJson('/api/v1/academic-periods', periodBody(['end_date' => '2026-08-01', 'name' => '2026', 'semester' => 'pendek']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date', 'name', 'semester'])
            ->assertJsonPath('errors.end_date.0', 'Tanggal selesai harus setelah tanggal mulai.');
    });

    it('nama + semester ganda di prodi yang sama → 409', function () {
        Sanctum::actingAs($this->koorIf, ['modul1:*']);
        $this->postJson('/api/v1/academic-periods', periodBody())->assertCreated();

        $this->postJson('/api/v1/academic-periods', periodBody())
            ->assertConflict()->assertJsonPath('reasons.0.code', 'period_duplicate');
    });

    it('Koordinator tidak bisa membuat periode untuk prodi lain; BAAF tidak bisa membuat (AC4) → 403', function () {
        Sanctum::actingAs($this->koorIf, ['modul1:*']);
        $this->postJson('/api/v1/academic-periods', periodBody(['study_program_id' => $this->te]))->assertForbidden();

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->postJson('/api/v1/academic-periods', periodBody(['study_program_id' => $this->if]))->assertForbidden();
    });

    it('BAAF tidak bisa mengubah periode (AC4) → 403; Koordinator prodi lain → 403', function () {
        $period = Seed::period($this->if, 'draft');

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->putJson("/api/v1/academic-periods/$period", periodBody(['name' => '2027/2028']))->assertForbidden();

        Sanctum::actingAs($this->koorTe, ['modul1:*']);
        $this->putJson("/api/v1/academic-periods/$period", periodBody(['name' => '2027/2028']))->assertForbidden();

        Sanctum::actingAs($this->koorIf, ['modul1:*']);
        $this->putJson("/api/v1/academic-periods/$period", periodBody(['name' => '2027/2028']))
            ->assertOk()->assertJsonPath('data.name', '2027/2028');
    });

    it('aktivasi: periode kedua di prodi yang sama → 409 (AC3); setelah nonaktifkan yang lama → berhasil', function () {
        $lama = Seed::period($this->if, 'active');
        $baru = AcademicPeriod::query()->create(periodBody(['study_program_id' => $this->if, 'name' => '2027/2028']))->id;
        Sanctum::actingAs($this->koorIf, ['modul1:*']);

        $this->postJson("/api/v1/academic-periods/$baru/activate")
            ->assertConflict()->assertJsonPath('reasons.0.code', 'active_period_exists');

        $this->postJson("/api/v1/academic-periods/$lama/deactivate")->assertOk()->assertJsonPath('data.status', 'inactive');
        $this->postJson("/api/v1/academic-periods/$baru/activate")->assertOk()->assertJsonPath('data.status', 'active');
    });

    it('periode aktif di prodi lain tidak menghalangi aktivasi', function () {
        Seed::period($this->te, 'active');
        $period = Seed::period($this->if, 'draft');
        Sanctum::actingAs($this->koorIf, ['modul1:*']);

        $this->postJson("/api/v1/academic-periods/$period/activate")->assertOk();
    });

    it('daftar: Koordinator hanya prodinya; BAAF semua prodi dan bisa memfilter; dosen 403', function () {
        Seed::period($this->if, 'active');
        Seed::period($this->te, 'draft');

        Sanctum::actingAs($this->koorIf, ['modul1:*']);
        $this->getJson('/api/v1/academic-periods')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.study_program.code', 'IF');

        Sanctum::actingAs($this->baaf, ['modul1:*']);
        $this->getJson('/api/v1/academic-periods')->assertOk()->assertJsonCount(2, 'data')->assertJsonStructure(['meta' => ['total'], 'links']);
        $this->getJson("/api/v1/academic-periods?filter[study_program_id]={$this->te}")->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/academic-periods?filter[status]=active')->assertJsonCount(1, 'data');

        Sanctum::actingAs($this->dosen, ['modul1:*']);
        $this->getJson('/api/v1/academic-periods')->assertForbidden();
    });

    it('hapus: periode belum dipakai → 204', function () {
        $period = Seed::period($this->if, 'draft');
        Sanctum::actingAs($this->koorIf, ['modul1:*']);

        $this->deleteJson("/api/v1/academic-periods/$period")->assertNoContent();
        expect(AcademicPeriod::query()->find($period))->toBeNull();
    });

    it('hapus: periode aktif atau sudah dipakai (tahap, kegiatan timeline) → 409 dengan reasons', function () {
        $period = Seed::period($this->if, 'active');
        $stage = Seed::stage($this->if, $period, 'Seminar Proposal');
        DB::table('timeline_activities')->insert([
            'academic_period_id' => $period, 'stage_id' => $stage, 'activity_type' => 'ta_activity',
            'name' => 'Pengajuan', 'week_number' => 8, 'created_at' => now(), 'updated_at' => now(),
        ]);
        Sanctum::actingAs($this->koorIf, ['modul1:*']);

        $codes = collect($this->deleteJson("/api/v1/academic-periods/$period")->assertConflict()->json('reasons'))->pluck('code');
        expect($codes)->toContain('period_active', 'period_in_use');

        $this->postJson("/api/v1/academic-periods/$period/deactivate")->assertOk();
        $this->deleteJson("/api/v1/academic-periods/$period")->assertConflict()->assertJsonPath('reasons.0.code', 'period_in_use');
        expect(DB::table('timeline_activities')->where('academic_period_id', $period)->count())->toBe(1);
    });

    it('periode tidak ada → 404', function () {
        Sanctum::actingAs($this->koorIf, ['modul1:*']);

        $this->getJson('/api/v1/academic-periods/999999')->assertNotFound();
    });
});

describe('ruangan', function () {
    it('BAAF membuat, mengubah, menonaktifkan, dan menghapus ruangan', function () {
        Sanctum::actingAs($this->baaf, ['modul1:*']);

        $id = $this->postJson('/api/v1/rooms', ['name' => 'Uji 101', 'location' => 'Gedung Uji', 'capacity' => 25])
            ->assertCreated()->assertJsonPath('data.is_active', true)->json('data.id');

        $this->putJson("/api/v1/rooms/$id", ['name' => 'Uji 102', 'location' => 'Gedung Uji', 'capacity' => 30])
            ->assertOk()->assertJsonPath('data.name', 'Uji 102');
        $this->patchJson("/api/v1/rooms/$id/status", ['is_active' => false])->assertOk()->assertJsonPath('data.is_active', false);
        $this->deleteJson("/api/v1/rooms/$id")->assertNoContent();
    });

    it('validasi: nama ganda dan kapasitas < 1 → 422', function () {
        Room::query()->create(['name' => 'Uji 101', 'location' => 'A', 'capacity' => 10]);
        Sanctum::actingAs($this->baaf, ['modul1:*']);

        $this->postJson('/api/v1/rooms', ['name' => 'Uji 101', 'location' => 'B', 'capacity' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'capacity'])
            ->assertJsonPath('errors.name.0', 'Nama ruangan sudah dipakai.');
    });

    it('Koordinator boleh melihat tetapi tidak mengubah; mahasiswa 403', function () {
        $room = Room::query()->create(['name' => 'Uji 101', 'location' => 'A', 'capacity' => 10]);

        Sanctum::actingAs($this->koorIf, ['modul1:*']);
        $this->getJson('/api/v1/rooms?search=uji')->assertOk()->assertJsonPath('data.0.name', 'Uji 101');
        $this->postJson('/api/v1/rooms', ['name' => 'X', 'location' => 'Y', 'capacity' => 5])->assertForbidden();
        $this->deleteJson("/api/v1/rooms/{$room->id}")->assertForbidden();

        Sanctum::actingAs($this->mhs, ['modul1:*']);
        $this->getJson('/api/v1/rooms')->assertForbidden();
    });

    it('kontrak RoomReader terikat ke implementasi asli; hanya ruangan aktif, urut nama', function () {
        Room::query()->create(['name' => 'Uji B', 'location' => 'A', 'capacity' => 10]);
        Room::query()->create(['name' => 'Uji A', 'location' => 'A', 'capacity' => 10]);
        Room::query()->create(['name' => 'Uji C', 'location' => 'A', 'capacity' => 10, 'is_active' => false]);

        $reader = app(RoomReader::class);
        $names = array_map(fn ($r) => $r->name, $reader->all());

        expect($reader)->toBeInstanceOf(DatabaseRoomReader::class)
            ->and($names)->toBe(['Uji A', 'Uji B'])
            ->and($reader->all(activeOnly: false))->toHaveCount(3)
            ->and($reader->find(999999))->toBeNull();
    });
});

describe('halaman web (Livewire)', function () {
    it('halaman periode: Koordinator 200, BAAF 200 (baca saja), dosen 403', function () {
        $this->actingAs($this->koorIf)->get('/master/periode')->assertOk()->assertSee('Periode Akademik')->assertSee('Tambah periode');
        $this->actingAs($this->baaf)->get('/master/periode')->assertOk()->assertDontSee('Tambah periode');
        $this->actingAs($this->dosen)->get('/master/periode')->assertForbidden();
    });

    it('halaman ruangan: BAAF 200, Koordinator 403', function () {
        $this->actingAs($this->baaf)->get('/master/ruangan')->assertOk()->assertSee('Tambah ruangan');
        $this->actingAs($this->koorIf)->get('/master/ruangan')->assertForbidden();
    });

    it('Koordinator membuat, mengaktifkan, dan melihat pesan 409 lewat komponen', function () {
        Seed::period($this->if, 'active');
        $this->actingAs($this->koorIf);

        Livewire::test(Periods::class)
            ->call('create')
            ->set('name', '2027/2028')->set('semester', 'even')
            ->set('start_date', '2027-02-01')->set('end_date', '2027-07-31')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('dibuat sebagai draf');

        $baru = AcademicPeriod::query()->where('name', '2027/2028')->firstOrFail();

        Livewire::test(Periods::class)
            ->call('activate', $baru->id)
            ->assertSet('problems.0', 'Prodi ini sudah punya periode aktif.');
        expect($baru->refresh()->status->value)->toBe('draft');
    });

    it('validasi form periode di komponen', function () {
        $this->actingAs($this->koorIf);

        Livewire::test(Periods::class)
            ->call('create')
            ->set('name', 'salah')->set('start_date', '2027-02-01')->set('end_date', '2027-01-01')
            ->call('save')
            ->assertHasErrors(['name' => 'regex', 'end_date' => 'after']);
    });

    it('BAAF mengelola ruangan lewat komponen', function () {
        $this->actingAs($this->baaf);

        Livewire::test(Rooms::class)
            ->call('create')
            ->set('name', 'Uji 201')->set('location', 'Gedung Uji')->set('capacity', 40)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Uji 201');

        $room = Room::query()->where('name', 'Uji 201')->firstOrFail();
        Livewire::test(Rooms::class)->call('toggle', $room->id)->assertSee('dinonaktifkan');
        expect($room->refresh()->is_active)->toBeFalse();
    });

    it('komponen menolak aksi dari peran yang tidak berhak', function () {
        $period = Seed::period($this->te, 'draft');
        $this->actingAs($this->koorIf);

        Livewire::test(Periods::class)->call('activate', $period)->assertForbidden();
    });
});
