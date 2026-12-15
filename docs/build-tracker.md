# Build Tracker — Modul 1

Acuan: [build-plan.md](build-plan.md). Diperbarui: 7 Desember 2026.

Status: ✅ selesai · 🟡 berjalan · ⬜ belum · ⛔ terblokir

## Ringkasan

| Bagian | Status | Catatan |
|---|---|---|
| Tahap A (setup Fase 5–12) | 🟡 | Fase 5–7 dan 10 ✅ (PR #28, #29, #30); Fase 8 dan 11 ✅ di `chore/m1-tahap-a` (belum di-commit/PR), termasuk M12 (Modul 1), M13, M22, M23 dan perbaikan M27/M28/M29; S-0.2 ✅, `ERD.md` v1.8.2 (M16) dan Route API v3.1 (M17, M24) ✅; tinggal Fase 12 yang menunggu admin repo (`scripts/github-setup.ps1`) |
| 4.2 Sprint 4 | 🟡 | Auth ✅ (PR #31); MasterData M00-04 ✅ (PR #33); Grouping M03-02, -10 ✅ (PR #34); Titles M03-03, -04 ✅ (PR #36); Workspace M03-11 a–b ✅ (PR #39); Dashboard M00-14 ✅ (PR #42); Shared M00-12 🟡 (sisa uji CSRF manual). Semua FR Must S4 punya kode |
| 4.3 Sprint 5 | 🟡 | Files ✅ (PR #44), Notifications ✅ (PR #45), Announcements ✅ (PR #46; migrasi `09`), Configuration M01-04/M04-10 ✅ (PR #47), Registration ✅ (PR #50), Grouping M03-12 + kontrak penguji ✅ (PR #51), Grading M01-06 ✅ (PR #86). Sisa S5: Guidance, WeeklyReports, Workspace tahap c |
| 4.4 Sprint 6 | 🟡 | Documents M05-01, -03, -04 ✅, Grading M01-07 ✅, Grouping M03-07 (dihapus 7 Des 2026: tidak ada fitur SK Pembimbing) (semua PR #86). `DocumentReader`, `ReadinessService`, `ProgressReader` asli (PR #86, #48); semua 14 kontrak kini asli. Readiness/Monitoring (FR), Guidance, WeeklyReports S6, Shared M00-11 belum |
| 4.5 Backlog Should | ⛔ | Bergantung pada fitur Must S4–S6 |
| 4.6 Sprint 7 | ⛔ | Butuh sistem yang sudah berjalan |

## Tahap A — Fase 5 (`App\Shared`) ✅

| ID | Tugas | Status | Berkas |
|---|---|---|---|
| S-5.1 | Pemblokir `migrate*`, `db:wipe`, `schema:dump` | ✅ | `app/Shared/Providers/SharedServiceProvider.php` |
| S-5.2 | Konfigurasi mode kontrak | ✅ | `config/modul1.php` |
| S-5.3 | Hapus `migrate` (dan jejak SQLite) dari skrip `setup` dan `post-create-project-cmd` | ✅ | `composer.json` |
| S-5.4 | Fallback Modul 2 | ✅ | `app/Shared/Fallbacks/NullAssessmentStatusProvider.php` |
| S-5.5 | Provider fallback kontrak | ✅ | `app/Shared/Providers/Modul1ContractFallbackProvider.php` |
| S-5.6 | Urutan provider | ✅ | `bootstrap/providers.php` |

**Gerbang 5 (diverifikasi 1 Des 2026):** `migrate`, `migrate:fresh`, `db:wipe`, `schema:dump` ditolak dengan pesan "diblokir"; `app(AssessmentStatusProvider::class)` → `NullAssessmentStatusProvider`; `php artisan about` jalan; Pint lolos.

**Catatan / sisa:**
- `Modul1ServiceProvider` masih dikomentari di `bootstrap/providers.php`; aktifkan di Fase 6, lalu ulangi Gerbang 5.
- Interface `App\Contracts\Modul2\Assessment\AssessmentStatusProvider` dibuat lebih awal (dibutuhkan fallback). Tanda tangannya diambil dari panduan v4 §5.4 dan **perlu dicocokkan** dengan Spesifikasi Kontrak §3.13 di Fase 7.
- Peta `FAKES` di `Modul1ContractFallbackProvider` masih kosong; diisi di Fase 7 saat Fake dibuat.

## Tahap A — Fase 6 (kerangka 19 fitur) ✅

Dikerjakan di branch `chore/m1-fase-6-kerangka-fitur` (belum di-commit/PR).

| ID | Tugas | Status | Berkas |
|---|---|---|---|
| S-6.1 | Folder dasar | ✅ | `app/Modules/Modul1/{Features,Contracts}`, `tests/{Arch,Contracts,Smoke,Features}`, `scripts/`, `docs/adr/`, `.github/workflows/` (`app/Modules/Modul2/Features` sudah ada dari Kelompok 5) |
| S-6.2 | Skrip pembuat fitur | ✅ | `scripts/new-feature.ps1` |
| S-6.3 | 19 fitur L0 → L5 | ✅ | `app/Modules/Modul1/Features/*`, `tests/Features/Modul1/*` |
| S-6.4 | Provider Modul 1 | ✅ | `app/Modules/Modul1/Modul1ServiceProvider.php`; diaktifkan di `bootstrap/providers.php` |
| S-6.5 | Bersihkan route bawaan (M3) | ✅ | `routes/api.php` (hapus `GET /user`), `routes/web.php` (`/` → `/dashboard`) |
| S-6.6 | Pola komponen Livewire 4 | ✅ | `Livewire::addNamespace("modul1-<slug>")` di provider; dicatat di `docs/ARCHITECTURE.md` |

**Gerbang 6 (diverifikasi 3 Des 2026):** 19 folder fitur, 19 `bindings.php`; `composer dump-autoload` dan `php artisan route:list` tanpa error (21 route, tidak ada lagi `api/v1/user`); namespace Livewire `modul1-master-data` → `App\Modules\Modul1\Features\MasterData\Livewire`; Pint lolos.
**Gerbang 5 diulang:** `migrate`, `migrate:fresh`, `db:wipe`, `schema:dump` tetap ditolak "diblokir".

**Catatan / sisa:**
- Skrip panduan v4 (`Set-Content`) menulis CRLF sehingga Pint gagal (`line_ending`). Skrip di repo sudah diganti menulis LF; panduan sudah diperbarui ke v4.1.
- `/` mengarah ke `/dashboard`, tetapi route `/dashboard` dan `/login` baru ada setelah fitur Dashboard/Auth (sementara 404).
- `docs/ARCHITECTURE.md` masih draf; isi lengkap di S-11.3.
- `php artisan route:list` butuh ±30 detik di folder OneDrive.

## Tahap A — Fase 7 S-7.1, S-7.2 (kontrak publik v1.0.0) ✅

Branch `feat/m1-fase7-kontrak-publik`, digabung ke `main` lewat PR #28. Acuan: Panduan v4.1 §7.1–7.2, `docs/ref/Spesifikasi_Kontrak_Publik_Modul1_v1.0_30Nov.md` §3.

| Domain (§) | Berkas | Status | Catatan |
|---|---|---|---|
| `Common` (3.1) | 5 | ✅ sudah ada | Tidak diubah |
| `Groups` (3.2) | 5 | ✅ baru | `GroupRole`, `GroupMember`, `GroupLecturer`, `GroupSummary`, `GroupAccessGate` |
| `Examiners` (3.3) | 5 | ✅ baru | `ExaminerCandidate`, `ExaminerAssignment`, `ExaminerConflictException`, `ExaminerCandidateProvider`, `ExaminerAssignmentService` |
| `Timeline` (3.4) | 4 | ✅ sudah ada | Tidak diubah |
| `Configuration` (3.5) | 10 | ✅ sudah ada | Tidak diubah |
| `Files` (3.6) | 8 | ✅ 6 baru | `FileRule`, `FileStoreRequest`, `FileMetadata`, `SignedFileUrl`, `FileStorageService`, `FileAccessService` |
| `Notifications` (3.7) | 2 | ✅ sudah ada | Tidak diubah |
| `Announcements` (3.8) | 3 | ✅ baru | `AnnouncementDraft`, `AnnouncementRef`, `AnnouncementService` |
| `MasterData` (3.9) | 5 | ✅ 2 baru | `RoomData`, `RoomReader` |
| `Documents` (3.10) | 4 | ✅ baru | `SubmissionStatus`, `SimilarityResult`, `SubmittedDocument`, `DocumentReader` |
| `Readiness` (3.11) | 4 | ✅ baru | `ReadinessCheck`, `MemberReadiness`, `GroupReadiness`, `ReadinessService` |
| `Progress` (3.12) | 4 | ✅ baru | `GuidanceProgress`, `GroupProgress`, `CalendarEvent`, `ProgressReader` |
| `Modul2\Assessment` (3.13) | 3 | ✅ 2 baru, 1 ditimpa | `AssessmentPhase`, `StageAssessmentStatus` baru; `AssessmentStatusProvider` disamakan dengan §3.13 (tipe elemen `StageAssessmentStatus`, bukan `object`) |
| **Total** | **62** | ✅ | 35 baru + 1 ditimpa + 26 tetap; ditambah `app/Contracts/Modul1/Fakes/.gitkeep` |

Isi berkas diambil langsung dari blok kode §3 (satu class per berkas, `use` hanya yang dipakai), jadi tidak ada tahap `TODO: salin`.

**Gerbang 7 (diverifikasi 3 Des 2026):** 62 berkas di `app/Contracts`; tidak ada `TODO`; `php -l` lolos semua; `composer dump-autoload` lolos; 62 tipe termuat lewat autoload (class/interface/enum); `php artisan about` jalan; `pint --test` lolos untuk 36 berkas baru/diubah; `tests/Smoke` + `tests/Features/Modul2` 27 lolos.

**Catatan / sisa:**
- 26 berkas lama dibandingkan dengan §3: semuanya sama kecuali `Common`, yang punya tambahan kompatibel: helper `ResourceNotFoundException::for()`, `NotAuthorizedException::for()`, `RuleViolationException::because()`, dan dua exception pertama tidak `final` (spesifikasi: `final`). Dibiarkan karena sudah dipakai kode PR #22. Perlu diputuskan sebelum kunci permukaan (S-8.4): ikuti spesifikasi (tambah `final`) atau catat sebagai bagian v1.0.0.
- `NullAssessmentStatusProvider` tetap mengembalikan daftar kosong dan masih cocok dengan interface baru. §3.13 menyebut "semua tahap `NotStarted`"; daftar kosong dibaca begitu oleh Modul 1.
- `pint --test` di `app/Contracts` masih gagal untuk 6 berkas lama (`Configuration` 4, `Notifications` 2; M13); bukan dari tugas ini.
- Belum: S-8.3/S-8.4 (tes kontrak dan kunci permukaan), tag `contracts-v1.0.0` (S-12.3). S-7.3 dikerjakan di bagian berikut.

## Tahap A — Fase 7 S-7.3 (Fake + `SampleData`) ✅

Branch `feat/m1-fase7-fake-sampledata`, digabung ke `main` lewat PR #29. Acuan: Spesifikasi Kontrak §5.1–5.4. Model jendela timeline dan beberapa nilai disesuaikan lagi di Fase 10 (lihat bagian berikut).

| Berkas | Isi |
|---|---|
| `app/Contracts/Modul1/Fakes/SampleData.php` | Id tetap §5.3: prodi 1 `S1IF`, periode 1, tahap 1 Sempro (`ta_1`), tahap 2 Sidang TA-II (`ta_2`). Pengguna M1–M9 (id 1–9), D1–D4 (101–104), K1 (201), B1 (301). Kelompok 1–4 (`TAIF-1`…`TAIF-4`), kegiatan timeline, dokumen wajib, id file contoh |
| 14 `Fake*.php` | `FakeGroupAccessGate`, `FakeExaminerCandidateProvider`, `FakeExaminerAssignmentService`, `FakeTimelineWindowService`, `FakeConfigurationReader`, `FakeFileStorageService`, `FakeFileAccessService`, `FakeNotificationService`, `FakeAnnouncementService`, `FakePeriodReader`, `FakeRoomReader`, `FakeDocumentReader`, `FakeReadinessService`, `FakeProgressReader` |
| `app/Shared/Providers/Modul1ContractFallbackProvider.php` | Peta `FAKES` diisi 14 kontrak (§5.2) |
| `tests/Smoke/Contracts/FakeSampleScenarioTest.php` | 28 tes: pengikatan 14 Fake, skenario TAIF-1…4, BR-33, otorisasi/validasi, notifikasi, file, pengumuman, master data, mode `auto` |

**Skenario yang dipenuhi (§5.3):**

| Kelompok | Perilaku Fake |
|---|---|
| `TAIF-1` | Pembimbing D1/D2 dipublikasikan; bimbingan 8/8; dokumen disetujui; similarity `pass`; `ready = true`; jendela `Normal` |
| `TAIF-2` | Bimbingan 6/8; Turnitin `pending`; `ready = false` dengan tepat 2 `reasons` |
| `TAIF-3` | Pembimbing belum dipublikasikan (`rolesIn` dosen kosong, `lecturers` kosong); belum ada penguji |
| `TAIF-4` | Jendela `Normal` tutup, `Extra` terbuka; `$at` setelah Extra → `WindowClosedException`; penguji D3/D4 sudah ada |
| BR-33 | `assign(1, D1, D3, K1)` → `ExaminerConflictException`; `assign(3, D3, D4, K1)` berhasil |

**Verifikasi (3 Des 2026):** 77 berkas di `app/Contracts` (62 kontrak + 15 Fake/SampleData); `tests/Smoke/Contracts` 28 lolos (84 assertion); `tests/Smoke` + `tests/Features/Modul2` 55 lolos; `pint --test` lolos untuk berkas baru/diubah. Mode `auto`: `PeriodReader` tetap memakai implementasi asli, `GroupAccessGate` memakai Fake.

**Catatan / keputusan:**
- Fake didaftarkan dengan `singleton`, bukan `bind` seperti contoh §5.2. Alasannya, Fake yang mencatat (`FakeNotificationService::sent()`, `FakeFileStorageService::stored()`, `FakeAnnouncementService::published()`, penetapan di `FakeExaminerAssignmentService`) harus memakai instance yang sama selama satu tes. Implementasi asli tidak terpengaruh.
- Tanggal jendela timeline ditambatkan ke hari ini (T−7…T+7; TAIF-4: Normal T−14…T−7, Extra T−1…T+6), sehingga fase "sekarang" stabil kapan pun tes dijalankan. Geser `$at` untuk fase lain.
- Sesuai §3.4, `Extra` dianggap terbuka. Pada waktu sekarang, `WindowClosedException` untuk TAIF-4 hanya muncul bila `$at` di luar jendela Extra. Skenario §5.3 menyebut keduanya; perlu dipastikan dengan Kelompok 5 bahwa ini yang dimaksud.
- Nilai string mengikuti CHECK skema: `ta_1`/`ta_2`, `approval_chain`, `supervisor`/`coordinator`, `per_group`/`per_student`, `odd`/`even`.
- Tes memakai `uses(TestCase::class)` sementara, seperti tes Smoke lain (M12/S-8.1).
- Belum: tes kontrak bersama Fake vs asli dengan pola `->with(['fake', 'real'])` (S-8.7). `ContractSampleSeeder` selesai di Fase 10.

## Tahap A — Fase 10 (skema, driver, seeder) ✅

Branch `feat/m1-fase10-database-seeder`, digabung ke `main` lewat PR #30. Database: kontainer Docker `ta-paperless-pg` (PostgreSQL 17.12). Service Windows `postgresql-x64-17` yang juga memakai port 5432 sudah dihentikan dan diubah ke Manual.

| ID | Tugas | Status | Hasil |
|---|---|---|---|
| S-10.1–10.3 | Proyek Node, config, helper | ✅ PR #22 | `npm ci` di `schema/`. Perlu `schema/.env` (salin dari `schema/.env.example`); `config.js` membaca `schema/.env`, bukan `.env` akar |
| S-10.4 | Verifikasi 8 migrasi | ✅ | DB sementara `ta_schema_check`: naik → 54 tabel; `constraints.sql` 24/24 PASS; `undo:all` → 0 tabel; naik lagi → 54. DB sementara dihapus |
| S-10.5 | Migrasi + driver `database` | ✅ | `ta_paperless` dan `ta_paperless_test` masing-masing 54 tabel + `sequelize_meta`. `.env.example` dan `.env` lokal: `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` = `database` (diuji: tulis cache, antre job). `phpunit.xml` tetap `array`/`array`/`sync` |
| S-10.6 | Seeder Laravel | ✅ | Lihat tabel berikut |

| Seeder | Isi | Lingkungan |
|---|---|---|
| `RoleSeeder` | 4 peran spatie dari `AccountType::assignableRoleNames()` | semua |
| `StudyProgramSeeder` | S1IF (1), S1SI (2), S1TE (3), upsert per id | semua |
| `ContractSampleSeeder` | Skenario §5.3 dengan id `SampleData`: 2 periode, 4 ruangan, 15 pengguna + peran, pemegang akun Koordinator, konfigurasi + 2 tahap + rantai approval, 4 dokumen wajib, 4 kegiatan timeline, komponen penilaian/skala/klasifikasi, 9 pendaftaran, 4 kelompok (snapshot dari `ConfigurationSnapshotBuilder` asli), anggota, judul, pembimbing/penguji, 22 bimbingan (jadwal + MoM disetujui), 21 pengumpulan dokumen, 6 cek similarity, 46 file | local/testing |
| `DemoUserSeeder` | BAAF awal `baaf`; Koordinator `koordinator.s1si`/`koordinator.s1te`; akun demo dari `config/modul1.php` (menggantikan `DemoPeranSeeder` S-9.2, berkas lama dihapus) | BAAF: semua (di luar local wajib `SEED_BAAF_PASSWORD`); sisanya local/testing |
| `Concerns\ResetsIdentitySequences` | `setval` setelah id eksplisit (M21) | — |

**Gerbang 10 (diverifikasi 3 Des 2026):** 55 tabel di `ta_paperless_test` (54 + `sequelize_meta`); `php artisan db:seed` sukses di `ta_paperless` dan aman dijalankan ulang; `php artisan test --exclude-group=slow` 103 lolos (483 assertion) + `--group=slow` 1 lolos; DB tes kosong setelah tes; Pint lolos untuk berkas baru/diubah.

**M14 dan M15 selesai:** 40 tes fitur Modul 1 PR #22 + 1 tes `slow` (impor 500 baris, 42,7 dtk) lolos di PostgreSQL 17.

**Tes baru:** `tests/Features/Modul1/Seeders/ContractSampleSeederTest.php` (7 tes): id = `SampleData`, skenario TAIF-1..4, M21, seeder bisa diulang, dan **implementasi asli = Fake** untuk `PeriodReader`, `ConfigurationReader`, `TimelineWindowService` pada data contoh.

**Perubahan pada Fake S-7.3 (agar sama dengan implementasi asli dan skema):**
- Jendela timeline kini **per tahap** untuk semua kelompok (seperti `WindowService` asli), bukan per kelompok: tahap 1 Normal terbuka; tahap 2 Normal tutup, Tambahan terbuka. Skenario TAIF-4 (`Extra`, `WindowClosedException` setelah Tambahan) diuji pada tahap 2 Sidang TA-II. Kunci `extra_window` per kelompok dihapus.
- `activitiesForStage` hanya `ta_activity`; `between` ikut jendela Tambahan.
- `SampleData::PARAMETERS` (parameter prodi lengkap) dipakai Fake dan seeder; sebelumnya Fake memakai parameter ringkas (ditemukan tes perbandingan).
- TAIF-2: GenAI 6% + bukti terisi, karena `similarity_checks.genai_percent`/`genai_proof_file_id` NOT NULL.
- `FakePeriodReader`: 3 prodi aktif, sama dengan `StudyProgramSeeder`.
- `FakeSampleScenarioTest`: 29 tes (tambah tes jendela per tahap).

**Catatan / sisa:**
- Tanggal jendela timeline ditulis relatif terhadap hari seeding. Seed ulang (kosongkan DB lewat `cd schema && npm run db:migrate:undo:all && npm run db:migrate`, lalu `php artisan db:seed`) bila fase sudah bergeser.
- Snapshot grading diisi seeder dari tabel yang sama selama `GradingConfigReader` (Grading, S5) belum ada. Sejak `feat/m1-grading` reader asli terikat, jadi `SnapshotBuilder` mengisinya sendiri dan cabang cadangan seeder tidak terpakai.
- Laporan mingguan (LA) belum di-seed; `missing_reports`/`isInactive` di `FakeProgressReader` belum punya padanan data.
- `koordinator.demo` dilewati karena prodi 1 sudah punya Koordinator K1 (`koordinator.if`); pakai akun itu untuk demo Koordinator.
- `DemoUserSeeder` membaca `env('SEED_BAAF_PASSWORD')` langsung; bila config di-cache di server, set variabel sebelum `config:cache` atau jalankan tanpa cache.
- Worker antrean (`queue:work`) untuk impor pengguna belum dijalankan (M19 sebagian).
- Review ERD oleh Rachel (M16) masih terbuka.

## Tahap A — Fase 8 (Pest, Arch, kunci kontrak) ✅ dan perbaikan M27, M28

Branch `chore/m1-tahap-a` dari `main` `e214099` (PR #86). Belum di-commit/PR. Acuan: Panduan v4 §8.1–8.5, Spesifikasi Kontrak v1.0 §5.4, §6.1, §6.4.

| ID | Tugas | Status | Berkas / catatan |
|---|---|---|---|
| S-8.1 | `tests/Pest.php` | ✅ | `pest()->extend(TestCase)->in('Contracts', 'Smoke')`; `extend(TestCase)->use(DatabaseTransactions)->in('Features/Modul1')`. `uses()` dihapus dari 28 tes fitur Modul 1 dan 2 tes Smoke (beserta impor yang tidak terpakai). Tes Modul 2 tidak diubah (keputusan Kelompok 5, M12) |
| S-8.2 | `tests/Arch/ModuleBoundariesTest.php` | ✅ | R1 untuk setiap fitur (20, termasuk `Prototypes`), R4 (Modul2 tidak memakai Modul1), kontrak publik/internal tidak memakai fitur, R11, R12 (`bindings.php` mengembalikan larik). R12 menemukan `Features/Prototypes` tanpa `bindings.php` → ditambah (kosong) |
| S-8.3 | `tests/Arch/ContractRulesTest.php` | ✅ | Tanpa Eloquent, tanpa `Collection`, Fake tidak memakai modul, DTO `readonly` (kecuali exception dan Fakes), strict types |
| S-8.4 | `tests/Contracts/ContractSurfaceTest.php` + `surface.lock.json` | ✅ | Merangkum metode (termasuk konstruktor DTO, `static`, variadik), properti publik, konstanta, case enum, dan jenis kelas (`final readonly class`, `extends`). Kunci 683 baris, 16 interface. Tambahan `Common` (helper `for()`/`because()`, dua exception tidak `final`) ikut dikunci sebagai bagian v1.0.0 (dicatat di `CHANGELOG-kontrak.md`) |
| S-8.5 | `tests/Smoke/PlatformTest.php` | ✅ | `/up`, folder migrasi Laravel kosong, 7 perintah skema diblokir (perintah perusak dipanggil dengan koneksi palsu), 14 kontrak memakai implementasi asli (bukan Fake) dalam mode `auto` |
| S-8.6 | `arch()` tersedia | ✅ | plugin-arch 4.0.2. `arch()` butuh memori > 128M (PHP berhenti "Premature end of PHP process"); `phpunit.xml` kini `<ini name="memory_limit" value="1G"/>` |
| S-8.7 | `tests/Contracts/ContractParityTest.php` | ✅ | 13 skenario §5.3 × `fake`/`real`: calon penguji TAIF-1 (D3, D4, urut nama), beban uji D3, BR-33, penguji TAIF-4, kesiapan TAIF-1/2/3, dokumen TAIF-1 (disetujui)/TAIF-3 (belum diunggah)/kelompok tak dikenal, kemajuan M1/Koordinator/D3. Implementasi asli di atas `RoleSeeder` + `StudyProgramSeeder` + `ContractSampleSeeder` saja |

**M27 — `main` gagal boot.** `app/Modules/Modul1/Features/Documents/bindings.php` di `e214099` berisi dua set `use` (versi `ba63fc9` Kifran dan versi PR Documents digabung tanpa membuang salah satunya) → `Cannot use App\Contracts\Modul1\Documents\DocumentReader as DocumentReader because the name is already in use`; aplikasi dan seluruh tes gagal. Diperbaiki menjadi satu set `use`. `DatabaseDocumentReader` yang aktif adalah milik fitur Documents (tidak berubah sejak `4ccff03`).

**M28 — pemblokir migrasi tidak berlaku di tes.** Laravel 13 hanya memicu `CommandStarting` bila tidak `runningUnitTests()` (`Foundation\Console\Kernel::rerouteSymfonyCommandEvents`). Akibatnya `Artisan::call('migrate:fresh')` dari tes **benar-benar mengosongkan `ta_paperless_test`** (terjadi saat menulis `PlatformTest`; database pengembangan `ta_paperless` tidak tersentuh; dipulihkan dengan `npm run db:migrate:test`, 83 tabel). Perbaikan: `App\Shared\Console\BlockedSchemaCommand` (menolak di `run()` sebelum opsi dibaca) menggantikan `migrate`, `migrate:fresh`, `migrate:install`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `migrate:status`, `db:wipe`, `schema:dump` lewat `Artisan::starting`; listener `CommandStarting` tetap sebagai lapis kedua. Dicek di terminal (`php artisan migrate:fresh --database=...` → "diblokir") dan di tes.

**Pint (M13):** `vendor/bin/pint` merapikan 28 berkas lama (kontrak `Configuration`/`Notifications`, fitur Configuration/Timeline/UserManagement/Registration, `App\Shared`, `UserFactory`, 4 tes Modul 1). Tidak ada berkas Modul 2. `pint --test` lolos untuk seluruh repo. Permukaan kontrak tidak berubah (hanya format).

**Verifikasi (7 Des 2026):** Arch 30 tes lolos (820 assertion), Contracts 28 tes lolos (55 assertion), Smoke lolos (termasuk 23 tes `PlatformTest`). Seluruh suite: 788 tes non-`slow` (7 Des, setelah perbaikan M29): 785 lolos, 3 gagal di luar perubahan Tahap A — `PendaftaranTest` halaman web (PHP lokal tanpa ekstensi `intl` untuk `Number::format`; CI memasang `intl`, M30) dan 2 tes `Modul2/Revisions` milik Kelompok 5 (label "Sisa N hari" selisih satu hari; tes bergantung tanggal/jam). Grup `slow` tidak dijalankan ulang.

## Tahap A — Fase 11–12 (dokumen, skrip, tata kelola) 🟡

| ID | Tugas | Status | Berkas / catatan |
|---|---|---|---|
| S-11.1 | `scripts/dev.ps1` | ✅ | Menyalakan Docker Desktop bila daemon mati (tunggu ≤ 180 dtk), `docker compose up -d`, tunggu `pg_isready`; `-Migrate` (migrasi ke dua database), `-Test` (Pint + Pest non-slow), `-DbOnly`. Diuji `-DbOnly`. Menutup M22 |
| S-11.2 | `README.md` | ✅ | Ringkasan Modul 1/2, prasyarat, langkah pertama kali, pekerjaan sehari-hari, aturan penting, tautan dokumen |
| S-11.3 | Dokumen | ✅ | `docs/ARCHITECTURE.md` (bentuk sistem, provider, struktur + lapis fitur, R1–R13 dan penjaganya, kontrak, tes, Livewire), `docs/SCHEMA.md` (18 migrasi, konvensi, 11 indeks unik parsial dicocokkan dengan database), `docs/adr/0001…`, `0002…`, `0003-bcrypt-impor-pengguna.md` (diusulkan, M20), `CHANGELOG-kontrak.md` (1.0.0 + perilaku asli yang berbeda dari Fake). Perlu ditinjau Rachel |
| S-11.4 | `.github/` | ✅ | `pull_request_template.md`, `workflows/ci.yml` (PostgreSQL 17, migrasi `schema/`, PHP 8.4, Vite, Pint, folder migrasi kosong, Pest non-slow lalu slow). `CODEOWNERS` berisi aturan Panduan §11.4 dalam komentar: diaktifkan setelah organisasi + team dibuat (repo masih milik akun pribadi) |
| S-12.1–S-12.3 | Label, default branch, proteksi, tag | 🟡 | `scripts/github-setup.ps1` (mode lihat diuji; `-Apply` butuh `gh` + hak admin; `-TagContracts`). Default branch remote dicek 7 Des: masih `chore/setup-modular-monolith` (M8). Tidak dijalankan dari sini karena mengubah repo bersama |
| S-0.2 | Dokumen acuan | ✅ | `docs/ref/SRS Modul1_FR NFR Kelompok4_Rev30Nov.md` terisi (125 KB: 57 FR, NFR, Bagian 5 antarmuka Modul 2, Bagian 6 keterlacakan). Berkas asli Keputusan Struktur Repo tidak ditemukan di repo maupun di disk; isinya dipetakan di `docs/ref/README.md` ke `architect.md` §5–6 dan `ARCHITECTURE.md`, yang kini juga punya tabel "Kepemilikan tabel" (dicocokkan dengan model Eloquent) |

## Tahap A — dokumen acuan diselaraskan dengan kode (M16, M17, M24) ✅ dan perbaikan M29

Branch `chore/m1-tahap-a`, 7 Des 2026.

| Butir | Berkas | Hasil |
|---|---|---|
| M16 | `docs/ERD.md` v1.8.2 | Dicocokkan dengan `ta_paperless_test` (`pg_constraint`, `information_schema`, `pg_indexes`): 54 tabel, 112 FK (10 komposit). Ditambah: catatan constraint v1.8.1 per domain, bagian 10 daftar nilai semua kolom CHECK, aturan "satu yang aktif"/alasan wajib/rentang nilai di bagian 9, `published_at` NULL = draf (migrasi 09), riwayat v1.8 → v1.8.1 → v1.8.2. Koreksi: `group_lecturers.role` = `supervisor_1`/`supervisor_2`/`examiner_1`/`examiner_2` (diagram lama `supervisor`). `SCHEMA.md` merujuk v1.8.2 |
| M17, M24 | `docs/Rancangan_Route_API_Modul1_Modul2_v3.md` → v3.1 | Bagian 1.1 baru (W1–W16) + tabel §3.1, §3.3, §4.1, §4.2, §4.4, §4.6, §5, §6, §7.1–7.3, §9, §17.1, §19.1, §19.3. Dicocokkan dengan `php artisan route:list` (128 endpoint API Modul 1) dan kode controller/request. Nama berkas tetap `_v3.md` agar tautan tidak putus. Bagian B (Modul 2) tidak diubah |
| M29 | `Features/Grouping/routes/web.php` | Halaman asli `/sk-pembimbing` tidak bernama sehingga prototipe `m1.dokumen-resmi.index` (`role:baaf`) dengan URI sama menimpanya; Koordinator mendapat 403 (`SkPembimbingTest` gagal). Halaman asli kini bernama `m1.dokumen-resmi.index`. `SkPembimbingTest` + `PrototypesTest`: 59 lolos |

## 4.2 Sprint 4 — Auth M00-01, -02, -10, -15 ✅

Branch `feat/m1-auth`, digabung ke `main` lewat PR #31. Acuan: Route API v3 §4.1, §4.6, §18.1–18.2. SRS tidak ada di repo, jadi kriteria diambil dari Route API.

| HTTP / URL | Nama route | FR | Hasil |
|---|---|---|---|
| `GET /login`, `POST /login`, `POST /logout` | `login`, `login.store`, `logout` (Fortify) | M00-01, -10 | Halaman login FITE (porting `439ca4a`), `AccountAuthenticator`, regenerasi sesi bawaan Fortify |
| `POST /api/v1/auth/login` | `api.v1.m1.auth.login` | M00-01, -10 | Sesi SPA (`/sanctum/csrf-cookie` dulu). 200 + profil; 422 salah/nonaktif; 422 bila bukan domain stateful (arahkan ke `/auth/tokens`) |
| `POST /api/v1/auth/tokens` | `api.v1.m1.auth.tokens.store` | M00-15 | 201, token sekali tampil; `abilities[]` ⊆ {`modul1:*`, `modul2:*`}, lainnya 422 |
| `DELETE /api/v1/auth/tokens/current` | `api.v1.m1.auth.tokens.destroy` | M00-15 | 204; sesi (bukan token) 422 |
| `POST /api/v1/auth/logout` | `api.v1.m1.auth.logout` | M00-10 | 204; sesi dihapus atau token aktif dicabut |
| `GET /api/v1/me` | `api.v1.m1.me` | M00-01, M03-10 | Profil, `role` global, prodi, kelompok (MHS), `must_change_password`, `menus[]` (Anak Penguji hanya bila menguji) |
| `PUT /api/v1/me/password` | `api.v1.m1.me.password` | M00-01, -10 | Sesi/token lain diakhiri, yang dipakai tetap |
| `GET /profil` | `m1.profile.show` | M00-01 | Profil Saya + form ubah kata sandi (porting T4-28) |
| `GET`/`PUT /profil/kata-sandi` | `m1.profile.password[.update]` | M00-01 | Halaman wajib bagi kata sandi sementara; sukarela dari Profil |

**Berkas utama:**

| Berkas | Isi |
|---|---|
| `Features/Auth/Services/AccountAuthenticator.php` | Satu pintu login (web, sesi SPA, token): username huruf kecil, hash tetap dihitung bila username tidak ada, akun nonaktif ditolak setelah kata sandi benar, rehash bila perlu |
| `Features/Auth/Services/PasswordChanger.php` | Validasi (`Password::defaults()` = min. 8, huruf + angka; harus beda dari lama), `must_change_password = false`, akhiri sesi/token lain |
| `Features/Auth/Services/ProfileBuilder.php` | Isi `/me` dan halaman profil; prodi lewat `PeriodReader`, kelompok lewat `GroupAccessGate` (kontrak publik) |
| `Features/Auth/Services/DatabaseSessionTerminator.php` | + `terminateOthers()` (kontrak `SessionTerminator` tidak berubah) |
| `Features/Auth/Http/Controllers/{Session,Token,Me,Profile}Controller.php`, `Http/Requests/{Login,Token}Request.php` | Controller dan validasi |
| `Features/Auth/routes/{web,api,api.guest}.php` | Logout dan cabut token di `api.guest.php` dengan `auth:sanctum` saja, supaya token `modul2:*` juga bisa mencabut dirinya |
| `Features/Auth/Views/{login,profile/show,profile/password,profile/partials/password-form}.blade.php` | Porting UI T4-28 (tanpa email, BR-15) |
| `app/Shared/Http/Middleware/EnsureAccountIsActive.php` | §18.1 langkah 2: akun nonaktif yang masih login → API 401 + token dicabut, web logout → `/login` |
| `app/Shared/Http/Middleware/EnsurePasswordIsChanged.php` | `must_change_password` → web ke `/profil/kata-sandi`, API 403 `reasons[].code = password_change_required` (kecuali `/me`, `/me/password`, logout) |
| `Modul1ServiceProvider` | Kedua middleware masuk stack `WEB` dan `API` |
| `FortifyServiceProvider` | `loginView`, `authenticateUsing`, limiter `login` dengan respons sendiri (web: pesan di form; API: 429 + `Retry-After`) |
| `AppServiceProvider` | `Password::defaults()` |
| `lang/id/validation.php` | Pesan validasi bahasa Indonesia (sebagian; sisanya fallback `en`) |
| `config/fortify.php`, `app/Actions/Fortify/*` | `updatePasswords()` dimatikan dan aksi Fortify dihapus (`PUT /user/password` tidak ada lagi) |
| `resources/views/components/modul1/app-header.blade.php` | Menu Profil Saya dan Logout kini aktif |

**Verifikasi (3 Des 2026):** `tests/Features/Modul1/Auth/AuthTest.php` 33 tes lolos (139 assertion): login web (huruf besar/kecil, salah, nonaktif, limit ke-6 → pesan di form), logout, paksa ganti kata sandi (web + API), validasi ganti kata sandi (5 kasus), akhiri sesi/token lain, akun dinonaktifkan saat login (web + API), sesi SPA, 429 + `Retry-After`, token `modul1:*`/`modul2:*`, ability tidak sah 422, `/me` (peran, prodi, kelompok, menu Anak Penguji), RBAC (Dosen → 403 di `role:baaf`). Seluruh suite: 136 tes non-`slow` + 1 `slow` lolos; DB tes bersih; Pint lolos untuk berkas baru/diubah.

**Catatan / sisa:**
- Halaman profil memakai controller + Blade (porting T4-28), bukan komponen Livewire `Profile\Show`/`ChangePassword` seperti tabel Route API §4.6. Fungsinya sama; ubah ke Livewire bila tim mau konsisten.
- Ganti kata sandi wajib mengisi kata sandi saat ini, juga di halaman paksa (halaman lama T4-28 tidak memintanya); sesuai `PUT /me/password` di Route API.
- `/me.group` dan menu Anak Penguji memakai `GroupAccessGate`; sampai Grouping punya implementasi asli, mode `auto` memakai Fake (data `SampleData`).
- `POST /auth/login` tidak memakai middleware `guest` (Route API menyebutnya): pada API, `guest` mengalihkan (302) pengguna yang sudah login. Login ulang cukup mengganti sesi.
- Uji CSRF 419 tetap manual (Pest melewati CSRF): buka `/login`, hapus cookie `XSRF-TOKEN`/sesi, kirim form → 419.
- Akun contoh seeder memakai kata sandi `password` (tanpa angka); tetap bisa login, aturan baru hanya berlaku saat mengganti kata sandi.

## 4.2 Sprint 4 — MasterData M00-04 ✅

Branch `feat/m1-master-data`, digabung ke `main` lewat PR #33. Acuan: Route API v3 §4.3, §4.6. SRS tidak ada di repo; AC3 (satu periode aktif) dan AC4 (BAAF tidak boleh mengubah periode) diambil dari Route API.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /study-programs` | `api.v1.m1.study-programs.index` | Semua | Prodi aktif (`?include_inactive=1` untuk semua) |
| `GET /academic-periods` | `…academic-periods.index` | KOOR (prodinya), BAAF (semua) | Paginasi; `filter[study_program_id]` (BAAF), `filter[status]`; dosen/MHS 403 |
| `GET /academic-periods/{period}` | `…academic-periods.show` | KOOR prodinya, BAAF | 404 bila tidak ada |
| `POST /academic-periods` | `…academic-periods.store` | KOOR prodinya | 201, status `draft`; nama `YYYY/YYYY`, semester `odd`/`even`, `end_date > start_date` (422); nama + semester ganda 409; prodi lain/BAAF 403 |
| `PUT /academic-periods/{period}` | `…academic-periods.update` | KOOR prodinya | BAAF 403 (AC4) |
| `POST …/{period}/activate` | `…academic-periods.activate` | KOOR prodinya | 409 `active_period_exists` bila prodi sudah punya periode aktif (AC3); `lockForUpdate` + partial unique index |
| `POST …/{period}/deactivate` | `…academic-periods.deactivate` | KOOR prodinya | Status `inactive` |
| `DELETE /academic-periods/{period}` | `…academic-periods.destroy` | KOOR prodinya | 204; 409 `period_active` / `period_in_use` (dengan daftar data yang memakai) |
| `GET`, `POST /rooms` | `…rooms.index`, `…rooms.store` | BAAF (KOOR lihat) | Paginasi, `search`, `filter[is_active]`; nama unik, kapasitas 1–1000 (422) |
| `PUT`, `DELETE /rooms/{room}` | `…rooms.update`, `…rooms.destroy` | BAAF | DELETE 409 bila dipakai jadwal (FK, berlaku setelah tabel Modul 2 ada) |
| `PATCH /rooms/{room}/status` | `…rooms.status` | BAAF | Aktif/nonaktif |
| `/master/periode` | `m1.master.periods` | KOOR (kelola), BAAF (baca, filter prodi) | Livewire `modul1-master-data::periods` |
| `/master/ruangan` | `m1.master.rooms` | BAAF | Livewire `modul1-master-data::rooms` |

**Berkas utama:** `Features/MasterData/` — `Models/{AcademicPeriod,StudyProgram,Room}`, `Data/PeriodStatus`, `Services/{AcademicPeriodService,RoomService,DatabaseRoomReader}`, `Policies/{AcademicPeriodPolicy,RoomPolicy}`, `Http/{Controllers,Requests,Resources}`, `Livewire/{Periods,Rooms}`, `Views/{pages,livewire}`, `routes/{api,web}.php`, `bindings.php` (+ `RoomReader`, policies). Lainnya: menu sidebar Koordinator/BAAF di `config/modul1.php` diarahkan ke `m1.master.periods`/`m1.master.rooms` (juga tautan di `BerandaDemo`), `lang/id/validation.php` ditambah 9 kunci.

**Verifikasi (3 Des 2026):** `tests/Features/Modul1/MasterData/MasterDataTest.php` 22 tes lolos (97 assertion): prodi, CRUD periode, validasi, ganda 409, AC3 (aktivasi kedua 409, berhasil setelah nonaktifkan), AC4 (BAAF dan Koordinator prodi lain 403), daftar per peran + filter, hapus 204/409 (aktif, tahap, timeline), CRUD ruangan, validasi ruangan, Koordinator hanya lihat, `RoomReader` asli, halaman Livewire (akses per peran, buat, aktivasi 409 tampil di halaman, validasi, kelola ruangan, aksi tanpa hak 403). `ContractSampleSeederTest` + 1 tes: `RoomReader` asli = Fake. Seluruh suite 159 tes lolos; DB tes bersih; Pint lolos untuk berkas baru/diubah.

**Catatan / sisa:**
- Ini komponen Livewire pertama di repo; pola `addNamespace` (S-6.6) terbukti jalan: `<livewire:modul1-master-data::periods />` di dalam `x-layouts::app`.
- Hapus periode memeriksa 10 tabel yang merujuk `academic_periods` (baca `exists` saja). Alasannya `timeline_activities` memakai `ON DELETE CASCADE`, sehingga tanpa pemeriksaan ini timeline ikut terhapus diam-diam.
- Mengubah `start_date` periode yang sudah punya timeline tetap diizinkan; nomor minggu kegiatan bisa bergeser. Perlu keputusan tim bila ingin dikunci.
- Kalender semester (kegiatan `info`) dikelola di Timeline, bukan di sini (Route API §4.3).
- Belum ada FK ke `rooms` di skema Modul 1; 409 hapus ruangan baru berlaku setelah tabel jadwal Modul 2 merujuknya.

## 4.2 Sprint 4 — Grouping M03-02, -10 ✅

Branch `feat/m1-grouping`, digabung ke `main` lewat PR #34. Acuan: Route API v3 §7.1 dan halaman web M03, Spesifikasi Kontrak §2.5 dan §3.2, `architect.md` glosarium (`TAIF-1`). SRS tidak ada di repo; AC diambil dari Route API.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /groups` | `api.v1.m1.groups.index` | KOOR (prodinya), BAAF (semua, `filter[study_program_id]`) | Paginasi; filter `period_id`, `supervisor_id` (pembimbing aktif); Dosen/MHS 403 |
| `GET /groups/next-name` | `…groups.next-name` | KOOR | M03-10 AC1: `TA<kode>-<n>` berikutnya di periode aktif, mis. `TAIF-4` |
| `GET /groups/available-students` | `…groups.available-students` | KOOR | M03-02 AC2: mahasiswa Layak (`EligibilityStatusReader` asli) tanpa kelompok aktif |
| `POST /groups` | `…groups.store` | KOOR | 201. Nama salah format, anggota > `max_group_members`, belum Layak → 422; nama dipakai (`group_name_taken`), mahasiswa sudah berkelompok (`student_already_grouped` + `student_id`), tidak ada periode aktif (`no_active_period`), profil konfigurasi belum ada → 409 |
| `GET /groups/{group}` | `…groups.show` | Anggota, PBB/PGJ (setelah publikasi), KOOR prodinya, BAAF | Anggota, `current_title`, pembimbing/penguji, kode resmi; lainnya 403; tidak ada 404 |
| `PUT /groups/{group}` | `…groups.update` | KOOR prodinya | Ganti nama (kode resmi ikut) dan anggota; anggota keluar = `is_active false` + `left_at`. Setelah publikasi 409 `supervisors_published` |
| `DELETE /groups/{group}` | `…groups.destroy` | KOOR prodinya | 204; 409 bila sudah ada usulan judul, pembimbing/penguji, atau jadwal bimbingan |
| `/kelompok` | `m1.groups.index` | KOOR (kelola), BAAF (baca) | Livewire `modul1-grouping::groups`: daftar, filter periode, cari, hapus |
| `/kelompok/buat` | `m1.groups.create` | KOOR | Livewire `modul1-grouping::create-group`: nama terisi usulan, pilih anggota Layak |

**Berkas utama:** `Features/Grouping/` — `Models/{Group,GroupMember,GroupLecturer}`, `Services/{GroupService,GroupNaming,DatabaseGroupAccessGate,GroupRouteBinding}`, `Policies/GroupPolicy`, `Http/{Controllers/GroupController,Requests/GroupRequest,Resources/GroupResource}`, `Livewire/{Groups,CreateGroup}`, `Views/{pages,livewire}`, `routes/{api,web}.php`, `bindings.php` (+ `GroupAccessGate`, policy, `route_bindings`). Lainnya: `Modul1ServiceProvider` mendukung kunci baru `route_bindings` di `bindings.php` (`Route::bind` di `boot()`, tetap berlaku saat route di-cache); menu Koordinator "Kelompok & Pembimbing" diarahkan ke `m1.groups.index`.

**Aturan yang diterapkan:**
- Nama = `TA` + kode prodi tanpa jenjang + `-` + nomor (`S1IF` → `TAIF-n`, `IF` → `TAIF-n`); huruf kecil dinormalkan. Nomor urut = angka pada nama (`sequence_number`).
- Kode resmi dari parameter `group_code_format` di snapshot (`TA{code}-{period}-{seq:02}` → `TAIF-2026/2027-01`).
- Kelompok selalu dibentuk di periode **aktif** prodi Koordinator; `config_snapshot`/`config_version` disalin dari `ConfigurationSnapshotBuilder` (BR-36).
- `GroupAccessGate`: pembimbing/penguji hanya dihitung bila `group_lecturers.is_active` dan `ta_groups.is_published`; Koordinator = akun Koordinator aktif prodi kelompok; BAAF = akun BAAF aktif. Urutan peran sama dengan Fake.
- Binding `{group}`: route berawalan `api.v1.m2.`/`m2.` menerima `GroupSummary`, route Modul 1 menerima model `Group`; bukan angka/tidak ada → 404.

**Verifikasi (3 Des 2026):** `tests/Features/Modul1/Grouping/GroupingTest.php` 22 tes lolos (163 assertion): penamaan (usulan berikutnya, kode prodi tanpa jenjang, format salah 422, huruf kecil, nama dipakai 409), mahasiswa tersedia, pembentukan + kode resmi + snapshot, validasi (batas, belum Layak, kosong), sudah berkelompok 409, tanpa periode aktif 409, hak akses per peran, daftar per peran + filter, detail per peran (403 lintas kelompok/prodi, 404), ubah sebelum/sesudah publikasi, hapus 204/409, gate (peran sebelum/sesudah publikasi, Koordinator/BAAF, `summariesFor`), `/me` memakai gate asli, binding §2.5 (Modul 2 → `GroupSummary`, Modul 1 → model), halaman Livewire. `ContractSampleSeederTest` + 1 tes: **`GroupAccessGate` asli = Fake** untuk semua metode pada data contoh. `FakeSampleScenarioTest` mode `auto` disesuaikan (`GroupAccessGate` kini asli; `ExaminerCandidateProvider` tetap Fake). Seluruh suite 183 tes lolos (1314 assertion); DB tes bersih; Pint lolos untuk berkas baru/diubah; `route:list` menampilkan 7 route API + 2 halaman.

**Catatan / sisa:**
- Data contoh `SampleData`/`ContractSampleSeeder` memakai `name` = `Kelompok 1` dan `official_code` = `TAIF-1`, berbeda dari aturan M03-10 (`name` = `TAIF-1`, kode resmi `TAIF-2026/2027-01`). Tidak diubah karena skenario §5.3 dipakai Kelompok 5; perlu disepakati sebelum tag `contracts-v1.0.0`. `next-name` tetap benar pada data contoh (`TAIF-5`).
- Filter `stage_id` di `GET /groups` belum diterapkan: kelompok tidak menyimpan tahap berjalan (menunggu pengajuan per tahap Modul 2).
- Ubah kelompok (`PUT`) baru lewat API; halaman `/kelompok` hanya daftar + hapus. Tambahkan form ubah bila tim butuh.
- PGJ "terbatas" di `GET /groups/{group}` belum dibedakan (melihat isi yang sama); pembatasan isi untuk penguji ada di Workspace (M03-11 AC5).
- Pembimbing belum bisa ditetapkan/dipublikasikan (M03-04, bersama Titles); tes memakai insert langsung ke `group_lecturers`. → Selesai di Titles (bagian berikut).
- Mengubah anggota tidak mengubah `config_snapshot` (tetap snapshot saat dibentuk, BR-36).

## 4.2 Sprint 4 — Titles M03-03, -04 ✅

Branch `feat/m1-titles`, digabung ke `main` lewat PR #36. Acuan: Route API v3 §7.2, §7.3, halaman web M03, §17.2 (kontrak internal). SRS tidak ada di repo; AC diambil dari Route API. Bagian penetapan/publikasi pembimbing milik Grouping (Route API kolom "Fitur") dikerjakan bersama di branch ini.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /groups/{group}/title-proposals` | `api.v1.m1.groups.title-proposals.index` | Anggota, KOOR prodi | Usulan aktif dulu, lalu riwayat; lainnya 403 |
| `POST /groups/{group}/title-proposals` | `…groups.title-proposals.store` | Anggota | M03-03 AC1–AC2: 201 `pending_lecturer`; usulan aktif sudah ada → 409 `active_proposal_exists`; isi tidak lengkap 422 |
| `GET /title-proposals` | `…title-proposals.index` | DSN | Usulan `pending_lecturer` di prodi dosen; **tanpa** `group_id`/pengusul (AC5) |
| `GET /title-proposals/{id}` | `…title-proposals.show` | Anggota, DSN prodi, KOOR | Field mengikuti peran (dosen: judul, deskripsi, bidang, status) |
| `POST /title-proposals/{id}/claim` | `…title-proposals.claim` | DSN prodi | AC3: `lockForUpdate`; sudah diambil → 409 `proposal_taken`; dosen prodi lain 403 |
| `POST /title-proposals/{id}/decline` | `…title-proposals.decline` | DSN prodi | AC4: `reason` wajib; usulan `rejected`, kelompok bisa mengajukan lagi |
| `GET /supervisor-validations` | `…supervisor-validations.index` | KOOR | Antrean usulan `selected` di prodinya |
| `POST /title-proposals/{id}/approve-supervisor` | `…title-proposals.approve-supervisor` | KOOR prodi | M03-04 AC1, AC3: satu transaksi → dosen pengambil = Pembimbing 1 (`source_proposal_id`), `secondary_supervisor_id?` = Pembimbing 2, `current_title` kelompok terisi, ruang kelompok tahap b; belum publik. P1 = P2 409, P2 bukan dosen aktif prodi 422 (rollback) |
| `POST /title-proposals/{id}/reject-supervisor` | `…title-proposals.reject-supervisor` | KOOR prodi | AC2: `note` wajib; kembali `pending_lecturer`, bisa diambil dosen lain |
| `PUT /groups/{group}/supervisors` | `…groups.supervisors.assign` (Grouping) | KOOR prodi | Penetapan langsung `primary_id`, `secondary_id?`, `quota_override_reason?`; pembimbing lama dicabut (`revoked_at`); setelah publikasi 409 |
| `POST /groups/{group}/supervisors/publish` | `…groups.supervisors.publish` (Grouping) | KOOR prodi | AC4: butuh Pembimbing 1 (409 `supervisor_missing`); `is_published`, tahap c, notifikasi anggota + pembimbing |
| `POST /supervisor-mappings/publish` | `…supervisor-mappings.publish` (Grouping) | KOOR | Massal; `published[]` + `skipped[]` (belum siap / bukan prodinya) |
| `GET /supervisor-mappings` | `…supervisor-mappings.index` (Grouping) | Semua pengguna prodi itu, BAAF | Kelompok yang pembimbingnya sudah dipublikasikan; filter `period_id` |
| `/kelompok/{group}/judul` | `m1.groups.title` | Anggota, KOOR | Livewire `modul1-titles::group-title`: form usulan + riwayat |
| `/usulan-judul` | `m1.title-proposals.index` | DSN | Livewire `modul1-titles::lecturer-proposals`: ambil / tolak + usulan yang diambil |
| `/penetapan-pembimbing` | `m1.supervisors.validation` | KOOR | Livewire `modul1-titles::supervisor-validations`: setujui (pilih P2) / tolak |
| `/kelompok` | `m1.groups.index` | KOOR | + tombol "Judul" dan "Publikasikan pembimbing" (kelompok berjudul, belum publik) |

**Berkas utama:**
- Titles: `Models/TitleProposal`, `Data/ProposalStatus`, `Services/TitleProposalService`, `Policies/TitleProposalPolicy`, `Http/Controllers/{TitleProposal,SupervisorValidation,GroupTitlePage}Controller`, `Http/{Requests/TitleProposalRequest,Resources/TitleProposalResource}`, `Livewire/{GroupTitle,LecturerProposals,SupervisorValidations}`, `Views/{pages,livewire}`, `routes/{api,web}.php`, `bindings.php` (policy).
- Grouping: kontrak internal `Contracts/Grouping/{SupervisorAssignmentService,GroupTitleWriter,GroupReader}`; `Services/{SupervisorService,DatabaseGroupReader}`, `Http/Controllers/SupervisorController`, `GroupPolicy` (+ `assignSupervisors`, `publish`), aksi `publish` di `Livewire/Groups`.
- `GroupRouteBinding`: `{group}` kini menjadi `GroupSummary` juga untuk route Modul 1 yang controller-nya **di luar** fitur Grouping (Titles), karena model `Group` privat milik Grouping (R2). Route Grouping dan closure tetap menerima model.
- `config/modul1.php`: menu Dosen "Usulan Judul", menu Koordinator "Penetapan Pembimbing".

**Verifikasi (3 Des 2026):** `tests/Features/Modul1/Titles/TitlesTest.php` 16 tes lolos: ajukan + 409 aktif kedua, validasi 422 dan 403 per peran + 404, riwayat per peran, daftar dosen tanpa identitas kelompok (AC5) dan dibatasi prodi, klaim + 409 + 403 prodi lain, tolak dosen + ajukan ulang, antrean validasi per prodi, setujui (P1/P2, `source_proposal_id`, judul, tahap b, belum publik di gate), setujui gagal tanpa efek samping (rollback), tolak pilihan dosen lalu diambil dosen lain, publikasi (409 tanpa P1, 403 prodi lain, tahap c, gate aktif, notifikasi lewat spy, pemetaan per prodi), penetapan langsung (409/422, pencabutan, 409 setelah publikasi), publikasi massal, akses halaman, alur penuh lewat Livewire, tolak lewat Livewire. Seluruh suite 199 tes lolos (1522 assertion); DB tes bersih; Pint lolos untuk berkas baru/diubah.

**Catatan / sisa:**
- Berkas proposal singkat (`short_proposal_file`) belum diterima: menunggu fitur Files (S5) dan resolver hak unduh Titles.
- Kuota bimbingan dosen (M03-06, Should) belum diperiksa; `quota_override_reason` hanya disimpan.
- Penolakan oleh satu dosen langsung membuat usulan `rejected` (sesuai alur status Route API §7). Bila tim ingin usulan tetap terbuka untuk dosen lain, perlu tabel penolakan per dosen.
- Notifikasi memakai kontrak `NotificationService`; implementasi asli belum ada (S5), jadi mode `auto` memakai Fake yang hanya mengenal pengguna `SampleData`.
- `TitleProposalReader` (kontrak internal untuk Workspace) belum dibuat; dibuat bersama Workspace M03-11. → Selesai di Workspace (bagian berikut).
- Ganti judul setelah disetujui (M03-08, Should) dan ganti pembimbing setelah publikasi (M03-09) belum ada.

## 4.2 Sprint 4 — Workspace M03-11 tahap a–b ✅

Branch `feat/m1-workspace`, digabung ke `main` lewat PR #39. Acuan: Route API v3 §4.1 (`GET /me/group`), §7.1 (`GET /groups/{group}/workspace`), halaman web M03 (`/kelompok/{group}`), §17.2 (`TitleProposalReader`), Spesifikasi Kontrak §3.13 (`AssessmentStatusProvider`); `architect.md` (L5 komposisi, "terbuka bertahap a–b–c"). SRS tidak ada di repo; AC diambil dari Route API.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /groups/{group}/workspace` | `api.v1.m1.groups.workspace` | Anggota, PBB/PGJ (setelah publikasi), KOOR prodi | Ringkasan ruang kelompok (isi di bawah). BAAF, mahasiswa lain, Koordinator prodi lain, dosen yang belum dipublikasikan → 403; kelompok tidak ada 404 |
| `GET /me/group` | `api.v1.m1.me.group` | MHS | Ringkasan ruang kelompok milik mahasiswa; `data: null` bila belum berkelompok; peran lain 403 |
| `/kelompok/{group}` | `m1.groups.workspace` | sama dengan API | Halaman Blade: judul, tahap a–b–c, usulan judul, anggota, pembimbing/penguji, kartu fitur (terbuka + tombol Buka / terkunci + alasan), kemajuan penilaian |
| `/kelompok-saya` | `m1.kelompok.index` | MHS | Menu "Kelompok Saya": diarahkan ke `/kelompok/{group}`, atau keadaan kosong bila belum berkelompok |
| `/kelompok` | `m1.groups.index` | KOOR | + tombol "Ruang" per kelompok |

**Isi ringkasan (`data`):** `group` (nama, kode resmi, judul, status publikasi), `viewer` (`roles[]`, `limited`), `room_stage` (`code`, `label`, `description`, `steps[a,b,c]` dengan `reached`/`current`), `members[]`, `lecturers[]` (+ `role_label`), `title_proposal` (aktif atau terakhir ditolak; hanya anggota/Koordinator), `assessments[]` (tahap aktif dari snapshot + fase dari `AssessmentStatusProvider`), `features[]` (`key`, `label`, `open`, `url`, `opens_at_stage`, `locked_reason{code,message}`).

**Aturan yang diterapkan:**
- Tahap dari `ta_groups.room_stage` lewat `GroupSummary::roomStage`: **a** kelompok dibentuk → **b** judul disetujui (`GroupTitleWriter`) → **c** pembimbing dipublikasikan (`SupervisorService::publish`).
- Fitur: judul (tahap a); template, jadwal bimbingan, MoM, LA, formulir bimbingan, dokumen, similarity, kesiapan, pengajuan/jadwal sidang (tahap c). Alasan terkunci: `title_not_approved` (tahap a), `supervisors_not_published` (tahap b), `feature_unavailable` (route fitur belum terdaftar). Fitur terbuka **otomatis** begitu fiturnya mendaftarkan route dengan nama dari Route API (`m1.groups.sessions`, `.moms`, `.weekly-reports`, `.templates`, `.guidance-forms`, `.documents`, `.similarity`, `.readiness`, `m2.submissions.group`).
- Penguji tanpa peran lain hanya melihat `title`, `documents`, `assessment_schedule` (AC5) dan tidak melihat usulan judul. Pembimbing tidak mendapat tautan halaman judul (halaman itu untuk anggota dan Koordinator).
- Hanya membaca kontrak (`GroupAccessGate`, `TitleProposalReader`, `ConfigurationReader`, `AssessmentStatusProvider`); Workspace tidak punya tabel (L5).

**Berkas utama:** `Features/Workspace/` — `Data/{RoomStage,WorkspaceFeatures}`, `Services/WorkspaceBuilder`, `Http/Controllers/WorkspaceController`, `Views/pages/{workspace,no-group}.blade.php`, `routes/{api,web}.php`, `bindings.php`. Kontrak internal baru `Contracts/Titles/{TitleProposalReader,TitleProposalSummary}` + `Features/Titles/Services/DatabaseTitleProposalReader` (didaftarkan di `Titles/bindings.php`). Tombol "Ruang" di `Grouping/Views/livewire/groups.blade.php`.

**Verifikasi (3 Des 2026):** `tests/Features/Modul1/Workspace/WorkspaceTest.php` 11 tes lolos (106 assertion): tahap a (judul terbuka + tautan, fitur lain terkunci `title_not_approved`, kemajuan penilaian `not_started` dari `NullAssessmentStatusProvider`), usulan judul tampil untuk Koordinator, tahap b (`supervisors_not_published`), tahap c (pembimbing tampil, `feature_unavailable`, terbuka otomatis setelah route didaftarkan), akses per peran (403 untuk 4 aktor, 404, pembimbing setelah publikasi), isi pembimbing, penguji terbatas (AC5), `/me/group`, halaman `/kelompok/{group}`, `/kelompok-saya` (redirect/kosong/403), menu "Kelompok Saya" tersedia di `/me`. Seluruh suite 229 tes lolos (1687 assertion); Pint lolos untuk berkas baru/diubah (sisa kegagalan Pint hanya berkas lama PR #22, M13).

**Catatan / sisa:**
- Tahap c (S5) baru berupa kerangka: kartu fitur terbuka otomatis, tetapi ringkasan isinya (jumlah bimbingan valid, LA terakhir, status dokumen) menunggu `GuidanceProgressReader`, `WeeklyReportReader`, `DocumentStatusReader`.
- BAAF tidak termasuk aktor ruang kelompok di Route API §7.1, jadi 403; perlu konfirmasi bila BAAF butuh melihat (mis. untuk artefak akhir Modul 2).
- Template form ditaruh di tahap c; bila tim ingin template bisa diunduh lebih awal (tahap b), ubah `WorkspaceFeatures::FEATURES['templates']['stage']`.
- Halaman ruang kelompok memakai Blade biasa (tanpa Livewire) karena isinya hanya baca.
- Menu Dosen "Anak Bimbingan" (M03-12, S5) belum ada; dosen membuka ruang kelompok lewat tautan langsung. → Sementara lewat daftar "Kelompok Anda" di Beranda (Dashboard).

## 4.2 Sprint 4 — Dashboard M00-14 ✅

Branch `feat/m1-dashboard` dari `main` `da4033e`, digabung ke `main` (PR #42). Acuan: Route API v3 §4.5 (`GET /dashboard`), §4.6 (`/` dan `/beranda` → `dashboard`), A9 (Beranda milik Modul 1, kartu Modul 2), Spesifikasi Kontrak §3.13 (`AssessmentStatusProvider`); `architect.md` (L5 komposisi). Isi per peran mengikuti contoh Figma "Beranda · <Peran>" (S-9.2) yang diganti data asli. Q-16 (konten Beranda) belum diputuskan; isi di bawah adalah usulan.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /api/v1/dashboard` | `api.v1.m1.dashboard` | Semua akun login | Isi Beranda (di bawah); tamu 401 |
| `/dashboard` | `m1.dashboard` | Semua akun login | Halaman Beranda (Blade, isi sama dengan API); tamu → `/login` |
| `/beranda`, `/` | `m1.beranda` | — | Diarahkan ke `/dashboard` |

**Isi per peran (`data`):**

| Peran | Isi |
|---|---|
| Semua | `period` (periode aktif prodi atau "Belum ada periode aktif"; BAAF `null`), `timeline[]` (kegiatan periode aktif lewat `TimelineWindowService::between`: berlangsung + akan datang, maks. 4; status `ongoing`/`upcoming`/`done`), `announcements[]` kosong + `announcements_available: false` (fitur Announcements S5), `password_reminder` |
| MHS | `group` (nama, kode resmi, judul, tahap ruang a/b/c, anggota, pembimbing setelah publikasi, tautan ruang kelompok) atau `null`; `assessments[]` tahap aktif dari snapshot + fase Modul 2 (`NullAssessmentStatusProvider` → `not_started`) |
| DSN | Kartu: kelompok bimbingan, kelompok uji, usulan judul menunggu dosen di prodi; `groups[]` kelompok tempat dosen berperan + tautan ruang |
| KOOR | Kartu antrean periode aktif: pendaftaran `pending`, mahasiswa Layak belum berkelompok, usulan `selected` menunggu validasi, kelompok berjudul belum dipublikasikan. Tanpa periode aktif: satu kartu ajakan ke Master Data |
| BAAF | `programs[]` (prodi, periode aktif, jumlah kelompok), kartu akun nonaktif dan ruangan aktif |

Setiap kartu: `key`, `count`, `title`, `description`, `route`, `url` (`null` bila halaman tujuan belum didaftarkan fiturnya; kartu tampil tanpa tautan).

**Berkas utama:** `Features/Dashboard/` — `Services/DashboardBuilder`, `Http/Controllers/DashboardController`, `routes/{web,api}.php`, `Views/index.blade.php`, `Views/beranda/index.blade.php` + partial `kelompok-saya`, `ringkasan`, `kelompok-dosen` (baru), `prodi` (baru), `pengumuman` (keadaan kosong), `timeline`. `Services/BerandaDemo` (data contoh S-9.2) dihapus. Kontrak internal baru `Contracts/Registration/RegistrationQueueReader` + `Features/Registration/Services/RegistrationQueueService`; `TitleProposalReader::countByStatus()` (+ implementasi di Titles).

**Verifikasi (3 Des 2026):** `tests/Features/Modul1/Dashboard/DashboardTest.php` 11 tes lolos (109 assertion): MHS (kartu kelompok tahap a lalu c setelah publikasi, kemajuan penilaian `not_started`, tanpa kelompok `null`), DSN (hitungan 0 → 1 bimbingan, penguji, daftar kelompok + peran), KOOR (antrean berubah mengikuti alur usulan → klaim → setujui; tanpa periode aktif), BAAF (ringkasan prodi, akun nonaktif, ruangan), timeline (yang lewat disembunyikan, urut, maks. 4, status), pengumuman/pengingat, halaman web per peran, `/beranda` dan `/` → `/dashboard`, tamu → `/login` dan 401. Seluruh suite 276 tes lolos (1945 assertion, termasuk tes Modul 2 yang masuk `main`); Pint lolos untuk berkas baru/diubah.

**Catatan / sisa:**
- Pengumuman kosong sampai fitur Announcements (M00-08, -13, S5) dibuat; `AnnouncementService` baru punya `publish`, jadi perlu metode baca (mis. `latestFor(userId)`) saat fitur itu dikerjakan.
- `password_reminder` hanya `true` bila `must_change_password`; halaman web sebenarnya sudah dialihkan ke `/profil/kata-sandi` oleh middleware, jadi pengingat ini terutama untuk klien API.
- Data Beranda memakai jenis akun asli (`account_type`), bukan pratinjau lokal `?sebagai=`; sidebar tetap mengikuti `CurrentRole`.
- Kartu yang menuju halaman belum ada (mis. `m1.verifikasi.index`, `m1.anak-bimbingan.index`, `m1.akun.index`) tampil tanpa tautan dan otomatis aktif saat route-nya didaftarkan.
- Kartu progres Modul 2 untuk DSN/KOOR (ringkasan lintas kelompok) belum ada; MHS sudah. Bisa ditambah setelah Kelompok 5 mendaftarkan `AssessmentStatusProvider`.
- Q-16 (konten Beranda Dosen/Koordinator/BAAF) perlu dikonfirmasi Amos/klien.

## 4.2 Sprint 4 — Shared M00-12 (stack middleware) 🟡 sebagian

Branch `feat/m1-shared-middleware` (belum di-commit/PR). Acuan: Route API v3 §3.3, §18.1, §18.2. Hanya bagian yang tidak menunggu tugas lain yang dikerjakan.

| Lapisan (§3.3) | Status | Implementasi / menunggu |
|---|---|---|
| Global: `ForceHttps` + HSTS | ✅ disiapkan, **nonaktif** | `app/Shared/Http/Middleware/ForceHttps.php`, global (`prepend`) di `bootstrap/app.php`. HTTP → 308 ke HTTPS; HSTS dari `config/modul1.php`. Diaktifkan di S6 (M00-11) dengan `MODUL1_FORCE_HTTPS=true` |
| Global: CORS dari env | ✅ | `config/cors.php` (`CORS_ALLOWED_ORIGINS`, `supports_credentials` untuk Sanctum) |
| Global: `statefulApi()` | ✅ | Sudah ada (Fase 4.7) |
| Autentikasi `auth` / `auth:sanctum` | ✅ | Di stack; diuji 401 API dan redirect web ke `/login` |
| Akun aktif (§18.1 langkah 2) | ✅ | `EnsureAccountIsActive` di stack `WEB`/`API` (branch `feat/m1-auth`); diuji web + API |
| Ability token `abilities:modul1:*` | ✅ | Sudah ada di stack API; diuji 200 (`modul1:*`) dan 403 (`modul2:*`) |
| Peran global `role:*` | ✅ | Diuji di `AuthTest`: Dosen → 403, BAAF → 200 pada `/api/v1/admin/users` (`role:baaf`) |
| Rate limit | ✅ | Limiter `web` 60/menit ditambahkan; `throttle:web` di semua route web Modul 1; 429 + `Retry-After` diuji |
| Stack per jenis route | ✅ | Konstanta `Modul1ServiceProvider::WEB`, `API_GUEST`, `API` |
| Uji CSRF 419 | 🟡 siap diuji manual | Tidak bisa lewat Pest (CSRF dilewati saat unit test). Form login kini ada (Auth): uji manual di browser |

**Verifikasi (3 Des 2026):** `tests/Smoke/Shared/MiddlewareStackTest.php` 10 tes lolos. Pint lolos.

**Catatan / sisa:**
- File tes memakai `uses(TestCase::class)` sementara. Hapus baris itu setelah `tests/Pest.php` (S-8.1, Miftahul) dibuat, karena Pest.php memasang TestCase untuk folder Smoke.
- ⚠ **`database/factories/UserFactory.php` berisi penanda konflik merge** (`<<<<<<< HEAD`, sejak commit `3387c6a`). Semua pemakaian `User::factory()` error (ParseError). Perlu diperbaiki tim dengan memilih versi yang benar (terkait `account_type`, Q-B1). Tes middleware sengaja tidak memakai factory.
- `.env` lokal dan `.env.example` mendapat `MODUL1_FORCE_HTTPS`, `MODUL1_HSTS_*`, `CORS_ALLOWED_ORIGINS`.

## 4.3 Sprint 5 — Files M00-05, M05-05 ✅

Branch `feat/m1-files` dari `main` `3905495`; digabung ke `main` (PR #44). Acuan: Route API v3 §4.4 (`/files/{file}`), §4.6 (`/file/{file}/unduh`), §8 "Validasi file"; `architect.md` "File" (disk privat, signed URL 5 menit, SHA-256, MIME asli, `NIM_Tahap_Jenis_vN`); BR-42; AS-05; Spesifikasi Kontrak §3.6.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /api/v1/files/{file}` | `api.v1.m1.files.show` | Pemilik hak (resolver) | Metadata: nama asli + nama internal, MIME, ukuran, `checksum_sha256`, versi, `active_version_id`, `versions[]`, pengunggah, tahap, waktu, `can_download`. Path disk tidak pernah dikirim |
| `POST /api/v1/files/{file}/download-url` | `api.v1.m1.files.download-url` | Pemilik hak | `url` signed + `expires_at` (5 menit, AC3) |
| `POST /api/v1/files/{file}/preview-url` | `api.v1.m1.files.preview-url` | Pemilik hak | Sama, untuk pratinjau (M05-06) |
| `GET /file/{file}/unduh` | `m1.files.download` | Pemilik hak, `auth` + `signed` | Unduh `attachment` dengan nama `NIM_Tahap_Jenis_vN.ext` (AC4). Signature salah/kedaluwarsa = 403 |
| `GET /file/{file}/pratinjau` | `m1.files.preview` | Pemilik hak, `auth` + `signed` | PDF `inline`, format lain `attachment` |

Tidak ada endpoint unggah umum (Route API §4.4): fitur mengunggah lewat endpoint-nya lalu memanggil `FileStorageService`.

**Perilaku:**

| Aturan | Implementasi |
|---|---|
| Disk privat | `config('modul1.files')`: disk `local` (`storage/app/private`), folder `modul1/files/<YYYY>/<MM>/<uuid>.<ext>` |
| Validasi (M05-05) | Rule bersama `App\Shared\Validation\ValidUploadedFile`: ekstensi dari `FileRule`, MIME **asli** (fileinfo, bukan dari klien) harus cocok dengan ekstensi, ukuran ≤ `maxSizeMb` (default 10 MB). Galat di kolom `file` (422) |
| Nama internal | `FileNaming`: `NIM_Tahap_Jenis_vN.ext`. NIM = username pemilik (`ownerUserId`, bila kosong pengunggah); Tahap = nama tahap StudlyCase lewat `StageDirectory` (Configuration), `Umum` bila tanpa tahap; Jenis = label huruf kecil + `_` |
| Versi | Rangkaian = nama tanpa `_vN.ext` + kelompok + tahap. Unggahan baru di rangkaian yang sama → vN+1. `replace()` menonaktifkan versi lama dan menyimpan vN+1 (format sama dengan versi lama); versi nonaktif tidak bisa diganti (409). Nomor versi dikunci `pg_advisory_xact_lock` per rangkaian |
| Hak mengganti | Pengunggah, atau anggota aktif kelompok file (`GroupAccessGate::isMember`); lainnya `NotAuthorizedException` |
| Checksum | SHA-256 saat simpan; dihitung ulang saat unduh/pratinjau. Tidak cocok = 409 + log `modul1.files` (AS-05) |
| Hak akses | `DatabaseFileAccessService` menanyai resolver bertag `modul1.file_access` sampai satu menjawab bukan `null`. Tidak dikenali/tidak ada = 404; ditolak atau akun nonaktif = 403. Hak diperiksa ulang saat URL dibuka, jadi URL yang bocor tidak bisa dipakai akun lain (403) |
| Berkas yatim | Bila transaksi pemanggil batal setelah berkas tertulis: `php artisan files:prune-orphans [--dry-run]` menghapus berkas di disk tanpa baris `files` yang lebih tua dari 24 jam; dijadwalkan harian 02.00 (`routes/console.php`) |

**Berkas utama:** `Features/Files/` — `Models/StoredFile`, `Services/{DatabaseFileStorageService, DatabaseFileAccessService, FileNaming, FileDisk}`, `Http/Controllers/{FileController, FileDownloadController}`, `Http/Resources/FileResource`, `Livewire/FileLink` + `Views/livewire/file-link.blade.php` (tombol unduh/pratinjau untuk view fitur lain: `<livewire:modul1-files::file-link :file-id="$id" />`), `Console/PruneOrphanFiles`, `routes/{api,web}.php`, `bindings.php` (mengikat kedua kontrak publik). `App\Shared\Validation\ValidUploadedFile` (baru), `config/modul1.php` (blok `files`). `Modul1ServiceProvider` mendapat kunci baru `commands` di `bindings.php`.

**Verifikasi (4 Des 2026):** `tests/Features/Modul1/Files/FilesTest.php` 24 tes lolos (106 assertion), memakai resolver asli `ProofFileAccess` (Registration): nama + checksum + isi disk, nama `Umum`/pemilik, v2 pada rangkaian sama, `replace` (versi lama nonaktif, 409 untuk versi lama, 403 bukan pengunggah, anggota kelompok boleh, 404, format beda 422), validasi ekstensi/MIME palsu/ukuran/`fromAllowedFormats`, rule di validator fitur, metadata per peran (MHS pemilik, KOOR prodi, BAAF 200; MHS lain, KOOR prodi lain 403), riwayat versi, 404 (tidak ada/tidak dikenali), 401, urutan resolver + akun nonaktif, signed URL 5 menit + isi unduhan, kedaluwarsa/diubah/akun lain 403, tamu → `/login`, checksum rusak 409, pratinjau inline, `files:prune-orphans`, komponen `file-link`. Seluruh suite 334 tes lolos (non-`slow`); Pint lolos untuk berkas baru/diubah.

**Catatan / sisa:**
- Fake tetap dipakai bila `MODUL1_CONTRACTS=fake`. Implementasi asli belum dibandingkan dengan Fake lewat tes kontrak bersama (S-8.7): Fake mengenali file contoh `SampleData` tanpa baris `files`, jadi perlu data `files` di `ContractSampleSeeder` lebih dulu.
- Resolver yang sudah terdaftar baru `ProofFileAccess` (Registration). Fitur yang menyimpan `file_id` (Announcements, Configuration template, Guidance, WeeklyReports, Documents, Titles proposal singkat, Modul 2) wajib mendaftarkan resolvernya; tanpa itu file mereka 404.
- Route API §4.4 menulis unduhan di `/files/{file}/download` (stack web), sedangkan §4.6 menulis `/file/{file}/unduh`. Dipakai §4.6 (URL bahasa Indonesia, DoD 8); klien tidak terdampak karena URL selalu diambil dari `download-url`. ✅ Dicatat di Route API v3.1 (W4).
- Unduhan butuh sesi web (`auth`). Klien yang hanya memakai token Bearer perlu membuka URL di sesi yang sudah login; bila Modul 2 butuh unduhan berbasis token, ganti ke `auth:sanctum`.
- Kredensial impor pengguna (`user_imports.credentials_file_id`) masih memakai `Storage::disk('local')` langsung di UserManagement; bisa dipindah ke `FileStorageService` + resolver nanti.
- Checksum ulang membaca seluruh berkas tiap unduh; cukup untuk berkas ≤ 10 MB.

## 4.3 Sprint 5 — Notifications M00-07 ✅

Branch `feat/m1-notifications`, bercabang dari `feat/m1-files` (Files kini di `main`, PR #44). Digabung ke `main` (PR #45). Acuan: Route API v3 §4.4 (`/notifications*`), §4.6 (`/notifikasi`), V7 (id `uuid`); `architect.md` R6, K3 (notifikasi `afterCommit`), K6 (`type` opaque); Spesifikasi Kontrak §3.7.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /api/v1/notifications` | `api.v1.m1.notifications.index` | Semua, milik sendiri | 20 per halaman, terbaru di atas; `unread=1`; tiap item `id` (uuid), `type`, `title`, `body`, `target_url`, `group_id`, `context`, `is_read`, `read_at`, `created_at`; `meta.unread_count` |
| `GET /api/v1/notifications/unread-count` | `api.v1.m1.notifications.unread-count` | Semua | Angka lonceng (AC1) |
| `POST /api/v1/notifications/{notification}/read` | `api.v1.m1.notifications.read` | Pemilik | Tandai dibaca (AC2), idempoten; milik orang lain 403 (AC3); bukan uuid/tidak ada 404 |
| `POST /api/v1/notifications/read-all` | `api.v1.m1.notifications.read-all` | Semua | Tandai semua milik sendiri dibaca (AC2) |
| `/notifikasi` | `m1.notifications.index` | Semua akun login | Halaman Livewire: daftar, filter "Hanya yang belum dibaca" (`?belum-dibaca=1`), klik = tandai dibaca + ke `target_url`, tombol tandai semua dibaca |
| Header global | `<livewire:modul1-notifications::bell />` | Semua akun login | Lonceng: angka belum dibaca (9+), 5 terbaru, tandai semua dibaca, tautan ke `/notifikasi`; `wire:poll.30s.visible` (polling 30 dtk, berhenti saat tab tersembunyi) |

**Perilaku `NotificationService` (`DatabaseNotificationService`):**

| Aturan | Implementasi |
|---|---|
| Setelah commit (R6, K3) | Penerima dihitung saat dipanggil; baris ditulis lewat `DB::afterCommit`. Transaksi pemanggil batal = tidak ada notifikasi; tanpa transaksi = langsung |
| Penerima | Hanya akun yang ada dan aktif; id ganda digabung |
| Dedupe | `dedupeKey` sama untuk penerima yang sama tidak dicatat dua kali (`data->dedupe_key`, kunci `pg_advisory_xact_lock` per penerima + kunci) |
| `notifyGroup` | Calon = anggota + dosen dari `GroupAccessGate::summary`, + Koordinator aktif prodi kelompok bila diminta, + BAAF aktif bila diminta; disaring `rolesIn` (pembimbing/penguji baru berperan setelah publikasi). Kelompok tidak ada = tidak mengirim + log peringatan |
| Tujuan | Disimpan `route_name` + `route_params`; `target_url` dihitung saat dibaca, `null` bila rute belum terdaftar atau parameter kurang, jadi pengiriman tidak pernah gagal karena rute |
| Penyimpanan | Tabel `notifications` bawaan Laravel: `notifiable_type` = `App\Models\User`, `type` = jenis dari pengirim, `data` jsonb (`type`, `title`, `body`, `route_name`, `route_params`, `group_id`, `dedupe_key`, `context`) |

**Berkas utama:** `Features/Notifications/` — `Models/Notification` (uuid, scope `ownedBy`/`unread`), `Services/{DatabaseNotificationService, NotificationInbox}`, `Policies/NotificationPolicy`, `Http/Controllers/NotificationController`, `Livewire/{Bell, Index, Concerns/OpensNotifications}`, `Views/{livewire/bell, livewire/index, pages/index}.blade.php`, `routes/{api,web}.php`, `bindings.php` (kontrak + policy). `resources/views/components/modul1/app-header.blade.php`: placeholder lonceng diganti komponen asli (placeholder tetap bila rute Notifications tidak ada).

**Verifikasi (4 Des 2026):** `tests/Features/Modul1/Notifications/NotificationsTest.php` 16 tes lolos (86 assertion): implementasi asli terikat, isi baris + uuid, afterCommit (tidak ada sebelum commit, tidak ada bila rollback), dedupe, akun nonaktif/tidak ada dilewati, `notifyGroup` per peran (pembimbing sebelum/sesudah publikasi, Koordinator prodi lain tidak, BAAF, kelompok tidak ada), API 401, daftar milik sendiri + urutan + `target_url` (ada/`null`), unread-count, tandai dibaca idempoten, `unread=1`, read-all hanya milik sendiri, 403 milik orang lain, 404 uuid tidak ada/bukan uuid, halaman `/notifikasi` + tamu → `/login`, angka lonceng di header `/dashboard`, buka notifikasi (dibaca + redirect, 403 milik orang lain), filter belum dibaca, alur nyata publikasi pembimbing (Grouping) → notifikasi anggota dan Pembimbing 1. Seluruh suite 349 tes lolos (non-`slow`); Pint lolos untuk berkas baru/diubah.

**Catatan / sisa:**
- K7 mewajibkan awalan `type` `m1.`/`m2.`; pengirim yang sudah ada memakai `title_selected`, `supervisors_published`, `registration.decided` tanpa awalan. Service menyimpan apa adanya (K6 opaque); sebaiknya pengirim diseragamkan saat disentuh lagi.
- ~~`routeName` Registration tanpa awalan `m1.`~~ ✅ diperbaiki di `feat/m1-registration` (`m1.registration.form`, `m1.registration.history`, halaman kini ada).
- ~~`RegistrationVerificationService` memeriksa `app()->bound(NotificationService::class)`~~ ✅ dihapus di `feat/m1-registration`.
- Tidak ada pembersihan notifikasi lama; bila tabel membesar, tambahkan perintah terjadwal (mis. hapus yang sudah dibaca > 180 hari).
- Klien API memakai polling `unread-count` 30 dtk; tidak ada broadcast/WebSocket (sesuai Route API).

## 4.3 Sprint 5 — Announcements M00-08, -13 ✅

Branch `feat/m1-announcements`, bercabang dari `feat/m1-notifications` (butuh `NotificationService` asli; Notifications kini di `main`, PR #45). Digabung ke `main` (PR #46). Acuan: Route API v3 §4.4 (`/announcements*`), §4.6 (`/pengumuman/{announcement}`, `/kelola/pengumuman`); Spesifikasi Kontrak §3.8 (`AnnouncementService`); `project-overview.md` AS-06 (kategori [FITE], [BAAF], [Koordinator TA], [Info]; hanya pembuat yang mengubah); ERD v1.8.1 tabel `announcements`, `announcement_attachments`, `announcement_study_program`.

**Perubahan skema (migrasi baru, bukan mengubah yang lama):** `schema/migrations/20261204000009-m00-pengumuman-draf.js`. Route API memisahkan `POST /announcements` (draf) dan `POST .../publish`, tetapi migrasi 05 mewajibkan `published_at`. Migrasi 09 membuat `published_at` boleh NULL (NULL = draf, terisi = terbit) dan menambah indeks parsial `announcements_published_listing_index (is_pinned DESC, published_at DESC) WHERE published_at IS NOT NULL`. `down` menghapus draf lalu mengembalikan NOT NULL. Sudah dijalankan ke `ta_paperless` dan `ta_paperless_test` (naik → turun → naik bersih). Perlu dicatat di `ERD.md` (M16) dan dikabarkan ke tim (`cd schema && npm run db:migrate && npm run db:migrate:test`).

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /api/v1/announcements` | `api.v1.m1.announcements.index` | Semua | Terbit, belum lewat Exp. Date, sesuai target prodi; disematkan di atas lalu terbaru; filter `category`. `scope=mine` (KOOR/BAAF): semua milik sendiri termasuk draf/kedaluwarsa (lainnya 403) |
| `GET /api/v1/announcements/{announcement}` | `.show` | Sesuai target | Di luar target 403 (AC4); draf/kedaluwarsa milik akun lain 404; pembuat selalu boleh |
| `POST /api/v1/announcements` | `.store` | KOOR, BAAF | Membuat **draf** (201). Kolom: `category`, `title`, `body`, `target_type` (`all`/`program`), `study_program_ids[]`, `expires_at` (Y-m-d, ≥ hari ini WIB), `published_place` (opsional), `is_pinned` |
| `PUT /api/v1/announcements/{announcement}` | `.update` | Pembuat | Ubah; bila sudah terbit, judul/isi tetap wajib |
| `DELETE /api/v1/announcements/{announcement}` | `.destroy` | Pembuat | 204; target dan baris lampiran ikut terhapus (CASCADE) |
| `POST /api/v1/announcements/{announcement}/publish` | `.publish` | Pembuat | 422 bila judul/isi kosong (AC1) atau Exp. Date lewat (AC2); mengisi `published_at`; notifikasi ke akun aktif di target (bukan pembuat) |
| `POST /api/v1/announcements/{announcement}/pin` | `.pin` | Pembuat | Body `pinned` (AC3) |
| `POST /api/v1/announcements/{announcement}/attachments` | `.attachments.store` | Pembuat, `throttle:uploads` | Multipart `file`, PDF asli ≤ 10 MB (422 bila tidak); menggantikan lampiran aktif (`is_active=false`, `replaced_at`) (M00-08) |
| `DELETE /api/v1/announcements/{announcement}/attachments/{file}` | `.attachments.destroy` | Pembuat | 204; bukan lampiran aktif = 404 |
| `/pengumuman` | `m1.announcements.index` | Semua akun login | Daftar pengumuman yang berlaku + filter kategori |
| `/pengumuman/{announcement}` | `m1.announcements.show` | Sesuai target | Detail: kategori, sematan, "Diterbitkan di <tempat>, <tanggal WIB>", berlaku sampai, isi, lampiran (tombol Lihat/Unduh dari Files). 403/404 seperti API |
| `/kelola/pengumuman` | `m1.announcements.manage` | KOOR, BAAF | Livewire: daftar milik sendiri (status Draf/Terbit/Kedaluwarsa), form buat/ubah + unggah PDF, Simpan draf / Simpan & terbitkan (satu transaksi), Terbitkan, Sematkan/Lepas, hapus lampiran, Hapus. MHS/DSN 403 |

**Aturan (`AnnouncementManager`, dipakai API, Livewire, dan `AnnouncementService`):**

| Aturan | Implementasi |
|---|---|
| Pembuat | Akun Koordinator atau BAAF yang aktif; selain itu `NotAuthorizedException` (403) |
| Kategori (AS-06) | Koordinator: `coordinator`, `info`. BAAF: `fite`, `baaf`, `info`. Lainnya 422 |
| Target | BAAF: `all` atau prodi mana pun. Koordinator: hanya prodinya sendiri (`target_type=program`, R3); lainnya 422 |
| Isi | Teks polos: tag HTML dibuang, baris baru dipertahankan; ditampilkan ter-escape (`whitespace-pre-line`) |
| Tempat terbit | `published_place` NOT NULL di ERD; diisi pembuat atau bawaan `config('modul1.announcements.default_place')` = `Sitoluama` (`MODUL1_ANNOUNCEMENT_PLACE`) |
| Tampil | Terbit dan `expires_at` ≥ hari ini (WIB); `all` untuk semua, `program` untuk akun prodi itu; BAAF melihat semua; urut sematan lalu `published_at` terbaru |
| Lampiran | `FileStorageService` (PDF ≤ 10 MB, nama `<username>_Umum_lampiran_pengumuman_vN.pdf`); resolver `AttachmentFileAccess`: lampiran aktif mengikuti hak lihat pengumuman, lampiran lama hanya pembuat |
| Notifikasi | Saat terbit: `m1.announcement_published` ke akun aktif di target (tanpa akun `service` dan pembuat), per 500 penerima, `dedupeKey` per pengumuman, tujuan `/pengumuman/{id}` |
| Kontrak `AnnouncementService::publish` | Buat + lampirkan + terbitkan dalam satu transaksi. `studyProgramIds` kosong: BAAF = semua prodi, Koordinator = prodinya. Galat lampiran di kolom `attachment` (sama dengan Fake) |

**Beranda (Dashboard M00-14):** kontrak internal baru `App\Modules\Modul1\Contracts\Announcements\AnnouncementFeed` (+ `AnnouncementSummary`), implementasi `DatabaseAnnouncementFeed`. `DashboardBuilder` kini mengisi `announcements[]` (maks. 5: `id`, `category`, `category_label`, `title`, `excerpt`, `pinned`, `published_at`, `expires_at`, `attachment`, `url`) dan `announcements_available: true`. Partial `beranda/partials/pengumuman` memakai data asli (filter kategori, tautan "Lihat semua", tombol unduh lampiran). Menu sidebar KOOR/BAAF "Pengumuman" kini ke `m1.announcements.manage`.

**Berkas utama:** `Features/Announcements/` — `Models/{Announcement, AnnouncementTarget, AnnouncementAttachment}`, `Services/{AnnouncementManager, AnnouncementAudience, AnnouncementPresenter, AttachmentFileAccess, DatabaseAnnouncementService, DatabaseAnnouncementFeed}`, `Policies/AnnouncementPolicy`, `Http/Controllers/AnnouncementController`, `Livewire/{Index, Show, Manage}` + views, `routes/{api,web}.php`, `bindings.php` (kontrak publik + internal, policy, resolver file). Lain-lain: `schema/migrations/20261204000009-m00-pengumuman-draf.js`, `config/modul1.php` (blok `announcements`, rute menu), `App\Shared\Support\UkuranBerkas` (ukuran berkas "1,2 MB" tanpa ekstensi intl), `DatabaseNotificationService` (insert per 500 baris), Dashboard (builder, partial, tes).

**Verifikasi (4 Des 2026):** `tests/Features/Modul1/Announcements/AnnouncementsTest.php` 20 tes lolos (166 assertion): draf tidak terlihat orang lain (404), hanya KOOR/BAAF membuat (MHS/DSN 403, tamu 401), kategori per pembuat, Koordinator hanya prodinya, Exp. Date lampau 422, sanitasi HTML, terbit AC1/AC2 (422) lalu sukses, hanya pembuat mengubah/menerbitkan/menyematkan/menghapus, `scope=mine`, daftar per target + urutan + sematan (AC3), BAAF lintas prodi, di luar target 403 (AC4), kedaluwarsa hanya pembuat, notifikasi ke target saja, `AnnouncementFeed` + `GET /dashboard` + halaman Beranda, lampiran (ganti lampiran lama, bukan PDF 422, hak unduh ikut target, lampiran lama hanya pembuat, hapus 204/404), `AnnouncementService` asli (lampiran + sematan + prodi otomatis Koordinator, BAAF semua prodi, pelaku MHS ditolak, lampiran PNG = galat `attachment` tanpa data tersimpan), halaman `/kelola/pengumuman` (403 untuk MHS), alur Livewire buat + lampiran + terbitkan → mahasiswa membaca di `/pengumuman/{id}` (prodi lain 403), galat validasi tanpa simpan setengah jadi, detail draf orang lain 404. `DashboardTest` disesuaikan (11 lolos). Seluruh suite 369 tes lolos (non-`slow`); Pint lolos untuk berkas baru/diubah.

**Catatan / sisa:**
- Migrasi 09 mengubah tabel bersama; PR perlu label `ack:k5` dan anggota tim menjalankan migrasi. ~~`ERD.md` belum mencatat `published_at` nullable (M16)~~ ✅ dicatat di `ERD.md` v1.8.2.
- Pembatasan kategori per pembuat dan "Koordinator hanya prodinya" adalah tafsiran AS-06/R3; perlu dikonfirmasi bersama Q-16. Nilai bawaan tempat terbit `Sitoluama` juga perlu dikonfirmasi.
- Isi hanya teks polos (tanpa format tebal/tautan). Bila perlu format, tambahkan Markdown (league/commonmark sudah ada di vendor) dengan sanitasi.
- Pengumuman ke `all` mengirim notifikasi ke seluruh akun aktif (per 500 baris, setelah commit, sinkron). Bila jumlah akun besar, pertimbangkan antrean.
- Draf tanpa judul tampil "(tanpa judul)" di halaman kelola.
- Grouping M03-07 (SK Pembimbing) kini bisa memakai `AnnouncementService` asli.

## 4.3 Sprint 5 — Configuration M01-04, M04-10 ✅

Branch `feat/m1-configuration-docs-templates`, bercabang dari `feat/m1-announcements` (dokumen tracker/plan bersambung). Digabung ke `main` (PR #47). Acuan: Route API v3 §5 (`CP/stages/{stage}/required-documents`, `CP/required-documents/{requiredDocument}`, `CP/form-templates`, halaman web M01), §8.3 (`/form-templates`, `download-url`), halaman web M04 (`/kelompok/{group}/template`); ERD v1.8.1 `required_documents`, `form_templates`; BR-36 (snapshot); Q-15 (pengelola template hanya Koordinator). Tidak ada perubahan skema.

**Dokumen wajib per tahap (FR-M01-04):**

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET CP/stages/{stage}/required-documents` | `api.v1.m1.config.required-documents.index` | KOOR prodi, BAAF, MHS/DSN prodinya | Checklist dokumen tahap (aktif dan nonaktif, dengan `is_active`); prodi lain 403 |
| `GET CP/required-documents` | `...required-documents.period` | Sama | Tambahan: semua dokumen wajib periode, urut tahap (untuk halaman) |
| `POST CP/stages/{stage}/required-documents` | `...required-documents.store` | KOOR prodi | `name`, `allowed_formats` (string "pdf, docx" atau array), `max_size_mb` (1–100), `scope` (`per_group`/`per_student`), `is_required`, `turnitin_limit`, `genai_limit` (0–100, opsional) → 201 (AC1–AC3) |
| `PUT CP/required-documents/{requiredDocument}` | `...required-documents.update` | KOOR prodi | Ubah sebagian kolom, termasuk `is_active` (nonaktifkan) |
| `DELETE CP/required-documents/{requiredDocument}` | `...required-documents.destroy` | KOOR prodi | 204; 409 `required_document_in_use` bila periode sudah punya kelompok atau sudah ada unggahan |
| `/konfigurasi/{studyProgram}/{period}/dokumen-wajib` | `m1.config.required-documents` | KOOR (BAAF lihat) | Livewire: pilih tahap, tabel dokumen, form tambah/ubah (centang format), aktif/nonaktif, hapus |
| `/konfigurasi/dokumen-wajib` | `m1.config.required-documents.home` | KOOR | Mengarahkan ke prodi + periode aktif Koordinator |

Aturan (`RequiredDocumentService`): nama unik per tahap tanpa beda huruf besar/kecil (422); format harus dikenal `ValidUploadedFile::MIME_MAP` (pdf, doc, docx, xls, xlsx, ppt, pptx, png, jpg, jpeg, zip, csv, txt), disimpan huruf kecil "pdf,docx"; Koordinator prodi lain/BAAF/MHS 403 (sebelum validasi); tahap prodi-periode lain 404; setiap perubahan menaikkan versi konfigurasi (R-16/BR-36) dan butuh profil prodi (409 `config_profile_missing` bila belum ada). `SnapshotBuilder` dan `SnapshotConfigurationReader::requiredDocumentsForStage` (sudah ada sejak S4) kini punya data asli; reader hanya mengembalikan yang aktif.

**Template form resmi (FR-M04-10):**

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET CP/form-templates` | `api.v1.m1.config.form-templates.index` | KOOR prodi, BAAF | `data[]` per jenis (`mom`, `la`, `spm_sempro`: `available`, `template`) + `history[]` semua versi |
| `POST CP/form-templates` | `api.v1.m1.config.form-templates.store` | KOOR prodi, `throttle:uploads` | Multipart `type` + `file`: DOC/DOCX asli ≤ 5 MB (AC2; PDF/berkas palsu 422). Versi baru aktif, versi lama `is_active=false` dalam satu transaksi (AC3; partial unique index) |
| `GET /form-templates` | `api.v1.m1.form-templates.index` | MHS, DSN, KOOR (prodinya); BAAF dengan `study_program_id` | Template aktif per jenis untuk periode aktif prodi (atau `period_id`); `available: false` bila belum ada (AC4). BAAF tanpa prodi 422 |
| `POST /form-templates/{formTemplate}/download-url` | `api.v1.m1.form-templates.download-url` | Akun aktif prodi template; BAAF | Signed URL berkas DOC/DOCX asli (5 menit, AC1). Prodi lain 403; versi lama hanya Koordinator prodi dan BAAF |
| `/konfigurasi/{studyProgram}/{period}/template-form` | `m1.config.form-templates` | KOOR (BAAF lihat) | Livewire: tiga kartu jenis (berkas aktif + unduh, unggah versi baru, riwayat versi) |
| `/konfigurasi/template-form` | `m1.config.form-templates.home` | KOOR | Mengarahkan ke prodi + periode aktif; menu sidebar "Template Form" Koordinator kini ke sini |
| `/kelompok/{group}/template` | `m1.groups.templates` | Anggota, Pembimbing 1/2, Koordinator prodi | Daftar template aktif prodi-periode kelompok + tombol unduh (komponen `file-link` Files). Lainnya 403. Fitur "Template form" di ruang kelompok (Workspace tahap c) otomatis terbuka karena route ini kini terdaftar |

Berkas template disimpan lewat `FileStorageService` (nama `<username>_Umum_template_<jenis>_vN.docx`) dan hak unduhnya lewat resolver baru `FormTemplateFileAccess` (tag `modul1.file_access`). Template tidak masuk snapshot, jadi tidak menaikkan versi konfigurasi.

**Berkas utama:** `Features/Configuration/` — `Models/FormTemplate`, `Services/{RequiredDocumentService, FormTemplateService, FormTemplateFileAccess}`, `ConfigurationScope::canRead/authorizeRead` (baru: akun aktif prodi itu boleh membaca), `Http/Controllers/{RequiredDocumentController, FormTemplateController, ConfigurationPageController}`, `Livewire/{RequiredDocuments, FormTemplates, GroupTemplates}` + views (halaman web pertama fitur Configuration), `routes/api.php` (7 route baru), `routes/web.php` (baru), `bindings.php` (resolver file). `config/modul1.php`: menu Koordinator "Template Form" → `m1.config.form-templates.home`.

**Verifikasi (4 Des 2026):** `tests/Features/Modul1/Configuration/DokumenWajibTemplateTest.php` 14 tes lolos (135 assertion): tambah dokumen + normalisasi format + versi naik, validasi (ukuran 0, batas di luar 0–100, format tak dikenal, cakupan, nama ganda 422), KOOR prodi lain/BAAF 403 + tahap prodi lain 404, checklist untuk KOOR/BAAF/MHS/DSN (prodi lain 403), ubah + nonaktifkan + `ConfigurationReader` hanya yang aktif, snapshot memuat dokumen (BR-36), hapus 204 lalu 409 setelah ada kelompok, halaman Livewire dokumen wajib (tambah, galat validasi, MHS 403, pengalihan menu); unggah DOCX asli + versi menggantikan (AC2–AC3) + riwayat, tolak PDF/DOCX palsu/jenis tak dikenal 422 + selain KOOR prodi 403, `GET /form-templates` per prodi/periode aktif + `available:false` + BAAF butuh prodi, `download-url` + unduh berkas lewat signed URL (MHS, DSN), versi lama 403 untuk MHS, prodi lain 403, halaman Livewire template (unggah, pengalihan menu, MHS 403), halaman `/kelompok/{group}/template` (anggota 200, mahasiswa lain 403). Seluruh suite 383 tes lolos (non-`slow`); Pint lolos untuk berkas baru/diubah (berkas lama Configuration yang gagal Pint tetap bagian M13, tidak diubah).

**Catatan / sisa:**
- Halaman tahapan (`config.stages`) dan profil (`config.profile`) belum punya UI; menu "Konfigurasi" Koordinator (`m1.konfigurasi.index`) masih redup. Halaman dokumen wajib menganggap tahap sudah dibuat lewat API.
- Q-15: pengelola template hanya Koordinator (BAAF hanya melihat dan mengunduh). Bila BAAF juga mengelola, ubah `ConfigurationScope::authorizeEdit` di `FormTemplateController::store`.
- `GET /form-templates` memakai periode aktif prodi; kelompok periode lama memakai halaman `/kelompok/{group}/template` (periode kelompok) atau `period_id`.
- Batas ukuran template 5 MB tetap (Route API); batas dokumen wajib 1–100 MB.
- Documents (M05-01) nanti memakai `ConfigurationReader::requiredDocumentsForStage` + `FileRule::fromAllowedFormats($allowedFormats, $maxSizeMb)` untuk memvalidasi unggahan.

## 4.3 Sprint 5 — Registration M01-05, M02-01…04 ✅

Branch `feat/m1-registration`, bercabang dari `feat/m1-configuration-docs-templates` (Announcements dan Configuration S5 kini di `main`, PR #46, #47). Digabung ke `main` (PR #50). Melengkapi verifikasi Koordinator (T4-37, M02-03) yang sudah ada. Acuan: Route API v3 §5 (`CP/eligibility-requirements`), §6 (pendaftaran + halaman web M02); R7/BR-38 (jendela timeline), R10 (satu pendaftaran per periode); `project-overview.md` M01 (alternatif TOEFL/IELTS). Tidak ada perubahan skema.

**Syarat kelayakan (FR-M01-05):**

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET CP/eligibility-requirements` | `api.v1.m1.config.eligibility-requirements.index` | KOOR prodi, BAAF (semua), MHS/DSN prodinya (hanya yang aktif) | Checklist syarat; prodi lain 403; periode bukan milik prodi 404 |
| `POST CP/eligibility-requirements` | `.store` | KOOR prodi | `name`, `value_type` (`number`/`letter`/`file_only`), `min_value`, `alternatives?` (`[{name, min_value}]`), `requires_proof` → 201 (AC1, AC3) |
| `PUT`, `DELETE CP/eligibility-requirements/{eligibilityRequirement}` | `.update`, `.destroy` | KOOR prodi | Ubah sebagian; hapus 409 `requirement_in_use` bila sudah dipakai pendaftaran |
| `PATCH CP/eligibility-requirements/{eligibilityRequirement}/status` | `.status` | KOOR prodi | `is_active` (AC2: nonaktifkan untuk periode itu) |
| `/konfigurasi/{studyProgram}/{period}/syarat-kelayakan` | `m1.config.eligibility` | KOOR prodi | Livewire: tabel syarat, form (tipe, minimum, alternatif + minimum masing-masing, wajib bukti), aktif/nonaktif, hapus |
| `/konfigurasi/syarat-kelayakan` | `m1.config.eligibility.home` | KOOR | Mengarahkan ke prodi + periode aktif |

Aturan (`EligibilityRequirementService`): nama unik per prodi-periode tanpa beda huruf besar/kecil (422); `number` → minimum angka, `letter` → minimum salah satu `A, AB, B, BC, C, D, E` (tidak peka huruf besar/kecil), `file_only` → tanpa minimum/alternatif dan selalu wajib bukti; minimum umum boleh kosong bila setiap alternatif punya minimum. Saran hasil cek otomatis (`suggested_result`: angka ≥ minimum, huruf ≥ minimum, bukti ada) ditampilkan ke Koordinator sebagai bantuan; keputusan tetap manual.

**Pendaftaran mahasiswa (FR-M02-01, -02, -04):**

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /me/registration` | `api.v1.m1.me.registration` | MHS | `data` = pendaftaran periode aktif (item + bukti + `suggested_result` + `can_edit/can_submit/can_resubmit`) atau `null`; `meta` = periode, syarat aktif, jendela pendaftaran (`configured`, `open`, `phase`, tanggal) |
| `POST /registrations` | `api.v1.m1.registrations.store` | MHS aktif berprodi | Draf + satu item per syarat aktif (201). 409 `window_closed` (R7, beserta tanggal jendela) atau `registration_exists` (R10); KOOR/DSN/BAAF 403 |
| `PUT /registrations/{registration}` | `.update` | Pemilik | `items[]` {`eligibility_requirement_id`, `value`, `selected_alternative`}: angka harus numerik, huruf harus dikenal, alternatif harus terdaftar (422). Hanya `draft`/`needs_fix` (lainnya 409 `registration_locked`); saat `needs_fix` hanya item bertanda (lainnya 422) |
| `POST /registrations/{registration}/evidences` | `.evidences.store` | Pemilik, `throttle:uploads` | Multipart `eligibility_requirement_id`, `value?`, `selected_alternative?`, `file` (PDF/JPG/PNG asli ≤ 5 MB) lewat `FileStorageService`; bukti baru menggantikan yang lama (FR-M02-02) |
| `DELETE /registrations/{registration}/evidences/{evidence}` | `.evidences.destroy` | Pemilik | `{evidence}` = id item; mengosongkan bukti (204), hanya saat draf/perlu perbaikan |
| `POST /registrations/{registration}/submit` | `.submit` | Pemilik | `draft` → `pending` (AC1): 422 per item bila nilai/alternatif/bukti wajib kosong; jendela R7 dicek; riwayat `submitted`; notifikasi `m1.registration_submitted` ke Koordinator prodi |
| `POST /registrations/{registration}/resubmit` | `.resubmit` | Pemilik | `needs_fix` → `pending` (FR-M02-04 AC1, AC3): 422 bila item bertanda belum diganti (dibandingkan dengan isian saat keputusan); riwayat `resubmitted`; notifikasi Koordinator |
| `GET /registrations/{registration}/history` | `.history` | Pemilik, KOOR prodi, BAAF | `decision_history`: `created`, `submitted`, `decided` (keputusan + alasan + pemutus), `resubmitted` (AC2); lainnya 403 |
| `/pendaftaran` | `m1.registration.form` | MHS | Livewire: info periode + jendela, mulai pendaftaran, isian per syarat (alternatif, nilai, unggah/lihat/hapus bukti), item bertanda merah saat perlu perbaikan, Simpan draf, Ajukan/Ajukan ulang (isian disimpan dulu sehingga tidak hilang bila pengajuan ditolak) |
| `/pendaftaran/riwayat` | `m1.registration.history` | MHS | Riwayat pengajuan dan keputusan |
| `/verifikasi-kelayakan` | `m1.registrations.queue` | KOOR (prodinya), BAAF (lihat) | Livewire: antrean per status + cari nama/NIM |
| `/verifikasi-kelayakan/{registration}` | `m1.registrations.show` | KOOR prodi, BAAF (lihat) | Livewire: checklist + bukti (pratinjau) + saran cek, hasil cek dan tanda "perlu diganti" per item, keputusan + alasan, riwayat. BAAF tidak bisa memutuskan (403) |

Jendela pendaftaran (`RegistrationWindow`, R7): kegiatan timeline periode yang namanya diawali `config('modul1.registration.window_activity')` (bawaan "Pendaftaran", env `MODUL1_REGISTRATION_ACTIVITY`) dibaca lewat `TimelineWindowService::between`; terbuka bila salah satunya di jendela Normal atau Tambahan. Bila tidak ada kegiatan pendaftaran di timeline, pendaftaran dianggap terbuka. Dicek saat membuat draf dan mengajukan; tidak dicek saat ajukan ulang (perbaikan atas permintaan Koordinator).

**Perubahan pada kode yang sudah ada:**
- `RegistrationVerificationService`: riwayat keputusan kini menyimpan isian item saat diputuskan (`value`, `selected_alternative`, `proof_file_id`) untuk cek "sudah diganti"; notifikasi keputusan memakai rute `m1.registration.form` / `m1.registration.history` (dulu tanpa awalan, sehingga `target_url` kosong) dan pemeriksaan `app()->bound(NotificationService)` dihapus.
- `RegistrationVerificationController::present` dipindah ke `RegistrationPresenter` (+ `proof` berkas, `suggested_result`, `status_label`, `can_edit/submit/resubmit`); endpoint baru `history`.
- `RegistrationPolicy`: `create`, `update`, `submit`. `RegistrationScope`: periode aktif mahasiswa, batas prodi-periode `CP`.
- Menu: Mahasiswa "Pendaftaran TA" → `m1.registration.form`; Koordinator "Pendaftaran" → `m1.registrations.queue`; kartu Beranda Koordinator "pendaftaran menunggu verifikasi" kini bertautan ke antrean.
- `config/modul1.php`: blok `registration` (`window_activity`, `evidence_max_mb`).

**Berkas utama:** `Features/Registration/` — `Services/{EligibilityRequirementService, StudentRegistrationService, RegistrationWindow, RegistrationPresenter}`, `Http/Controllers/{EligibilityRequirementController, StudentRegistrationController, RegistrationPageController}`, `Livewire/{RegistrationForm, VerificationQueue, VerificationShow, EligibilityRequirements}` + views + `Views/partials/history`, `routes/web.php` (baru), `routes/api.php` (11 route baru).

**Verifikasi (4 Des 2026):** `tests/Features/Modul1/Registration/PendaftaranTest.php` 16 tes lolos: syarat (tipe/minimum/alternatif, huruf dinormalkan, berkas saja wajib bukti; validasi nama ganda, minimum, huruf tak dikenal, alternatif tanpa minimum; hanya KOOR prodi mengubah, MHS/DSN melihat yang aktif, prodi lain 403, periode lain 404; ubah, hapus 409 bila dipakai); pendaftaran (`/me/registration` null + syarat + jendela, draf + 409 ganda, hanya MHS/401, jendela tutup 409 + jendela Tambahan terbuka, validasi isian + bukan pemilik 403, bukti PDF + pengganti + MIME palsu 422 + hak unduh pemilik/KOOR/BAAF saja + hapus bukti, ajukan 422 per item lalu pending + riwayat + notifikasi Koordinator prodi saja + terkunci 409, perlu perbaikan → item tak bertanda 422 → ajukan ulang 422 → ganti bukti → pending + riwayat lengkap, riwayat hanya pemilik/KOOR/BAAF, sinkron item saat syarat ditambah/dinonaktifkan); halaman (akses per peran, alur Livewire mahasiswa draf → isi → unggah → ajukan (gagal lalu berhasil, isian tetap tersimpan) → Koordinator memutuskan Layak, BAAF 403; halaman syarat Livewire). `VerifikasiKelayakanTest` lama (7) tetap lolos. Seluruh suite 399 tes lolos (non-`slow`); Pint lolos untuk berkas baru/diubah.

**Catatan / sisa:**
- Jendela pendaftaran memakai konvensi nama kegiatan timeline ("Pendaftaran…"); perlu disepakati dengan Koordinator/Thimoty atau diganti kolom khusus bila timeline nanti punya penanda jenis kegiatan.
- Skala nilai huruf `A, AB, B, BC, C, D, E` diasumsikan (skala IT Del); bila berbeda per prodi, pindahkan ke profil konfigurasi.
- Ajukan ulang tidak dibatasi jendela; perlu konfirmasi bila prodi ingin membatasinya.
- `selected_alternative` dan `value` dibatasi 50 karakter (ERD).
- Mahasiswa yang punya pendaftaran `ineligible` tidak bisa mendaftar lagi di periode yang sama (UNIQUE `student_id, academic_period_id`); pendaftaran ulang hanya di periode berikutnya.
- `ContractSampleSeeder` belum mengisi syarat beralternatif dan bukti berkas.

## 4.3 Sprint 5 — Grouping M03-12 + kontrak penguji (+ M03-13 Should) ✅

Branch `feat/m1-grouping-examiners`, bercabang dari `feat/m1-registration` (dokumen bersambung). Digabung ke `main` (PR #51). Acuan: Route API v3 §7.3 (Anak bimbingan, Anak penguji, R13), §11 (alur penguji langkah 3–7), halaman web M03 (`/anak-bimbingan`, `/anak-penguji`); Spesifikasi Kontrak §3.3 (`ExaminerCandidateProvider`, `ExaminerAssignmentService`); BR-33, R12, A7. Tidak ada perubahan skema.

**Kontrak publik untuk Modul 2 (wajib S5):**

| Kontrak | Implementasi | Perilaku |
|---|---|---|
| `ExaminerCandidateProvider::candidatesFor` | `DatabaseExaminerCandidateProvider` | Akun Dosen aktif prodi kelompok, tanpa Pembimbing 1/2 aktif kelompok itu, urut nama; `activeExaminingCount` = penugasan penguji aktif di semua kelompok. Kelompok tidak ada → `ResourceNotFoundException` |
| `ExaminerAssignmentService::assign` | `DatabaseExaminerAssignmentService` | Aktor harus Koordinator aktif prodi kelompok (403); Penguji 1 ≠ 2 dan keduanya Dosen aktif prodi itu (422 `examiner_1_id`/`examiner_2_id`); pembimbing belum dipublikasikan → 409 `supervisors_not_published`; pembimbing kelompok sebagai penguji → `ExaminerConflictException` 409 `examiner_is_supervisor` (BR-33; juga indeks unik `(ta_group_id, lecturer_id) WHERE is_active` → 409 `lecturer_already_assigned`). Penugasan lama `is_active=false` + `revoked_at` (tidak dihapus); pasangan sama tidak menambah baris. Notifikasi `m1.examiner_assigned` ke kedua penguji setelah commit (tujuan `/anak-penguji`) |
| `ExaminerAssignmentService::current` | sama | Penugasan aktif (Penguji 1 + 2, `assignedBy`, `assignedAt`) atau `null` |

Kedua kontrak kini terikat di `Grouping/bindings.php` (Fake hanya dipakai bila `MODUL1_CONTRACTS=fake`). `GroupAccessGate` asli sudah membaca peran penguji (`rolesIn`, `isExaminer`) sejak S4, sehingga Workspace (akses penguji terbatas, AC5) dan Beranda Dosen langsung memakai data ini.

**Anak bimbingan (FR-M03-12) dan Anak penguji (FR-M03-13, Should, baca saja):**

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /api/v1/lecturer/supervised-groups` | `api.v1.m1.lecturer.supervised-groups` | DSN (milik sendiri) | Kelompok yang sudah dipublikasikan tempat dosen Pembimbing 1/2 aktif: nama, kode resmi, judul, periode, `my_roles`/`my_role_labels`, anggota, semua dosen (pembimbing + penguji), status tahap ruang, `workspace_url`. Filter `period_id`. Selain Dosen 403; tamu 401 |
| `GET /api/v1/lecturer/examined-groups` | `api.v1.m1.lecturer.examined-groups` | DSN | Sama untuk peran Penguji 1/2 aktif. Tanpa penugasan: `data: []` + `message` "Belum ada kelompok yang diuji." (AC5). Metode tulis = 405 (AC6, R13) |
| `/anak-bimbingan` | `m1.lecturer.supervised` | DSN | Kartu per kelompok + tombol "Buka ruang kelompok" |
| `/anak-penguji` | `m1.lecturer.examined` | DSN | Sama, baca saja |

Menu: nama rute menu Dosen diganti dari `m1.anak-bimbingan.index`/`m1.anak-penguji.index` ke nama Route API (`m1.lecturer.supervised`/`m1.lecturer.examined`); `ProfileBuilder` (`GET /me` `menus[]`) dan kartu Beranda Dosen ikut. Menu "Anak Penguji" di sidebar/bottom nav kini hanya tampil bila ada penugasan aktif: `App\Shared\Navigation\Menu` mendukung kunci baru `can` (`[ability, argumen]`, dicek lewat `Gate`, Shared tetap tidak mengimpor Modules), dipakai dengan `GroupPolicy::viewExaminedGroups`.

**Berkas utama:** `Features/Grouping/` — `Services/{DatabaseExaminerCandidateProvider, DatabaseExaminerAssignmentService, LecturerGroupsService}`, `Http/Controllers/LecturerGroupsController`, `Views/pages/lecturer-groups.blade.php`, `Policies/GroupPolicy::viewExaminedGroups`, `routes/{api,web}.php`, `bindings.php`. Lain-lain: `App\Shared\Navigation\Menu` (`can`), `config/modul1.php` (menu Dosen), `Auth/Services/ProfileBuilder`, `Dashboard/Services/DashboardBuilder` (rute kartu), `tests/Features/Modul1/Auth/AuthTest.php` dan `tests/Smoke/Contracts/FakeSampleScenarioTest.php` (nama rute menu; kontrak penguji kini asli di mode `auto`).

**Verifikasi (4 Des 2026):** `tests/Features/Modul1/Grouping/PengujiAnakBimbinganTest.php` 13 tes lolos (74 assertion): implementasi asli terikat; calon penguji (tanpa pembimbing, urut nama, beban uji bertambah setelah penugasan, 404); penetapan (tersimpan, terbaca `GroupAccessGate` sebagai `Examiner1`/`isExaminer`, notifikasi); ganti penguji (lama nonaktif + `revoked_at`, pasangan sama tidak menambah baris, tukar peran); BR-33 409; validasi 422 (sama, prodi lain, nonaktif, mahasiswa), aktor KOOR prodi lain/BAAF/Dosen 403, kelompok tidak ada 404, belum dipublikasikan 409; Anak bimbingan (hanya terpublikasi, peran P1/P2, anggota, status, tautan ruang; selain Dosen 403, tamu 401; halaman); Anak penguji (kosong + pesan, muncul setelah penugasan, POST/DELETE 405, menu sidebar dan `GET /me` hanya bila ada penugasan, halaman); kartu Beranda Dosen "kelompok uji" bertautan ke `/anak-penguji`. Seluruh suite 412 tes lolos (non-`slow`); Pint lolos untuk berkas baru/diubah.

**Catatan / sisa:**
- Route Modul 2 (`GET /groups/{group}/examiner-candidates`, `PUT /groups/{group}/examiners`, `GET /groups/{group}/examiners`) milik Kelompok 5; Modul 1 hanya menyediakan kontrak. Riwayat penetapan untuk `GET /groups/{group}/examiners` tersedia dari baris `group_lecturers` yang `is_active=false`; kontrak v1.0 hanya punya `current()`, jadi bila K5 butuh riwayat perlu metode tambahan (label `contract:additive`).
- Penetapan penguji ditolak sebelum pembimbing dipublikasikan (409). Fake tidak memeriksa ini; perlu disampaikan ke K5.
- `activeExaminingCount` menghitung semua periode; bila K5 ingin per periode, tambah parameter di versi kontrak berikutnya.
- Menu Dosen "Topik Saya" (M03-01) masih redup.

## 4.3 Sprint 5 — Grading M01-06 ✅

Branch `feat/m1-grading`, bercabang dari `feat/m1-documents` (Documents di-commit `4ccff03` dan di-push, PR belum tercatat; dokumen bersambung). Digabung ke `main` lewat PR #86 (7 Des 2026). Acuan: Route API v3 §5 (`CP/stages/{stage}/assessment-components`, halaman `/konfigurasi/{studyProgram}/{period}/penilaian`), Spesifikasi Kontrak v1.0 §3.5 (bentuk rubrik `{label, description?, max_score}`, DTO `AssessmentComponent`/`AssessorShare`/`RubricCriterion`), ERD v1.8.1 `assessment_components` (berpohon lewat `parent_id`, per fase, tanpa `stage_id`) dan `component_assessor_shares`, PRD Modul 2 AC-F08.4-02 dan AC-F10.2-01 (contoh pohon S1IF), R-16/BR-36 (versi + snapshot). Tidak ada perubahan skema.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /api/v1/config/study-programs/{studyProgram}/periods/{period}/stages/{stage}/assessment-components` | `api.v1.m1.config.assessment-components.index` | Koordinator prodi, BAAF | Pohon komponen fase tahap itu: `id`, `name`, `weight`, `responsible_role`, `shares` [{`assessor_role`, `share`}], `rubric`, `children`; `phase`, `phase_stages` (tahap yang berbagi pohon), `total_weight`, `roles`, `can_edit`. Koordinator prodi lain/MHS/DSN 403; tahap atau periode prodi lain 404 |
| `PUT` (URL sama) | `.config.assessment-components.update` | Koordinator prodi | Body `components` (pohon, maks. 3 tingkat, maks. 100 node). Simpan sekaligus: node ber-`id` diperbarui (boleh pindah induk), tanpa `id` dibuat, yang tidak dikirim dihapus; `id` fase lain 422. Total bobot tiap tingkat ≠ 100% → 422 dengan pesan selisih ("Total bobot komponen utama 95%, kurang 5% dari 100%.") + `mismatches` [{`kind`, `path`, `parent`, `total`, `difference`}] (AC2). Porsi penilai (bila diisi) harus 100%, peran unik; daun tanpa porsi = 100% penanggung jawab. Rubrik: label wajib dan unik, deskripsi ≤ 500, `max_score` > 0 s.d. 100. Nama unik per tingkat. Profil prodi belum ada 409 `config_profile_missing`. Hapus komponen saat periode sudah punya kelompok atau sudah dinilai (FK `score_items`) 409 `assessment_component_in_use`. BAAF/Koordinator prodi lain 403 sebelum validasi |
| `/konfigurasi/penilaian` | `m1.config.assessment.home` | Koordinator | Mengarahkan ke prodi + periode aktif |
| `/konfigurasi/{studyProgram}/{period}/penilaian` | `m1.config.assessment` | Koordinator prodi (ubah), BAAF (lihat) | Livewire: pilih tahap, pohon komponen (rekursif) dengan bobot, penanggung jawab, porsi per peran, rubrik; total + selisih per tingkat tampil langsung; simpan semua / batalkan perubahan |

**Versi konfigurasi:** setiap simpan yang mengubah sesuatu memicu event `GradingConfigChanged` di dalam transaksi; listener sinkron Configuration (`BumpVersionOnGradingChange`) menaikkan `program_configurations.version`. Kiriman yang sama persis tidak menaikkan versi. Grading (L1) tidak memanggil Configuration (L2) langsung: tahap dibaca lewat kontrak internal `StageDirectory`, kelompok lewat `GroupConfigSource`.

**Kontrak internal `GradingConfigReader` (asli):** `DatabaseGradingConfigReader::forPeriod` mengembalikan `assessment_components` (urut fase lalu id, induk selalu sebelum anak, berisi `assessor_shares` dan `rubric`), `grade_scales` (urut skor turun) dan `result_classifications` (urut `order`) apa adanya dari tabel. `SnapshotBuilder` kini memakainya, jadi snapshot kelompok baru berisi komponen, porsi, dan rubrik; `ConfigurationReader::snapshotForGroup` menyajikannya per tahap (komponen sefase). Bobot/rubrik untuk Modul 2 kini asli.

**Berkas utama:** `Features/Grading/` — `Models/{AssessmentComponent, ComponentAssessorShare}`, `Services/{AssessmentComponentService, GradingScope, DatabaseGradingConfigReader, WeightTotalException}`, `Http/Controllers/{AssessmentComponentController, GradingPageController}`, `Http/Requests/UpdateAssessmentComponentsRequest`, `Livewire/AssessmentComponents` + `Views/livewire/{assessment-components, partials/component-node}.blade.php`, `Views/pages/assessment.blade.php`, `routes/{api,web}.php`, `bindings.php`.

**Verifikasi (5 Des 2026):** `tests/Features/Modul1/Grading/KomponenPenilaianTest.php` 11 tes lolos (146 assertion): simpan pohon S1IF (NS 40 → A 40, B1 5, B2 5, C 50 + rubrik; NB 45; NAD 15) + porsi default daun + versi naik + tahap sefase berbagi pohon, fase TA-2 terpisah; perbarui per `id`, hapus yang tidak dikirim, kiriman sama tidak menaikkan versi; daftar kosong menghapus semua, `id` fase lain 422; selisih bobot 422 (kurang 5% di tingkat utama, lebih 10% di subkomponen, `mismatches`, tidak ada yang tersimpan); porsi ≠ 100%, rubrik, peran, nama ganda, bobot bukan angka, kedalaman > 3, tanpa `components` (422); profil belum ada 409; akses (Koordinator prodi lain/BAAF/DSN/MHS ubah 403, BAAF lihat `can_edit:false`, tahap/periode prodi lain 404); setelah ada kelompok ubah bobot boleh, hapus 409; snapshot memuat komponen + porsi + rubrik dan tidak berubah setelah konfigurasi diubah (`ConfigurationReader` asli); halaman per peran + pintu masuk; alur Livewire (tambah komponen/subkomponen/rubrik, selisih tampil, simpan gagal lalu berhasil, hapus subkomponen, ganti tahap, BAAF baca saja). Seluruh suite 448 tes lolos (non-`slow`); Pint lolos untuk berkas baru.

**Catatan / sisa:**
- Komponen diikat per fase (skema tanpa `stage_id`), jadi Seminar Proposal dan Sidang TA-I berbagi satu pohon; halaman dan respons menyebut tahap yang berbagi. Perlu konfirmasi Kelompok 5 (Q-27 di build plan).
- Tidak ada kolom urutan: komponen urut `id` (komponen baru di akhir).
- Jumlah `max_score` rubrik tidak dipaksa 100 (PRD Modul 2 tidak menetapkan); tambahkan bila K5 membutuhkannya.
- Skala nilai dan klasifikasi hasil (FR-M01-07) dikerjakan di `feat/m1-grade-scale` (lihat bagian Grading M01-07).
- Menu Koordinator belum punya item "Penilaian" (sama seperti Dokumen Wajib; menu "Konfigurasi" `m1.konfigurasi.index` masih redup). Pintu masuk: `/konfigurasi/penilaian`.
- Halaman memakai komponen dasar Flux; penyesuaian ke desain Figma (Amos/Kifran) belum.

## 4.4 Sprint 6 — Documents M05-01, -03, -04 ✅

Branch `feat/m1-documents` dari `main` `e3ac913` (semua PR S5 sebelumnya sudah digabung, terakhir PR #51). Digabung ke `main` lewat PR #86 (7 Des 2026). Acuan: Route API v3 §9 (endpoint + halaman web M05), R7 (jendela timeline), Spesifikasi Kontrak §3.10 (`DocumentReader`), ERD v1.8.1 `document_submissions` (UNIQUE NULLS NOT DISTINCT), `document_reviews` (komentar wajib untuk revisi), `similarity_checks` (satu hasil per dokumen, FK komposit validator Koordinator). Tidak ada perubahan skema.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /api/v1/groups/{group}/stages/{stage}/documents` | `api.v1.m1.groups.documents.index` | Semua peran kelompok (anggota, PBB, penguji, KOOR, BAAF) | Checklist tahap: satu item `per_group` + satu per anggota untuk `per_student`, status, berkas, review terakhir, batas Turnitin/GenAI, similarity; `window` (jendela timeline tahap atau `null`); `can_upload`. Lainnya 403; tahap bukan milik periode kelompok 404 (AC1–AC2) |
| `POST /api/v1/groups/{group}/stages/{stage}/documents` | `.groups.documents.store` | Anggota, `throttle:uploads` | Multipart `required_document_id`, `file`. Format/ukuran/MIME asli dari dokumen wajib (`FileRule::fromAllowedFormats`) → 422; dokumen bukan tahap itu 422; jendela tutup 409 (R7; tahap tanpa kegiatan timeline = terbuka); pembimbing belum dipublikasikan 409 `room_locked`; sudah disetujui 409 `document_approved`. Unggah ulang menggantikan berkas (versi baru di Files) dan status → `pending_review`; Pembimbing 1/2 diberi notifikasi |
| `GET /api/v1/document-submissions/{documentSubmission}` | `.document-submissions.show` | Semua peran kelompok | Metadata + `file_id` + riwayat review + similarity |
| `GET /api/v1/document-submissions/{documentSubmission}/reviews` | `.reviews.index` | Anggota, PBB, KOOR | Riwayat komentar dan keputusan (penguji/BAAF 403) |
| `POST /api/v1/document-submissions/{documentSubmission}/reviews` | `.reviews.store` | Pembimbing 1/2 kelompok | `decision` (`approved`/`revision_needed`), `comment` wajib untuk revisi (422); hanya saat `pending_review` (409). Status ikut berubah; anggota diberi notifikasi (M05-03 AC1–AC4) |
| `GET /api/v1/groups/{group}/similarity-checks` | `.groups.similarity-checks.index` | Anggota, PBB (lihat), KOOR | Hasil per dokumen: persentase, batas, `turnitin_passed`/`genai_passed`, `exceeds_limit`, bukti, status validasi, catatan, riwayat |
| `POST /api/v1/groups/{group}/similarity-checks` | `.groups.similarity-checks.store` | Anggota, `throttle:uploads` | Multipart `document_submission_id`, `turnitin_percent`, `turnitin_proof`, `genai_percent`, `genai_proof` (0–100; bukti PDF/PNG/JPG ≤ 5 MB). Dokumen tanpa batas 422; belum diunggah 409; sudah ada hasil 409 `similarity_exists` (kecuali hasil sebelumnya ditolak → kirim ulang). Di atas batas tetap tersimpan + `exceeds_limit` (AC3), pembimbing diberi notifikasi (`supervisor_notified_at`); Koordinator selalu diberi notifikasi |
| `POST /api/v1/similarity-checks/{similarityCheck}/validate` | `.similarity-checks.validate` | Koordinator TA prodi kelompok | `result` (`pass`/`fail`), `note` wajib untuk `fail` (422); hanya saat `pending` (409); PBB/BAAF/prodi lain 403 (juga FK komposit `validator_account_type`). Anggota diberi notifikasi (AC1, AC4) |
| `/kelompok/{group}/dokumen` | `m1.groups.documents` | Semua peran kelompok | Livewire: pilih tahap, jendela, checklist + status + catatan pembimbing, unggah/unggah ulang (anggota; item `per_student` hanya milik sendiri), pratinjau |
| `/kelompok/{group}/dokumen/{documentSubmission}` | `m1.groups.documents.show` | Semua peran kelompok | Livewire: berkas (pratinjau/unduh), formulir review (pembimbing, saat menunggu review), riwayat review (anggota/PBB/KOOR) |
| `/kelompok/{group}/similarity` | `m1.groups.similarity` | Anggota, PBB, KOOR | Livewire: kirim hasil + bukti (anggota), daftar hasil dengan peringatan, Terima/Tolak + catatan (KOOR) |

Fitur "Dokumen" dan "Similarity (Turnitin & GenAI)" di ruang kelompok (Workspace tahap c) kini terbuka otomatis karena rutenya terdaftar.

**Kontrak publik `DocumentReader` (asli):** `DatabaseDocumentReader::forStage` mengembalikan seluruh item checklist tahap (termasuk yang belum diunggah; satu per anggota untuk `per_student`) dengan status dan `SimilarityResult` (`validation` = `pending`/`pass`/`fail`). Kelompok/tahap tidak dikenal → `[]`. Siap dipakai Readiness (M05-08) dan Modul 2.

**Berkas dan hak unduh:** dokumen disimpan lewat `FileStorageService` (nama `NIM_Tahap_<nama dokumen>_vN`, `ta_group_id` + `stage_id` terisi); bukti similarity sebagai `bukti_turnitin`/`bukti_genai`. Resolver `DocumentFileAccess`: berkas dokumen aktif untuk semua peran kelompok (termasuk penguji, AC5 Workspace, dan BAAF); bukti similarity untuk anggota, pembimbing, Koordinator.

**Data dokumen wajib** dibaca hanya lewat `ConfigurationReader` (R2): `requiredDocumentsForStage` (konfigurasi berjalan, hanya yang aktif) dan tahap dari `snapshotForGroup` (`RequiredDocumentLookup`).

**Berkas utama:** `Features/Documents/` — `Models/{DocumentSubmission, DocumentReview, SimilarityCheck}`, `Services/{DocumentSubmissionService, SimilarityService, DocumentsGate, RequiredDocumentLookup, DocumentPresenter, DatabaseDocumentReader, DocumentFileAccess}`, `Http/Controllers/{DocumentController, DocumentPageController}`, `Livewire/{GroupDocuments, SubmissionShow, SimilarityChecks}` + views, `routes/{api,web}.php`, `bindings.php` (kontrak + resolver).

**Verifikasi (5 Des 2026):** `tests/Features/Modul1/Documents/DocumentsTest.php` 13 tes lolos (179 assertion): checklist per kelompok/per mahasiswa + akses per peran (orang luar, KOOR prodi lain, dosen lain 403); unggah per_group oleh anggota mana pun + unggah ulang mengganti berkas + per_student milik pengunggah + notifikasi pembimbing; MIME palsu/ukuran/dokumen bukan tahap 422, non-anggota 403; jendela tutup 409, belum dipublikasikan 409; tahap lain 404, detail per peran, hak unduh berkas (penguji boleh, orang luar tidak); review (komentar wajib 422, revisi → notifikasi, 409 saat tidak menunggu, unggah ulang → setujui, riwayat 2 entri, dokumen disetujui terkunci 409); hanya pembimbing mereview (KOOR/penguji/dosen lain/MHS 403) + riwayat untuk anggota/PBB/KOOR saja; similarity (pending + notifikasi Koordinator, 409 ganda, dokumen tanpa batas 422, persentase di luar 0–100 422; di atas batas + notifikasi pembimbing; validasi: PBB/KOOR lain/MHS/BAAF 403, catatan wajib, ditolak → kirim ulang memakai baris yang sama → diterima, riwayat 4 entri, penguji 403); `DocumentReader` asli; halaman per peran + tautan fitur di ruang kelompok; alur Livewire lengkap (unggah → revisi → unggah ulang → setujui → similarity di atas batas → ditolak Koordinator). Seluruh suite 437 tes lolos (non-`slow`); Pint lolos untuk berkas baru.

**Catatan / sisa:**
- Kontrak internal `DocumentStatusReader` dan `SimilarityResultReader` (Route API §17.2, untuk Readiness/Workspace) belum dibuat; `DocumentReader` publik sudah cukup untuk Readiness. Tambahkan saat Readiness (M05-08) bila perlu ringkasan lintas tahap.
- Dokumen yang sudah disetujui terkunci; bila pembimbing perlu membuka ulang, perlu aksi "batalkan persetujuan" (belum ada di Route API).
- Hasil similarity yang ditolak Koordinator boleh dikirim ulang (baris yang sama diperbarui, riwayat di `validation_history`); Route API hanya menyebut "satu hasil per dokumen → 409". Perlu dikonfirmasi.
- Dokumen wajib yang dinonaktifkan setelah ada pengumpulan tidak muncul lagi di checklist; barisnya tetap ada.
- Checklist membuat baris `not_uploaded` saat pertama dibaca (agar id stabil untuk kontrak dan tautan).

## 4.4 Sprint 6 — Grading M01-07 ✅

Branch `feat/m1-grade-scale`, bercabang dari `feat/m1-grading` (Grading M01-06 di-commit `f90cd3e` dan di-push, PR belum tercatat; dokumen bersambung). Digabung ke `main` lewat PR #86 (7 Des 2026). Acuan: Route API v3 §5 (`CP/grade-scale`, halaman `/konfigurasi/{studyProgram}/{period}/skala-nilai`), Spesifikasi Kontrak v1.0 §3.5 (`GradeBand`, `ResultClassification`, `GroupConfigSnapshot::gradeFor` dengan batas inklusif), ERD v1.8.1 `grade_scales` (huruf unik per prodi-periode, `min_score ≤ max_score`, `is_min_pass`, `is_max_extra_window`) dan `result_classifications` (nama unik, `order`), PRD Modul 2 AC-F10.3-01 (skala S1IF, batas bawah inklusif) dan AC-F08.6-02 (kategori keputusan S1IF), R-16/BR-36. Tidak ada perubahan skema.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /api/v1/config/study-programs/{studyProgram}/periods/{period}/grade-scale` | `api.v1.m1.config.grade-scale.show` | Koordinator prodi, BAAF | `bands` (urut nilai tertinggi: `letter`, `grade_point`, `min_score`, `max_score`, `is_min_pass`, `is_max_extra_window`), `classifications` (`id`, `name`, `description`, `order`), `min_pass_letter`, `extra_window_max_letter`, `can_edit`. Koordinator prodi lain/MHS/DSN 403; periode prodi lain 404 |
| `PUT` (URL sama) | `.config.grade-scale.update` | Koordinator prodi | Body `bands` + `classifications` (keduanya wajib dikirim; klasifikasi boleh kosong). Huruf unik (maks. 2, disimpan huruf besar), bobot 0–4, batas 0–100 dengan `min ≤ max`. Rentang harus menutup 0–100 tanpa celah/tumpang tindih: rentang berikutnya mulai tepat 0,01 di atas batas atas sebelumnya, kalau tidak 422 dengan pesan ("Ada celah antara B (s.d. 71,97) dan AB (mulai 72): nilai 71,98–71,99 belum punya huruf.", "Rentang C (49,5–56,99) tumpang tindih dengan D (34–50).") + `issues` [{`type` start/end/gap/overlap, `letters`, `from`, `to`}] (AC2). Bobot huruf tidak boleh turun saat rentang naik. Tepat satu `is_min_pass`, paling banyak satu `is_max_extra_window`. Klasifikasi: nama unik (≤ 100), deskripsi ≤ 1000, urutan = urutan daftar; per `id` diperbarui (tukar nama aman), tanpa `id` dibuat, tidak dikirim dihapus; `id` periode lain 422; hapus 409 `result_classification_in_use` bila periode sudah punya kelompok atau dipakai keputusan sidang (FK `assessment_results`). Profil belum ada 409. BAAF/Koordinator prodi lain 403 sebelum validasi |
| `/konfigurasi/skala-nilai` | `m1.config.grade-scale.home` | Koordinator | Mengarahkan ke prodi + periode aktif |
| `/konfigurasi/{studyProgram}/{period}/skala-nilai` | `m1.config.grade-scale` | Koordinator prodi (ubah), BAAF (lihat) | Livewire: tabel rentang huruf (tambah/hapus), pilihan huruf minimum lulus dan huruf maks. jendela Tambahan, daftar klasifikasi (tambah/hapus/naik/turun), tombol "Pakai skala S1IF" (mengisi formulir dengan skala + 4 kategori S1IF, id klasifikasi bernama sama dipertahankan), simpan semua / batalkan |

**Versi dan snapshot:** skala disimpan ulang seluruhnya (tidak ada tabel yang merujuk id `grade_scales`); klasifikasi diperbarui per `id` karena dirujuk snapshot dan Modul 2. Perubahan memicu `GradingConfigChanged` (versi naik); kiriman sama tidak menaikkan versi. `DatabaseGradingConfigReader` (dari M01-06) sudah membaca kedua tabel, jadi snapshot kelompok baru berisi skala dan klasifikasi, dan `ConfigurationReader::snapshotForGroup(...)->gradeFor()` kini memakai skala asli. Dengan ini `ConfigurationReader` asli penuh.

**Templat S1IF** (`GradeScaleService::TEMPLATE_S1IF`): A 79,5–100 (4), AB 72–79,49 (3,5), B 64,5–71,99 (3), BC 57–64,49 (2,5), C 49,5–56,99 (2; minimum lulus dan maks. jendela Tambahan), D 34–49,49 (1), E 0–33,99 (0); klasifikasi Lulus Tanpa Perbaikan, Lulus Dengan Perbaikan, Tidak Lulus dengan Seminar/Sidang Ulang, Tidak Lulus. Hanya mengisi formulir; tersimpan setelah "Simpan semua".

**Berkas utama:** `Features/Grading/` — `Models/{GradeScale, ResultClassification}`, `Services/{GradeScaleService, GradeScaleException}`, `Http/Controllers/GradeScaleController`, `Http/Requests/UpdateGradeScaleRequest`, `Livewire/GradeScale` + `Views/livewire/grade-scale.blade.php`, `Views/pages/grade-scale.blade.php`; `GradingPageController` (pintu masuk bersama), `routes/{api,web}.php` (rute Grading digabung di bawah satu prefix `CP`).

**Verifikasi (5 Des 2026):** `tests/Features/Modul1/Grading/SkalaNilaiTest.php` 9 tes lolos (121 assertion): simpan skala S1IF teracak + huruf kecil (urut tertinggi, huruf besar, `min_pass_letter`/`extra_window_max_letter`, versi naik, kiriman sama tidak menaikkan versi, BAAF lihat `can_edit:false`); klasifikasi per `id` (tukar nama, deskripsi, urutan, tambah, hapus), `id` prodi lain 422; celah + tumpang tindih dan tidak mulai 0/tidak berakhir 100 (pesan + `issues`, tidak ada yang tersimpan); huruf ganda, bobot > 4, min > max, dua minimum lulus, dua maks. Tambahan, nama klasifikasi ganda/kosong, bobot turun, tanpa minimum lulus, skala kosong, `classifications` tidak dikirim (422); akses (Koordinator prodi lain/BAAF/DSN/MHS ubah 403, lihat 403 untuk non-BAAF, periode prodi lain 404, profil belum ada 409); setelah ada kelompok ubah boleh, hapus klasifikasi 409; snapshot + `gradeFor` (79,5 → A, 79,49 → AB, 57 → BC, 0 → E, 100 → A) dan urutan klasifikasi; halaman per peran + pintu masuk; alur Livewire (templat, celah → error, perbaiki, urutkan klasifikasi, simpan, minimum lulus kosong → error, BAAF baca saja). Seluruh `tests/Features/Modul1/Grading` 20 tes lolos; seluruh suite 457 tes lolos (non-`slow`); Pint lolos untuk berkas baru.

**Catatan / sisa:**
- Konvensi batas +0,01 mengikuti data contoh; `gradeFor` membandingkan nilai mentah, jadi nilai di antara dua batas (mis. 79,495) tidak punya huruf. Modul 2 membulatkan nilai tampil (AC-F10.3-02), tapi perlu dikonfirmasi (Q-28 di build plan).
- Templat S1IF menandai C sebagai minimum lulus dan maks. jendela Tambahan (mengikuti seeder); AC-F08.6-02 menyarankan Tidak Lulus di bawah 57 (BC). Perlu dikonfirmasi (Q-28).
- `result_classifications` tidak punya penanda lulus (catatan T2 di `ERD-modul2.md`); Modul 2 masih bergantung pada urutan/nama.
- Data contoh `ContractSampleSeeder` tetap memakai skala lamanya (A 81–100, …); tidak diubah agar tes perbandingan Fake tetap sama.
- Menu Koordinator belum punya item "Skala Nilai"; pintu masuk `/konfigurasi/skala-nilai`.
- Halaman memakai komponen dasar Flux; penyesuaian ke Figma belum.

## 4.4 Sprint 6 — Grouping M03-07 (data SK Pembimbing) ✅

Branch `feat/m1-supervisor-sk`, bercabang dari `feat/m1-grade-scale` (Grading M01-07 di-commit `a9f91d5` dan di-push, PR belum tercatat; hanya dokumen yang bersambung, kode M03-07 tidak bergantung pada Grading/Documents). Digabung ke `main` lewat PR #86 (7 Des 2026). Acuan: Route API v3 §7.3 (`GET /exports/supervisor-sk`, `exportSk,Group`, `?period_id=`, header `X-Skipped-Groups`; "Penerbitan SK Pembimbing memakai `POST /announcements` + lampiran PDF"), `project-overview.md` (SK ditandatangani Dekan di luar sistem; BAAF menerbitkan SK). Tidak ada perubahan skema.

| HTTP / URL | Nama route | Aktor | Hasil |
|---|---|---|---|
| `GET /api/v1/exports/supervisor-sk?period_id=` | `api.v1.m1.exports.supervisor-sk` | Koordinator (prodinya), BAAF (semua prodi) | .xlsx `Data_SK_Pembimbing_<PRODI>_<periode>_<Ganjil/Genap>.xlsx`, sheet "SK Pembimbing", kolom: No, Kode Kelompok, Nama Kelompok, NIM, Nama Mahasiswa, Kelas, Judul TA, NIP/Kode Pembimbing 1, Pembimbing 1, NIP/Kode Pembimbing 2, Pembimbing 2 (semua sel teks). Satu baris per anggota aktif, urut nomor kelompok. Kelompok yang pembimbingnya belum dipublikasikan, tanpa Pembimbing 1 aktif, atau tanpa anggota aktif dilewati: kodenya di header `X-Skipped-Groups` (dipisah koma), jumlah kelompok yang diekspor di `X-Exported-Groups` (AC1–AC2). Koordinator tanpa `period_id` = periode aktif prodinya; periode prodi lain 403. BAAF tanpa `period_id` 422. Periode tidak ada 404. Tidak ada kelompok siap 409 `no_published_groups`. Dosen/Mahasiswa 403 |
| `/sk-pembimbing` | `m1.supervisors.sk` | Koordinator, BAAF | Livewire: pilih periode (BAAF juga prodi), ringkasan "n kelompok · m mahasiswa siap diekspor", daftar kelompok yang dilewati + alasan, tabel pratinjau, tombol "Unduh .xlsx", tautan ke Kelola Pengumuman untuk menerbitkan SK bertanda tangan (PDF) |
| `/sk-pembimbing/unduh?period_id=` | `m1.supervisors.sk.download` | Koordinator, BAAF | Unduhan web (sesi) dengan logika dan header yang sama |

**Penerbitan SK:** tidak ada endpoint baru; SK yang sudah ditandatangani Dekan diterbitkan lewat pengumuman berlampiran PDF (FR-M00-08, PR #46). Halaman SK hanya menautkan ke `/kelola/pengumuman` (Grouping tidak mengimpor kelas fitur Announcements, R1).

**Berkas utama:** `Features/Grouping/` — `Services/SupervisorSkExport` (hak periode, pratinjau, berkas, nama berkas, header), `Http/Controllers/SupervisorSkController` (API + halaman + unduhan web), `Livewire/SupervisorSk` + `Views/livewire/supervisor-sk.blade.php`, `Views/pages/supervisor-sk.blade.php`, `Policies/GroupPolicy::exportSk`, `routes/{api,web}.php`. Memakai `App\Shared\Spreadsheet\SpreadsheetWriter`.

**Verifikasi (5 Des 2026):** `tests/Features/Modul1/Grouping/SkPembimbingTest.php` 5 tes lolos (78 assertion): Koordinator tanpa `period_id` → periode aktif, isi .xlsx dibaca ulang dengan `SpreadsheetReader` (3 baris, kolom lengkap, P2 kosong bila tidak ada), nama berkas, `X-Skipped-Groups` = `TAIF-3,TAIF-4` (belum dipublikasikan, tanpa anggota), `X-Exported-Groups` = 2; BAAF wajib `period_id` (422) dan boleh prodi mana pun, periode tidak ada 404, Koordinator prodi lain/Dosen/Mahasiswa 403; periode tanpa kelompok 409, P2 dicabut → kolom kosong, P1 dicabut → kelompok dilewati; halaman + unduhan web per peran; Livewire (pratinjau, alasan dilewati, tautan unduh, ganti periode → kosong tanpa tombol unduh, Koordinator tidak bisa pindah prodi/periode prodi lain (403), BAAF pindah prodi → periode aktif prodi itu). Seluruh `tests/Features/Modul1/Grouping` 40 tes lolos; seluruh suite 462 tes lolos (non-`slow`); Pint lolos untuk berkas baru/diubah.

**Catatan / sisa:**
- Format kolom mengikuti tafsiran tim (belum ada contoh SK dari BAAF/Dekan); perlu konfirmasi (Q-29 di build plan). Kelompok tanpa judul tetap ikut dengan judul kosong.
- Menu belum punya item "SK Pembimbing" untuk Koordinator ("Kelompok & Pembimbing"). Pintu masuk: `/sk-pembimbing`. Sejak M29 (7 Des) halaman asli memakai nama `m1.dokumen-resmi.index`, jadi menu BAAF "SK Pembimbing" membuka halaman asli, bukan prototipe.
- Header `X-Skipped-Groups` belum masuk `Access-Control-Expose-Headers`; perlu bila klien lintas origin membacanya.
- Halaman memakai komponen dasar Flux; penyesuaian ke Figma belum.

## 4.5 Backlog Should

| FR | Fitur | Status | Terblokir oleh |
|---|---|---|---|
| M03-13 | Grouping — Anak penguji | ✅ | Dikerjakan bersama M03-12 di `feat/m1-grouping-examiners` (`GET /lecturer/examined-groups`, `/anak-penguji`, menu bersyarat) |
| M03-06 | Grouping — beban bimbingan | ✅ `SupervisionLoad` (feat/m1-bimbingan) | Prasyarat ada (Titles + penetapan pembimbing di `feat/m1-titles`); `quota_override_reason` sudah disimpan |
| M04-15 | WeeklyReports/Monitoring — tenggat & pengingat LA | ✅ `la:send-reminders` (feat/m1-bimbingan) | WeeklyReports S5–S6 |
| M05-06 | Files — pratinjau PDF | 🟡 backend ada; dipakai halaman pengumuman | `POST /files/{file}/preview-url` + `/file/{file}/pratinjau` (inline untuk PDF) dan `<livewire:modul1-files::file-link :preview="true">` sudah ada di `feat/m1-files`. Sisa: penampil PDF di halaman fitur (Documents/Registration) |
| M04-04 | Guidance — action item | ⛔ | Guidance S5 (MoM) |
| M03-08 | Titles — ganti judul | ✅ (feat/m1-bimbingan) | Titles S4 ada (`feat/m1-titles`); `GroupTitleWriter` sudah tersedia |
| M03-09 | Grouping — ganti pembimbing/anggota | ✅ `/pengajuan-perubahan` (feat/m1-bimbingan) | Penetapan + publikasi pembimbing ada (`feat/m1-titles`) |
| M03-01 | Titles — topik dosen | ✅ `/topik-saya`, `/topik-dosen` (feat/m1-bimbingan) | Titles S4 ada (`feat/m1-titles`) |
| M01-08 | Configuration — salin konfigurasi | ✅ `ConfigurationCopier` (feat/m1-bimbingan) | Configuration, Timeline, Grading, Registration |
| M04-11 | Guidance — Google Calendar | ⛔ | Guidance S5, keputusan Q-23 |

## 4.6 Sprint 7

| ID | Tugas | Status | Terblokir oleh |
|---|---|---|---|
| T-7.1 | Demo Kriptografi | ⛔ | Auth, enkripsi M00-11, WeeklyReports |
| T-7.2 | Uji beban 100 pengguna | ⛔ | Semua fitur Must |
| T-7.3 | Uji usability | ⛔ | UI semua fitur Must |
| T-7.4 | Lighthouse ≥ 90, 360 px | ⛔ | UI semua fitur Must |
| T-7.5 | Uji integrasi siklus penuh dengan K5 | ⛔ | Modul 1 + Modul 2 lengkap |
| T-7.6 | Deployment VPS kampus | ⛔ | Q-12 (detail server) |

## Log

| Tanggal | Perubahan |
|---|---|
| 1 Des 2026 | Tracker dibuat. 4.5 dan 4.6 dicoba dikerjakan; tidak bisa dimulai karena prasyaratnya (database, 19 fitur, FR Must) belum ada |
| 1 Des 2026 | Fase 5 selesai; Gerbang 5 lolos |
| 3 Des 2026 | Fase 6 selesai; Gerbang 6 lolos, Gerbang 5 diulang dan tetap lolos. M3 diperbaiki |
| 3 Des 2026 | Panduan Inisialisasi diperbarui ke v4.1: Fase 1–6 disamakan dengan repo (lihat §0.2a panduan) |
| 3 Des 2026 | Shared M00-12 dikerjakan sebagian (HTTPS/HSTS disiapkan, CORS, limiter web, stack route); akun aktif, `role:*`, dan uji CSRF menunggu Auth/migrasi 03. Ditemukan konflik merge di `UserFactory.php` |
| 3 Des 2026 | Fase 7 S-7.1 dan S-7.2 selesai di `feat/m1-fase7-kontrak-publik`: 62/62 berkas kontrak sesuai Spesifikasi §3, `AssessmentStatusProvider` disamakan dengan §3.13; Gerbang 7 lolos. S-7.3 belum |
| 3 Des 2026 | Fase 7 S-7.3 selesai di `feat/m1-fase7-fake-sampledata`: `SampleData` + 14 Fake, peta `FAKES` terisi, 28 tes skenario §5.3 lolos. Fase 7 lengkap setelah PR ini masuk |
| 3 Des 2026 | Fase 10 selesai di `feat/m1-fase10-database-seeder`: skema terverifikasi di PostgreSQL 17 (24/24 constraint, naik/turun bersih), kedua DB dimigrasi, driver `database`, 4 seeder + tes asli-vs-Fake. M1, M14, M15, M21 selesai. Fake S-7.3 diselaraskan (jendela per tahap). Gerbang 10 lolos |
| 3 Des 2026 | Auth M00-01, -02, -10, -15 selesai di `feat/m1-auth`: login web FITE (Fortify), sesi SPA, token `modul1:*`/`modul2:*`, `/me`, ganti kata sandi (paksa + sukarela), akun aktif dan paksa ganti kata sandi di stack middleware, UI T4-28 diporting. 33 tes lolos; seluruh suite 136 + 1 slow lolos |
| 3 Des 2026 | MasterData M00-04 selesai di `feat/m1-master-data`: API prodi, periode (AC3 aktivasi 409, AC4 BAAF 403, hapus 409 bila dipakai), ruangan, `DatabaseRoomReader`, halaman Livewire `/master/periode` dan `/master/ruangan` (komponen Livewire pertama). 22 tes lolos; seluruh suite 159 lolos |
| 3 Des 2026 | MasterData digabung ke `main` (PR #33) |
| 3 Des 2026 | Grouping M03-02, -10 selesai di `feat/m1-grouping` (belum di-commit/PR): `/groups` (daftar, next-name, available-students, buat, detail, ubah, hapus), penamaan `TA<kode>-<n>` + kode resmi, `DatabaseGroupAccessGate` (asli = Fake pada data contoh), binding `{group}` §2.5, kunci `route_bindings` di provider, halaman Livewire `/kelompok` dan `/kelompok/buat`. 22 tes lolos; seluruh suite 183 lolos |
| 3 Des 2026 | Grouping digabung ke `main` (PR #34) |
| 3 Des 2026 | Titles M03-03, -04 selesai di `feat/m1-titles` (belum di-commit/PR): usulan judul (satu aktif), daftar dosen tanpa identitas (AC5), klaim `FOR UPDATE`, tolak dosen, validasi Koordinator (setujui → Pembimbing 1/2 + judul dalam satu transaksi, tolak → `pending_lecturer`), penetapan langsung + publikasi pembimbing (tunggal/massal) + pemetaan, kontrak internal `SupervisorAssignmentService`/`GroupTitleWriter`/`GroupReader`, binding `{group}` → `GroupSummary` untuk fitur selain Grouping, halaman `/kelompok/{group}/judul`, `/usulan-judul`, `/penetapan-pembimbing`. 16 tes lolos; seluruh suite 199 lolos |
| 3 Des 2026 | Titles digabung ke `main` (PR #36) |
| 3 Des 2026 | Workspace M03-11 tahap a–b selesai di `feat/m1-workspace` (belum di-commit/PR): `GET /groups/{group}/workspace`, `GET /me/group`, halaman `/kelompok/{group}` dan `/kelompok-saya`, tahap ruang a–b–c, fitur terbuka/terkunci + alasan (terbuka otomatis saat route fitur S5–S6 terdaftar), penguji terbatas (AC5), kemajuan penilaian via `AssessmentStatusProvider`, kontrak internal `TitleProposalReader`. 11 tes lolos; seluruh suite 229 lolos |
| 3 Des 2026 | Workspace digabung ke `main` (PR #39) |
| 3 Des 2026 | Dashboard M00-14 selesai di `feat/m1-dashboard` (belum di-commit/PR): `GET /api/v1/dashboard` + halaman `/dashboard` (`/`, `/beranda` → `/dashboard`) dengan data asli per peran (MHS kelompok + progres Modul 2, DSN bimbingan/uji, KOOR antrean, BAAF lintas prodi), timeline periode aktif, pengumuman menyusul S5; `BerandaDemo` dihapus; kontrak internal `RegistrationQueueReader` + `TitleProposalReader::countByStatus`. 11 tes lolos; seluruh suite 276 lolos. Semua FR Must Sprint 4 kini punya kode |
| 4 Des 2026 | Dashboard digabung ke `main` (PR #42) |
| 4 Des 2026 | Files M00-05, M05-05 selesai di `feat/m1-files` (belum di-commit/PR): `DatabaseFileStorageService` (disk privat, `ValidUploadedFile` MIME asli, SHA-256, `NIM_Tahap_Jenis_vN`, versi + `replace`), `DatabaseFileAccessService` (resolver bertag, signed URL 5 menit, cek ulang hak + checksum saat unduh), `GET /files/{file}`, `download-url`, `preview-url`, `/file/{file}/unduh`, `/file/{file}/pratinjau`, komponen `file-link`, `files:prune-orphans`. 24 tes lolos; seluruh suite 334 lolos |
| 4 Des 2026 | Files di-commit dan di-push ke `origin/feat/m1-files` (PR dibuka manual karena `gh` belum terpasang) |
| 4 Des 2026 | Notifications M00-07 selesai di `feat/m1-notifications` (cabang dari `feat/m1-files`, belum di-commit/PR): `DatabaseNotificationService` (afterCommit, dedupe, akun aktif, `notifyGroup` per peran), `/notifications`, `unread-count`, `read`, `read-all`, halaman `/notifikasi`, lonceng header polling 30 dtk. Pengirim Titles/Grouping/Registration kini menulis notifikasi asli. 16 tes lolos; seluruh suite 349 lolos |
| 4 Des 2026 | Files digabung ke `main` (PR #44). Notifications di-commit dan di-push ke `origin/feat/m1-notifications` (PR belum dibuka) |
| 4 Des 2026 | Announcements M00-08, -13 selesai di `feat/m1-announcements` (cabang dari `feat/m1-notifications`, belum di-commit/PR): migrasi baru `09-m00-pengumuman-draf` (`published_at` nullable = draf), API `/announcements*`, halaman `/pengumuman`, `/pengumuman/{announcement}`, `/kelola/pengumuman`, lampiran PDF + resolver file, `AnnouncementService` asli, kontrak internal `AnnouncementFeed` → pengumuman Beranda. 20 tes lolos; seluruh suite 369 lolos |
| 4 Des 2026 | Notifications digabung ke `main` (PR #45). Announcements di-commit dan di-push ke `origin/feat/m1-announcements` (PR belum dibuka) |
| 4 Des 2026 | Configuration M01-04, M04-10 selesai di `feat/m1-configuration-docs-templates` (cabang dari `feat/m1-announcements`, belum di-commit/PR): dokumen wajib per tahap (CRUD + nonaktifkan, batas Turnitin/GenAI, versi konfigurasi, 409 bila dipakai), template form MoM/LA/SPM Sempro (DOC/DOCX ≤ 5 MB, versi menggantikan yang aktif, `GET /form-templates`, `download-url`, resolver file), halaman `/konfigurasi/{prodi}/{periode}/dokumen-wajib`, `/template-form`, `/kelompok/{group}/template`. 14 tes lolos; seluruh suite 383 lolos |
| 4 Des 2026 | Configuration M01-04, M04-10 di-commit dan di-push ke `origin/feat/m1-configuration-docs-templates` (PR belum dibuka) |
| 4 Des 2026 | Registration M01-05, M02-01…04 selesai di `feat/m1-registration` (cabang dari `feat/m1-configuration-docs-templates`, belum di-commit/PR): syarat kelayakan beralternatif (`CP/eligibility-requirements`), pendaftaran mahasiswa (draf, isian, bukti, ajukan, ajukan ulang dengan cek item bertanda, riwayat), jendela pendaftaran dari timeline (R7), notifikasi Koordinator, halaman `/pendaftaran`, `/pendaftaran/riwayat`, `/verifikasi-kelayakan`, `/verifikasi-kelayakan/{registration}`, `/konfigurasi/{prodi}/{periode}/syarat-kelayakan`. 16 tes baru lolos; seluruh suite 399 lolos |
| 4 Des 2026 | Announcements (PR #46) dan Configuration S5 (PR #47) digabung ke `main`. Registration di-commit dan di-push ke `origin/feat/m1-registration` (PR belum dibuka) |
| 4 Des 2026 | Grouping M03-12 + kontrak penguji selesai di `feat/m1-grouping-examiners` (cabang dari `feat/m1-registration`, belum di-commit/PR): `DatabaseExaminerCandidateProvider`, `DatabaseExaminerAssignmentService` (BR-33, aktor Koordinator, penugasan lama dinonaktifkan, notifikasi), `GET /lecturer/supervised-groups` + `/anak-bimbingan`, M03-13 `GET /lecturer/examined-groups` + `/anak-penguji` (baca saja), menu Anak penguji bersyarat (`Menu` kunci `can`). 13 tes lolos; seluruh suite 412 lolos |
| 5 Des 2026 | Registration (PR #50) dan Grouping M03-12 + kontrak penguji (PR #51) digabung ke `main` |
| 5 Des 2026 | Documents M05-01, -03, -04 selesai di `feat/m1-documents` (dari `main`, belum di-commit/PR): checklist per tahap (per kelompok/per mahasiswa), unggah/unggah ulang dengan validasi dokumen wajib + jendela timeline, review pembimbing + riwayat, Turnitin/GenAI + bukti + peringatan di atas batas + validasi Koordinator, `DocumentReader` asli, resolver berkas, halaman `/kelompok/{group}/dokumen`, `/dokumen/{id}`, `/similarity`. 13 tes lolos; seluruh suite 437 lolos |
| 5 Des 2026 | Documents di-commit (`4ccff03`) dan di-push ke `origin/feat/m1-documents` (PR belum tercatat) |
| 5 Des 2026 | Grading M01-06 selesai di `feat/m1-grading` (cabang dari `feat/m1-documents`, belum di-commit/PR): komponen penilaian berpohon per fase (maks. 3 tingkat), simpan sekaligus, bobot tiap tingkat = 100% (422 + selisih), porsi penilai = 100%, rubrik `{label, description?, max_score}`, versi naik lewat `GradingConfigChanged`, hapus 409 bila periode punya kelompok/nilai, `GET/PUT CP/stages/{stage}/assessment-components`, `GradingConfigReader` asli (snapshot kelompok memuat komponen/porsi/rubrik), halaman `/konfigurasi/{prodi}/{periode}/penilaian` + `/konfigurasi/penilaian`. 11 tes lolos; seluruh suite 448 lolos |
| 5 Des 2026 | Grading M01-06 di-commit (`f90cd3e`) dan di-push ke `origin/feat/m1-grading` (PR belum tercatat) |
| 5 Des 2026 | Grading M01-07 selesai di `feat/m1-grade-scale` (cabang dari `feat/m1-grading`, belum di-commit/PR): skala nilai tanpa celah/tumpang tindih 0–100 (422 + `issues`), bobot huruf tidak turun, tepat satu minimum lulus, maks. satu huruf jendela Tambahan, klasifikasi hasil (per `id`, urutan, hapus 409 bila dipakai), versi naik lewat `GradingConfigChanged`, `GET/PUT CP/grade-scale`, halaman `/konfigurasi/{prodi}/{periode}/skala-nilai` (templat S1IF) + `/konfigurasi/skala-nilai`; snapshot memuat skala + klasifikasi, `ConfigurationReader` asli penuh. 9 tes lolos; seluruh suite 457 lolos |
| 5 Des 2026 | Grading M01-07 di-commit (`a9f91d5`) dan di-push ke `origin/feat/m1-grade-scale` (PR belum tercatat) |
| 5 Des 2026 | Grouping M03-07 selesai di `feat/m1-supervisor-sk` (cabang dari `feat/m1-grade-scale`, belum di-commit/PR): `GET /exports/supervisor-sk` (.xlsx satu baris per mahasiswa, kelompok yang belum dipublikasikan/tanpa P1/tanpa anggota dilewati + header `X-Skipped-Groups`, Koordinator periode prodinya, BAAF `period_id` wajib, 409 bila tidak ada kelompok siap), halaman `/sk-pembimbing` (pratinjau + unduh + tautan Kelola Pengumuman untuk terbit SK PDF). 5 tes lolos; seluruh suite 462 lolos |
| 7 Des 2026 | PR #48 (UI Figma, halaman Kelola Akun, `ReadinessService`/`DocumentReader`/`ProgressReader` asli oleh Kifran) dan PR #86 (Documents, Grading M01-06/-07, SK Pembimbing) tercatat di `main` `e214099`. `main` ditemukan gagal boot (M27) |
| 7 Des 2026 | Tahap A dikerjakan di `chore/m1-tahap-a` (belum di-commit/PR): Fase 8 (Pest.php, Arch, kunci kontrak, Smoke platform, kesetaraan Fake vs asli), Fase 11 (README, dev.ps1, ARCHITECTURE, SCHEMA, ADR 0001–0003, CHANGELOG-kontrak, CODEOWNERS, template PR, CI), skrip Fase 12, Pint seluruh repo (M13), M12 untuk Modul 1, perbaikan M27, M28 (pemblokir migrasi di tes; `ta_paperless_test` sempat terhapus lalu dipulihkan), `Prototypes/bindings.php`. Lanjutan 7 Des: S-0.2 ✅ (SRS Markdown terisi, isi Keputusan Struktur Repo dipetakan, tabel kepemilikan di `ARCHITECTURE.md`), `ERD.md` v1.8.2 (M16 ✅), Route API v3.1 (M17, M24 ✅), perbaikan M29 (halaman `/sk-pembimbing` tertimpa prototipe), M30 dicatat. Seluruh suite: 788 tes non-`slow` (7 Des, setelah perbaikan M29): 785 lolos, 3 gagal di luar perubahan Tahap A — `PendaftaranTest` halaman web (PHP lokal tanpa ekstensi `intl` untuk `Number::format`; CI memasang `intl`, M30) dan 2 tes `Modul2/Revisions` milik Kelompok 5 (label "Sisa N hari" selisih satu hari; tes bergantung tanggal/jam). Grup `slow` tidak dijalankan ulang |
| 7 Des 2026 | `feat/m1-bimbingan` (Kifran) disesuaikan ke `main`: Dokumen, Penilaian, SK Pembimbing memakai versi `main` (PR #86); ditambah Guidance M04-01..05/-07, WeeklyReports M04-06/-12..-15, Monitoring M04-08 + Validasi MoM/LA/Dokumen, Readiness per mahasiswa, Timeline M01-03, enkripsi M00-11, Should M01-08/M03-01/-06/-08/-09; optimasi `RequestMemo` (sekarang di `docs/BACKEND.md`). 834 tes lulus |

## Revisi 7 Des 2026 (malam) — masukan pengguna Modul 1

| No | Masukan | Perubahan |
|---|---|---|
| 1 | Peran akun BAAF hanya Mahasiswa / Dosen / Koordinator TA | `AccountRole::SELECTABLE`/`IMPORTABLE`; impor menerima "Dosen Pembimbing/Penguji" sebagai Dosen; kolom `users.can_supervise/can_examine` dihapus (migrasi 020) |
| 2 | Jam dihapus, waktu mengikuti WIB | Jam header dihapus; semua waktu lewat `TanggalWib` / `<x-ui.waktu>` (WIB + relatif) |
| 3 | Optimasi NFR | Header keamanan (NFR-06), tes semua route wajib login (NFR-05), sesi habis/peringatan formulir belum disimpan (NFR-08), konfirmasi aksi permanen (NFR-14), bahasa Indonesia lengkap untuk validasi & paginasi (NFR-15), 360 px tanpa geser & target sentuh 44 px (NFR-16), pemindaian axe WCAG A/AA 0 pelanggaran di 17 halaman (NFR-17), skrip cadangan harian 30 hari (NFR-21, `docs/BACKUP.md`) |
| 4 | Tidak ada fitur SK Pembimbing | Menu, route web/API, Livewire, ekspor, kebijakan, prototipe, dan tesnya dihapus |
| 5 | Usulan judul / ambil topik wajib unggah proposal | PDF ≤ 10 MB wajib (`short_proposal_file_id`), dapat dipratinjau dosen & Koordinator (`TitleFileAccess`) |
| 6 | Dosen hanya melihat kode kelompok; topik hanya ke pemiliknya | `title_proposals.topic_id`; `pendingFor()`, kebijakan `view/claim`, lencana menu ikut aturan yang sama; satu topik untuk satu kelompok, topik ditutup setelah disetujui |
