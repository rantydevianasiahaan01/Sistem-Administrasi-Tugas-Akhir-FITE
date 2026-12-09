<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Livewire\LecturerRevisionApprovalPage;
use App\Modules\Modul2\Features\Revisions\Livewire\StudentRevisionPage;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Features\Modul2\Support\RevisiKelompok;
use Tests\TestCase;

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
        ->call('gunakanBerkasContoh')->call('isiResponContoh')
        ->call('mintaKonfirmasi')->call('kirim');
}

function sebagaiDosen(array $k, string $role): User
{
    $dosen = User::query()->findOrFail($k['lecturers'][$role]);
    test()->actingAs($dosen);

    return $dosen;
}

it('mengarahkan tamu ke halaman login dan menolak mahasiswa', function (): void {
    $this->get('/persetujuan-revisi')->assertRedirect('/login');

    $k = RevisiKelompok::buat();
    $this->actingAs($k['student']);
    Livewire::test(LecturerRevisionApprovalPage::class)->assertForbidden();
});

it('mendaftar revisi yang menunggu keputusan setelah mahasiswa mengirim', function (): void {
    $k = RevisiKelompok::buat();
    sebagaiDosen($k, 'examiner_1');
    Livewire::test(LecturerRevisionApprovalPage::class)->assertSee('Tidak ada revisi yang menunggu keputusan');

    kirimRevisiMahasiswa($k);
    sebagaiDosen($k, 'examiner_1');

    Livewire::test(LecturerRevisionApprovalPage::class)
        ->assertSee('Menunggu keputusan (1)')
        ->assertSee('Penguji 1 · Ketua Penguji')
        ->assertSee('Kiriman ke-1');
});

it('menolak dosen yang bukan penilai kelompok', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiMahasiswa($k);
    $orangLain = RevisiKelompok::buat()['lecturers']['examiner_1'];
    $this->actingAs(User::query()->findOrFail($orangLain));

    Livewire::test(LecturerRevisionApprovalPage::class, ['revisionId' => $k['revision']->id])->assertForbidden();
});

it('mengembalikan revisi dengan catatan wajib lalu mahasiswa melihatnya', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiMahasiswa($k);
    sebagaiDosen($k, 'examiner_1');

    Livewire::test(LecturerRevisionApprovalPage::class)
        ->call('bukaDetail', $k['revision']->id)
        ->assertSee('Setujui revisi')
        ->call('bukaDialog', 'kembalikan')
        ->call('putuskan')
        ->assertHasErrors('catatan')
        ->set('catatan', 'Bab 2.3 belum menjelaskan normalisasi L2.')
        ->call('putuskan')
        ->assertHasNoErrors()
        ->assertSee('Revisi dikembalikan');

    expect($k['revision']->refresh()->status)->toBe(RevisionStatus::Returned);

    $this->actingAs($k['student']);
    Livewire::test(StudentRevisionPage::class)
        ->assertSee('Bab 2.3 belum menjelaskan normalisasi L2.')
        ->assertSee('Pilih berkas');
});

it('menyelesaikan revisi setelah keempat dosen menyetujui', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiMahasiswa($k);

    foreach (['examiner_1', 'examiner_2', 'supervisor_1', 'supervisor_2'] as $i => $role) {
        sebagaiDosen($k, $role);
        $page = Livewire::test(LecturerRevisionApprovalPage::class)
            ->call('bukaDetail', $k['revision']->id)
            ->call('bukaDialog', 'setujui')
            ->call('putuskan')
            ->assertHasNoErrors();

        expect($k['revision']->refresh()->status)->toBe($i < 3 ? RevisionStatus::InProgress : RevisionStatus::Completed);
    }

    expect($k['revision']->completed_at)->not->toBeNull()
        ->and($k['revision']->decision_history)->toHaveCount(5);

    $this->actingAs($k['student']);
    Livewire::test(StudentRevisionPage::class)->assertSee('Revisi selesai')->assertSee('4/4');
});

it('tidak membiarkan dosen memutuskan dua kali pada kiriman yang sama', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiMahasiswa($k);
    sebagaiDosen($k, 'examiner_2');

    $page = Livewire::test(LecturerRevisionApprovalPage::class)
        ->call('bukaDetail', $k['revision']->id)
        ->call('bukaDialog', 'setujui')
        ->call('putuskan');

    $page->call('bukaDialog', 'setujui')->call('putuskan')->assertSee('sudah memberikan keputusan');

    expect($k['revision']->submissions()->sole()->approvals()->count())->toBe(1);
});

it('merender halaman penuh bagi dosen penilai', function (): void {
    $k = RevisiKelompok::buat();
    kirimRevisiMahasiswa($k);
    sebagaiDosen($k, 'supervisor_1');

    $this->get('/persetujuan-revisi')->assertOk()->assertSee('Persetujuan Revisi')->assertSee('Menunggu keputusan (1)');
});

it('membiarkan Ketua Sidang menetapkan tenggat dan memberi tahu mahasiswa', function (): void {
    $k = RevisiKelompok::buat();
    $k['revision']->forceFill(['due_date' => null, 'due_set_by' => null, 'due_set_at' => null])->save();
    sebagaiDosen($k, 'supervisor_1');
    $tenggat = now('Asia/Jakarta')->addDays(5)->format('Y-m-d');

    Livewire::test(LecturerRevisionApprovalPage::class)
        ->call('pilihTab', 'riwayat')
        ->assertSee('Belum ditetapkan')
        ->call('bukaDetail', $k['revision']->id)
        ->assertSee('Tetapkan tenggat')
        ->set('tenggat', $tenggat)
        ->set('catatanTenggat', 'Sesuai kesepakatan sidang.')
        ->call('simpanTenggat')
        ->assertHasNoErrors()
        ->assertSee('Tenggat revisi ditetapkan:');

    $revision = $k['revision']->refresh();

    expect($revision->due_date->format('Y-m-d'))->toBe($tenggat)
        ->and($revision->due_set_by)->toBe($k['lecturers']['supervisor_1'])
        ->and($revision->decision_history)->toHaveCount(1)
        ->and($revision->decision_history[0]['action'])->toBe('set_due_date');

    $this->actingAs($k['student']);
    Livewire::test(StudentRevisionPage::class)->assertSee('Sisa 5 hari');
});

it('menolak tenggat sebelum tanggal sidang dan tanggal kosong', function (): void {
    $k = RevisiKelompok::buat();
    sebagaiDosen($k, 'supervisor_1');

    Livewire::test(LecturerRevisionApprovalPage::class)
        ->call('bukaDetail', $k['revision']->id)
        ->call('simpanTenggat')
        ->assertHasErrors(['tenggat' => 'required'])
        ->set('tenggat', now('Asia/Jakarta')->subDays(10)->format('Y-m-d'))
        ->call('simpanTenggat')
        ->assertHasErrors('tenggat');
});

it('hanya Ketua Sidang yang dapat mengubah tenggat', function (): void {
    $k = RevisiKelompok::buat();
    sebagaiDosen($k, 'examiner_1');

    $page = Livewire::test(LecturerRevisionApprovalPage::class)
        ->call('bukaDetail', $k['revision']->id)
        ->assertDontSee('Ubah tenggat')
        ->set('tenggat', now('Asia/Jakarta')->addDays(9)->format('Y-m-d'))
        ->call('simpanTenggat')
        ->assertSee('Hanya Ketua Sidang');

    expect($k['revision']->refresh()->due_date->format('Y-m-d'))->toBe(now('Asia/Jakarta')->addDays(3)->format('Y-m-d'));
});
