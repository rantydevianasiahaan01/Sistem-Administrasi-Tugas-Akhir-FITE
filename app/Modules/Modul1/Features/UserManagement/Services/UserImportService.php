<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Services;

use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Jobs\ProcessUserImport;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use App\Shared\Spreadsheet\SpreadsheetReader;
use App\Shared\Spreadsheet\SpreadsheetWriter;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Throwable;

/**
 * Impor pengguna dari Excel oleh BAAF (FR-M00-03 AC1–AC2, AC5; T4-32).
 *
 * Kolom template: username, nama, peran, kode_prodi, kelas (opsional). Tanpa email.
 * Peran yang diterima: Mahasiswa, Dosen, Dosen Pembimbing, Dosen Penguji. Akun Koordinator
 * dan BAAF tidak dibuat lewat impor (Route API v3 §4.2).
 *
 * Baris valid disimpan, baris salah dilaporkan dengan nomor dan alasan (AC2).
 * Kata sandi awal disimpan terenkripsi (Crypt, AES-256) di disk privat dan hanya dapat
 * diunduh satu kali; setelah itu berkasnya dihapus fisik dan permintaan ulang = 410 (AC5).
 */
final class UserImportService
{
    public const HEADERS = ['username', 'nama', 'peran', 'kode_prodi', 'kelas'];

    private const ROLE_MAP = [
        'mahasiswa' => AccountType::Student,
        'dosen' => AccountType::Lecturer,
        'dosen pembimbing' => AccountType::Lecturer,
        'dosen penguji' => AccountType::Lecturer,
    ];

    public function __construct(
        private readonly SpreadsheetReader $reader,
        private readonly SpreadsheetWriter $writer,
        private readonly PasswordGenerator $passwords,
        private readonly PeriodReader $periods,
    ) {}

    /** @return string path .xlsx sementara */
    public function templatePath(): string
    {
        return $this->writer->write(
            ['Username', 'Nama', 'Peran', 'Kode Prodi', 'Kelas'],
            [
                ['11s20001', 'Contoh Mahasiswa', 'Mahasiswa', 'IF', '13IF1'],
                ['0309198801', 'Contoh Dosen', 'Dosen Pembimbing', 'IF', ''],
            ],
            'Impor Pengguna',
        );
    }

    /** Menyimpan file unggahan lalu menjadwalkan pemrosesan (202 + import_id). */
    public function start(UploadedFile $file, User $actor): UserImport
    {
        $import = UserImport::query()->create([
            'imported_by' => $actor->id,
            'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'status' => 'queued',
        ]);

        $ext = strtolower($file->getClientOriginalExtension() ?: 'xlsx');
        $file->storeAs("user-imports/{$import->id}", "source.$ext", 'local');

        ProcessUserImport::dispatch($import->id, $ext);

        return $import->refresh();
    }

    public function process(int $importId, string $extension): void
    {
        $import = UserImport::query()->findOrFail($importId);
        $source = "user-imports/{$import->id}/source.$extension";

        try {
            $rows = $this->reader->read(Storage::disk('local')->path($source), $extension);
            [$valid, $failed] = $this->validateRows($rows);
            $credentials = $this->insert($valid);

            if ($credentials !== []) {
                Storage::disk('local')->put(
                    $this->credentialsPath($import),
                    Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
                );
            }

            $import->forceFill([
                'total_rows' => count($rows),
                'success_count' => count($valid),
                'failed_count' => count($failed),
                'failed_rows' => $failed,
                'status' => 'done',
            ])->save();
        } catch (Throwable $e) {
            $import->forceFill([
                'status' => 'failed',
                'failed_rows' => [['row' => 0, 'reasons' => [$e->getMessage()]]],
            ])->save();
            report($e);
        } finally {
            Storage::disk('local')->delete($source); // file sumber tidak disimpan
        }
    }

    public function credentialsPath(UserImport $import): string
    {
        return "user-imports/{$import->id}/credentials.enc";
    }

    /**
     * Daftar kata sandi awal, satu kali saja (AC5). Mengembalikan path .xlsx sementara.
     *
     * @throws GoneHttpException sudah pernah diunduh (410)
     */
    public function takeCredentials(UserImport $import): string
    {
        return DB::transaction(function () use ($import): string {
            /** @var UserImport $locked */
            $locked = UserImport::query()->lockForUpdate()->findOrFail($import->id);
            $disk = Storage::disk('local');
            $path = $this->credentialsPath($locked);

            if ($locked->credentials_downloaded_at !== null || ! $disk->exists($path)) {
                throw new GoneHttpException('Daftar kata sandi awal sudah diunduh dan tidak dapat ditampilkan ulang.');
            }

            /** @var list<array{username:string, name:string, password:string}> $rows */
            $rows = json_decode(Crypt::decryptString($disk->get($path)), true, 512, JSON_THROW_ON_ERROR);
            $xlsx = $this->writer->write(
                ['Username', 'Nama', 'Kata sandi awal'],
                array_map(fn (array $r) => [$r['username'], $r['name'], $r['password']], $rows),
                'Kata Sandi Awal',
            );

            $disk->delete($path);
            $locked->forceFill([
                'credentials_downloaded_at' => CarbonImmutable::now(),
                'credentials_purged_at' => CarbonImmutable::now(),
            ])->save();

            return $xlsx;
        });
    }

    /**
     * @param  list<array{row:int, values:array<string,string>}>  $rows
     * @return array{0: list<array<string,mixed>>, 1: list<array{row:int, reasons:list<string>}>}
     */
    private function validateRows(array $rows): array
    {
        $programs = [];
        foreach ($this->periods->studyPrograms(false) as $p) {
            $programs[strtoupper($p->code)] = $p->id;
        }

        $usernames = array_values(array_filter(array_map(
            fn ($r) => mb_strtolower(trim($r['values']['username'] ?? '')),
            $rows,
        )));
        $existing = $usernames === [] ? [] : array_flip(
            User::query()->whereIn('username', $usernames)->pluck('username')->all()
        );

        $seen = [];
        $valid = [];
        $failed = [];

        foreach ($rows as $r) {
            $v = $r['values'];
            $reasons = [];

            $username = mb_strtolower(trim($v['username'] ?? ''));
            $name = trim($v['nama'] ?? '');
            $roleText = mb_strtolower(trim($v['peran'] ?? ''));
            $code = strtoupper(trim($v['kode_prodi'] ?? ''));
            $class = trim($v['kelas'] ?? '');

            if ($username === '') {
                $reasons[] = 'Username wajib diisi.';
            } elseif (! preg_match('/^[a-z0-9._-]{3,30}$/', $username)) {
                $reasons[] = 'Username 3–30 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.';
            } elseif (isset($existing[$username])) {
                $reasons[] = 'Username sudah terdaftar.';
            } elseif (isset($seen[$username])) {
                $reasons[] = "Username ganda di file (sama dengan baris {$seen[$username]}).";
            }

            if ($name === '') {
                $reasons[] = 'Nama wajib diisi.';
            } elseif (mb_strlen($name) > 150) {
                $reasons[] = 'Nama maksimal 150 karakter.';
            }

            $type = self::ROLE_MAP[$roleText] ?? null;
            if ($type === null) {
                $reasons[] = in_array($roleText, ['koordinator', 'koordinator ta', 'baaf'], true)
                    ? 'Akun Koordinator TA dan BAAF tidak dibuat lewat impor.'
                    : 'Peran harus Mahasiswa, Dosen, Dosen Pembimbing, atau Dosen Penguji.';
            }

            if ($code === '' || ! isset($programs[$code])) {
                $reasons[] = 'Kode prodi tidak dikenal (contoh: IF, SI, TE).';
            }

            if (mb_strlen($class) > 20) {
                $reasons[] = 'Kelas maksimal 20 karakter.';
            }

            if ($username !== '' && ! isset($seen[$username])) {
                $seen[$username] = $r['row'];
            }

            if ($reasons !== []) {
                $failed[] = ['row' => $r['row'], 'reasons' => $reasons];

                continue;
            }

            $valid[] = [
                'username' => $username,
                'name' => $name,
                'type' => $type,
                'study_program_id' => $programs[$code],
                'class' => $type === AccountType::Student && $class !== '' ? $class : null,
            ];
        }

        return [$valid, $failed];
    }

    /**
     * Insert massal. Model tidak dipakai per baris agar 500 baris selesai ≤ 60 detik (AC1);
     * hash memakai rounds config('modul1.import_bcrypt_rounds', 10) — lihat catatan keputusan.
     *
     * @param  list<array<string,mixed>>  $valid
     * @return list<array{username:string, name:string, password:string}>
     */
    private function insert(array $valid): array
    {
        if ($valid === []) {
            return [];
        }

        $rounds = (int) config('modul1.import_bcrypt_rounds', 10);
        $now = CarbonImmutable::now();
        $credentials = [];

        DB::transaction(function () use ($valid, $rounds, $now, &$credentials): void {
            foreach (array_chunk($valid, 100) as $chunk) {
                $records = [];
                foreach ($chunk as $row) {
                    $plain = $this->passwords->generate();
                    $credentials[] = ['username' => $row['username'], 'name' => $row['name'], 'password' => $plain];
                    $records[] = [
                        'username' => $row['username'],
                        'name' => $row['name'],
                        'account_type' => $row['type']->value,
                        'password' => Hash::driver('bcrypt')->make($plain, ['rounds' => $rounds]),
                        'study_program_id' => $row['study_program_id'],
                        'class' => $row['class'],
                        'is_active' => true,
                        'must_change_password' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                User::query()->insert($records);
            }

            // Peran spatie lewat model User (satu-satunya model lintas fitur, R2).
            $byType = [];
            foreach ($valid as $row) {
                $byType[$row['type']->value][] = $row['username'];
            }
            foreach ($byType as $type => $names) {
                $role = AccountType::from($type)->roleName();
                User::query()->whereIn('username', $names)->get()
                    ->each(fn (User $u) => $u->assignRole($role));
            }
        });

        return $credentials;
    }
}
