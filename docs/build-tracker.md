# Build Tracker — Modul 1

Acuan: [build-plan.md](build-plan.md). Diperbarui: 3 Desember 2026.

Status: ✅ selesai · 🟡 berjalan · ⬜ belum · ⛔ terblokir

## Ringkasan

| Bagian | Status | Catatan |
|---|---|---|
| Tahap A (setup Fase 5–12) | 🟡 | Fase 5–6 ✅; Fase 7 ✅ (S-7.1/S-7.2/S-7.4 di PR #28; S-7.3 belum di-commit); Fase 8–12 belum |
| 4.2 Sprint 4 | 🟡 | Shared M00-12 🟡 sebagian (belum di-commit); fitur lain menunggu Fase 7–10 |
| 4.3 Sprint 5 | ⬜ | — |
| 4.4 Sprint 6 | ⬜ | — |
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

Branch `feat/m1-fase7-fake-sampledata` dari `main` `f9afe75` (belum di-commit/PR). Acuan: Spesifikasi Kontrak §5.1–5.4.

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
- Belum: tes kontrak bersama Fake vs asli dengan pola `->with(['fake', 'real'])` (S-8.7), `ContractSampleSeeder` dengan id yang sama (S-10.6, ingat M21).

## 4.2 Sprint 4 — Shared M00-12 (stack middleware) 🟡 sebagian

Branch `feat/m1-shared-middleware` (belum di-commit/PR). Acuan: Route API v3 §3.3, §18.1, §18.2. Hanya bagian yang tidak menunggu tugas lain yang dikerjakan.

| Lapisan (§3.3) | Status | Implementasi / menunggu |
|---|---|---|
| Global: `ForceHttps` + HSTS | ✅ disiapkan, **nonaktif** | `app/Shared/Http/Middleware/ForceHttps.php`, global (`prepend`) di `bootstrap/app.php`. HTTP → 308 ke HTTPS; HSTS dari `config/modul1.php`. Diaktifkan di S6 (M00-11) dengan `MODUL1_FORCE_HTTPS=true` |
| Global: CORS dari env | ✅ | `config/cors.php` (`CORS_ALLOWED_ORIGINS`, `supports_credentials` untuk Sanctum) |
| Global: `statefulApi()` | ✅ | Sudah ada (Fase 4.7) |
| Autentikasi `auth` / `auth:sanctum` | ✅ | Di stack; diuji 401 API dan redirect web ke `/login` |
| Akun aktif (§18.1 langkah 2) | ⛔ menunggu | Butuh tabel `users` (migrasi 03, Q-B1) dan fitur Auth M00-01 |
| Ability token `abilities:modul1:*` | ✅ | Sudah ada di stack API; diuji 200 (`modul1:*`) dan 403 (`modul2:*`) |
| Peran global `role:*` | ⛔ menunggu | Alias spatie sudah ada; uji dan pemakaian butuh tabel peran (migrasi 03) + RoleSeeder (S-10.6) |
| Rate limit | ✅ | Limiter `web` 60/menit ditambahkan; `throttle:web` di semua route web Modul 1; 429 + `Retry-After` diuji |
| Stack per jenis route | ✅ | Konstanta `Modul1ServiceProvider::WEB`, `API_GUEST`, `API` |
| Uji CSRF 419 | ⛔ menunggu | Tidak bisa lewat Pest (CSRF dilewati saat unit test); uji manual setelah ada form login (Auth) |

**Verifikasi (3 Des 2026):** `tests/Smoke/Shared/MiddlewareStackTest.php` 10 tes lolos. Pint lolos.

**Catatan / sisa:**
- File tes memakai `uses(TestCase::class)` sementara. Hapus baris itu setelah `tests/Pest.php` (S-8.1, Miftahul) dibuat, karena Pest.php memasang TestCase untuk folder Smoke.
- ⚠ **`database/factories/UserFactory.php` berisi penanda konflik merge** (`<<<<<<< HEAD`, sejak commit `3387c6a`). Semua pemakaian `User::factory()` error (ParseError). Perlu diperbaiki tim dengan memilih versi yang benar (terkait `account_type`, Q-B1). Tes middleware sengaja tidak memakai factory.
- `.env` lokal dan `.env.example` mendapat `MODUL1_FORCE_HTTPS`, `MODUL1_HSTS_*`, `CORS_ALLOWED_ORIGINS`.

## 4.5 Backlog Should

| FR | Fitur | Status | Terblokir oleh |
|---|---|---|---|
| M03-13 | Grouping — Anak penguji | ⛔ | Grouping S4, `ExaminerAssignmentService` S5, tabel `group_lecturers` |
| M03-06 | Grouping — beban bimbingan | ⛔ | Grouping + Titles S4 |
| M04-15 | WeeklyReports/Monitoring — tenggat & pengingat LA | ⛔ | WeeklyReports S5–S6 |
| M05-06 | Files — pratinjau PDF | ⛔ | Files S5 |
| M04-04 | Guidance — action item | ⛔ | Guidance S5 (MoM) |
| M03-08 | Titles — ganti judul | ⛔ | Titles S4 |
| M03-09 | Grouping — ganti pembimbing/anggota | ⛔ | Grouping S4 |
| M03-01 | Titles — topik dosen | ⛔ | Titles S4 |
| M01-08 | Configuration — salin konfigurasi | ⛔ | Configuration, Timeline, Grading, Registration |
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
