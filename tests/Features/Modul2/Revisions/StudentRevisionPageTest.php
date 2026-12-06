<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Modul2\Features\Revisions\Data\RevisionStatus;
use App\Modules\Modul2\Features\Revisions\Livewire\StudentRevisionPage;
use App\Modules\Modul2\Features\Revisions\Services\RevisionDemoStore;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

uses(TestCase::class);

function revisionUser(int $id, string $type): User
{
    return (new User)->forceFill([
        'id' => $id, 'name' => 'Pengguna Uji', 'username' => "uji{$id}", 'account_type' => $type,
        'study_program_id' => 1, 'class' => null, 'is_active' => true, 'must_change_password' => false,
    ]);
}

beforeEach(function (): void {
    config(['modul1.contracts' => 'fake']);
    (new Modul1ContractFallbackProvider(app()))->boot();
    app(RevisionDemoStore::class)->reset(1);
    $this->withoutVite();
});

it('mengarahkan tamu ke halaman login', function (): void {
    $this->get('/revisi')->assertRedirect('/login');
});

it('menampilkan halaman revisi untuk mahasiswa anggota kelompok', function (): void {
    $this->actingAs(revisionUser(1, 'student'));

    Livewire::test(StudentRevisionPage::class)
        ->assertSee('Revisi Pasca Seminar Proposal')
        ->assertSee('Sisa 3 hari')
        ->assertSee('0/4 respon ditulis')
        ->assertSee('Belum ada kiriman.');
});

it('menolak dosen', function (): void {
    $this->actingAs(revisionUser(101, 'lecturer'));

    Livewire::test(StudentRevisionPage::class)->assertForbidden();
});

it('mewajibkan berkas revisi', function (): void {
    $this->actingAs(revisionUser(1, 'student'));

    Livewire::test(StudentRevisionPage::class)
        ->call('isiResponContoh')
        ->call('mintaKonfirmasi')
        ->assertHasErrors(['berkas' => 'required'])
        ->assertSet('tampilkanKonfirmasi', false);
});

it('menahan kiriman bila ada lembar yang belum ditanggapi', function (): void {
    $this->actingAs(revisionUser(1, 'student'));

    Livewire::test(StudentRevisionPage::class)
        ->call('gunakanBerkasContoh')
        ->set('tanggapan.103', 'Sudah diperbaiki.')
        ->call('mintaKonfirmasi')
        ->assertHasErrors('responses')
        ->assertSee('Lembar masukan Penguji 2 belum ditanggapi.')
        ->assertSet('tampilkanKonfirmasi', false);
});

it('mengirim revisi lewat konfirmasi lalu menunggu persetujuan', function (): void {
    $this->actingAs(revisionUser(1, 'student'));

    Livewire::test(StudentRevisionPage::class)
        ->set('berkas', UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF"))
        ->call('isiResponContoh')
        ->call('mintaKonfirmasi')
        ->assertSet('tampilkanKonfirmasi', true)
        ->assertSee('Kirim revisi?')
        ->call('kirim')
        ->assertHasNoErrors()
        ->assertSee('Diperiksa')
        ->assertSee('Respon terkirim.')
        ->assertSee('revisi.pdf')
        ->assertDontSee('Pilih berkas');

    expect(app(RevisionDemoStore::class)->latest(1)?->version)->toBe(1);
});

it('menerima kiriman kedua setelah revisi dikembalikan', function (): void {
    $this->actingAs(revisionUser(1, 'student'));
    $store = app(RevisionDemoStore::class);
    $store->applyScenario(1, 'dikembalikan', 1);

    Livewire::test(StudentRevisionPage::class)
        ->assertSee('Revisi dikembalikan oleh Samuel Pardede')
        ->call('gunakanBerkasContoh')
        ->call('mintaKonfirmasi')
        ->call('kirim')
        ->assertHasNoErrors()
        ->assertDontSee('Revisi dikembalikan oleh');

    expect($store->latest(1)?->version)->toBe(2)
        ->and($store->status(1))->toBe(RevisionStatus::InProgress);
});

it('menampilkan keadaan tanpa tenggat dan selesai', function (): void {
    $this->actingAs(revisionUser(1, 'student'));
    $store = app(RevisionDemoStore::class);

    $store->applyScenario(1, 'tanpa-tenggat', 1);
    Livewire::test(StudentRevisionPage::class)->assertSee('Belum ditetapkan');

    $store->applyScenario(1, 'selesai', 1);
    Livewire::test(StudentRevisionPage::class)
        ->assertSee('Revisi selesai')
        ->assertSee('4/4')
        ->assertSee('Sidang TA-I · aktif')
        ->assertDontSee('Pilih berkas');
});

it('merender halaman penuh dengan tanda pada menu Revisi', function (): void {
    $this->actingAs(revisionUser(1, 'student'));

    $this->get('/revisi')->assertOk()->assertSee('Revisi Pasca Seminar Proposal');
});
