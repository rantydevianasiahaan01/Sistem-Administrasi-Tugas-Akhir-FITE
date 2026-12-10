<?php

declare(strict_types=1);

// Auth — FR-M00-01 (login, profil, ganti kata sandi), FR-M00-02 (RBAC satu peran global),
// FR-M00-10 (keamanan sesi: throttle, regenerasi, akhiri sesi lain), FR-M00-15 (token API
// modul1:*/modul2:*). Acuan: Route API v3 §4.1, §4.6, §18.1–18.2.

use App\Contracts\Modul1\Groups\GroupAccessGate;
use App\Contracts\Modul1\Groups\GroupSummary;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\Auth\Services\AccountAuthenticator;
use App\Shared\Http\Middleware\EnsureAccountIsActive;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Features\Modul1\Support\Seed;

const SANDI = 'Rahasia123';

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->mhs = Seed::user(AccountType::Student, $this->if, 'ifs22001');
    $this->dosen = Seed::user(AccountType::Lecturer, $this->if, 'dosen.uji');
    $this->baaf = Seed::user(AccountType::Baaf, null, 'baaf.uji');
});

/** Header agar permintaan /api/v1 dianggap SPA stateful oleh Sanctum. */
function spa(): array
{
    return ['Origin' => 'http://localhost', 'Referer' => 'http://localhost/'];
}

function tokenFor(User $user, array $abilities = ['modul1:*']): string
{
    return $user->createToken('uji', $abilities)->plainTextToken;
}

function resetAuth(): void
{
    app('auth')->forgetGuards();
}

describe('login web (Fortify)', function () {
    it('menampilkan halaman login FITE', function () {
        $this->get('/login')->assertOk()->assertSee('Masuk ke Sistem')->assertSee('Nama pengguna');
    });

    it('username peka huruf besar/kecil (masukan 8 Des 2026); yang persis sama diarahkan ke Beranda', function () {
        foreach (['IFS22001', 'Ifs22001', 'ifS22001'] as $salahKapital) {
            $this->from('/login')->post('/login', ['username' => $salahKapital, 'password' => SANDI])
                ->assertRedirect('/login')
                ->assertSessionHasErrors(['username' => AccountAuthenticator::FAILED]);
            $this->assertGuest();
        }

        $this->post('/login', ['username' => 'ifs22001', 'password' => SANDI])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->mhs);
    });

    it('kata sandi salah → pesan bahasa Indonesia, tetap tamu', function () {
        $this->from('/login')->post('/login', ['username' => 'ifs22001', 'password' => 'salah123'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['username' => AccountAuthenticator::FAILED]);

        $this->assertGuest();
    });

    it('akun nonaktif ditolak walau kata sandi benar', function () {
        $this->mhs->forceFill(['is_active' => false])->save();

        $this->from('/login')->post('/login', ['username' => 'ifs22001', 'password' => SANDI])
            ->assertSessionHasErrors(['username' => AccountAuthenticator::INACTIVE]);
        $this->assertGuest();
    });

    it('percobaan ke-6 dalam semenit diblokir dengan pesan di form, bukan halaman 429 (FR-M00-10)', function () {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', ['username' => 'ifs22001', 'password' => 'salah123']);
        }

        $response = $this->from('/login')->post('/login', ['username' => 'ifs22001', 'password' => SANDI]);

        $response->assertRedirect('/login')->assertHeader('Retry-After');
        $detik = $response->headers->get('Retry-After');
        $response->assertSessionHasErrors(['username' => "Terlalu banyak percobaan. Coba lagi dalam {$detik} detik."]);
        $this->assertGuest();
    });

    it('logout mengakhiri sesi', function () {
        $this->actingAs($this->mhs)->post('/logout')->assertRedirect();

        $this->assertGuest();
    });
});

describe('kata sandi sementara (FR-M00-01 AC4–AC5)', function () {
    beforeEach(function () {
        $this->mhs->forceFill(['must_change_password' => true])->save();
    });

    it('web: semua halaman dialihkan ke halaman ganti kata sandi', function () {
        $this->actingAs($this->mhs)->get('/dashboard')->assertRedirect('/profil/kata-sandi');
        $this->actingAs($this->mhs)->get('/profil')->assertRedirect('/profil/kata-sandi');
        $this->actingAs($this->mhs)->get('/profil/kata-sandi')->assertOk()->assertSee('Ganti kata sandi sementara');
    });

    it('web: berhasil mengganti → bebas dari paksaan dan diarahkan ke Beranda', function () {
        $this->actingAs($this->mhs)->put('/profil/kata-sandi', [
            'current_password' => SANDI, 'password' => 'BaruSekali9', 'password_confirmation' => 'BaruSekali9',
        ])->assertRedirect('/dashboard');

        $this->mhs->refresh();
        expect($this->mhs->must_change_password)->toBeFalse()
            ->and(Hash::check('BaruSekali9', $this->mhs->password))->toBeTrue();
    });

    it('API: /me tetap boleh, route lain 403 password_change_required', function () {
        $token = tokenFor($this->mhs);

        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.must_change_password', true);
        resetAuth();
        $this->withToken($token)->getJson('/api/v1/timelines')
            ->assertForbidden()
            ->assertJsonPath('reasons.0.code', 'password_change_required');
    });
});

describe('ganti kata sandi web (FR-M00-10)', function () {
    it('validasi: kata sandi saat ini salah, terlalu lemah, sama dengan yang lama', function (array $input, string $field) {
        $this->actingAs($this->mhs)->from('/profil')->put('/profil/kata-sandi', $input)
            ->assertRedirect('/profil')
            ->assertSessionHasErrorsIn('password', [$field]);
    })->with([
        'saat ini salah' => [['current_password' => 'salah123', 'password' => 'BaruSekali9', 'password_confirmation' => 'BaruSekali9'], 'current_password'],
        'tanpa angka' => [['current_password' => SANDI, 'password' => 'hanyahuruf', 'password_confirmation' => 'hanyahuruf'], 'password'],
        'terlalu pendek' => [['current_password' => SANDI, 'password' => 'ab12', 'password_confirmation' => 'ab12'], 'password'],
        'konfirmasi beda' => [['current_password' => SANDI, 'password' => 'BaruSekali9', 'password_confirmation' => 'BaruSekali8'], 'password'],
        'sama dengan lama' => [['current_password' => SANDI, 'password' => SANDI, 'password_confirmation' => SANDI], 'password'],
    ]);

    it('berhasil: sesi dan token lain milik pengguna diakhiri', function () {
        DB::table('sessions')->insert(['id' => 'sesi-lain', 'user_id' => $this->mhs->id, 'payload' => '', 'last_activity' => time()]);
        tokenFor($this->mhs);

        $this->actingAs($this->mhs)->put('/profil/kata-sandi', [
            'current_password' => SANDI, 'password' => 'BaruSekali9', 'password_confirmation' => 'BaruSekali9',
        ])->assertRedirect('/profil')->assertSessionHas('status');

        expect(DB::table('sessions')->where('id', 'sesi-lain')->exists())->toBeFalse()
            ->and($this->mhs->tokens()->count())->toBe(0);
    });

    it('halaman Profil Saya menampilkan data akun', function () {
        $this->actingAs($this->dosen)->get('/profil')
            ->assertOk()->assertSee('Profil Saya')->assertSee('dosen.uji')->assertSee('Dosen')->assertSee('S1IF');

        $this->actingAs($this->dosen)->get('/profil/kata-sandi')->assertOk()->assertSee('Kembali ke Profil');
    });
});

describe('akun dinonaktifkan saat masih login (Route API §18.1 langkah 2)', function () {
    it('web: dikeluarkan dan dialihkan ke /login', function () {
        $this->actingAs($this->mhs);
        $this->mhs->forceFill(['is_active' => false])->save();

        $this->get('/dashboard')->assertRedirect('/login')->assertSessionHasErrors(['username' => EnsureAccountIsActive::MESSAGE]);
        $this->assertGuest('web');
    });

    it('API: 401 dan token dicabut', function () {
        $token = tokenFor($this->mhs);
        $this->mhs->forceFill(['is_active' => false])->save();

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('message', EnsureAccountIsActive::MESSAGE);
        expect($this->mhs->tokens()->count())->toBe(0);
    });
});

describe('API sesi SPA (POST /auth/login, /auth/logout)', function () {
    it('login lalu /me memakai sesi yang sama', function () {
        $this->withHeaders(spa())->postJson('/api/v1/auth/login', ['username' => 'IFS22001', 'password' => SANDI])->assertStatus(422); // peka huruf besar/kecil
        $this->withHeaders(spa())->postJson('/api/v1/auth/login', ['username' => 'ifs22001', 'password' => SANDI])
            ->assertOk()
            ->assertJsonPath('data.username', 'ifs22001')
            ->assertJsonPath('data.role', 'mahasiswa');

        $this->assertAuthenticatedAs($this->mhs, 'web');
        $this->withHeaders(spa())->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $this->mhs->id);
    });

    it('salah → 422; tanpa header SPA → 422 dengan petunjuk /auth/tokens', function () {
        $this->withHeaders(spa())->postJson('/api/v1/auth/login', ['username' => 'ifs22001', 'password' => 'salah123'])
            ->assertUnprocessable()->assertJsonPath('errors.username.0', AccountAuthenticator::FAILED);

        $this->flushHeaders(); // withHeaders() menempel ke permintaan berikutnya
        $this->postJson('/api/v1/auth/login', ['username' => 'ifs22001', 'password' => SANDI])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->assertGuest('web');
    });

    it('5 gagal per menit, berikutnya 429 dengan Retry-After', function () {
        for ($i = 0; $i < 5; $i++) {
            $this->withHeaders(spa())->postJson('/api/v1/auth/login', ['username' => 'ifs22001', 'password' => 'salah123'])->assertUnprocessable();
        }

        $this->withHeaders(spa())->postJson('/api/v1/auth/login', ['username' => 'ifs22001', 'password' => SANDI])
            ->assertTooManyRequests()->assertHeader('Retry-After');
    });

    it('logout sesi → 204 dan menjadi tamu', function () {
        $this->withHeaders(spa())->postJson('/api/v1/auth/login', ['username' => 'ifs22001', 'password' => SANDI])->assertOk();

        $this->withHeaders(spa())->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
    });
});

describe('token API (FR-M00-15)', function () {
    it('membuat token modul1:* dan memakainya', function () {
        $res = $this->postJson('/api/v1/auth/tokens', [
            'username' => 'ifs22001', 'password' => SANDI, 'device_name' => 'postman', 'abilities' => ['modul1:*'],
        ])->assertCreated()->assertJsonPath('data.token_type', 'Bearer')->assertJsonPath('data.abilities', ['modul1:*']);

        $this->withToken($res->json('data.token'))->getJson('/api/v1/me')->assertOk();
    });

    it('ability selain modul1:*/modul2:* ditolak 422', function () {
        $this->postJson('/api/v1/auth/tokens', [
            'username' => 'ifs22001', 'password' => SANDI, 'device_name' => 'x', 'abilities' => ['admin:*'],
        ])->assertUnprocessable()->assertJsonValidationErrors('abilities.0');
    });

    it('token hanya modul2:* ditolak di route Modul 1 (403), tetapi tetap bisa mencabut dirinya', function () {
        $token = tokenFor($this->mhs, ['modul2:*']);

        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
        resetAuth();
        $this->withToken($token)->deleteJson('/api/v1/auth/tokens/current')->assertNoContent();
        expect($this->mhs->tokens()->count())->toBe(0);
    });

    it('logout dengan token mencabut token itu saja', function () {
        $dipakai = tokenFor($this->mhs);
        tokenFor($this->mhs);

        $this->withToken($dipakai)->postJson('/api/v1/auth/logout')->assertNoContent();
        expect($this->mhs->tokens()->count())->toBe(1);
    });

    it('DELETE /auth/tokens/current tanpa token (sesi) → 422', function () {
        $this->actingAs($this->mhs, 'web')->withHeaders(spa())->deleteJson('/api/v1/auth/tokens/current')
            ->assertUnprocessable();
    });
});

describe('GET /me dan PUT /me/password', function () {
    it('profil berisi peran global, prodi, must_change_password, dan menus[]', function () {
        $this->withToken(tokenFor($this->baaf))->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'baaf')
            ->assertJsonPath('data.study_program', null)
            ->assertJsonPath('data.group', null)
            ->assertJsonPath('data.menus.0.route', 'm1.dashboard')
            ->assertJsonPath('data.menus.0.available', true);
    });

    it('mahasiswa melihat kelompoknya; menu Anak Penguji tampil untuk semua dosen (temuan demo M06)', function () {
        // Satu mock untuk seluruh tes: controller di-cache per route, jadi gate tidak bisa ditukar di tengah tes.
        $examiner = false;
        $gate = Mockery::mock(GroupAccessGate::class);
        $summary = new GroupSummary(7, 'Kelompok 7', 'TAIF-7', $this->if, 1, 'Judul Uji', 'b', true, [], []);
        $gate->shouldReceive('summariesFor')->andReturn([$summary]);
        $gate->shouldReceive('isMember')->andReturnUsing(fn (int $g, int $u) => $u === $this->mhs->id);
        $gate->shouldReceive('isExaminer')->andReturnUsing(function (int $g, int $u) use (&$examiner) {
            return $examiner && $u === $this->dosen->id;
        });
        app()->instance(GroupAccessGate::class, $gate);

        $this->withToken(tokenFor($this->mhs))->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.group.official_code', 'TAIF-7')
            ->assertJsonPath('data.study_program.code', 'IF');

        $dosenToken = tokenFor($this->dosen);
        resetAuth();
        $routes = collect($this->withToken($dosenToken)->getJson('/api/v1/me')->json('data.menus'))->pluck('route');
        // Dosen tanpa penugasan penguji tetap melihat menunya; halamannya menampilkan keadaan kosong.
        expect($routes)->toContain('m2.examination.index')->and($routes)->toContain('m1.lecturer.supervised');

        $examiner = true;
        resetAuth();
        $routes = collect($this->withToken($dosenToken)->getJson('/api/v1/me')->json('data.menus'))->pluck('route');
        expect($routes)->toContain('m2.examination.index');
    });

    it('PUT /me/password: berhasil, token lain dicabut, token yang dipakai tetap', function () {
        $dipakai = tokenFor($this->mhs);
        tokenFor($this->mhs);

        $this->withToken($dipakai)->putJson('/api/v1/me/password', [
            'current_password' => SANDI, 'password' => 'BaruSekali9', 'password_confirmation' => 'BaruSekali9',
        ])->assertOk()->assertJsonPath('data.must_change_password', false);

        expect($this->mhs->tokens()->count())->toBe(1);
        resetAuth();
        $this->withToken($dipakai)->getJson('/api/v1/me')->assertOk();
    });

    it('PUT /me/password: kata sandi saat ini salah → 422', function () {
        $this->withToken(tokenFor($this->mhs))->putJson('/api/v1/me/password', [
            'current_password' => 'salah123', 'password' => 'BaruSekali9', 'password_confirmation' => 'BaruSekali9',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
    });
});

describe('RBAC satu peran global (FR-M00-02)', function () {
    it('akun Dosen yang membuka route role:baaf → 403; BAAF → 200', function () {
        $this->withToken(tokenFor($this->dosen))->getJson('/api/v1/admin/users')->assertForbidden();
        resetAuth();
        $this->withToken(tokenFor($this->baaf))->getJson('/api/v1/admin/users')->assertOk();
    });

    it('/me hanya memuat satu peran global sesuai account_type', function () {
        $this->withToken(tokenFor($this->dosen))->getJson('/api/v1/me')
            ->assertJsonPath('data.role', 'dosen')
            ->assertJsonPath('data.account_type', 'lecturer');
    });
});
