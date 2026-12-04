# Build Plan — Sistem Administrasi TA Paperless FITE (Modul 1)

| Kolom | Isi |
|---|---|
| Versi | 0.4 (5 Desember 2026) |
| Status | **Draft**, perlu ditinjau PM dan Backend Kelompok 4 |
| Untuk | Kelompok 4 (pemilik Modul 1). Bagian integrasi juga relevan untuk Kelompok 5 |
| Dasar | Kondisi repo `main` pada commit `e3ac913` (PR #51) ditambah branch kerja `feat/m1-documents` (di-commit `4ccff03` dan di-push, PR belum tercatat) `feat/m1-grading` (cabang dari `feat/m1-documents`, di-commit `f90cd3e` dan di-push, PR belum tercatat), `feat/m1-grade-scale` (cabang dari `feat/m1-grading`, di-commit `a9f91d5` dan di-push, PR belum tercatat), dan `feat/m1-supervisor-sk` (cabang dari `feat/m1-grade-scale`, belum di-commit/PR), `Panduan_Inisialisasi_Repo_v4_30Nov.md` (v4.1), `Rancangan_Route_API_Modul1_Modul2_v3.md`, `architect.md`, `ERD.md` (v1.8; migrasi memakai v1.8.1 + migrasi 09), `project-overview.md`, `build-tracker.md` |
| Tujuan | (1) Mencatat apa yang **sudah** dikerjakan, (2) menyusun langkah **setup yang tersisa**, (3) menyusun urutan pembangunan **57 FR Modul 1** per sprint |

Status setiap butir: ✅ selesai dan terverifikasi · 🟡 sebagian · ⬜ belum · ⚠ masalah yang perlu diperbaiki.

---

## 1. Ringkasan

Dianalisis ulang pada 5 Desember 2026 terhadap `origin/main` (`e3ac913`) dan branch kerja `feat/m1-documents` + `feat/m1-grading` + `feat/m1-grade-scale` + `feat/m1-supervisor-sk`.

- **Setup (Tahap A):** Fase 1–7, 9, dan 10 **selesai di `main`** (PR #18, #20, #22, #27–#30). Yang belum: Fase 8 (`tests/Pest.php`, isi `tests/Arch` dan `tests/Contracts` masih kosong, kunci permukaan kontrak), Fase 11 (README masih bawaan Laravel, `SCHEMA.md`, ADR, CI kosong), Fase 12 (default branch masih `chore/setup-modular-monolith`, label, tag `contracts-v1.0.0`).
- **Database:** 9 migrasi di `schema/` (8 awal + `20261204000009-m00-pengumuman-draf`, PR #46), 54 tabel, terverifikasi di PostgreSQL 17. Semua tabel Modul 1 sudah ada; tidak ada fitur yang terblokir skema.
- **Fitur:** **35 dari 47 FR Must** punya kode dan tes (S4: 16/16, S5: 14/19, S6: 5/12), ditambah 1 Should (M03-13). Sprint 4 lengkap (sisa uji CSRF manual M00-12). Sprint 5 tinggal **Guidance M04-01…03, WeeklyReports M04-12…13, Workspace tahap c**; Grading M01-06 selesai di `feat/m1-grading` (di-push, PR belum tercatat). Sprint 6 baru Documents M05-01, -03, -04 (`feat/m1-documents`, di-push, PR belum tercatat), Grading M01-07 (`feat/m1-grade-scale`, di-push, PR belum tercatat), dan Grouping M03-07 (`feat/m1-supervisor-sk`, belum di-commit/PR).
- **Kontrak publik:** dari 14 kontrak yang punya Fake, **11 sudah asli penuh** (termasuk `DocumentReader` di branch kerja), `ConfigurationReader` kini asli penuh di branch kerja (dokumen wajib PR #47; komponen, bobot, porsi penilai, rubrik lewat `GradingConfigReader` di `feat/m1-grading`; skala nilai dan klasifikasi hasil dikelola M01-07 di `feat/m1-grade-scale`), dan 2 masih Fake: `ReadinessService`, `ProgressReader` (S6). Dari Kelompok 5, `AssessmentStatusProvider` asli belum ada (Modul 1 memakai `NullAssessmentStatusProvider`).
- **Tes:** 462 tes non-`slow` lolos di PostgreSQL 17 (termasuk 13 tes Documents, 20 tes Grading, dan 5 tes SK Pembimbing di branch kerja); tes Arch/Contracts belum ada.
- **Masalah terbuka utama:** `pint --test` gagal di 27 berkas lama (M13), `ERD.md` dan Route API belum mengikuti implementasi (M16, M17, M24), dua branch UI Kifran belum di-PR dan bertabrakan dengan halaman yang dibuat di S5 (M25), Docker harus dinyalakan sebelum tes (M22).
- **Jalur kritis berikutnya:** PR `feat/m1-documents` → PR `feat/m1-grading` (bobot/rubrik, dibutuhkan Modul 2 untuk penilaian; label `ack:k5`) → PR `feat/m1-grade-scale` (skala nilai + klasifikasi, dibaca Modul 2 untuk F08.6/F10.3; `ack:k5`) → commit + PR `feat/m1-supervisor-sk` (M03-07) → Guidance M04-01…03 (butuh keputusan Q-19) → WeeklyReports M04-12…13 (Q-20) → Workspace tahap c → Sprint 6: Guidance/WeeklyReports lanjutan, Readiness M05-08, Monitoring M04-08, Shared M00-11.

---

## 2. Kondisi saat ini (hasil analisis repo)

### 2.1 Progres per fase Panduan v4.1

Dicek ulang pada 5 Desember 2026 terhadap `main` (`e3ac913`).

| Fase | Isi | Status | Bukti / catatan |
|---|---|---|---|
| 1 | Prasyarat | ✅ | PHP 8.4.27, Composer, Docker |
| 2 | Laravel 13 di akar repo | ✅ | Laravel 13.44.1; `database/migrations` hanya `.gitkeep` |
| 3 | PostgreSQL 17 (Docker) | ✅ | `docker-compose.yml`, `docker/postgres/init/01-create-test-db.sql`. Kontainer harus dinyalakan sebelum tes berbasis database |
| 4.1 | Paket | ✅ | fortify, livewire 4.4.10, spatie ^8.5, sanctum, pest 4.7.8 (plugin-arch 4.0.2 ikut terpasang) |
| 4.2 | Publish config | ✅ | `config/fortify.php`, `config/permission.php` |
| 4.3 | `.env`, `.env.example`, `.env.testing` | ✅ | pgsql, locale `id`, `MODUL1_CONTRACTS=auto` |
| 4.4 | `phpunit.xml` | ✅ | 4 testsuite (Arch, Contracts, Smoke, Features), pgsql `ta_paperless_test` |
| 4.5 | Fortify | ✅ | `username`, `home=/dashboard`. Login web memakai `Fortify::loginView` (`modul1-auth::login`) dan `Fortify::authenticateUsing` (`AccountAuthenticator`). Ganti kata sandi lewat fitur Auth (PR #31) |
| 4.6 | spatie + `User` | ✅ | `teams=false`. `User` memakai enum `AccountType` (`student`, `lecturer`, `coordinator`, `baaf`, `service`; ERD v1.8.1), username huruf kecil, `isBaaf()`/`isCoordinatorOf()`. `UserFactory.php` sudah bersih (M10 selesai di PR #22) |
| 4.7 | `bootstrap/app.php` | ✅ | Prefix `api/v1`, alias `abilities/role/permission`, `ForceHttps` global, render `ContractException` dan SQLSTATE 23505/23514/23503 (23503 → 409 ditambah PR #22) |
| 4.8 | Rate limiter | ✅ | `web`, `api`, `uploads`, `imports`, `verify`, `login` (PR #21) |
| 5 | `App\Shared` (pemblokir migrate, fallback) | ✅ | `SharedServiceProvider`, `NullAssessmentStatusProvider`, `Modul1ContractFallbackProvider`, `config/modul1.php`; Gerbang 5 lolos |
| 6 | 19 fitur + `Modul1ServiceProvider` | ✅ | PR #18. 19 folder + 19 `bindings.php`, `scripts/new-feature.ps1`, Livewire `addNamespace`, route bawaan dibersihkan, draf `docs/ARCHITECTURE.md`; Gerbang 6 lolos |
| 7 | Kontrak publik | ✅ | 62/62 berkas (PR #28), `SampleData` + 14 Fake + 28 tes skenario (PR #29). 11 kontrak kini asli penuh dan `ConfigurationReader` asli sebagian (lihat §4); Fake tetap dipakai bila `MODUL1_CONTRACTS=fake` |
| 8 | Pest, Arch, kunci kontrak | 🟡 | `tests/Pest.php` belum ada; folder `tests/Arch` dan `tests/Contracts` kosong; `surface.lock.json` belum ada. Ada: `tests/Smoke` (middleware, skenario Fake), 20 folder `tests/Features/Modul1/*` (fitur S4–S6), `tests/Features/Modul2` (7 berkas). Semua tes masih memasang `uses(TestCase::class, DatabaseTransactions::class)` per berkas (M12) |
| 9 | UI Vite | ✅ | S-9.1 dan S-9.3 (PR #20: `package-lock.json`, `App\Shared\Support\TanggalWib`), S-9.2 (PR #27: Flux 2.13, layout, komponen `x-ui.*`, `x-modul1.*`). Penyesuaian UI ke Figma dan UI kelola akun ada di branch Kifran (M25) |
| 10 | `schema/` Sequelize + seeder | ✅ | S-10.1 s.d. S-10.6 di `main` (PR #22, #30): 9 migrasi, driver `database`, `RoleSeeder`, `StudyProgramSeeder`, `ContractSampleSeeder`, `DemoUserSeeder`. Gerbang 10 lolos |
| 11 | Dokumen, skrip, tata kelola | 🟡 | Ada: draf `docs/ARCHITECTURE.md`, `docs/ref/` (Spesifikasi Kontrak v1.0, Perubahan ERD v1.8), `scripts/new-feature.ps1`, folder `docs/adr/` dan `.github/workflows/` (keduanya kosong), `README_Thimoty_Sprint4.md` di akar repo. Belum: README proyek (masih bawaan Laravel), `SCHEMA.md`, ADR, `dev.ps1`, CODEOWNERS, template PR, CI |
| 12 | GitHub, branch, label, tag | 🟡 | Remote dan `develop` ada; default branch masih `chore/setup-modular-monolith` (M8); label, proteksi, tag kontrak belum |

**Sudah masuk `main` sejak v0.3 (3–5 Des 2026):**

| PR | Isi |
|---|---|
| #27, #28, #29, #30 | Porting layout (S-9.2), 62 kontrak + Fake + `SampleData` (Fase 7), skema terverifikasi + seeder (Fase 10) |
| #31, #33 | Auth M00-01, -02, -10, -15; MasterData M00-04 |
| #34, #36, #39, #42 | Grouping M03-02, -10; Titles M03-03, -04; Workspace M03-11 a–b; Dashboard M00-14 |
| #44, #45, #46, #47 | Files M00-05, M05-05; Notifications M00-07; Announcements M00-08, -13 (+ migrasi 09); Configuration M01-04, M04-10 |
| #50, #51 | Registration M01-05, M02-01…04; Grouping M03-12 + kontrak penguji (+ M03-13 Should) |
| #32, #35, #37, #38, #40, #41, #43 | Kelompok 5: `Modul2ServiceProvider`, kunci nilai (F08.8), konversi huruf (F10.3), rekap nilai, hitung nilai, keputusan sidang, persetujuan revisi |

**Branch yang belum di-merge:**

| Branch | Isi | Status / tindakan |
|---|---|---|
| `feat/m1-documents` | Documents M05-01, -03, -04 + `DocumentReader` asli | 13 tes lolos; di-commit `4ccff03` dan di-push ke `origin`, PR belum tercatat |
| `feat/m1-grading` (cabang dari `feat/m1-documents`) | Grading M01-06 + `GradingConfigReader` asli | 11 tes lolos; di-commit `f90cd3e` dan di-push, PR belum tercatat. PR setelah `feat/m1-documents` digabung (atau rebase ke `main`) |
| `feat/m1-grade-scale` (cabang dari `feat/m1-grading`) | Grading M01-07 (skala nilai + klasifikasi hasil) | 9 tes lolos; di-commit `a9f91d5` dan di-push, PR belum tercatat. PR setelah `feat/m1-grading` digabung |
| `feat/m1-supervisor-sk` (lokal, cabang dari `feat/m1-grade-scale`) | Grouping M03-07 (ekspor data SK Pembimbing) | 5 tes lolos; belum di-commit/PR. Kodenya tidak bergantung pada Grading/Documents (hanya dokumen bersambung), jadi bisa juga di-rebase ke `main` lebih dulu |
| `origin/feat/m1-kelola-akun-ui` (Kifran, 4 Des) | Halaman Livewire kelola akun, impor, pemegang akun Koordinator + 1 berkas tes | Bercabang dari PR #45; perlu rebase ke `main` lalu PR (M25) |
| `origin/feat/m1-ui-figma` (Kifran, 4 Des) | Penyesuaian 48 berkas UI ke Figma | Bercabang dari PR #45; tumpang tindih dengan halaman S5 yang dibuat setelahnya, perlu rebase hati-hati (M25) |
| `origin/feat/profil-modul1`, `origin/feat/layout-modul1` | Layout/profil lama | Sudah diporting (S-9.2, Auth); aman ditutup |
| `origin/chore/fase6-features` | Percobaan Fase 6 lama | Usang; aman dihapus |

### 2.2 Masalah yang ditemukan

| # | Masalah | Status | Dampak | Perbaikan (tugas) |
|---|---|---|---|---|
| M1 | `DatabaseSeeder` masih mengisi `email` (kolom yang tidak ada di ERD v1.8) | ✅ Diperbaiki (S-10.6, `feat/m1-fase10-database-seeder`) | — | S-10.6 |
| M2 | `composer.json` skrip `setup` dan `post-create-project-cmd` menjalankan `php artisan migrate` | ✅ Diperbaiki (Fase 5) | — | S-5.3 |
| M3 | `routes/api.php` berisi `GET /user`; `routes/web.php` menampilkan `welcome` | ✅ Diperbaiki (PR #18) | — | S-6.5 |
| M4 | Branch `origin/feat/layout-modul1` dibuat di struktur lama `backend/` dan memakai `routes/modul1.php` | ✅ Diporting (PR #27). Branch lama bisa ditutup | — | S-9.2 |
| M5 | Perubahan `User.php`, `UserFactory.php`, `docs/ERD.md` belum di-commit | ✅ Sudah di-commit, tetapi lihat M10 | — | S-0.1 |
| M6 | Nilai `users.account_type` | ✅ Terjawab di migrasi: `student`, `lecturer`, `coordinator`, `baaf`, `service` (enum `AccountType`). Perlu dicatat di `ERD.md` (masih v1.8) | — | Q-B1 (bagian 8) |
| M7 | Dokumen acuan tidak ada di repo | 🟡 Sebagian (S-0.2): `docs/ref/` berisi Spesifikasi Kontrak Publik v1.0 dan Perubahan ERD v1.8. Belum: Keputusan Struktur Repo, SRS Rev30Nov (.docx), SQL drawDB (tidak lagi dibutuhkan, skema sudah ada) | Fase 7 kini bisa dikerjakan seluruhnya dari repo | S-0.2 |
| M8 ⚠ | Default branch remote adalah `chore/setup-modular-monolith`, bukan `main`/`develop` | Terbuka | PR otomatis mengarah ke branch yang salah | S-12.2 |
| M9 | Pest Arch: tidak ada `pestphp/pest-plugin-arch` di `composer.json` | ✅ Terjawab: plugin-arch 4.0.2 ikut Pest 4.7.8 | — | S-8.6 |
| M10 | `UserFactory.php` berisi penanda konflik merge | ✅ Diperbaiki di PR #22 (memakai `account_type` dan state `lecturer()`, `coordinator()`, `baaf()`) | — | — |
| M11 | `bootstrap/app.php` memakai nama kelas lengkap di blok alias | ✅ Diperbaiki di PR #21 | — | — |
| M12 ⚠ | Semua tes memasang `uses(TestCase::class)` per berkas (Modul 2, 5 tes Modul 1, `MiddlewareStackTest`); tes fitur Modul 1 juga memasang `DatabaseTransactions` sendiri | Terbuka | `tests/Pest.php` (S-8.1) yang memasang hal yang sama untuk folder itu dapat bentrok atau tumpang tindih | Saat S-8.1, putuskan satu pola bersama Kelompok 5 (hapus `uses()` per berkas atau kecualikan foldernya) |
| M13 ⚠ | `pint --test` gagal di **27 berkas** lama (kontrak `Configuration`/`Notifications`, fitur Configuration/Timeline/UserManagement/Registration dari PR #22, `App\Shared\Spreadsheet`, `UserFactory`, beberapa tes). Semua berkas baru S4–S6 lolos Pint | Terbuka | CI (S-11.4) tidak bisa hijau; DoD butir 7 | Jalankan `vendor/bin/pint` dalam satu PR `chore/pint` terpisah; PJ Thimoty |
| M14 | Tes fitur Modul 1 dari PR #22 belum pernah dijalankan | ✅ Selesai 3 Des 2026: 40 tes + 1 tes `slow` (impor 500 baris, 42,7 dtk < 60 dtk) lolos di PostgreSQL 17; DB tes bersih setelahnya | — | — |
| M15 | Skema diuji di PostgreSQL 16, repo memakai 17 | ✅ Selesai: 8 migrasi + 24 uji constraint lolos di PostgreSQL 17.12 | — | — |
| M16 | `ERD.md` masih v1.8, migrasi memakai v1.8.1 (constraint tambahan: `users_username_lowercase_check`, alasan wajib di `ta_registrations`, catatan wajib di `similarity_checks`, komentar wajib di `document_reviews`, CHECK ≥ 0/≥ 1) **dan migrasi 09** (`announcements.published_at` boleh NULL = draf) | Terbuka | Dokumen dan skema berbeda | Rachel memperbarui `ERD.md` ke v1.8.2 |
| M17 | Route API v3 berbeda dari implementasi: pemegang akun Koordinator memakai `lecturer_id` + `started_at` (ERD), bukan `holder_name`; `PUT /admin/users/{user}/role` hanya menyinkronkan peran spatie karena `account_type` tidak dapat diubah (ERD [D1]) | **Baru, terbuka** | Dokumen route menyesatkan Kelompok 5/Frontend | Rachel memperbarui Route API (versi 3.1) |
| M18 | Alur kerja tidak sesuai urutan rencana: UserManagement, Configuration, Timeline selesai sebelum Auth; tes lama memakai `Sanctum::actingAs` dan `Seed::bindRealReaders()` | ✅ Tidak lagi relevan: Auth (PR #31) dan semua kontrak S4 asli sudah di `main` | — | — |
| M19 | Impor pengguna: `QUEUE_CONNECTION=sync` di `.env.example`, padahal Route API menjanjikan 202 + antrean | 🟡 Driver `database` dipasang (S-10.5); worker `queue:work` dan perilaku 202 belum | Impor besar masih sinkron sampai worker dijalankan | Worker `queue:work` (butir terbuka §8) |
| M20 | Impor pengguna memakai bcrypt 10 putaran (akun manual ≥ 12) agar 500 baris < 60 dtk | Keputusan, perlu disetujui | NFR-25 membolehkan ≥ 10 | Tim menyetujui; catat di ADR |
| M21 | Seeder yang mengisi `id` eksplisit harus memanggil `setval(pg_get_serial_sequence(...))` (kolom identity tidak ikut maju) | ✅ Diterapkan: trait `Database\Seeders\Concerns\ResetsIdentitySequences`, dipakai `StudyProgramSeeder` dan `ContractSampleSeeder`; diuji | — | S-10.6 |
| M22 | Tes fitur butuh kontainer PostgreSQL `ta-paperless-pg` menyala; Docker Desktop di laptop pengembang sering mati sehingga seluruh tes gagal `SQLSTATE[08006]` | Terbuka | Waktu terbuang, hasil tes palsu | `scripts/dev.ps1` (S-11.1) menyalakan Docker + kontainer sebelum `php artisan test` |
| M23 | `tests/Arch` dan `tests/Contracts` kosong; tidak ada tes kontrak asli vs Fake (S-8.7) padahal 11 kontrak kini asli penuh | Terbuka | Perubahan kontrak/batas modul tidak terdeteksi otomatis | Miftahul: S-8.2–S-8.4, S-8.7 |
| M24 | Implementasi S5–S6 menambah atau mengubah detail Route API v3: unduhan `/file/{file}/unduh` (bukan `/files/{file}/download`), `POST /files/{file}/preview-url`, `GET CP/required-documents`, `GET /announcements?scope=mine`, nama rute menu Dosen `m1.lecturer.*`, jendela pendaftaran dari kegiatan timeline "Pendaftaran…", similarity yang ditolak boleh dikirim ulang, penetapan penguji 409 sebelum publikasi pembimbing | Terbuka | Kelompok 5 dan Frontend membaca dokumen yang tidak sesuai | Rachel: Route API v3.1 (gabung dengan M17); daftar lengkap di `build-tracker.md` bagian "Catatan / sisa" tiap fitur |
| M25 | Dua branch UI Kifran (`feat/m1-kelola-akun-ui`, `feat/m1-ui-figma`) bercabang dari PR #45 dan belum di-PR; sejak itu `main` menambah halaman Announcements, Configuration, Registration, Grouping, Documents | Terbuka | Konflik merge membesar setiap hari | Kifran rebase ke `main` dan buka PR secepatnya; UI kelola akun memenuhi halaman M00-03 yang belum ada |
| M26 | Kelompok 5 belum menyediakan `AssessmentStatusProvider` asli | Terbuka | Kartu kemajuan penilaian di Beranda/ruang kelompok selalu `not_started` | Koordinasi dengan Kelompok 5 (target S6, §7) |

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
| S-7.1 | Jalankan skrip kerangka 62 berkas | ✅ PR #28 |
| S-7.2 | Isi semua berkas dari Spesifikasi Kontrak v1.0 §3 (12 domain + `Modul2\Assessment`) | ✅ 62/62 terisi (35 baru, 1 ditimpa). `AssessmentStatusProvider` sudah sama dengan §3.13 (+ `AssessmentPhase`, `StageAssessmentStatus`). 26 berkas lama tidak diubah; selisihnya dengan §3 hanya tambahan yang kompatibel di `Common` (lihat tracker) |
| S-7.3 | Tulis Fake per interface + `SampleData` (kelompok id 1–4, `TAIF-1`…`TAIF-4`) | ✅ PR #29. `SampleData` + 14 Fake, peta `FAKES` di `Modul1ContractFallbackProvider`, `tests/Smoke/Contracts/FakeSampleScenarioTest.php`. Id `SampleData` menjadi acuan `ContractSampleSeeder` |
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

| ID | Tugas | Status |
|---|---|---|
| S-9.1 | `npm install`, `npm run build` | ✅ PR #20 |
| S-9.2 | Pindahkan isi `origin/feat/layout-modul1` ke struktur baru (M4) | ✅ PR #27 |
| S-9.3 | Helper tampilan tanggal WIB ("14 November 2026") di `App\Shared` | ✅ PR #20 (`App\Shared\Support\TanggalWib`). Ditambah `UkuranBerkas` (PR #46) |

✅ **Gerbang 9:** `composer run dev` menampilkan halaman di `http://localhost:8000`.

### A6. Fase 10 — Skema database (`schema/`)

| ID | Tugas | Status |
|---|---|---|
| S-10.1 | Inisialisasi proyek Node: `package.json`, `sequelize`, `pg`, `sequelize-cli`, skrip `db:migrate`, `db:migrate:test`, `db:migrate:status`, `db:migrate:undo` | ✅ PR #22 |
| S-10.2 | `.sequelizerc`, `config/config.js`, `.env.example` (nama variabel sama dengan Laravel) | ✅ PR #22 |
| S-10.3 | `lib/helpers.js` (`addPartialUniqueIndex`, `addCompositeForeignKey`, `addCheckIn`) | ✅ PR #22 |
| S-10.4 | Tulis migrasi per kelompok tabel (urutan di bawah). SQL drawDB **hanya acuan kolom**, jangan dijalankan | ✅ Terverifikasi di PostgreSQL 17.12: 8 migrasi naik, `undo:all` bersih (0 tabel), naik lagi (54 tabel); `schema/tests/constraints.sql` 24/24 PASS. Review ERD oleh Rachel belum tercatat (M16) |
| S-10.5 | Jalankan ke `ta_paperless` dan `ta_paperless_test`; ganti driver session/cache/queue ke `database` | ✅ Kedua DB 54 tabel + `sequelize_meta`. `.env.example` (dan `.env` lokal): `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` = `database`; diuji tulis cache dan antre job. `phpunit.xml` tetap `array`/`array`/`sync` untuk isolasi tes. Perlu `schema/.env` (salin dari `schema/.env.example`) |
| S-10.6 | Tulis ulang seeder Laravel (M1): `StudyProgramSeeder`, `RoleSeeder`, `DemoUserSeeder`, `ContractSampleSeeder` | ✅ PR #30. Tes `tests/Features/Modul1/Seeders/ContractSampleSeederTest.php` termasuk perbandingan asli vs Fake untuk `PeriodReader`, `ConfigurationReader`, `TimelineWindowService` |

**Realisasi migrasi di `main`** (9 berkas di `schema/migrations/`, dikelompokkan per modul, bukan seperti urutan 01–13 di bawah):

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
| `20261204000009-m00-pengumuman-draf` (PR #46) | `announcements.published_at` boleh NULL (NULL = draf) + indeks parsial daftar terbit. Sudah dijalankan di `ta_paperless` dan `ta_paperless_test`; naik/turun/naik bersih. Anggota tim lain perlu `npm run db:migrate` dan `db:migrate:test` |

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

**Realisasi Sprint 4** (semua di `main`; dicek 5 Des 2026):

| Urutan | Fitur | Status | Yang sudah ada / yang kurang |
|---|---|---|---|
| 1 | Shared M00-12 | 🟡 | PR #21: HTTPS/HSTS nonaktif, CORS, limiter `web`, stack route. `feat/m1-auth`: cek akun aktif (`EnsureAccountIsActive`, §18.1 langkah 2) dan paksa ganti kata sandi di stack `WEB`/`API`; `role:*` diuji (Dosen → 403 di route `role:baaf`). Sisa: uji CSRF 419 manual (Pest melewati CSRF) |
| 2 | Auth M00-01, -02, -10, -15 | ✅ PR #31 | `feat/m1-auth`: login web Fortify (halaman FITE), `POST /auth/login` (sesi SPA), `POST /auth/tokens` (`modul1:*`/`modul2:*`), `DELETE /auth/tokens/current`, `POST /auth/logout`, `GET /me` (+ `menus[]`, kelompok MHS), `PUT /me/password`, `/profil`, `/profil/kata-sandi`, paksa ganti kata sandi sementara, akun nonaktif ditolak, limiter `login` 5/menit. 33 tes lolos |
| 3 | MasterData M00-04 | ✅ PR #33 | `feat/m1-master-data`: `GET /study-programs`, CRUD `/academic-periods` (+ `activate` 409 bila sudah ada periode aktif, `deactivate`, hapus 409 bila dipakai/aktif), CRUD `/rooms` (+ `PATCH status`), `DatabaseRoomReader` (kontrak `RoomReader`), halaman Livewire `/master/periode` dan `/master/ruangan`. 22 tes lolos |
| 4 | UserManagement M00-03 | 🟡 API ✅ (PR #22), UI di branch | 13 endpoint `/admin/*` (CRUD akun, status, peran, reset password, `coordinator-holders`, impor Excel + template + unduh kredensial sekali), `UserManagementPolicy`, `ProcessUserImport`, `App\Shared\Spreadsheet`. Halaman Livewire kelola akun/impor/pemegang Koordinator ada di `origin/feat/m1-kelola-akun-ui` (Kifran, belum PR, M25); menu BAAF "Kelola Akun" (`m1.akun.index`) masih redup. Menyimpang dari Route API: M17, M19, M20 |
| 5 | Timeline M01-03 | 🟡 API ✅ (PR #22) | `/timeline`, `/timelines`, CRUD kegiatan, impor .xlsx/.csv + template, `WindowService` (`TimelineWindowService` asli), `WeekCalendar`. Belum ada halaman web `/timeline` dan `/konfigurasi/{prodi}/{periode}/timeline` |
| 6 | Configuration M01-01, -02 | 🟡 API ✅ (PR #22) | `GET/PUT profile`, CRUD tahap + urutan + status + rantai approval, `SnapshotConfigurationReader`, `SnapshotBuilder`, `StageDirectoryService`, versi konfigurasi. Belum ada halaman `/konfigurasi/{prodi}` (profil) dan `/konfigurasi/{prodi}/{periode}/tahapan`; menu Koordinator "Konfigurasi" (`m1.konfigurasi.index`) masih redup |
| 7 | Grouping M03-02, -10 | ✅ PR #34 | `feat/m1-grouping`: `GET /groups` (+ filter `period_id`, `supervisor_id`), `GET /groups/next-name`, `GET /groups/available-students`, `POST /groups`, `GET`/`PUT`/`DELETE /groups/{group}`; nama `TA<kode>-<n>` + kode resmi dari `group_code_format`; anggota dari `EligibilityStatusReader` asli (bukan seeder); `config_snapshot` dari `ConfigurationSnapshotBuilder`; `DatabaseGroupAccessGate` (kontrak publik, asli = Fake pada data contoh); binding `{group}` §2.5; halaman Livewire `/kelompok` dan `/kelompok/buat`. 22 tes lolos. Belum: filter `stage_id`, ubah kelompok lewat UI |
| 8 | Titles M03-03, -04 | ✅ PR #36 | `feat/m1-titles`. Titles: `GET`/`POST /groups/{group}/title-proposals` (satu usulan aktif, 409), `GET /title-proposals` (dosen, tanpa identitas kelompok, AC5), `GET /title-proposals/{id}`, `claim` (`FOR UPDATE`, 409), `decline` (alasan wajib), `GET /supervisor-validations`, `approve-supervisor` (pengambil → Pembimbing 1 + Pembimbing 2 opsional + judul kelompok dalam satu transaksi), `reject-supervisor` (catatan wajib, kembali `pending_lecturer`). Grouping: `PUT /groups/{group}/supervisors`, `POST /groups/{group}/supervisors/publish` (tahap c + notifikasi), `GET /supervisor-mappings`, `POST /supervisor-mappings/publish`; kontrak internal `SupervisorAssignmentService`, `GroupTitleWriter`, `GroupReader`. Halaman `/kelompok/{group}/judul`, `/usulan-judul`, `/penetapan-pembimbing`, tombol publikasi di `/kelompok`. 16 tes lolos. Belum: berkas proposal singkat (Files S5), kuota dosen (M03-06) |
| 9 | Workspace M03-11 (a–b) | ✅ PR #39 | `feat/m1-workspace`: `GET /groups/{group}/workspace` (tahap ruang a–b–c dari `room_stage`, anggota, pembimbing/penguji, usulan judul aktif, kemajuan penilaian dari `AssessmentStatusProvider`, `features[]` terbuka/terkunci + alasan), `GET /me/group`, halaman `/kelompok/{group}` dan `/kelompok-saya` (menu Mahasiswa "Kelompok Saya"). Penguji hanya melihat judul, dokumen, jadwal sidang (AC5). Fitur S5–S6 otomatis terbuka begitu route-nya terdaftar. Kontrak internal baru `TitleProposalReader` (Titles). 11 tes lolos |
| 10 | Dashboard M00-14 | ✅ PR #42 | `feat/m1-dashboard`: `GET /api/v1/dashboard` + halaman `/dashboard` (`/` dan `/beranda` diarahkan ke sini). MHS: kartu kelompok (tahap ruang, anggota, pembimbing) + kemajuan penilaian Modul 2 (`AssessmentStatusProvider`); DSN: jumlah kelompok bimbingan/uji, daftar kelompok + tautan ruang, usulan judul menunggu dosen; KOOR: antrean (pendaftaran menunggu verifikasi, mahasiswa Layak belum berkelompok, usulan menunggu validasi, kelompok siap dipublikasikan); BAAF: ringkasan lintas prodi, akun nonaktif, ruangan aktif. Semua: periode aktif, timeline prodi (berlangsung + akan datang, maks. 4), pengingat kata sandi. Data contoh `BerandaDemo` dihapus. Kontrak internal baru `RegistrationQueueReader` (Registration) + `TitleProposalReader::countByStatus`. 11 tes lolos. Pengumuman Beranda terisi lewat `AnnouncementFeed` sejak PR #46 |
| (S5, lebih awal) | Registration verifikasi Koordinator (T4-37, bagian M02) | ✅ | `GET registrations`, `GET registrations/{id}`, `POST registrations/{id}/verify`, `RegistrationPolicy`, `ProofFileAccess`, `EligibilityStatusService`. Sisa M01-05, M02-01, -02, -04 diselesaikan di S5 (`feat/m1-registration`, lihat §4.3); notifikasi keputusan kini lewat `NotificationService` asli |

Kontrak publik yang sudah berganti ke implementasi asli di S4: `PeriodReader`, `RoomReader` (PR #33), `ConfigurationReader` (bagian stages/snapshot), `TimelineWindowService`, `GroupAccessGate` (PR #34). Kontrak internal baru: `SupervisorAssignmentService`, `GroupTitleWriter`, `GroupReader` (disediakan Grouping, dipakai Titles; PR #36) `TitleProposalReader` (disediakan Titles, dipakai Workspace dan Dashboard; PR #39, + `countByStatus` di `feat/m1-dashboard`), dan `RegistrationQueueReader` (disediakan Registration, dipakai Dashboard; `feat/m1-dashboard`).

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

**Realisasi Sprint 5 per 5 Desember 2026** (14 dari 19 FR Must):

| Urutan | Fitur | Status | Yang sudah ada / yang kurang |
|---|---|---|---|
| 1 | Files M00-05, M05-05 | ✅ PR #44 | `feat/m1-files`: `DatabaseFileStorageService` (disk privat `modul1/files`, rule `ValidUploadedFile` = ekstensi + MIME asli + ukuran, SHA-256, nama `NIM_Tahap_Jenis_vN`, versi + `replace` dengan kunci advisory), `DatabaseFileAccessService` (resolver bertag `modul1.file_access`, 404 bila tidak dikenali, 403 bila ditolak/akun nonaktif, signed URL 5 menit), `GET /files/{file}`, `POST /files/{file}/download-url`, `POST /files/{file}/preview-url`, `/file/{file}/unduh` dan `/file/{file}/pratinjau` (`signed` + `auth`, hak dan checksum dicek ulang), komponen `<livewire:modul1-files::file-link>`, `files:prune-orphans` (harian). 24 tes lolos. Sisa: resolver di fitur pemilik file lain, tes kontrak asli vs Fake (S-8.7) |
| 2 | Notifications M00-07 | ✅ PR #45 | `feat/m1-notifications` (cabang dari `feat/m1-files`): `DatabaseNotificationService` (penerima dihitung saat dipanggil, baris ditulis `DB::afterCommit`; transaksi batal = tanpa notifikasi; hanya akun aktif; `dedupeKey` per penerima dengan kunci advisory; `notifyGroup` per peran lewat `GroupAccessGate`, pembimbing hanya setelah publikasi), `GET /notifications` (+ `unread=1`, `target_url` dihitung dari `route_name` saat dibaca, `null` bila rute belum ada), `GET /notifications/unread-count`, `POST /notifications/{notification}/read` (milik orang lain 403), `POST /notifications/read-all`, halaman `/notifikasi` (Livewire, filter belum dibaca), lonceng di header (`wire:poll.30s.visible`, 5 terbaru, tandai semua dibaca). 16 tes lolos. Pengirim yang sudah ada (Titles, Grouping, Registration) kini menulis notifikasi asli |
| 3 | Announcements M00-08, -13 | ✅ PR #46 | `feat/m1-announcements` (cabang dari `feat/m1-notifications`): migrasi baru `09-m00-pengumuman-draf` (`published_at` NULL = draf). `AnnouncementManager` (pembuat Koordinator/BAAF aktif; kategori Koordinator `coordinator`/`info`, BAAF `fite`/`baaf`/`info`; Koordinator hanya menargetkan prodinya; isi teks polos; terbit 422 bila judul/isi kosong atau Exp. Date lewat; hanya pembuat yang mengubah/menghapus/menerbitkan/menyematkan; notifikasi ke akun aktif di target saat terbit), `AnnouncementAudience` (terbit + belum lewat Exp. Date + target prodi; BAAF lintas prodi; di luar target 403, draf orang lain 404; disematkan di atas), lampiran PDF ≤ 10 MB lewat `FileStorageService` + resolver `AttachmentFileAccess`, `DatabaseAnnouncementService` (kontrak publik), kontrak internal `AnnouncementFeed` → Beranda. API `/announcements*` (9 endpoint), halaman `/pengumuman`, `/pengumuman/{announcement}`, `/kelola/pengumuman`. 20 tes lolos |
| 4 | Configuration M01-04, M04-10 | ✅ PR #47 | `feat/m1-configuration-docs-templates` (cabang dari `feat/m1-announcements`). M01-04: `RequiredDocumentService` (nama unik per tahap, format dari daftar `ValidUploadedFile`, ukuran 1–100 MB, cakupan per kelompok/per mahasiswa, batas Turnitin/GenAI 0–100, versi konfigurasi naik, hapus 409 bila periode sudah punya kelompok/unggahan → nonaktifkan), `GET/POST CP/stages/{stage}/required-documents`, `GET CP/required-documents`, `PUT/DELETE CP/required-documents/{requiredDocument}`; checklist bisa dibaca MHS/DSN prodinya. M04-10: `FormTemplateService` (DOC/DOCX asli ≤ 5 MB lewat `FileStorageService`, versi baru menggantikan yang aktif), `GET/POST CP/form-templates`, `GET /form-templates` (`available:false` bila belum ada), `POST /form-templates/{formTemplate}/download-url`, resolver `FormTemplateFileAccess`. Halaman `/konfigurasi/{studyProgram}/{period}/dokumen-wajib`, `.../template-form`, `/kelompok/{group}/template` (membuka fitur Template form di ruang kelompok) + pintu menu `/konfigurasi/dokumen-wajib`, `/konfigurasi/template-form`. 14 tes lolos |
| 5 | Registration M01-05, M02-01…04 | ✅ PR #50 | `feat/m1-registration` (cabang dari `feat/m1-configuration-docs-templates`). M01-05: `EligibilityRequirementService` (`number`/`letter`/`file_only`, alternatif setara `[{name, min_value}]` mis. TOEFL/IELTS, nama unik, nonaktifkan per periode, hapus 409 bila dipakai), `CP/eligibility-requirements` (GET/POST/PUT/DELETE/PATCH status). M02-01/-02/-04: `StudentRegistrationService` (draf satu per periode, item tersinkron dengan syarat aktif, isian tervalidasi per tipe, bukti PDF/JPG/PNG ≤ 5 MB lewat `FileStorageService`, ajukan 422 bila item wajib kosong, ajukan ulang 422 bila item bertanda belum diganti, riwayat `created/submitted/decided/resubmitted`, notifikasi Koordinator), `RegistrationWindow` (R7 dari kegiatan timeline "Pendaftaran…"), `GET /me/registration`, `POST /registrations`, `PUT`, `evidences`, `submit`, `resubmit`, `history`. Halaman `/pendaftaran`, `/pendaftaran/riwayat`, `/verifikasi-kelayakan`, `/verifikasi-kelayakan/{registration}`, `/konfigurasi/{prodi}/{periode}/syarat-kelayakan`. 16 tes baru lolos |
| 5 | Grading M01-06 | ✅ kode + tes, belum di-commit/PR | `feat/m1-grading` (cabang dari `feat/m1-documents`). `AssessmentComponentService`: pohon komponen per fase (tahap di URL menentukan fase; tahap sefase berbagi pohon), maks. 3 tingkat, simpan sekaligus (node ber-`id` diperbarui, tanpa `id` dibuat, tidak dikirim dihapus), total bobot tiap tingkat = 100% → 422 + `mismatches` (selisih), porsi penilai = 100% (daun tanpa porsi otomatis 100% penanggung jawab), rubrik `{label, description?, max_score}`, versi konfigurasi naik lewat event `GradingConfigChanged` (kiriman sama tidak menaikkan versi), hapus komponen 409 bila periode sudah punya kelompok/nilai. `GET/PUT CP/stages/{stage}/assessment-components` (KOOR ubah, BAAF lihat). Kontrak internal `DatabaseGradingConfigReader` → snapshot kelompok (komponen + skala + klasifikasi apa adanya). Halaman `/konfigurasi/{prodi}/{periode}/penilaian` + pintu `/konfigurasi/penilaian`. 11 tes lolos |
| 7 | Grouping M03-12 + kontrak penguji (+ M03-13 Should) | ✅ PR #51 | `feat/m1-grouping-examiners` (cabang dari `feat/m1-registration`). Kontrak publik asli untuk Modul 2: `DatabaseExaminerCandidateProvider` (dosen aktif prodi tanpa pembimbing, urut nama, beban uji) dan `DatabaseExaminerAssignmentService` (aktor Koordinator prodi, 422 penguji sama/bukan dosen aktif prodi, 409 BR-33 dan sebelum publikasi, penugasan lama dinonaktifkan, notifikasi penguji). M03-12: `GET /lecturer/supervised-groups` + `/anak-bimbingan`. M03-13: `GET /lecturer/examined-groups` (baca saja, kosong + pesan, tulis 405) + `/anak-penguji`; menu Anak penguji hanya tampil bila ada penugasan (kunci `can` di `Menu`). 13 tes lolos |
| 8 | Workspace M03-11 (tahap c) | 🟡 sebagian | Fitur yang sudah terbuka otomatis di tahap c: Template form (PR #47), Dokumen dan Similarity (`feat/m1-documents`). Menunggu rute Guidance (`m1.groups.sessions`, `.moms`, `.guidance-forms`), WeeklyReports (`.weekly-reports`), Readiness (`.readiness`) dan ringkasan isinya |
| 9 | Guidance M04-01, -02, -03 | ⬜ belum | Fitur `Guidance` kosong; tabel `guidance_schedules`, `minutes_of_meetings`, `mom_attendances` siap; template MoM (M04-10) sudah ada. Terblokir keputusan Q-19 |
| 10 | WeeklyReports M04-12, -13 | ⬜ belum | Fitur `WeeklyReports` kosong; tabel `weekly_activity_reports`, `la_feedbacks` siap; template LA sudah ada. Menunggu Guidance dan Q-20 |

**Kontrak publik yang harus asli di S5:** `FileStorageService` ✅, `FileAccessService` ✅ (PR #44), `NotificationService` ✅ (PR #45), `AnnouncementService` ✅ (PR #46), `ConfigurationReader` (dokumen wajib ✅ PR #47; komponen, bobot, porsi, rubrik ✅ di `feat/m1-grading`; skala nilai + klasifikasi lewat M01-07 ✅ di `feat/m1-grade-scale`), `ExaminerCandidateProvider` ✅, `ExaminerAssignmentService` ✅ (PR #51).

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

**Realisasi Sprint 6 per 5 Desember 2026** (5 dari 12 FR Must):

| Urutan | Fitur | Status | Yang sudah ada / yang kurang |
|---|---|---|---|
| 4 | Documents M05-01, -03, -04 | ✅ kode + tes, belum di-commit/PR | `feat/m1-documents` (dari `main` `e3ac913`). `DocumentSubmissionService` (checklist per kelompok/per mahasiswa, unggah/unggah ulang oleh anggota dengan validasi dari dokumen wajib, jendela timeline tahap R7, 409 sebelum publikasi pembimbing dan setelah disetujui, review pembimbing dengan komentar wajib untuk revisi), `SimilarityService` (persentase + bukti, `exceeds_limit` + notifikasi pembimbing, satu hasil per dokumen kecuali ditolak, validasi Koordinator prodi dengan catatan wajib saat tolak), `DatabaseDocumentReader` (kontrak publik), resolver `DocumentFileAccess`. 8 endpoint `/groups/{group}/stages/{stage}/documents`, `/document-submissions/*`, `/groups/{group}/similarity-checks`, `/similarity-checks/{id}/validate`; halaman `/kelompok/{group}/dokumen`, `/dokumen/{id}`, `/similarity` (membuka fitur Dokumen dan Similarity di ruang kelompok). 13 tes lolos |
| 1 | Grading M01-07 | ✅ kode + tes, di-push (`a9f91d5`), PR belum tercatat | `feat/m1-grade-scale` (cabang dari `feat/m1-grading`). `GradeScaleService`: rentang huruf (unik, maks. 2 karakter, bobot 0–4, 0–100 inklusif 2 desimal) harus menutup 0–100 tanpa celah/tumpang tindih (rentang berikutnya mulai tepat +0,01) → 422 + `issues` (`start`/`end`/`gap`/`overlap`), bobot huruf tidak boleh turun, tepat satu minimum lulus, paling banyak satu huruf maks. jendela Tambahan; klasifikasi hasil (nama unik, urutan = urutan daftar, per `id` diperbarui, hapus 409 bila periode punya kelompok/keputusan sidang); disimpan sekaligus, versi naik lewat `GradingConfigChanged`. `GET/PUT CP/grade-scale` (KOOR ubah, BAAF lihat). Halaman `/konfigurasi/{prodi}/{periode}/skala-nilai` (tombol "Pakai skala S1IF") + pintu `/konfigurasi/skala-nilai`. Snapshot kelompok kini memuat skala + klasifikasi (`gradeFor` asli). 9 tes lolos |
| 7 | Grouping M03-07 | ✅ kode + tes, belum di-commit/PR | `feat/m1-supervisor-sk` (cabang dari `feat/m1-grade-scale`). `SupervisorSkExport`: satu baris per mahasiswa anggota aktif (kode/nama kelompok, NIM, nama, kelas, judul, NIP/kode + nama Pembimbing 1 dan 2) untuk kelompok yang pembimbingnya dipublikasikan dan punya Pembimbing 1 serta anggota; sisanya dilewati dengan alasan dan dilaporkan di header `X-Skipped-Groups` (kode kelompok, koma) + `X-Exported-Groups`. Koordinator: periode prodinya (default periode aktif), prodi lain 403; BAAF: semua prodi, `period_id` wajib (422); periode tidak ada 404; tanpa kelompok siap 409 `no_published_groups`. `GET /exports/supervisor-sk` (ability `exportSk`), halaman `/sk-pembimbing` (pratinjau, kelompok dilewati, unduh lewat `/sk-pembimbing/unduh`, tautan ke Kelola Pengumuman untuk menerbitkan SK PDF). 5 tes lolos |
| 2, 3, 5, 6, 8 | Guidance M04-05/-07, WeeklyReports M04-06/-14, Readiness M05-08, Monitoring M04-08, Shared M00-11 | ⬜ belum | Lihat §11.2 untuk syarat mulai masing-masing |

**Kontrak publik yang harus asli di S6:** `DocumentReader` ✅ (`feat/m1-documents`), `ReadinessService`, `ProgressReader`. Modul 1 mulai membaca `AssessmentStatusProvider` asli dari Kelompok 5 bila sudah tersedia.

### 4.5 Backlog Should (dikerjakan bila Must sprint itu sudah selesai)

| FR | Fitur | Isi | Saran waktu |
|---|---|---|---|
| M03-13 | Grouping | Menu Anak penguji (baca saja). ✅ PR #51 (bersama M03-12) | — |
| M03-06 | Grouping | Beban bimbingan dosen + peringatan kuota | S5 |
| M04-15 | WeeklyReports, Monitoring | Pengaturan tenggat LA, pengingat terjadwal `la:send-reminders`, LA belum masuk | S6 |
| M05-06 | Files | Pratinjau PDF inline. 🟡 Backend + tombol `file-link :preview` (PR #44) sudah dipakai di pengumuman, pendaftaran, verifikasi, dokumen; sisa penampil PDF tersemat di halaman (bukan tab baru) | S6 |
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

| Kapan | Modul 1 menyerahkan | Status (5 Des) | Modul 1 menerima |
|---|---|---|---|
| Awal S4 | Tag `contracts-v1.0.0` + Fake + `SampleData`; skema bersama | 🟡 Kontrak, Fake, skema di `main`; tag belum (S-12.3, menunggu S-8.4) | Konfirmasi K5 tidak memakai spatie *teams* |
| S4 | Auth, ability `modul2:*`, Configuration (tahap/timeline), Grouping + pembimbing | ✅ | — |
| S5 | Files, Notifications, Announcements, dokumen wajib, `ExaminerCandidateProvider`, `ExaminerAssignmentService` | ✅ (PR #44–#47, #51) | — |
| S5 | Bobot/rubrik (`ConfigurationReader` lewat Grading M01-06), seed skala nilai | ✅ Bobot/porsi/rubrik di `feat/m1-grading` (di-push, PR belum tercatat); skala nilai + klasifikasi hasil di `feat/m1-grade-scale` (di-push, PR belum tercatat), dengan templat S1IF di halaman. Data contoh `ContractSampleSeeder` tetap memakai skala lamanya | — |
| S6 | `DocumentReader` | ✅ di `feat/m1-documents` (di-push, PR belum tercatat) | — |
| S6 | `ReadinessService`, `ProgressReader` (bimbingan valid) | ⬜ Belum (butuh Guidance, WeeklyReports) | `AssessmentStatusProvider` asli (belum ada, M26) |

Perilaku asli yang berbeda dari Fake dan perlu dikabarkan ke Kelompok 5: penetapan penguji ditolak 409 sebelum pembimbing dipublikasikan; `AnnouncementService::publish` oleh Koordinator dengan `studyProgramIds` kosong otomatis ke prodinya; `activeExaminingCount` menghitung lintas periode.

---

## 8. Pertanyaan terbuka yang memblokir

| ID | Pertanyaan | Memblokir | Siapa memutuskan |
|---|---|---|---|
| Q-B1 | ✅ **Terjawab di migrasi** (3 Des): `student`, `lecturer`, `coordinator`, `baaf`, `service`. Tinggal dicatat di `ERD.md` (M16) | — | SA Kelompok 4 |
| Q-B2 | ✅ **Terjawab di migrasi** (3 Des): `academic_periods.status` = `draft`/`active`/`inactive`; `ta_registrations.status` = `draft`/`pending`/`eligible`/`needs_fix`/`ineligible`. Perlu konfirmasi Rachel bahwa sesuai ERD v1.8.1 | — | SA Kelompok 4 |
| Q-05 | Tanggal Sprint 4–7 dan presentasi; sprint berjalan saat ini | Penjadwalan rencana ini | PM |
| Q-13 | Paket GitHub (CODEOWNERS/proteksi branch di repo private) | S-12.2 | PM |
| Q-14 | Daftar data sensitif yang dienkripsi | M00-11, demo S7 | Tim + dosen Kriptografi |
| Q-15 | Koordinator membuka semua ruang kelompok prodinya; pengelola template hanya Koordinator (diimplementasikan demikian di PR #47; BAAF hanya melihat/mengunduh) | Workspace, Configuration | Klien (konfirmasi) |
| Q-19 | Cara menghitung bimbingan valid; batas mundur MoM 7 hari | Guidance | Klien |
| Q-20 | Tenggat default LA | WeeklyReports | Klien |
| — | Endpoint `coordinator-holders` dipakai atau cukup pola nonaktifkan + buat akun baru | UserManagement | Kelompok 4 |
| — | Impor pengguna lewat antrean (perlu worker `queue:work` di Docker Compose) | UserManagement | Kelompok 4 |
| Q-16 | Aturan pengumuman: kategori per pembuat (Koordinator `coordinator`/`info`, BAAF `fite`/`baaf`/`info`), Koordinator hanya ke prodinya, tempat terbit bawaan `Sitoluama` (tafsiran di PR #46) | Announcements | Klien + Amos |
| Q-24 | Jendela pendaftaran TA: konvensi kegiatan timeline bernama "Pendaftaran…" (PR #50) atau penanda khusus; ajukan ulang dibatasi jendela atau tidak | Registration, Timeline | Koordinator + Thimoty |
| Q-25 | Skala nilai huruf syarat kelayakan `A, AB, B, BC, C, D, E` berlaku untuk semua prodi? | Registration | Rachel / klien |
| Q-26 | Hasil similarity yang ditolak Koordinator boleh dikirim ulang (implementasi `feat/m1-documents`)? Dokumen yang sudah disetujui boleh dibuka ulang pembimbing? | Documents | Klien |
| Q-29 | Kolom data SK Pembimbing (kini: kode/nama kelompok, NIM, nama, kelas, judul, NIP/kode + nama Pembimbing 1 dan 2) sesuai format BAAF/Dekan? Kelompok tanpa judul tetap ikut (judul kosong) atau dilewati? | Grouping M03-07 | Klien + BAAF |
| Q-28 | Skala S1IF: huruf minimum lulus dan huruf maks. jendela Tambahan = C (mengikuti data contoh seeder), padahal AC-F08.6-02 menyarankan Tidak Lulus di bawah 57 (BC)? Konvensi batas +0,01 cukup, mengingat `gradeFor` memakai nilai tanpa pembulatan (nilai 79,495 tidak punya huruf)? | Grading, Modul 2 (F10.3) | Rachel + Kelompok 5 |
| Q-27 | Komponen penilaian diikat per fase (skema tanpa `stage_id`), jadi Seminar Proposal dan Sidang TA-I berbagi pohon; cukup, atau perlu `stage_id`? Jumlah `max_score` rubrik harus 100? Perlu kolom urutan komponen (kini urut id)? | Grading, Modul 2 (F08) | Rachel + Kelompok 5 |

---

## 9. Langkah berikutnya (minggu ini)

1. **PR `feat/m1-documents`** (sudah di-push; M05-01, -03, -04; label `ack:k5` karena `DocumentReader` dipakai Modul 2).
2. **PR `feat/m1-grading`** (M01-06, sudah di-push; label `ack:k5` karena bobot/rubrik dibaca Modul 2 lewat `ConfigurationReader`), lalu **PR `feat/m1-grade-scale`** (M01-07, sudah di-push; `ack:k5`); kabarkan Q-27 dan Q-28 ke Kelompok 5. **Commit + PR `feat/m1-supervisor-sk`** (M03-07); Q-29 ke klien.
3. **Putuskan Q-19 dan Q-20** (Rachel + klien), lalu **Guidance M04-01…03** dan **WeeklyReports M04-12…13** (Thimoty). Keduanya membuka Workspace tahap c, Readiness, dan Monitoring.
4. **Kifran: rebase dan PR** `feat/m1-kelola-akun-ui` dan `feat/m1-ui-figma` ke `main` (M25); lanjutkan halaman yang belum ada: profil/tahapan konfigurasi, timeline.
5. **Rapikan Pint (M13)** dalam satu PR `chore/pint` supaya CI bisa dipasang.
6. **Miftahul: Fase 8** (`tests/Pest.php`, tes Arch R1/R4/R11, kunci permukaan kontrak, tes kontrak asli vs Fake untuk kontrak yang sudah asli; M12, M23), lalu CI (S-11.4).
7. **Rachel:** `ERD.md` v1.8.2 (M16) dan Route API v3.1 (M17 + M24).
8. **Eliza:** default branch `main` (M8), label, tag `contracts-v1.0.0` setelah S-8.4; jadwal Sprint 6–7 (Q-05).
9. **Bona:** uji CSRF manual (M00-12), `scripts/dev.ps1` + README (S-11.1, S-11.2, M22), review `feat/m1-supervisor-sk` (Grouping M03-07).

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
| S5 | Grading M01-06 | Thimoty | Kifran | Dikerjakan di `feat/m1-grading` (5 Des); halaman Livewire dasar sudah ada, Kifran/Amos menyesuaikan ke Figma |
| S5 | Registration M01-05, M02-01…04 | Thimoty | Kifran | |
| S5 | Grouping M03-12 + kontrak penguji | Bona | Kifran | PR berlabel `ack:k5` |
| S5 | Workspace M03-11 (c) | Bona | Kifran | |
| S5 | Guidance M04-01, -02, -03 | Thimoty | Kifran | Rachel: Q-19 |
| S5 | WeeklyReports M04-12, -13 | Thimoty | Kifran | Rachel: Q-20 |
| S6 | Grading M01-07 | Thimoty | Kifran | Dikerjakan di `feat/m1-grade-scale` (5 Des); halaman Livewire dasar sudah ada, Kifran/Amos menyesuaikan ke Figma |
| S6 | Guidance M04-05, -07 | Thimoty | Kifran | |
| S6 | WeeklyReports M04-06, -14 | Thimoty | Kifran | |
| S6 | Documents M05-01, -03, -04 | Thimoty | Kifran | Dikerjakan Bona di `feat/m1-documents` (5 Des); review Thimoty |
| S6 | Readiness M05-08 | Bona | — | Kontrak untuk K5 |
| S6 | Monitoring M04-08 | Bona | Kifran | |
| S6 | Grouping M03-07 (ekspor SK) | Bona | Kifran | Dikerjakan di `feat/m1-supervisor-sk` (5 Des); review Bona. Halaman Livewire dasar sudah ada, menu belum |
| S6 | Shared M00-11 (HTTPS, enkripsi) | Bona | — | Eliza: Q-14 |
| S7 | T-7.1 demo kriptografi | Bona | — | Seluruh tim |
| S7 | T-7.2 uji beban, T-7.4 Lighthouse | Miftahul | Kifran | |
| S7 | T-7.3 usability | Amos | Miftahul | |
| S7 | T-7.5 uji integrasi dengan K5 | Eliza | Seluruh tim | |
| S7 | T-7.6 deployment | Bona | Thimoty | |

Backlog Should (§4.5) diambil oleh PJ fitur yang sama setelah Must di sprint itu selesai.

---

## 11. Status kesiapan tugas

Dicek terhadap repo pada 5 Desember 2026 (`main` `e3ac913` + branch kerja `feat/m1-documents`, `feat/m1-grading`, `feat/m1-grade-scale`, dan `feat/m1-supervisor-sk`).

Legenda: 🟢 **Siap dikerjakan** (semua dependensi terpenuhi) · 🟡 **Siap sebagian** (bisa mulai, tapi ada bagian yang menunggu) · 🔴 **Terblokir** (menunggu tugas/keputusan lain) · ✅ **Selesai**.

Catatan verifikasi: status ✅ hanya dipakai bila buktinya ada di repo dan tesnya lolos. Seluruh suite pada 5 Des 2026: 462 tes non-`slow` lolos di PostgreSQL 17.

Perubahan sejak versi 0.3: PR #27–#51 digabung (Tahap A kecuali Fase 8/11/12, seluruh Sprint 4, 13 FR Sprint 5); M4 dan M18 selesai; ditemukan M22–M26 dan Q-16, Q-24–Q-26.

### 11.1 Tahap A

| Tugas | PJ | Status | Menunggu / catatan |
|---|---|---|---|
| S-0.1 | Bona | ✅ | — |
| M10 `UserFactory.php` | Bona | ✅ | Selesai di PR #22 |
| S-0.2 | Rachel | 🟡 | `docs/ref/` berisi Spesifikasi Kontrak v1.0 dan Perubahan ERD v1.8 (cukup untuk Fase 7). Sisa: Keputusan Struktur Repo, SRS Rev30Nov dalam Markdown |
| Fase 5 | Bona | ✅ | — |
| Fase 6 | Bona | ✅ | — (PR #18) |
| Fase 7 S-7.1, S-7.2 | Thimoty | ✅ | 62/62 berkas, digabung di PR #28 |
| Fase 7 S-7.3 (Fake, `SampleData`) | Thimoty | ✅ | PR #29 |
| Fase 8 S-8.1, S-8.5 | Miftahul | 🟢 | — (putuskan pola `uses()` bersama Kelompok 5, M12) |
| Fase 8 S-8.2 | Miftahul | 🟢 | — (tidak ada impor lintas fitur yang terlihat; jalankan untuk memastikan) |
| Fase 8 S-8.3, S-8.4 | Miftahul | 🟢 | Kontrak lengkap di `main`; kunci permukaan bisa dibuat untuk seluruh kontrak (prasyarat tag S-12.3) |
| Fase 8 S-8.6 | Miftahul | ✅ | plugin-arch 4.0.2 ikut Pest |
| Fase 8 S-8.7 | Miftahul | 🟢 | 11 kontrak kini asli penuh; ubah `FakeSampleScenarioTest` ke pola `->with([\'fake\', \'real\'])` §5.4 (M23) |
| Fase 9 S-9.1, S-9.3 | Kifran | ✅ | PR #20 |
| Fase 9 S-9.2 porting layout | Kifran | ✅ | PR #27 |
| Fase 10 S-10.1 s.d. S-10.3 | Thimoty | ✅ | PR #22 |
| Fase 10 S-10.4 | Thimoty | ✅ | Terverifikasi di PostgreSQL 17 (M14, M15); review ERD oleh Rachel masih terbuka (M16) |
| Fase 10 S-10.5 | Thimoty | ✅ | PR #30 |
| Fase 10 S-10.6 seeder | Thimoty | ✅ | PR #30 |
| M13 rapikan Pint | Thimoty | 🟢 | 27 berkas lama; lakukan di branch `chore/pint` terpisah |
| M14 verifikasi tes Modul 1 | Thimoty + Miftahul | ✅ | 41 tes lolos di PostgreSQL 17 |
| M16 `ERD.md` v1.8.1, M17 Route API v3.1 | Rachel | 🟢 | — |
| S-11.1, S-11.2 | Bona | 🟢 | README masih bawaan Laravel; `dev.ps1` juga menyalakan Docker (M22) |
| S-11.3 | Rachel | 🟡 | ADR, `SCHEMA.md`, melengkapi `ARCHITECTURE.md`, `CHANGELOG-kontrak.md` (kontrak sudah lengkap) |
| S-11.4 | Miftahul | 🟡 | Template PR/CODEOWNERS sekarang; CI menunggu Fase 8 dan M13 |
| S-12.1, S-12.2 | Eliza | 🟡 | Label dan default branch (M8) bisa sekarang; proteksi branch menunggu Q-13 |
| S-12.3 tag kontrak | Eliza | 🔴 | S-8.4 (kunci permukaan) |

### 11.2 Tahap B

Semua tabel Modul 1 sudah ada di skema dan terverifikasi, jadi migrasi tidak menghalangi fitur. Penghalang yang tersisa adalah dependensi antarfitur dan keputusan klien (Q-19, Q-20, Q-14).

| Sprint | Fitur / FR | Status | Catatan / syarat mulai |
|---|---|---|---|
| S4 | Shared M00-12 | 🟡 | PR #21 + `feat/m1-auth` (akun aktif, `role:*` diuji). Sisa: uji CSRF 419 manual pada form login |
| S4 | Auth M00-01, -02, -10, -15 | ✅ | Di `main` (PR #31), 33 tes lolos. Lihat `build-tracker.md` |
| S4 | MasterData M00-04 | ✅ | Di `main` (PR #33), 22 tes lolos; `RoomReader` asli = Fake pada data contoh. Lihat `build-tracker.md` |
| S4 | UserManagement M00-03 | 🟡 | API di `main`, tes lolos. UI di `origin/feat/m1-kelola-akun-ui` (belum PR, M25). Tindak lanjut: M17, M19 (worker antrean), M20 |
| S4 | Timeline M01-03 | 🟡 | API di `main`, tes lolos; halaman web belum |
| S4 | Configuration M01-01, -02 | 🟡 | API di `main`, tes lolos; halaman profil dan tahapan belum. Rachel memvalidasi aturan prodi |
| S4 | Grouping M03-02, -10 | ✅ | Di `main` (PR #34), 22 tes lolos; `GroupAccessGate` asli = Fake pada data contoh. Lihat `build-tracker.md` |
| S4 | Titles M03-03, -04 | ✅ | Di `main` (PR #36), 16 tes lolos. Lihat `build-tracker.md` |
| S4 | Workspace M03-11 (a–b) | ✅ | Di `main` (PR #39), 11 tes lolos. Lihat `build-tracker.md` |
| S4 | Dashboard M00-14 | ✅ | Di `main` (PR #42), pengumuman Beranda lewat `AnnouncementFeed` (PR #46). Lihat `build-tracker.md` |
| S5 | Files M00-05, M05-05 | ✅ | Di `main` (PR #44), 24 tes lolos; kedua kontrak publik asli. Lihat `build-tracker.md` |
| S5 | Notifications M00-07 | ✅ | Di `main` (PR #45), 16 tes lolos; `NotificationService` asli. Lihat `build-tracker.md` |
| S5 | Announcements M00-08, -13 | ✅ | Di `main` (PR #46), 20 tes lolos; `AnnouncementService` asli + migrasi `09`. Lihat `build-tracker.md` |
| S5 | Configuration M01-04, M04-10 | ✅ | Di `main` (PR #47), 14 tes lolos; resolver `FormTemplateFileAccess`. Lihat `build-tracker.md` |
| S5 | Grading M01-06 | ✅ | Selesai di `feat/m1-grading` (di-commit `f90cd3e` dan di-push, PR belum tercatat), 11 tes lolos; `GradingConfigReader` asli, snapshot kelompok memuat komponen/porsi/rubrik. Lihat `build-tracker.md` |
| S5 | Registration M01-05, M02-01…04 | ✅ | Di `main` (PR #50), 16 tes baru + 7 tes verifikasi lama lolos. `EligibilityStatusReader` sudah asli sejak S4. Lihat `build-tracker.md` |
| S5 | Grouping M03-12 + kontrak penguji | ✅ | Di `main` (PR #51), 13 tes lolos; `ExaminerCandidateProvider` dan `ExaminerAssignmentService` asli + M03-13 (Should). Lihat `build-tracker.md` |
| S5 | Workspace M03-11 (c) | 🟡 | Template form, Dokumen, Similarity sudah terbuka di tahap c; menunggu Guidance, WeeklyReports, Readiness dan ringkasan isinya (`GuidanceProgressReader`, `WeeklyReportReader`) |
| S5 | Guidance M04-01, -02, -03 | 🟡 | Semua dependensi teknis di `main` (Grouping, Files, Notifications, template MoM); menunggu keputusan Q-19 (bimbingan valid, batas mundur MoM) |
| S5 | WeeklyReports M04-12, -13 | 🔴 | Guidance, Q-20 |
| S6 | Grading M01-07 | ✅ | Selesai di `feat/m1-grade-scale` (di-commit `a9f91d5` dan di-push, PR belum tercatat), 9 tes lolos; snapshot kelompok memuat skala + klasifikasi, `gradeFor` asli. Lihat `build-tracker.md` |
| S6 | Guidance M04-05, -07 | 🔴 | Guidance S5 |
| S6 | WeeklyReports M04-06, -14 | 🔴 | WeeklyReports S5 |
| S6 | Documents M05-01, -03, -04 | ✅ | Selesai di `feat/m1-documents` (di-commit `4ccff03` dan di-push, PR belum tercatat), 13 tes lolos; `DocumentReader` asli. Lihat `build-tracker.md` |
| S6 | Readiness M05-08 | 🔴 | Documents ✅ (`DocumentReader`); menunggu Guidance dan WeeklyReports |
| S6 | Monitoring M04-08 | 🔴 | Guidance, WeeklyReports |
| S6 | Grouping M03-07 | ✅ | Selesai di `feat/m1-supervisor-sk` (belum di-commit/PR), 5 tes lolos; ekspor .xlsx + halaman `/sk-pembimbing`, terbit SK lewat pengumuman berlampiran yang sudah ada. Lihat `build-tracker.md` |
| S6 | Shared M00-11 | 🔴 | Q-14. `ForceHttps` sudah disiapkan di M00-12, tinggal diaktifkan |

### 11.3 Yang bisa dikerjakan sekarang (per anggota)

| Anggota | Tugas 🟢 / 🟡 |
|---|---|
| Eliza | Putuskan Q-05 (jadwal S6–S7) dan Q-13; ubah default branch ke `main` (M8); label S-12.1; setujui M20; dorong keputusan Q-19, Q-20, Q-14 ke klien |
| Rachel | Q-19, Q-20 (memblokir Guidance/WeeklyReports), Q-24, Q-25; `ERD.md` v1.8.2 (M16); Route API v3.1 (M17, M24); ADR + `SCHEMA.md` (S-11.3) |
| Amos | Desain layar Guidance (jadwal, MoM), WeeklyReports (LA), Grading (komponen/rubrik); konfirmasi Q-16 (aturan pengumuman) |
| Bona | PR `feat/m1-documents`; uji CSRF manual (M00-12); `dev.ps1` + README (S-11.1, S-11.2, M22); review `feat/m1-supervisor-sk` (M03-07); Shared M00-11 setelah Q-14; Readiness M05-08 setelah Guidance/WeeklyReports |
| Thimoty | Review + PR `feat/m1-grading` (M01-06) dan `feat/m1-grade-scale` (M01-07); Guidance M04-01…03 setelah Q-19; WeeklyReports M04-12…13 setelah Q-20; review PR Documents; rapikan Pint (M13); worker antrean impor (M19) |
| Kifran | Rebase + PR `feat/m1-kelola-akun-ui` dan `feat/m1-ui-figma` (M25); halaman Configuration profil/tahapan dan Timeline yang belum ada |
| Miftahul | Fase 8: `tests/Pest.php` (putuskan M12), tes Arch (S-8.2, S-8.3), kunci permukaan (S-8.4), tes kontrak asli vs Fake (S-8.7, M23); template PR + CODEOWNERS + CI (S-11.4) |

Perbarui tabel 11.1 dan 11.2 setiap kali PR digabung.
