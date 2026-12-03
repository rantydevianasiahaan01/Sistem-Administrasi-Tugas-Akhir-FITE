<?php

declare(strict_types=1);

// T4-32 — Impor pengguna Excel (FR-M00-03 AC1, AC2, AC5).

use App\Models\AccountType;
use App\Models\User;
use App\Shared\Spreadsheet\SpreadsheetReader;
use App\Shared\Spreadsheet\SpreadsheetWriter;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    Seed::bindRealReaders();
    Seed::program('IF');
    Seed::program('SI');
    $this->baaf = Seed::user(AccountType::Baaf);
    config(['queue.default' => 'sync']);
});

function xlsxUpload(array $rows): UploadedFile
{
    $path = (new SpreadsheetWriter())->write(['Username', 'Nama', 'Peran', 'Kode Prodi', 'Kelas'], $rows);

    return new UploadedFile($path, 'peserta.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
}

it('template impor dapat diunduh dan memuat kolom yang benar', function () {
    Sanctum::actingAs($this->baaf, ['modul1:*']);
    $res = $this->get('/api/v1/admin/user-imports/template')->assertOk();

    $rows = (new SpreadsheetReader())->read($res->baseResponse->getFile()->getPathname(), 'xlsx');
    expect(array_keys($rows[0]['values']))->toBe(['username', 'nama', 'peran', 'kode_prodi', 'kelas']);
});

it('baris valid tersimpan, baris salah ditolak dengan nomor dan alasan (AC2)', function () {
    User::query()->create(['username' => 'sudahada', 'name' => 'Lama', 'account_type' => AccountType::Student, 'password' => 'Rahasia123', 'study_program_id' => null]);
    Sanctum::actingAs($this->baaf, ['modul1:*']);

    $res = $this->post('/api/v1/admin/user-imports', ['file' => xlsxUpload([
        ['11S20001', 'Rachel', 'Mahasiswa', 'IF', '13IF1'],        // baris 2 valid
        ['0309198801', 'Bu Ranti', 'Dosen Pembimbing', 'IF', ''],  // baris 3 valid
        ['sudahada', 'Ganda DB', 'Mahasiswa', 'IF', ''],           // baris 4 ditolak
        ['11s20001', 'Ganda file', 'Mahasiswa', 'IF', ''],         // baris 5 ditolak
        ['koor.x', 'Koordinator', 'Koordinator TA', 'IF', ''],     // baris 6 ditolak
        ['11s20009', 'Prodi salah', 'Mahasiswa', 'XX', ''],        // baris 7 ditolak
    ])], ['Accept' => 'application/json'])->assertStatus(202);

    $id = $res->json('data.id');
    $summary = $this->getJson("/api/v1/admin/user-imports/$id")->assertOk()->json('data');

    expect($summary['status'])->toBe('done')
        ->and($summary['success_count'])->toBe(2)
        ->and($summary['failed_count'])->toBe(4)
        ->and(array_column($summary['failed_rows'], 'row'))->toBe([4, 5, 6, 7])
        ->and($summary['failed_rows'][0]['reasons'])->toContain('Username sudah terdaftar.')
        ->and(User::query()->where('username', '11s20001')->first()?->hasRole('mahasiswa'))->toBeTrue()
        ->and(User::query()->where('username', '0309198801')->first()?->account_type)->toBe(AccountType::Lecturer);
});

it('daftar kata sandi awal hanya dapat diunduh satu kali, berikutnya 410 (AC5)', function () {
    Sanctum::actingAs($this->baaf, ['modul1:*']);
    $id = $this->post('/api/v1/admin/user-imports', ['file' => xlsxUpload([['11s20002', 'Mhs', 'Mahasiswa', 'SI', '']])], ['Accept' => 'application/json'])
        ->assertStatus(202)->json('data.id');

    $first = $this->get("/api/v1/admin/user-imports/$id/credentials")->assertOk();
    $rows = (new SpreadsheetReader())->read($first->baseResponse->getFile()->getPathname(), 'xlsx');
    expect($rows[0]['values']['username'])->toBe('11s20002');

    $this->getJson("/api/v1/admin/user-imports/$id/credentials")->assertStatus(410);
});

it('500 baris valid selesai di bawah 60 detik (AC1)', function () {
    Sanctum::actingAs($this->baaf, ['modul1:*']);
    $rows = [];
    for ($i = 1; $i <= 500; $i++) {
        $rows[] = [sprintf('11s2%04d', $i), "Mahasiswa $i", 'Mahasiswa', 'IF', '13IF1'];
    }

    $t = microtime(true);
    $id = $this->post('/api/v1/admin/user-imports', ['file' => xlsxUpload($rows)], ['Accept' => 'application/json'])
        ->assertStatus(202)->json('data.id');
    $elapsed = microtime(true) - $t;

    expect($this->getJson("/api/v1/admin/user-imports/$id")->json('data.success_count'))->toBe(500)
        ->and($elapsed)->toBeLessThan(60.0);
})->group('slow');

it('selain BAAF tidak dapat mengimpor (AC6)', function () {
    Sanctum::actingAs(Seed::user(AccountType::Coordinator, Seed::program('TE')), ['modul1:*']);
    $this->post('/api/v1/admin/user-imports', ['file' => xlsxUpload([['a1b2c', 'X', 'Mahasiswa', 'IF', '']])], ['Accept' => 'application/json'])
        ->assertForbidden();
});
