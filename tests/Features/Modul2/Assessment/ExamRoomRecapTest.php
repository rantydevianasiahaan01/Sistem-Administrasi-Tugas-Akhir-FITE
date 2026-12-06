<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Features\Modul2\Support\RuangRubrik;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

function halamanRekap(array $ruang, string $peran, string $tab = 'keputusan'): Testable
{
    test()->actingAs(User::query()->findOrFail($ruang['r']['lecturers'][$peran]));

    return Livewire::test(ExamRoomPage::class, ['scheduleId' => $ruang['r']['scheduleId']])->call('pilihTab', $tab);
}

/** Satu dosen mengirim nilai seragam untuk semua butir dan mahasiswa. */
function kirimNilaiRekap(array $ruang, string $peran, float $nilai): void
{
    $halaman = halamanRekap($ruang, $peran, 'pelaksanaan');
    $butir = str_starts_with($peran, 'supervisor') ? [...$ruang['items'], ...$ruang['itemsNb']] : $ruang['items'];

    foreach ($ruang['students'] as $mahasiswa) {
        foreach ($butir as $id) {
            $halaman->set("nilai.{$mahasiswa}.{$id}", $nilai)->set("fakta.{$mahasiswa}.{$id}", 'Bukti pengamatan.');
        }
    }

    $halaman->call('kirimNilai')->assertHasNoErrors();
}

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

it('menghitung rekap nilai sementara dari nilai terkunci seluruh dosen', function (): void {
    $ruang = RuangRubrik::buat();

    foreach (['supervisor_1' => 100, 'supervisor_2' => 60, 'examiner_1' => 80, 'examiner_2' => 70] as $peran => $nilai) {
        kirimNilaiRekap($ruang, $peran, $nilai);
    }

    // NS = 15%×100 + 15%×60 + 35%×80 + 35%×70 = 76,50; NB = rata-rata 100 dan 60 = 80,00
    // Nilai sementara = (76,5×40 + 80×45) / 85 = 78,35
    halamanRekap($ruang, 'examiner_2')
        ->assertSee('Rekap nilai sementara')
        ->assertSee('76,50')
        ->assertSee('80,00')
        ->assertSee('78,35')
        ->assertSee('NS = 15% Pembimbing 1 + 15% Pembimbing 2 + 35% Ketua Penguji + 35% Anggota Penguji; NB = rata-rata Pembimbing 1 dan 2.')
        ->assertDontSee('Belum dinilai');
});

it('menandai Belum dinilai dan bukan nol bila ada dosen yang belum mengirim nilai', function (): void {
    $ruang = RuangRubrik::buat();
    kirimNilaiRekap($ruang, 'examiner_1', 80);
    kirimNilaiRekap($ruang, 'examiner_2', 70);

    halamanRekap($ruang, 'supervisor_1')
        ->assertSee('Belum dinilai')
        ->assertDontSee('0,00')
        ->assertSee('Nilai Penguji 1 (Ketua Penguji)', false)
        ->assertSee('Terkunci')
        ->assertSee('Belum dikirim');
});

it('menampilkan peringatan bila porsi penilai tidak berjumlah 100 persen', function (): void {
    $ruang = RuangRubrik::buat();
    DB::table('component_assessor_shares')->where('assessor_role', 'examiner_1')->update(['share' => 10]);

    halamanRekap($ruang, 'supervisor_1')->assertSee('belum valid');
});

it('tidak menampilkan rekap pada tahap seminar', function (): void {
    $ruang = RuangRubrik::buat();
    DB::table('stages')->where('id', $ruang['r']['stageId'])->update(['name' => 'Seminar Hasil']);

    halamanRekap($ruang, 'supervisor_1')->assertDontSee('Rekap nilai sementara');
});
