<?php

declare(strict_types=1);

// Perbaikan temuan docs/ANALISIS-KRIPTOGRAFI.md (15 Des 2026), sekaligus K-09 (tes yang sebelumnya belum ada):
// K-01 token kedaluwarsa + prefiks, K-02 HMAC berkas, K-03 log dekripsi gagal + --rekey,
// K-05 pembersihan credentials.enc, K-06 batas login per akun.

use App\Contracts\Modul1\Files\FileRule;
use App\Contracts\Modul1\Files\FileStorageService;
use App\Contracts\Modul1\Files\FileStoreRequest;
use App\Models\AccountType;
use App\Modules\Modul1\Features\Files\Models\StoredFile;
use App\Modules\Modul1\Features\Files\Services\FileDisk;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use App\Shared\Casts\EncryptedText;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\Features\Modul1\Support\Seed;

beforeEach(function () {
    Seed::bindRealReaders();
    $this->if = Seed::program('IF');
    $this->mhs = Seed::user(AccountType::Student, $this->if, 'ifs22099');
    $this->baaf = Seed::user(AccountType::Baaf, null, 'baaf.kripto');
});

describe('K-01 token API', function () {
    it('token berprefiks, punya expires_at, dan ditolak setelah kedaluwarsa', function () {
        config(['sanctum.expiration' => 60]);
        $res = $this->postJson('/api/v1/auth/tokens', [
            'username' => 'ifs22099', 'password' => 'Rahasia123', 'device_name' => 'uji', 'abilities' => ['modul1:*'],
        ])->assertCreated();
        $token = (string) $res->json('data.token');

        expect($token)->toMatch('/^\d+\|sita_/')->and($res->json('data.expires_at'))->not->toBeNull()
            ->and(DB::table('personal_access_tokens')->value('expires_at'))->not->toBeNull();
        $this->withToken($token)->getJson('/api/v1/me')->assertOk();

        $this->travel(61)->minutes();
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    });

    it('sanctum:prune-expired dijadwalkan', function () {
        $this->artisan('schedule:list')->expectsOutputToContain('sanctum:prune-expired')->assertSuccessful();
    });
});

describe('K-03 enkripsi kolom', function () {
    it('dekripsi gagal dicatat di log tanpa isi nilai', function () {
        Log::spy();
        $asing = (new Encrypter(random_bytes(32), 'aes-256-cbc'))->encryptString('rahasia');

        expect(EncryptedText::decrypt($asing))->toBe($asing);
        Log::shouldHaveReceived('warning')->once()->withArgs(fn ($msg, $ctx) => str_contains($msg, 'Dekripsi kolom terenkripsi gagal')
            && ! str_contains(json_encode($ctx), 'rahasia'));
    });

    it('--rekey mengenkripsi ulang nilai kunci lama dengan APP_KEY baru; nilai tak terbaca dilaporkan', function () {
        $kunciLama = 'base64:'.base64_encode(random_bytes(32));
        $kunciBaru = 'base64:'.base64_encode(random_bytes(32));
        $lama = new Encrypter(base64_decode(substr($kunciLama, 7)), 'aes-256-cbc');

        // Rotasi: APP_KEY baru, kunci lama di APP_PREVIOUS_KEYS.
        config(['app.key' => $kunciBaru, 'app.previous_keys' => [$kunciLama]]);
        app()->forgetInstance('encrypter');
        Crypt::clearResolvedInstance('encrypter');
        $ciphertextLama = $lama->encryptString('Perbaiki Bab 2');
        expect(EncryptedText::reencrypt($ciphertextLama))->not->toBeNull()
            ->and(Crypt::decryptString((string) EncryptedText::reencrypt($ciphertextLama)))->toBe('Perbaiki Bab 2');

        // Nilai dari kunci yang tidak dikenal tidak dapat dienkripsi ulang.
        $asing = (new Encrypter(random_bytes(32), 'aes-256-cbc'))->encryptString('x');
        expect(EncryptedText::reencrypt($asing))->toBeNull();

        $this->artisan('security:encrypt-columns --rekey --dry-run')->expectsOutputToContain('Akan dienkripsi ulang')->assertSuccessful();
    });
});

describe('K-05 kredensial impor', function () {
    it('credentials.enc yang tidak diunduh dalam batas waktu dihapus; unduhan sesudahnya 410', function () {
        Storage::fake('local');
        $baru = UserImport::query()->create(['imported_by' => $this->baaf->id, 'file_name' => 'baru.xlsx', 'status' => 'done']);
        $lama = UserImport::query()->create(['imported_by' => $this->baaf->id, 'file_name' => 'lama.xlsx', 'status' => 'done']);
        DB::table('user_imports')->where('id', $lama->id)->update(['created_at' => now()->subHours(73)]);
        foreach ([$baru, $lama] as $imp) {
            Storage::disk('local')->put("user-imports/{$imp->id}/credentials.enc", Crypt::encryptString('[]'));
        }

        $this->artisan('users:purge-import-credentials')->expectsOutputToContain('1 impor')->assertSuccessful();
        expect(Storage::disk('local')->exists("user-imports/{$lama->id}/credentials.enc"))->toBeFalse()
            ->and(Storage::disk('local')->exists("user-imports/{$baru->id}/credentials.enc"))->toBeTrue()
            ->and($lama->refresh()->credentials_purged_at)->not->toBeNull()
            ->and($baru->refresh()->credentials_purged_at)->toBeNull();

        $this->actingAs($this->baaf)->get(route('m1.akun.import-credentials', $lama->id))->assertStatus(410);
    });
});

describe('K-06 batas login per akun', function () {
    it('percobaan dari banyak IP ke satu akun dibatasi per jam', function () {
        config(['modul1.login_attempts_per_account_hour' => 3]);
        foreach (range(1, 3) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])
                ->postJson('/api/v1/auth/tokens', ['username' => 'ifs22099', 'password' => 'salah'.$i, 'device_name' => 'x', 'abilities' => ['modul1:*']])
                ->assertUnprocessable();
        }
        // IP keempat, kata sandi benar: tetap ditolak karena batas akun habis.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.4'])
            ->postJson('/api/v1/auth/tokens', ['username' => 'ifs22099', 'password' => 'Rahasia123', 'device_name' => 'x', 'abilities' => ['modul1:*']])
            ->assertStatus(429);
        // Akun lain tidak terdampak.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.4'])
            ->postJson('/api/v1/auth/tokens', ['username' => 'baaf.kripto', 'password' => 'Rahasia123', 'device_name' => 'x', 'abilities' => ['modul1:*']])
            ->assertCreated();
    });
});

describe('K-02 HMAC berkas', function () {
    beforeEach(function () {
        Storage::fake('local');
        config(['modul1.files.hmac_key' => str_repeat('k', 64)]);
        $path = tempnam(sys_get_temp_dir(), 'm1k');
        file_put_contents($path, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");
        $meta = app(FileStorageService::class)->store(new UploadedFile($path, 'a.pdf', null, null, true),
            new FileStoreRequest(uploadedBy: $this->mhs->id, kind: 'uji', rule: FileRule::pdfOnly()));
        $this->file = StoredFile::query()->findOrFail($meta->id);
        $this->disk = app(FileDisk::class);
    });

    it('unggahan menyimpan HMAC; berkas utuh lolos', function () {
        expect($this->file->checksum_hmac)->toMatch('/^[0-9a-f]{64}$/')->and($this->disk->intact($this->file))->toBeTrue();
    });

    it('berkas diganti beserta checksum SHA-256 tetap terdeteksi lewat HMAC', function () {
        $palsu = "%PDF-1.4\npalsu\n%%EOF\n";
        Storage::disk('local')->put($this->file->path, $palsu);
        $this->file->forceFill(['checksum_sha256' => hash('sha256', $palsu)])->save();

        expect($this->disk->intact($this->file->refresh()))->toBeFalse();
    });

    it('berkas lama tanpa HMAC: lolos kecuali require_hmac; files:sign-checksums mengisinya', function () {
        $this->file->forceFill(['checksum_hmac' => null])->save();
        expect($this->disk->intact($this->file->refresh()))->toBeTrue();
        config(['modul1.files.require_hmac' => true]);
        expect($this->disk->intact($this->file))->toBeFalse();

        $this->artisan('files:sign-checksums')->expectsOutputToContain('Ditandatangani: 1')->assertSuccessful();
        expect($this->disk->intact($this->file->refresh()))->toBeTrue();
    });
});
