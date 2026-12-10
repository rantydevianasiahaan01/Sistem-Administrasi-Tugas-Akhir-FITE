<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Modul1\Features\Dashboard\Services\MenuBadgeCounter;
use App\Modules\Modul2\Features\Revisions\Livewire\RevisionRoomPanel;
use App\Modules\Modul2\Features\Revisions\Livewire\StudentRevisionPage;
use App\Modules\Modul2\Features\Submissions\Livewire\SupervisorApprovalPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\Features\Modul2\Support\RuangUjian;
use Tests\TestCase;

// Temuan demo 26: Persetujuan › tab tahap › Revisi menampilkan kelompok yang mengirim revisi; Pratinjau ke tab Revisi Ruang Ujian.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

function kirimRevisiUntukPersetujuan(array $k): void
{
    test()->actingAs($k['student']);
    Livewire::test(StudentRevisionPage::class)
        ->set('berkas', UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF"))
        ->set('tanggapan', RevisiKelompok::tanggapan($k))
        ->call('mintaKonfirmasi')->call('kirim');
}

function jadwalRevisi(array $k): int
{
    return (int) DB::table('assessment_results')->where('id', $k['revision']->assessment_result_id)->value('assessment_schedule_id');
}

it('sebelum mahasiswa mengirim, tab Revisi kosong dan tanpa lencana', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs(User::query()->findOrFail($k['lecturers']['examiner_1']));

    Livewire::test(SupervisorApprovalPage::class)
        ->call('pilihSubTab', 'revisi')
        ->assertSee('Tidak ada revisi yang menunggu persetujuan Anda.')
        ->assertDontSee('Revisi (1)');
});

it('setelah mahasiswa mengirim, keempat dosen melihat kelompoknya di tab Revisi dengan Pratinjau ke Ruang Ujian', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiUntukPersetujuan($k);
    $grup = DB::table('ta_groups')->where('id', $k['groupId'])->first(['official_code', 'name']);
    $kode = $grup->official_code ?? $grup->name;
    $tautan = route('m2.exam-room.show', ['schedule' => jadwalRevisi($k), 'tab' => 'revisi']);

    foreach (['examiner_1', 'examiner_2', 'supervisor_1', 'supervisor_2'] as $peran) {
        $dosen = User::query()->findOrFail($k['lecturers'][$peran]);
        $this->actingAs($dosen);
        Cache::flush();

        Livewire::test(SupervisorApprovalPage::class)
            ->call('pilihSubTab', 'revisi')
            ->assertSee('Revisi (1)')
            ->assertSee('Menunggu persetujuan · Seminar Proposal')
            ->assertSee($kode)
            ->assertSee('Kiriman ke-1')
            ->assertSee($tautan, false)
            ->assertSee('Pratinjau');

        // Lencana merah pada menu Persetujuan ikut menghitung revisi yang menunggu dosen ini.
        expect(app(MenuBadgeCounter::class)->counts($dosen, 'dosen')['persetujuan'] ?? 0)->toBeGreaterThanOrEqual(1);
    }
});

it('setelah dosen memutuskan, kelompok pindah ke Riwayat dan lencananya hilang', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiUntukPersetujuan($k);
    $dosen = User::query()->findOrFail($k['lecturers']['examiner_1']);
    $this->actingAs($dosen);

    Livewire::test(RevisionRoomPanel::class, ['revisionId' => $k['revision']->id])
        ->call('bukaDialog', 'setujui')->call('putuskan')->assertHasNoErrors();
    Cache::flush();

    Livewire::test(SupervisorApprovalPage::class)
        ->call('pilihSubTab', 'revisi')
        ->assertDontSee('Revisi (1)')
        ->assertSee('Tidak ada revisi yang menunggu persetujuan Anda.')
        ->assertSee('Riwayat · Seminar Proposal')
        ->assertSee('Menunggu dosen lain');

    expect(app(MenuBadgeCounter::class)->counts($dosen, 'dosen')['persetujuan'] ?? 0)->toBe(0);
});

it('Pratinjau membuka tab Revisi di Ruang Ujian kelompok tersebut', function (): void {
    $k = RevisiKelompok::buat();
    // Ruang Ujian membaca peran dari group_lecturers (seperti data asli).
    RuangUjian::pasangDosen($k['groupId'], $k['lecturers']);
    kirimRevisiUntukPersetujuan($k);
    $this->actingAs(User::query()->findOrFail($k['lecturers']['examiner_2']));

    $this->get(route('m2.exam-room.show', ['schedule' => jadwalRevisi($k), 'tab' => 'revisi']))
        ->assertOk()
        ->assertSee('Persetujuan revisi')
        ->assertSee('Setujui revisi')
        ->assertDontSee('Tanggal tenggat revisi');
});
