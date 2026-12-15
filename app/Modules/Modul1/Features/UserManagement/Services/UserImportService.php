<?php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\UserManagement\Services;

use App\Contracts\Modul1\Common\Reason;
use App\Contracts\Modul1\Common\RuleViolationException;
use App\Contracts\Modul1\MasterData\PeriodReader;
use App\Models\AccountType;
use App\Models\User;
use App\Modules\Modul1\Features\UserManagement\Data\AccountRole;
use App\Modules\Modul1\Features\UserManagement\Jobs\ProcessUserImport;
use App\Modules\Modul1\Features\UserManagement\Models\UserImport;
use App\Shared\Spreadsheet\SpreadsheetReader;
use App\Shared\Spreadsheet\SpreadsheetWriter;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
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
    /** Kolom template = kolom Daftar akun (masukan 7): NIM/NIP · Nama · Peran · Prodi · Kelas. */
    public const TEMPLATE_HEADERS = ['NIM/NIP', 'Nama', 'Peran', 'Prodi', 'Kelas'];

    /** Nama kolom yang diterima (sudah dinormalkan pembaca): template baru maupun lama. */
    private const COLUMN_ALIASES = [
        'username' => ['nim_nip', 'nim', 'nip', 'username', 'nama_pengguna'],
        'nama' => ['nama', 'name', 'nama_lengkap'],
        'peran' => ['peran', 'role'],
        'kode_prodi' => ['prodi', 'kode_prodi', 'program_studi'],
        'kelas' => ['kelas', 'class'],
    ];

    public function __construct(
        private readonly SpreadsheetReader $reader,
        private readonly SpreadsheetWriter $writer,
        private readonly PasswordGenerator $passwords,
        private readonly PeriodReader $periods,
        private readonly UserAccountService $accounts,
    ) {}

    /** @return string path .xlsx sementara */
    public function templatePath(): string
    {
        return $this->writer->write(self::TEMPLATE_HEADERS, self::templateRows(), 'Impor Pengguna');
    }

    /** Template .csv (pemisah koma, UTF-8 dengan BOM agar terbaca benar di Excel). */
    public function templateCsv(): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, self::TEMPLATE_HEADERS, ',', '"', '');
        foreach (self::templateRows() as $r) {
            fputcsv($out, $r, ',', '"', '');
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    /** @return list<list<string>> */
    private static function templateRows(): array
    {
        return [
            ['11S20001', 'Contoh Mahasiswa', 'Mahasiswa', 'S1IF', '13IF1'],
            ['11S20002', 'Contoh Mahasiswa Dua', 'Mahasiswa', 'S1IF', '13IF2'],
            ['0309198801', 'Contoh Dosen', 'Dosen', 'S1IF', ''],
        ];
    }

    /**
     * Langkah 1 impor lewat halaman (masukan 8): baca berkas dan simpan sebagai DRAF berisi pratinjau tiap baris.
     * Belum ada akun yang dibuat sampai draf dikonfirmasi.
     */
    public function draft(UploadedFile $file, User $actor): UserImport
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'xlsx');
        $rows = $this->reader->read($file->getRealPath(), $ext);
        if (count($rows) > 500) {
            throw ValidationException::withMessages(['importFile' => 'Maksimal 500 baris per impor.']);
        }
        if ($rows === []) {
            throw ValidationException::withMessages(['importFile' => 'Berkas tidak berisi baris data di bawah judul kolom.']);
        }
        $preview = $this->preview($rows);

        return UserImport::query()->create([
            'imported_by' => $actor->id,
            'file_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'status' => 'draft',
            'total_rows' => count($rows),
            'success_count' => 0,
            'failed_count' => count(array_filter($preview, fn ($r) => $r['status'] !== 'ok')),
            'preview_rows' => $preview,
        ]);
    }

    /** Langkah 2: buat akun untuk baris "siap" dari draf. NIM/NIP yang sudah terdaftar dilewati, tidak ditimpa. */
    public function confirm(UserImport $import, User $actor): UserImport
    {
        if ($import->status !== 'draft') {
            throw new RuleViolationException('Draf impor ini sudah diproses atau dibatalkan.', [new Reason('not_draft', 'Draf impor ini sudah diproses atau dibatalkan.')]);
        }
        // Validasi ulang terhadap database terkini: akun bisa saja dibuat orang lain sejak draf disimpan.
        $rows = array_map(fn ($r) => ['row' => $r['row'], 'values' => $r['values']], $import->preview_rows ?? []);
        $preview = $this->preview($rows);
        $valid = array_map(fn ($r) => $r['record'], array_values(array_filter($preview, fn ($r) => $r['status'] === 'ok')));
        $credentials = $this->insert($valid);

        if ($credentials !== []) {
            Storage::disk('local')->put($this->credentialsPath($import), Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)));
        }
        $import->forceFill([
            'status' => 'done',
            'preview_rows' => $preview,
            'success_count' => count($valid),
            'failed_count' => count($preview) - count($valid),
            'failed_rows' => $this->failedFrom($preview),
            'created_accounts' => array_map(fn ($r) => ['username' => $r['username'], 'name' => $r['name'], 'role' => $r['role']], $valid),
        ])->save();

        return $import;
    }

    public function cancel(UserImport $import): void
    {
        if ($import->status === 'draft') {
            $import->forceFill(['status' => 'cancelled'])->save();
        }
    }

    /** @return Collection<int, UserImport> riwayat impor terbaru di atas */
    public function history(int $limit = 20)
    {
        return UserImport::query()->with('importer:id,name')->where('status', '!=', 'cancelled')->latest('id')->limit($limit)->get();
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
            $preview = $this->preview($rows);
            $valid = array_map(fn ($r) => $r['record'], array_values(array_filter($preview, fn ($r) => $r['status'] === 'ok')));
            $failed = $this->failedFrom($preview);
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
                'preview_rows' => $preview,
                'created_accounts' => array_map(fn ($r) => ['username' => $r['username'], 'name' => $r['name'], 'role' => $r['role']], $valid),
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
     * K-05 (ANALISIS-KRIPTOGRAFI): daftar kata sandi awal yang tidak diunduh/ditampilkan dalam $hours jam dihapus.
     * Akun tetap ada; BAAF memakai Reset kata sandi untuk akun yang belum menerima kata sandi awalnya.
     * Unduhan sesudahnya mendapat 410 (berkas tidak ada). Mengembalikan jumlah impor yang dibersihkan.
     */
    public function purgeExpiredCredentials(int $hours): int
    {
        $disk = Storage::disk('local');
        $n = 0;
        UserImport::query()->whereNull('credentials_purged_at')->where('created_at', '<', CarbonImmutable::now()->subHours($hours))
            ->orderBy('id')->each(function (UserImport $import) use ($disk, &$n): void {
                DB::transaction(function () use ($import, $disk, &$n): void {
                    /** @var UserImport $locked */
                    $locked = UserImport::query()->lockForUpdate()->findOrFail($import->id);
                    if ($locked->credentials_purged_at !== null) {
                        return; // sudah diunduh bersamaan
                    }
                    $disk->delete($this->credentialsPath($locked));
                    $locked->forceFill(['credentials_purged_at' => CarbonImmutable::now()])->save();
                    $n++;
                });
            });

        return $n;
    }

    /**
     * Daftar kata sandi awal, satu kali saja (AC5). Mengembalikan path .xlsx sementara.
     *
     * @throws GoneHttpException sudah pernah diunduh (410)
     */
    public function takeCredentials(UserImport $import): string
    {
        return $this->consumeCredentials($import, fn (array $rows): string => $this->writer->write(
            ['Username', 'Nama', 'Kata sandi awal'],
            array_map(fn (array $r) => [$r['username'], $r['name'], $r['password']], $rows),
            'Kata Sandi Awal',
        ));
    }

    /**
     * Kata sandi awal tiap akun hasil impor untuk ditampilkan SEKALI di layar setelah konfirmasi.
     * Sama seperti unduhan (AC5): setelah dibaca, berkas terenkripsinya dihapus dan tidak dapat ditampilkan/diunduh lagi.
     *
     * @return list<array{username:string, name:string, password:string}>
     *
     * @throws GoneHttpException sudah pernah ditampilkan/diunduh
     */
    public function revealCredentials(UserImport $import): array
    {
        return $this->consumeCredentials($import, fn (array $rows): array => $rows);
    }

    /**
     * Membuka daftar kata sandi terenkripsi tepat satu kali: $use dijalankan dulu, baru berkasnya dihapus
     * dan impor ditandai, sehingga kegagalan $use tidak menghilangkan kata sandi.
     *
     * @template T
     *
     * @param  callable(list<array{username:string, name:string, password:string}>): T  $use
     * @return T
     */
    private function consumeCredentials(UserImport $import, callable $use): mixed
    {
        return DB::transaction(function () use ($import, $use) {
            /** @var UserImport $locked */
            $locked = UserImport::query()->lockForUpdate()->findOrFail($import->id);
            $disk = Storage::disk('local');
            $path = $this->credentialsPath($locked);

            if ($locked->credentials_downloaded_at !== null || ! $disk->exists($path)) {
                throw new GoneHttpException('Daftar kata sandi awal sudah ditampilkan/diunduh dan tidak dapat ditampilkan ulang.');
            }

            /** @var list<array{username:string, name:string, password:string}> $rows */
            $rows = json_decode(Crypt::decryptString($disk->get($path)), true, 512, JSON_THROW_ON_ERROR);
            $result = $use($rows);

            $disk->delete($path);
            $locked->forceFill([
                'credentials_downloaded_at' => CarbonImmutable::now(),
                'credentials_purged_at' => CarbonImmutable::now(),
            ])->save();

            return $result;
        });
    }

    /**
     * Pratinjau tiap baris: status ok (akan dibuat), exists (NIM/NIP sudah terdaftar → dilewati, tidak ditimpa), atau error.
     *
     * @param  list<array{row:int, values:array<string,string>}>  $rows
     * @return list<array{row:int, values:array<string,string>, username:string, name:string, role:?string, role_label:string,
     *     program:string, class:string, status:string, reasons:list<string>, fields:list<string>, record:?array<string,mixed>}>
     */
    private function preview(array $rows): array
    {
        // Kunci kode prodi: hanya huruf dan angka, huruf besar. Spasi tak terlihat dari Excel (NBSP, zero-width),
        // tanda hubung, atau titik tidak lagi membuat "S1IF" ditolak.
        $kunci = fn (string $s): string => strtoupper(preg_replace('/[^\p{L}\p{N}]+/u', '', $s) ?? '');
        $programs = [];
        $programCodes = [];
        foreach ($this->periods->studyPrograms(false) as $p) {
            $programCodes[] = $p->code;
            $programs[$kunci($p->code)] = $p->id;
            $programs[preg_replace('/^S1/', '', $kunci($p->code)) ?? ''] ??= $p->id; // "IF" = "S1IF"
        }
        unset($programs['']);
        $pick = function (array $v, string $field): string {
            foreach (self::COLUMN_ALIASES[$field] as $alias) {
                if (isset($v[$alias]) && trim((string) $v[$alias]) !== '') {
                    return trim((string) $v[$alias]);
                }
            }

            return '';
        };
        $usernames = array_map(fn ($r) => $pick($r['values'], 'username'), $rows);
        $existing = $this->accounts->registeredUsernames($usernames);
        // Satu akun Koordinator TA aktif per prodi: prodi yang sudah punya, dan yang sudah dipakai baris sebelumnya di berkas.
        $coordinatorPrograms = array_flip(array_map('intval', User::query()->where('account_type', AccountType::Coordinator->value)
            ->where('is_active', true)->pluck('study_program_id')->filter()->all()));

        $seen = [];
        $out = [];
        foreach ($rows as $r) {
            $v = $r['values'];
            $username = $pick($v, 'username'); // huruf besar/kecil dipertahankan (revisi 9 Des 2026)
            $name = $pick($v, 'nama');
            $roleText = $pick($v, 'peran');
            $rawCode = strtoupper($pick($v, 'kode_prodi'));
            $code = $kunci($rawCode);
            if (! isset($programs[$code]) && isset($programs[preg_replace('/^S1/', '', $code) ?? ''])) {
                $code = preg_replace('/^S1/', '', $code) ?? $code; // "S1IF" juga cocok dengan kode "IF"
            }
            if (! isset($programs[$code])) {
                $code = $code === '' ? '' : $rawCode; // tidak cocok: tampilkan apa adanya di pesan
            }
            $class = $pick($v, 'kelas');
            $role = AccountRole::fromText($roleText);
            $reasons = [];
            $bad = []; // kolom yang perlu diperbaiki (disorot di draf)
            $status = 'ok';

            if ($username === '') {
                $reasons[] = 'NIM/NIP belum diisi.';
                $bad[] = 'username';
            } elseif (! preg_match('/^[A-Za-z0-9._-]{3,30}$/', $username)) {
                $reasons[] = "NIM/NIP \"{$username}\" tidak valid. Gunakan 3–30 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.";
                $bad[] = 'username';
            } elseif (isset($existing[$username])) {
                $status = 'exists';
                $reasons[] = "NIM/NIP sudah terdaftar sebagai akun {$existing[$username]}. Akun lama tidak diubah.";
            } elseif (isset($seen[mb_strtolower($username)])) {
                $status = 'exists';
                $reasons[] = "NIM/NIP ganda di berkas (baris {$seen[mb_strtolower($username)]}) — dilewati.";
            }
            if ($name === '') {
                $reasons[] = 'Nama belum diisi.';
                $bad[] = 'name';
            } elseif (mb_strlen($name) > 150) {
                $reasons[] = 'Nama terlalu panjang (maks. 150 karakter).';
                $bad[] = 'name';
            }
            if ($role === null) {
                $reasons[] = $roleText === ''
                    ? 'Peran belum diisi. Peran harus Mahasiswa, Dosen, atau Koordinator TA.'
                    : 'Peran harus Mahasiswa, Dosen, atau Koordinator TA.';
                $bad[] = 'role';
            } elseif (! in_array($role, AccountRole::IMPORTABLE, true)) {
                $reasons[] = 'Akun BAAF tidak dibuat lewat impor.';
                $bad[] = 'role';
            }
            if ($code === '') {
                $reasons[] = 'Prodi belum diisi. Isi kode prodi, mis. S1IF.';
                $bad[] = 'program';
            } elseif (! isset($programs[$code])) {
                $reasons[] = $programCodes === []
                    ? 'Data prodi belum ada di sistem, jadi kode prodi belum bisa dicocokkan. Minta admin sistem mengisi data prodi, lalu unggah ulang.'
                    : "Prodi \"{$code}\" tidak dikenal. Kode prodi yang tersedia: ".implode(', ', $programCodes).'.';
                $bad[] = 'program';
            } elseif ($role === 'koordinator') {
                if (isset($coordinatorPrograms[$programs[$code]])) {
                    $reasons[] = "Prodi {$code} sudah punya akun Koordinator TA aktif. Satu prodi hanya boleh satu.";
                    $bad[] = 'program';
                } elseif ($reasons === []) {
                    $coordinatorPrograms[$programs[$code]] = true;
                }
            }
            if (mb_strlen($class) > 20) {
                $reasons[] = 'Kelas terlalu panjang (maks. 20 karakter).';
                $bad[] = 'class';
            }
            if ($username !== '' && ! isset($seen[mb_strtolower($username)])) {
                $seen[mb_strtolower($username)] = $r['row']; // ganda di berkas: tanpa beda huruf besar/kecil
            }
            if ($status === 'ok' && $reasons !== []) {
                $status = 'error';
            } elseif ($status === 'exists' && count($reasons) > 1) {
                $status = 'error';
            }

            if ($role !== null && AccountRole::type($role) === AccountType::Student) {
                $username = mb_strtoupper($username); // NIM mahasiswa berhuruf kapital, mis. 11S24028 (revisi 9 Des 2026)
            }
            $out[] = [
                'row' => $r['row'], 'values' => $v, 'username' => $username, 'name' => $name, 'role' => $role,
                'role_label' => $role !== null ? AccountRole::OPTIONS[$role]['label'] : ($roleText !== '' ? $roleText : '—'),
                'program' => $code, 'class' => $class, 'status' => $status, 'reasons' => $reasons, 'fields' => $bad,
                'record' => $status === 'ok' ? [
                    'username' => $username, 'name' => $name, 'role' => $role, 'type' => AccountRole::type($role),
                    'study_program_id' => $programs[$code],
                    'class' => AccountRole::type($role) === AccountType::Student && $class !== '' ? $class : null,
                ] : null,
            ];
        }

        return $out;
    }

    /** @param list<array<string,mixed>> $preview @return list<array{row:int, reasons:list<string>}> */
    private function failedFrom(array $preview): array
    {
        return array_values(array_map(fn ($r) => ['row' => $r['row'], 'reasons' => $r['reasons']],
            array_filter($preview, fn ($r) => $r['status'] !== 'ok')));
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
        // Pengaman terakhir (masukan 9): jangan pernah menimpa / menggandakan NIM/NIP yang sudah ada.
        $taken = $this->accounts->registeredUsernames(array_column($valid, 'username'));
        $valid = array_values(array_filter($valid, fn ($r) => ! isset($taken[$r['username']])));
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
