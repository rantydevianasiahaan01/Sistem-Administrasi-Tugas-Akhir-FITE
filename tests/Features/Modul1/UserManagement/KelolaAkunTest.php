<?php

declare(strict_types=1);

// T4-31 — Kelola Akun BAAF dan Reset kata sandi (FR-M00-03 AC3, AC4, AC6, AC8, AC9).

use App\Models\AccountType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->baaf = Seed::user(AccountType::Baaf);
});

it('BAAF membuat akun mahasiswa; kata sandi awal tampil sekali dan disimpan sebagai hash', function () {
    Sanctum::actingAs($this->baaf, ['modul1:*']);

    $res = $this->postJson('/api/v1/admin/users', [
        'name' => 'Rachel', 'username' => '11S20001', 'role' => 'mahasiswa',
        'study_program_id' => $this->if, 'class' => '13IF1',
    ])->assertCreated();

    $user = User::query()->where('username', '11S20001')->firstOrFail(); // disimpan persis seperti diketik (9 Des 2026)
    expect($res->json('data.role'))->toBe('mahasiswa')
        ->and($res->json('initial_password'))->toMatch('/^(?=.*[A-Za-z])(?=.*\d).{10}$/')
        ->and(Hash::check($res->json('initial_password'), $user->password))->toBeTrue()
        ->and($user->password)->toStartWith('$2y$')
        ->and($user->hasRole('mahasiswa'))->toBeTrue();
});

it('selain BAAF ditolak 403 (AC6)', function (AccountType $type) {
    $actor = Seed::user($type, $this->if);
    Sanctum::actingAs($actor, ['modul1:*']);

    $this->getJson('/api/v1/admin/users')->assertForbidden();
    $this->postJson('/api/v1/admin/users', ['name' => 'X', 'username' => 'x1', 'role' => 'dosen', 'study_program_id' => $this->if])
        ->assertForbidden();
})->with([AccountType::Student, AccountType::Lecturer, AccountType::Coordinator]);

it('akun Koordinator kedua yang aktif untuk prodi sama ditolak 409 (AC9)', function () {
    Seed::user(AccountType::Coordinator, $this->if);
    Sanctum::actingAs($this->baaf, ['modul1:*']);

    $this->postJson('/api/v1/admin/users', [
        'name' => 'Koordinator TA S1IF', 'username' => 'koor.if2', 'role' => 'koordinator', 'study_program_id' => $this->if,
    ])->assertStatus(409);
});

it('ubah peran: boleh selama akun belum punya data TA; peran tak dikenal dan akun sendiri ditolak', function () {
    $dosen = Seed::user(AccountType::Lecturer, $this->if);
    $mhs = Seed::user(AccountType::Student, $this->if);
    Seed::registration($mhs->id, Seed::period($this->if), [], 'eligible');
    Sanctum::actingAs($this->baaf, ['modul1:*']);

    $this->putJson("/api/v1/admin/users/{$dosen->id}/role", ['role' => 'mahasiswa'])->assertOk()
        ->assertJsonPath('data.role', 'mahasiswa');
    $this->putJson("/api/v1/admin/users/{$dosen->id}/role", ['role' => 'dosen_penguji'])->assertUnprocessable();
    $this->putJson("/api/v1/admin/users/{$mhs->id}/role", ['role' => 'dosen'])
        ->assertUnprocessable()->assertJsonValidationErrors('role');
    $this->putJson("/api/v1/admin/users/{$this->baaf->id}/role", ['role' => 'dosen'])->assertForbidden();
});

it('nonaktifkan akun Koordinator lama lalu buat akun baru (AC8)', function () {
    $lama = Seed::user(AccountType::Coordinator, $this->if);
    Sanctum::actingAs($this->baaf, ['modul1:*']);

    $this->patchJson("/api/v1/admin/users/{$lama->id}/status", ['is_active' => false])->assertOk();
    $this->postJson('/api/v1/admin/users', [
        'name' => 'Koordinator TA S1IF', 'username' => 'koor.if.2027', 'role' => 'koordinator', 'study_program_id' => $this->if,
    ])->assertCreated();
    // mengaktifkan kembali akun lama sekarang bentrok
    $this->patchJson("/api/v1/admin/users/{$lama->id}/status", ['is_active' => true])->assertStatus(409);
});

it('reset kata sandi tanpa verifikasi identitas ditolak (AC4)', function () {
    $mhs = Seed::user(AccountType::Student, $this->if);
    Sanctum::actingAs($this->baaf, ['modul1:*']);

    $this->postJson("/api/v1/admin/users/{$mhs->id}/password-reset", ['identity_type' => 'KTM'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.identity_verified.0', 'Verifikasi identitas wajib dilakukan.');
});

it('reset kata sandi: sandi lama tidak berlaku, sesi dan token pemilik berakhir (AC3)', function () {
    $mhs = Seed::user(AccountType::Student, $this->if);
    $mhs->createToken('hp', ['modul1:*']);
    DB::table('sessions')->insert(['id' => 'sess-x', 'user_id' => $mhs->id, 'payload' => '', 'last_activity' => time()]);
    Sanctum::actingAs($this->baaf, ['modul1:*']);

    $res = $this->postJson("/api/v1/admin/users/{$mhs->id}/password-reset", [
        'identity_verified' => true, 'identity_type' => 'KTM',
    ])->assertOk()->assertHeader('Cache-Control', 'no-store, private');

    $mhs->refresh();
    expect(Hash::check('Rahasia123', $mhs->password))->toBeFalse()
        ->and(Hash::check($res->json('temporary_password'), $mhs->password))->toBeTrue()
        ->and($mhs->must_change_password)->toBeTrue()
        ->and($mhs->password_reset_identity)->toBe('KTM')
        ->and(DB::table('sessions')->where('user_id', $mhs->id)->count())->toBe(0)
        ->and($mhs->tokens()->count())->toBe(0);
});

it('mencatat pemegang akun Koordinator dan menutup pemegang lama', function () {
    $koor = Seed::user(AccountType::Coordinator, $this->if);
    $d1 = Seed::user(AccountType::Lecturer, $this->if);
    $d2 = Seed::user(AccountType::Lecturer, $this->if);
    Sanctum::actingAs($this->baaf, ['modul1:*']);

    $this->postJson("/api/v1/admin/users/{$koor->id}/coordinator-holders", ['lecturer_id' => $d1->id, 'started_at' => '2026-08-01'])->assertCreated();
    $this->postJson("/api/v1/admin/users/{$koor->id}/coordinator-holders", ['lecturer_id' => $d2->id, 'started_at' => '2027-08-01'])->assertCreated();

    $rows = $this->getJson("/api/v1/admin/users/{$koor->id}/coordinator-holders")->assertOk()->json('data');
    expect($rows)->toHaveCount(2)
        ->and($rows[0]['lecturer_id'])->toBe($d2->id)->and($rows[0]['is_current'])->toBeTrue()
        ->and($rows[1]['ended_at'])->toBe('2027-07-31');
});
