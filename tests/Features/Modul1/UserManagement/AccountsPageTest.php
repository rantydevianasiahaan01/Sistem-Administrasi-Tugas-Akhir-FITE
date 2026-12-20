<?php

declare(strict_types=1);

// Halaman Akun Pengguna BAAF (/kelola-akun, Figma B02): buat akun + kata sandi awal tampil sekali,
// ubah, nonaktifkan/aktifkan, reset kata sandi dengan verifikasi identitas, pemegang Koordinator.

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Livewire\Accounts;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->mhs = Seed::user(AccountType::Student, $this->if);
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if);
});

it('hanya BAAF yang bisa membuka /kelola-akun', function () {
    $this->actingAs($this->baaf)->get('/kelola-akun')->assertOk()->assertSeeLivewire(Accounts::class)->assertDontSee('Prototipe');
    $this->actingAs($this->mhs)->get('/kelola-akun')->assertForbidden();
});

it('BAAF membuat akun mahasiswa; kata sandi awal tampil sekali, peran spatie terpasang, wajib ganti sandi', function () {
    $this->actingAs($this->baaf);
    $page = Livewire::test(Accounts::class)
        ->call('create')
        ->set('name', 'Gideon Jomok')->set('username', 'IFS24036')->set('formRole', 'mahasiswa')
        ->set('formProgram', (string) $this->if)->set('formClass', 'IF-24')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('Akun Gideon Jomok dibuat');

    $user = User::query()->where('username', 'IFS24036')->firstOrFail(); // disimpan persis seperti diketik (9 Des 2026)
    $plain = $page->get('credential')['password'];
    expect($user->hasRole('mahasiswa'))->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->class)->toBe('IF-24')
        ->and(Hash::check($plain, $user->password))->toBeTrue();
});

it('validasi: username unik dan format, prodi wajib selain BAAF', function () {
    $this->actingAs($this->baaf);
    Livewire::test(Accounts::class)->call('create')
        ->set('name', 'Duplikat')->set('username', $this->mhs->username)->set('formRole', 'dosen')->set('formProgram', '')
        ->call('save')
        ->assertHasErrors(['username', 'formProgram']);
    Livewire::test(Accounts::class)->call('create')
        ->set('name', 'Salah')->set('username', 'ab')->set('formRole', 'baaf')
        ->call('save')->assertHasErrors(['username']);
});

it('ubah nama, nonaktifkan lalu aktifkan; tidak bisa menonaktifkan diri sendiri', function () {
    $this->actingAs($this->baaf);
    Livewire::test(Accounts::class)->call('edit', $this->mhs->id)->set('name', 'Nama Baru')->call('save')->assertSee('diperbarui');
    expect($this->mhs->refresh()->name)->toBe('Nama Baru');

    Livewire::test(Accounts::class)->call('toggleActive', $this->mhs->id)->assertSee('dinonaktifkan');
    expect($this->mhs->refresh()->is_active)->toBeFalse();
    Livewire::test(Accounts::class)->call('toggleActive', $this->mhs->id)->assertSee('diaktifkan');
    expect($this->mhs->refresh()->is_active)->toBeTrue();

    // BAAF tidak dapat mengubah / menonaktifkan akunnya sendiri; tombolnya pun tidak tampil (hanya Reset sandi).
    Livewire::test(Accounts::class)->call('toggleActive', $this->baaf->id)->assertForbidden();
    Livewire::test(Accounts::class)->call('edit', $this->baaf->id)->assertForbidden();
    Livewire::test(Accounts::class)->call('startReset', $this->baaf->id)->assertOk()->assertSee('(akun Anda)');
});

it('reset kata sandi wajib verifikasi identitas', function () {
    $this->actingAs($this->baaf);
    Livewire::test(Accounts::class)->call('startReset', $this->dosen->id)->call('confirmReset')->assertHasErrors(['identityVerified']);
    // DEF-M00-007: jenis identitas kosong/tidak valid memakai pesan AC2.
    foreach (['', 'SIM'] as $jenis) {
        Livewire::test(Accounts::class)->call('startReset', $this->dosen->id)->set('identityVerified', true)->set('identityType', $jenis)
            ->call('confirmReset')->assertHasErrors(['identityType' => 'Centang konfirmasi bahwa identitas sudah diperiksa tatap muka.']);
    }

    $page = Livewire::test(Accounts::class)->call('startReset', $this->dosen->id)
        ->set('identityType', 'KTP')->set('identityVerified', true)->call('confirmReset')->assertHasNoErrors();
    $dosen = $this->dosen->refresh();
    expect($dosen->must_change_password)->toBeTrue()
        ->and($dosen->password_reset_identity)->toBe('KTP')
        ->and(Hash::check($page->get('credential')['password'], $dosen->password))->toBeTrue();
});

it('satu akun Koordinator aktif per prodi', function () {
    $koor = Seed::user(AccountType::Coordinator, $this->if);
    $this->actingAs($this->baaf);
    Livewire::test(Accounts::class)->call('create')
        ->set('name', 'Koor kedua')->set('username', 'koor.kedua')->set('formRole', 'koordinator')->set('formProgram', (string) $this->if)
        ->call('save')->assertSet('problem', fn ($p) => is_string($p) && $p !== '');
    expect(User::query()->where('username', 'koor.kedua')->exists())->toBeFalse();
});

it('tampilan sesuai Figma B02: judul Akun Pengguna, tanpa tab Pemegang akun Koordinator, ubah lewat modal', function () {
    $this->actingAs($this->baaf);
    $this->get('/kelola-akun')->assertOk()
        ->assertSee('Akun Pengguna')->assertSee('Impor Akun')->assertSee('Akun yang dinonaktifkan tidak dihapus')
        ->assertDontSee('Pemegang akun Koordinator');

    $mhs = Seed::user(AccountType::Student, $this->if);
    Livewire::test(Accounts::class)->call('edit', $mhs->id)
        ->assertSee('Ubah akun')->assertSee($mhs->username.' · NIM/NIP tidak dapat diubah')
        ->assertSee('Koordinator TA')->assertDontSee('Dosen Pembimbing');
});
