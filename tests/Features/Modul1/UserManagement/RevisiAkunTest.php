<?php

declare(strict_types=1);

// Revisi Akun Pengguna (masukan 7 Des 2026): peran Dosen Pembimbing/Penguji, ubah peran, impor dua langkah
// (draf → konfirmasi) + riwayat, NIM/NIP terdaftar tidak ditimpa/digandakan, template .xlsx/.csv.

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Livewire\Accounts;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use App\Shared\Spreadsheet\SpreadsheetWriter;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

function berkasAkun(array $rows, string $name = 'akun.xlsx'): UploadedFile
{
    $path = (new SpreadsheetWriter)->write(['NIM/NIP', 'Nama', 'Peran', 'Prodi', 'Kelas'], $rows);

    return UploadedFile::fake()->createWithContent($name, (string) file_get_contents($path));
}

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->actingAs($this->baaf);
});

it('pilihan peran saat membuat akun hanya Mahasiswa, Dosen, dan Koordinator TA', function () {
    Livewire::test(Accounts::class)->call('create')
        ->assertSee('value="mahasiswa"', false)->assertSee('value="dosen"', false)->assertSee('value="koordinator"', false)
        ->assertDontSee('wire:model.live="formRole" value="baaf"', false)->assertDontSee('Dosen Pembimbing')->assertDontSee('Dosen Penguji')
        ->set('formRole', 'baaf')->set('username', 'baaf.x')->set('name', 'X')->call('save')->assertHasErrors('formRole');
    Livewire::test(Accounts::class)->call('create')->set('formRole', 'dosen')->set('username', '0301')
        ->set('name', 'Dosen 0301')->set('formProgram', (string) $this->if)->call('save')->assertHasNoErrors();
    expect(User::query()->where('username', '0301')->sole()->account_type)->toBe(AccountType::Lecturer);
});

it('NIM/NIP terdaftar ditolak walau beda huruf besar/kecil atau nol di depan', function () {
    Seed::user(AccountType::Lecturer, $this->if, '0309198801');
    Livewire::test(Accounts::class)->call('create')->set('formRole', 'dosen')->set('username', '309198801')
        ->set('name', 'Ganda')->set('formProgram', (string) $this->if)->call('save')->assertHasErrors('username');
    expect(User::query()->where('name', 'Ganda')->exists())->toBeFalse();
    expect(app(UserAccountService::class)->registeredUsernames(['309198801', 'baru']))->toBe(['309198801' => '0309198801']);
});

it('ubah peran lewat tombol Ubah: mahasiswa → dosen; jenis akun terkunci bila sudah ada data TA', function () {
    $m = Seed::user(AccountType::Student, $this->if);
    Livewire::test(Accounts::class)->call('edit', $m->id)->set('formRole', 'dosen')->set('formProgram', (string) $this->if)
        ->call('save')->assertHasNoErrors();
    expect($m->refresh()->account_type)->toBe(AccountType::Lecturer)->and($m->hasRole('dosen'))->toBeTrue()->and($m->hasRole('mahasiswa'))->toBeFalse();

    $m2 = Seed::user(AccountType::Student, $this->if);
    Seed::registration($m2->id, Seed::period($this->if), [], 'eligible');
    Livewire::test(Accounts::class)->call('edit', $m2->id)->assertSee('sudah punya pendaftaran')
        ->set('formRole', 'dosen')->call('save')->assertHasErrors('formRole');
    expect($m2->refresh()->account_type)->toBe(AccountType::Student);
});

it('BAAF hanya bisa reset sandi akunnya sendiri: tombol Ubah/Nonaktifkan tidak tampil di barisnya', function () {
    $html = Livewire::test(Accounts::class)->set('role', 'baaf')->html();
    expect(substr_count($html, 'wire:click="edit('.$this->baaf->id.')"'))->toBe(0)
        ->and(substr_count($html, 'wire:click="toggleActive('.$this->baaf->id.')"'))->toBe(0)
        ->and(substr_count($html, 'wire:click="startReset('.$this->baaf->id.')"'))->toBe(1);
});

it('impor dua langkah: draf pratinjau → konfirmasi; terdaftar dilewati tidak ditimpa; riwayat mencatat akun', function () {
    $lama = Seed::user(AccountType::Student, $this->if, '11s20001');
    $lama->forceFill(['name' => 'Nama Asli'])->save();

    $page = Livewire::test(Accounts::class)->set('tab', 'impor')->set('importFile', berkasAkun([
        ['11S20001', 'Nama Timpa', 'Mahasiswa', 'IF', ''],          // terdaftar → dilewati
        ['11s20002', 'Rachel', 'Mahasiswa', 'IF', '13IF1'],         // siap
        ['0309198811', 'Bu Ranti', 'Dosen', 'IF', ''],              // siap
        ['0309198812', 'Pak Joko', 'Dosen Penguji', 'S1IF', ''],    // siap sebagai Dosen (S1IF = IF)
        ['11s20002', 'Ganda file', 'Mahasiswa', 'IF', ''],          // ganda di berkas → dilewati
        ['baaf.x', 'BAAF', 'BAAF', 'IF', ''],                       // bermasalah: BAAF tidak lewat impor
    ]))->call('startImport')->assertHasNoErrors()->assertSee('Draf impor')->assertSee('3 siap dibuat')->assertSee('Impor 3 akun');

    $draft = UserImport::query()->latest('id')->first();
    expect($draft->status)->toBe('draft')->and(User::query()->where('username', '11s20002')->exists())->toBeFalse();

    $page->call('confirmImport')->assertSee('3 akun dibuat');
    expect($lama->refresh()->name)->toBe('Nama Asli')
        ->and(User::query()->where('username', '11s20001')->count())->toBe(1)
        ->and(User::query()->where('username', '0309198812')->sole()->account_type)->toBe(AccountType::Lecturer)
        ->and(array_column($draft->refresh()->created_accounts, 'username'))->toBe(['11S20002', '0309198811', '0309198812']);

    // Impor ulang berkas yang sama: semuanya sudah terdaftar, tidak ada akun ganda.
    Livewire::test(Accounts::class)->set('tab', 'impor')->set('importFile', berkasAkun([['11s20002', 'Lagi', 'Mahasiswa', 'IF', '']]))
        ->call('startImport')->assertSee('0 siap dibuat')->assertSee('Sudah terdaftar sebagai akun 11S20002');
    expect(User::query()->where('username', '11S20002')->count())->toBe(1);

    Livewire::test(Accounts::class)->set('tab', 'impor')->assertSee('Riwayat impor')->assertSee('3 dibuat')
        ->call('toggleHistory', $draft->id)->assertSee('11S20002 · Rachel');
});

it('draf dapat dibatalkan tanpa membuat akun; template .csv mengikuti kolom daftar akun', function () {
    Livewire::test(Accounts::class)->set('tab', 'impor')->set('importFile', berkasAkun([['11s20077', 'X', 'Mahasiswa', 'IF', '']]))
        ->call('startImport')->call('cancelImport')->assertSee('Draf impor dibatalkan');
    expect(User::query()->where('username', '11s20077')->exists())->toBeFalse()
        ->and(UserImport::query()->latest('id')->value('status'))->toBe('cancelled');

    $csv = $this->get(route('m1.akun.import-template', ['format' => 'csv']))->assertOk()->streamedContent();
    expect($csv)->toContain('NIM/NIP,Nama,Peran,Prodi,Kelas')->toContain('Dosen')->not->toContain('Dosen Penguji');
});

it('impor Koordinator TA: hanya satu aktif per prodi', function () {
    Seed::user(AccountType::Coordinator, $this->if);
    $te = Seed::program('TE');
    Livewire::test(Accounts::class)->set('tab', 'impor')->set('importFile', berkasAkun([
        ['koor.if2', 'Koor IF Kedua', 'Koordinator TA', 'IF', ''],   // IF sudah punya
        ['koor.te', 'Koor TE', 'Koordinator TA', 'TE', ''],          // siap
        ['koor.te2', 'Koor TE Ganda', 'Koordinator TA', 'TE', ''],   // ganda di berkas
    ]))->call('startImport')->assertSee('1 siap dibuat')->assertSee('sudah punya akun Koordinator TA aktif');
});

it('NIM disimpan persis seperti diketik (11S24028) dan login harus sama persis (revisi 9 Des 2026)', function () {
    Livewire::test(Accounts::class)->call('create')->set('formRole', 'mahasiswa')->set('username', ' 11S24028 ')
        ->set('name', 'Kifran')->set('formProgram', (string) $this->if)->call('save')->assertHasNoErrors();
    $u = User::query()->where('username', '11S24028')->first();
    expect($u)->not->toBeNull()->and(User::query()->where('username', '11s24028')->exists())->toBeFalse();

    // Varian huruf kecil dianggap NIM yang sama: ditolak, tidak digandakan.
    Livewire::test(Accounts::class)->call('create')->set('formRole', 'mahasiswa')->set('username', '11s24028')
        ->set('name', 'Ganda')->set('formProgram', (string) $this->if)->call('save')->assertHasErrors('username');

    $u->forceFill(['password' => 'Rahasia123!', 'must_change_password' => false])->save();
    auth()->logout();
    $this->post('/login', ['username' => '11s24028', 'password' => 'Rahasia123!'])->assertSessionHasErrors('username');
    $this->assertGuest();
    $this->post('/login', ['username' => '11S24028', 'password' => 'Rahasia123!'])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($u);
});

it('NIM mahasiswa yang diketik huruf kecil disimpan berhuruf kapital (11s24030 → 11S24030); NIP/username dosen tetap', function () {
    Livewire::test(Accounts::class)->call('create')->set('formRole', 'mahasiswa')->set('username', '11s24030')
        ->set('name', 'Mhs')->set('formProgram', (string) $this->if)->call('save')->assertHasNoErrors();
    Livewire::test(Accounts::class)->call('create')->set('formRole', 'dosen')->set('username', 'rina.dosen')
        ->set('name', 'Dosen')->set('formProgram', (string) $this->if)->call('save')->assertHasNoErrors();

    expect(User::query()->where('username', '11S24030')->exists())->toBeTrue()
        ->and(User::query()->where('username', 'rina.dosen')->exists())->toBeTrue();
});

it('Daftar akun menampilkan akun terbaru di urutan teratas (9 Des 2026)', function () {
    Livewire::test(Accounts::class)->call('create')->set('formRole', 'mahasiswa')->set('username', '11S24099')
        ->set('name', 'Akun Paling Baru')->set('formProgram', (string) $this->if)->call('save')->assertHasNoErrors();

    $html = Livewire::test(Accounts::class)->html();
    $posisiBaru = strpos($html, 'Akun Paling Baru');
    expect($posisiBaru)->not->toBeFalse();
    foreach (User::query()->where('username', '<>', '11S24099')->where('account_type', '<>', AccountType::Service->value)->pluck('name') as $lain) {
        $posisi = strpos($html, e($lain));
        if ($posisi !== false) {
            expect($posisiBaru)->toBeLessThan($posisi);
        }
    }
});
