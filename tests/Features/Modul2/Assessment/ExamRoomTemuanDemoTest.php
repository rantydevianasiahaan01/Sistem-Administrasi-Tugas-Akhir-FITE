<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Modul1\Features\Files\Livewire\FileLink;
use App\Modules\Modul2\Features\Assessment\Livewire\ExamRoomPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\Features\Modul2\Support\RuangUjian;
use Tests\TestCase;

// Temuan demo M08 (11, 13, 18, 20): tab Ringkasan, tanpa tombol berkas contoh, Tinjau ulang di dalam halaman.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

function dosenTemuan(array $r, string $peran): User
{
    return User::query()->findOrFail($r['lecturers'][$peran]);
}

it('tab Ringkasan menampilkan informasi kelompok dan jadwal', function (): void {
    $r = RuangUjian::buat();
    DB::table('group_members')->insert([
        'ta_group_id' => $r['groupId'], 'student_id' => $r['student']->id,
        'ta_registration_id' => Seed::registration($r['student']->id, (int) DB::table('ta_groups')->where('id', $r['groupId'])->value('academic_period_id'), [], 'eligible'),
        'is_active' => true, 'joined_at' => now(),
    ]);
    $this->actingAs(dosenTemuan($r, 'examiner_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'ringkasan')
        ->assertDontSee('Bagian ini belum tersedia pada versi ini.')
        ->assertSee('Informasi kelompok')
        ->assertSee('Kode kelompok')
        ->assertSee('Dosen panitia')
        ->assertSee(dosenTemuan($r, 'supervisor_1')->name)
        ->assertSee('Pembimbing 1 (Ketua Sidang)')
        ->assertSee($r['student']->name)
        ->assertSee('Jadwal Seminar Proposal');
});

it('tidak menampilkan tombol Gunakan berkas contoh (demo) di daftar hadir', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(dosenTemuan($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->call('pilihTab', 'daftar-hadir')
        ->assertSee('Pilih berkas')
        ->assertDontSee('Gunakan berkas contoh (demo)');
});

it('Tinjau ulang daftar hadir membuka pratinjau di dalam halaman, tidak meninggalkan Ruang Ujian', function (): void {
    $r = RuangUjian::buat();
    $this->actingAs(dosenTemuan($r, 'supervisor_1'));

    Livewire::test(ExamRoomPage::class, ['scheduleId' => $r['scheduleId']])
        ->set('berkas', UploadedFile::fake()->createWithContent('hadir.pdf', "%PDF-1.4\n%%EOF"))
        ->call('kirim')
        ->assertHasNoErrors()
        ->assertSee('Tinjau ulang')
        ->assertSeeLivewire(FileLink::class);

    $fileId = (int) DB::table('attendance_sheets')->where('assessment_schedule_id', $r['scheduleId'])->value('file_id');

    Livewire::test(FileLink::class, ['fileId' => $fileId, 'variant' => 'tautan', 'labelPratinjau' => 'Tinjau ulang'])
        ->assertSee('Tinjau ulang')
        ->call('open')
        ->assertNoRedirect()
        ->assertSet('previewKind', 'pdf')
        ->assertSee('Tutup pratinjau');
});
