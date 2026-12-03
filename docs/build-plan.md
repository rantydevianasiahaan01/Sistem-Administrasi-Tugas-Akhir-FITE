# Build Plan — Sistem Administrasi TA Paperless FITE (Modul 1)

| Kolom | Isi |
|---|---|
| Versi | 0.2 (3 Desember 2026) |
| Status | **Draft**, perlu ditinjau PM dan Backend Kelompok 4 |
| Untuk | Kelompok 4 (pemilik Modul 1). Bagian integrasi juga relevan untuk Kelompok 5 |
| Dasar | Kondisi repo `main` pada commit `d6a1772` (PR #18 Fase 6 sudah digabung), `Panduan_Inisialisasi_Repo_v4_30Nov.md` (v4.1), `Rancangan_Route_API_Modul1_Modul2_v3.md`, `architect.md`, `ERD.md` (v1.8), `project-overview.md`, `build-tracker.md` |
| Tujuan | (1) Mencatat apa yang **sudah** dikerjakan, (2) menyusun langkah **setup yang tersisa**, (3) menyusun urutan pembangunan **57 FR Modul 1** per sprint |

Status setiap butir: ✅ selesai dan terverifikasi · 🟡 sebagian · ⬜ belum · ⚠ masalah yang perlu diperbaiki.

---

## 1. Ringkasan

- **Setup:** Fase 1–6 Panduan **selesai dan sudah di `main`** (Laravel 13.44, PostgreSQL 17, `App\Shared` + pemblokir migrate, 19 folder fitur, `Modul1ServiceProvider` dengan Livewire 4, route bawaan dibersihkan). Panduan sudah diperbarui ke v4.1. Fase 7–12 **belum dikerjakan**: kontrak publik baru 6 dari 62 berkas, belum ada `tests/Pest.php` dan tes Arch/Contracts/Smoke Modul 1, proyek `schema/`, CI, README, dan ADR.
- **Database:** belum ada satu tabel pun. Proyek `schema/` (Sequelize) belum dibuat, jadi semua fitur yang butuh tabel masih terblokir.
- **Fitur:** **0 dari 57 FR** selesai di `main`. Shared M00-12 sudah dikerjakan **sebagian** di branch `feat/m1-shared-middleware` (belum ada PR/merge). Layout UI masih di branch lama `origin/feat/layout-modul1` (struktur `backend/`).
- **Masalah baru yang memblokir:** `database/factories/UserFactory.php` di `main` berisi penanda konflik merge (M10), sehingga `User::factory()` dan `pint --test` gagal.
- **Jalur kritis:** perbaiki M10 → dokumen acuan (S-0.2) + Q-B1/Q-B2 → skema database (Fase 10) → kontrak v1.0.0 + Fake (Fase 7) → fitur L0 (Auth, MasterData) → UserManagement → Configuration/Timeline → Grouping → Titles. Kontrak v1.0.0 harus siap **awal Sprint 4** agar Kelompok 5 bisa mulai.

---

## 2. Kondisi saat ini (hasil analisis repo)

### 2.1 Progres per fase Panduan v4.1

Dicek pada 3 Desember 2026 terhadap `main` (`d6a1772`).

| Fase | Isi | Status | Bukti / catatan |
|---|---|---|---|
| 1 | Prasyarat | ✅ | PHP 8.4.27, Composer, Docker |
| 2 | Laravel 13 di akar repo | ✅ | Laravel 13.44.1; `database/migrations` hanya `.gitkeep` |
| 3 | PostgreSQL 17 (Docker) | ✅ | `docker-compose.yml`, `docker/postgres/init/01-create-test-db.sql`. Kontainer harus dinyalakan sebelum tes berbasis database |
| 4.1 | Paket | ✅ | fortify, livewire 4.4.10, spatie ^8.5, sanctum, pest 4.7.8 (plugin-arch 4.0.2 ikut terpasang) |
| 4.2 | Publish config | ✅ | `config/fortify.php`, `config/permission.php` |
| 4.3 | `.env`, `.env.example`, `.env.testing` | ✅ | pgsql, locale `id`, `MODUL1_CONTRACTS=auto` |
| 4.4 | `phpunit.xml` | ✅ | 4 testsuite (Arch, Contracts, Smoke, Features), pgsql `ta_paperless_test` |
| 4.5 | Fortify | 🟡 | `username`, `home=/dashboard`, hanya `updatePasswords()`. `Fortify::loginView` masih TODO (menunggu fitur Auth) |
| 4.6 | spatie + `User` | ⚠ | `teams=false` ✅, `User` sudah di-commit. **`UserFactory.php` berisi penanda konflik merge** (M10); nilai `account_type` belum final (Q-B1) |
| 4.7 | `bootstrap/app.php` | ✅ | Prefix `api/v1`, alias `abilities/role/permission`, render `ContractException` dan SQLSTATE 23505/23514. Gaya kode belum sesuai Pint (FQN di alias) |
| 4.8 | Rate limiter | 🟡 | `api`, `uploads`, `imports`, `verify`, `login` ada. Limiter `web` (Route API §18.2) baru ada di branch M00-12 |
| 5 | `App\Shared` (pemblokir migrate, fallback) | ✅ | `SharedServiceProvider`, `NullAssessmentStatusProvider`, `Modul1ContractFallbackProvider`, `config/modul1.php`; Gerbang 5 lolos |
| 6 | 19 fitur + `Modul1ServiceProvider` | ✅ | PR #18. 19 folder + 19 `bindings.php`, `scripts/new-feature.ps1`, Livewire `addNamespace`, route bawaan dibersihkan, draf `docs/ARCHITECTURE.md`; Gerbang 6 lolos |
| 7 | Kontrak publik | 🟡 | 6 dari 62 berkas: `Common` (5) + `Modul2\Assessment\AssessmentStatusProvider` (tanda tangan sementara). `Fakes/`, `SampleData` belum ada |
| 8 | Pest, Arch, kunci kontrak | ⬜ | Folder `tests/{Arch,Contracts,Smoke}` kosong; `tests/Pest.php` belum ada. Yang ada hanya tes Modul 2 (`Submissions`, 17 tes lolos) |
| 9 | UI Vite | 🟡 | `vite.config.js`, Tailwind 4 ada; `node_modules` belum terpasang; layout masih di branch lama |
| 10 | `schema/` Sequelize + seeder | ⬜ | Folder `schema/` belum ada; `DatabaseSeeder` masih bawaan (M1) |
| 11 | Dokumen, skrip, tata kelola | 🟡 | Ada: draf `docs/ARCHITECTURE.md`, folder `docs/adr/`, `.github/workflows/` (kosong). Belum: README, `SCHEMA.md`, ADR, `dev.ps1`, CODEOWNERS, template PR, CI |
| 12 | GitHub, branch, label, tag | 🟡 | Remote dan `develop` ada; default branch masih `chore/setup-modular-monolith` (M8); label, proteksi, tag kontrak belum |

**Pekerjaan di branch yang belum di-merge:**

| Branch | Isi | Status |
|---|---|---|
| `feat/m1-shared-middleware` | Shared M00-12 sebagian: `ForceHttps` + HSTS (nonaktif), `config/cors.php`, limiter `web`, stack `WEB/API_GUEST/API`, 10 tes Smoke | Sudah di-push, PR belum dibuat |
| `origin/feat/layout-modul1` | Layout, sidebar per peran, Beranda, `DemoPeranSeeder` (struktur lama `backend/`) | Perlu diporting (S-9.2) |

### 2.2 Masalah yang ditemukan

| # | Masalah | Status | Dampak | Perbaikan (tugas) |
|---|---|---|---|---|
| M1 ⚠ | `DatabaseSeeder` masih mengisi `email` (kolom yang tidak ada di ERD v1.8) | Terbuka | `php artisan db:seed` akan gagal | S-10.6 |
| M2 | `composer.json` skrip `setup` dan `post-create-project-cmd` menjalankan `php artisan migrate` | ✅ Diperbaiki (Fase 5) | — | S-5.3 |
| M3 | `routes/api.php` berisi `GET /user`; `routes/web.php` menampilkan `welcome` | ✅ Diperbaiki (PR #18) | — | S-6.5 |
| M4 ⚠ | Branch `origin/feat/layout-modul1` dibuat di struktur lama `backend/` dan memakai `routes/modul1.php` | Terbuka | Tidak bisa di-merge langsung | S-9.2 |
| M5 | Perubahan `User.php`, `UserFactory.php`, `docs/ERD.md` belum di-commit | ✅ Sudah di-commit, tetapi lihat M10 | — | S-0.1 |
| M6 | Nilai `users.account_type` baru `coordinator` yang terkonfirmasi | Terbuka | CHECK di migrasi `users` bisa tidak cocok dengan seeder | Q-B1 (bagian 8) |
| M7 ⚠ | Dokumen acuan **tidak ada di repo**: Spesifikasi Kontrak Publik v1.0, Keputusan Struktur Repo, SRS Rev30Nov, drawDB SQL Part 1–4 | Terbuka (`docs/ref/` belum ada) | Fase 7 (isi kontrak) dan Fase 10 (migrasi) tidak bisa dikerjakan hanya dari repo | S-0.2 |
| M8 ⚠ | Default branch remote adalah `chore/setup-modular-monolith`, bukan `main`/`develop` | Terbuka | PR otomatis mengarah ke branch yang salah | S-12.2 |
| M9 | Pest Arch: tidak ada `pestphp/pest-plugin-arch` di `composer.json` | ✅ Terjawab: plugin-arch 4.0.2 ikut Pest 4.7.8 | — | S-8.6 |
| M10 ⚠ | `database/factories/UserFactory.php` berisi penanda konflik merge (`<<<<<<< HEAD`, sejak commit `3387c6a`) | **Baru, terbuka** | `User::factory()` ParseError; `pint --test` gagal; semua tes yang membuat pengguna terblokir | Pilih versi yang benar (terkait Q-B1), PJ Bona + Rachel |
| M11 | `bootstrap/app.php` memakai nama kelas lengkap di blok alias | Baru, terbuka (sudah dirapikan di branch M00-12) | `pint --test` gagal | Ikut PR `feat/m1-shared-middleware` |
| M12 | Tes Modul 2 (`SubmissionWorkflowTest`) memakai `uses(TestCase::class)` per berkas | Catatan | Bila `tests/Pest.php` memasang TestCase untuk `Features`, terjadi pemasangan ganda | Saat S-8.1, koordinasikan dengan Kelompok 5 (hapus `uses()` per berkas atau kecualikan foldernya) |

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
| S-7.1 | Jalankan skrip kerangka 62 berkas | Panduan v4 §7.1 |
| S-7.2 | Isi semua berkas dari Spesifikasi Kontrak v1.0 §3 (12 domain + `Modul2\Assessment`) | Sudah: `Common` |
| S-7.3 | Tulis Fake per interface + `SampleData` (kelompok id 1–4, `TAIF-1`…`TAIF-4`) | Spesifikasi Kontrak §5.3 |
| S-7.4 | Pastikan tidak ada lagi `TODO: salin` | `Select-String 'TODO: salin'` kosong |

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
| S-9.1 | `npm install`, `npm run build` |
| S-9.2 | Pindahkan isi `origin/feat/layout-modul1` ke struktur baru (M4): komponen bersama → `resources/views/components/{ui,modul1}`; layout → `resources/views/layouts`; Beranda → `Features/Dashboard/Views`; route `routes/modul1.php` → `Features/Dashboard/routes/web.php`; `DemoPeranSeeder` → digabung ke seeder Fase 10. Tutup branch lama setelah PR baru masuk |
| S-9.3 | Helper tampilan tanggal WIB ("14 November 2026") di `App\Shared` |

✅ **Gerbang 9:** `composer run dev` menampilkan halaman di `http://localhost:8000`.

### A6. Fase 10 — Skema database (`schema/`)

| ID | Tugas |
|---|---|
| S-10.1 | Inisialisasi proyek Node: `package.json`, `sequelize`, `pg`, `sequelize-cli`, skrip `db:migrate[:test|:status|:undo]` |
| S-10.2 | `.sequelizerc`, `config/config.js`, `.env.example` (nama variabel sama dengan Laravel) |
| S-10.3 | `lib/helpers.js` (`addPartialUniqueIndex`, `addCompositeForeignKey`, `addCheckIn`) |
| S-10.4 | Tulis migrasi per kelompok tabel (urutan di bawah). SQL drawDB **hanya acuan kolom**, jangan dijalankan |
| S-10.5 | Jalankan ke `ta_paperless` dan `ta_paperless_test`; ganti driver session/cache/queue ke `database` |
| S-10.6 | Tulis ulang seeder Laravel (M1): `StudyProgramSeeder` (S1IF, S1SI, S1TE), `RoleSeeder` (mahasiswa, dosen, koordinator, baaf), `DemoUserSeeder` (BAAF, 1 Koordinator per prodi, akun demo semua aktor), `ContractSampleSeeder` (id sama dengan `SampleData`) |

**Urutan migrasi yang disarankan** (mengikuti dependensi FK dan lapis fitur):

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

✅ **Gerbang 10:** 55 tabel di `ta_paperless_test` (54 ERD + `sequelize_meta`), `php artisan db:seed` sukses, `vendor\bin\pest` lolos.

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

**Kontrak publik yang harus asli di S5:** `FileStorageService`, `FileAccessService`, `NotificationService`, `AnnouncementService`, `ConfigurationReader` (lengkap: dokumen wajib, bobot, rubrik), `ExaminerCandidateProvider`, `ExaminerAssignmentService`.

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
| M03-13 | Grouping | Menu Anak penguji (baca saja); kontraknya tetap wajib S5 | S5 akhir |
| M03-06 | Grouping | Beban bimbingan dosen + peringatan kuota | S5 |
| M04-15 | WeeklyReports, Monitoring | Pengaturan tenggat LA, pengingat terjadwal `la:send-reminders`, LA belum masuk | S6 |
| M05-06 | Files | Pratinjau PDF inline | S6 |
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
| Q-B1 | Daftar nilai `users.account_type` (saat ini asumsi: student, lecturer, coordinator, baaf) | Migrasi 03, seeder | SA Kelompok 4 |
| Q-B2 | Daftar nilai `academic_periods.status` dan CHECK lain | Migrasi 02 dan seterusnya | SA Kelompok 4 |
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

1. Perbaiki M10 (`UserFactory.php` berkonflik) bersamaan dengan keputusan Q-B1.
2. Buat PR `feat/m1-shared-middleware` (M00-12 sebagian, sekaligus M11).
3. S-0.2: masukkan dokumen acuan ke `docs/ref/` (membuka isi Fase 7 dan migrasi 02–13).
4. Putuskan Q-B1 dan Q-B2, lalu mulai Fase 10 (migrasi 01–03 dulu agar Auth/UserManagement bisa dikerjakan).
5. Paralel: Fase 8 bagian tanpa kontrak (S-8.1, S-8.5, S-8.6), kerangka Fase 7, S-9.1/S-9.3, dan porting layout (S-9.2) yang kini tidak terblokir lagi.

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

Dicek terhadap repo pada 3 Desember 2026 (branch `main`, commit `d6a1772`, ditambah branch `feat/m1-shared-middleware` yang belum di-merge).

Legenda: 🟢 **Siap dikerjakan** (semua dependensi terpenuhi) · 🟡 **Siap sebagian** (bisa mulai, tapi ada bagian yang menunggu) · 🔴 **Terblokir** (menunggu tugas/keputusan lain) · ✅ **Selesai**.

Perubahan sejak 2 Desember: Fase 6 selesai dan digabung (PR #18), Panduan v4.1, M00-12 dikerjakan sebagian di branch tersendiri. Ditemukan M10 (konflik merge di `UserFactory.php`). `schema/`, `tests/Pest.php`, dan `docs/ref/` masih belum ada.

### 11.1 Tahap A

| Tugas | PJ | Status | Menunggu |
|---|---|---|---|
| S-0.1 | Bona | ✅ | — |
| Perbaikan M10 (`UserFactory.php`) | Bona | 🟡 | Bagian penanda konflik bisa dibuang sekarang; kolom `account_type` menunggu Q-B1 |
| S-0.2 | Rachel | 🟢 | — |
| Fase 5 | Bona | ✅ | — (Gerbang 5 lolos, diulang setelah Fase 6) |
| Fase 6 | Bona | ✅ | — (PR #18) |
| Fase 7 | Thimoty | 🟡 | Kerangka 62 berkas (S-7.1) bisa sekarang; isi, Fake, dan `SampleData` butuh Spesifikasi Kontrak v1.0 di repo (S-0.2) |
| Fase 8 S-8.1, S-8.5, S-8.6 | Miftahul | 🟢 | — (perhatikan M12 saat membuat `tests/Pest.php`; S-8.6 sudah terjawab) |
| Fase 8 S-8.2, S-8.3 | Miftahul | 🟡 | Aturan batas fitur (S-8.2) bisa sekarang karena 19 fitur sudah ada; aturan kontrak (S-8.3) menunggu isi Fase 7 |
| Fase 8 S-8.4, S-8.7 | Miftahul | 🔴 | Fase 7 (isi kontrak + Fake) |
| Fase 9 S-9.1, S-9.3 | Kifran | 🟢 | — |
| Fase 9 S-9.2 porting layout | Kifran | 🟢 | — (folder `Features/Dashboard` sudah ada). `DemoPeranSeeder` digabung nanti di S-10.6 |
| Fase 10 S-10.1 s.d. S-10.3 | Thimoty | 🟢 | — |
| Fase 10 migrasi 01 | Thimoty | 🟢 | — |
| Fase 10 migrasi 02–03 | Thimoty | 🔴 | Q-B1, Q-B2 (Rachel), drawDB SQL di repo (S-0.2) |
| Fase 10 migrasi 04–13 | Thimoty | 🔴 | Migrasi 02–03 |
| S-10.6 seeder | Thimoty | 🔴 | Migrasi 01–03, Q-B1, M10 |
| S-11.1, S-11.2 | Bona | 🟢 | — |
| S-11.3 | Rachel | 🟡 | ADR dan melengkapi `ARCHITECTURE.md` bisa sekarang; `SCHEMA.md` menunggu Fase 10; `CHANGELOG-kontrak.md` menunggu Fase 7 |
| S-11.4 | Miftahul | 🟡 | Template PR/CODEOWNERS sekarang; CI menunggu Fase 8 dan M10 (Pint harus lolos) |
| S-12.1, S-12.2 | Eliza | 🟡 | Label dan default branch (M8) bisa sekarang; proteksi branch menunggu Q-13 |
| S-12.3 tag kontrak | Eliza | 🔴 | Fase 7 dan S-8.4 |

### 11.2 Tahap B

Fase 6 sudah selesai, tetapi semua FR yang membutuhkan tabel masih menunggu Fase 10 (database belum punya tabel). Satu-satunya FR yang bisa berjalan tanpa database adalah Shared M00-12, yang sudah dikerjakan sebagian. Kolom "Syarat mulai" adalah dependensi yang harus selesai lebih dulu.

| Sprint | Fitur / FR | Status | Syarat mulai |
|---|---|---|---|
| S4 | Shared M00-12 | 🟡 sebagian | Sudah: `ForceHttps`/HSTS (nonaktif), CORS, limiter `web`, stack route (branch `feat/m1-shared-middleware`, PR belum dibuat). Menunggu: cek akun aktif dan `role:*` (migrasi 03, Auth), uji CSRF (form login Auth) |
| S4 | Auth M00-01, -02, -10, -15 | 🔴 | Migrasi 01 + 03, Q-B1, M10 |
| S4 | MasterData M00-04 | 🔴 | Migrasi 02, Q-B2, kontrak `PeriodReader`/`RoomReader` (Fase 7) |
| S4 | UserManagement M00-03 | 🔴 | Auth |
| S4 | Timeline M01-03 | 🔴 | MasterData, migrasi 04 |
| S4 | Configuration M01-01, -02 | 🔴 | MasterData, Timeline |
| S4 | Grouping M03-02, -10 | 🔴 | Configuration, migrasi 05 |
| S4 | Titles M03-03, -04 | 🔴 | Grouping, migrasi 09 |
| S4 | Workspace M03-11 (a–b) | 🔴 | Grouping, Titles |
| S4 | Dashboard M00-14 | 🔴 | Auth, S-9.2 (S-9.2 sendiri sudah 🟢) |
| S5 | Files M00-05, M05-05 | 🔴 | Auth, migrasi 06 |
| S5 | Notifications M00-07 | 🔴 | Auth, migrasi 13 |
| S5 | Announcements M00-08, -13 | 🔴 | Files, Notifications |
| S5 | Configuration M01-04, M04-10 | 🔴 | Files, migrasi 07 |
| S5 | Grading M01-06 | 🔴 | Configuration S4 |
| S5 | Registration M01-05, M02-01…04 | 🔴 | Files, Timeline, migrasi 08 |
| S5 | Grouping M03-12 + kontrak penguji | 🔴 | Titles |
| S5 | Workspace M03-11 (c) | 🔴 | Guidance |
| S5 | Guidance M04-01, -02, -03 | 🔴 | Grouping, Files, Notifications, migrasi 10, Q-19 |
| S5 | WeeklyReports M04-12, -13 | 🔴 | Guidance, migrasi 11, Q-20 |
| S6 | Grading M01-07 | 🔴 | Grading S5 |
| S6 | Guidance M04-05, -07 | 🔴 | Guidance S5 |
| S6 | WeeklyReports M04-06, -14 | 🔴 | WeeklyReports S5 |
| S6 | Documents M05-01, -03, -04 | 🔴 | Configuration S5, Files, migrasi 12 |
| S6 | Readiness M05-08 | 🔴 | Guidance, WeeklyReports, Documents |
| S6 | Monitoring M04-08 | 🔴 | Guidance, WeeklyReports |
| S6 | Grouping M03-07 | 🔴 | Announcements |
| S6 | Shared M00-11 | 🔴 | Q-14. `ForceHttps` sudah disiapkan di M00-12, tinggal diaktifkan |

### 11.3 Yang bisa dikerjakan sekarang (per anggota)

| Anggota | Tugas 🟢 / 🟡 |
|---|---|
| Eliza | Putuskan Q-05 dan Q-13, buat label S-12.1, ubah default branch ke `develop` (M8) |
| Rachel | S-0.2 (dokumen acuan ke `docs/ref/`), putuskan Q-B1 dan Q-B2, ADR (S-11.3) |
| Amos | Desain layar Auth, MasterData, UserManagement, Dashboard (S4) |
| Bona | Buang penanda konflik `UserFactory.php` (M10), buat PR M00-12, S-11.1, S-11.2 |
| Thimoty | Fase 10 S-10.1 s.d. S-10.3 + migrasi 01, kerangka Fase 7 (S-7.1) |
| Kifran | S-9.1, S-9.3, porting layout S-9.2 |
| Miftahul | S-8.1 (perhatikan M12), S-8.2, S-8.5, template PR dan CODEOWNERS |

Perbarui tabel 11.1 dan 11.2 setiap kali PR digabung.
