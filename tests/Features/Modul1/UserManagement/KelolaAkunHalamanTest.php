<?php

declare(strict_types=1);

// Halaman web Kelola Akun /kelola/akun (FR-M00-03, Route API v3 §4.6).
// Desain: Figma 04 · BAAF FITE › B02 · BAAF · Kelola Akun + modal B02_01–B02_05.

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Livewire\Accounts;
use App\Modules\Modul1\Features\UserManagement\Livewire\CoordinatorHolders;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;
use Tests\TestCase;

// PostgreSQL asli (skema dari schema/); RefreshDatabase diblokir, jadi pakai DatabaseTransactions.
uses(TestCase::class, DatabaseTransactions::class);

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->koorIf = Seed::user(AccountType::Coordinator, $this->if);
});

it('menu BAAF "Kelola Akun" sekarang punya route', function () {
    expect(Route::has('m1.akun.index'))->toBeTrue();
});

it('BAAF membuka /kelola/akun; peran lain ditolak (AC6)', function () {
    $this->actingAs($this->baaf)->get('/kelola/akun')->assertOk()->assertSee('Kelola Akun');
    $this->actingAs($this->baaf)->get('/kelola/akun?tab=pemegang')->assertOk()->assertSee('Pemegang akun Koordinator');
    $this->actingAs($this->baaf)->get('/kelola/akun?tab=impor')->assertOk()->assertSee('Unduh template');

    $this->actingAs($this->koorIf)->get('/kelola/akun')->assertForbidden();
});

it('Buat akun: kata sandi awal tampil sekali dan pengguna wajib menggantinya', function () {
    $this->actingAs($this->baaf);

    $c = Livewire::test(Accounts::class)
        ->call('openCreate')
        ->set('username', ' 11S22071 ')->set('name', 'Rachel Sitorus')
        ->set('roleName', 'mahasiswa')->set('studyProgramId', $this->if)->set('className', '13IF1')
        ->call('storeAccount')
        ->assertHasNoErrors()
        ->assertSet('modal', null)
        ->assertSee('tampil sekali');

    $user = User::query()->where('username', '11s22071')->firstOrFail();
    expect(Hash::check($c->get('secret'), $user->password))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->class)->toBe('13IF1');

    // Aksi berikutnya menghapus kata sandi dari layar (R9).
    $c->call('openEdit', $user->id)->assertSet('secret', null);
});

it('Buat akun: prodi wajib selain BAAF; username unik', function () {
    $this->actingAs($this->baaf);

    Livewire::test(Accounts::class)
        ->call('openCreate')
        ->set('username', $this->koorIf->username)->set('name', 'Dosen Baru')->set('roleName', 'dosen')
        ->call('storeAccount')
        ->assertHasErrors(['username', 'studyProgramId']);
});

it('Koordinator kedua untuk prodi yang sama ditolak (AC9)', function () {
    $this->actingAs($this->baaf);

    Livewire::test(Accounts::class)
        ->call('openCreate')
        ->set('username', 'koor.if.baru')->set('name', 'Koordinator TA IF 2')
        ->set('roleName', 'koordinator')->set('studyProgramId', $this->if)
        ->call('storeAccount')
        ->assertSet('problem', 'Prodi ini sudah memiliki akun Koordinator TA aktif. Nonaktifkan akun lama lebih dulu.');

    expect(User::query()->where('username', 'koor.if.baru')->exists())->toBeFalse();
});

it('Reset kata sandi wajib verifikasi identitas (AC4)', function () {
    $mhs = Seed::user(AccountType::Student, $this->if);
    $this->actingAs($this->baaf);

    $c = Livewire::test(Accounts::class)
        ->call('openReset', $mhs->id)
        ->call('resetPassword')
        ->assertHasErrors(['identityVerified']);

    $c->set('identityVerified', true)->set('identityType', 'KTM')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertSet('secretFor', $mhs->username);

    expect($mhs->refresh()->must_change_password)->toBeTrue()
        ->and($mhs->password_reset_identity)->toBe('KTM');
});

it('Nonaktifkan lalu aktifkan akun; akun tidak dihapus', function () {
    $dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->actingAs($this->baaf);

    Livewire::test(Accounts::class)
        ->call('openStatus', $dosen->id)->call('toggleStatus')
        ->assertSet('notice', "Akun {$dosen->name} dinonaktifkan.");
    expect($dosen->refresh()->is_active)->toBeFalse();

    Livewire::test(Accounts::class)
        ->call('openStatus', $dosen->id)->call('toggleStatus');
    expect($dosen->refresh()->is_active)->toBeTrue();
});

it('Ganti pemegang akun Koordinator dengan dosen prodi yang sama', function () {
    $dosen = Seed::user(AccountType::Lecturer, $this->if);
    $this->actingAs($this->baaf);

    Livewire::test(CoordinatorHolders::class)
        ->call('openAssign', $this->koorIf->id)
        ->set('lecturerId', $dosen->id)->set('startedAt', '2026-12-01')
        ->call('assign')
        ->assertHasNoErrors()
        ->assertSee($dosen->name);
});

it('komponen menolak aksi dari peran selain BAAF', function () {
    $this->actingAs($this->koorIf);

    Livewire::test(Accounts::class)->assertForbidden();
});
