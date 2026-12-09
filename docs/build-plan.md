# Build Plan — Sistem Administrasi TA Paperless FITE (Modul 1)

| Kolom | Isi |
|---|---|
| Versi | 0.7 (9 Desember 2026) |
| Status | **Draft**, perlu ditinjau PM dan Backend Kelompok 4 |
| Untuk | Kelompok 4 (pemilik Modul 1). Bagian integrasi juga relevan untuk Kelompok 5 |
| Dasar | Kondisi repo `main` = `origin/main` pada commit `0c0f687` (PR #117), 26 migrasi di `schema/` (dicek di `ta_paperless` dan `ta_paperless_test`), `php artisan route:list`, `Panduan_Inisialisasi_Repo_v4_30Nov.md` (v4.1), `Rancangan_Route_API_Modul1_Modul2_v3.md` (v3.1), `architect.md`, `ERD.md` (v1.8.2), `ref/SRS Modul1_FR NFR Kelompok4_Rev30Nov.md`, `project-overview.md`, `build-tracker.md` |
| Tujuan | (1) Mencatat apa yang **sudah** dikerjakan, (2) menyusun langkah **setup yang tersisa**, (3) menyusun urutan pembangunan **57 FR Modul 1** per sprint, (4) mencatat **sisa pekerjaan dan risiko** menjelang Sprint 7 |

Status setiap butir: ✅ selesai dan terverifikasi · 🟡 sebagian · ⬜ belum · ⚠ masalah yang perlu diperbaiki.

---

## 1. Ringkasan

### 1.1 Kondisi 9 Desember 2026 (v0.7)

Dianalisis ulang pada 9 Desember 2026 terhadap `main` = `origin/main` (`0c0f687`, PR #117). Sejak v0.6 ada 145 commit baru: `chore/m1-tahap-a` digabung (PR #87), pekerjaan Modul 1 Kifran (`feat/m1-bimbingan-final`) masuk `main`, dan Kelompok 5 menggabungkan PR #88–#117.

- **Fitur Must:** **45 dari 46 FR Must yang masih berlaku punya kode dan tes** (S4 16/16, S5 19/19, S6 10/11). FR-M03-07 (SK Pembimbing) **dihapus dari aplikasi** pada 7 Des atas masukan pengguna (M34), sehingga Must yang berlaku 46, bukan 47; penghapusan ini belum tercatat resmi di SRS. Satu-satunya Must yang belum tuntas: **M00-11** (enkripsi kolom ✅, HTTPS + HSTS baru aktif saat deployment).
- **Should:** 9 dari 10 selesai (M01-08, M03-01, -06, -08, -09, -13, M04-04, -15, M05-06). Tersisa **M04-11** Google Calendar (Q-23, kandidat dipotong).
- **Setup (Tahap A):** Fase 1–11 ✅ di `main` (PR #87). Fase 12 **belum**: default branch remote masih `chore/setup-modular-monolith` (M8), tidak ada label, tag `contracts-v1.0.0`, maupun proteksi branch.
- **Database:** 26 migrasi (Modul 1: 01–09, 019 `m00`, 020–025; Modul 2: 10–18, 019 `m10`), 83 tabel + `sequelize_meta`. Migrasi baru Modul 1 sejak v0.6: peran dosen + draf impor (019), `title_proposals.topic_id` (020), jenis template `lembar_bimbingan` (021), kategori pengumuman `mahasiswa`/`dosen` (022), username peka huruf besar/kecil (023, constraint `users_username_lowercase_check` dicabut), tabel baru `examiner_drafts` (024), NIM berhuruf kapital (025).
- **Kontrak publik:** permukaan tidak berubah sejak kunci 7 Des (`surface.lock.json`). `AssessmentStatusProvider` asli dari Kelompok 5 **masih belum ada** (M26) padahal Modul 2 kini sudah punya data asesmen lengkap; ini kini pemblokir uji integrasi T-7.5.
- **Tes (9 Des, lokal):** 1182 tes non-`slow`, 1179 lolos; 3 gagal karena lingkungan laptop (PHP 8.5 vs kunci kontrak PHP 8.4, ekstensi `gd` tidak ada; M40), bukan karena kode. CI di GitHub belum diperiksa.
- **Temuan baru yang paling penting:**
  1. **M31 ⚠** Pekerjaan Modul 1 sejak 7 Des (44 commit non-merge, termasuk Guidance, WeeklyReports, Monitoring, Readiness, migrasi 019–025) masuk `main` **tanpa PR, review, maupun CI** (push langsung dan merge dari berkas `.bundle`). Akar masalahnya M8/Q-13: `main` tidak diproteksi.
  2. **M32 ⚠** Guidance, WeeklyReports, Monitoring, Readiness, topik dosen, pengajuan perubahan, dan draf penguji **hanya punya halaman web**; tidak ada endpoint `/api/v1` seperti yang dijanjikan Route API v3 dan DoD butir 1.
  3. **M33** Dokumen acuan tertinggal dari kode: `ERD.md` v1.8.2, `SCHEMA.md` (masih 18 migrasi), Route API v3.1 (masih memuat SK Pembimbing dan impor 202), `CHANGELOG-kontrak.md`, `build-tracker.md`.
  4. **M34** Perubahan lingkup tanpa catatan resmi: FR-M03-07 dihapus, login/NIM menjadi peka huruf besar/kecil, impor akun menjadi sinkron (draf → konfirmasi). Perlu dikonfirmasi klien dan dicatat di SRS/Route API.
- **Jalur kritis berikutnya:** (1) admin menjalankan `scripts/github-setup.ps1 -Apply` dan memproteksi `main` (M8, M31) → (2) CI dijalankan pada `main` saat ini dan hasilnya dicatat → (3) putuskan M32 (bangun API M04/M05 atau catat penyimpangan) → (4) sinkronkan dokumen acuan (M33) dan konfirmasi lingkup (M34, Q-30–Q-32) → (5) Kelompok 5 menyerahkan `AssessmentStatusProvider` (M26) → (6) Sprint 7: konfigurasi produksi (M37), deployment, uji beban/usability/integrasi.

Rincian per fase dan per FR ada di §2–§4; daftar kerja Sprint 7 di §4.6–§4.7.

### 1.2 Kondisi 7 Desember 2026 (v0.6, arsip)

Dianalisis ulang pada 7 Desember 2026 terhadap `origin/main` (`e214099`) dan branch kerja `chore/m1-tahap-a`.

- **Setup (Tahap A):** Fase 1–12 **selesai di repo** kecuali pekerjaan yang butuh hak admin GitHub atau dokumen dari luar: Fase 8 (Pest, Arch, kunci kontrak, Smoke, kesetaraan Fake vs asli) dan Fase 11 (README, `dev.ps1`, `ARCHITECTURE.md`, `SCHEMA.md`, 3 ADR, `CHANGELOG-kontrak.md`, CODEOWNERS, template PR, CI) dikerjakan di `chore/m1-tahap-a`. S-0.2 selesai: SRS Rev30Nov Markdown sudah terisi di `docs/ref/`, isi Keputusan Struktur Repo tercatat di `architect.md`/`ARCHITECTURE.md` (berkas aslinya tidak tersedia). Dokumen acuan diselaraskan dengan kode: `ERD.md` v1.8.2 (M16) dan Route API v3.1 (M17, M24). Sisa: Fase 12 (label, default branch, proteksi, tag `contracts-v1.0.0`; skrip `scripts/github-setup.ps1` siap dijalankan admin repo) dan CODEOWNERS yang menunggu organisasi/team GitHub.
- **Ditemukan dan diperbaiki saat menyelesaikan Tahap A:** `main` gagal boot (pernyataan `use` ganda di `Documents/bindings.php` dari merge PR #86, M27); pemblokir migrasi tidak berlaku di tes sehingga `migrate:fresh` dari tes mengosongkan `ta_paperless_test` (M28); fitur `Prototypes` tanpa `bindings.php` (R12); halaman `/sk-pembimbing` asli tertimpa halaman prototipe sehingga Koordinator mendapat 403 (M29).
- **Database:** 18 migrasi di `schema/` (9 Modul 1 + 9 Modul 2 dari Kelompok 5, PR #55–#60 dan seterusnya), 82 tabel + `sequelize_meta`, terverifikasi di PostgreSQL 17. Semua tabel Modul 1 sudah ada.
- **Fitur:** **35 dari 47 FR Must** punya kode dan tes (S4: 16/16, S5: 14/19, S6: 5/12), ditambah 1 Should (M03-13), semuanya di `main`. Documents, Grading M01-06/-07, dan SK Pembimbing digabung lewat PR #86. Sprint 5 tinggal **Guidance M04-01…03, WeeklyReports M04-12…13, Workspace tahap c**.
- **Kontrak publik:** **14 dari 14** kontrak yang punya Fake kini memakai implementasi asli (dicek `tests/Smoke/PlatformTest.php`): `ReadinessService` dan `ProgressReader` asli dibuat Kifran (`ba63fc9`, PR #48) berbasis data yang ada, sebelum Guidance/WeeklyReports dibangun. Permukaan dikunci di `tests/Contracts/surface.lock.json`; kesetaraan Fake vs asli diuji (`tests/Contracts/ContractParityTest.php`). Dari Kelompok 5, `AssessmentStatusProvider` asli belum ada (M26).
- **Tes:** 788 tes non-`slow` (7 Des, setelah perbaikan M29): 785 lolos, 3 gagal di luar perubahan Tahap A — `PendaftaranTest` halaman web (PHP lokal tanpa ekstensi `intl` untuk `Number::format`; CI memasang `intl`, M30) dan 2 tes `Modul2/Revisions` milik Kelompok 5 (label "Sisa N hari" selisih satu hari; tes bergantung tanggal/jam). Grup `slow` tidak dijalankan ulang; `pint --test` lolos untuk seluruh repo (M13 selesai).
- **Masalah terbuka utama:** default branch remote masih `chore/setup-modular-monolith` (M8), tes Modul 2 masih memasang `uses()` per berkas (M12, keputusan Kelompok 5).
- **Jalur kritis berikutnya:** PR `chore/m1-tahap-a` (CI mulai berjalan setelahnya) → admin menjalankan `scripts/github-setup.ps1 -Apply` (label, default branch `main`) lalu `-TagContracts` → Guidance M04-01…03 (butuh keputusan Q-19) → WeeklyReports M04-12…13 (Q-20) → Workspace tahap c → Sprint 6: Guidance/WeeklyReports lanjutan, Readiness M05-08 (lengkapi syarat bimbingan/LA), Monitoring M04-08, Shared M00-11.

---

## 2. Kondisi saat ini (hasil analisis repo)

### 2.1 Progres per fase Panduan v4.1

Dicek ulang pada 7 Desember 2026 terhadap `main` (`e214099`) + `chore/m1-tahap-a`. **Pembaruan 9 Des:** semua isi `chore/m1-tahap-a` (Fase 8, 11, skrip Fase 12) sudah di `main` lewat PR #87; Fase 10 kini 26 migrasi; Fase 12 belum berubah (lihat baris 12).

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
| 5 | `App\Shared` (pemblokir migrate, fallback) | ✅ | `SharedServiceProvider`, `NullAssessmentStatusProvider`, `Modul1ContractFallbackProvider`, `config/modul1.php`; Gerbang 5 lolos. Pemblokir diperkuat di `chore/m1-tahap-a`: perintah diganti `BlockedSchemaCommand` sehingga juga berlaku di tes (M28) |
| 6 | 19 fitur + `Modul1ServiceProvider` | ✅ | PR #18. 19 folder + 19 `bindings.php`, `scripts/new-feature.ps1`, Livewire `addNamespace`, route bawaan dibersihkan, draf `docs/ARCHITECTURE.md`; Gerbang 6 lolos |
| 7 | Kontrak publik | ✅ | 62/62 berkas (PR #28), `SampleData` + 14 Fake + 28 tes skenario (PR #29). Semua 14 kontrak kini asli (lihat §4); Fake tetap dipakai bila `MODUL1_CONTRACTS=fake` |
| 8 | Pest, Arch, kunci kontrak | ✅ | `chore/m1-tahap-a`: `tests/Pest.php` (M12: TestCase untuk `Contracts`, `Smoke`, `Features/Modul1` + `DatabaseTransactions` untuk `Features/Modul1`; 30 berkas Modul 1/Smoke tidak lagi memanggil `uses()`), `tests/Arch` (R1 per fitur, R4, R11, R12, kontrak tanpa Eloquent/Collection, DTO readonly, strict types; 30 tes), `tests/Contracts` (`ContractSurfaceTest` + `surface.lock.json`, `ContractParityTest` 13 skenario × fake/real), `tests/Smoke/PlatformTest.php` (`/up`, folder migrasi kosong, 7 perintah skema diblokir, 14 kontrak asli). `phpunit.xml`: `memory_limit` 1G untuk `arch()`. Gerbang 8 lolos |
| 9 | UI Vite | ✅ | S-9.1 dan S-9.3 (PR #20: `package-lock.json`, `App\Shared\Support\TanggalWib`), S-9.2 (PR #27: Flux 2.13, layout, komponen `x-ui.*`, `x-modul1.*`). Penyesuaian UI ke Figma dan UI kelola akun ada di branch Kifran (M25) |
| 10 | `schema/` Sequelize + seeder | ✅ | S-10.1 s.d. S-10.6 di `main` (PR #22, #30): driver `database`, `RoleSeeder`, `StudyProgramSeeder`, `ContractSampleSeeder`, `DemoUserSeeder`. Kini 18 migrasi (9 Modul 2 dari Kelompok 5) dan seeder demo Modul 2. Gerbang 10 lolos |
| 11 | Dokumen, skrip, tata kelola | ✅ | `chore/m1-tahap-a`: `README.md` proyek, `scripts/dev.ps1` (menyalakan Docker Desktop + PostgreSQL, `-Migrate`, `-Test`, `-DbOnly`; M22), `docs/ARCHITECTURE.md` lengkap, `docs/SCHEMA.md`, ADR 0001–0003 (0003 berstatus diusulkan, M20), `CHANGELOG-kontrak.md`, `.github/CODEOWNERS` (aturan ditulis, aktif setelah organisasi/team dibuat), `.github/pull_request_template.md`, `.github/workflows/ci.yml` (PostgreSQL 17, migrasi `schema/`, Vite, Pint, folder migrasi kosong, Pest non-slow + slow). Gerbang 11 lolos di lokal; CI pertama berjalan saat PR dibuka |
| 12 | GitHub, branch, label, tag | 🟡 | Butuh hak admin repo: `scripts/github-setup.ps1` (mode lihat bawaan; `-Apply` = label `ack:k4`, `ack:k5`, `contract:additive` + default branch `main`; `-TagContracts` = tag `contracts-v1.0.0`). **Dicek 9 Des:** default branch masih `chore/setup-modular-monolith` (M8), belum ada tag di remote, `main` tidak diproteksi sehingga commit Modul 1 masuk tanpa PR (M31); proteksi menunggu Q-13 |

**Sudah masuk `main` sejak v0.3 (3–7 Des 2026):**

| PR | Isi |
|---|---|
| #27, #28, #29, #30 | Porting layout (S-9.2), 62 kontrak + Fake + `SampleData` (Fase 7), skema terverifikasi + seeder (Fase 10) |
| #31, #33 | Auth M00-01, -02, -10, -15; MasterData M00-04 |
| #34, #36, #39, #42 | Grouping M03-02, -10; Titles M03-03, -04; Workspace M03-11 a–b; Dashboard M00-14 |
| #44, #45, #46, #47 | Files M00-05, M05-05; Notifications M00-07; Announcements M00-08, -13 (+ migrasi 09); Configuration M01-04, M04-10 |
| #50, #51 | Registration M01-05, M02-01…04; Grouping M03-12 + kontrak penguji (+ M03-13 Should) |
| #48, #86 | UI Figma + halaman Kelola Akun + `ReadinessService`/`DocumentReader`/`ProgressReader` asli berbasis data (Kifran, `ba63fc9`); Documents M05-01, -03, -04, Grading M01-06, M01-07, Grouping M03-07 (`feat/m1-supervisor-sk` berisi branch bertumpuk `feat/m1-documents` → `feat/m1-grading` → `feat/m1-grade-scale`) |
| #52–#85 | Kelompok 5: skema Modul 2 (migrasi 10–18), pengajuan asesmen, penjadwalan, penilaian (rubrik, kunci nilai, fakta), keputusan, revisi, nilai akhir, seeder demo Modul 2 |
| #32, #35, #37, #38, #40, #41, #43 | Kelompok 5: `Modul2ServiceProvider`, kunci nilai (F08.8), konversi huruf (F10.3), rekap nilai, hitung nilai, keputusan sidang, persetujuan revisi |

**Sudah masuk `main` sejak v0.6 (7–9 Des 2026):**

| PR / jalur | Isi |
|---|---|
| #87 | `chore/m1-tahap-a`: Fase 8, 11, skrip Fase 12, perbaikan M27, M28, M29, R12, Pint (M13), `ERD.md` v1.8.2, Route API v3.1 |
| Tanpa PR (`feat/m1-bimbingan` → `feat/m1-bimbingan-final`, push langsung ke `main`; M31) | Guidance M04-01…05, -07; WeeklyReports M04-06, -12…-15; Monitoring M04-08 + Validasi MoM/LA/Dokumen; Readiness M05-08 (halaman `/kelompok/{group}/kesiapan`); halaman Timeline dan Konfigurasi (profil + tahapan); enkripsi M00-11 + uji CSRF M00-12; Should M01-08, M03-01, -06, -08, -09, M04-04, M05-06; penghapusan SK Pembimbing (M03-07); revisi akun (migrasi 019, 020, 023, 025), pengumuman per peran (022), lembar bimbingan (021), Penetapan Penguji dengan draf (024); NFR (header keamanan, axe WCAG A/AA, 360 px, cadangan `docs/BACKUP.md`); optimasi `RequestMemo` (`docs/performa.md`, `docs/PERFORMA-LOKAL.md`); Beranda formal semua peran; seeder `UjiAlurModul1Seeder` |
| #88–#117 | Kelompok 5: UI Modul 2, berkas sidang, rubrik draf, templat dokumen asesmen, verifikasi artefak + STMS/SKL BAAF, dashboard Koordinator/Mahasiswa, statistik lintas prodi (F12.6), ekspor rekap BAAF, penghapusan F08.10 (PRD v2.2), migrasi `019-m10` |

**Branch yang belum di-merge / perlu dibersihkan (9 Des):**

| Branch | Isi | Status / tindakan |
|---|---|---|
| `origin/feat/m1-kelola-akun-ui` (Kifran, 4 Des) | UI kelola akun | Halaman Kelola Akun sudah di `main`; tutup (M25) |
| `origin/chore/m1-tahap-a`, `origin/feat/m1-bimbingan-final` dan `origin/feat/m1-*` lain, `origin/feat/profil-modul1`, `origin/feat/layout-modul1`, `origin/chore/fase6-features` | Sudah di `main` / percobaan lama | Aman dihapus dari remote (M38) |
| Lokal: `hasil-claude`, `hasil-final`, `hasil-nama`, `m1-revisi`, `feat/nama-tugas-kamu`, `feat/nama-fitur-berikutnya`, `feat/frontend-login` | Sisa percobaan di laptop | Periksa lalu hapus; jangan di-push (M38) |

### 2.2 Masalah yang ditemukan

| # | Masalah | Status | Dampak | Perbaikan (tugas) |
|---|---|---|---|---|
| M1 | `DatabaseSeeder` masih mengisi `email` (kolom yang tidak ada di ERD v1.8) | ✅ Diperbaiki (S-10.6, `feat/m1-fase10-database-seeder`) | — | S-10.6 |
| M2 | `composer.json` skrip `setup` dan `post-create-project-cmd` menjalankan `php artisan migrate` | ✅ Diperbaiki (Fase 5) | — | S-5.3 |
| M3 | `routes/api.php` berisi `GET /user`; `routes/web.php` menampilkan `welcome` | ✅ Diperbaiki (PR #18) | — | S-6.5 |
| M4 | Branch `origin/feat/layout-modul1` dibuat di struktur lama `backend/` dan memakai `routes/modul1.php` | ✅ Diporting (PR #27). Branch lama bisa ditutup | — | S-9.2 |
| M5 | Perubahan `User.php`, `UserFactory.php`, `docs/ERD.md` belum di-commit | ✅ Sudah di-commit, tetapi lihat M10 | — | S-0.1 |
| M6 | Nilai `users.account_type` | ✅ Terjawab di migrasi: `student`, `lecturer`, `coordinator`, `baaf`, `service` (enum `AccountType`). Perlu dicatat di `ERD.md` (masih v1.8) | — | Q-B1 (bagian 8) |
| M7 | Dokumen acuan tidak ada di repo | ✅ S-0.2 (7 Des): `docs/ref/` berisi SRS Rev30Nov (Markdown, 57 FR + NFR), Spesifikasi Kontrak Publik v1.0, Perubahan ERD v1.8. Berkas asli Keputusan Struktur Repo tidak tersedia; isinya (R1–R13, 19 fitur, kepemilikan tabel) tercatat di `architect.md` §5–6 dan `ARCHITECTURE.md` (dipetakan di `docs/ref/README.md`). SQL drawDB tidak disalin (digantikan `schema/` + `ERD.md` v1.8.2) | — | S-0.2 |
| M8 ⚠ | Default branch remote adalah `chore/setup-modular-monolith`, bukan `main`/`develop` | Terbuka (masih, dicek 9 Des; kini juga menyebabkan M31). Skrip `scripts/github-setup.ps1 -Apply` mengubahnya ke `main`; butuh admin repo | PR otomatis mengarah ke branch yang salah | S-12.2 |
| M9 | Pest Arch: tidak ada `pestphp/pest-plugin-arch` di `composer.json` | ✅ Terjawab: plugin-arch 4.0.2 ikut Pest 4.7.8 | — | S-8.6 |
| M10 | `UserFactory.php` berisi penanda konflik merge | ✅ Diperbaiki di PR #22 (memakai `account_type` dan state `lecturer()`, `coordinator()`, `baaf()`) | — | — |
| M11 | `bootstrap/app.php` memakai nama kelas lengkap di blok alias | ✅ Diperbaiki di PR #21 | — | — |
| M12 | Semua tes memasang `uses(TestCase::class)` per berkas | 🟡 Modul 1 selesai (`chore/m1-tahap-a`): `tests/Pest.php` memasang TestCase + `DatabaseTransactions` untuk `Features/Modul1` dan TestCase untuk `Contracts`/`Smoke`; `uses()` dihapus dari 30 berkas. Tes Modul 2 (Kelompok 5) sengaja tidak diubah; per 9 Des masih 55 berkas `tests/Features/Modul2` memanggil `uses()` | Bila Kelompok 5 ingin ikut: tambah `Features/Modul2` di `Pest.php` dan hapus `uses()` di berkasnya pada PR yang sama | Kelompok 5 |
| M13 | `pint --test` gagal di 27 berkas lama | ✅ `chore/m1-tahap-a`: `vendor/bin/pint` merapikan 28 berkas (semuanya Modul 1/Shared/kontrak/tes Modul 1; tidak ada berkas Modul 2); `pint --test` lolos untuk seluruh repo. Format kontrak berubah tanpa mengubah permukaan | — | — |
| M14 | Tes fitur Modul 1 dari PR #22 belum pernah dijalankan | ✅ Selesai 3 Des 2026: 40 tes + 1 tes `slow` (impor 500 baris, 42,7 dtk < 60 dtk) lolos di PostgreSQL 17; DB tes bersih setelahnya | — | — |
| M15 | Skema diuji di PostgreSQL 16, repo memakai 17 | ✅ Selesai: 8 migrasi + 24 uji constraint lolos di PostgreSQL 17.12 | — | — |
| M16 | `ERD.md` masih v1.8, migrasi memakai v1.8.1 (constraint tambahan: `users_username_lowercase_check`, alasan wajib di `ta_registrations`, catatan wajib di `similarity_checks`, komentar wajib di `document_reviews`, CHECK ≥ 0/≥ 1) **dan migrasi 09** (`announcements.published_at` boleh NULL = draf) | ✅ 7 Des: `ERD.md` v1.8.2 dicocokkan dengan `ta_paperless_test` (54 tabel, 112 FK, 10 komposit): constraint v1.8.1, daftar nilai semua kolom CHECK (bagian 10, termasuk `account_type` dan `group_lecturers.role` = `supervisor_1`/`supervisor_2`/…), indeks unik parsial, migrasi 09, riwayat v1.8 → v1.8.1 → v1.8.2. Perlu ditinjau Rachel | — | — |
| M17 | Route API v3 berbeda dari implementasi: pemegang akun Koordinator memakai `lecturer_id` + `started_at` (ERD), bukan `holder_name`; `PUT /admin/users/{user}/role` hanya menyinkronkan peran spatie karena `account_type` tidak dapat diubah (ERD [D1]) | ✅ 7 Des: Route API **v3.1** (berkas tetap `..._v3.md`), butir W1–W2 bagian 1.1 dan §4.2 | — | — |
| M18 | Alur kerja tidak sesuai urutan rencana: UserManagement, Configuration, Timeline selesai sebelum Auth; tes lama memakai `Sanctum::actingAs` dan `Seed::bindRealReaders()` | ✅ Tidak lagi relevan: Auth (PR #31) dan semua kontrak S4 asli sudah di `main` | — | — |
| M19 | Impor pengguna: `QUEUE_CONNECTION=sync` di `.env.example`, padahal Route API menjanjikan 202 + antrean | 🟡 Arah berubah 7 Des (`e253e37`): impor kini **sinkron** lewat draf pratinjau → konfirmasi (`user_imports.status` `draft`, `preview_rows`, `created_accounts`; migrasi 019), tidak lagi lewat antrean. `ProcessUserImport` (`ShouldQueue`) masih ada. `.env.example` kini `QUEUE_CONNECTION=sync`, `SESSION_DRIVER`/`CACHE_STORE=file` untuk laptop (lihat M37) | Route API v3.1 (202) tidak sesuai lagi; impor 500 baris sinkron perlu diukur ulang terhadap NFR waktu respons | Putuskan: hapus `ProcessUserImport` atau pakai untuk impor besar; perbarui Route API (M33); ukur ulang tes `slow` impor |
| M20 | Impor pengguna memakai bcrypt 10 putaran (akun manual ≥ 12) agar 500 baris < 60 dtk | Keputusan, perlu disetujui | NFR-25 membolehkan ≥ 10 | Tim menyetujui; catat di ADR |
| M21 | Seeder yang mengisi `id` eksplisit harus memanggil `setval(pg_get_serial_sequence(...))` (kolom identity tidak ikut maju) | ✅ Diterapkan: trait `Database\Seeders\Concerns\ResetsIdentitySequences`, dipakai `StudyProgramSeeder` dan `ContractSampleSeeder`; diuji | — | S-10.6 |
| M22 | Tes fitur butuh kontainer PostgreSQL menyala; Docker Desktop sering mati sehingga tes gagal `SQLSTATE[08006]` | ✅ `scripts/dev.ps1` menyalakan Docker Desktop bila daemon mati, `docker compose up -d`, menunggu `pg_isready`; `-Test` menjalankan Pint + Pest, `-Migrate` menjalankan migrasi ke dua database | — | — |
| M23 | `tests/Arch` dan `tests/Contracts` kosong; tidak ada tes kontrak asli vs Fake | ✅ `chore/m1-tahap-a`: Arch (30 tes), kunci permukaan, `ContractParityTest` (kontrak penguji, `ReadinessService`, `DocumentReader`, `ProgressReader`; lima kontrak lain sudah dibandingkan di `ContractSampleSeederTest`). Memakai hanya `ContractSampleSeeder` karena `DatabaseSeeder` kini juga menjalankan seeder demo yang menambah dosen dan penugasan di luar skenario | — | — |
| M24 | Implementasi S5–S6 menambah atau mengubah detail Route API v3: unduhan `/file/{file}/unduh` (bukan `/files/{file}/download`), `POST /files/{file}/preview-url`, `GET CP/required-documents`, `GET /announcements?scope=mine`, nama rute menu Dosen `m1.lecturer.*`, jendela pendaftaran dari kegiatan timeline "Pendaftaran…", similarity yang ditolak boleh dikirim ulang, penetapan penguji 409 sebelum publikasi pembimbing | ✅ 7 Des: Route API v3.1 butir W3–W16 (dicocokkan dengan `php artisan route:list`: 128 endpoint API Modul 1 + halaman web), termasuk `/kelola-akun`, `/dashboard`, `/pengumuman`, `/kelompok-saya`, `/sk-pembimbing`, `PATCH CP/stages/{stage}/status`, `GET /timeline`, isi pengumuman (`body`, `target_type`, `study_program_ids[]`, draf), ekspor SK, koreksi "spatie team" dan `Data/`. Bagian B (Modul 2) tidak diubah | — | Rachel meninjau; kabari Kelompok 5 dan Frontend |
| M25 | Dua branch UI Kifran belum di-PR | ✅ Sebagian besar selesai: `feat/m1-ui-figma` digabung (PR #48), termasuk halaman Kelola Akun. Commit `feat/m1-kelola-akun-ui` sendiri tidak digabung; periksa lalu tutup branch | — | Kifran |
| M26 ⚠ | Kelompok 5 belum menyediakan `AssessmentStatusProvider` asli | Terbuka (dicek 9 Des: satu-satunya implementasi `NullAssessmentStatusProvider`) padahal Modul 2 sudah punya pengajuan, jadwal, nilai, keputusan, revisi, kelulusan | Kartu kemajuan penilaian di Beranda/ruang kelompok selalu `not_started`; uji integrasi T-7.5 tidak bisa lolos | Kelompok 5 mengimplementasikan dari tabel M06–M11 + tes kontrak (`ContractParityTest` pola yang sama); target sebelum T-7.5 |
| M27 ⚠ | `main` (`e214099`) gagal boot: `Documents/bindings.php` punya pernyataan `use` ganda hasil resolusi merge PR #86 (`Cannot use ... DocumentReader because the name is already in use`); seluruh tes gagal | ✅ Diperbaiki di `chore/m1-tahap-a` (satu set `use`) | Siapa pun yang menarik `main` tidak bisa menjalankan aplikasi/tes sampai perbaikan digabung | Gabungkan `chore/m1-tahap-a` secepatnya. CI (S-11.4) akan menangkap kasus seperti ini |
| M28 ⚠ | Pemblokir migrasi tidak berlaku di tes: Laravel 13 tidak memicu `CommandStarting` saat `runningUnitTests()`, sehingga `Artisan::call('migrate:fresh')`/`db:wipe`/`RefreshDatabase` dari tes menghapus semua tabel `ta_paperless_test` (terjadi 7 Des saat menulis `PlatformTest`; dipulihkan dengan `npm run db:migrate:test`) | ✅ Diperbaiki: `SharedServiceProvider` mengganti 9 perintah skema dengan `App\Shared\Console\BlockedSchemaCommand` lewat `Artisan::starting` (berlaku di terminal, kode, dan tes); listener lama tetap sebagai lapis kedua. `PlatformTest` memanggil perintah perusak dengan koneksi palsu agar aman bila pemblokir rusak | Anggota tim yang pernah menjalankan tes berisi `migrate:fresh` perlu memeriksa `ta_paperless_test` | — |
| M29 ⚠ | Halaman asli `GET /sk-pembimbing` (Grouping, PR #86) tidak punya nama route, sehingga halaman prototipe dengan URI sama (`m1.dokumen-resmi.index`, hanya `role:baaf`, PR #48) ikut didaftarkan dan menimpanya: Koordinator mendapat 403, BAAF melihat data contoh. Ditemukan saat mencocokkan route untuk M24; tes `SkPembimbingTest` gagal di `main` | ✅ Diperbaiki di `chore/m1-tahap-a`: halaman asli memakai nama menu `m1.dokumen-resmi.index` (prototipe otomatis tidak didaftarkan), unduhan tetap `m1.supervisors.sk.download`. `SkPembimbingTest` + `PrototypesTest` 59 lolos | Halaman asli yang belum memakai nama route menu bisa tertimpa prototipe dengan cara yang sama | Aturan dicatat di Route API v3.1 §4.6: halaman asli wajib memakai nama route menu |
| M30 | PHP lokal (Windows) tanpa ekstensi `intl`, padahal view Registration memakai `Number::format` → `PendaftaranTest` halaman web gagal di lokal (CI memasang `intl`). Dua tes `Modul2/Revisions` (Kelompok 5) juga gagal karena label "Sisa N hari" selisih satu hari tergantung jam dijalankan | 🟡 `intl` sudah tercantum di prasyarat `README.md` dan aktif di laptop Kifran (9 Des); tiap anggota perlu mengaktifkannya. Tes Revisions bergantung jam: lihat hasil suite di §11 | Tes lokal tidak hijau walau kode benar | Aktifkan `extension=intl` di `php.ini` lokal; Kelompok 5 menambatkan waktu tes (`Carbon::setTestNow`) |
| M31 ⚠ | Pekerjaan Modul 1 sejak 7 Des (44 commit non-merge: Guidance, WeeklyReports, Monitoring, Readiness, M00-11, migrasi 019–025, penghapusan SK Pembimbing) masuk `main` lewat push langsung dan merge dari berkas `.bundle`, **tanpa PR, review kedua, maupun CI** | Terbuka | Tidak ada bukti CI hijau untuk `main` saat ini; perubahan migrasi bersama (019, 023) dan kontrak penguji tidak di-ack Kelompok 5; `build-tracker.md` tidak lagi mencerminkan kode | Admin: proteksi `main` (wajib PR + CI + 1 review) begitu Q-13 diputuskan; sementara itu sepakati aturan tim "tanpa push langsung". Jalankan CI (atau `scripts/dev.ps1 -Test`) pada `0c0f687` dan catat hasilnya di §11 |
| M32 ⚠ | Fitur yang dibangun 6–9 Des **hanya punya route web**: Guidance (jadwal, MoM, formulir bimbingan), WeeklyReports (LA, feedback), Monitoring (pemantauan, validasi MoM/LA), Readiness (halaman kesiapan), topik dosen (`/topik-saya`, `/topik-dosen`), pengajuan perubahan (`/pengajuan-perubahan`), draf penguji (`/penetapan-penguji`). `route:list` 9 Des: 128 endpoint API Modul 1, tidak satu pun untuk M04-01…08, -12…-15 maupun M05-08 (selain `copy-config` M01-08) | Terbuka | Melanggar DoD butir 1 dan Route API v3 §M04/M05; tes wajib §18.6 berbasis API (401/403/404/409/422) tidak ada untuk fitur ini; klien SPA/seluler tidak bisa memakainya. Folder `tests/Features/Modul1/Monitoring` kosong (cakupannya menumpang di `LaMingguanTest`) | Keputusan tim (Q-32): (a) bangun controller API tipis di atas Service yang sudah ada + tes §18.6, atau (b) catat penyimpangan resmi di Route API v3.2 dan DoD. Rekomendasi: (a) untuk M04-01…03, -12…-14 dan M05-08 (dipakai alur inti), sisanya (b) |
| M33 | Dokumen acuan tertinggal dari kode setelah 7 Des: `ERD.md` v1.8.2 (belum memuat migrasi 019–025: `examiner_drafts`, `title_proposals.topic_id`, `user_imports` draf, kategori pengumuman `mahasiswa`/`dosen`, template `lembar_bimbingan`, constraint `users_username_lowercase_check` dicabut, keunikan tanpa beda huruf tetap dijaga indeks `users_username_lower_unique` dari migrasi 01), `SCHEMA.md` (masih "18 migrasi"), Route API v3.1 (masih memuat `GET /exports/supervisor-sk`, `/sk-pembimbing`, impor 202; belum memuat halaman `/kelompok/{group}/{jadwal,mom,formulir-bimbingan,la,kesiapan}`, `/pemantauan-bimbingan`, `/validasi-mom`, `/validasi-dokumen`, `/penetapan-penguji`, `/topik-*`, `/pengajuan-perubahan`), `ARCHITECTURE.md` (kontrak internal baru `GroupActivityReader`, `GuidanceProgressReader`, `WeeklyReportReader`, `RequestMemo`), `build-tracker.md` | Terbuka | Kelompok 5, Frontend, dan penguji membaca aturan yang sudah tidak berlaku | Rachel: `ERD.md` v1.8.3, `SCHEMA.md`, Route API v3.2 (dicocokkan dengan `route:list`), `ARCHITECTURE.md`; Thimoty/Kifran: `build-tracker.md`. Ke depan: DoD butir 10 |
| M34 | Perubahan lingkup dan aturan yang hanya tercatat di pesan commit: (1) FR-M03-07 SK Pembimbing (Must S6) dihapus seluruhnya; (2) username/NIM disimpan dan dicocokkan **persis** (login peka huruf besar/kecil), NIM mahasiswa dikapitalkan; (3) akun yang dibuat BAAF hanya Mahasiswa/Dosen/Koordinator; (4) usulan judul wajib proposal PDF, dosen hanya melihat kode kelompok, topik hanya ke pemiliknya; (5) penetapan penguji lewat draf lalu publikasi; (6) kategori pengumuman per peran | Terbuka | Penilaian proyek mengacu SRS 57 FR; tanpa catatan resmi, M03-07 terhitung Must yang tidak dikerjakan. Login peka huruf besar/kecil bisa membingungkan pengguna | Eliza/Rachel: konfirmasi klien (Q-30, Q-31), catat di SRS (tabel perubahan + Bagian 6 keterlacakan) dan Route API v3.2 |
| M35 | Dua migrasi memakai nomor urut yang sama `20261207000019` (`m00-akun-peran-dosen-impor-draf` milik Kelompok 4 dan `m10-catatan-nilai-administrasi` milik Kelompok 5). Migrasi 019 juga menambah `users.can_supervise/can_examine` yang langsung dihapus lagi di 020 | Terbuka (tidak merusak: Sequelize mengurutkan nama lengkap) | Risiko tabrakan urutan bila dua kelompok membuat migrasi di hari yang sama | Aturan §6: cek nomor terakhir di `main` sebelum membuat migrasi, satu PR migrasi per kelompok per hari, label `ack:k4`/`ack:k5` untuk tabel bersama |
| M36 | Daftar halaman prototipe Modul 1 (`Features/Prototypes/routes/web.php`) kini semuanya tertimpa halaman asli; yang masih dipakai hanya prototipe Modul 2. `MODUL1_PROTOTYPE_PAGES` bawaan `true` | Terbuka | Di server, halaman Modul 2 yang belum dibangun Kelompok 5 akan tampil dengan **data contoh** kepada pengguna sungguhan | Hapus entri `$pages` Modul 1; set `MODUL1_PROTOTYPE_PAGES=false` di produksi (M37) dan sepakati dengan Kelompok 5 kapan prototipe Modul 2 dimatikan |
| M37 | Konfigurasi produksi belum dirumuskan: `.env.example` kini dioptimalkan untuk laptop (`SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`); `docker-compose.yml` hanya berisi PostgreSQL; penjadwal wajib (`la:send-reminders` per jam, `files:prune-orphans` harian, `m2:revisions-check-deadlines` harian) belum punya cron `schedule:run`; HTTPS/HSTS hanya lewat `MODUL1_FORCE_HTTPS=true`; baris lama perlu `php artisan security:encrypt-columns`; cadangan (`docs/BACKUP.md`) belum dijadwalkan | Terbuka | M00-11 dan M04-15 tidak berfungsi penuh di server tanpa langkah ini | T-7.6: tulis `docs/DEPLOYMENT.md` + `.env.production.example` (driver `database`, `queue:work`, cron `schedule:run`, `MODUL1_FORCE_HTTPS=true`, `MODUL1_PROTOTYPE_PAGES=false`, `APP_DEBUG=false`), layanan app/worker/scheduler di Compose |
| M38 | Branch basi menumpuk: 104 dari 110 branch remote sudah tergabung ke `main` (dicek 9 Des), dan branch lokal percobaan (`hasil-*`, `feat/nama-*`, `m1-revisi`) | Terbuka | Anggota bisa salah mengambil basis branch | Hapus setelah dicek (§2.1 tabel branch) |
| M39 ⚠ | `ExaminerPlanningService::cancel` (tombol Batalkan di `/penetapan-penguji`, migrasi 024) menonaktifkan penguji aktif langsung di `group_lecturers`, di luar `ExaminerAssignmentService`, **tanpa notifikasi** ke dosen dan **tanpa memeriksa** apakah Modul 2 sudah menjadwalkan sidang atau ada nilai dari penguji itu | Terbuka | Jadwal/lembar nilai Modul 2 bisa merujuk penguji yang sudah dicabut; dosen tidak tahu tugasnya dicabut | Tolak (409) bila kelompok sudah punya jadwal/nilai asesmen (butuh pembacaan dari Modul 2: tambahkan ke `AssessmentStatusProvider` atau kontrak baru, `ack:k5`); kirim notifikasi lewat `NotificationService`; tambah tes |
| M40 | Laptop tim memakai PHP berbeda versi (Kifran 8.5.10, CI 8.4). Di PHP 8.5, `ContractSurfaceTest` gagal karena tipe balikan `self` tertulis sebagai nama kelas lengkap (positif palsu, 4 metode di `Common` dan `FileRule`). Ekstensi `gd` juga belum ada di prasyarat `README.md`, sehingga 2 tes Modul 2 gagal di lokal | Terbuka (ditemukan 9 Des) | Tes lokal merah walau kode benar; anggota bisa tergoda "memperbaiki" kunci kontrak | Normalisasi `self`/`static` di `contractSurface()` (bandingkan dengan nama kelas pemilik) tanpa mengubah `surface.lock.json`; samakan versi PHP tim dengan CI (8.4) atau tambah 8.5 ke matriks CI; tambah `gd` ke prasyarat `README.md` (dan pastikan tersedia di CI) |

---

## 3. Tahap A — Menyelesaikan setup (sebelum Sprint 4)

Urutan mengikuti Panduan v4. Kode lengkap tiap langkah ada di panduan itu; tabel ini hanya daftar kerja dan kriteria selesai.

### A0. Persiapan

| ID | Tugas | Selesai bila |
|---|---|---|
| S-0.1 | Commit perubahan `User.php`, `UserFactory.php`, `docs/ERD.md` di branch `chore/...` | `git status` bersih |
| S-0.2 | Salin dokumen acuan ke `docs/` (atau `docs/ref/`): Spesifikasi Kontrak v1.0, Keputusan Struktur Repo, SRS Rev30Nov, drawDB SQL Part 1–4, Perubahan ERD v1.8 | Semua dokumen yang dirujuk panduan bisa dibuka dari repo |

**Status (7 Des):** S-0.1 ✅. S-0.2 ✅: `docs/ref/` berisi SRS Rev30Nov (Markdown dari .docx; 57 FR, NFR, antarmuka Modul 2, keterlacakan sprint), Spesifikasi Kontrak v1.0, dan Perubahan ERD v1.8. Berkas asli Keputusan Struktur Repo tidak tersedia; isinya yang dirujuk dokumen lain (§1–§3.5, §7) sudah ada di `architect.md` §5–6 dan `ARCHITECTURE.md` (ditambah tabel "Kepemilikan tabel" yang dicocokkan dengan model Eloquent), dipetakan di `docs/ref/README.md`. drawDB SQL tidak disalin (digantikan `schema/` dan `ERD.md` v1.8.2).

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

**Status (7 Des, `chore/m1-tahap-a`):** S-8.1 ✅ (keputusan M12: Modul 1 + Smoke + Contracts; Modul 2 menyusul atas keputusan Kelompok 5), S-8.2 ✅ (`ModuleBoundariesTest`: R1 untuk 20 fitur, R4, R11, R12, kontrak tidak memakai modul), S-8.3 ✅ (`ContractRulesTest`: + tanpa `Collection`, strict types), S-8.4 ✅ (`ContractSurfaceTest` + `surface.lock.json`: metode, parameter, properti, konstanta, case, jenis kelas), S-8.5 ✅ (`PlatformTest`; menemukan M28), S-8.6 ✅, S-8.7 ✅ (`ContractParityTest`). **Gerbang 8 lolos:** Arch 30, Contracts 28, Smoke lolos; Pint seluruh repo lolos. Catatan: `arch()` butuh `memory_limit` > 128M (dipasang 1G di `phpunit.xml`). **9 Des:** digabung ke `main` lewat PR #87. Fitur baru `Guidance`, `WeeklyReports`, `Monitoring`, `Readiness` menambah kontrak internal (`GuidanceProgressReader`, `WeeklyReportReader`, `GroupActivityReader`) yang sudah dijaga aturan R1 di `ModuleBoundariesTest`; Livewire `$wire.upload` kini juga dijaga tes arsitektur (`35a0bdf`).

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
| S-10.4 | Tulis migrasi per kelompok tabel (urutan di bawah). SQL drawDB **hanya acuan kolom**, jangan dijalankan | ✅ Terverifikasi di PostgreSQL 17.12: 8 migrasi naik, `undo:all` bersih (0 tabel), naik lagi (54 tabel); `schema/tests/constraints.sql` 24/24 PASS. `ERD.md` v1.8.2 kini mengikuti migrasi (M16 ✅); tinjauan Rachel belum tercatat |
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
| `20261207000019-m00-akun-peran-dosen-impor-draf` | `user_imports.status` + `draft`/`cancelled`, `preview_rows`, `created_accounts` (impor sinkron, M19); `users.can_supervise/can_examine` (dihapus lagi di 020) |
| `20261207000020-m03-usulan-judul-topik-proposal` | `title_proposals.topic_id` (FK `topics`, usulan yang mengambil topik dosen); hapus `can_supervise/can_examine` |
| `20261208000021-m01-template-lembar-bimbingan` | `form_templates.type` + `lembar_bimbingan` |
| `20261209000022-m00-kategori-pengumuman-peran` | `announcements.category` + `mahasiswa`, `dosen` |
| `20261209000023-m00-username-huruf-besar` | Cabut `users_username_lowercase_check` (username persis; unik tanpa beda huruf lewat `users_username_lower_unique`) |
| `20261209000024-m03-draf-penguji` | Tabel baru `examiner_drafts` (draf pasangan penguji sebelum publikasi; CHECK penguji berbeda) |
| `20261209000025-m00-nim-huruf-kapital` | Data: NIM mahasiswa yang sudah ada dikapitalkan |

Per 9 Des: 26 migrasi (16 Modul 1 di atas + 10 Modul 2: 10–18 dan `20261207000019-m10-catatan-nilai-administrasi`), 83 tabel + `sequelize_meta` di kedua database. Tabel Modul 1 kini 55 (54 + `examiner_drafts`). Semua perubahan ini belum masuk `ERD.md`/`SCHEMA.md` (M33).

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

**Status (7 Des, `chore/m1-tahap-a`):** S-11.1 ✅ `scripts/dev.ps1` (+ M22). S-11.2 ✅ `README.md`. S-11.3 ✅ `docs/ARCHITECTURE.md`, `docs/SCHEMA.md`, `docs/adr/0001-modular-monolith-features-first.md`, `docs/adr/0002-kontrak-publik.md`, `docs/adr/0003-bcrypt-impor-pengguna.md` (diusulkan, M20), `CHANGELOG-kontrak.md`. S-11.4 ✅ template PR + `ci.yml` (memicu PR/push ke `main` dan `develop`, PHP 8.4); `CODEOWNERS` berisi aturan yang dikomentari sampai organisasi + team ada. S-12.1/S-12.2/S-12.3 🟡: perintah siap di `scripts/github-setup.ps1` (mode lihat diuji), dijalankan admin repo; proteksi branch menunggu Q-13. Gerbang 11 lolos di lokal; Gerbang 12 menunggu admin.

**Status (9 Des):** Fase 11 di `main` (PR #87). Fase 12 belum dijalankan sama sekali (default branch, label, tag, proteksi). Karena `ci.yml` hanya terpicu PR/push ke `main`/`develop`, push langsung ke `main` memang memicu CI, tetapi tanpa proteksi hasil merah tidak menghalangi apa pun; status CI terakhir di `main` belum diperiksa (butuh akses GitHub, `gh auth login`). Tambahan Fase 12 yang perlu dimasukkan ke `github-setup.ps1` atau dikerjakan manual: aturan proteksi `main` (wajib PR, CI hijau, 1 review), hapus branch otomatis setelah merge.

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
| L3 | Grouping | M03-02, -10 (S4), M03-04 bagian publikasi (S4), M03-12 (S5), ~~M03-07 (S6)~~ dihapus 7 Des (M34) | M03-06, -09, -13 | `GroupAccessGate`, `ExaminerCandidateProvider`, `ExaminerAssignmentService` |
| L4 | Titles | M03-03, -04 (S4) | M03-01, -08 | — |
| L4 | Guidance | M04-01, -02, -03 (S5), M04-05, -07 (S6) | M04-04, -11 | — |
| L4 | WeeklyReports | M04-12, -13 (S5), M04-06, -14 (S6) | M04-15 | — |
| L4 | Documents | M05-01, -03, -04 (S6) | — | `DocumentReader` |
| L5 | Readiness | M05-08 (S6) | — | `ReadinessService` |
| L5 | Monitoring | M04-08 (S6) | M04-15 | `ProgressReader` |
| L5 | Workspace | M03-11 (S4 tahap a–b, S5 tahap c) | — | — |
| L5 | Dashboard | M00-14 (S4) | — | — |
| — | Shared | M00-11 (S6), M00-12 (S4) | — | — |

Total menurut SRS Rev30Nov: 47 Must (S4 = 16, S5 = 19, S6 = 12) dan 10 Should. Setelah FR-M03-07 dihapus dari aplikasi (7 Des, M34): **46 Must** (S6 = 11) sampai penghapusan itu disetujui dan dicatat di SRS (Q-30); bila klien menolak, M03-07 kembali menjadi Must yang terbuka dan kode lama dapat dipulihkan dari PR #86.

**Rekap status per 9 Des 2026:**

| Sprint | Must berlaku | Selesai (kode + tes) | Belum tuntas |
|---|---|---|---|
| S4 | 16 | 16 | — |
| S5 | 19 | 19 | — (API M04-01…03, -12, -13 belum ada, M32) |
| S6 | 11 | 10 | M00-11 (HTTPS + HSTS aktif saat deployment, M37); API M04-05…08, -14, M05-08 belum ada (M32) |
| Should | 10 | 9 | M04-11 Google Calendar |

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

**Pembaruan 9 Des:** sisa S4 sudah selesai di `main`: Shared M00-12 ✅ (uji CSRF 419 otomatis di `tests/Smoke/Shared/MiddlewareStackTest.php`, header keamanan + tes "semua route wajib login" di `KeamananNfrTest`), UserManagement ✅ (halaman Kelola Akun + impor draf → konfirmasi, `RevisiAkunTest`), Timeline ✅ (halaman `/timeline`, `TimelineHalamanTest`), Configuration M01-01/-02 ✅ (halaman `/konfigurasi` tab profil + tahapan, `SettingsPageTest`). Tabel di bawah adalah catatan 5 Des.

**Realisasi Sprint 4** (semua di `main`; dicek 5 Des 2026):

| Urutan | Fitur | Status | Yang sudah ada / yang kurang |
|---|---|---|---|
| 1 | Shared M00-12 | 🟡 | PR #21: HTTPS/HSTS nonaktif, CORS, limiter `web`, stack route. `feat/m1-auth`: cek akun aktif (`EnsureAccountIsActive`, §18.1 langkah 2) dan paksa ganti kata sandi di stack `WEB`/`API`; `role:*` diuji (Dosen → 403 di route `role:baaf`). Sisa: uji CSRF 419 manual (Pest melewati CSRF) |
| 2 | Auth M00-01, -02, -10, -15 | ✅ PR #31 | `feat/m1-auth`: login web Fortify (halaman FITE), `POST /auth/login` (sesi SPA), `POST /auth/tokens` (`modul1:*`/`modul2:*`), `DELETE /auth/tokens/current`, `POST /auth/logout`, `GET /me` (+ `menus[]`, kelompok MHS), `PUT /me/password`, `/profil`, `/profil/kata-sandi`, paksa ganti kata sandi sementara, akun nonaktif ditolak, limiter `login` 5/menit. 33 tes lolos |
| 3 | MasterData M00-04 | ✅ PR #33 | `feat/m1-master-data`: `GET /study-programs`, CRUD `/academic-periods` (+ `activate` 409 bila sudah ada periode aktif, `deactivate`, hapus 409 bila dipakai/aktif), CRUD `/rooms` (+ `PATCH status`), `DatabaseRoomReader` (kontrak `RoomReader`), halaman Livewire `/master/periode` dan `/master/ruangan`. 22 tes lolos |
| 4 | UserManagement M00-03 | 🟡 API ✅ (PR #22), UI di branch | 13 endpoint `/admin/*` (CRUD akun, status, peran, reset password, `coordinator-holders`, impor Excel + template + unduh kredensial sekali), `UserManagementPolicy`, `ProcessUserImport`, `App\Shared\Spreadsheet`. Halaman Livewire kelola akun/impor/pemegang Koordinator ada di `origin/feat/m1-kelola-akun-ui` (Kifran, belum PR, M25); menu BAAF "Kelola Akun" (`m1.akun.index`) masih redup. Selisih dengan Route API v3 dicatat di v3.1 (M17 ✅); sisa M19, M20 |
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

**Realisasi Sprint 5** (5 Des: 14 dari 19 FR Must; **9 Des: 19 dari 19** di halaman web, baris 8–10 diperbarui):

| Urutan | Fitur | Status | Yang sudah ada / yang kurang |
|---|---|---|---|
| 1 | Files M00-05, M05-05 | ✅ PR #44 | `feat/m1-files`: `DatabaseFileStorageService` (disk privat `modul1/files`, rule `ValidUploadedFile` = ekstensi + MIME asli + ukuran, SHA-256, nama `NIM_Tahap_Jenis_vN`, versi + `replace` dengan kunci advisory), `DatabaseFileAccessService` (resolver bertag `modul1.file_access`, 404 bila tidak dikenali, 403 bila ditolak/akun nonaktif, signed URL 5 menit), `GET /files/{file}`, `POST /files/{file}/download-url`, `POST /files/{file}/preview-url`, `/file/{file}/unduh` dan `/file/{file}/pratinjau` (`signed` + `auth`, hak dan checksum dicek ulang), komponen `<livewire:modul1-files::file-link>`, `files:prune-orphans` (harian). 24 tes lolos. Sisa: resolver di fitur pemilik file lain, tes kontrak asli vs Fake (S-8.7) |
| 2 | Notifications M00-07 | ✅ PR #45 | `feat/m1-notifications` (cabang dari `feat/m1-files`): `DatabaseNotificationService` (penerima dihitung saat dipanggil, baris ditulis `DB::afterCommit`; transaksi batal = tanpa notifikasi; hanya akun aktif; `dedupeKey` per penerima dengan kunci advisory; `notifyGroup` per peran lewat `GroupAccessGate`, pembimbing hanya setelah publikasi), `GET /notifications` (+ `unread=1`, `target_url` dihitung dari `route_name` saat dibaca, `null` bila rute belum ada), `GET /notifications/unread-count`, `POST /notifications/{notification}/read` (milik orang lain 403), `POST /notifications/read-all`, halaman `/notifikasi` (Livewire, filter belum dibaca), lonceng di header (`wire:poll.30s.visible`, 5 terbaru, tandai semua dibaca). 16 tes lolos. Pengirim yang sudah ada (Titles, Grouping, Registration) kini menulis notifikasi asli |
| 3 | Announcements M00-08, -13 | ✅ PR #46 | `feat/m1-announcements` (cabang dari `feat/m1-notifications`): migrasi baru `09-m00-pengumuman-draf` (`published_at` NULL = draf). `AnnouncementManager` (pembuat Koordinator/BAAF aktif; kategori Koordinator `coordinator`/`info`, BAAF `fite`/`baaf`/`info`; Koordinator hanya menargetkan prodinya; isi teks polos; terbit 422 bila judul/isi kosong atau Exp. Date lewat; hanya pembuat yang mengubah/menghapus/menerbitkan/menyematkan; notifikasi ke akun aktif di target saat terbit), `AnnouncementAudience` (terbit + belum lewat Exp. Date + target prodi; BAAF lintas prodi; di luar target 403, draf orang lain 404; disematkan di atas), lampiran PDF ≤ 10 MB lewat `FileStorageService` + resolver `AttachmentFileAccess`, `DatabaseAnnouncementService` (kontrak publik), kontrak internal `AnnouncementFeed` → Beranda. API `/announcements*` (9 endpoint), halaman `/pengumuman`, `/pengumuman/{announcement}`, `/kelola/pengumuman`. 20 tes lolos |
| 4 | Configuration M01-04, M04-10 | ✅ PR #47 | `feat/m1-configuration-docs-templates` (cabang dari `feat/m1-announcements`). M01-04: `RequiredDocumentService` (nama unik per tahap, format dari daftar `ValidUploadedFile`, ukuran 1–100 MB, cakupan per kelompok/per mahasiswa, batas Turnitin/GenAI 0–100, versi konfigurasi naik, hapus 409 bila periode sudah punya kelompok/unggahan → nonaktifkan), `GET/POST CP/stages/{stage}/required-documents`, `GET CP/required-documents`, `PUT/DELETE CP/required-documents/{requiredDocument}`; checklist bisa dibaca MHS/DSN prodinya. M04-10: `FormTemplateService` (DOC/DOCX asli ≤ 5 MB lewat `FileStorageService`, versi baru menggantikan yang aktif), `GET/POST CP/form-templates`, `GET /form-templates` (`available:false` bila belum ada), `POST /form-templates/{formTemplate}/download-url`, resolver `FormTemplateFileAccess`. Halaman `/konfigurasi/{studyProgram}/{period}/dokumen-wajib`, `.../template-form`, `/kelompok/{group}/template` (membuka fitur Template form di ruang kelompok) + pintu menu `/konfigurasi/dokumen-wajib`, `/konfigurasi/template-form`. 14 tes lolos |
| 5 | Registration M01-05, M02-01…04 | ✅ PR #50 | `feat/m1-registration` (cabang dari `feat/m1-configuration-docs-templates`). M01-05: `EligibilityRequirementService` (`number`/`letter`/`file_only`, alternatif setara `[{name, min_value}]` mis. TOEFL/IELTS, nama unik, nonaktifkan per periode, hapus 409 bila dipakai), `CP/eligibility-requirements` (GET/POST/PUT/DELETE/PATCH status). M02-01/-02/-04: `StudentRegistrationService` (draf satu per periode, item tersinkron dengan syarat aktif, isian tervalidasi per tipe, bukti PDF/JPG/PNG ≤ 5 MB lewat `FileStorageService`, ajukan 422 bila item wajib kosong, ajukan ulang 422 bila item bertanda belum diganti, riwayat `created/submitted/decided/resubmitted`, notifikasi Koordinator), `RegistrationWindow` (R7 dari kegiatan timeline "Pendaftaran…"), `GET /me/registration`, `POST /registrations`, `PUT`, `evidences`, `submit`, `resubmit`, `history`. Halaman `/pendaftaran`, `/pendaftaran/riwayat`, `/verifikasi-kelayakan`, `/verifikasi-kelayakan/{registration}`, `/konfigurasi/{prodi}/{periode}/syarat-kelayakan`. 16 tes baru lolos |
| 5 | Grading M01-06 | ✅ PR #86 | `feat/m1-grading` (cabang dari `feat/m1-documents`). `AssessmentComponentService`: pohon komponen per fase (tahap di URL menentukan fase; tahap sefase berbagi pohon), maks. 3 tingkat, simpan sekaligus (node ber-`id` diperbarui, tanpa `id` dibuat, tidak dikirim dihapus), total bobot tiap tingkat = 100% → 422 + `mismatches` (selisih), porsi penilai = 100% (daun tanpa porsi otomatis 100% penanggung jawab), rubrik `{label, description?, max_score}`, versi konfigurasi naik lewat event `GradingConfigChanged` (kiriman sama tidak menaikkan versi), hapus komponen 409 bila periode sudah punya kelompok/nilai. `GET/PUT CP/stages/{stage}/assessment-components` (KOOR ubah, BAAF lihat). Kontrak internal `DatabaseGradingConfigReader` → snapshot kelompok (komponen + skala + klasifikasi apa adanya). Halaman `/konfigurasi/{prodi}/{periode}/penilaian` + pintu `/konfigurasi/penilaian`. 11 tes lolos |
| 7 | Grouping M03-12 + kontrak penguji (+ M03-13 Should) | ✅ PR #51 | `feat/m1-grouping-examiners` (cabang dari `feat/m1-registration`). Kontrak publik asli untuk Modul 2: `DatabaseExaminerCandidateProvider` (dosen aktif prodi tanpa pembimbing, urut nama, beban uji) dan `DatabaseExaminerAssignmentService` (aktor Koordinator prodi, 422 penguji sama/bukan dosen aktif prodi, 409 BR-33 dan sebelum publikasi, penugasan lama dinonaktifkan, notifikasi penguji). M03-12: `GET /lecturer/supervised-groups` + `/anak-bimbingan`. M03-13: `GET /lecturer/examined-groups` (baca saja, kosong + pesan, tulis 405) + `/anak-penguji`; menu Anak penguji hanya tampil bila ada penugasan (kunci `can` di `Menu`). 13 tes lolos |
| 8 | Workspace M03-11 (tahap c) | ✅ 9 Des | Semua fitur tahap c terbuka: Template form, Dokumen, Similarity, Jadwal (`m1.groups.sessions`), MoM (`.moms`), Formulir bimbingan (`.guidance-forms`), LA (`.weekly-reports`), Kesiapan (`.readiness`); panel lipat ruang kelompok (`dc51892`, `4e2462b`). `WorkspaceTest` |
| 9 | Guidance M04-01, -02, -03 | ✅ web (`b5cc0fe`, tanpa PR, M31) · ⬜ API (M32) | Jadwal: ajukan, konfirmasi, tolak, usulkan waktu lain, terima, batal (WIB disimpan UTC). MoM: hanya sesi terkonfirmasi, tanggal maks. 7 hari lalu (`MeetingMinuteService::MAX_BACKDATE_DAYS`), kehadiran, narasumber, action item maks. 3 (M04-04), setujui/kembalikan oleh Pembimbing Utama, batal oleh Koordinator. Halaman `/kelompok/{group}/jadwal`, `/mom`. `BimbinganTest`. Asumsi Q-19 belum dikonfirmasi klien |
| 10 | WeeklyReports M04-12, -13 | ✅ web (`f7d4566`, tanpa PR) · ⬜ API (M32) | LA per minggu dihitung sejak pembimbing dipublikasikan (`35a0bdf`), label Terlambat (`is_late`, tetap diterima), rujukan MoM disetujui, feedback Koordinator terenkripsi (`EncryptedText`). Tenggat bawaan Jumat 23.59, dapat diatur lewat parameter profil prodi `la_deadline` (asumsi Q-20). Halaman `/kelompok/{group}/la`. `LaMingguanTest` |

**Kontrak publik yang harus asli di S5:** `FileStorageService` ✅, `FileAccessService` ✅ (PR #44), `NotificationService` ✅ (PR #45), `AnnouncementService` ✅ (PR #46), `ConfigurationReader` (dokumen wajib ✅ PR #47; komponen, bobot, porsi, rubrik, skala nilai + klasifikasi ✅ PR #86), `ExaminerCandidateProvider` ✅, `ExaminerAssignmentService` ✅ (PR #51).

### 4.4 Sprint 6 — Dokumen, kesiapan, pemantauan, keamanan (12 FR)

| Urutan | Fitur | FR | Pekerjaan utama | Bergantung pada |
|---|---|---|---|---|
| 1 | Grading | M01-07 | Skala nilai (tanpa celah/tumpang tindih 0–100), klasifikasi hasil | Grading S5 |
| 2 | Guidance | M04-05, -07 | Hitung bimbingan valid ("6 dari 8"), formulir bimbingan per fase (validasi Koordinator); `GuidanceProgressReader` | Guidance S5 |
| 3 | WeeklyReports | M04-06, -14 | Approve/return/cancel LA, riwayat LA + feedback; `WeeklyReportReader` | WeeklyReports S5 |
| 4 | Documents | M05-01, -03, -04 | Unggah dokumen per tahap (per kelompok/per mahasiswa, jendela timeline), review pembimbing, bukti Turnitin/GenAI + validasi Koordinator; `DocumentReader`, `DocumentStatusReader`, `SimilarityResultReader` | Configuration, Timeline, Files |
| 5 | Readiness | M05-08 | `ReadinessService::evaluate` (6 syarat per anggota, selalu dihitung ulang) | Guidance, WeeklyReports, Documents |
| 6 | Monitoring | M04-08 | Kelompok tidak aktif (≥ 2 minggu), `ProgressReader` | Guidance, WeeklyReports |
| 7 | ~~Grouping~~ | ~~M03-07~~ | ~~Ekspor data SK Pembimbing (.xlsx) + terbit lewat pengumuman berlampiran~~ — dihapus 7 Des (Q-30) | Announcements |
| 8 | Shared | M00-11 | HTTPS + HSTS aktif, encrypted cast untuk data sensitif (daftar final Q-14) | — |

**Realisasi Sprint 6** (5 Des: 5 dari 12 FR Must; **9 Des: 10 dari 11 FR Must yang berlaku**, M03-07 dihapus; baris diperbarui):

| Urutan | Fitur | Status | Yang sudah ada / yang kurang |
|---|---|---|---|
| 4 | Documents M05-01, -03, -04 | ✅ PR #86 | `feat/m1-documents` (dari `main` `e3ac913`). `DocumentSubmissionService` (checklist per kelompok/per mahasiswa, unggah/unggah ulang oleh anggota dengan validasi dari dokumen wajib, jendela timeline tahap R7, 409 sebelum publikasi pembimbing dan setelah disetujui, review pembimbing dengan komentar wajib untuk revisi), `SimilarityService` (persentase + bukti, `exceeds_limit` + notifikasi pembimbing, satu hasil per dokumen kecuali ditolak, validasi Koordinator prodi dengan catatan wajib saat tolak), `DatabaseDocumentReader` (kontrak publik), resolver `DocumentFileAccess`. 8 endpoint `/groups/{group}/stages/{stage}/documents`, `/document-submissions/*`, `/groups/{group}/similarity-checks`, `/similarity-checks/{id}/validate`; halaman `/kelompok/{group}/dokumen`, `/dokumen/{id}`, `/similarity` (membuka fitur Dokumen dan Similarity di ruang kelompok). 13 tes lolos |
| 1 | Grading M01-07 | ✅ PR #86 | `feat/m1-grade-scale` (cabang dari `feat/m1-grading`). `GradeScaleService`: rentang huruf (unik, maks. 2 karakter, bobot 0–4, 0–100 inklusif 2 desimal) harus menutup 0–100 tanpa celah/tumpang tindih (rentang berikutnya mulai tepat +0,01) → 422 + `issues` (`start`/`end`/`gap`/`overlap`), bobot huruf tidak boleh turun, tepat satu minimum lulus, paling banyak satu huruf maks. jendela Tambahan; klasifikasi hasil (nama unik, urutan = urutan daftar, per `id` diperbarui, hapus 409 bila periode punya kelompok/keputusan sidang); disimpan sekaligus, versi naik lewat `GradingConfigChanged`. `GET/PUT CP/grade-scale` (KOOR ubah, BAAF lihat). Halaman `/konfigurasi/{prodi}/{periode}/skala-nilai` (tombol "Pakai skala S1IF") + pintu `/konfigurasi/skala-nilai`. Snapshot kelompok kini memuat skala + klasifikasi (`gradeFor` asli). 9 tes lolos |
| 7 | Grouping M03-07 | ❌ **Dihapus 7 Des** (`05541b5`, masukan pengguna; M34, Q-30). Menu, route web/API, ekspor, kebijakan, prototipe, dan tes dihapus. Catatan lama: ✅ PR #86 | `feat/m1-supervisor-sk` (cabang dari `feat/m1-grade-scale`). `SupervisorSkExport`: satu baris per mahasiswa anggota aktif (kode/nama kelompok, NIM, nama, kelas, judul, NIP/kode + nama Pembimbing 1 dan 2) untuk kelompok yang pembimbingnya dipublikasikan dan punya Pembimbing 1 serta anggota; sisanya dilewati dengan alasan dan dilaporkan di header `X-Skipped-Groups` (kode kelompok, koma) + `X-Exported-Groups`. Koordinator: periode prodinya (default periode aktif), prodi lain 403; BAAF: semua prodi, `period_id` wajib (422); periode tidak ada 404; tanpa kelompok siap 409 `no_published_groups`. `GET /exports/supervisor-sk` (ability `exportSk`), halaman `/sk-pembimbing` (pratinjau, kelompok dilewati, unduh lewat `/sk-pembimbing/unduh`, tautan ke Kelola Pengumuman untuk menerbitkan SK PDF). 5 tes lolos |
| 5 | Readiness M05-08 | ✅ web (`ad759f4`, `b5cc0fe`) · ⬜ API (M32) | `ReadinessService` asli kini memakai bimbingan valid per mahasiswa dan formulir bimbingan; halaman `/kelompok/{group}/kesiapan` (status "Siap maju"/"Belum siap", unduh SPM). `KesiapanMajuTest`, `ContractParityTest` |
| 6 | Monitoring M04-08 | ✅ web (`f7d4566`, `339e5b1`) · ⬜ API (M32) | `/pemantauan-bimbingan` (kelompok tidak aktif ≥ 2 minggu dihitung sejak publikasi pembimbing, kartu ringkasan sebagai filter, MoM & LA minggu lalu), `/validasi-mom` (validasi MoM & LA), kontrak internal `GroupActivityReader` → Beranda. Tes menumpang di `LaMingguanTest`; folder `tests/Features/Modul1/Monitoring` kosong |
| 2 | Guidance M04-05, -07 | ✅ web (`b5cc0fe`) · ⬜ API | Bimbingan valid per mahasiswa = MoM disetujui + mahasiswa hadir (asumsi Q-19); formulir bimbingan per fase divalidasi Koordinator (`/kelompok/{group}/formulir-bimbingan`, `/validasi-dokumen`); `GuidanceProgressReader`. `BimbinganTest` |
| 3 | WeeklyReports M04-06, -14 | ✅ web (`f7d4566`) · ⬜ API | Setujui/kembalikan oleh Pembimbing Utama, batal + feedback Koordinator (terenkripsi), riwayat LA + feedback; `WeeklyReportReader`. `LaMingguanTest` |
| 8 | Shared M00-11 | 🟡 (`87e1c83`) | ✅ Cast `EncryptedText` (AES-256, `APP_KEY`) untuk feedback LA, catatan pengembalian/pembatalan MoM & LA, revisi formulir, komentar review dokumen, catatan validasi similarity; `php artisan security:encrypt-columns` untuk baris lama; `EnkripsiKolomTest`. ⬜ HTTPS + HSTS: middleware siap, aktif lewat `MODUL1_FORCE_HTTPS=true` di server (M37). Daftar kolom adalah tafsiran tim; konfirmasi Q-14 |

**Kontrak publik yang harus asli di S6:** `DocumentReader` ✅ (PR #86), `ReadinessService` ✅ dan `ProgressReader` ✅ (asli sejak PR #48; isinya dilengkapi saat Guidance/WeeklyReports jadi). Modul 1 mulai membaca `AssessmentStatusProvider` asli dari Kelompok 5 bila sudah tersedia.

### 4.5 Backlog Should (dikerjakan bila Must sprint itu sudah selesai)

| FR | Fitur | Isi | Saran waktu |
|---|---|---|---|
| M03-13 | Grouping | Menu Anak penguji (baca saja). ✅ PR #51 (bersama M03-12) | — |
| M03-06 | Grouping | Beban bimbingan dosen + peringatan kuota. ✅ `SupervisionLoad` (melebihi kuota wajib alasan); `PerubahanKuotaTest` | — |
| M04-15 | WeeklyReports, Monitoring | Pengaturan tenggat LA, pengingat terjadwal, LA belum masuk. ✅ `la:send-reminders` (terjadwal tiap jam di `routes/console.php`, H-1), tenggat di parameter `la_deadline`. Butuh cron `schedule:run` di server (M37) | — |
| M05-06 | Files | Pratinjau PDF inline. ✅ PDF.js tersemat (`resources/js/pratinjau-pdf.js`, `public/vendor/pdfjs`) + pratinjau DOCX (`docx-preview`, `ef11ce9`) | — |
| M04-04 | Guidance | Action item (maks. 3 per MoM). ✅ bagian MoM (`ActionItem`, `b5cc0fe`) | — |
| M03-08 | Titles | Pengajuan ganti judul. ✅ `TopikGantiJudulTest` | — |
| M03-09 | Grouping | Pengajuan ganti pembimbing/anggota. ✅ `/pengajuan-perubahan`; `PerubahanKuotaTest` | — |
| M03-01 | Titles | Topik dari dosen. ✅ `/topik-saya`, `/topik-dosen`; usulan yang mengambil topik hanya tampil ke pemilik topik (migrasi 020); `UsulanProposalTopikTest` | — |
| M01-08 | Configuration | Salin konfigurasi antarperiode. ✅ `ConfigurationCopier`, `POST CP/copy-config`; `SalinKonfigurasiTest` | — |
| M04-11 | Guidance | Sinkron Google Calendar (token AES-256). ⬜ Tabel `google_calendar_tokens` ada, kode belum | Terakhir; butuh kepastian Google Workspace (Q-23). **Usul: resmi dipotong** dan dicatat di SRS bila Q-23 belum terjawab sebelum Sprint 7 |

Selain M03-13 (PR #51), Should yang selesai dibangun di `feat/m1-bimbingan` dan masuk `main` tanpa PR (M31); yang punya endpoint API hanya M01-08 dan M03-13 (M32).

### 4.6 Sprint 7 — Pengujian dan demo keamanan

| ID | Tugas |
|---|---|
| T-7.1 | Demo Kriptografi: hashing password (bcrypt ≥ 12; impor 10, ADR 0003), enkripsi AES-256 (`EncryptedText`: feedback LA, catatan MoM/LA, komentar review, catatan validasi; token Google gugur bila M04-11 dipotong), proteksi akses/API (ability token, rate limit, signed URL 5 menit, CSRF 419, HSTS) |
| T-7.2 | Uji beban 100 pengguna konkuren (p95 ≤ 3 dtk; layanan untuk Modul 2 p95 ≤ 1 dtk). Jalankan di konfigurasi **server** (driver `database`/`redis`, OPcache), bukan di laptop Windows (`docs/PERFORMA-LOKAL.md`); data uji dari `DemoUserSeeder` + `UjiAlurModul1Seeder`. Alat diputuskan Miftahul (mis. k6/JMeter); skenario: login, Beranda, ruang kelompok, unggah MoM/LA, daftar Pemantauan |
| T-7.3 | Uji usability (≥ 80% tugas tanpa bantuan, SUS ≥ 70, tugas inti ≤ 3 klik) |
| T-7.4 | Lighthouse aksesibilitas ≥ 90, tampilan 360 px (Should). Dasar sudah ada: pemindaian axe WCAG A/AA 0 pelanggaran di 17 halaman, 360 px + target sentuh 44 px (`05541b5`); ulangi untuk halaman yang ditambah setelahnya (Beranda baru, Penetapan Penguji, panel ruang kelompok) |
| T-7.5 | Uji integrasi siklus penuh bersama Kelompok 5 (pendaftaran → Surat Keterangan Lulus) untuk presentasi M16. **Prasyarat:** `AssessmentStatusProvider` asli (M26), prototipe Modul 2 dimatikan untuk halaman yang sudah asli (M36) |
| T-7.6 | Deployment (Docker Compose di VPS kampus, Q-12). Rincian di M37: `docs/DEPLOYMENT.md`, `.env.production.example`, layanan app + `queue:work` + scheduler (`schedule:run` tiap menit) + PostgreSQL di Compose, `MODUL1_FORCE_HTTPS=true` di balik TLS, `MODUL1_PROTOTYPE_PAGES=false`, `APP_DEBUG=false`, `npm run build`, migrasi `schema/` (bukan `artisan migrate`), `php artisan security:encrypt-columns` sekali, cron cadangan sesuai `docs/BACKUP.md` + uji pemulihan |
| T-7.7 | Uji regresi keamanan pada server: HTTPS + HSTS aktif (menutup M00-11), header keamanan, akses lintas kelompok/prodi/peran (§18.6) untuk semua route, termasuk route web fitur M04/M05 yang belum punya API (M32) |

### 4.7 Sisa pekerjaan berprioritas (per 9 Des 2026)

Urutan ini menggantikan urutan sprint untuk pekerjaan yang tersisa. Prioritas P1 harus selesai sebelum T-7.2/T-7.5 dimulai.

| Prio | Pekerjaan | Butir | PJ usulan | Selesai bila |
|---|---|---|---|---|
| P1 | Proteksi `main` + default branch + label (`github-setup.ps1 -Apply`), aturan "tanpa push langsung" | M8, M31, S-12.1, S-12.2 | Eliza (admin repo) | PR wajib CI hijau + 1 review; default branch `main` |
| P1 | Jalankan CI/suite lengkap (termasuk `slow`) pada `main` saat ini, catat hasilnya, perbaiki yang merah | M31 | Miftahul | CI hijau di `main`, dicatat di §11 |
| P1 | Putuskan dan kerjakan API M04/M05 (controller tipis di atas Service + tes §18.6), atau catat penyimpangan | M32, Q-32 | Thimoty (Guidance, WeeklyReports), Bona (Readiness, Monitoring) | Route API v3.2 dan `route:list` cocok; tes 401/403/404/409/422 ada |
| P1 | Konfirmasi lingkup ke klien: hapus M03-07, login peka huruf, impor sinkron, asumsi Q-19/Q-20, daftar enkripsi Q-14, potong M04-11 | M34, Q-30, Q-31, Q-14, Q-19, Q-20, Q-23 | Eliza + Rachel | Jawaban tercatat di §8 dan SRS (tabel perubahan) |
| P1 | Batalkan penguji: cek status asesmen + notifikasi | M39 | Bona (+ ack Kelompok 5) | 409 bila sudah dijadwalkan/dinilai; dosen menerima notifikasi; tes |
| P1 | `AssessmentStatusProvider` asli | M26 | Kelompok 5 (dikawal Eliza) | Kartu kemajuan Modul 2 di Beranda/ruang kelompok menampilkan data asli; tes kontrak |
| P2 | Sinkronkan dokumen acuan: `ERD.md` v1.8.3, `SCHEMA.md`, Route API v3.2, `ARCHITECTURE.md` (kontrak internal baru, `RequestMemo`), `CHANGELOG-kontrak.md`, `build-tracker.md` | M33 | Rachel (acuan), Kifran (tracker) | Semua dokumen menyebut 26 migrasi dan route 9 Des |
| P2 | Tag `contracts-v1.0.0` (permukaan tidak berubah sejak 7 Des) + kabari Kelompok 5 | S-12.3 | Eliza | Tag ada di remote |
| P2 | Konfigurasi produksi dan dokumen deployment | M36, M37, T-7.6 | Bona + Thimoty | Aplikasi berjalan di server uji dengan HTTPS, worker, scheduler, cadangan |
| P2 | Tes yang kurang: folder `Monitoring`, skenario Readiness tanpa bimbingan valid, impor 500 baris sinkron (`slow`) | M32, M19 | Miftahul | Tes ada dan lolos |
| P2 | Tes lokal hijau: normalisasi `self` di `ContractSurfaceTest`, versi PHP tim = CI, ekstensi `gd` | M40, M30 | Miftahul | Suite lokal 0 gagal di laptop semua anggota |
| P3 | Rapikan: daftar prototipe Modul 1, `ProcessUserImport` bila tidak dipakai, branch basi, aturan penomoran migrasi | M35, M36, M38, M19 | Kifran, Bona | — |
| P3 | Kelompok 5: pindahkan tes Modul 2 ke `tests/Pest.php` | M12 | Kelompok 5 | 0 berkas `uses()` |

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
9. Masuk `main` **lewat PR** dengan CI hijau dan satu review (QA atau Backend lain); tidak ada push langsung atau merge dari berkas `.bundle` (M31).
10. Bila PR mengubah migrasi, route, atau aturan bisnis: `ERD.md`/`SCHEMA.md`, Route API, dan `build-tracker.md` diperbarui di PR yang sama (M33). Perubahan yang menyimpang dari SRS dicatat sebagai pertanyaan di §8 sebelum digabung (M34).
11. Aksi Livewire memanggil Service yang sama dengan API dan tidak memakai nama yang bentrok dengan alias `$wire` (`upload`, dll.; dijaga tes Arch sejak `35a0bdf`).

---

## 6. Alur kerja branch dan PR

- Satu PR per fitur per FR (atau per kelompok FR kecil). Nama branch: `feat/m1-<fitur>-<ringkas>`, `fix/m1-...`, `chore/...`.
- Setup Tahap A dipecah menjadi PR kecil berurutan: (1) Fase 5–6, (2) Fase 7 kerangka + `Common`, (3) Fase 8 tes, (4) Fase 10 skema per 2–3 migrasi, (5) Fase 9 porting layout, (6) Fase 11–12.
- PR yang mengubah kontrak publik diberi label `contract:additive` atau `ack:k5`. PR yang mengubah tabel bersama diberi `ack:k5`.
- Migrasi yang sudah dijalankan di lingkungan bersama tidak boleh diubah; buat migrasi baru.
- **Penomoran migrasi (M35):** sebelum membuat migrasi, tarik `main` dan pakai nomor urut berikutnya setelah migrasi terakhir (lintas Kelompok 4 dan 5); jangan pakai nomor yang sama walau kode modulnya berbeda. Migrasi yang mengubah tabel milik kelompok lain atau tabel bersama (`users`, `files`, `announcements`, `notifications`) diberi label `ack:k4`/`ack:k5` dan menunggu persetujuan pemiliknya.
- **Tanpa push langsung ke `main` (M31).** Branch fitur boleh di-rebase/merge dari `main`; penggabungan ke `main` hanya lewat PR. Jangan bertukar kode lewat berkas `.bundle`; push branch ke `origin` agar CI berjalan.
- Satu PR sebaiknya ≤ ±800 baris perubahan di luar tes; pekerjaan besar seperti `feat/m1-bimbingan` (Guidance + WeeklyReports + Monitoring + Readiness + Should) dipecah per FR agar bisa direview.
- Setelah digabung, hapus branch remote-nya (M38).

---

## 7. Dependensi dengan Kelompok 5

| Kapan | Modul 1 menyerahkan | Status (9 Des) | Modul 1 menerima |
|---|---|---|---|
| Awal S4 | Tag `contracts-v1.0.0` + Fake + `SampleData`; skema bersama | 🟡 Kontrak, Fake, skema, kunci permukaan, `CHANGELOG-kontrak.md` di `main` (PR #87); tag belum ada di remote (dicek 9 Des), menunggu admin (`scripts/github-setup.ps1 -TagContracts`) | Konfirmasi K5 tidak memakai spatie *teams* |
| S4 | Auth, ability `modul2:*`, Configuration (tahap/timeline), Grouping + pembimbing | ✅ | — |
| S5 | Files, Notifications, Announcements, dokumen wajib, `ExaminerCandidateProvider`, `ExaminerAssignmentService` | ✅ (PR #44–#47, #51) | — |
| S5 | Bobot/rubrik (`ConfigurationReader` lewat Grading M01-06), seed skala nilai | ✅ PR #86 (komponen, porsi, rubrik, skala nilai + klasifikasi; templat S1IF di halaman). Data contoh `ContractSampleSeeder` tetap memakai skala lamanya | — |
| S6 | `DocumentReader` | ✅ PR #86 | — |
| S6 | `ReadinessService`, `ProgressReader` (bimbingan valid) | ✅ Bimbingan valid per mahasiswa dan formulir bimbingan kini masuk perhitungan (`b5cc0fe`); kesetaraan dengan Fake diuji (`ContractParityTest`) | `AssessmentStatusProvider` asli (**masih belum ada** 9 Des, M26) |
| S7 | Lingkungan uji integrasi bersama (server uji, data demo lintas modul) | ⬜ | Daftar halaman Modul 2 yang sudah asli, agar prototipe dimatikan (M36) |

Perilaku asli yang berbeda dari Fake dicatat di `CHANGELOG-kontrak.md` (bagian "Belum dirilis") dan perlu dikabarkan ke Kelompok 5: penetapan penguji ditolak 409 sebelum pembimbing dipublikasikan; `AnnouncementService::publish` oleh Koordinator dengan `studyProgramIds` kosong otomatis ke prodinya; `activeExaminingCount` menghitung lintas periode.

**Perubahan 7–9 Des yang perlu dikabarkan ke Kelompok 5 (belum tercatat di `CHANGELOG-kontrak.md`):**

- Penetapan penguji oleh Koordinator kini lewat **draf** (`examiner_drafts`, migrasi 024): draf tidak membuat penugasan, peran, maupun notifikasi; baru saat dipublikasikan `ExaminerAssignmentService::assign` dipanggil. Permukaan kontrak tidak berubah, tetapi `current()` bernilai `null` selama penguji masih draf. Aksi **Batalkan** (`ExaminerPlanningService::cancel`) mencabut penguji aktif langsung di `group_lecturers` (M39).
- Username/NIM kini disimpan persis dan login peka huruf besar/kecil (migrasi 023, 025); kode Modul 2 yang mencari pengguna dengan `lower(username)` atau menganggap username huruf kecil perlu diperiksa.
- Kategori pengumuman bertambah `mahasiswa`/`dosen` (migrasi 022); `AnnouncementService` dari Modul 2 tetap memakai kategori lama.
- SK Pembimbing (FR-M03-07) dihapus; bila Modul 2 merujuk data SK atau route `m1.supervisors.sk.download`, rujukan itu kini mati.

---

## 8. Pertanyaan terbuka yang memblokir

Per 9 Des banyak pertanyaan tidak lagi memblokir kode karena implementasi sudah memilih satu tafsiran; yang dibutuhkan kini **konfirmasi** agar tafsiran itu sah. Kolom "Memblokir" untuk butir seperti itu ditulis "konfirmasi". Pertanyaan baru: Q-12, Q-23 (sebelumnya dirujuk tetapi tidak tercatat), Q-30–Q-32.

| ID | Pertanyaan | Memblokir | Siapa memutuskan |
|---|---|---|---|
| Q-B1 | ✅ **Terjawab di migrasi** (3 Des): `student`, `lecturer`, `coordinator`, `baaf`, `service`. Dicatat di `ERD.md` v1.8.2 bagian 10 | — | SA Kelompok 4 |
| Q-B2 | ✅ **Terjawab di migrasi** (3 Des): `academic_periods.status` = `draft`/`active`/`inactive`; `ta_registrations.status` = `draft`/`pending`/`eligible`/`needs_fix`/`ineligible`. Dicatat di `ERD.md` v1.8.2 bagian 10; tinggal tinjauan Rachel | — | SA Kelompok 4 |
| Q-05 | Tanggal Sprint 4–7 dan presentasi; sprint berjalan saat ini | Penjadwalan rencana ini | PM |
| Q-13 | Paket GitHub (CODEOWNERS/proteksi branch di repo private) | S-12.2 | PM |
| Q-12 | Detail server deployment: VPS kampus atau lainnya, OS, domain, sertifikat TLS, akses SSH, siapa pengelolanya, batas waktu siap | T-7.6, T-7.2, T-7.5, M00-11 (HTTPS) | PM + dosen/klien |
| Q-14 | Daftar data sensitif yang dienkripsi. **Tafsiran yang diimplementasikan (`87e1c83`):** feedback LA, catatan pengembalian/pembatalan MoM & LA, catatan revisi formulir bimbingan, komentar review dokumen, catatan validasi similarity. Tidak dienkripsi: NIM, nama, judul, nilai | Konfirmasi; demo S7 | Tim + dosen Kriptografi |
| Q-15 | Koordinator membuka semua ruang kelompok prodinya; pengelola template hanya Koordinator (diimplementasikan demikian di PR #47; BAAF hanya melihat/mengunduh) | Workspace, Configuration | Klien (konfirmasi) |
| Q-19 | Cara menghitung bimbingan valid; batas mundur MoM 7 hari. **Tafsiran yang diimplementasikan:** valid per mahasiswa = MoM disetujui Pembimbing Utama **dan** mahasiswa tercatat hadir; MoM maks. 7 hari ke belakang; hanya dari sesi terkonfirmasi | Konfirmasi | Klien |
| Q-20 | Tenggat default LA. **Tafsiran:** Jumat 23.59 WIB tiap minggu, dapat diubah lewat parameter `la_deadline` profil prodi; minggu dihitung sejak pembimbing dipublikasikan; LA terlambat tetap diterima dengan label | Konfirmasi | Klien |
| Q-23 | Apakah kampus memakai Google Workspace dan mengizinkan OAuth aplikasi untuk sinkron Google Calendar (M04-11)? Bila tidak terjawab sebelum Sprint 7, M04-11 resmi dipotong | M04-11 | PM + klien |
| — | Endpoint `coordinator-holders` dipakai atau cukup pola nonaktifkan + buat akun baru | UserManagement | Kelompok 4 |
| — | ~~Impor pengguna lewat antrean~~ Diganti impor sinkron draf → konfirmasi (`e253e37`, M19). Sisa: apakah `ProcessUserImport` dihapus | UserManagement | Kelompok 4 |
| Q-16 | Aturan pengumuman. **Tafsiran terbaru (`fb51ea2`, migrasi 022):** kategori Info, Mahasiswa (target prodi S1IF/S1SI/S1TE), Dosen, FITE; kategori Mahasiswa hanya tampil bagi mahasiswa prodi target, Dosen bagi dosen dan Koordinator. Tafsiran PR #46 lainnya (Koordinator hanya ke prodinya, tempat terbit bawaan `Sitoluama`) belum dicek ulang setelah perubahan ini | Konfirmasi | Klien + Amos |
| Q-24 | Jendela pendaftaran TA: konvensi kegiatan timeline bernama "Pendaftaran…" (PR #50) atau penanda khusus; ajukan ulang dibatasi jendela atau tidak | Registration, Timeline | Koordinator + Thimoty |
| Q-25 | Skala nilai huruf syarat kelayakan `A, AB, B, BC, C, D, E` berlaku untuk semua prodi? | Registration | Rachel / klien |
| Q-26 | Hasil similarity yang ditolak Koordinator boleh dikirim ulang (implementasi `feat/m1-documents`)? Dokumen yang sudah disetujui boleh dibuka ulang pembimbing? | Documents | Klien |
| Q-29 | ~~Kolom data SK Pembimbing~~ Gugur bila Q-30 disetujui (fitur dihapus) | — | — |
| Q-28 | Skala S1IF: huruf minimum lulus dan huruf maks. jendela Tambahan = C (mengikuti data contoh seeder), padahal AC-F08.6-02 menyarankan Tidak Lulus di bawah 57 (BC)? Konvensi batas +0,01 cukup, mengingat `gradeFor` memakai nilai tanpa pembulatan (nilai 79,495 tidak punya huruf)? | Grading, Modul 2 (F10.3) | Rachel + Kelompok 5 |
| Q-27 | Komponen penilaian diikat per fase (skema tanpa `stage_id`), jadi Seminar Proposal dan Sidang TA-I berbagi pohon; cukup, atau perlu `stage_id`? Jumlah `max_score` rubrik harus 100? Perlu kolom urutan komponen (kini urut id)? | Grading, Modul 2 (F08) | Rachel + Kelompok 5 |
| Q-30 | FR-M03-07 (SK Pembimbing, **Must** S6) dihapus dari aplikasi pada 7 Des atas masukan pengguna. Siapa yang meminta, dan apakah klien/dosen pengampu menyetujui penghapusan Must ini? Bila ya: catat di SRS (Bagian 2.4 "dikeluarkan", FR-M03-07 sengaja kosong, keterlacakan Sprint 6 = 11 FR). Bila tidak: pulihkan dari PR #86 | Penilaian lingkup, §4.1 | Eliza + Rachel + klien |
| Q-31 | Login dan NIM/NIP **peka huruf besar/kecil** (username disimpan persis, NIM mahasiswa dikapitalkan, migrasi 023/025), padahal sebelumnya semua username huruf kecil. Disetujui? Bagaimana pesan kesalahan login dan petunjuk bagi mahasiswa yang mengetik `11s24028`? | Auth, UserManagement, M34 | Klien + Amos |
| Q-32 | Apakah fitur M04 (Guidance, WeeklyReports, Monitoring) dan M05-08 (Readiness) **wajib** punya REST API `/api/v1` seperti Route API v3, atau cukup halaman web? (lihat M32) | M32, DoD butir 1, T-7.2 | Tim (Rachel + Backend) + dosen |

---

## 9. Langkah berikutnya (minggu ini, mulai 9 Des)

Butir v0.6 (PR `chore/m1-tahap-a`, Guidance/WeeklyReports, halaman konfigurasi/timeline, uji CSRF, M00-11 enkripsi) sudah selesai. Daftar kerja lengkap ada di §4.7; ringkasan per orang:

1. **Eliza (admin repo):** `.\scripts\github-setup.ps1 -Apply` (label, default branch `main`, M8), lalu proteksi `main` (wajib PR + CI + 1 review; M31) dan `-TagContracts`. Putuskan Q-05, Q-12, Q-13. Bawa Q-14, Q-19, Q-20, Q-23, Q-30, Q-31 ke klien dalam satu pertemuan; minta Kelompok 5 menetapkan tanggal `AssessmentStatusProvider` (M26).
2. **Seluruh tim:** mulai hari ini tidak ada push langsung ke `main` (§6). Setujui ADR 0003 (M20). Putuskan Q-32 (API M04/M05).
3. **Miftahul:** jalankan suite lengkap (non-`slow` + `slow`) dan CI pada `main` saat ini; catat hasil di §11; tambah tes `Monitoring` dan tes §18.6 untuk route web M04/M05.
4. **Rachel:** `ERD.md` v1.8.3 + `SCHEMA.md` (migrasi 019–025), Route API v3.2 (hapus SK Pembimbing, tambah halaman M04/M05, impor sinkron, hasil Q-32), catatan perubahan SRS untuk M03-07 (Q-30); kabari Kelompok 5 butir di §7.
5. **Bona:** M39 (Batalkan penguji); draf `docs/DEPLOYMENT.md` + `.env.production.example` (M37); API Readiness/Monitoring bila Q-32 = (a).
6. **Thimoty:** API Guidance/WeeklyReports bila Q-32 = (a); tinjau kode `feat/m1-bimbingan` yang masuk tanpa review (Guidance, WeeklyReports) sebagai reviewer kedua.
7. **Kifran:** perbarui `build-tracker.md` sampai 9 Des; hapus daftar prototipe Modul 1 (M36); tutup branch basi (M25, M38); selanjutnya kirim pekerjaan lewat PR per fitur.
8. **Amos:** siapkan skenario usability T-7.3 berdasarkan alur yang sudah lengkap (pendaftaran → siap maju); bahas Q-31 (pesan login) dan Q-16.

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
| S6 | ~~Grouping M03-07 (ekspor SK)~~ | — | — | Dihapus 7 Des (M34, Q-30) |
| S6 | Shared M00-11 (HTTPS, enkripsi) | Bona | — | Eliza: Q-14 |
| S7 | T-7.1 demo kriptografi | Bona | — | Seluruh tim |
| S7 | T-7.2 uji beban, T-7.4 Lighthouse | Miftahul | Kifran | |
| S7 | T-7.3 usability | Amos | Miftahul | |
| S7 | T-7.5 uji integrasi dengan K5 | Eliza | Seluruh tim | |
| S7 | T-7.6 deployment | Bona | Thimoty | Termasuk M36, M37; menunggu Q-12 |
| S7 | T-7.7 uji regresi keamanan di server | Miftahul | Bona | Menutup M00-11 (HTTPS + HSTS) |

Backlog Should (§4.5) diambil oleh PJ fitur yang sama setelah Must di sprint itu selesai.

**Realisasi 6–9 Des:** sebagian besar fitur S5–S6 yang di tabel di atas dipegang Thimoty/Bona (Guidance, WeeklyReports, Readiness, Monitoring, Shared M00-11, Timeline/Configuration UI) dan hampir semua Should dikerjakan Kifran di `feat/m1-bimbingan`. Konsekuensinya: (1) PJ yang tercatat belum pernah meninjau kode itu, (2) beban review menumpuk di satu orang. Usulan penyesuaian, perlu disetujui PM: PJ semula menjadi **reviewer wajib** untuk fiturnya (Thimoty: Guidance, WeeklyReports, Timeline, Configuration; Bona: Readiness, Monitoring, M00-11, Penetapan Penguji/M39) dan memegang pekerjaan lanjutan fitur itu (API M32, perbaikan); Kifran kembali fokus pada UI dan `build-tracker.md`. Sprint 7 tetap seperti tabel (T-7.1…T-7.7).

---

## 11. Status kesiapan tugas

Dicek terhadap repo pada 9 Desember 2026 (`main` = `origin/main` `0c0f687`). Baris yang tidak berubah sejak 7 Des dibiarkan.

Legenda: 🟢 **Siap dikerjakan** (semua dependensi terpenuhi) · 🟡 **Siap sebagian** (bisa mulai, tapi ada bagian yang menunggu) · 🔴 **Terblokir** (menunggu tugas/keputusan lain) · ✅ **Selesai**.

Catatan verifikasi: status ✅ hanya dipakai bila buktinya ada di repo dan tesnya lolos.

**Suite 9 Des 2026** (`main` `0c0f687`, laptop Windows, PHP 8.5.10, PostgreSQL 17.11, `ta_paperless_test` di migrasi 025): **1182 tes non-`slow`, 1179 lolos, 3 gagal, 1073 dtk.** Ketiganya karena lingkungan, bukan kode: (1) `ContractSurfaceTest` — PHP 8.5 menuliskan tipe balikan `self` sebagai nama kelas lengkap, sedangkan `surface.lock.json` dibuat dengan PHP 8.4 (berkas `app/Contracts` tidak berubah sejak 7 Des; M40); (2–3) `Modul2/Assessment/AttendanceSheetServiceTest` dan `FeedbackSheetServiceTest` — ekstensi `gd` tidak terpasang (`UploadedFile::fake()->image()`). Grup `slow` tidak dijalankan. Hasil CI di GitHub belum diperiksa (M31).

Suite sebelumnya, 7 Des 2026 (`chore/m1-tahap-a`): 788 tes non-`slow` (7 Des, setelah perbaikan M29): 785 lolos, 3 gagal di luar perubahan Tahap A — `PendaftaranTest` halaman web (PHP lokal tanpa ekstensi `intl` untuk `Number::format`; CI memasang `intl`, M30) dan 2 tes `Modul2/Revisions` milik Kelompok 5 (label "Sisa N hari" selisih satu hari; tes bergantung tanggal/jam). Grup `slow` tidak dijalankan ulang.

Perubahan sejak versi 0.3: PR #27–#51 digabung (Tahap A kecuali Fase 8/11/12, seluruh Sprint 4, 13 FR Sprint 5); M4 dan M18 selesai; ditemukan M22–M26 dan Q-16, Q-24–Q-26.

Perubahan sejak versi 0.4: PR #48 dan #86 digabung (UI Figma, Documents, Grading M01-06/-07, SK Pembimbing; semua 14 kontrak asli); Tahap A diselesaikan di `chore/m1-tahap-a` (Fase 8, 11, skrip Fase 12); M13, M22, M23 selesai, M12 dan M25 sebagian; ditemukan dan diperbaiki M27, M28.

Perubahan sejak versi 0.5: S-0.2 selesai (SRS Rev30Nov Markdown terisi; isi Keputusan Struktur Repo dipetakan ke `architect.md`/`ARCHITECTURE.md` + tabel kepemilikan tabel); M7, M16 (`ERD.md` v1.8.2), M17 dan M24 (Route API v3.1) selesai; ditemukan dan diperbaiki M29 (halaman SK Pembimbing tertimpa prototipe).

Perubahan sejak versi 0.6: PR #87 (`chore/m1-tahap-a`) digabung; `feat/m1-bimbingan-final` masuk `main` tanpa PR (Guidance, WeeklyReports, Monitoring, Readiness, M00-11, 8 Should, migrasi 019–025); M03-07 dihapus; semua S4–S5 Must ✅, S6 10/11; ditemukan M31–M40 dan Q-12, Q-23, Q-30–Q-32 dicatat; Q-14, Q-16, Q-19, Q-20 berubah menjadi konfirmasi atas tafsiran yang diimplementasikan; ditambah §4.7 (sisa pekerjaan berprioritas) dan DoD butir 9–11.

### 11.1 Tahap A

| Tugas | PJ | Status | Menunggu / catatan |
|---|---|---|---|
| S-0.1 | Bona | ✅ | — |
| M10 `UserFactory.php` | Bona | ✅ | Selesai di PR #22 |
| S-0.2 | Rachel | ✅ | SRS Rev30Nov Markdown terisi; isi Keputusan Struktur Repo dipetakan ke `architect.md`/`ARCHITECTURE.md` (`docs/ref/README.md`) |
| Fase 5 | Bona | ✅ | — |
| Fase 6 | Bona | ✅ | — (PR #18) |
| Fase 7 S-7.1, S-7.2 | Thimoty | ✅ | 62/62 berkas, digabung di PR #28 |
| Fase 7 S-7.3 (Fake, `SampleData`) | Thimoty | ✅ | PR #29 |
| Fase 8 S-8.1, S-8.5 | Miftahul | ✅ | `chore/m1-tahap-a`: `tests/Pest.php` (M12 untuk Modul 1), `PlatformTest` |
| Fase 8 S-8.2 | Miftahul | ✅ | `ModuleBoundariesTest`: tidak ada impor lintas fitur; R12 menemukan `Prototypes` tanpa `bindings.php` (diperbaiki) |
| Fase 8 S-8.3, S-8.4 | Miftahul | ✅ | `ContractRulesTest`, `ContractSurfaceTest` + `surface.lock.json` |
| Fase 8 S-8.6 | Miftahul | ✅ | plugin-arch 4.0.2 ikut Pest |
| Fase 8 S-8.7 | Miftahul | ✅ | `ContractParityTest` (M23) |
| Fase 9 S-9.1, S-9.3 | Kifran | ✅ | PR #20 |
| Fase 9 S-9.2 porting layout | Kifran | ✅ | PR #27 |
| Fase 10 S-10.1 s.d. S-10.3 | Thimoty | ✅ | PR #22 |
| Fase 10 S-10.4 | Thimoty | ✅ | Terverifikasi di PostgreSQL 17 (M14, M15); `ERD.md` v1.8.2 mengikuti migrasi (M16) |
| Fase 10 S-10.5 | Thimoty | ✅ | PR #30 |
| Fase 10 S-10.6 seeder | Thimoty | ✅ | PR #30 |
| M13 rapikan Pint | Thimoty | ✅ | 28 berkas dirapikan di `chore/m1-tahap-a`; `pint --test` lolos seluruh repo |
| M14 verifikasi tes Modul 1 | Thimoty + Miftahul | ✅ | 41 tes lolos di PostgreSQL 17 |
| M16 `ERD.md` v1.8.2 (v1.8.1 + migrasi 09), M17 + M24 Route API v3.1 | Rachel | ✅ | Ditulis 7 Des dari migrasi, database, dan `route:list`; Rachel meninjau |
| M29 halaman SK Pembimbing tertimpa prototipe | Bona | ✅ | Diperbaiki di `chore/m1-tahap-a` |
| S-11.1, S-11.2 | Bona | ✅ | `scripts/dev.ps1` (+ M22), `README.md` |
| S-11.3 | Rachel | ✅ | `ARCHITECTURE.md`, `SCHEMA.md`, ADR 0001–0003, `CHANGELOG-kontrak.md` (draf oleh `chore/m1-tahap-a`; Rachel meninjau) |
| S-11.4 | Miftahul | ✅ | Template PR, `ci.yml`; `CODEOWNERS` aktif setelah organisasi/team dibuat |
| S-12.1, S-12.2 | Eliza | 🟢 | `scripts/github-setup.ps1 -Apply` (label + default branch `main`); proteksi `main` menunggu Q-13. **Prioritas P1** karena M31 |
| S-12.3 tag kontrak | Eliza | 🟢 | PR #87 sudah digabung dan permukaan tidak berubah sejak 7 Des: `scripts/github-setup.ps1 -Apply -TagContracts` bisa langsung dijalankan |
| M27, M28 (`main` gagal boot, pemblokir migrasi di tes) | Bona | ✅ | Diperbaiki di `chore/m1-tahap-a`, digabung PR #87 |
| M33 sinkronisasi dokumen acuan (ERD v1.8.3, SCHEMA, Route API v3.2, ARCHITECTURE, tracker) | Rachel + Kifran | 🟢 | Semua bahan ada di §2.1–§2.2 dan `route:list` |
| M37 konfigurasi produksi, `docs/DEPLOYMENT.md` | Bona | 🟡 | Draf bisa mulai; detail server menunggu Q-12 |

### 11.2 Tahap B

Semua FR Must yang berlaku punya kode di `main`. Penghalang yang tersisa bukan lagi dependensi antarfitur, melainkan **mutu dan kelengkapan**: API untuk fitur M04/M05 (M32), review atas kode yang masuk tanpa PR (M31), konfirmasi tafsiran (Q-14, Q-19, Q-20, Q-30, Q-31), dan deployment (M00-11 HTTPS).

Kolom "Jalur" menandai cara kode masuk `main`: PR (direview, CI) atau langsung (M31, perlu review susulan).

| Sprint | Fitur / FR | Status | Jalur | Catatan / sisa |
|---|---|---|---|---|
| S4 | Shared M00-12 | ✅ | PR #21, langsung | Uji CSRF 419 otomatis (`MiddlewareStackTest`), header keamanan + semua route wajib login (`KeamananNfrTest`) |
| S4 | Auth M00-01, -02, -10, -15 | ✅ | PR #31, langsung | Login kini peka huruf besar/kecil (`339e5b1`, `fb51ea2`; Q-31) |
| S4 | MasterData M00-04 | ✅ | PR #33 | — |
| S4 | UserManagement M00-03 | ✅ | PR #22, #48, langsung | Peran yang dapat dibuat BAAF hanya Mahasiswa/Dosen/Koordinator; impor sinkron draf → konfirmasi (M19); NIM persis/kapital (Q-31). Sisa: M20 (ADR 0003), Route API v3.2 (M33) |
| S4 | Timeline M01-03 | ✅ | PR #22, langsung | Halaman `/timeline` + template impor; `TimelineHalamanTest`, `TimelinePeriodeTest` |
| S4 | Configuration M01-01, -02 | ✅ | PR #22, langsung | Halaman `/konfigurasi` (profil, tahapan, tab lainnya); `SettingsPageTest`, `KonfigurasiProdiTest` |
| S4 | Grouping M03-02, -10 | ✅ | PR #34 | — |
| S4 | Titles M03-03, -04 | ✅ | PR #36, langsung | Usulan judul wajib proposal PDF, dosen hanya melihat kode kelompok (`05541b5`, M34); `UsulanProposalTopikTest`, `PenetapanPublikasiPembimbingTest` |
| S4 | Workspace M03-11 (a–b) | ✅ | PR #39 | — |
| S4 | Dashboard M00-14 | ✅ | PR #42, langsung | Beranda formal semua peran (`83bdf4b`, `b6073a0`); kontrak internal `GroupActivityReader` |
| S5 | Files M00-05, M05-05 | ✅ | PR #44, langsung | Komponen `x-ui.unggah-berkas` untuk semua unggahan (`ef11ce9`) |
| S5 | Notifications M00-07 | ✅ | PR #45 | — |
| S5 | Announcements M00-08, -13 | ✅ | PR #46, langsung | Kategori per peran (migrasi 022, Q-16) |
| S5 | Configuration M01-04, M04-10 | ✅ | PR #47, langsung | Template resmi MoM/LA/SPM/lembar bimbingan (migrasi 021) |
| S5 | Grading M01-06 | ✅ | PR #86 | — |
| S5 | Registration M01-05, M02-01…04 | ✅ | PR #50 | — |
| S5 | Grouping M03-12 + kontrak penguji | ✅ | PR #51, langsung | Penetapan Penguji dengan draf (migrasi 024); **M39** |
| S5 | Workspace M03-11 (c) | ✅ | langsung | Semua fitur tahap c terbuka |
| S5 | Guidance M04-01, -02, -03 | ✅ web · ⬜ API | langsung | M32; konfirmasi Q-19; review susulan Thimoty |
| S5 | WeeklyReports M04-12, -13 | ✅ web · ⬜ API | langsung | M32; konfirmasi Q-20; review susulan Thimoty |
| S6 | Grading M01-07 | ✅ | PR #86 | — |
| S6 | Guidance M04-05, -07 | ✅ web · ⬜ API | langsung | M32 |
| S6 | WeeklyReports M04-06, -14 | ✅ web · ⬜ API | langsung | M32 |
| S6 | Documents M05-01, -03, -04 | ✅ | PR #86, langsung | Halaman `/validasi-dokumen` (formulir + similarity terpisah, `35a0bdf`) |
| S6 | Readiness M05-08 | ✅ web · ⬜ API | langsung | Kontrak asli memakai bimbingan valid + formulir; M32 |
| S6 | Monitoring M04-08 | ✅ web · ⬜ API | langsung | Tes belum punya folder sendiri; M32 |
| S6 | ~~Grouping M03-07~~ | ❌ dihapus | langsung (`05541b5`) | Q-30 |
| S6 | Shared M00-11 | 🟡 | langsung (`87e1c83`) | Enkripsi ✅ (konfirmasi Q-14); HTTPS + HSTS aktif saat deployment (M37, T-7.7) |
| S7 | T-7.1 demo kriptografi | 🟢 | — | Semua bahan ada; tunggu Q-14 untuk daftar final |
| S7 | T-7.2 uji beban, T-7.4 Lighthouse | 🟡 | — | Butuh server uji (Q-12, M37); Lighthouse bisa mulai di lokal dengan `npm run build` |
| S7 | T-7.3 usability | 🟢 | — | Alur lengkap sudah ada; `UjiAlurModul1Seeder` mempercepat persiapan data |
| S7 | T-7.5 integrasi dengan K5 | 🔴 | — | M26, M36, server uji |
| S7 | T-7.6 deployment, T-7.7 regresi keamanan | 🔴 | — | Q-12; draf M37 bisa mulai |

### 11.3 Yang bisa dikerjakan sekarang (per anggota)

| Anggota | Tugas 🟢 / 🟡 |
|---|---|
| Eliza | `github-setup.ps1 -Apply` + proteksi `main` + `-TagContracts` (M8, M31, S-12.x); putuskan Q-05, Q-12, Q-13; pertemuan klien untuk Q-14, Q-19, Q-20, Q-23, Q-30, Q-31; tagih M26 ke Kelompok 5 |
| Rachel | M33 (ERD v1.8.3, SCHEMA, Route API v3.2, ARCHITECTURE); catatan perubahan SRS (M34); Q-24, Q-25, Q-27, Q-28 |
| Amos | Skenario usability T-7.3; Q-16, Q-31 (pesan login); periksa halaman baru terhadap Figma |
| Bona | M39; draf `docs/DEPLOYMENT.md` + `.env.production.example` (M37); review susulan Readiness, Monitoring, M00-11; API Readiness/Monitoring bila Q-32 = (a) |
| Thimoty | Review susulan Guidance, WeeklyReports, Timeline, Configuration; API Guidance/WeeklyReports bila Q-32 = (a); putuskan nasib `ProcessUserImport` (M19) |
| Kifran | `build-tracker.md` sampai 9 Des; M36 (hapus daftar prototipe Modul 1); M25, M38 (branch basi); pekerjaan berikutnya lewat PR |
| Miftahul | Suite lengkap + CI pada `main` (catat di §11); tes `Monitoring` dan §18.6 untuk route web M04/M05; alat dan skenario uji beban T-7.2; ajak Kelompok 5 menyelesaikan M12 |

Perbarui tabel 11.1 dan 11.2 setiap kali PR digabung.
