<?php

declare(strict_types=1);

// Kelola Akun BAAF: hapus permanen akun yang belum punya riwayat data TA (15 Des 2026).

use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Livewire\Accounts;
use App\Modules\Modul1\Features\UserManagement\Services\UserAccountService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->period = Seed::period($this->if);
    $this->baaf = Seed::user(AccountType::Baaf);
    $this->baru = Seed::user(AccountType::Student, $this->if);
});

/** Sesi web dan token API milik pengguna, agar terlihat ikut terhapus atau ikut dipulihkan. */
function beriSesiDanToken(User $user): void
{
    DB::table('sessions')->insert([
        'id' => 'sesi-'.$user->id, 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
        'user_agent' => 'tes', 'payload' => '', 'last_activity' => now()->timestamp,
    ]);
    $user->createToken('tes', ['modul1:*']);
}

it('BAAF menghapus akun tanpa riwayat: akun, sesi, dan tokennya hilang', function () {
    beriSesiDanToken($this->baru);
    $this->actingAs($this->baaf);

    Livewire::test(Accounts::class)
        ->assertSee('Hapus')
        ->call('deleteAccount', $this->baru->id)
        ->assertSet('problem', null)
        ->assertSee("Akun {$this->baru->name} ({$this->baru->username}) dihapus permanen.")
        ->assertDontSee($this->baru->username.'</p>', false);

    expect(User::query()->find($this->baru->id))->toBeNull()
        ->and(DB::table('sessions')->where('user_id', $this->baru->id)->exists())->toBeFalse()
        ->and(DB::table('personal_access_tokens')->where('tokenable_id', $this->baru->id)->exists())->toBeFalse();
});

it('akun yang sudah punya riwayat data TA ditolak; akun, sesi, dan tokennya tetap utuh', function () {
    Seed::registration($this->baru->id, $this->period, [], 'eligible');
    beriSesiDanToken($this->baru);
    $this->actingAs($this->baaf);

    Livewire::test(Accounts::class)
        ->call('deleteAccount', $this->baru->id)
        ->assertSet('notice', null)
        ->assertSee('sudah memiliki riwayat data TA sehingga tidak dapat dihapus. Nonaktifkan saja');

    expect(User::query()->find($this->baru->id))->not->toBeNull()
        ->and(DB::table('sessions')->where('user_id', $this->baru->id)->exists())->toBeTrue()
        ->and(DB::table('personal_access_tokens')->where('tokenable_id', $this->baru->id)->exists())->toBeTrue();
});

it('BAAF tidak dapat menghapus akunnya sendiri; selain BAAF tidak berhak menghapus', function () {
    $this->actingAs($this->baaf);
    Livewire::test(Accounts::class)->call('deleteAccount', $this->baaf->id)->assertForbidden();

    expect(fn () => app(UserAccountService::class)->delete($this->baaf, $this->baaf))
        ->toThrow(ValidationException::class, 'Anda tidak dapat menghapus akun Anda sendiri.');

    foreach ([AccountType::Student, AccountType::Lecturer, AccountType::Coordinator] as $type) {
        expect(Gate::forUser(Seed::user($type, $this->if))->allows('delete', $this->baru))->toBeFalse();
    }
    expect(Gate::forUser($this->baaf)->allows('delete', $this->baru))->toBeTrue()
        ->and(User::query()->find($this->baaf->id))->not->toBeNull();
});

it('menghapus satu-satunya akun di halaman terakhir kembali ke halaman sebelumnya', function () {
    // 16 akun non-layanan (15 per halaman): akun tertua ada sendirian di halaman 2.
    foreach (range(1, 14) as $i) {
        Seed::user(AccountType::Lecturer, $this->if);
    }
    DB::table('users')->where('id', $this->baru->id)->update(['created_at' => now()->subYear()]);
    $this->actingAs($this->baaf);

    $page = Livewire::test(Accounts::class)->call('setPage', 2)->assertSee($this->baru->username);
    $page->call('deleteAccount', $this->baru->id)->assertSet('problem', null);

    expect($page->get('paginators')['page'])->toBe(1);
});

it('kesalahan basis data selain foreign key tidak disamarkan sebagai riwayat data', function () {
    // Fungsi dan pemicu dibuat di dalam transaksi tes, jadi ikut di-rollback setelah tes.
    DB::statement(<<<'SQL'
        CREATE FUNCTION uji_tolak_hapus_akun() RETURNS trigger LANGUAGE plpgsql AS $$
        BEGIN RAISE EXCEPTION 'ditolak pemicu uji' USING ERRCODE = 'P0001'; END $$
    SQL);
    DB::statement('CREATE TRIGGER uji_tolak_hapus_akun BEFORE DELETE ON users FOR EACH ROW EXECUTE FUNCTION uji_tolak_hapus_akun()');

    expect(fn () => app(UserAccountService::class)->delete($this->baru, $this->baaf))
        ->toThrow(QueryException::class, 'ditolak pemicu uji');
});
