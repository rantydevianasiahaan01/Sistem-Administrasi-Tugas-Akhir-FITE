<?php

declare(strict_types=1);

// Revisi Akun Pengguna (masukan 7 Des 2026): peran Dosen Pembimbing/Penguji, ubah peran, impor dua langkah
// (draf → konfirmasi) + riwayat, NIM/NIP terdaftar tidak ditimpa/digandakan, template .xlsx/.csv.

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Livewire\Accounts;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use App\Shared\Spreadsheet\SpreadsheetReader;
use App\Shared\Spreadsheet\SpreadsheetWriter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
    ]))->call('startImport')->assertHasNoErrors()->assertSee('Draf impor')->assertSee('3 siap dibuat')->assertSee('Buat 3 akun');

    $draft = UserImport::query()->latest('id')->first();
    expect($draft->status)->toBe('draft')->and(User::query()->where('username', '11s20002')->exists())->toBeFalse();

    $page->call('confirmImport')->assertSee('3 akun dibuat')->assertSee('Kata sandi awal · 3 akun dibuat')->assertSee('••••••••••');
    // Kata sandi tiap akun tampil sekali: cocok dengan hash, berkas terenkripsi langsung dihapus, tidak bisa diunduh lagi.
    $sandi = collect($page->get('importCredentials'))->keyBy('username');
    expect($sandi->keys()->all())->toBe(['11S20002', '0309198811', '0309198812'])
        ->and(Hash::check($sandi['11S20002']['password'], User::query()->where('username', '11S20002')->value('password')))->toBeTrue()
        ->and($draft->refresh()->credentials_downloaded_at)->not->toBeNull()
        ->and(Storage::disk('local')->exists("user-imports/{$draft->id}/credentials.enc"))->toBeFalse();
    // Hasil impor dapat diunduh sebagai .xlsx: tiap akun lengkap dengan peran, prodi, kelas, dan kata sandi awal.
    $page->call('downloadImportResult')->assertFileDownloaded();
    $xlsx = tempnam(sys_get_temp_dir(), 'hasil');
    file_put_contents($xlsx, base64_decode($page->effects['download']['content']));
    $hasil = collect((new SpreadsheetReader)->read($xlsx, 'xlsx'))->pluck('values')->keyBy('nim_nip');
    @unlink($xlsx);
    expect($hasil->keys()->all())->toBe(['11S20002', '0309198811', '0309198812'])
        ->and($hasil['11S20002'])->toMatchArray(['nama' => 'Rachel', 'peran' => 'Mahasiswa', 'prodi' => 'IF', 'kelas' => '13IF1',
            'kata_sandi_awal' => $sandi['11S20002']['password']])
        ->and($hasil['0309198812']['peran'])->toBe('Dosen');

    $page->assertSee($sandi['0309198811']['password'])->assertSee('Kata sandi diserahkan')
        ->call('dismissImportCredentials')->assertDontSee($sandi['0309198811']['password'])
        ->call('downloadImportResult')->assertSee('tidak dapat ditampilkan ulang');
    $this->get(route('m1.akun.import-credentials', $draft->id))->assertStatus(410);
    expect($lama->refresh()->name)->toBe('Nama Asli')
        ->and(User::query()->where('username', '11s20001')->count())->toBe(1)
        ->and(User::query()->where('username', '0309198812')->sole()->account_type)->toBe(AccountType::Lecturer)
        ->and(array_column($draft->refresh()->created_accounts, 'username'))->toBe(['11S20002', '0309198811', '0309198812']);

    // Impor ulang berkas yang sama: semuanya sudah terdaftar, tidak ada akun ganda.
    Livewire::test(Accounts::class)->set('tab', 'impor')->set('importFile', berkasAkun([['11s20002', 'Lagi', 'Mahasiswa', 'IF', '']]))
        ->call('startImport')->assertSee('0 siap dibuat')->assertSee('NIM/NIP sudah terdaftar sebagai akun 11S20002');
    expect(User::query()->where('username', '11S20002')->count())->toBe(1);

    Livewire::test(Accounts::class)->set('tab', 'impor')->assertSee('Riwayat impor')->assertSeeText('3 dibuat')
        ->call('toggleHistory', $draft->id)->assertSee('Akun dibuat')->assertSee('Rachel')->assertSee('Baris 2');
});

it('draf dapat dibatalkan tanpa membuat akun; template .csv mengikuti kolom daftar akun', function () {
    Livewire::test(Accounts::class)->set('tab', 'impor')->set('importFile', berkasAkun([['11s20077', 'X', 'Mahasiswa', 'IF', '']]))
        ->call('startImport')->call('cancelImport')->assertSee('Draf impor dibatalkan');
    expect(User::query()->where('username', '11s20077')->exists())->toBeFalse()
        ->and(UserImport::query()->latest('id')->value('status'))->toBe('cancelled');

    $csv = $this->get(route('m1.akun.import-template', ['format' => 'csv']))->assertOk()->streamedContent();
    expect($csv)->toContain('NIM/NIP,Nama,Peran,Prodi,Kelas')->toContain('Dosen')->not->toContain('Dosen Penguji');

    $this->get(route('m1.akun.import-template'))->assertOk()->assertDownload('template-impor-pengguna.xlsx');
    // Tombol template berupa unduhan biasa, bukan pindah halaman Livewire.navigate (hasilnya berkas rusak/halaman kosong).
    $html = Livewire::test(Accounts::class)->set('tab', 'impor')->html();
    expect($html)->toMatch('/href="[^"]*template-impor"[^>]*\sdownload/')
        ->toMatch('/href="[^"]*template-impor\?format=csv"[^>]*\sdownload/');
});

it('impor Koordinator TA: hanya satu aktif per prodi', function () {
    Seed::user(AccountType::Coordinator, $this->if);
    $te = Seed::program('TE');
    Livewire::test(Accounts::class)->set('tab', 'impor')->set('importFile', berkasAkun([
        ['koor.if2', 'Koor IF Kedua', 'Koordinator TA', 'IF', ''],   // IF sudah punya
        ['koor.te', 'Koor TE', 'Koordinator TA', 'TE', ''],          // siap
        ['koor.te2', 'Koor TE Ganda', 'Koordinator TA', 'TE', ''],   // ganda di berkas
    ]))->call('startImport')->assertSee('1 siap dibuat')->assertSee('sudah punya akun Koordinator TA aktif. Satu prodi hanya boleh satu.');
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

it('Daftar Akun: Hapus filter, reset kata sandi lewat modal, kata sandi awal tersamar sampai dibuka', function () {
    $m = Seed::user(AccountType::Student, $this->if, '11S24901');
    Livewire::test(Accounts::class)->set('search', 'tidak-ada')->assertSee('0 akun cocok dengan filter.')->assertSee('Tidak ada akun yang cocok')
        ->call('clearFilters')->assertSet('search', '')->assertDontSee('akun cocok dengan filter.')
        ->call('startReset', $m->id)->assertSee('aria-labelledby="judul-reset"', false)->assertSee($m->name.' · 11S24901')
        ->set('identityVerified', true)->call('confirmReset')->assertHasNoErrors()
        ->assertSet('credential.name', $m->name)->assertSee('Kata sandi direset · kata sandi awal hanya tampil sekali')->assertSee('••••••••••');
});
