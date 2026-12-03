# Panduan Inisialisasi Repo dari Nol — v4.1 (3 Desember 2026)

Proyek: **Sistem Administrasi Tugas Akhir (TA) Paperless FITE** · Kelompok 4 (Modul 1) bersama Kelompok 5 (Modul 2)
Shell: **PowerShell 7 (pwsh) di VS Code, Windows** · Menggantikan Panduan v3 (27 Nov) dan v4 (30 Nov).
Basis: Keputusan Struktur Repo (30 Nov), Spesifikasi Kontrak Publik v1.0 (30 Nov), ERD v1.8, Rancangan Route API v3, `architect.md`.

> **Status:** Fase 1–6 **sudah dijalankan** di repo ini (Windows, PHP 8.4.27, Laravel 13.44.1, Livewire 4.4.10, Pest 4.7.8, PostgreSQL 17) dan gerbangnya lolos (lihat `docs/build-tracker.md`). Kode Fase 1–6 di panduan ini sudah disamakan dengan isi repo. Fase 7–12 **belum dijalankan**. Setiap fase diakhiri **gerbang validasi (✅)**. Jangan lanjut ke fase berikutnya sebelum gerbangnya lolos. Hal yang belum terverifikasi dikumpulkan di bagian akhir.

---

## 0. Ringkasan

### 0.1 Keputusan yang dipakai (terkunci)

| Topik | Keputusan |
|---|---|
| Bentuk aplikasi | Satu aplikasi **Laravel 13** (modular monolith) untuk Modul 1 dan Modul 2. UI **Blade + Livewire**, tanpa folder frontend terpisah |
| Organisasi kode | Features-first: `app/Modules/<Modul>/Features/<Fitur>` (disetujui Kelompok 5) |
| Fitur Modul 1 | **19 fitur** (Keputusan §3.2) |
| Antar fitur | Hanya lewat kontrak (Service/Contract). Model Eloquent privat di fitur pemiliknya, kecuali `App\Models\User` |
| Kontrak | **Publik** `App\Contracts\Modul1\<Domain>` (15 interface, v1.0.0, berlaku sejak awal Sprint 4, dengan Fake). **Internal** `App\Modules\Modul1\Contracts\<Domain>`. DTO di namespace domain yang sama, **tanpa sub-folder `Data/`** |
| API | REST `/api/v1` + Sanctum. Ability `modul1:*` dan `modul2:*`. Web dan API memanggil Service yang sama |
| Database | **PostgreSQL 17** |
| Skema | Hanya lewat proyek **Node.js + Sequelize di `schema/`**. `php artisan migrate` diblokir. Data awal lewat Laravel seeder |
| Autentikasi | Fortify (sesi), login **username + password**. Tanpa registrasi, lupa password, 2FA, dan email |
| Peran | spatie/laravel-permission **tanpa mode teams**. Satu peran global per akun. Tanpa `users.active_team_id` |

### 0.2 Perubahan v3 → v4

| Bagian | v3 | v4 |
|---|---|---|
| Urutan awal | Docker dibuat di folder sementara lalu dipindah | Laravel dibuat dulu, Docker langsung di akar repo |
| Fitur awal | 6 fitur (Platform, Supervision, …) | 19 fitur final, skrip pembuat fitur dengan `bindings.php` |
| Kontrak | Folder kosong `app/Contracts/{Modul1,Modul2}` | 15 interface + DTO per domain, `Fakes/`, `Modul1ContractFallbackProvider`, `NullAssessmentStatusProvider`, tes kunci permukaan |
| Provider Modul 1 | Hanya memuat route dan view | Memuat `bindings.php`, tag `modul1.file_access`, route dengan prefix nama `m1.` / `api.v1.m1.` dan ability `modul1:*` |
| Pemblokir migrate | Diambil dari zip kerangka lama | Ditulis di panduan ini (`SharedServiceProvider`) |
| Tes | 2 aturan Arch | Arch R1/R4/R11, kontrak bebas Eloquent, DTO readonly, tes kunci kontrak, tes "folder migrasi Laravel kosong" |
| `phpunit.xml` | Tidak dibahas | Wajib diubah dari SQLite ke PostgreSQL |
| Variabel env `schema/` | `DB_USER`, `DB_PASS`, `DB_NAME` | Sama dengan Laravel: `DB_USERNAME`, `DB_PASSWORD`, `DB_DATABASE`, `DB_DATABASE_TEST` |
| Sumber migrasi | Tidak dibahas | SQL drawDB ERD v1.8 **tidak bisa dijalankan apa adanya** (lihat Fase 10.4) |
| Zip kerangka lama | Disalin per folder | **Tidak dipakai lagi.** Semua isi ditulis ulang di panduan ini |
| Ganti Peran, `active.role` | Masih disebut | Dihapus |

### 0.2a Perubahan v4 → v4.1 (hasil menjalankan Fase 1–6)

| Bagian | Masalah di v4 | Perbaikan v4.1 |
|---|---|---|
| 0.4, 6.2, 7.1 | `Set-Content` di Windows menulis akhir baris **CRLF**, sehingga `pint --test` gagal (`line_ending`) | Skrip menulis LF lewat `[IO.File]::WriteAllText`; fungsi `Write-LfFile` di 0.4 |
| 4.1 | Ragu apakah plugin Arch perlu dipasang | Pest 4.7 sudah membawa `pestphp/pest-plugin-arch` 4.x; tidak perlu dipasang terpisah |
| 4.6 | `DatabaseSeeder` bawaan masih mengisi `email` | Ditandai; ditulis ulang di 10.6 |
| 5.2a (baru) | Skrip `setup` dan `post-create-project-cmd` di `composer.json` masih menjalankan `artisan migrate`, sehingga `composer run setup` gagal setelah pemblokir aktif | Langkah menghapusnya |
| 5.4 | Interface `AssessmentStatusProvider` dirujuk sebelum dibuat (baru di Fase 7) | Interface dibuat di 5.4 |
| 5.5 | Kode disuruh "disalin dari Spesifikasi Kontrak §5.2", padahal dokumen itu tidak ada di repo | Kode lengkap ditulis di panduan |
| 5.6 | `Modul1ServiceProvider` didaftarkan sebelum kelasnya ada (Fase 6), sehingga `artisan` error | Baris dikomentari dulu, diaktifkan di 6.4; Gerbang 5 bisa dijalankan sebelum Fase 6 |
| 6.1 | Folder kosong tidak terlacak Git | Tambah `.gitkeep`; folder `Modul2/Features` mungkin sudah dibuat Kelompok 5 |
| 6.4 | Pendaftaran komponen Livewire "bergantung versi" | Livewire 4 memakai `Livewire::addNamespace`; kode ditambahkan ke provider |
| 6.5 (baru) | Route bawaan `GET /api/v1/user` (tanpa ability `modul1:*`) dan halaman `welcome` masih ada | Langkah membersihkan `routes/api.php` dan `routes/web.php` |
| 8.5 | Tes "migrate diblokir" belum pasti jalan | Terverifikasi: `Artisan::call('migrate')` melempar `RuntimeException` |
| 12.2 | Default branch remote tidak diatur | Langkah `gh repo edit --default-branch develop` |

### 0.3 Struktur target

```
Sistem-Administrasi-Tugas-Akhir-FITE/            akar repo = aplikasi Laravel
├─ app/
│  ├─ Models/User.php                            satu-satunya model lintas fitur
│  ├─ Providers/                                 AppServiceProvider, FortifyServiceProvider
│  ├─ Modules/
│  │  ├─ Modul1/
│  │  │  ├─ Modul1ServiceProvider.php
│  │  │  ├─ Contracts/<Domain>/                  kontrak INTERNAL (hanya Kelompok 4)
│  │  │  └─ Features/<Fitur>/                    19 fitur
│  │  │     ├─ bindings.php
│  │  │     ├─ Http/{Controllers,Requests,Resources}
│  │  │     ├─ Livewire/ Models/ Policies/ Services/ Data/ Views/
│  │  │     └─ routes/{web.php, api.php, api.guest.php}
│  │  └─ Modul2/                                 pola sama, milik Kelompok 5
│  ├─ Contracts/
│  │  ├─ Modul1/<Domain>/                        kontrak PUBLIK + DTO + enum
│  │  │  └─ Fakes/                               Fake + SampleData
│  │  └─ Modul2/Assessment/                      AssessmentStatusProvider (diimplementasi K5)
│  └─ Shared/
│     ├─ Providers/                              SharedServiceProvider, Modul1ContractFallbackProvider
│     └─ Fallbacks/                              NullAssessmentStatusProvider
├─ config/modul1.php
├─ database/{factories,seeders}/                 TANPA migrations (folder dibiarkan kosong)
├─ schema/                                       proyek Node.js + Sequelize (mandiri)
│  ├─ config/config.js  lib/helpers.js  migrations/  seeders/
│  └─ .sequelizerc  package.json  .env.example
├─ tests/
│  ├─ Arch/  Contracts/  Smoke/
│  └─ Features/<Modul>/<Fitur>/
├─ docs/{adr/, ARCHITECTURE.md, SCHEMA.md}
├─ scripts/{new-feature.ps1, dev.ps1}
├─ docker/postgres/init/
├─ .github/{workflows/ci.yml, CODEOWNERS, pull_request_template.md}
├─ CHANGELOG-kontrak.md
├─ docker-compose.yml
└─ README.md
```

### 0.4 Cara membuat file di panduan ini

Untuk file PHP, JS, YAML, dan skrip, panduan ini **tidak** memakai here-string PowerShell (`@' ... '@`), karena isi yang memuat `'@` akan memotongnya. Pakai fungsi kecil ini di setiap sesi terminal baru, lalu tempel isi file di VS Code dan simpan:

```powershell
function New-File([string]$Path) {
  $dir = Split-Path $Path -Parent
  if ($dir) { New-Item -ItemType Directory -Force $dir | Out-Null }
  if (-not (Test-Path $Path)) { New-Item -ItemType File $Path | Out-Null }
  code $Path
}
```

Pastikan VS Code menyimpan dengan **UTF-8 (tanpa BOM)** dan akhir baris **LF** untuk file selain `.ps1` (lihat pojok kanan bawah VS Code).

⚠ Untuk berkas yang **dibuat oleh skrip**, jangan memakai `Set-Content`/`Out-File`: di Windows keduanya menulis CRLF dan Pint menolaknya (`line_ending`). Pakai fungsi ini:

```powershell
function Write-LfFile([string]$Path, [string[]]$Lines) {
  # WriteAllText memakai path absolut dan menulis UTF-8 tanpa BOM
  $full = [IO.Path]::GetFullPath((Join-Path (Get-Location) $Path))
  [IO.File]::WriteAllText($full, (($Lines -join "`n") + "`n"))
}
```

Bila sudah terlanjur CRLF, jalankan `vendor\bin\pint <folder>` untuk merapikannya.

---

## Fase 1 — Prasyarat

Install PowerShell 7 bila belum ada (`winget install Microsoft.PowerShell`), lalu pilih profil **PowerShell** di terminal VS Code.

```powershell
$PSVersionTable.PSVersion          # 7.x
git --version
php -v                             # 8.3 atau lebih baru (cek persyaratan resmi Laravel 13)
composer --version
node -v                            # 22 LTS (atau 20 LTS)
npm -v
docker --version
docker compose version
gh --version                       # GitHub CLI, untuk Fase 12
php -m | Select-String -Pattern 'pgsql|mbstring|openssl|fileinfo|intl|zip|curl|xml'
```

Izinkan skrip lokal dijalankan (sekali saja):

```powershell
Set-ExecutionPolicy -Scope CurrentUser RemoteSigned
```

✅ **Gerbang 1:** semua perintah menampilkan versi; ekstensi `pdo_pgsql` dan `pgsql` muncul sebagai dua baris. Bila tidak, aktifkan `extension=pdo_pgsql` dan `extension=pgsql` di `php.ini` (lihat lokasinya dengan `php --ini`), lalu buka terminal baru. Docker Desktop harus berjalan.

---

## Fase 2 — Aplikasi Laravel 13 di akar repo

`composer create-project` hanya berjalan di folder kosong. Pilih salah satu.

**A. Folder akar belum ada:**

```powershell
cd D:\Projects                                   # ganti ke folder kerja Anda
composer create-project laravel/laravel Sistem-Administrasi-Tugas-Akhir-FITE "^13.0"
cd Sistem-Administrasi-Tugas-Akhir-FITE
```

**B. Folder akar sudah dibuat dan masih kosong:**

```powershell
cd D:\Projects\Sistem-Administrasi-Tugas-Akhir-FITE
(Get-ChildItem -Force | Measure-Object).Count    # harus 0; bila tidak, kosongkan atau pakai cara A
composer create-project laravel/laravel . "^13.0"
```

Bersihkan jejak SQLite dan migrasi bawaan skeleton:

```powershell
Remove-Item database\database.sqlite -ErrorAction SilentlyContinue
Get-ChildItem database\migrations -File | Remove-Item -Force
New-Item -ItemType File -Force database\migrations\.gitkeep | Out-Null
```

Lengkapi `.gitattributes` dan `.gitignore` (skeleton sudah membawa keduanya, jangan ditimpa):

```powershell
Get-Content .gitattributes                       # harus ada: * text=auto eol=lf
Add-Content .gitattributes '*.ps1 text eol=crlf'
Add-Content .gitignore '/schema/node_modules', '/schema/.env', '.env.testing', '*.zip'
```

Inisialisasi Git:

```powershell
git init -b main
git config core.autocrlf false
```

✅ **Gerbang 2:** `php artisan --version` menampilkan Laravel 13.x; `database\migrations` hanya berisi `.gitkeep`.

---

## Fase 3 — PostgreSQL 17 (Docker) di akar repo

Buat `docker-compose.yml` (`New-File docker-compose.yml`):

```yaml
services:
  postgres:
    image: postgres:17
    container_name: ta-paperless-pg
    restart: unless-stopped
    environment:
      POSTGRES_USER: ta
      POSTGRES_PASSWORD: ta_secret
      POSTGRES_DB: ta_paperless
    ports:
      - "5432:5432"
    volumes:
      - pg_data:/var/lib/postgresql/data
      - ./docker/postgres/init:/docker-entrypoint-initdb.d:ro
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U ta -d ta_paperless"]
      interval: 5s
      timeout: 5s
      retries: 20

volumes:
  pg_data:
```

Buat `docker/postgres/init/01-create-test-db.sql`:

```sql
CREATE DATABASE ta_paperless_test OWNER ta;
```

```powershell
docker compose up -d
```

Catatan:
- Pengguna `ta` otomatis menjadi superuser. Itu hanya untuk lokal. Di server kampus buat peran dengan hak terbatas.
- Skrip di `docker/postgres/init` hanya berjalan saat volume baru dibuat. Setelah mengubahnya, jalankan `docker compose down -v` (menghapus data dev).
- Bila port 5432 sudah dipakai PostgreSQL lokal, ganti menjadi `"5433:5432"` dan pakai 5433 di semua `.env`.

✅ **Gerbang 3:**

```powershell
docker compose ps                                # status healthy
docker exec ta-paperless-pg psql -U ta -d ta_paperless -c "SELECT datname FROM pg_database WHERE datname LIKE 'ta_paperless%';"
# harus tampil: ta_paperless dan ta_paperless_test
```

---

## Fase 4 — Paket dan konfigurasi Laravel

### 4.1 Paket

```powershell
composer require laravel/fortify livewire/livewire spatie/laravel-permission
php artisan install:api
```

⚠ `install:api` memasang Sanctum dan `routes/api.php`. Bila ditanya *"Would you like to run all pending migrations?"* jawab **No**.

Pest (cek dulu apakah skeleton sudah membawanya):

```powershell
composer show pestphp/pest 2>$null              # bila muncul versi, lewati dua baris berikut
composer require --dev pestphp/pest pestphp/pest-plugin-laravel --with-all-dependencies
vendor\bin\pest --init
```

Plugin Arch **tidak perlu** dipasang terpisah: Pest 4.x sudah membawa `pestphp/pest-plugin-arch` 4.x sebagai dependensi (terverifikasi: Pest 4.7.8 → plugin-arch 4.0.2). Cek dengan `composer show pestphp/pest-plugin-arch`.

### 4.2 Publikasi konfigurasi, lalu hapus migrasi hasil publish

```powershell
php artisan fortify:install                      # provider, config, actions; jawab No bila ditanya migrate
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --tag="permission-config"
Get-ChildItem database\migrations -File -Exclude .gitkeep | Remove-Item -Force
Get-ChildItem database\migrations                # hanya .gitkeep
```

`fortify:install` biasanya mendaftarkan `App\Providers\FortifyServiceProvider` di `bootstrap\providers.php`. Periksa; bila belum, tambahkan di 4.7.

### 4.3 `.env` dan `.env.example`

Buka `code .env` dan ubah nilai yang ada (jangan menggandakan baris). Lakukan hal yang sama di `.env.example` **tanpa** `APP_KEY`.

```ini
APP_NAME="TA Paperless FITE"
APP_URL=http://localhost:8000
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=ta_paperless
DB_USERNAME=ta
DB_PASSWORD=ta_secret

SESSION_DRIVER=file          # ganti ke database setelah tabel sessions dibuat (Fase 10)
CACHE_STORE=file             # idem (tabel cache)
QUEUE_CONNECTION=sync        # idem (tabel jobs)

MODUL1_CONTRACTS=auto        # auto | fake
```

Hapus atau beri komentar baris yang tidak dipakai, terutama `DB_*` SQLite dan `MAIL_*` (sistem tidak memakai email).

```powershell
(Get-Content .env) -replace '^DB_DATABASE=ta_paperless$', 'DB_DATABASE=ta_paperless_test' |
  Set-Content .env.testing -Encoding utf8NoBOM
```

Zona waktu: biarkan `'timezone' => 'UTC'` di `config/app.php`. Nilai `timestamptz` disimpan UTC dan **ditampilkan** WIB (format "14 November 2026") lewat helper tampilan.

### 4.4 `phpunit.xml`

Skeleton mengarahkan tes ke SQLite. Tes proyek ini **wajib** memakai PostgreSQL (partial index, FK komposit, dan CHECK tidak sama di SQLite). Ganti bagian `<testsuites>` dan `<php>`:

```xml
<testsuites>
    <testsuite name="Arch">
        <directory>tests/Arch</directory>
    </testsuite>
    <testsuite name="Contracts">
        <directory>tests/Contracts</directory>
    </testsuite>
    <testsuite name="Smoke">
        <directory>tests/Smoke</directory>
    </testsuite>
    <testsuite name="Features">
        <directory>tests/Features</directory>
    </testsuite>
</testsuites>
```

```xml
<php>
    <env name="APP_ENV" value="testing"/>
    <env name="APP_MAINTENANCE_DRIVER" value="file"/>
    <env name="BCRYPT_ROUNDS" value="4"/>
    <env name="DB_CONNECTION" value="pgsql"/>
    <env name="DB_DATABASE" value="ta_paperless_test"/>
    <env name="SESSION_DRIVER" value="array"/>
    <env name="CACHE_STORE" value="array"/>
    <env name="QUEUE_CONNECTION" value="sync"/>
    <env name="MODUL1_CONTRACTS" value="auto"/>
</php>
```

Hapus baris `<env name="DB_CONNECTION" value="sqlite"/>` dan `<env name="DB_DATABASE" value=":memory:"/>` bila ada. Hapus juga tes contoh bawaan:

```powershell
Remove-Item tests\Feature, tests\Unit -Recurse -Force -ErrorAction SilentlyContinue
```

### 4.5 Fortify (`config/fortify.php`)

| Kunci | Nilai |
|---|---|
| `'username'` | `'username'` (login dengan username, bukan email) |
| `'email'` | biarkan, tidak dipakai |
| `'home'` | ikuti path Beranda di Route API v3 (jangan menebak) |
| `'features'` | hanya `Features::updatePasswords()` (ganti password di Profil). **Hapus** `registration`, `resetPasswords`, `emailVerification`, `updateProfileInformation` bila tidak dipakai, dan `twoFactorAuthentication` |

Login 5/menit per username + IP sudah didefinisikan sebagai limiter `login` di `App\Providers\FortifyServiceProvider`. Pastikan nilainya 5 dan kuncinya memakai `Fortify::username()`. Tampilan login didaftarkan dengan `Fortify::loginView(...)` di provider yang sama, mengarah ke view fitur `Auth` (mis. `modul1-auth::login`) setelah fitur itu punya view.

### 4.6 spatie dan model `User`

`config/permission.php`: pastikan `'teams' => false`.

`app/Models/User.php`, tambahkan trait dan sesuaikan kolom dengan **ERD v1.8 Part 1** (tabel `users` tidak memakai `email`):

```php
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    // $fillable, $hidden, casts(): ikuti kolom users di ERD v1.8 Part 1.
    // Username disimpan huruf kecil (konvensi ERD v1.8).
}
```

Sesuaikan juga `database/factories/UserFactory.php` (buang `email`, `email_verified_at`; isi `username` dan kolom wajib lain di ERD).

⚠ `database/seeders/DatabaseSeeder.php` bawaan masih membuat pengguna dengan `email`. Biarkan dulu (belum ada tabel), tetapi **wajib ditulis ulang di 10.6** sebelum `php artisan db:seed` dijalankan.

### 4.7 `bootstrap/app.php`

Bandingkan dengan isi yang dibuat `install:api`, lalu sesuaikan menjadi:

```php
<?php

use App\Contracts\Modul1\Common\ContractException;
use App\Contracts\Modul1\Common\Reason;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        $middleware->alias([
            'abilities' => \Laravel\Sanctum\Http\Middleware\CheckAbilities::class,
            'ability' => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Kesalahan aturan bisnis dari kontrak (Spesifikasi Kontrak §2.3–2.4)
        $exceptions->render(function (ContractException $e, Request $request) {
            if (! $request->expectsJson()) {
                return response($e->getMessage(), $e->httpStatus());
            }

            return response()->json([
                'message' => $e->getMessage(),
                'reasons' => array_map(
                    fn (Reason $r) => ['code' => $r->code, 'message' => $r->message, 'student_id' => $r->studentId],
                    $e->reasons,
                ),
            ], $e->httpStatus());
        });

        // Constraint database tidak boleh menjadi 500 (architect.md §6.3)
        $exceptions->render(function (QueryException $e, Request $request) {
            $status = match ($e->errorInfo[0] ?? null) {
                '23505' => 409,   // unique_violation
                '23514' => 422,   // check_violation
                default => null,
            };

            if ($status === null) {
                return null;      // biarkan handler bawaan
            }

            $message = $status === 409
                ? 'Data bentrok dengan data yang sudah ada.'
                : 'Data tidak memenuhi aturan.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], $status)
                : back()->withErrors(['database' => $message])->withInput();
        });
    })
    ->create();
```

Tidak ada alias `active.role` (Ganti Peran dihapus).

### 4.8 Rate limiter (`app/Providers/AppServiceProvider.php`, metode `boot()`)

```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(20)->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('imports', fn (Request $r) => Limit::perMinute(3)->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('verify', fn (Request $r) => Limit::perMinute(30)->by($r->ip()));
```

✅ **Gerbang 4:**

```powershell
php artisan about                                # Laravel 13.x, Database: pgsql
php artisan serve                                # buka http://localhost:8000/up → 200, lalu Ctrl+C
Get-ChildItem database\migrations                # hanya .gitkeep
```

`php artisan about` bisa gagal bila `bootstrap/app.php` merujuk `ContractException` yang belum ada. Bila begitu, kerjakan Fase 7.2 (folder `Common`) dulu, lalu ulangi gerbang ini.

---

## Fase 5 — `App\Shared`: pemblokir migrate dan fallback kontrak

### 5.1 Folder

```powershell
New-Item -ItemType Directory -Force app\Shared\Providers, app\Shared\Fallbacks | Out-Null
```

### 5.2 `app/Shared/Providers/SharedServiceProvider.php`

Menolak semua perintah `migrate*`, `db:wipe`, dan `schema:dump`. Skema hanya milik `schema/`. Efek sampingnya baik: trait `RefreshDatabase` (yang memanggil `migrate:fresh`) ikut tertolak, sehingga tes terpaksa memakai `DatabaseTransactions`.

```php
<?php

declare(strict_types=1);

namespace App\Shared\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

final class SharedServiceProvider extends ServiceProvider
{
    /** @var list<string> */
    private const BLOCKED_PREFIXES = ['migrate', 'db:wipe', 'schema:dump'];

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            $command = (string) $event->command;

            foreach (self::BLOCKED_PREFIXES as $prefix) {
                if (str_starts_with($command, $prefix)) {
                    throw new RuntimeException(
                        "Perintah '{$command}' diblokir. Skema database hanya dikelola lewat schema/ (Sequelize). Lihat docs/SCHEMA.md."
                    );
                }
            }
        });
    }
}
```

`php artisan db:seed` tetap boleh (data awal lewat Laravel seeder).

### 5.2a `composer.json`: buang `migrate` dari skrip

Skeleton Laravel 13 menjalankan `php artisan migrate` (dan membuat `database.sqlite`) di skrip `setup` dan `post-create-project-cmd`. Setelah pemblokir aktif, `composer run setup` akan gagal. Ubah bagian `scripts` menjadi:

```json
"setup": [
    "composer install",
    "@php -r \"file_exists('.env') || copy('.env.example', '.env');\"",
    "@php artisan key:generate",
    "npm install",
    "npm run build"
],
```

```json
"post-create-project-cmd": [
    "@php artisan key:generate --ansi"
],
```

Skema dipasang terpisah lewat `schema/` (Fase 10.5).

### 5.3 `config/modul1.php`

```php
<?php

return [
    // auto = Fake hanya untuk kontrak yang belum punya implementasi asli
    // fake = semua kontrak publik Modul 1 memakai Fake (tes Modul 2 tanpa database)
    'contracts' => env('MODUL1_CONTRACTS', 'auto'),
];
```

### 5.4 `app/Shared/Fallbacks/NullAssessmentStatusProvider.php`

Dipakai Modul 1 sampai Kelompok 5 mendaftarkan `AssessmentStatusProvider` (Spesifikasi Kontrak §3.13). Ditaruh di `Shared`, bukan di `app/Contracts/Modul2`, supaya tidak masuk kunci permukaan kontrak dan tidak berada di area CODEOWNERS Kelompok 5 *(rekomendasi)*.

Interface-nya harus ada lebih dulu. Buat sekarang (Fase 7.1 akan melewatinya karena berkasnya sudah ada), `app/Contracts/Modul2/Assessment/AssessmentStatusProvider.php`:

```php
<?php

declare(strict_types=1);

namespace App\Contracts\Modul2\Assessment;

/**
 * Diimplementasikan Kelompok 5; dibaca Dashboard dan Workspace Modul 1.
 *
 * TODO(Fase 7): samakan tanda tangan dan tipe elemen larik dengan
 * Spesifikasi Kontrak Publik v1.0 §3.13 (StageAssessmentStatus).
 */
interface AssessmentStatusProvider
{
    /** @return list<object> status per tahap; kosong = belum dimulai */
    public function forGroup(int $groupId): array;

    /**
     * @param  list<int>  $groupIds
     * @return array<int, list<object>>
     */
    public function forGroups(array $groupIds): array;
}
```

Lalu fallback-nya:

```php
<?php

declare(strict_types=1);

namespace App\Shared\Fallbacks;

use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;

final class NullAssessmentStatusProvider implements AssessmentStatusProvider
{
    public function forGroup(int $groupId): array
    {
        return [];
    }

    public function forGroups(array $groupIds): array
    {
        return array_fill_keys($groupIds, []);
    }
}
```

Daftar kosong dibaca Modul 1 sebagai "semua tahap belum dimulai".

### 5.5 `app/Shared/Providers/Modul1ContractFallbackProvider.php`

Provider ini memakai `boot()`, jadi berjalan setelah semua `register()` (termasuk `bindings.php` tiap fitur) selesai, dan hanya mengisi kontrak yang belum terikat. Mode `fake` (`MODUL1_CONTRACTS=fake`) memaksa semua kontrak publik Modul 1 memakai Fake.

```php
<?php

declare(strict_types=1);

namespace App\Shared\Providers;

use App\Contracts\Modul2\Assessment\AssessmentStatusProvider;
use App\Shared\Fallbacks\NullAssessmentStatusProvider;
use Illuminate\Support\ServiceProvider;

/**
 * Mengisi kontrak publik yang belum terikat dengan Fake/fallback.
 * Berjalan di boot(), jadi setelah semua bindings.php fitur terdaftar.
 * Harus didaftarkan PALING AKHIR di bootstrap/providers.php.
 */
final class Modul1ContractFallbackProvider extends ServiceProvider
{
    /**
     * Kontrak => Fake. Diisi di Fase 7 (Spesifikasi Kontrak §5.2),
     * mis. PeriodReader::class => FakePeriodReader::class.
     *
     * @var array<class-string, class-string>
     */
    private const FAKES = [];

    /**
     * Kontrak milik Modul 2 yang dibaca Modul 1. Selalu hanya mengisi
     * bila belum terikat, terlepas dari mode.
     *
     * @var array<class-string, class-string>
     */
    private const MODUL2_FALLBACKS = [
        AssessmentStatusProvider::class => NullAssessmentStatusProvider::class,
    ];

    public function boot(): void
    {
        $forceFake = config('modul1.contracts') === 'fake';

        foreach (self::FAKES as $contract => $fake) {
            if ($forceFake || ! $this->app->bound($contract)) {
                $this->app->bind($contract, $fake);
            }
        }

        foreach (self::MODUL2_FALLBACKS as $contract => $fallback) {
            if (! $this->app->bound($contract)) {
                $this->app->bind($contract, $fallback);
            }
        }
    }
}
```

Peta `FAKES` sengaja kosong sampai Fake dibuat di Fase 7 (pekerjaan Kelompok 4 no. 3, Spesifikasi Kontrak §7.1). Kelas Fake baru dimuat saat kontraknya di-*resolve*, jadi peta boleh diisi bertahap.

### 5.6 `bootstrap/providers.php`

Urutan ini disengaja: fallback paling akhir. `Modul1ServiceProvider` **masih dikomentari** karena kelasnya baru dibuat di Fase 6; bila diaktifkan sekarang, semua perintah `artisan` gagal dengan *class not found*.

```php
<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Shared\Providers\Modul1ContractFallbackProvider;
use App\Shared\Providers\SharedServiceProvider;

// Urutan disengaja: fallback kontrak paling akhir.
return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    SharedServiceProvider::class,
    // App\Modules\Modul1\Modul1ServiceProvider::class,   // aktifkan di Fase 6.4
    // App\Modules\Modul2\Modul2ServiceProvider::class,   // ditambahkan Kelompok 5
    Modul1ContractFallbackProvider::class,
];
```

✅ **Gerbang 5** (bisa dijalankan sekarang, lalu diulang setelah Fase 6):

```powershell
composer dump-autoload
php artisan migrate --no-interaction            # HARUS ditolak dengan pesan "diblokir"
php artisan migrate:fresh --force               # HARUS ditolak
php artisan db:wipe --force                     # HARUS ditolak
php artisan schema:dump                         # HARUS ditolak
php artisan tinker --execute="echo get_class(app(App\Contracts\Modul2\Assessment\AssessmentStatusProvider::class));"
# App\Shared\Fallbacks\NullAssessmentStatusProvider
```

Bila `php artisan migrate` justru membuat tabel, hentikan dan perbaiki pemblokir sebelum lanjut, lalu hapus tabel yang terbuat (`docker compose down -v; docker compose up -d`).

---

## Fase 6 — Modul 1: 19 fitur features-first

### 6.1 Folder dasar

```powershell
New-Item -ItemType Directory -Force `
  app\Modules\Modul1\Features, app\Modules\Modul1\Contracts, `
  app\Modules\Modul2\Features, `
  tests\Arch, tests\Contracts, tests\Smoke, tests\Features, `
  scripts, docs\adr, .github\workflows | Out-Null

# Git tidak melacak folder kosong
New-Item -ItemType File -Force `
  app\Modules\Modul1\Contracts\.gitkeep, `
  tests\Arch\.gitkeep, tests\Contracts\.gitkeep, tests\Smoke\.gitkeep, `
  docs\adr\.gitkeep, .github\workflows\.gitkeep | Out-Null
if (-not (Get-ChildItem app\Modules\Modul2\Features -Force)) {
  New-Item -ItemType File app\Modules\Modul2\Features\.gitkeep | Out-Null
}
```

`App\` sudah dipetakan PSR-4 ke `app/`, jadi `composer.json` tidak perlu diubah. Bila Kelompok 5 sudah membuat fitur di `app\Modules\Modul2\Features`, jangan menyentuh isinya.

### 6.2 `scripts/new-feature.ps1`

`New-File scripts\new-feature.ps1`, tempel, simpan:

```powershell
param(
  [Parameter(Mandatory)][ValidateSet('Modul1','Modul2')][string]$Module,
  [Parameter(Mandatory)][ValidatePattern('^[A-Z][A-Za-z0-9]+$')][string]$Name
)
$root = Split-Path $PSScriptRoot -Parent
$base = Join-Path $root "app\Modules\$Module\Features\$Name"
if (Test-Path $base) { throw "Fitur $Name sudah ada di $Module" }

$dirs = 'Http\Controllers','Http\Requests','Http\Resources','Livewire','Models','Policies','Services','Data','Views','routes'
foreach ($d in $dirs) {
  New-Item -ItemType Directory -Force (Join-Path $base $d) | Out-Null
  New-Item -ItemType File -Force (Join-Path $base "$d\.gitkeep") | Out-Null
}

$bindings = @(
  '<?php',
  '',
  'declare(strict_types=1);',
  '',
  '// Implementasi kontrak yang disediakan fitur ini.',
  '// ''bind''        => [Kontrak::class => Implementasi::class]',
  '// ''file_access'' => [ResolverHakUnduh::class]   (bila fitur ini memiliki file_id)',
  'return [',
  '    ''bind'' => [],',
  '    ''file_access'' => [],',
  '];'
)
# LF, bukan CRLF, agar lolos Pint (Set-Content menulis CRLF di Windows).
[IO.File]::WriteAllText((Join-Path $base 'bindings.php'), (($bindings -join "`n") + "`n"))

$t = Join-Path $root "tests\Features\$Module\$Name"
New-Item -ItemType Directory -Force $t | Out-Null
New-Item -ItemType File -Force (Join-Path $t '.gitkeep') | Out-Null
Write-Host "Fitur dibuat: $base"
```

### 6.3 Buat 19 fitur (urut lapisan dependensi)

```powershell
foreach ($f in 'Auth','MasterData','Files','Notifications',
               'UserManagement','Announcements','Timeline','Grading',
               'Configuration','Registration',
               'Grouping',
               'Titles','Guidance','Documents','WeeklyReports',
               'Readiness','Monitoring','Workspace','Dashboard') {
  .\scripts\new-feature.ps1 -Module Modul1 -Name $f
}
```

| Lapis | Fitur | Catatan |
|---|---|---|
| L0 | Auth, MasterData, Files, Notifications | tanpa dependensi |
| L1 | UserManagement, Announcements, Timeline, Grading | |
| L2 | Configuration, Registration | |
| L3 | Grouping | pemilik `group_lecturers` (pembimbing + penguji) |
| L4 | Titles, Guidance, Documents, WeeklyReports | WeeklyReports memakai Guidance |
| L5 | Readiness, Monitoring, Workspace, Dashboard | komposisi, tanpa tabel, tidak boleh dipakai fitur lain |

Hanya fitur `Auth` yang memakai `routes/api.guest.php` (login, token, `sanctum/csrf-cookie`).

### 6.4 `app/Modules/Modul1/Modul1ServiceProvider.php`

```php
<?php

declare(strict_types=1);

namespace App\Modules\Modul1;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;

/**
 * Memuat 19 fitur Modul 1 dari app/Modules/Modul1/Features/<Fitur>:
 * bindings.php (kontrak + resolver file), Views (namespace modul1-<slug>),
 * komponen Livewire, dan routes (web: m1., API: api.v1.m1.).
 */
final class Modul1ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ($this->featureDirs() as $dir) {
            $file = "$dir/bindings.php";
            if (! is_file($file)) {
                continue;
            }
            $b = require $file;
            foreach ($b['bind'] ?? [] as $abstract => $concrete) {
                $this->app->bind($abstract, $concrete);
            }
            if (! empty($b['file_access'])) {
                $this->app->tag($b['file_access'], 'modul1.file_access');
            }
        }
    }

    public function boot(): void
    {
        foreach ($this->featureDirs() as $dir) {
            $slug = Str::kebab(basename($dir));

            if (is_dir("$dir/Views")) {
                $this->loadViewsFrom("$dir/Views", "modul1-$slug");
            }
            if (is_dir("$dir/Livewire")) {
                // <livewire:modul1-<slug>::nama-komponen /> → Features\<Fitur>\Livewire\NamaKomponen
                Livewire::addNamespace(
                    "modul1-$slug",
                    classNamespace: __NAMESPACE__.'\\Features\\'.basename($dir).'\\Livewire',
                    classPath: "$dir/Livewire",
                    classViewPath: "$dir/Views/livewire",
                );
            }
            if ($this->app->routesAreCached()) {
                continue;
            }
            if (is_file("$dir/routes/web.php")) {
                Route::middleware('web')->name('m1.')->group("$dir/routes/web.php");
            }
            if (is_file("$dir/routes/api.guest.php")) {
                Route::middleware(['api'])->prefix('api/v1')->name('api.v1.m1.')
                    ->group("$dir/routes/api.guest.php");
            }
            if (is_file("$dir/routes/api.php")) {
                Route::middleware(['api', 'auth:sanctum', 'abilities:modul1:*', 'throttle:api'])
                    ->prefix('api/v1')->name('api.v1.m1.')
                    ->group("$dir/routes/api.php");
            }
        }
    }

    /** @return list<string> */
    private function featureDirs(): array
    {
        return glob(__DIR__.'/Features/*', GLOB_ONLYDIR) ?: [];
    }
}
```

Prefix `api/v1` ditulis manual di sini karena `apiPrefix` di `bootstrap/app.php` hanya berlaku untuk `routes/api.php` bawaan. Binding `{group}` (Spesifikasi Kontrak §2.5) dipasang belakangan oleh fitur `Grouping`.

Aktifkan provider di `bootstrap/providers.php`: ganti baris komentar dari 5.6 menjadi `Modul1ServiceProvider::class,` dan tambahkan `use App\Modules\Modul1\Modul1ServiceProvider;` di atas.

**Livewire 4** (terverifikasi dengan 4.4.10): komponen fitur dipanggil dengan namespace `modul1-<slug>`, sama seperti view.

| Ditulis di | Contoh (fitur `MasterData`) |
|---|---|
| Kelas | `app/Modules/Modul1/Features/MasterData/Livewire/PeriodIndex.php`, namespace `App\Modules\Modul1\Features\MasterData\Livewire` |
| View | `Features/MasterData/Views/livewire/period-index.blade.php`, dikembalikan dari `render()` sebagai `view('modul1-master-data::livewire.period-index')` |
| Blade | `<livewire:modul1-master-data::period-index />` |
| Route | `Route::livewire('/periode', 'modul1-master-data::period-index')` atau `Route::get('/periode', PeriodIndex::class)` |

Jangan menaruh komponen Modul 1 di `app/Livewire` bawaan. Pola ini dicatat juga di `docs/ARCHITECTURE.md`.

### 6.5 Bersihkan route bawaan skeleton

`install:api` membuat `GET /user` di `routes/api.php`. Karena `apiPrefix` = `api/v1`, route itu muncul di `/api/v1/user` **tanpa** ability `modul1:*`. Ganti isinya:

```php
<?php

// Route API tidak ditulis di sini. Setiap fitur mendaftarkan route-nya di
// app/Modules/Modul1/Features/<Fitur>/routes/api.php (prefix api/v1, ability modul1:*)
// lewat Modul1ServiceProvider.
```

`routes/web.php`:

```php
<?php

use Illuminate\Support\Facades\Route;

// Route halaman ditulis per fitur di app/Modules/Modul1/Features/<Fitur>/routes/web.php.
// Akar situs diarahkan ke Beranda; middleware auth akan meneruskan ke /login.
Route::redirect('/', '/dashboard');
```

`/dashboard` dan `/login` baru ada setelah fitur Dashboard dan Auth dibangun; sampai saat itu `/` berakhir 404. Hapus juga `resources/views/welcome.blade.php` bila tidak dipakai lagi.

✅ **Gerbang 6:**

```powershell
(Get-ChildItem app\Modules\Modul1\Features -Directory).Count     # 19
(Get-ChildItem app\Modules\Modul1\Features -Recurse -Filter bindings.php).Count   # 19
composer dump-autoload
php artisan route:list                           # tidak error
php artisan route:list --path=api                # "doesn't have any routes" (GET /user sudah hilang)
vendor\bin\pint --test app\Modules\Modul1 routes bootstrap
```

Kemudian kembali jalankan Gerbang 5.

Catatan: bila repo ada di folder OneDrive, `php artisan route:list` bisa butuh ±30 detik. Itu normal; jangan dihentikan.

---

## Fase 7 — Kontrak publik Modul 1

### 7.1 Kerangka berkas

Perintah ini membuat **berkas rangka** (hanya `namespace`) untuk 15 interface beserta DTO, enum, dan exception-nya, satu class per berkas. Berkas yang sudah ada tidak ditimpa. Isinya disalin dari **Spesifikasi Kontrak Publik Modul 1 v1.0, bagian 3**.

```powershell
$contracts = [ordered]@{
  'Modul1\Common'        = 'Reason','ContractException','ResourceNotFoundException','NotAuthorizedException','RuleViolationException'
  'Modul1\Groups'        = 'GroupRole','GroupMember','GroupLecturer','GroupSummary','GroupAccessGate'
  'Modul1\Examiners'     = 'ExaminerCandidate','ExaminerAssignment','ExaminerConflictException','ExaminerCandidateProvider','ExaminerAssignmentService'
  'Modul1\Timeline'      = 'WindowPhase','ActivityWindow','WindowClosedException','TimelineWindowService'
  'Modul1\Configuration' = 'AssessorShare','RubricCriterion','AssessmentComponent','ApprovalStep','StageConfig','GradeBand','ResultClassification','GroupConfigSnapshot','RequiredDocument','ConfigurationReader'
  'Modul1\Files'         = 'FileAction','FileRule','FileStoreRequest','FileMetadata','SignedFileUrl','FileStorageService','FileAccessService','FileAccessResolver'
  'Modul1\Notifications' = 'NotificationData','NotificationService'
  'Modul1\Announcements' = 'AnnouncementDraft','AnnouncementRef','AnnouncementService'
  'Modul1\MasterData'    = 'StudyProgramData','PeriodData','RoomData','PeriodReader','RoomReader'
  'Modul1\Documents'     = 'SubmissionStatus','SimilarityResult','SubmittedDocument','DocumentReader'
  'Modul1\Readiness'     = 'ReadinessCheck','MemberReadiness','GroupReadiness','ReadinessService'
  'Modul1\Progress'      = 'GuidanceProgress','GroupProgress','CalendarEvent','ProgressReader'
  'Modul2\Assessment'    = 'AssessmentPhase','StageAssessmentStatus','AssessmentStatusProvider'
}

foreach ($ns in $contracts.Keys) {
  $dir = Join-Path 'app\Contracts' $ns
  New-Item -ItemType Directory -Force $dir | Out-Null
  foreach ($c in $contracts[$ns]) {
    $path = Join-Path $dir "$c.php"
    if (Test-Path $path) { continue }
    $lines = @(
      '<?php',
      '',
      'declare(strict_types=1);',
      '',
      "namespace App\Contracts\$ns;",
      '',
      "// TODO: salin $c dari Spesifikasi Kontrak Publik Modul 1 v1.0 bagian 3."
    )
    # LF agar lolos Pint
    [IO.File]::WriteAllText((Join-Path (Get-Location) $path), (($lines -join "`n") + "`n"))
  }
}

New-Item -ItemType Directory -Force app\Contracts\Modul1\Fakes | Out-Null
New-Item -ItemType File -Force app\Contracts\Modul1\Fakes\.gitkeep | Out-Null
```

Jumlah interface: `GroupAccessGate`, `ExaminerCandidateProvider`, `ExaminerAssignmentService`, `TimelineWindowService`, `ConfigurationReader`, `FileStorageService`, `FileAccessService`, `FileAccessResolver`, `NotificationService`, `AnnouncementService`, `PeriodReader`, `RoomReader`, `DocumentReader`, `ReadinessService`, `ProgressReader` = **15**, ditambah `AssessmentStatusProvider` (masukan dari Kelompok 5).

### 7.2 Isi `Common` lebih dulu

Isi kelima berkas `app\Contracts\Modul1\Common\*.php` dari Spesifikasi Kontrak §3.1 sekarang juga, karena `bootstrap/app.php` (Fase 4.7) sudah merujuk `ContractException` dan `Reason`. Domain lain boleh diisi bertahap, tetapi **semuanya harus terisi sebelum tag `contracts-v1.0.0`** (Fase 12).

Hapus baris `// TODO` setiap kali sebuah berkas selesai diisi. Cara memeriksa yang tersisa:

```powershell
Get-ChildItem app\Contracts -Recurse -Filter *.php | Select-String 'TODO: salin' | Select-Object Path
```

### 7.3 Kontrak internal

Folder `app\Modules\Modul1\Contracts\<Domain>` dibuat **saat fitur yang membutuhkannya dikerjakan** (daftar di Keputusan §3.5: `GroupReader`, `EligibilityStatusReader`, `SupervisorAssignmentService`, dst.). Tanda tangan metodenya dirancang saat itu.

✅ **Gerbang 7:**

```powershell
(Get-ChildItem app\Contracts -Recurse -Filter *.php).Count       # 62 berkas
composer dump-autoload
php -l app\Contracts\Modul1\Common\ContractException.php         # No syntax errors
php artisan about                                                # tidak error
```

---

## Fase 8 — Tes: Pest, Arch, dan kunci kontrak

### 8.1 `tests/Pest.php`

Ganti isinya:

```php
<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

// Butuh aplikasi Laravel, tanpa database
pest()->extend(TestCase::class)->in('Contracts', 'Smoke');

// Tes fitur: PostgreSQL asli, setiap tes dibungkus transaksi lalu di-rollback.
// Jangan memakai RefreshDatabase (memanggil migrate:fresh, yang diblokir).
pest()->extend(TestCase::class)->use(DatabaseTransactions::class)->in('Features');
```

### 8.2 `tests/Arch/ModuleBoundariesTest.php`

```php
<?php

declare(strict_types=1);

$base = 'App\Modules\Modul1\Features';
$dir = __DIR__.'/../../app/Modules/Modul1/Features/*';
$features = array_map('basename', glob($dir, GLOB_ONLYDIR) ?: []);

// R1: satu fitur tidak memakai namespace fitur lain (hanya lewat kontrak)
foreach ($features as $a) {
    $others = array_map(
        fn (string $b) => "$base\\$b",
        array_values(array_diff($features, [$a]))
    );
    if ($others === []) {
        continue;
    }
    arch("Fitur $a hanya memakai fitur lain lewat kontrak")
        ->expect("$base\\$a")
        ->not->toUse($others);
}

arch('Modul2 tidak memakai internal Modul1 (hanya App\Contracts\Modul1)')
    ->expect('App\Modules\Modul2')
    ->not->toUse('App\Modules\Modul1');

arch('kontrak publik tidak bergantung pada modul')
    ->expect('App\Contracts')
    ->not->toUse('App\Modules');

arch('kontrak internal Modul1 tidak memakai fitur')
    ->expect('App\Modules\Modul1\Contracts')
    ->not->toUse('App\Modules\Modul1\Features');

arch('Shared tidak bergantung pada modul')
    ->expect('App\Shared')
    ->not->toUse('App\Modules');
```

### 8.3 `tests/Arch/ContractRulesTest.php`

Dari Spesifikasi Kontrak §6.4:

```php
<?php

declare(strict_types=1);

arch('kontrak publik tidak memakai Eloquent')
    ->expect('App\Contracts')
    ->not->toUse('Illuminate\Database\Eloquent');

arch('Fake tidak memakai modul')
    ->expect('App\Contracts\Modul1\Fakes')
    ->not->toUse('App\Modules');

arch('DTO kontrak bersifat readonly')
    ->expect('App\Contracts\Modul1')
    ->classes()
    ->toBeReadonly()
    ->ignoring([
        'App\Contracts\Modul1\Common\ContractException',
        'App\Contracts\Modul1\Common\ResourceNotFoundException',
        'App\Contracts\Modul1\Common\NotAuthorizedException',
        'App\Contracts\Modul1\Common\RuleViolationException',
        'App\Contracts\Modul1\Examiners\ExaminerConflictException',
        'App\Contracts\Modul1\Timeline\WindowClosedException',
        'App\Contracts\Modul1\Fakes',
    ]);
```

### 8.4 `tests/Contracts/ContractSurfaceTest.php` dan berkas kunci

Salin tes dari Spesifikasi Kontrak §6.1 (fungsi `contractSurface()` dan tes `permukaan kontrak publik sama dengan kunci v1.0.0`). Lalu buat kuncinya:

```powershell
$env:UPDATE_CONTRACT_LOCK = '1'; vendor\bin\pest tests\Contracts; Remove-Item Env:UPDATE_CONTRACT_LOCK
git diff --stat tests\Contracts\surface.lock.json
```

Selama berkas kontrak masih rangka, kuncinya berisi `[]`. **Perbarui kunci setiap kali berkas kontrak diisi**, dan periksa diff-nya di PR.

### 8.5 `tests/Smoke/PlatformTest.php`

```php
<?php

declare(strict_types=1);

it('aplikasi hidup', function () {
    $this->get('/up')->assertOk();
});

it('tidak ada migrasi Laravel (skema hanya di schema/)', function () {
    expect(glob(database_path('migrations/*.php')) ?: [])->toBeEmpty();
});

it('php artisan migrate diblokir', function () {
    expect(fn () => $this->artisan('migrate'))->toThrow(RuntimeException::class);
});
```

Tes ketiga bergantung pada event `CommandStarting` saat perintah dipanggil dari kode. Sudah dicek: `Artisan::call('migrate')` melempar `RuntimeException` "Perintah 'migrate' diblokir", jadi pemblokir juga berlaku di luar terminal.

✅ **Gerbang 8:**

```powershell
vendor\bin\pest --testsuite=Arch
vendor\bin\pest --testsuite=Contracts
vendor\bin\pest --testsuite=Smoke
vendor\bin\pint --test                           # bila gagal: vendor\bin\pint, lalu ulangi
```

---

## Fase 9 — UI: Blade + Livewire + Vite

```powershell
npm install
npm run build
```

Tata letak dan komponen UI bersama ada di `resources\views\layouts` dan `resources\views\components`. Hanya yang **benar-benar dipakai lintas fitur** yang boleh di sana. View khusus fitur tetap di `Features\<Fitur>\Views` dan dipanggil dengan `modul1-<slug>::nama-view`.

✅ **Gerbang 9:** `npm run build` sukses; `composer run dev` (atau `php artisan serve` + `npm run dev`) menampilkan halaman di `http://localhost:8000`.

---

## Fase 10 — Proyek skema: Node.js + Sequelize (`schema/`)

Proyek mandiri: `package.json`, dependensi, dan `.env` sendiri. Laravel tidak mengimpor apa pun dari sini. Satu-satunya tautan adalah database yang sama.

### 10.1 Instalasi

```powershell
New-Item -ItemType Directory -Force schema\config, schema\lib, schema\migrations, schema\seeders | Out-Null
Set-Location schema
npm init -y
npm install sequelize pg pg-hstore dotenv
npm install -D sequelize-cli

npm pkg set private=true --json
npm pkg set "scripts.db:migrate=sequelize-cli db:migrate"
npm pkg set "scripts.db:migrate:test=sequelize-cli db:migrate --env test"
npm pkg set "scripts.db:migrate:status=sequelize-cli db:migrate:status"
npm pkg set "scripts.db:migrate:undo=sequelize-cli db:migrate:undo"
npm pkg set "scripts.migration:new=sequelize-cli migration:generate --name"
npm pkg delete scripts.test
Set-Location ..
New-Item -ItemType File -Force schema\seeders\.gitkeep | Out-Null
```

Tidak memakai `sequelize-cli init` (ia membuat `config.json` dan folder `models` yang tidak diperlukan).

### 10.2 Berkas konfigurasi

`schema/.sequelizerc`:

```js
const path = require('path');

module.exports = {
  config: path.resolve(__dirname, 'config', 'config.js'),
  'migrations-path': path.resolve(__dirname, 'migrations'),
  'seeders-path': path.resolve(__dirname, 'seeders'),
};
```

`schema/config/config.js` (nama variabel **sama dengan Laravel**):

```js
const path = require('path');
require('dotenv').config({ path: path.resolve(__dirname, '..', '.env') });

const base = {
  username: process.env.DB_USERNAME,
  password: process.env.DB_PASSWORD,
  host: process.env.DB_HOST || '127.0.0.1',
  port: Number(process.env.DB_PORT || 5432),
  dialect: 'postgres',
  define: { underscored: true },
  migrationStorageTableName: 'sequelize_meta',
  logging: false,
};

module.exports = {
  development: { ...base, database: process.env.DB_DATABASE || 'ta_paperless' },
  test: { ...base, database: process.env.DB_DATABASE_TEST || 'ta_paperless_test' },
  production: { ...base, database: process.env.DB_DATABASE },
};
```

`schema/.env.example` (salin menjadi `schema/.env`, jangan di-commit):

```ini
DB_HOST=127.0.0.1
DB_PORT=5432
DB_USERNAME=ta
DB_PASSWORD=ta_secret
DB_DATABASE=ta_paperless
DB_DATABASE_TEST=ta_paperless_test
```

```powershell
Copy-Item schema\.env.example schema\.env
```

Tabel `sequelize_meta` (catatan migrasi) adalah tabel ke-55 di database, di luar 54 tabel ERD. Catat di `docs/SCHEMA.md`.

### 10.3 `schema/lib/helpers.js`

Sequelize tidak punya API untuk partial unique index berkondisi, FK komposit, dan CHECK daftar nilai. Helper ini membungkus SQL mentah. Semua menerima `options` (mis. `{ transaction }`).

```js
const q = (cols) => cols.map((c) => `"${c}"`).join(', ');

// Aturan "satu yang aktif" (pengganti kolom generated *_key)
async function addPartialUniqueIndex(queryInterface, table, name, columns, where, options = {}) {
  await queryInterface.sequelize.query(
    `CREATE UNIQUE INDEX "${name}" ON "${table}" (${q(columns)}) WHERE ${where}`,
    options,
  );
}

// FK komposit; tabel tujuan wajib punya UNIQUE/PK atas kolom yang sama
async function addCompositeForeignKey(queryInterface, table, name, cols, refTable, refCols, onDelete = 'NO ACTION', options = {}) {
  await queryInterface.sequelize.query(
    `ALTER TABLE "${table}" ADD CONSTRAINT "${name}" FOREIGN KEY (${q(cols)}) REFERENCES "${refTable}" (${q(refCols)}) ON DELETE ${onDelete}`,
    options,
  );
}

// varchar + CHECK sebagai pengganti ENUM (konvensi ERD v1.8)
async function addCheckIn(queryInterface, table, name, column, values, options = {}) {
  const list = values.map((v) => `'${String(v).replace(/'/g, "''")}'`).join(', ');
  await queryInterface.sequelize.query(
    `ALTER TABLE "${table}" ADD CONSTRAINT "${name}" CHECK ("${column}" IN (${list}))`,
    options,
  );
}

module.exports = { addPartialUniqueIndex, addCompositeForeignKey, addCheckIn };
```

### 10.4 Menulis migrasi dari ERD v1.8

⚠ **Berkas `drawDB_ERD_Modul1_v1.8_Part1…4.sql` tidak bisa dijalankan apa adanya.** Berkas itu ekspor diagram: setiap Part memuat **tabel tiruan** untuk tabel milik Part lain (mis. `CREATE TABLE users (id BIGINT, PRIMARY KEY (id));` di Part 2), dan FK komposit ditulis sebagai FK satu kolom (`FOREIGN KEY (study_program_id) REFERENCES academic_periods (study_program_id)`), yang ditolak PostgreSQL karena kolom tujuan tidak unik. Pakai berkas itu sebagai **acuan kolom dan tipe**, lalu tulis migrasi Sequelize sendiri.

Aturan penulisan:

| Hal | Cara |
|---|---|
| Id | `BIGINT` identity / `autoIncrement: true` (kecuali `notifications.id` uuid) |
| JSON | `jsonb` |
| Daftar nilai | `varchar(30)` + `addCheckIn(...)` |
| Waktu | `timestamptz` (`Sequelize.DATE` di dialek postgres), disimpan UTC |
| FK komposit `(academic_period_id, study_program_id)` | tambah `UNIQUE (id, study_program_id)` di `academic_periods`, lalu `addCompositeForeignKey(...)` |
| "Satu yang aktif" | `addPartialUniqueIndex(...)`, daftar aturan di SRS NFR-19 dan Panduan v3 bagian "Aturan unik bersyarat" |
| Kolom `users.active_team_id`, `team_id` spatie | **jangan dibuat** (ERD v1.8) |
| Urutan | ikuti dependensi FK: tabel tanpa FK dulu (study_programs, rooms, users), lalu turunannya. Satu migrasi per kelompok tabel yang berubah bersama; tabel infrastruktur Laravel (sessions, cache, jobs, personal_access_tokens, spatie) di migrasi tersendiri |

Membuat migrasi:

```powershell
Set-Location schema
npm run migration:new -- part1-master-data
Set-Location ..
```

Contoh format (tabel `component_assessor_shares`, kolom dari ERD v1.8 Part 2; harus berjalan setelah `assessment_components` ada):

```js
'use strict';

/** @type {import('sequelize-cli').Migration} */
module.exports = {
  async up(queryInterface, Sequelize) {
    await queryInterface.sequelize.transaction(async (transaction) => {
      await queryInterface.createTable('component_assessor_shares', {
        id: { type: Sequelize.BIGINT, autoIncrement: true, primaryKey: true },
        assessment_component_id: {
          type: Sequelize.BIGINT,
          allowNull: false,
          references: { model: 'assessment_components', key: 'id' },
        },
        assessor_role: { type: Sequelize.STRING(30), allowNull: false },
        share: { type: Sequelize.DECIMAL(5, 2), allowNull: false },
      }, { transaction });
    });
  },

  async down(queryInterface) {
    await queryInterface.dropTable('component_assessor_shares');
  },
};
```

Contoh aturan BR-35 (satu periode aktif per prodi), di dalam migrasi `academic_periods`:

```js
const { addPartialUniqueIndex } = require('../lib/helpers');
// ...
await addPartialUniqueIndex(queryInterface, 'academic_periods',
  'academic_periods_one_active_per_program', ['study_program_id'], `status = 'active'`, { transaction });
```

Nilai `status` yang dipakai harus sama dengan ERD v1.8 (belum saya verifikasi, Spesifikasi Kontrak §9 no. 4).

### 10.5 Menjalankan

```powershell
Set-Location schema
npm run db:migrate            # ta_paperless
npm run db:migrate:test       # ta_paperless_test
npm run db:migrate:status
Set-Location ..
```

Jalankan **selalu ke dua database**. Jangan mengubah migrasi yang sudah dijalankan di lingkungan bersama; buat migrasi baru.

Setelah tabel `sessions`, `cache`, dan `jobs` ada, kembalikan `.env` Laravel: `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.

### 10.6 Seeder Laravel

Data awal (akun BAAF, Koordinator per prodi, prodi IF/SI/TE, akun demo semua aktor, `ContractSampleSeeder`) ditulis sebagai **Laravel seeder** di `database/seeders` dan dijalankan dengan `php artisan db:seed`. Id `ContractSampleSeeder` harus sama dengan `SampleData` Fake (Spesifikasi Kontrak §5.3).

✅ **Gerbang 10:**

```powershell
docker exec ta-paperless-pg psql -U ta -d ta_paperless_test -c "SELECT count(*) FROM pg_tables WHERE schemaname = 'public';"
# setelah semua migrasi: 55 (54 tabel ERD + sequelize_meta)
php artisan migrate                              # tetap ditolak
vendor\bin\pest
```

---

## Fase 11 — Dokumen, skrip, dan tata kelola di repo

### 11.1 `scripts/dev.ps1`

```powershell
$root = Split-Path $PSScriptRoot -Parent
docker compose -f "$root\docker-compose.yml" up -d
Set-Location $root
composer run dev
```

### 11.2 `README.md` (ganti isi bawaan Laravel)

Isi minimum, dalam bahasa Indonesia:

1. Ringkasan proyek dan pembagian Modul 1 (Kelompok 4) / Modul 2 (Kelompok 5).
2. Prasyarat (Fase 1).
3. Menjalankan pertama kali: `docker compose up -d` → `composer install` → `npm install` → salin `.env.example` ke `.env` dan `php artisan key:generate` → salin `schema\.env.example` ke `schema\.env` → `cd schema; npm install; npm run db:migrate; npm run db:migrate:test; cd ..` → `php artisan db:seed` → `.\scripts\dev.ps1`.
4. Membuat fitur: `.\scripts\new-feature.ps1 -Module Modul1 -Name NamaFitur`.
5. Membuat migrasi: `cd schema; npm run migration:new -- nama-migrasi`.
6. Menjalankan tes: `vendor\bin\pest`, `vendor\bin\pint --test`.
7. Aturan penting: `php artisan migrate` diblokir; fitur lain hanya lewat kontrak; Modul 2 hanya lewat `App\Contracts\Modul1`.
8. Tautan ke `docs\`.

### 11.3 `docs/`

| Berkas | Isi minimum |
|---|---|
| `docs/ARCHITECTURE.md` | Ringkasan bagian 0.1 dan 0.3 panduan ini, tabel 19 fitur + lapisan, aturan R1–R13, tautan ke `architect.md`, Keputusan Struktur Repo, dan Spesifikasi Kontrak |
| `docs/SCHEMA.md` | PostgreSQL 17; skema hanya lewat `schema/`; konvensi tipe (bagian 10.4); daftar partial unique index; `sequelize_meta`; urutan migrasi; perintah menjalankan ke dua database |
| `docs/adr/0001-modular-monolith-features-first.md` | Konteks, keputusan (26 dan 30 Nov), alternatif yang ditolak (monorepo SPA, MySQL), akibat |
| `docs/adr/0002-kontrak-publik.md` | Kelompok 5 menyerahkan penentuan nama, metode, dan daftar kontrak kepada Kelompok 4 (30 Nov 2026); v1.0.0; aturan dua golongan perubahan |
| `CHANGELOG-kontrak.md` (akar) | `## 1.0.0 — <tanggal tag>` beserta daftar 15 interface |

### 11.4 `.github/CODEOWNERS`

Ganti `NAMA-ORG` dengan nama organisasi GitHub setelah dibuat.

```
*                                      @NAMA-ORG/maintainers
/.github/                              @NAMA-ORG/maintainers
/app/Modules/Modul1/                   @NAMA-ORG/kelompok-4
/app/Modules/Modul2/                   @NAMA-ORG/kelompok-5
/app/Contracts/                        @NAMA-ORG/kelompok-4 @NAMA-ORG/kelompok-5
/app/Contracts/Modul1/                 @NAMA-ORG/kelompok-4
/app/Contracts/Modul2/                 @NAMA-ORG/kelompok-5
/app/Shared/                           @NAMA-ORG/kelompok-4 @NAMA-ORG/kelompok-5
/schema/                               @NAMA-ORG/kelompok-4 @NAMA-ORG/kelompok-5
/tests/Arch/                           @NAMA-ORG/kelompok-4 @NAMA-ORG/kelompok-5
/tests/Contracts/surface.lock.json     @NAMA-ORG/kelompok-4 @NAMA-ORG/kelompok-5
/CHANGELOG-kontrak.md                  @NAMA-ORG/kelompok-4
/docs/                                 @NAMA-ORG/kelompok-4 @NAMA-ORG/kelompok-5
```

Baris yang lebih bawah menang atas baris di atasnya, jadi `/app/Contracts/Modul1/` mengalahkan `/app/Contracts/`.

### 11.5 `.github/pull_request_template.md`

```markdown
## Ringkasan
<!-- Apa yang berubah dan mengapa. Sebut FR/BR terkait. -->

## Fitur dan tabel
- Fitur: `Modul1/Features/...`
- Tabel yang ditulis (harus milik fitur ini):

## Periksa
- [ ] Tidak ada impor dari `Features/<fitur lain>`; tidak ada relasi Eloquent lintas fitur
- [ ] Transaksi dipegang orkestrator; notifikasi setelah commit
- [ ] Policy memakai `GroupAccessGate`; uji lintas kelompok/prodi/peran ditulis
- [ ] Aturan "satu yang aktif" punya constraint database dan dipetakan ke 409/422
- [ ] Perbedaan antarprodi lewat konfigurasi, bukan percabangan kode
- [ ] Kontrak publik berubah? Golongan: tambahan (`contract:additive`) / merusak (`ack:k5`) / tidak ada
- [ ] Skema berubah? Migrasi baru di `schema/`, dijalankan ke dua database; tabel bersama → `ack:k5`
- [ ] `vendor/bin/pint --test` dan `vendor/bin/pest` lolos
```

### 11.6 `.github/workflows/ci.yml`

```yaml
name: CI

on:
  pull_request:
    branches: [develop, main]
  push:
    branches: [develop, main]

jobs:
  test:
    runs-on: ubuntu-latest

    services:
      postgres:
        image: postgres:17
        env:
          POSTGRES_USER: ta
          POSTGRES_PASSWORD: ta_secret
          POSTGRES_DB: ta_paperless_test
        ports: ["5432:5432"]
        options: >-
          --health-cmd "pg_isready -U ta -d ta_paperless_test"
          --health-interval 5s --health-timeout 5s --health-retries 20

    env:
      DB_CONNECTION: pgsql
      DB_HOST: 127.0.0.1
      DB_PORT: 5432
      DB_USERNAME: ta
      DB_PASSWORD: ta_secret
      DB_DATABASE: ta_paperless_test
      DB_DATABASE_TEST: ta_paperless_test

    steps:
      - uses: actions/checkout@v4

      - uses: actions/setup-node@v4
        with:
          node-version: 22

      - name: Migrasi skema (Sequelize) ke database tes
        working-directory: schema
        run: |
          npm ci
          npm run db:migrate:test

      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: pdo_pgsql, pgsql, mbstring, intl, zip
          coverage: none

      - name: Dependensi PHP
        run: composer install --no-interaction --prefer-dist --no-progress

      - name: Siapkan .env
        run: |
          cp .env.example .env
          php artisan key:generate

      - name: Aset (Vite)
        run: |
          npm ci
          npm run build

      - name: Gaya kode
        run: vendor/bin/pint --test

      - name: Folder migrasi Laravel harus kosong
        run: test -z "$(find database/migrations -name '*.php')"

      - name: Pest
        run: vendor/bin/pest
```

Samakan `php-version` dengan versi PHP di mesin tim dan server kampus.

✅ **Gerbang 11:** `README.md`, `docs\ARCHITECTURE.md`, `docs\SCHEMA.md`, dua ADR, `CHANGELOG-kontrak.md`, `CODEOWNERS`, template PR, dan `ci.yml` ada; `vendor\bin\pint --test` lolos.

---

## Fase 12 — Commit pertama dan GitHub

### 12.1 Commit

```powershell
git add -A
git status                                          # .env, .env.testing, schema\.env, vendor, node_modules TIDAK ikut
git ls-files | Select-String '(^|/)\.env(\.testing)?$'   # harus kosong
git commit -m "chore: inisialisasi monolith Laravel 13 features-first, kontrak Modul 1, dan schema Sequelize"
```

### 12.2 Organisasi, repo, dan branch

1. Buat organisasi GitHub (nama saran: `ta-paperless-fite`; cek ketersediaannya) dan team `kelompok-4`, `kelompok-5`, `maintainers` (Settings → Teams). Team harus ada sebelum CODEOWNERS berlaku. Ganti `NAMA-ORG` di `CODEOWNERS`, lalu commit.
2. Buat repo dan push:

```powershell
gh auth login
gh repo create NAMA-ORG/Sistem-Administrasi-Tugas-Akhir-FITE --private --source . --remote origin --push
git checkout -b develop
git push -u origin develop
gh repo edit --default-branch develop            # PR baru otomatis mengarah ke develop
```

Bila repo sudah ada lebih dulu (seperti repo tim saat ini), cukup pastikan default branch-nya `develop`: `gh repo view --json defaultBranchRef`. Default branch yang salah (mis. `chore/...`) membuat PR otomatis mengarah ke branch kerja.

3. Label:

```powershell
gh label create "ack:k4" --color 1D76DB --description "Perlu persetujuan Kelompok 4"
gh label create "ack:k5" --color D93F0B --description "Perlu persetujuan Kelompok 5 (kontrak merusak atau tabel bersama)"
gh label create "contract:additive" --color 0E8A16 --description "Perubahan kontrak publik golongan tambahan"
```

4. Proteksi branch (Settings → Branches atau Rulesets):
   - `main`: hanya lewat PR dari `develop`, CI wajib hijau.
   - `develop`: PR + 1 persetujuan + CI hijau + *Require review from Code Owners*.
   - Cabang kerja: `feat/m1-<fitur>-<ringkas>`, `fix/m1-...`, `chore/...`.

⚠ **Paket GitHub.** Di repo **private**, proteksi branch dan code owners wajib memerlukan paket yang mendukung (Team, atau GitHub Education/Team for Education). Di paket Free, pilihannya: repo public, ajukan paket pendidikan, atau andalkan konvensi + CI tanpa proteksi di sisi server. Cek sebelum langkah 4.

### 12.3 Tag kontrak

Setelah semua berkas `app\Contracts` terisi (tidak ada lagi `TODO: salin`), Fake dan `SampleData` dibuat, dan kunci permukaan diperbarui:

```powershell
git tag contracts-v1.0.0
git push origin contracts-v1.0.0
```

✅ **Gerbang 12:** push langsung ke `main`/`develop` ditolak (bila paket mendukung); PR percobaan ke `develop` menjalankan CI sampai hijau; label `ack:k4`, `ack:k5`, `contract:additive` tersedia.

---

## Daftar periksa akhir

| # | Cek | Bukti |
|---|---|---|
| 1 | Aplikasi hidup | `http://localhost:8000/up` → 200 |
| 2 | Database | `php artisan about` → pgsql; dua database `ta_paperless` dan `ta_paperless_test` ada |
| 3 | Migrasi Laravel terblokir | `php artisan migrate` ditolak |
| 4 | Tidak ada migrasi Laravel | `database\migrations` hanya `.gitkeep` |
| 5 | 19 fitur | 19 folder di `Features`, masing-masing dengan `bindings.php` dan folder tes |
| 6 | Kontrak | 15 interface + `AssessmentStatusProvider`; `surface.lock.json` sesuai |
| 7 | Batas modul teruji | `vendor\bin\pest --testsuite=Arch` lolos |
| 8 | Gaya kode | `vendor\bin\pint --test` lolos |
| 9 | Skema | migrasi Sequelize terpasang di dua database |
| 10 | Aset | `npm run build` sukses |
| 11 | Rahasia aman | `.env`, `.env.testing`, `schema\.env` tidak di Git |
| 12 | CI hijau | PR percobaan ke `develop` |

---

## Hal yang belum terverifikasi atau masih terbuka

| # | Hal | Status | Tindakan |
|---|---|---|---|
| 1 | Perintah dan kode Fase 7–12 | Belum dijalankan (Fase 1–6 ✅, 3 Des 2026) | Ikuti gerbang per fase; laporkan yang gagal |
| 2 | Versi PHP minimum Laravel 13 | ✅ 8.3 (`laravel/framework` 13.44.1 meminta `^8.3`); mesin tim memakai 8.4.27 | CI memakai 8.3; samakan dengan server kampus |
| 3 | Pemblokir lewat event `CommandStarting` | ✅ Terverifikasi (terminal dan `Artisan::call`) | — |
| 4 | Sintaks Pest Arch (`toUse` dengan larik, `arch()` dalam perulangan, `classes()->toBeReadonly()->ignoring()`) | Plugin Arch 4.0.2 terpasang; sintaks belum diuji | Gerbang 8 |
| 5 | Alias Sanctum `abilities` otomatis atau tidak di Laravel 13 | Didaftarkan manual di `bootstrap/app.php`, jadi aman | `php artisan route:list -v` setelah route API pertama ada |
| 6 | Pendaftaran komponen Livewire dari folder fitur | ✅ `Livewire::addNamespace` (Livewire 4.4.10), lihat 6.4 | — |
| 7 | SQL drawDB ERD v1.8 | Tidak bisa dijalankan apa adanya (tabel tiruan, FK komposit salah tulis) | Tulis migrasi Sequelize sendiri (10.4) |
| 8 | Nilai `academic_periods.status` dan daftar nilai CHECK lain | Belum dilihat | Ambil dari ERD v1.8 sebelum menulis migrasi |
| 9 | Paket GitHub organisasi (Q-13) dan nama organisasi | Terbuka | Cek sebelum Fase 12.2 langkah 4 |
| 10 | Persetujuan dosen PABWE atas monolith + `/api/v1` (Q-04) | Terbuka | Tidak memblokir inisialisasi |
| 11 | PostgreSQL 17 dan Docker di server kampus (Q-12) | Asumsi | Konfirmasi sebelum deploy |
| 12 | Letak `NullAssessmentStatusProvider` di `App\Shared\Fallbacks` | Rekomendasi panduan ini | Setujui di tim; catat di Keputusan Struktur Repo |
| 13 | Penyamaan nama variabel env `schema/` dengan Laravel | Perubahan dari v3 | Perbarui dokumen lain yang menyebut `DB_USER`/`DB_PASS` |
| 14 | Dokumen acuan (Spesifikasi Kontrak v1.0, Keputusan Struktur Repo, SRS, drawDB SQL Part 1–4) | **Belum ada di repo** | Salin ke `docs/ref/` (build plan S-0.2) sebelum Fase 7 dan 10 |
| 15 | Branch `feat/layout-modul1` dibuat di struktur lama `backend/` | Tidak bisa di-merge langsung | Porting ke struktur fitur di Fase 9 (build plan S-9.2) |

### Dokumen yang perlu ikut diperbarui

Berkas di tabel ini disimpan di folder pribadi `claude/`, bukan di repo.

| Dokumen | Perubahan |
|---|---|
| `claude/Panduan_Inisialisasi_Repo_Monolith_PostgreSQL_v3.md` | Tandai **digantikan v4** di baris pertama |
| `claude/Keputusan_Struktur_Repo_Modul1_30Nov.md` §7.1 | Hapus `Data/` di kontrak; tambah `app/Shared/{Providers,Fallbacks}`, `config/modul1.php`, `tests/{Contracts,Smoke}` |
| `claude/architect.md` §3.2 | Baris "Penyiapan repo, Docker, Sequelize, CI" menunjuk ke panduan v4 |
