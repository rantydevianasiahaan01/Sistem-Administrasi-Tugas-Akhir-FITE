# Build Plan — Sistem Administrasi TA Paperless FITE (Modul 1)

| Kolom | Isi |
|---|---|
| Versi | 0.3.5 (4 Desember 2026) |
| Status | **Draft**, perlu ditinjau PM dan Backend Kelompok 4 |
| Untuk | Kelompok 4 (pemilik Modul 1). Bagian integrasi juga relevan untuk Kelompok 5 |
| Dasar | Kondisi repo `main` pada commit `e4edab0` (PR #18 Fase 6, #21 Shared M00-12, #22 paket backend Sprint 4 Thimoty sudah digabung), `Panduan_Inisialisasi_Repo_v4_30Nov.md` (v4.1), `Rancangan_Route_API_Modul1_Modul2_v3.md`, `architect.md`, `ERD.md` (v1.8; migrasi sudah memakai v1.8.1), `project-overview.md`, `build-tracker.md`, `README_Thimoty_Sprint4.md` |
| Tujuan | (1) Mencatat apa yang **sudah** dikerjakan, (2) menyusun langkah **setup yang tersisa**, (3) menyusun urutan pembangunan **57 FR Modul 1** per sprint |

Status setiap butir: ✅ selesai dan terverifikasi · 🟡 sebagian · ⬜ belum · ⚠ masalah yang perlu diperbaiki.

---

## 1. Ringkasan

- **Setup:** Fase 1–7 dan 9 (S-9.2) **selesai di `main`** (Fase 7 lewat PR #28 dan #29). Fase 10 **selesai** di branch `feat/m1-fase10-database-seeder` (belum PR): skema terverifikasi di PostgreSQL 17, driver `database`, seeder baru. Belum ada: `tests/Pest.php` dan tes Arch/Contracts (Fase 8), CI, README, ADR.
- **Database:** skema `schema/` **terverifikasi di PostgreSQL 17** (Docker `ta-paperless-pg`, 3 Des 2026): 8 migrasi naik/turun/naik bersih, 54 tabel di `ta_paperless` dan `ta_paperless_test`, 24/24 uji constraint lolos. Driver session/cache/queue di `.env.example` kini `database` (S-10.5). Seeder baru (S-10.6) di branch `feat/m1-fase10-database-seeder` (belum PR).
- **Fitur:** kode tiga fitur Sprint 4 + satu bagian Registration sudah di `main`: UserManagement (M00-03), Configuration (M01-01, -02), Timeline (M01-03), dan verifikasi kelayakan Koordinator (T4-37, bagian dari M02). Tes fitur Modul 1 kini **terverifikasi** di PostgreSQL 17 (M14, 3 Des 2026: 41 tes lolos). Shared M00-12 sebagian sudah di-merge (PR #21). Auth (M00-01, -02, -10, -15) di `main` (PR #31). MasterData (M00-04) di `main` (PR #33). Grouping M03-02, -10 (pembentukan kelompok, penamaan, `GroupAccessGate` asli, binding `{group}`) di `main` (PR #34). Titles M03-03, -04 (usulan judul, klaim/tolak dosen, validasi Koordinator, penetapan dan publikasi pembimbing) di `main` (PR #36). Workspace M03-11 tahap a–b (ruang kelompok bertahap, fitur terbuka/terkunci, `GET /me/group`) di `main` (PR #39). Dashboard M00-14 (Beranda per peran dengan data asli, `GET /dashboard`) di `main` (PR #42). **Semua FR Must Sprint 4 kini punya kode** (sisa: uji CSRF manual M00-12). Sprint 5 dimulai: Files M00-05, M05-05 (`FileStorageService`/`FileAccessService` asli, signed URL, checksum, validasi MIME asli, nama `NIM_Tahap_Jenis_vN`) di `main` (PR #44). Notifications M00-07 (`NotificationService` asli dengan afterCommit + dedupe, `/notifications*`, lonceng polling 30 dtk, halaman `/notifikasi`) di `main` (PR #45). Announcements M00-08, -13 (draf → terbit, kategori per pembuat, target prodi, sematkan, Exp. Date, lampiran PDF, `AnnouncementService` asli, pengumuman di Beranda) di-commit dan di-push di `feat/m1-announcements` (PR belum dibuka); memuat migrasi baru `09-m00-pengumuman-draf`. Configuration M01-04 (dokumen wajib per tahap, batas Turnitin/GenAI) dan M04-10 (template form MoM/LA/SPM Sempro + unduh) di-commit dan di-push di `feat/m1-configuration-docs-templates` (PR belum dibuka). Registration M01-05, M02-01…04 (syarat kelayakan beralternatif, draf, unggah bukti, ajukan, ajukan ulang, riwayat, jendela pendaftaran timeline, halaman mahasiswa dan verifikasi) di-commit dan di-push di `feat/m1-registration` (PR belum dibuka). Grouping M03-12 (Anak bimbingan) + kontrak penguji asli (`ExaminerCandidateProvider`, `ExaminerAssignmentService`) + M03-13 (Anak penguji, Should, baca saja) selesai di `feat/m1-grouping-examiners` (cabang dari `feat/m1-registration`, belum di-commit/PR). Announcements (PR #46) dan Configuration S5 (PR #47) sudah di `main`.
- **Masalah yang memblokir kini:** gaya kode (`pint --test` gagal di 29 berkas, hampir semuanya dari PR #22), `docs/ref/` belum ada, dan keputusan Q-B1/Q-B2 yang kini terjawab lewat migrasi tetapi belum tercatat di `ERD.md`. M10 (konflik `UserFactory.php`) sudah beres.
- **Jalur kritis:** Auth (PR #31), MasterData (PR #33), Grouping M03-02/-10 (PR #34), Titles M03-03/-04 (PR #36), Workspace M03-11 a–b (PR #39), Dashboard M00-14 (PR #42), Files M00-05/M05-05 (PR #44), Notifications M00-07 (PR #45), Announcements M00-08/-13 (PR #46), dan Configuration M01-04/M04-10 (PR #47), dan Registration M01-05/M02-01…04 (`feat/m1-registration`, menunggu PR), dan Grouping M03-12 + kontrak penguji (`feat/m1-grouping-examiners`, belum PR) selesai → rapikan Pint (M13) → Sprint 5: Grading M01-06, Guidance (Workspace tahap c), WeeklyReports. Kontrak v1.0.0 (62 berkas) dan Fake sudah di `main`; sisa kunci permukaan (S-8.4) dan tag.

---

## 2. Kondisi saat ini (hasil analisis repo)

### 2.1 Progres per fase Panduan v4.1

Dicek pada 3 Desember 2026 terhadap `main` (`e4edab0`).

| Fase | Isi | Status | Bukti / catatan |
|---|---|---|---|
| 1 | Prasyarat | ✅ | PHP 8.4.27, Composer, Docker |
| 2 | Laravel 13 di akar repo | ✅ | Laravel 13.44.1; `database/migrations` hanya `.gitkeep` |
| 3 | PostgreSQL 17 (Docker) | ✅ | `docker-compose.yml`, `docker/postgres/init/01-create-test-db.sql`. Kontainer harus dinyalakan sebelum tes berbasis database |
| 4.1 | Paket | ✅ | fortify, livewire 4.4.10, spatie ^8.5, sanctum, pest 4.7.8 (plugin-arch 4.0.2 ikut terpasang) |
| 4.2 | Publish config | ✅ | `config/fortify.php`, `config/permission.php` |
| 4.3 | `.env`, `.env.example`, `.env.testing` | ✅ | pgsql, locale `id`, `MODUL1_CONTRACTS=auto` |
| 4.4 | `phpunit.xml` | ✅ | 4 testsuite (Arch, Contracts, Smoke, Features), pgsql `ta_paperless_test` |
| 4.5 | Fortify | ✅ | `username`, `home=/dashboard`. Login web memakai `Fortify::loginView` (`modul1-auth::login`) dan `Fortify::authenticateUsing` (`AccountAuthenticator`). Fitur `updatePasswords()` dan `App\Actions\Fortify` dihapus: ganti kata sandi lewat fitur Auth (`feat/m1-auth`, belum PR) |
| 4.6 | spatie + `User` | ✅ | `teams=false`. `User` memakai enum `AccountType` (`student`, `lecturer`, `coordinator`, `baaf`, `service`; ERD v1.8.1), username huruf kecil, `isBaaf()`/`isCoordinatorOf()`. `UserFactory.php` sudah bersih (M10 selesai di PR #22) |
| 4.7 | `bootstrap/app.php` | ✅ | Prefix `api/v1`, alias `abilities/role/permission`, `ForceHttps` global, render `ContractException` dan SQLSTATE 23505/23514/23503 (23503 → 409 ditambah PR #22) |
| 4.8 | Rate limiter | ✅ | `web`, `api`, `uploads`, `imports`, `verify`, `login` (PR #21) |
| 5 | `App\Shared` (pemblokir migrate, fallback) | ✅ | `SharedServiceProvider`, `NullAssessmentStatusProvider`, `Modul1ContractFallbackProvider`, `config/modul1.php`; Gerbang 5 lolos |
| 6 | 19 fitur + `Modul1ServiceProvider` | ✅ | PR #18. 19 folder + 19 `bindings.php`, `scripts/new-feature.ps1`, Livewire `addNamespace`, route bawaan dibersihkan, draf `docs/ARCHITECTURE.md`; Gerbang 6 lolos |
| 7 | Kontrak publik | ✅ | S-7.1, S-7.2, S-7.4 ✅ di `main` (PR #28): **62/62 berkas** sesuai Spesifikasi §3. S-7.3 ✅ di branch `feat/m1-fase7-fake-sampledata` (belum PR): `SampleData` + 14 Fake, peta `FAKES` terisi, 28 tes skenario §5.3 lolos. `NotificationService` kini punya Fake (implementasi asli belum) |
| 8 | Pest, Arch, kunci kontrak | 🟡 | `tests/Pest.php`, `tests/Arch`, `tests/Contracts` belum ada. Ada: `tests/Smoke/Shared/MiddlewareStackTest.php` (10 tes, lolos), 5 berkas tes fitur Modul 1 dari PR #22 (lolos di PostgreSQL 17, M14), `tests/Smoke/Contracts` (S-7.3), `tests/Features/Modul1/Seeders` (S-10.6), dan tes Modul 2 (17 lolos). Semua tes memasang `uses(TestCase::class)` per berkas (lihat M12) |
| 9 | UI Vite | 🟡 | `vite.config.js`, Tailwind 4 ada. S-9.2 (porting layout) selesai di branch `feat/m1-fase9-porting-layout` (belum di-commit/PR): Flux 2.13 terpasang, layout + komponen + Beranda contoh di struktur baru. S-9.1/S-9.3 masih di `chore/fase9-ui-dasar` |
| 10 | `schema/` Sequelize + seeder | ✅ | S-10.1 s.d. S-10.3 di `main` (PR #22). S-10.4 terverifikasi di PostgreSQL 17 (M14, M15). S-10.5 dan S-10.6 di branch `feat/m1-fase10-database-seeder` (belum PR): driver `database`, `RoleSeeder`, `StudyProgramSeeder`, `ContractSampleSeeder` (id = `SampleData`), `DemoUserSeeder`. Gerbang 10 lolos |
| 11 | Dokumen, skrip, tata kelola | 🟡 | Ada: draf `docs/ARCHITECTURE.md`, folder `docs/adr/`, `.github/workflows/` (kosong), `README_Thimoty_Sprint4.md` (catatan serah-terima di akar repo; sebaiknya dipindah ke `docs/`). Belum: README proyek, `SCHEMA.md`, ADR, `dev.ps1`, CODEOWNERS, template PR, CI |
| 12 | GitHub, branch, label, tag | 🟡 | Remote dan `develop` ada; default branch masih `chore/setup-modular-monolith` (M8); label, proteksi, tag kontrak belum |

**Sudah masuk `main` sejak v0.2:**

| PR | Isi |
|---|---|
| #21 | Shared M00-12 sebagian: `ForceHttps` + HSTS (nonaktif), `config/cors.php`, limiter `web`, stack `WEB/API_GUEST/API`, 10 tes Smoke |
| #22 | Paket Thimoty: T4-12 skema (`schema/`), T4-31 kelola akun, T4-32 impor pengguna, T4-34 konfigurasi, T4-35 timeline, T4-37 verifikasi kelayakan; 22 kontrak publik/internal baru; enum `AccountType`; `App\Shared\Spreadsheet`; 5 berkas tes fitur |

**Branch yang belum di-merge:**

| Branch | Isi | Status |
|---|---|---|
| `origin/feat/profil-modul1` | Layout, sidebar per peran, komponen UI, Beranda, profil saya, ubah dan ganti kata sandi sementara, halaman login FITE (T4-25, T4-28, T4-38). Memuat `feat/layout-modul1` | Layout (commit `2750b27`) diporting di S-9.2; login, profil, ganti kata sandi (commit `439ca4a`) diporting ke `Features/Auth` di `feat/m1-auth`. Branch ini bisa ditutup setelah PR Auth masuk |
| `feat/m1-fase9-porting-layout` (lokal) | S-9.2: porting layout, komponen UI, Beranda contoh, `DemoPeranSeeder`; `livewire/flux` | Belum di-commit/PR |
| `origin/chore/fase9-ui-dasar` | `package-lock.json` (S-9.1) dan helper tanggal WIB (S-9.3) | Belum ada PR |
| `origin/feat/layout-modul1` | Layout lama | Tercakup `feat/profil-modul1`; tutup bila sudah diporting |
| `origin/chore/fase6-features` | Percobaan Fase 6 lama | Usang (diganti PR #18); aman dihapus |

### 2.2 Masalah yang ditemukan

| # | Masalah | Status | Dampak | Perbaikan (tugas) |
|---|---|---|---|---|
| M1 | `DatabaseSeeder` masih mengisi `email` (kolom yang tidak ada di ERD v1.8) | ✅ Diperbaiki (S-10.6, `feat/m1-fase10-database-seeder`) | — | S-10.6 |
| M2 | `composer.json` skrip `setup` dan `post-create-project-cmd` menjalankan `php artisan migrate` | ✅ Diperbaiki (Fase 5) | — | S-5.3 |
| M3 | `routes/api.php` berisi `GET /user`; `routes/web.php` menampilkan `welcome` | ✅ Diperbaiki (PR #18) | — | S-6.5 |
| M4 | Branch `origin/feat/layout-modul1` dibuat di struktur lama `backend/` dan memakai `routes/modul1.php` | ✅ Diporting (S-9.2, belum PR). Tutup branch lama setelah PR masuk | — | S-9.2 |
| M5 | Perubahan `User.php`, `UserFactory.php`, `docs/ERD.md` belum di-commit | ✅ Sudah di-commit, tetapi lihat M10 | — | S-0.1 |
| M6 | Nilai `users.account_type` | ✅ Terjawab di migrasi: `student`, `lecturer`, `coordinator`, `baaf`, `service` (enum `AccountType`). Perlu dicatat di `ERD.md` (masih v1.8) | — | Q-B1 (bagian 8) |
| M7 | Dokumen acuan tidak ada di repo | 🟡 Sebagian (S-0.2): `docs/ref/` berisi Spesifikasi Kontrak Publik v1.0 dan Perubahan ERD v1.8. Belum: Keputusan Struktur Repo, SRS Rev30Nov (.docx), SQL drawDB (tidak lagi dibutuhkan, skema sudah ada) | Fase 7 kini bisa dikerjakan seluruhnya dari repo | S-0.2 |
| M8 ⚠ | Default branch remote adalah `chore/setup-modular-monolith`, bukan `main`/`develop` | Terbuka | PR otomatis mengarah ke branch yang salah | S-12.2 |
| M9 | Pest Arch: tidak ada `pestphp/pest-plugin-arch` di `composer.json` | ✅ Terjawab: plugin-arch 4.0.2 ikut Pest 4.7.8 | — | S-8.6 |
| M10 | `UserFactory.php` berisi penanda konflik merge | ✅ Diperbaiki di PR #22 (memakai `account_type` dan state `lecturer()`, `coordinator()`, `baaf()`) | — | — |
| M11 | `bootstrap/app.php` memakai nama kelas lengkap di blok alias | ✅ Diperbaiki di PR #21 | — | — |
| M12 ⚠ | Semua tes memasang `uses(TestCase::class)` per berkas (Modul 2, 5 tes Modul 1, `MiddlewareStackTest`); tes fitur Modul 1 juga memasang `DatabaseTransactions` sendiri | Terbuka | `tests/Pest.php` (S-8.1) yang memasang hal yang sama untuk folder itu dapat bentrok atau tumpang tindih | Saat S-8.1, putuskan satu pola bersama Kelompok 5 (hapus `uses()` per berkas atau kecualikan foldernya) |
| M13 ⚠ | `pint --test` gagal di 29 berkas (kontrak baru, fitur Configuration/Timeline/UserManagement/Registration, `App\Shared\Spreadsheet`, `UserFactory`, 6 berkas tes; fixer `ordered_imports`, `new_with_parentheses`, dll.) | **Baru, terbuka** | CI (S-11.4) tidak bisa hijau; DoD butir 7 tidak terpenuhi | Jalankan `vendor/bin/pint` lalu commit; PJ Thimoty (kode PR #22) |
| M14 | Tes fitur Modul 1 dari PR #22 belum pernah dijalankan | ✅ Selesai 3 Des 2026: 40 tes + 1 tes `slow` (impor 500 baris, 42,7 dtk < 60 dtk) lolos di PostgreSQL 17; DB tes bersih setelahnya | — | — |
| M15 | Skema diuji di PostgreSQL 16, repo memakai 17 | ✅ Selesai: 8 migrasi + 24 uji constraint lolos di PostgreSQL 17.12 | — | — |
| M16 | `ERD.md` masih v1.8, migrasi memakai v1.8.1 dengan constraint tambahan: `users_username_lowercase_check`, alasan wajib di `ta_registrations` (needs_fix/ineligible), catatan wajib di `similarity_checks`, komentar wajib di `document_reviews`, CHECK ≥ 0/≥ 1 untuk version/order/week | **Baru, terbuka** | Dokumen dan skema berbeda | Rachel memperbarui `ERD.md` ke v1.8.1 |
| M17 | Route API v3 berbeda dari implementasi: pemegang akun Koordinator memakai `lecturer_id` + `started_at` (ERD), bukan `holder_name`; `PUT /admin/users/{user}/role` hanya menyinkronkan peran spatie karena `account_type` tidak dapat diubah (ERD [D1]) | **Baru, terbuka** | Dokumen route menyesatkan Kelompok 5/Frontend | Rachel memperbarui Route API (versi 3.1) |
| M18 | Alur kerja tidak sesuai urutan rencana: UserManagement, Configuration, Timeline selesai sebelum Auth (M00-01) dan MasterData CRUD; tes memakai `Sanctum::actingAs`. `Seed::bindRealReaders()` di tes mengikat implementasi asli secara manual | 🟡 Auth sudah ada (`feat/m1-auth`): Route API kini bisa dipakai nyata lewat login/token. Pola `Sanctum::actingAs` di tes lama boleh tetap | — | — |
| M19 | Impor pengguna: `QUEUE_CONNECTION=sync` di `.env.example`, padahal Route API menjanjikan 202 + antrean | 🟡 Driver `database` dipasang (S-10.5); worker `queue:work` dan perilaku 202 belum | Impor besar masih sinkron sampai worker dijalankan | Worker `queue:work` (butir terbuka §8) |
| M20 | Impor pengguna memakai bcrypt 10 putaran (akun manual ≥ 12) agar 500 baris < 60 dtk | Keputusan, perlu disetujui | NFR-25 membolehkan ≥ 10 | Tim menyetujui; catat di ADR |
| M21 | Seeder yang mengisi `id` eksplisit harus memanggil `setval(pg_get_serial_sequence(...))` (kolom identity tidak ikut maju) | ✅ Diterapkan: trait `Database\Seeders\Concerns\ResetsIdentitySequences`, dipakai `StudyProgramSeeder` dan `ContractSampleSeeder`; diuji | — | S-10.6 |

---

## 3. Tahap A — Menyelesaikan setup (sebelum Sprint 4)

Urutan mengikuti Panduan v4. Kode lengkap tiap langkah ada di panduan itu; tabel ini hanya daftar kerja dan kriteria selesai.

### A0. Persiapan

| ID | Tugas | Selesai bila |
|---|---|---|
| S-0.1 | Commit perubahan `User.php`, `UserFactory.php`, `docs/ERD.md` di branch `chore/...` | `git status` bersih |
| S-0.2 | Salin dokumen acuan ke `docs/` (atau `docs/ref/`): Spesifikasi Kontrak v1.0, Keputusan Struktur Repo, SRS Rev30Nov, drawDB SQL Part 1–4, Perubahan ERD v1.8 | Semua dokumen yang dirujuk panduan bisa dibuka dari repo |

### A1. Fase 5 — `App\Shared`

| ID | Tugas | Berkas |
|---|---|---|
| S-5.1 | Pemblokir `migrate*`, `db:wipe`, `schema:dump` | `app/Shared/Providers/SharedServiceProvider.php` |
| S-5.2 | `config/modul1.php` (`contracts` = auto/fake) | `config/modul1.php` |
| S-5.3 | Hapus `php artisan migrate` dari skrip `setup` dan `post-create-project-cmd` di `composer.json` (M2); ganti dengan petunjuk menjalankan `schema/` | `composer.json` |
| S-5.4 | `NullAssessmentStatusProvider` | `app/Shared/Fallbacks/` |
| S-5.5 | `Modul1ContractFallbackProvider` (peta kontrak → Fake, plus `AssessmentStatusProvider`) | `app/Shared/Providers/` |
| S-5.6 | Daftarkan provider dengan urutan: App, Fortify, Shared, Modul1, (Modul2), Fallback | `bootstrap/providers.php` |

✅ **Gerbang 5:** `php artisan migrate` dan `migrate:fresh` ditolak dengan pesan "diblokir".

### A2. Fase 6 — Kerangka 19 fitur

| ID | Tugas |
|---|---|
| S-6.1 | Buat folder dasar: `app/Modules/Modul1/{Features,Contracts}`, `app/Modules/Modul2/Features`, `tests/{Arch,Contracts,Smoke,Features}`, `scripts/`, `docs/adr/`, `.github/workflows/` |
| S-6.2 | `scripts/new-feature.ps1` |
| S-6.3 | Jalankan skrip untuk 19 fitur (urut lapis L0 → L5) |
| S-6.4 | `app/Modules/Modul1/Modul1ServiceProvider.php` (bindings, tag `modul1.file_access`, view `modul1-<slug>`, route `m1.` / `api.v1.m1.`) |
| S-6.5 | Bersihkan `routes/api.php` (hapus `GET /user`) dan `routes/web.php` (arahkan `/` ke `/dashboard` atau `/login`) (M3) |
| S-6.6 | Cek cara Livewire 4 mendaftarkan komponen dari `Features/<Fitur>/Livewire` dan catat polanya di `docs/ARCHITECTURE.md` |

✅ **Gerbang 6:** 19 folder fitur, 19 `bindings.php`, `php artisan route:list` tanpa error.

### A3. Fase 7 — Kontrak publik v1.0.0

| ID | Tugas | Catatan |
|---|---|---|
| S-7.1 | Jalankan skrip kerangka 62 berkas | ✅ Branch `feat/m1-fase7-kontrak-publik` (belum di-commit/PR). 62 berkas + `Fakes/.gitkeep`. Berkas langsung diisi (tidak lewat tahap `TODO: salin`) |
| S-7.2 | Isi semua berkas dari Spesifikasi Kontrak v1.0 §3 (12 domain + `Modul2\Assessment`) | ✅ 62/62 terisi (35 baru, 1 ditimpa). `AssessmentStatusProvider` sudah sama dengan §3.13 (+ `AssessmentPhase`, `StageAssessmentStatus`). 26 berkas lama tidak diubah; selisihnya dengan §3 hanya tambahan yang kompatibel di `Common` (lihat tracker) |
| S-7.3 | Tulis Fake per interface + `SampleData` (kelompok id 1–4, `TAIF-1`…`TAIF-4`) | ✅ Branch `feat/m1-fase7-fake-sampledata` (belum PR). `app/Contracts/Modul1/Fakes/`: `SampleData` + 14 Fake (termasuk `PeriodReader`, `ConfigurationReader`, `TimelineWindowService` untuk mode `fake`). Peta `FAKES` di `Modul1ContractFallbackProvider` terisi. Tes `tests/Smoke/Contracts/FakeSampleScenarioTest.php` (28 lolos). Id `SampleData` menjadi acuan `ContractSampleSeeder` (S-10.6) |
| S-7.4 | Pastikan tidak ada lagi `TODO: salin` | ✅ Diperiksa setelah 62 berkas lengkap: tidak ada `TODO` di `app/Contracts` |

✅ **Gerbang 7:** 62 berkas, `php artisan about` tanpa error.

### A4. Fase 8 — Tes dasar

| ID | Tugas |
|---|---|
| S-8.1 | `tests/Pest.php` (`DatabaseTransactions` untuk `Features`, tanpa `RefreshDatabase`) |
| S-8.2 | `tests/Arch/ModuleBoundariesTest.php` (R1, R4, R11) |
| S-8.3 | `tests/Arch/ContractRulesTest.php` (tanpa Eloquent, DTO readonly, Fake bebas modul) |
| S-8.4 | `tests/Contracts/ContractSurfaceTest.php` + `surface.lock.json` |
| S-8.5 | `tests/Smoke/PlatformTest.php` (`/up`, folder migrasi kosong, migrate diblokir) |
| S-8.6 | Pastikan `arch()` tersedia di Pest 4 tanpa plugin tambahan (M9) |
| S-8.7 | Tes kontrak bersama untuk Fake (dipakai ulang oleh implementasi asli nanti) |

✅ **Gerbang 8:** `vendor\bin\pest` (Arch, Contracts, Smoke) dan `vendor\bin\pint --test` lolos.

### A5. Fase 9 — UI dasar

| ID | Tugas |
|---|---|
| S-9.1 | `npm install`, `npm run build` | 🟡 `package-lock.json` ada di branch `chore/fase9-ui-dasar` (belum ada PR) |
| S-9.2 | Pindahkan isi `origin/feat/layout-modul1` ke struktur baru (M4): komponen bersama → `resources/views/components/{ui,modul1}`; layout → `resources/views/layouts`; Beranda → `Features/Dashboard/Views`; route `routes/modul1.php` → `Features/Dashboard/routes/web.php`; `DemoPeranSeeder` → digabung ke seeder Fase 10. Tutup branch lama setelah PR baru masuk | ✅ Dikerjakan di `feat/m1-fase9-porting-layout` (belum PR). Lihat `build-tracker.md` |
| S-9.3 | Helper tampilan tanggal WIB ("14 November 2026") di `App\Shared` | 🟡 Ada di branch `chore/fase9-ui-dasar` (belum ada PR) |

✅ **Gerbang 9:** `composer run dev` menampilkan halaman di `http://localhost:8000`.

### A6. Fase 10 — Skema database (`schema/`)

| ID | Tugas |
|---|---|
| S-10.1 | Inisialisasi proyek Node: `package.json`, `sequelize`, `pg`, `sequelize-cli`, skrip `db:migrate[:test|:status|:undo]` | ✅ PR #22 |
| S-10.2 | `.sequelizerc`, `config/config.js`, `.env.example` (nama variabel sama dengan Laravel) | ✅ PR #22 |
| S-10.3 | `lib/helpers.js` (`addPartialUniqueIndex`, `addCompositeForeignKey`, `addCheckIn`) | ✅ PR #22 |
| S-10.4 | Tulis migrasi per kelompok tabel (urutan di bawah). SQL drawDB **hanya acuan kolom**, jangan dijalankan | ✅ Terverifikasi di PostgreSQL 17.12: 8 migrasi naik, `undo:all` bersih (0 tabel), naik lagi (54 tabel); `schema/tests/constraints.sql` 24/24 PASS. Review ERD oleh Rachel belum tercatat (M16) |
| S-10.5 | Jalankan ke `ta_paperless` dan `ta_paperless_test`; ganti driver session/cache/queue ke `database` | ✅ Kedua DB 54 tabel + `sequelize_meta`. `.env.example` (dan `.env` lokal): `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` = `database`; diuji tulis cache dan antre job. `phpunit.xml` tetap `array`/`array`/`sync` untuk isolasi tes. Perlu `schema/.env` (salin dari `schema/.env.example`) |
| S-10.6 | Tulis ulang seeder Laravel (M1): `StudyProgramSeeder` (S1IF, S1SI, S1TE), `RoleSeeder` (mahasiswa, dosen, koordinator, baaf), `DemoUserSeeder` (BAAF, 1 Koordinator per prodi, akun demo semua aktor), `ContractSampleSeeder` (id sama dengan `SampleData`) | ✅ Branch `feat/m1-fase10-database-seeder` (belum PR). `DatabaseSeeder` memanggil keempatnya; `DemoPeranSeeder` (S-9.2) digabung ke `DemoUserSeeder`. Tes `tests/Features/Modul1/Seeders/ContractSampleSeederTest.php` (7 lolos) termasuk perbandingan asli vs Fake untuk `PeriodReader`, `ConfigurationReader`, `TimelineWindowService` |

**Realisasi migrasi di `main`** (8 berkas di `schema/migrations/`, dikelompokkan per modul, bukan seperti urutan 01–13 di bawah):

| Berkas | Isi |
|---|---|
| `...01-m00-platform-akun-master` | study_programs, rooms, academic_periods (`status`: `draft`/`active`/`inactive`, satu aktif per prodi), users (`account_type` CHECK), coordinator_account_holders, tabel spatie, personal_access_tokens, notifications |
| `...02-m00-infrastruktur-laravel` | sessions, cache, cache_locks, jobs, job_batches, failed_jobs |
| `...03-m01-konfigurasi` | program_configurations, stages, stage_approval_steps, required_documents, timeline_activities, eligibility_requirements, assessment_components, component_assessor_shares, grade_scales, result_classifications |
| `...04-m02-m03-pendaftaran-kelompok` | ta_registrations (`status`: `draft`/`pending`/`eligible`/`needs_fix`/`ineligible`), ta_groups |
| `...05-m00-file-pengumuman-impor` | files, form_templates, user_imports, announcements, announcement_attachments, announcement_study_program |
| `...06-m02-m03-detail` | registration_requirement_items, group_members, title_proposals, group_lecturers, topics, title_change_requests, group_change_requests |
| `...07-m04-bimbingan` | guidance_schedules, minutes_of_meetings, mom_attendances, action_items, weekly_activity_reports, la_feedbacks, guidance_forms, google_calendar_tokens |
| `...08-m05-dokumen` | document_submissions, document_reviews, similarity_checks (dua FK komposit) |
| `20261204000009-m00-pengumuman-draf` (baru, `feat/m1-announcements`) | `announcements.published_at` boleh NULL (NULL = draf) + indeks parsial daftar terbit. Sudah dijalankan di `ta_paperless` dan `ta_paperless_test`; naik/turun/naik bersih. Anggota tim lain perlu `npm run db:migrate` dan `db:migrate:test` |

Dengan realisasi ini, **semua tabel Modul 1 sudah ada di skema** dan terverifikasi (M14, M15 selesai), jadi tidak ada lagi fitur yang terblokir oleh migrasi. Q-B1 dan Q-B2 (nilai `account_type`, `academic_periods.status`) sudah terjawab oleh migrasi.

**Urutan migrasi yang disarankan semula** (tetap sebagai acuan dependensi FK; realisasinya di atas):

| No | Migrasi | Tabel | Catatan |
|---|---|---|---|
| 01 | `infra-laravel` | sessions, cache, cache_locks, jobs, job_batches, failed_jobs | Struktur standar Laravel |
| 02 | `master-data` | study_programs, academic_periods, rooms | `UNIQUE (id, study_program_id)` di academic_periods; partial unique "satu periode aktif per prodi" |
| 03 | `users-auth` | users, roles, permissions, model_has_roles, model_has_permissions, role_has_permissions, personal_access_tokens, coordinator_account_holders | Tanpa `team_id`/`active_team_id`; `UNIQUE (id, account_type, study_program_id)` di users; CHECK `account_type` |
| 04 | `config-stages` | program_configurations, stages, stage_approval_steps, timeline_activities | FK komposit ke academic_periods |
| 05 | `groups` | ta_groups, group_members | FK komposit; "satu kelompok aktif per mahasiswa" |
| 06 | `files` | files | FK ke ta_groups dan stages (sudah ada di 04–05) |
| 07 | `config-docs-grading` | required_documents, form_templates, eligibility_requirements, assessment_components, component_assessor_shares, grade_scales, result_classifications | "satu template aktif per jenis" |
| 08 | `registration` | ta_registrations, registration_requirement_items | Lalu tambah FK `group_members.ta_registration_id` |
| 09 | `titles-lecturers` | title_proposals, topics, title_change_requests, group_lecturers, group_change_requests | Indeks unik BR-33 `(ta_group_id, role)` dan `(ta_group_id, lecturer_id) WHERE is_active` |
| 10 | `guidance` | guidance_schedules, minutes_of_meetings, mom_attendances, action_items, guidance_forms, google_calendar_tokens | UNIQUE `guidance_schedule_id`, UNIQUE `user_id` token |
| 11 | `weekly-reports` | weekly_activity_reports, la_feedbacks | "satu LA per kelompok per minggu" |
| 12 | `documents` | document_submissions, document_reviews, similarity_checks | FK komposit ke users dan ta_groups; CHECK `validator_account_type` |
| 13 | `info-admin` | announcements, announcement_attachments, announcement_study_program, notifications, user_imports | `notifications.id` uuid |

Bila ada FK melingkar, buat tabel tanpa FK itu dulu, lalu tambah FK di migrasi berikutnya. Daftar nilai CHECK dan partial index wajib diambil dari ERD v1.8 / SRS NFR-19, bukan ditebak.

✅ **Gerbang 10:** 55 tabel di `ta_paperless_test` (54 ERD + `sequelize_meta`), `php artisan db:seed` sukses, `vendor\bin\pest` lolos. **Lolos 3 Des 2026** (103 tes non-`slow` + 1 tes `slow`).

### A7. Fase 11–12 — Dokumen, CI, GitHub

| ID | Tugas |
|---|---|
| S-11.1 | `scripts/dev.ps1` |
| S-11.2 | Ganti `README.md` (bahasa Indonesia, langkah menjalankan pertama kali) |
| S-11.3 | `docs/ARCHITECTURE.md`, `docs/SCHEMA.md`, `docs/adr/0001-modular-monolith-features-first.md`, `docs/adr/0002-kontrak-publik.md`, `CHANGELOG-kontrak.md` |
| S-11.4 | `.github/CODEOWNERS`, `.github/pull_request_template.md`, `.github/workflows/ci.yml` |
| S-12.1 | Label `ack:k4`, `ack:k5`, `contract:additive` |
| S-12.2 | Jadikan `develop` default branch (M8); proteksi `main` dan `develop` (cek paket GitHub, Q-13) |
| S-12.3 | Tag `contracts-v1.0.0` setelah S-7.2 s.d. S-7.4 dan kunci permukaan diperbarui; kabari Kelompok 5 |

✅ **Gerbang 11–12:** PR percobaan ke `develop` menjalankan CI sampai hijau.

---

## 4. Tahap B — Pembangunan fitur Modul 1

### 4.1 Peta fitur, tabel, dan sprint

| Lapis | Fitur | FR Must (sprint) | FR Should | Kontrak publik yang disediakan |
|---|---|---|---|---|
| L0 | Auth | M00-01, -02, -10, -15 (S4) | — | — |
| L0 | MasterData | M00-04 (S4) | — | `PeriodReader`, `RoomReader` |
| L0 | Files | M00-05 (S5), M05-05 (S5) | M05-06 | `FileStorageService`, `FileAccessService`, `FileAccessResolver` |
| L0 | Notifications | M00-07 (S5) | — | `NotificationService` |
| L1 | UserManagement | M00-03 (S4) | — | — |
| L1 | Announcements | M00-08, -13 (S5) | — | `AnnouncementService` |
| L1 | Timeline | M01-03 (S4) | — | `TimelineWindowService` |
| L1 | Grading | M01-06 (S5), M01-07 (S6) | — | (lewat `ConfigurationReader`) |
| L2 | Configuration | M01-01, -02 (S4), M01-04 (S5), M04-10 (S5) | M01-08 | `ConfigurationReader` |
| L2 | Registration | M01-05, M02-01…04 (S5) | — | — |
| L3 | Grouping | M03-02, -10 (S4), M03-04 bagian publikasi (S4), M03-12 (S5), M03-07 (S6) | M03-06, -09, -13 | `GroupAccessGate`, `ExaminerCandidateProvider`, `ExaminerAssignmentService` |
| L4 | Titles | M03-03, -04 (S4) | M03-01, -08 | — |
| L4 | Guidance | M04-01, -02, -03 (S5), M04-05, -07 (S6) | M04-04, -11 | — |
| L4 | WeeklyReports | M04-12, -13 (S5), M04-06, -14 (S6) | M04-15 | — |
| L4 | Documents | M05-01, -03, -04 (S6) | — | `DocumentReader` |
| L5 | Readiness | M05-08 (S6) | — | `ReadinessService` |
| L5 | Monitoring | M04-08 (S6) | M04-15 | `ProgressReader` |
| L5 | Workspace | M03-11 (S4 tahap a–b, S5 tahap c) | — | — |
| L5 | Dashboard | M00-14 (S4) | — | — |
| — | Shared | M00-11 (S6), M00-12 (S4) | — | — |

Total: 47 Must (S4 = 16, S5 = 19, S6 = 12) dan 10 Should.

### 4.2 Sprint 4 — Fondasi, konfigurasi, kelompok, pembimbing (16 FR)

**Target:** pengguna bisa login, BAAF mengelola akun, Koordinator mengisi periode/tahap/timeline, membentuk kelompok, kelompok mengajukan judul, dosen mengambil, Koordinator menetapkan dan memublikasikan pembimbing.

| Urutan | Fitur | FR | Pekerjaan utama | Bergantung pada |
|---|---|---|---|---|
| 1 | Shared | M00-12 | Stack middleware sesuai Route API §3.3 dan §18.1; `ForceHttps` disiapkan (aktif di S6) | Tahap A |
| 2 | Auth | M00-01, -02, -10, -15 | Login sesi (Fortify view), `POST /auth/login`, `/auth/tokens` (ability `modul1:*`/`modul2:*`), logout, `GET /me` (+`menus[]`), `PUT /me/password`, paksa ganti password bila `must_change_password` | — |
| 3 | MasterData | M00-04 | CRUD periode (aktivasi 409), ruangan; implementasi `PeriodReader`, `RoomReader` | Auth |
| 4 | UserManagement | M00-03 | CRUD akun, satu peran, akun Koordinator per prodi (409/422), reset password (tampil sekali, 410), impor Excel (202 + ringkasan), `coordinator-holders` | Auth, Files (untuk kredensial impor; boleh sementara tanpa file) |
| 5 | Timeline | M01-03 | Kegiatan per minggu, jendela Normal/Tambahan, impor .xlsx/.csv, `TimelineWindowService` | MasterData |
| 6 | Configuration | M01-01, -02 | Profil prodi (JSON), tahap + rantai approval, `ConfigurationReader` (bagian stages/snapshot) | MasterData, Timeline |
| 7 | Grouping | M03-02, -10 | Buat kelompok (nama `TAIF-n`), anggota dari `EligibilityStatusReader` **sementara berbasis seeder**, `config_snapshot`, binding `{group}`, `GroupAccessGate` | Configuration |
| 8 | Titles | M03-03, -04 | Usulan judul (satu aktif), klaim dosen (`FOR UPDATE`), tolak, validasi Koordinator → `SupervisorAssignmentService` (kontrak internal Grouping), publikasi | Grouping |
| 9 | Workspace | M03-11 (tahap a–b) | `GET /groups/{group}/workspace` + fitur terbuka/terkunci | Grouping, Titles |
| 10 | Dashboard | M00-14 | Beranda per peran (porting dari S-9.2), pengumuman menyusul S5, kartu Modul 2 via `NullAssessmentStatusProvider` | Auth, Grouping |

**Kontrak publik yang harus berganti dari Fake ke asli di S4:** `PeriodReader`, `RoomReader`, `TimelineWindowService`, `ConfigurationReader` (sebagian), `GroupAccessGate`.

**Realisasi Sprint 4 per 3 Desember 2026** (kode di `main`; tes fitur sudah dijalankan di PostgreSQL 17, M14 selesai):

| Urutan | Fitur | Status | Yang sudah ada / yang kurang |
|---|---|---|---|
| 1 | Shared M00-12 | 🟡 | PR #21: HTTPS/HSTS nonaktif, CORS, limiter `web`, stack route. `feat/m1-auth`: cek akun aktif (`EnsureAccountIsActive`, §18.1 langkah 2) dan paksa ganti kata sandi di stack `WEB`/`API`; `role:*` diuji (Dosen → 403 di route `role:baaf`). Sisa: uji CSRF 419 manual (Pest melewati CSRF) |
| 2 | Auth M00-01, -02, -10, -15 | ✅ PR #31 | `feat/m1-auth`: login web Fortify (halaman FITE), `POST /auth/login` (sesi SPA), `POST /auth/tokens` (`modul1:*`/`modul2:*`), `DELETE /auth/tokens/current`, `POST /auth/logout`, `GET /me` (+ `menus[]`, kelompok MHS), `PUT /me/password`, `/profil`, `/profil/kata-sandi`, paksa ganti kata sandi sementara, akun nonaktif ditolak, limiter `login` 5/menit. 33 tes lolos |
| 3 | MasterData M00-04 | ✅ kode + tes, belum PR | `feat/m1-master-data`: `GET /study-programs`, CRUD `/academic-periods` (+ `activate` 409 bila sudah ada periode aktif, `deactivate`, hapus 409 bila dipakai/aktif), CRUD `/rooms` (+ `PATCH status`), `DatabaseRoomReader` (kontrak `RoomReader`), halaman Livewire `/master/periode` dan `/master/ruangan`. 22 tes lolos |
| 4 | UserManagement M00-03 | 🟡 kode ada, tes lolos | 13 endpoint `/admin/*` (CRUD akun, status, peran, reset password, `coordinator-holders`, impor Excel + template + unduh kredensial sekali), `UserManagementPolicy`, `ProcessUserImport`, `App\Shared\Spreadsheet`. Menyimpang dari Route API: M17, M19, M20 |
| 5 | Timeline M01-03 | 🟡 kode ada, tes lolos | `/timeline`, `/timelines`, CRUD kegiatan, impor .xlsx/.csv + template, `WindowService` (binding `TimelineWindowService`), `WeekCalendar`. Timeline bukan bagian snapshot |
| 6 | Configuration M01-01, -02 | 🟡 kode ada, tes lolos | `GET/PUT profile`, CRUD tahap + urutan + status + rantai approval, `SnapshotConfigurationReader`, `SnapshotBuilder`, `StageDirectoryService`, versi konfigurasi. Dokumen wajib dan template form menyusul di S5 (`feat/m1-configuration-docs-templates`); bobot dan rubrik milik Grading (M01-06) |
| 7 | Grouping M03-02, -10 | ✅ PR #34 | `feat/m1-grouping`: `GET /groups` (+ filter `period_id`, `supervisor_id`), `GET /groups/next-name`, `GET /groups/available-students`, `POST /groups`, `GET`/`PUT`/`DELETE /groups/{group}`; nama `TA<kode>-<n>` + kode resmi dari `group_code_format`; anggota dari `EligibilityStatusReader` asli (bukan seeder); `config_snapshot` dari `ConfigurationSnapshotBuilder`; `DatabaseGroupAccessGate` (kontrak publik, asli = Fake pada data contoh); binding `{group}` §2.5; halaman Livewire `/kelompok` dan `/kelompok/buat`. 22 tes lolos. Belum: filter `stage_id`, ubah kelompok lewat UI |
| 8 | Titles M03-03, -04 | ✅ PR #36 | `feat/m1-titles`. Titles: `GET`/`POST /groups/{group}/title-proposals` (satu usulan aktif, 409), `GET /title-proposals` (dosen, tanpa identitas kelompok, AC5), `GET /title-proposals/{id}`, `claim` (`FOR UPDATE`, 409), `decline` (alasan wajib), `GET /supervisor-validations`, `approve-supervisor` (pengambil → Pembimbing 1 + Pembimbing 2 opsional + judul kelompok dalam satu transaksi), `reject-supervisor` (catatan wajib, kembali `pending_lecturer`). Grouping: `PUT /groups/{group}/supervisors`, `POST /groups/{group}/supervisors/publish` (tahap c + notifikasi), `GET /supervisor-mappings`, `POST /supervisor-mappings/publish`; kontrak internal `SupervisorAssignmentService`, `GroupTitleWriter`, `GroupReader`. Halaman `/kelompok/{group}/judul`, `/usulan-judul`, `/penetapan-pembimbing`, tombol publikasi di `/kelompok`. 16 tes lolos. Belum: berkas proposal singkat (Files S5), kuota dosen (M03-06) |
| 9 | Workspace M03-11 (a–b) | ✅ PR #39 | `feat/m1-workspace`: `GET /groups/{group}/workspace` (tahap ruang a–b–c dari `room_stage`, anggota, pembimbing/penguji, usulan judul aktif, kemajuan penilaian dari `AssessmentStatusProvider`, `features[]` terbuka/terkunci + alasan), `GET /me/group`, halaman `/kelompok/{group}` dan `/kelompok-saya` (menu Mahasiswa "Kelompok Saya"). Penguji hanya melihat judul, dokumen, jadwal sidang (AC5). Fitur S5–S6 otomatis terbuka begitu route-nya terdaftar. Kontrak internal baru `TitleProposalReader` (Titles). 11 tes lolos |
| 10 | Dashboard M00-14 | ✅ PR #42 | `feat/m1-dashboard`: `GET /api/v1/dashboard` + halaman `/dashboard` (`/` dan `/beranda` diarahkan ke sini). MHS: kartu kelompok (tahap ruang, anggota, pembimbing) + kemajuan penilaian Modul 2 (`AssessmentStatusProvider`); DSN: jumlah kelompok bimbingan/uji, daftar kelompok + tautan ruang, usulan judul menunggu dosen; KOOR: antrean (pendaftaran menunggu verifikasi, mahasiswa Layak belum berkelompok, usulan menunggu validasi, kelompok siap dipublikasikan); BAAF: ringkasan lintas prodi, akun nonaktif, ruangan aktif. Semua: periode aktif, timeline prodi (berlangsung + akan datang, maks. 4), pengingat kata sandi. Data contoh `BerandaDemo` dihapus. Kontrak internal baru `RegistrationQueueReader` (Registration) + `TitleProposalReader::countByStatus`. 11 tes lolos. Pengumuman menunggu Announcements (S5) |
| (S5, lebih awal) | Registration verifikasi Koordinator (T4-37, bagian M02) | ✅ | `GET registrations`, `GET registrations/{id}`, `POST registrations/{id}/verify`, `RegistrationPolicy`, `ProofFileAccess`, `EligibilityStatusService`. Sisa M01-05, M02-01, -02, -04 diselesaikan di S5 (`feat/m1-registration`, lihat §4.3); notifikasi keputusan kini lewat `NotificationService` asli |

Kontrak publik yang sudah berganti ke implementasi asli: `PeriodReader`, `RoomReader` (PR #33), `ConfigurationReader` (bagian stages/snapshot), `TimelineWindowService`, `GroupAccessGate` (PR #34). Semua kontrak S4 kini punya implementasi asli. Kontrak internal baru: `SupervisorAssignmentService`, `GroupTitleWriter`, `GroupReader` (disediakan Grouping, dipakai Titles; PR #36) `TitleProposalReader` (disediakan Titles, dipakai Workspace dan Dashboard; PR #39, + `countByStatus` di `feat/m1-dashboard`), dan `RegistrationQueueReader` (disediakan Registration, dipakai Dashboard; `feat/m1-dashboard`).

### 4.3 Sprint 5 — Platform berkas, pendaftaran, bimbingan, LA (19 FR)

| Urutan | Fitur | FR | Pekerjaan utama | Bergantung pada |
|---|---|---|---|---|
| 1 | Files | M00-05, M05-05 | Disk privat, checksum SHA-256, versi, nama `NIM_Tahap_Jenis_vN`, rule `ValidUploadedFile`, signed URL 5 menit, registri `FileAccessResolver` | Auth |
| 2 | Notifications | M00-07 | Notifikasi in-app (uuid), lonceng + polling 30 dtk, `NotificationService` (afterCommit) | Auth |
| 3 | Announcements | M00-08, -13 | Kategori, target prodi, publish/pin, lampiran PDF ≤ 10 MB, `AnnouncementService` | Files, Notifications |
| 4 | Configuration | M01-04, M04-10 | Dokumen wajib per tahap (batas Turnitin/GenAI), template form (MoM, LA, SPM Sempro) + unduh | Files |
| 5 | Grading | M01-06 | Komponen nilai berpohon, bobot = 100%, porsi penilai, rubrik; `GradingConfigReader` untuk snapshot | Configuration |
| 6 | Registration | M01-05, M02-01…04 | Syarat kelayakan + alternatif, draf, unggah bukti, ajukan, verifikasi Koordinator, ajukan ulang, riwayat; **ganti `EligibilityStatusReader` seeder dengan asli** | Files, Timeline |
| 7 | Grouping | M03-12 | Anak bimbingan; **wajib juga** `ExaminerCandidateProvider` dan `ExaminerAssignmentService` asli (kebutuhan Modul 2 di S5) | Titles |
| 8 | Workspace | M03-11 (tahap c) | Buka tahap bimbingan setelah publikasi pembimbing | Guidance |
| 9 | Guidance | M04-01, -02, -03 | Jadwal bimbingan (usul/konfirmasi/tolak/reschedule), MoM (unggah form + data, maks. mundur 7 hari), approve/return oleh Pembimbing Utama, batal oleh Koordinator; `MeetingMinuteReader` | Grouping, Files, Notifications |
| 10 | WeeklyReports | M04-12, -13 | LA per minggu (`is_late`), konteks minggu, feedback Koordinator terenkripsi AES-256 | Guidance, Files |

**Realisasi Sprint 5 per 4 Desember 2026:**

| Urutan | Fitur | Status | Yang sudah ada / yang kurang |
|---|---|---|---|
| 1 | Files M00-05, M05-05 | ✅ PR #44 | `feat/m1-files`: `DatabaseFileStorageService` (disk privat `modul1/files`, rule `ValidUploadedFile` = ekstensi + MIME asli + ukuran, SHA-256, nama `NIM_Tahap_Jenis_vN`, versi + `replace` dengan kunci advisory), `DatabaseFileAccessService` (resolver bertag `modul1.file_access`, 404 bila tidak dikenali, 403 bila ditolak/akun nonaktif, signed URL 5 menit), `GET /files/{file}`, `POST /files/{file}/download-url`, `POST /files/{file}/preview-url`, `/file/{file}/unduh` dan `/file/{file}/pratinjau` (`signed` + `auth`, hak dan checksum dicek ulang), komponen `<livewire:modul1-files::file-link>`, `files:prune-orphans` (harian). 24 tes lolos. Sisa: resolver di fitur pemilik file lain, tes kontrak asli vs Fake (S-8.7) |
| 2 | Notifications M00-07 | ✅ PR #45 | `feat/m1-notifications` (cabang dari `feat/m1-files`): `DatabaseNotificationService` (penerima dihitung saat dipanggil, baris ditulis `DB::afterCommit`; transaksi batal = tanpa notifikasi; hanya akun aktif; `dedupeKey` per penerima dengan kunci advisory; `notifyGroup` per peran lewat `GroupAccessGate`, pembimbing hanya setelah publikasi), `GET /notifications` (+ `unread=1`, `target_url` dihitung dari `route_name` saat dibaca, `null` bila rute belum ada), `GET /notifications/unread-count`, `POST /notifications/{notification}/read` (milik orang lain 403), `POST /notifications/read-all`, halaman `/notifikasi` (Livewire, filter belum dibaca), lonceng di header (`wire:poll.30s.visible`, 5 terbaru, tandai semua dibaca). 16 tes lolos. Pengirim yang sudah ada (Titles, Grouping, Registration) kini menulis notifikasi asli |
| 3 | Announcements M00-08, -13 | ✅ di-commit, menunggu PR | `feat/m1-announcements` (cabang dari `feat/m1-notifications`): migrasi baru `09-m00-pengumuman-draf` (`published_at` NULL = draf). `AnnouncementManager` (pembuat Koordinator/BAAF aktif; kategori Koordinator `coordinator`/`info`, BAAF `fite`/`baaf`/`info`; Koordinator hanya menargetkan prodinya; isi teks polos; terbit 422 bila judul/isi kosong atau Exp. Date lewat; hanya pembuat yang mengubah/menghapus/menerbitkan/menyematkan; notifikasi ke akun aktif di target saat terbit), `AnnouncementAudience` (terbit + belum lewat Exp. Date + target prodi; BAAF lintas prodi; di luar target 403, draf orang lain 404; disematkan di atas), lampiran PDF ≤ 10 MB lewat `FileStorageService` + resolver `AttachmentFileAccess`, `DatabaseAnnouncementService` (kontrak publik), kontrak internal `AnnouncementFeed` → Beranda. API `/announcements*` (9 endpoint), halaman `/pengumuman`, `/pengumuman/{announcement}`, `/kelola/pengumuman`. 20 tes lolos |
| 4 | Configuration M01-04, M04-10 | ✅ di-commit, menunggu PR | `feat/m1-configuration-docs-templates` (cabang dari `feat/m1-announcements`). M01-04: `RequiredDocumentService` (nama unik per tahap, format dari daftar `ValidUploadedFile`, ukuran 1–100 MB, cakupan per kelompok/per mahasiswa, batas Turnitin/GenAI 0–100, versi konfigurasi naik, hapus 409 bila periode sudah punya kelompok/unggahan → nonaktifkan), `GET/POST CP/stages/{stage}/required-documents`, `GET CP/required-documents`, `PUT/DELETE CP/required-documents/{requiredDocument}`; checklist bisa dibaca MHS/DSN prodinya. M04-10: `FormTemplateService` (DOC/DOCX asli ≤ 5 MB lewat `FileStorageService`, versi baru menggantikan yang aktif), `GET/POST CP/form-templates`, `GET /form-templates` (`available:false` bila belum ada), `POST /form-templates/{formTemplate}/download-url`, resolver `FormTemplateFileAccess`. Halaman `/konfigurasi/{studyProgram}/{period}/dokumen-wajib`, `.../template-form`, `/kelompok/{group}/template` (membuka fitur Template form di ruang kelompok) + pintu menu `/konfigurasi/dokumen-wajib`, `/konfigurasi/template-form`. 14 tes lolos |
| 5 | Registration M01-05, M02-01…04 | ✅ di-commit, menunggu PR | `feat/m1-registration` (cabang dari `feat/m1-configuration-docs-templates`). M01-05: `EligibilityRequirementService` (`number`/`letter`/`file_only`, alternatif setara `[{name, min_value}]` mis. TOEFL/IELTS, nama unik, nonaktifkan per periode, hapus 409 bila dipakai), `CP/eligibility-requirements` (GET/POST/PUT/DELETE/PATCH status). M02-01/-02/-04: `StudentRegistrationService` (draf satu per periode, item tersinkron dengan syarat aktif, isian tervalidasi per tipe, bukti PDF/JPG/PNG ≤ 5 MB lewat `FileStorageService`, ajukan 422 bila item wajib kosong, ajukan ulang 422 bila item bertanda belum diganti, riwayat `created/submitted/decided/resubmitted`, notifikasi Koordinator), `RegistrationWindow` (R7 dari kegiatan timeline "Pendaftaran…"), `GET /me/registration`, `POST /registrations`, `PUT`, `evidences`, `submit`, `resubmit`, `history`. Halaman `/pendaftaran`, `/pendaftaran/riwayat`, `/verifikasi-kelayakan`, `/verifikasi-kelayakan/{registration}`, `/konfigurasi/{prodi}/{periode}/syarat-kelayakan`. 16 tes baru lolos |
| 7 | Grouping M03-12 + kontrak penguji (+ M03-13 Should) | ✅ kode + tes, belum di-commit/PR | `feat/m1-grouping-examiners` (cabang dari `feat/m1-registration`). Kontrak publik asli untuk Modul 2: `DatabaseExaminerCandidateProvider` (dosen aktif prodi tanpa pembimbing, urut nama, beban uji) dan `DatabaseExaminerAssignmentService` (aktor Koordinator prodi, 422 penguji sama/bukan dosen aktif prodi, 409 BR-33 dan sebelum publikasi, penugasan lama dinonaktifkan, notifikasi penguji). M03-12: `GET /lecturer/supervised-groups` + `/anak-bimbingan`. M03-13: `GET /lecturer/examined-groups` (baca saja, kosong + pesan, tulis 405) + `/anak-penguji`; menu Anak penguji hanya tampil bila ada penugasan (kunci `can` di `Menu`). 13 tes lolos |

**Kontrak publik yang harus asli di S5:** `FileStorageService` ✅, `FileAccessService` ✅ (`feat/m1-files`), `NotificationService` ✅ (PR #45), `AnnouncementService` ✅ (PR #46), `ConfigurationReader` (dokumen wajib ✅ PR #47; bobot dan rubrik menunggu Grading M01-06), `ExaminerCandidateProvider` ✅, `ExaminerAssignmentService` ✅ (`feat/m1-grouping-examiners`).

### 4.4 Sprint 6 — Dokumen, kesiapan, pemantauan, keamanan (12 FR)

| Urutan | Fitur | FR | Pekerjaan utama | Bergantung pada |
|---|---|---|---|---|
| 1 | Grading | M01-07 | Skala nilai (tanpa celah/tumpang tindih 0–100), klasifikasi hasil | Grading S5 |
| 2 | Guidance | M04-05, -07 | Hitung bimbingan valid ("6 dari 8"), formulir bimbingan per fase (validasi Koordinator); `GuidanceProgressReader` | Guidance S5 |
| 3 | WeeklyReports | M04-06, -14 | Approve/return/cancel LA, riwayat LA + feedback; `WeeklyReportReader` | WeeklyReports S5 |
| 4 | Documents | M05-01, -03, -04 | Unggah dokumen per tahap (per kelompok/per mahasiswa, jendela timeline), review pembimbing, bukti Turnitin/GenAI + validasi Koordinator; `DocumentReader`, `DocumentStatusReader`, `SimilarityResultReader` | Configuration, Timeline, Files |
| 5 | Readiness | M05-08 | `ReadinessService::evaluate` (6 syarat per anggota, selalu dihitung ulang) | Guidance, WeeklyReports, Documents |
| 6 | Monitoring | M04-08 | Kelompok tidak aktif (≥ 2 minggu), `ProgressReader` | Guidance, WeeklyReports |
| 7 | Grouping | M03-07 | Ekspor data SK Pembimbing (.xlsx) + terbit lewat pengumuman berlampiran | Announcements |
| 8 | Shared | M00-11 | HTTPS + HSTS aktif, encrypted cast untuk data sensitif (daftar final Q-14) | — |

**Kontrak publik yang harus asli di S6:** `DocumentReader`, `ReadinessService`, `ProgressReader`. Modul 1 mulai membaca `AssessmentStatusProvider` asli dari Kelompok 5 bila sudah tersedia.

### 4.5 Backlog Should (dikerjakan bila Must sprint itu sudah selesai)

| FR | Fitur | Isi | Saran waktu |
|---|---|---|---|
| M03-13 | Grouping | Menu Anak penguji (baca saja); kontraknya tetap wajib S5. ✅ Dikerjakan bersama M03-12 di `feat/m1-grouping-examiners` | S5 akhir |
| M03-06 | Grouping | Beban bimbingan dosen + peringatan kuota | S5 |
| M04-15 | WeeklyReports, Monitoring | Pengaturan tenggat LA, pengingat terjadwal `la:send-reminders`, LA belum masuk | S6 |
| M05-06 | Files | Pratinjau PDF inline. Backend (`preview-url`, `/file/{file}/pratinjau` inline, `file-link :preview`) sudah ada di `feat/m1-files`; sisa penampil di halaman fitur | S6 |
| M04-04 | Guidance | Action item (maks. 3 per MoM) | S6 |
| M03-08 | Titles | Pengajuan ganti judul | S6 |
| M03-09 | Grouping | Pengajuan ganti pembimbing/anggota | S6 |
| M03-01 | Titles | Topik dari dosen | S6 |
| M01-08 | Configuration | Salin konfigurasi antarperiode | S6 |
| M04-11 | Guidance | Sinkron Google Calendar (token AES-256) | Terakhir; butuh kepastian Google Workspace (Q-23). Kandidat dipotong |

### 4.6 Sprint 7 — Pengujian dan demo keamanan

| ID | Tugas |
|---|---|
| T-7.1 | Demo Kriptografi: hashing password, enkripsi AES-256 (feedback LA, token Google), proteksi akses/API (ability token, rate limit, signed URL, CSRF) |
| T-7.2 | Uji beban 100 pengguna konkuren (p95 ≤ 3 dtk; layanan untuk Modul 2 p95 ≤ 1 dtk) |
| T-7.3 | Uji usability (≥ 80% tugas tanpa bantuan, SUS ≥ 70, tugas inti ≤ 3 klik) |
| T-7.4 | Lighthouse aksesibilitas ≥ 90, tampilan 360 px (Should) |
| T-7.5 | Uji integrasi siklus penuh bersama Kelompok 5 (pendaftaran → Surat Keterangan Lulus) untuk presentasi M16 |
| T-7.6 | Siapkan deployment (Docker Compose di VPS kampus, Q-12) |

---

## 5. Definition of Done per fitur

Sebuah FR dianggap selesai bila:

1. Route web (Livewire, URL Indonesia) **dan** API `/api/v1` ada sesuai Route API v3, dan keduanya memanggil Service yang sama.
2. Policy memakai `GroupAccessGate`; Koordinator dibatasi prodinya; BAAF lintas prodi.
3. Aturan "satu yang aktif" punya constraint database dan diuji menghasilkan 409/422, bukan 500.
4. Transaksi dipegang orkestrator; notifikasi dikirim setelah commit.
5. Tes Pest di `tests/Features/Modul1/<Fitur>` mencakup uji wajib Route API §18.6 yang relevan (401, 403 lintas kelompok/prodi/peran, 404 scoped binding, 409 status terkunci, 422 catatan kosong).
6. Bila menyediakan kontrak publik: implementasi asli lolos tes kontrak yang sama dengan Fake, `bindings.php` diperbarui, `surface.lock.json` tidak berubah (atau berubah dengan label yang benar).
7. Tes Arch, `pint --test`, dan CI hijau.
8. Teks UI bahasa Indonesia, tanggal WIB, nyaman di 360 px.

---

## 6. Alur kerja branch dan PR

- Satu PR per fitur per FR (atau per kelompok FR kecil). Nama branch: `feat/m1-<fitur>-<ringkas>`, `fix/m1-...`, `chore/...`.
- Setup Tahap A dipecah menjadi PR kecil berurutan: (1) Fase 5–6, (2) Fase 7 kerangka + `Common`, (3) Fase 8 tes, (4) Fase 10 skema per 2–3 migrasi, (5) Fase 9 porting layout, (6) Fase 11–12.
- PR yang mengubah kontrak publik diberi label `contract:additive` atau `ack:k5`. PR yang mengubah tabel bersama diberi `ack:k5`.
- Migrasi yang sudah dijalankan di lingkungan bersama tidak boleh diubah; buat migrasi baru.

---

## 7. Dependensi dengan Kelompok 5

| Kapan | Modul 1 menyerahkan | Modul 1 menerima |
|---|---|---|
| Awal S4 | Tag `contracts-v1.0.0` + Fake + `SampleData`; skema bersama (users, roles, prodi, periode, kelompok, tahap) | Konfirmasi K5 tidak memakai spatie *teams* |
| S4 | Auth, ability `modul2:*`, Configuration (tahap/timeline), Grouping + pembimbing | — |
| S5 | Files, Notifications, Announcements, dokumen wajib, bobot/rubrik, `ExaminerCandidateProvider`, `ExaminerAssignmentService`, seed skala nilai | — |
| S6 | `ReadinessService`, `ProgressReader` (bimbingan valid) | `AssessmentStatusProvider` asli |

---

## 8. Pertanyaan terbuka yang memblokir

| ID | Pertanyaan | Memblokir | Siapa memutuskan |
|---|---|---|---|
| Q-B1 | ✅ **Terjawab di migrasi** (3 Des): `student`, `lecturer`, `coordinator`, `baaf`, `service`. Tinggal dicatat di `ERD.md` (M16) | — | SA Kelompok 4 |
| Q-B2 | ✅ **Terjawab di migrasi** (3 Des): `academic_periods.status` = `draft`/`active`/`inactive`; `ta_registrations.status` = `draft`/`pending`/`eligible`/`needs_fix`/`ineligible`. Perlu konfirmasi Rachel bahwa sesuai ERD v1.8.1 | — | SA Kelompok 4 |
| Q-05 | Tanggal Sprint 4–7 dan presentasi; sprint berjalan saat ini | Penjadwalan rencana ini | PM |
| Q-13 | Paket GitHub (CODEOWNERS/proteksi branch di repo private) | S-12.2 | PM |
| Q-14 | Daftar data sensitif yang dienkripsi | M00-11, demo S7 | Tim + dosen Kriptografi |
| Q-15 | Koordinator membuka semua ruang kelompok prodinya; pengelola template hanya Koordinator | Workspace, Configuration | Klien |
| Q-19 | Cara menghitung bimbingan valid; batas mundur MoM 7 hari | Guidance | Klien |
| Q-20 | Tenggat default LA | WeeklyReports | Klien |
| — | Endpoint `coordinator-holders` dipakai atau cukup pola nonaktifkan + buat akun baru | UserManagement | Kelompok 4 |
| — | Impor pengguna lewat antrean (perlu worker `queue:work` di Docker Compose) | UserManagement | Kelompok 4 |

---

## 9. Langkah berikutnya (minggu ini)

1. **Verifikasi PR #22 (M14, M15):** nyalakan Docker, `cd schema && npm install && npm run db:migrate:test`, lalu `php artisan test --filter=Modul1 --exclude-group=slow` dan `--group=slow`. Perbaiki yang gagal sebelum fitur ditandai selesai.
2. **Rapikan gaya kode (M13):** `vendor/bin/pint` lalu commit, supaya CI (S-11.4) bisa hijau.
3. **Auth (M00-01, -02, -10, -15)** menjadi prioritas Bona: login sesi, `POST /auth/login`, `/auth/tokens`, `GET /me`, ganti kata sandi, cek akun aktif (`active`). Koordinasikan dengan `origin/feat/profil-modul1` (login FITE dan profil sudah dibuat di sana).
4. **MasterData** (CRUD periode + ruangan, `RoomReader`/`RoomData`), lalu **Grouping** (`GroupAccessGate`, pembuatan kelompok, binding `{group}`).
5. ✅ S-0.2 (bagian yang dibutuhkan Fase 7): Spesifikasi Kontrak sudah di `docs/ref/`. Lanjutkan Fase 7 penuh: sisa 35 berkas kontrak, Fake, `SampleData`, lalu S-8.3/S-8.4/S-8.7 dan tag `contracts-v1.0.0`.
6. Rachel: perbarui `ERD.md` ke v1.8.1 (M16) dan Route API ke v3.1 (M17).
7. Paralel: `tests/Pest.php` + tes Arch/Contracts (Miftahul, perhatikan M12), S-10.5/S-10.6 (driver `database` dan seeder, perhatikan M1, M21), buka PR untuk `chore/fase9-ui-dasar`, dan porting layout (S-9.2).

---

## 10. Pembagian tugas anggota Kelompok 4

Peran diambil dari `project-overview.md` §11. Setiap tugas punya satu **PJ** (penanggung jawab, yang membuka PR) dan **pendukung** (reviewer atau kontributor). Pembagian ini usulan dan perlu disetujui PM.

### 10.1 Peran dan tanggung jawab umum

| Anggota | Peran | Tanggung jawab utama di Modul 1 |
|---|---|---|
| Eliza Novita T. Rajagukguk | Project Manager | Jadwal sprint (Q-05), keputusan terbuka, koordinasi dengan Kelompok 5 dan dosen, tata kelola GitHub (label, proteksi, default branch) |
| Rachel N. Gurning | System Analyst | Keputusan data (Q-B1, Q-B2), dokumen acuan, isi kontrak publik, review migrasi terhadap ERD v1.8, klarifikasi ke klien |
| Amos Cornelius Ambarita | UI/UX (Scrum Master Sprint 3) | Desain layar per fitur, pola komponen UI, kepatuhan bahasa Indonesia / WIB / 360 px, usability test |
| Bona Muara Jaya Sianturi | Backend | Platform & keamanan: `App\Shared`, kerangka fitur, Auth, UserManagement, Files, Notifications, Grouping, Readiness |
| Thimoty Geraldino Sianipar | Backend | Data & konfigurasi: skema `schema/` + seeder, MasterData, Timeline, Configuration, Grading, Registration, Titles, Guidance, WeeklyReports, Documents |
| Kifran Hutasoit | Frontend | UI dasar Vite, porting layout, view Livewire semua fitur, Dashboard, Workspace, Announcements (UI) |
| Miftahul Jannah Siregar | QA / Tester | `tests/Pest.php`, tes Arch/Contracts/Smoke, tes wajib Route API §18.6 per fitur, CI, uji beban dan aksesibilitas Sprint 7 |

### 10.2 Tahap A — Setup

| Tugas | PJ | Pendukung |
|---|---|---|
| S-0.1 Commit perubahan lokal | Bona | — |
| S-0.2 Dokumen acuan ke `docs/ref/` | Rachel | Eliza |
| Fase 5 (S-5.1 s.d. S-5.6) | Bona | Thimoty |
| Fase 6 (S-6.1 s.d. S-6.6) | Bona | Kifran (S-6.6) |
| Fase 7 (S-7.1 s.d. S-7.4) kontrak + Fake | Thimoty | Rachel (isi spesifikasi), Bona |
| Fase 8 (S-8.1 s.d. S-8.7) tes dasar | Miftahul | Bona |
| Fase 9 (S-9.1 s.d. S-9.3) UI dasar + porting layout | Kifran | Amos |
| Fase 10 S-10.1 s.d. S-10.5 skema `schema/` | Thimoty | Rachel (review ERD) |
| Fase 10 S-10.6 seeder Laravel | Thimoty | Miftahul |
| S-11.1, S-11.2 skrip dev + README | Bona | — |
| S-11.3 ARCHITECTURE, SCHEMA, ADR, CHANGELOG | Rachel | Bona, Thimoty |
| S-11.4 CODEOWNERS, template PR, CI | Miftahul | Bona |
| S-12.1 s.d. S-12.3 label, branch, tag kontrak | Eliza | Thimoty (S-12.3) |

### 10.3 Tahap B — Fitur Modul 1

Kolom UI berlaku untuk view Livewire; Kifran membangun, Amos mendesain. QA (Miftahul) menulis tes wajib §18.6 untuk setiap fitur dan menjadi reviewer kedua semua PR.

| Sprint | Fitur / FR | Backend (PJ) | Frontend | Catatan |
|---|---|---|---|---|
| S4 | Shared M00-12 (middleware) | Bona | — | |
| S4 | Auth M00-01, -02, -10, -15 | Bona | Kifran | |
| S4 | MasterData M00-04 | Thimoty | Kifran | |
| S4 | UserManagement M00-03 | Bona | Kifran | |
| S4 | Timeline M01-03 | Thimoty | Kifran | |
| S4 | Configuration M01-01, -02 | Thimoty | Kifran | Rachel memvalidasi aturan prodi |
| S4 | Grouping M03-02, -10 | Bona | Kifran | |
| S4 | Titles M03-03, -04 | Thimoty | Kifran | |
| S4 | Workspace M03-11 (a–b) | Bona | Kifran (PJ UI) | |
| S4 | Dashboard M00-14 | Bona | Kifran (PJ) | Amos: konten Beranda (Q-16) |
| S5 | Files M00-05, M05-05 | Bona | Kifran | |
| S5 | Notifications M00-07 | Bona | Kifran | |
| S5 | Announcements M00-08, -13 | Bona | Kifran (PJ UI) | |
| S5 | Configuration M01-04, M04-10 | Thimoty | Kifran | |
| S5 | Grading M01-06 | Thimoty | Kifran | |
| S5 | Registration M01-05, M02-01…04 | Thimoty | Kifran | |
| S5 | Grouping M03-12 + kontrak penguji | Bona | Kifran | PR berlabel `ack:k5` |
| S5 | Workspace M03-11 (c) | Bona | Kifran | |
| S5 | Guidance M04-01, -02, -03 | Thimoty | Kifran | Rachel: Q-19 |
| S5 | WeeklyReports M04-12, -13 | Thimoty | Kifran | Rachel: Q-20 |
| S6 | Grading M01-07 | Thimoty | Kifran | |
| S6 | Guidance M04-05, -07 | Thimoty | Kifran | |
| S6 | WeeklyReports M04-06, -14 | Thimoty | Kifran | |
| S6 | Documents M05-01, -03, -04 | Thimoty | Kifran | |
| S6 | Readiness M05-08 | Bona | — | Kontrak untuk K5 |
| S6 | Monitoring M04-08 | Bona | Kifran | |
| S6 | Grouping M03-07 (ekspor SK) | Bona | Kifran | |
| S6 | Shared M00-11 (HTTPS, enkripsi) | Bona | — | Eliza: Q-14 |
| S7 | T-7.1 demo kriptografi | Bona | — | Seluruh tim |
| S7 | T-7.2 uji beban, T-7.4 Lighthouse | Miftahul | Kifran | |
| S7 | T-7.3 usability | Amos | Miftahul | |
| S7 | T-7.5 uji integrasi dengan K5 | Eliza | Seluruh tim | |
| S7 | T-7.6 deployment | Bona | Thimoty | |

Backlog Should (§4.5) diambil oleh PJ fitur yang sama setelah Must di sprint itu selesai.

---

## 11. Status kesiapan tugas

Dicek terhadap repo pada 3 Desember 2026 (branch `main`, commit `e4edab0`).

Legenda: 🟢 **Siap dikerjakan** (semua dependensi terpenuhi) · 🟡 **Siap sebagian** (bisa mulai, tapi ada bagian yang menunggu) · 🔴 **Terblokir** (menunggu tugas/keputusan lain) · ✅ **Selesai**.

Catatan verifikasi: status ✅ hanya dipakai bila saya melihat buktinya di repo. Kode PR #22 kini "kode ada, tes lolos": tes fitur dijalankan di PostgreSQL 17 pada 3 Des 2026 (M14). Seluruh suite: 103 tes non-`slow` + 1 tes `slow` lolos.

Perubahan sejak versi 0.2: PR #21 (M00-12 sebagian) dan PR #22 (skema `schema/`, UserManagement, Configuration, Timeline, verifikasi kelayakan) sudah di `main`. M10 dan M11 selesai. Q-B1 dan Q-B2 terjawab lewat migrasi. Ditemukan M13–M21. `tests/Pest.php` dan `docs/ref/` masih belum ada.

### 11.1 Tahap A

| Tugas | PJ | Status | Menunggu / catatan |
|---|---|---|---|
| S-0.1 | Bona | ✅ | — |
| M10 `UserFactory.php` | Bona | ✅ | Selesai di PR #22 |
| S-0.2 | Rachel | 🟡 | `docs/ref/` berisi Spesifikasi Kontrak v1.0 dan Perubahan ERD v1.8 (cukup untuk Fase 7). Sisa: Keputusan Struktur Repo, SRS Rev30Nov dalam Markdown |
| Fase 5 | Bona | ✅ | — |
| Fase 6 | Bona | ✅ | — (PR #18) |
| Fase 7 S-7.1, S-7.2 | Thimoty | ✅ | 62/62 berkas, digabung di PR #28 |
| Fase 7 S-7.3 (Fake, `SampleData`) | Thimoty | ✅ | 14 Fake + `SampleData` di `feat/m1-fase7-fake-sampledata` (belum PR) |
| Fase 8 S-8.1, S-8.5 | Miftahul | 🟢 | — (putuskan pola `uses()` bersama Kelompok 5, M12) |
| Fase 8 S-8.2 | Miftahul | 🟢 | — (tidak ada impor lintas fitur yang terlihat; jalankan untuk memastikan) |
| Fase 8 S-8.3, S-8.4 | Miftahul | 🟢 | S-7.2 selesai (62 berkas, menunggu PR); kunci permukaan bisa dibuat untuk seluruh kontrak |
| Fase 8 S-8.6 | Miftahul | ✅ | plugin-arch 4.0.2 ikut Pest |
| Fase 8 S-8.7 | Miftahul | 🟢 | Fake sudah ada (S-7.3, menunggu PR). `tests/Smoke/Contracts/FakeSampleScenarioTest.php` bisa jadi titik awal; ubah ke pola `->with(['fake', 'real'])` §5.4 |
| Fase 9 S-9.1, S-9.3 | Kifran | 🟡 | Sudah ada di `chore/fase9-ui-dasar`; tinggal membuka PR |
| Fase 9 S-9.2 porting layout | Kifran | ✅ | Selesai di `feat/m1-fase9-porting-layout` (belum PR). Porting login/profil ke `Features/Auth` ikut Auth M00-01 |
| Fase 10 S-10.1 s.d. S-10.3 | Thimoty | ✅ | PR #22 |
| Fase 10 S-10.4 | Thimoty | ✅ | Terverifikasi di PostgreSQL 17 (M14, M15); review ERD oleh Rachel masih terbuka (M16) |
| Fase 10 S-10.5 | Thimoty | ✅ | Driver `database` di `feat/m1-fase10-database-seeder` (belum PR) |
| Fase 10 S-10.6 seeder | Thimoty | ✅ | 4 seeder + tes di `feat/m1-fase10-database-seeder` (belum PR) |
| M13 rapikan Pint | Thimoty | 🟢 | — |
| M14 verifikasi tes Modul 1 | Thimoty + Miftahul | ✅ | 41 tes lolos di PostgreSQL 17 |
| M16 `ERD.md` v1.8.1, M17 Route API v3.1 | Rachel | 🟢 | — |
| S-11.1, S-11.2 | Bona | 🟢 | — |
| S-11.3 | Rachel | 🟡 | ADR, `SCHEMA.md` (kini bisa, skema sudah ada), melengkapi `ARCHITECTURE.md`; `CHANGELOG-kontrak.md` menunggu Fase 7 |
| S-11.4 | Miftahul | 🟡 | Template PR/CODEOWNERS sekarang; CI menunggu Fase 8 dan M13 |
| S-12.1, S-12.2 | Eliza | 🟡 | Label dan default branch (M8) bisa sekarang; proteksi branch menunggu Q-13 |
| S-12.3 tag kontrak | Eliza | 🔴 | S-8.4 (Fase 7 selesai setelah PR S-7.3 masuk) |

### 11.2 Tahap B

Semua tabel Modul 1 sudah ada di skema dan terverifikasi, jadi migrasi tidak lagi menghalangi fitur. Penghalang yang tersisa adalah dependensi antarfitur. Kode PR #22 sudah terverifikasi lewat tes fitur (M14 selesai 3 Des 2026).

| Sprint | Fitur / FR | Status | Catatan / syarat mulai |
|---|---|---|---|
| S4 | Shared M00-12 | 🟡 | PR #21 + `feat/m1-auth` (akun aktif, `role:*` diuji). Sisa: uji CSRF 419 manual pada form login |
| S4 | Auth M00-01, -02, -10, -15 | ✅ | Di `main` (PR #31), 33 tes lolos. Lihat `build-tracker.md` |
| S4 | MasterData M00-04 | ✅ | Di `main` (PR #33), 22 tes lolos; `RoomReader` asli = Fake pada data contoh. Lihat `build-tracker.md` |
| S4 | UserManagement M00-03 | 🟡 | Kode ada, tes fitur lolos (M14). Tindak lanjut: M17, M19 (worker antrean), M20 |
| S4 | Timeline M01-03 | 🟡 | Kode ada, tes fitur lolos (M14); `WindowService` = `FakeTimelineWindowService` pada data contoh |
| S4 | Configuration M01-01, -02 | 🟡 | Kode ada, tes fitur lolos (M14); `SnapshotConfigurationReader` = Fake pada data contoh. Rachel memvalidasi aturan prodi |
| S4 | Grouping M03-02, -10 | ✅ | Di `main` (PR #34), 22 tes lolos; `GroupAccessGate` asli = Fake pada data contoh. Lihat `build-tracker.md` |
| S4 | Titles M03-03, -04 | ✅ | Di `main` (PR #36), 16 tes lolos. Lihat `build-tracker.md` |
| S4 | Workspace M03-11 (a–b) | ✅ | Di `main` (PR #39), 11 tes lolos. Lihat `build-tracker.md` |
| S4 | Dashboard M00-14 | ✅ | Di `main` (PR #42), 11 tes lolos. Pengumuman Beranda kini terisi lewat `AnnouncementFeed` (`feat/m1-announcements`). Lihat `build-tracker.md` |
| S5 | Files M00-05, M05-05 | ✅ | Di `main` (PR #44), 24 tes lolos; kedua kontrak publik asli. Lihat `build-tracker.md` |
| S5 | Notifications M00-07 | ✅ | Di `main` (PR #45), 16 tes lolos; `NotificationService` asli. Lihat `build-tracker.md` |
| S5 | Announcements M00-08, -13 | ✅ | Di `main` (PR #46), 20 tes lolos; `AnnouncementService` asli + migrasi `09`. Lihat `build-tracker.md` |
| S5 | Configuration M01-04, M04-10 | ✅ | Di `main` (PR #47), 14 tes lolos; resolver `FormTemplateFileAccess`. Lihat `build-tracker.md` |
| S5 | Grading M01-06 | 🔴 | Configuration terverifikasi. `GradingConfigReader` (kontrak internal) sudah ada |
| S5 | Registration M01-05, M02-01…04 | ✅ | Di-commit di `feat/m1-registration` (menunggu PR), 16 tes baru + 7 tes verifikasi lama lolos. `EligibilityStatusReader` sudah asli sejak S4. Lihat `build-tracker.md` |
| S5 | Grouping M03-12 + kontrak penguji | ✅ | Selesai di `feat/m1-grouping-examiners` (belum di-commit/PR), 13 tes lolos; `ExaminerCandidateProvider` dan `ExaminerAssignmentService` asli + M03-13 (Should). Lihat `build-tracker.md` |
| S5 | Workspace M03-11 (c) | 🔴 | Guidance, WeeklyReports, Documents. Kerangka tahap c sudah ada (`feat/m1-workspace`): fitur terbuka otomatis saat route `m1.groups.sessions`, `.moms`, `.weekly-reports`, `.documents`, dst. didaftarkan; tinggal ringkasan isi (`GuidanceProgressReader`, `WeeklyReportReader`, `DocumentStatusReader`) |
| S5 | Guidance M04-01, -02, -03 | 🟡 | Grouping, Files, Notifications sudah ada (dua terakhir menunggu PR); menunggu keputusan Q-19 (bimbingan valid, batas mundur MoM) |
| S5 | WeeklyReports M04-12, -13 | 🔴 | Guidance, Q-20 |
| S6 | Grading M01-07 | 🔴 | Grading S5 |
| S6 | Guidance M04-05, -07 | 🔴 | Guidance S5 |
| S6 | WeeklyReports M04-06, -14 | 🔴 | WeeklyReports S5 |
| S6 | Documents M05-01, -03, -04 | 🟢 | Dokumen wajib (M01-04) dan Files ada (menunggu PR `feat/m1-configuration-docs-templates`); kontrak `Documents` (`DocumentReader` dkk.) belum ada |
| S6 | Readiness M05-08 | 🔴 | Guidance, WeeklyReports, Documents |
| S6 | Monitoring M04-08 | 🔴 | Guidance, WeeklyReports |
| S6 | Grouping M03-07 | 🟢 | `AnnouncementService` asli ada (`feat/m1-announcements`, menunggu PR); tinggal ekspor .xlsx dan PDF SK |
| S6 | Shared M00-11 | 🔴 | Q-14. `ForceHttps` sudah disiapkan di M00-12, tinggal diaktifkan |

### 11.3 Yang bisa dikerjakan sekarang (per anggota)

| Anggota | Tugas 🟢 / 🟡 |
|---|---|
| Eliza | Putuskan Q-05 dan Q-13, buat label S-12.1, ubah default branch ke `develop` (M8), setujui M20 (bcrypt impor 10 putaran) |
| Rachel | Sisa S-0.2 (Keputusan Struktur Repo, SRS dalam Markdown), perbarui `ERD.md` v1.8.1 (M16) dan Route API v3.1 (M17), konfirmasi Q-B2, ADR dan `SCHEMA.md` (S-11.3), review migrasi (S-10.4) |
| Amos | Desain layar Auth, MasterData, Dashboard; tinjau tampilan login/Beranda di `feat/profil-modul1` |
| Bona | Uji CSRF manual (M00-12), buka PR `feat/m1-registration` (M01-05, M02-01…04; reviewer Thimoty) lalu `feat/m1-grouping-examiners` (M03-12, M03-13 + kontrak penguji; reviewer Kifran, label `ack:k5`, kabari K5 bahwa kontrak penguji sudah asli), S-11.1, S-11.2 |
| Thimoty | Review `RegistrationQueueReader` dan `TitleProposalReader::countByStatus` di `feat/m1-dashboard`, rapikan Pint (M13), worker antrean untuk impor (M19) |
| Kifran | PR untuk `chore/fase9-ui-dasar` (S-9.1, S-9.3), porting layout dan login S-9.2 |
| Miftahul | S-8.1 (putuskan M12), S-8.2, S-8.5, S-8.3/S-8.4 untuk 62 kontrak, S-8.7 (perluas `ContractSampleSeederTest` ke 14 kontrak), template PR dan CODEOWNERS |

Perbarui tabel 11.1 dan 11.2 setiap kali PR digabung.
