<?php

declare(strict_types=1);

// Revisi Akun Pengguna (masukan 7 Des 2026): peran Dosen Pembimbing/Penguji, ubah peran, impor dua langkah
// (draf → konfirmasi) + riwayat, NIM/NIP terdaftar tidak ditimpa/digandakan, template .xlsx/.csv.

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Grouping\Services\SupervisorService;
use App\Modules\Modul1\Features\UserManagement\Livewire\Accounts;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use App\Shared\Spreadsheet\SpreadsheetWriter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

it('membuat Dosen Pembimbing dan Dosen Penguji; daftar menampilkan kemampuan dan filter per peran', function () {
    foreach (['0301' => 'dosen_pembimbing', '0302' => 'dosen_penguji'] as $nip => $role) {
        Livewire::test(Accounts::class)->call('create')->set('formRole', $role)->set('username', $nip)
            ->set('name', "Dosen $nip")->set('formProgram', (string) $this->if)->call('save')->assertHasNoErrors();
    }
    $p = User::query()->where('username', '0301')->sole();
    $u = User::query()->where('username', '0302')->sole();
    expect($p->account_type)->toBe(AccountType::Lecturer)->and($p->can_supervise)->toBeTrue()->and($p->can_examine)->toBeFalse()
        ->and($u->can_supervise)->toBeFalse()->and($u->can_examine)->toBeTrue()->and($u->hasRole('dosen'))->toBeTrue();

    Livewire::test(Accounts::class)->set('role', 'dosen_pembimbing')->assertSee('Dosen 0301')->assertDontSee('Dosen 0302');
    Livewire::test(Accounts::class)->set('role', 'dosen_penguji')->assertSee('Dosen 0302')->assertDontSee('Dosen 0301');
});

it('NIM/NIP terdaftar ditolak walau beda huruf besar/kecil atau nol di depan', function () {
    Seed::user(AccountType::Lecturer, $this->if, '0309198801');
    Livewire::test(Accounts::class)->call('create')->set('formRole', 'dosen')->set('username', '309198801')
        ->set('name', 'Ganda')->set('formProgram', (string) $this->if)->call('save')->assertHasErrors('username');
    expect(User::query()->where('name', 'Ganda')->exists())->toBeFalse();
    expect(app(UserAccountService::class)->registeredUsernames(['309198801', 'baru']))->toBe(['309198801' => '0309198801']);
});

it('ubah peran lewat tombol Ubah: dosen → dosen penguji; jenis akun terkunci bila sudah ada data TA', function () {
    $d = Seed::user(AccountType::Lecturer, $this->if);
    Livewire::test(Accounts::class)->call('edit', $d->id)->set('formRole', 'dosen_penguji')->call('save')->assertHasNoErrors();
    expect($d->refresh()->can_supervise)->toBeFalse();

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
        ['0309198811', 'Bu Ranti', 'Dosen Pembimbing', 'IF', ''],   // siap
        ['0309198812', 'Pak Joko', 'Dosen Penguji', 'S1IF', ''],    // siap (S1IF = IF)
        ['11s20002', 'Ganda file', 'Mahasiswa', 'IF', ''],          // ganda di berkas → dilewati
        ['koor.x', 'Koordinator', 'Koordinator TA', 'IF', ''],      // bermasalah
    ]))->call('startImport')->assertHasNoErrors()->assertSee('Draf impor')->assertSee('3 siap dibuat')->assertSee('Impor 3 akun');

    $draft = UserImport::query()->latest('id')->first();
    expect($draft->status)->toBe('draft')->and(User::query()->where('username', '11s20002')->exists())->toBeFalse();

    $page->call('confirmImport')->assertSee('3 akun dibuat');
    expect($lama->refresh()->name)->toBe('Nama Asli')
        ->and(User::query()->where('username', '11s20001')->count())->toBe(1)
        ->and(User::query()->where('username', '0309198811')->value('can_examine'))->toBeFalse()
        ->and(User::query()->where('username', '0309198812')->value('can_supervise'))->toBeFalse()
        ->and(array_column($draft->refresh()->created_accounts, 'username'))->toBe(['11s20002', '0309198811', '0309198812']);

    // Impor ulang berkas yang sama: semuanya sudah terdaftar, tidak ada akun ganda.
    Livewire::test(Accounts::class)->set('tab', 'impor')->set('importFile', berkasAkun([['11s20002', 'Lagi', 'Mahasiswa', 'IF', '']]))
        ->call('startImport')->assertSee('0 siap dibuat')->assertSee('Sudah terdaftar sebagai akun 11s20002');
    expect(User::query()->where('username', '11s20002')->count())->toBe(1);

    Livewire::test(Accounts::class)->set('tab', 'impor')->assertSee('Riwayat impor')->assertSee('3 dibuat')
        ->call('toggleHistory', $draft->id)->assertSee('11s20002 · Rachel');
});

it('draf dapat dibatalkan tanpa membuat akun; template .csv mengikuti kolom daftar akun', function () {
    Livewire::test(Accounts::class)->set('tab', 'impor')->set('importFile', berkasAkun([['11s20077', 'X', 'Mahasiswa', 'IF', '']]))
        ->call('startImport')->call('cancelImport')->assertSee('Draf impor dibatalkan');
    expect(User::query()->where('username', '11s20077')->exists())->toBeFalse()
        ->and(UserImport::query()->latest('id')->value('status'))->toBe('cancelled');

    $csv = $this->get(route('m1.akun.import-template', ['format' => 'csv']))->assertOk()->streamedContent();
    expect($csv)->toContain('NIM/NIP,Nama,Peran,Prodi,Kelas')->toContain('Dosen Penguji');
});

it('penetapan pembimbing menolak dosen yang hanya penguji', function () {
    $penguji = Seed::user(AccountType::Lecturer, $this->if);
    $penguji->forceFill(['can_supervise' => false])->save();
    $koor = Seed::user(AccountType::Coordinator, $this->if);
    $period = Seed::period($this->if);
    $g = Seed::group($this->if, $period, $koor->id, [], 'TAIF-1');

    expect(fn () => app(SupervisorService::class)->assign($g, $penguji->id, null, $koor->id))
        ->toThrow(ValidationException::class);
    expect(DB::table('group_lecturers')->where('ta_group_id', $g)->count())->toBe(0);
});
