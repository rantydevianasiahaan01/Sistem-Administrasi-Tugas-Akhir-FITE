<?php

declare(strict_types=1);

use App\Contracts\Modul1\Files\FileAccessService;
use App\Models\User;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Livewire\RevisionRoomPanel;
use App\Modules\Modul2\Features\Revisions\Livewire\StudentRevisionPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

// Temuan demo 22: persetujuan revisi dan tenggat kini di tab Revisi Ruang Ujian (RevisionRoomPanel).
// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function (): void {
    Storage::fake(config('modul1.files.disk', 'local'));
    $this->withoutVite();
});

/** Mahasiswa mengirim revisi sehingga dosen punya sesuatu untuk diputuskan. */
function kirimRevisiMahasiswa(array $k): void
{
    test()->actingAs($k['student']);
    Livewire::test(StudentRevisionPage::class)
        ->set('berkas', UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF"))->set('tanggapan', RevisiKelompok::tanggapan($k))
        ->call('mintaKonfirmasi')->call('kirim');
}

function sebagaiDosen(array $k, string $role): User
{
    $dosen = User::query()->findOrFail($k['lecturers'][$role]);
    test()->actingAs($dosen);

    return $dosen;
}

function panelRevisi(array $k)
{
    return Livewire::test(RevisionRoomPanel::class, ['revisionId' => $k['revision']->id]);
}

it('halaman lama /persetujuan-revisi dialihkan: dengan id ke tab Revisi Ruang Ujian, tanpa id ke Persetujuan', function (): void {
    $this->get('/persetujuan-revisi')->assertRedirect('/login');

    $k = RevisiKelompok::buat();
    sebagaiDosen($k, 'examiner_1');
    $scheduleId = (int) DB::table('assessment_results')->where('id', $k['revision']->assessment_result_id)->value('assessment_schedule_id');

    $this->get('/persetujuan-revisi?revisi='.$k['revision']->id)
        ->assertRedirect(route('m2.exam-room.show', ['schedule' => $scheduleId, 'tab' => 'revisi']));
    $this->get('/persetujuan-revisi')->assertRedirect(route('m2.submissions.approvals', ['tab' => 'revisi']));
});

it('menolak mahasiswa dan dosen yang bukan penilai kelompok', function (): void {
    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);
    panelRevisi($k)->assertForbidden();

    $orangLain = RevisiKelompok::buat()['lecturers']['examiner_1'];
    $this->actingAs(User::query()->findOrFail($orangLain));
    panelRevisi($k)->assertForbidden();
});

it('dosen selain Ketua Sidang tidak melihat kartu tenggat dan tidak dapat mengubahnya', function (): void {
    $k = RevisiKelompok::buat();
    sebagaiDosen($k, 'examiner_1');

    panelRevisi($k)
        ->assertDontSee('Tanggal tenggat revisi')
        ->assertSee('Persetujuan revisi')
        ->assertSee('Belum dikirim mahasiswa')
        ->set('tenggat', now('Asia/Jakarta')->addDays(9)->format('Y-m-d'))
        ->call('simpanTenggat')
        ->assertSee('Hanya Ketua Sidang');

    expect($k['revision']->refresh()->due_date->format('Y-m-d'))->toBe(now('Asia/Jakarta')->addDays(3)->format('Y-m-d'));
});

it('Ketua Sidang menetapkan tenggat langsung di tab Revisi dan mahasiswa diberi tahu', function (): void {
    $k = RevisiKelompok::buat();
    $k['revision']->forceFill(['due_date' => null, 'due_set_by' => null, 'due_set_at' => null])->save();
    sebagaiDosen($k, 'supervisor_1');
    $tenggat = now('Asia/Jakarta')->addDays(5)->format('Y-m-d');

    panelRevisi($k)
        ->assertSee('Tenggat revisi')
        ->assertSee('Belum ditetapkan')
        ->assertSee('Belum ada tanggal dipilih.')
        ->assertSee('Tetapkan tenggat revisi')
        ->set('tenggat', $tenggat)
        ->assertSee('Tenggat yang dipilih')
        ->call('simpanTenggat')
        ->assertHasNoErrors()
        ->assertSee('Tenggat revisi ditetapkan:')
        ->assertSee('Simpan perubahan tenggat');

    $revision = $k['revision']->refresh();
    expect($revision->due_date->format('Y-m-d'))->toBe($tenggat)
        ->and($revision->due_set_by)->toBe($k['lecturers']['supervisor_1'])
        ->and($revision->decision_history[0]['action'])->toBe('set_due_date');

    $this->actingAs($k['student']);
    Livewire::test(StudentRevisionPage::class)->assertSee('Sisa 5 hari');
});

it('menolak tenggat kosong dan sebelum tanggal sidang', function (): void {
    $k = RevisiKelompok::buat();
    sebagaiDosen($k, 'supervisor_1');

    panelRevisi($k)
        ->set('tenggat', '')
        ->call('simpanTenggat')
        ->assertHasErrors(['tenggat' => 'required'])
        ->set('tenggat', now('Asia/Jakarta')->subDays(10)->format('Y-m-d'))
        ->call('simpanTenggat')
        ->assertHasErrors('tenggat');
});

it('menampilkan kiriman mahasiswa lalu mengembalikan dengan catatan wajib', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiMahasiswa($k);
    sebagaiDosen($k, 'examiner_1');

    panelRevisi($k)
        ->assertSee('Kiriman ke-1')
        ->assertSee('Menunggu Anda')
        ->assertSee('Berkas revisi kiriman ke-1')
        ->assertSee('Setujui revisi')
        ->assertSee('Kembalikan dengan catatan')
        ->call('bukaDialog', 'kembalikan')
        ->call('putuskan')
        ->assertHasErrors('catatan')
        ->set('catatan', 'Bab 2.3 belum menjelaskan normalisasi L2.')
        ->call('putuskan')
        ->assertHasNoErrors()
        ->assertSee('Revisi dikembalikan');

    expect($k['revision']->refresh()->status)->toBe(RevisionStatus::Returned);

    $this->actingAs($k['student']);
    Livewire::test(StudentRevisionPage::class)->assertSee('Bab 2.3 belum menjelaskan normalisasi L2.');
});

it('menyelesaikan revisi setelah keempat dosen menyetujui', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiMahasiswa($k);

    foreach (['examiner_1', 'examiner_2', 'supervisor_1', 'supervisor_2'] as $i => $role) {
        sebagaiDosen($k, $role);
        panelRevisi($k)->call('bukaDialog', 'setujui')->call('putuskan')->assertHasNoErrors();

        expect($k['revision']->refresh()->status)->toBe($i < 3 ? RevisionStatus::InProgress : RevisionStatus::Completed);
    }

    expect($k['revision']->completed_at)->not->toBeNull()
        ->and($k['revision']->decision_history)->toHaveCount(5);

    sebagaiDosen($k, 'supervisor_1');
    panelRevisi($k)->assertSee('Revisi selesai')->assertDontSee('Kembalikan dengan catatan');
});

it('tidak membiarkan dosen memutuskan dua kali pada kiriman yang sama', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiMahasiswa($k);
    sebagaiDosen($k, 'examiner_2');

    $page = panelRevisi($k)->call('bukaDialog', 'setujui')->call('putuskan')->assertSee('Anda sudah menyetujui');
    $page->call('bukaDialog', 'setujui')->call('putuskan')->assertSee('sudah memberikan keputusan');

    expect($k['revision']->submissions()->sole()->approvals()->count())->toBe(1);
});

it('dosen dapat membuka berkas revisi kiriman mahasiswa', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiMahasiswa($k);
    $fileId = (int) $k['revision']->submissions()->sole()->file_id;
    $akses = app(FileAccessService::class);

    expect($akses->canView($fileId, $k['lecturers']['examiner_2']))->toBeTrue()
        ->and($akses->canView($fileId, $k['student']->id))->toBeTrue()
        ->and($akses->canView($fileId, RevisiKelompok::buat()['lecturers']['examiner_1']))->toBeFalse();
});
