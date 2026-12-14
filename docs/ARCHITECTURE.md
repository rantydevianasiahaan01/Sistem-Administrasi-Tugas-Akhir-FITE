# Arsitektur

Ringkasan arsitektur repo untuk pengembang. Panduan kerja sehari-hari ada di [BACKEND.md](BACKEND.md) dan [FRONTEND.md](FRONTEND.md). Rancangan lengkap ada di [architect.md](architect.md); kontrak publik di [ref/Spesifikasi_Kontrak_Publik_Modul1_v1.0_30Nov.md](ref/Spesifikasi_Kontrak_Publik_Modul1_v1.0_30Nov.md); keputusan di [adr/](adr/).

## Bentuk sistem

Satu aplikasi **Laravel 13** (*modular monolith, features-first*) dengan **Livewire 4 + Flux** untuk halaman web dan **API `/api/v1`** (Sanctum) untuk klien lain. Satu database **PostgreSQL 17**; skema dikelola **Sequelize** di `schema/` (lihat [SCHEMA.md](SCHEMA.md)). Dua kelompok bekerja di repo yang sama:

| Bagian | Pemilik | Lokasi |
|---|---|---|
| Modul 1 (19 fitur) | Kelompok 4 | `app/Modules/Modul1/` |
| Modul 2 | Kelompok 5 | `app/Modules/Modul2/` |
| Kontrak publik Modul 1 (+ Fake, `SampleData`) | Kelompok 4 | `app/Contracts/Modul1/` |
| Kontrak masukan dari Modul 2 (`AssessmentStatusProvider`) | Kelompok 5 | `app/Contracts/Modul2/` |
| Kode bersama tanpa pengetahuan modul | Bersama | `app/Shared/` |
| Skema database | Bersama | `schema/` |

```
app/
├─ Contracts/
│  ├─ Modul1/<Domain>/      15 interface + DTO + enum + exception (publik, dikunci)
│  │  └─ Fakes/             Fake + SampleData (dipakai bila implementasi asli belum terikat)
│  └─ Modul2/Assessment/    AssessmentStatusProvider (disediakan Kelompok 5)
├─ Modules/
│  ├─ Modul1/
│  │  ├─ Contracts/<Domain>/  kontrak internal antarfitur Modul 1
│  │  ├─ Features/<Fitur>/    19 fitur
│  │  └─ Modul1ServiceProvider.php
│  └─ Modul2/
├─ Shared/                  provider platform, middleware, fallback, Spreadsheet, Support, Validation, Navigation
└─ Models/User.php          satu-satunya model bersama
```

## Penyedia layanan (`bootstrap/providers.php`)

Urutan disengaja: `AppServiceProvider` → `FortifyServiceProvider` → `SharedServiceProvider` (pemblokir migrasi, limiter) → `Modul1ServiceProvider` → `Modul2ServiceProvider` → `Modul1ContractFallbackProvider`. Fallback paling akhir: ia mengikat Fake hanya untuk kontrak yang belum diikat fitur (implementasi asli selalu menang), atau semua kontrak bila `MODUL1_CONTRACTS=fake`. `AssessmentStatusProvider` memakai `NullAssessmentStatusProvider` sampai Kelompok 5 mengikat implementasinya.

## Struktur fitur Modul 1

Setiap fitur ada di `app/Modules/Modul1/Features/<Fitur>/` (dibuat dengan `scripts/new-feature.ps1`):

| Folder / berkas | Isi |
|---|---|
| `bindings.php` | `bind` (kontrak → implementasi), `file_access` (resolver hak unduh, tag `modul1.file_access`), `policies`, `listeners`, `route_bindings`, `commands` |
| `Http/{Controllers,Requests,Resources}` | API `/api/v1` |
| `Livewire/` | Komponen halaman |
| `Models/`, `Services/`, `Data/`, `Policies/` | Domain fitur |
| `Views/` | Blade, namespace `modul1-<slug>` (mis. `modul1-master-data::periode.index`) |
| `routes/web.php` | Stack web + nama route `m1.` |
| `routes/api.php` | Prefix `api/v1`, middleware `auth:sanctum`, akun aktif, `abilities:modul1:*`, `throttle:api`, nama `api.v1.m1.` |
| `routes/api.guest.php` | Hanya `Auth` (login, token) |

Semua dimuat otomatis oleh `App\Modules\Modul1\Modul1ServiceProvider`.

### Lapisan fitur

Fitur di lapis lebih tinggi boleh memakai kontrak fitur lapis lebih rendah, tidak sebaliknya (R5). Antarfitur hanya lewat kontrak (internal `App\Modules\Modul1\Contracts` atau publik `App\Contracts\Modul1`), atau lewat event yang dimiliki kontrak internal (mis. `GradingConfigChanged`).

| Lapis | Fitur | Kontrak publik yang disediakan |
|---|---|---|
| L0 | Auth, MasterData, Files, Notifications | `PeriodReader`, `RoomReader`, `FileStorageService`, `FileAccessService`, `FileAccessResolver`, `NotificationService` |
| L1 | UserManagement, Announcements, Timeline, Grading | `AnnouncementService`, `TimelineWindowService` (Grading mengisi `ConfigurationReader`) |
| L2 | Configuration, Registration | `ConfigurationReader` |
| L3 | Grouping | `GroupAccessGate`, `ExaminerCandidateProvider`, `ExaminerAssignmentService` |
| L4 | Titles, Guidance, WeeklyReports, Documents | `DocumentReader` |
| L5 | Readiness, Monitoring, Workspace, Dashboard | `ReadinessService`, `ProgressReader` |

### Kepemilikan tabel

Satu tabel satu pemilik (R10; Keputusan Struktur Repo §3.3, `architect.md` §5.2). Hanya fitur pemilik yang punya model Eloquent untuk tabelnya; fitur lain membaca lewat kontrak. Dicocokkan dengan model di `Features/*/Models` pada 10 Desember 2026.

| Fitur | Tabel | Status |
|---|---|---|
| Auth | sessions, personal_access_tokens, tabel spatie (roles, permissions, model_has_roles, model_has_permissions, role_has_permissions) | Model bawaan Laravel/Sanctum/spatie |
| MasterData | study_programs, academic_periods, rooms | Model ada |
| Files | files | Model ada |
| Notifications | notifications | Model ada |
| UserManagement | users (model bersama `App\Models\User`, pengecualian R2), user_imports, coordinator_account_holders | Model ada |
| Announcements | announcements, announcement_attachments, announcement_study_program | Model ada |
| Timeline | timeline_activities | Model ada |
| Grading | assessment_components, component_assessor_shares, grade_scales, result_classifications | Model ada |
| Configuration | program_configurations, stages, stage_approval_steps, required_documents, form_templates | Model ada |
| Registration | eligibility_requirements, ta_registrations, registration_requirement_items | Model ada |
| Grouping | ta_groups, group_members, group_lecturers, group_change_requests, examiner_drafts | Model ada |
| Titles | title_proposals, title_change_requests, topics | Model ada |
| Guidance | guidance_schedules, minutes_of_meetings, mom_attendances, action_items, guidance_forms, google_calendar_tokens | Model ada kecuali google_calendar_tokens (sinkronisasi Google Calendar M04-11, Should, belum dibangun) |
| WeeklyReports | weekly_activity_reports, la_feedbacks | Model ada |
| Documents | document_submissions, document_reviews, similarity_checks | Model ada |
| Readiness, Monitoring, Workspace, Dashboard | — (komposisi) | — |
| `App\Shared` | cache, cache_locks, jobs, job_batches, failed_jobs | Infrastruktur |

Tabel Modul 2 dimiliki fitur Kelompok 5 (lihat [ERD-modul2.md](ERD-modul2.md)); Modul 2 membaca data Modul 1 hanya lewat kontrak publik dan menulis `group_lecturers` hanya lewat `ExaminerAssignmentService`.

## Aturan R1–R13

| # | Aturan | Dijaga oleh |
|---|---|---|
| R1 | Kode di `Features/A` tidak memakai namespace `Features/B` | `tests/Arch/ModuleBoundariesTest.php` |
| R2 | Model Eloquent privat pada fitur pemiliknya; relasi lintas fitur memakai id + Reader yang mengembalikan DTO. Pengecualian: `App\Models\User` | Tes Arch + review |
| R3 | Kontrak mengembalikan DTO `final readonly`, tanpa Eloquent dan tanpa `Collection` | `tests/Arch/ContractRulesTest.php` + review |
| R4 | Kontrak publik vs internal dipisah; Modul 2 tidak memakai kontrak internal maupun fitur Modul 1 | `tests/Arch/ModuleBoundariesTest.php` |
| R5 | Graf dependensi asiklik; fitur komposisi tidak dipakai fitur lain | Review |
| R6 | Transaksi dipegang orkestrator; notifikasi dikirim setelah commit | Review + tes kegagalan |
| R7 | Controller API dan komponen Livewire memanggil Service yang sama | Review |
| R8 | Policy memeriksa keanggotaan kelompok lewat `GroupAccessGate` | Review |
| R9 | Hak unduh file lewat `FileAccessResolver` fitur pemilik (tag `modul1.file_access`) | Review |
| R10 | Satu tabel satu pemilik | Review |
| R11 | `App\Shared` tidak memakai `App\Modules` | `tests/Arch/ModuleBoundariesTest.php` |
| R12 | Tiap fitur punya `bindings.php` sendiri | `tests/Arch/ModuleBoundariesTest.php` |
| R13 | Folder fitur PascalCase Inggris; route `m1.*` / `api.v1.m1.*`; URL web bahasa Indonesia; view `modul1-<slug>::` | Review |

## Kontrak publik

- 15 interface Modul 1 + `AssessmentStatusProvider` (Modul 2), versi **1.0.0**. Riwayat di [`CHANGELOG-kontrak.md`](../CHANGELOG-kontrak.md).
- Permukaan publik (metode, parameter, tipe, properti, case enum) dikunci di `tests/Contracts/surface.lock.json`. Perubahan apa pun membuat `tests/Contracts` gagal sampai kunci diperbarui di PR yang sama.
- Golongan perubahan (Spesifikasi Kontrak §6.2): **tambahan** → label `contract:additive`, versi minor; **merusak** → label `ack:k5` + persetujuan Kelompok 5, versi major; **perilaku** → catat di CHANGELOG.
- Fake dan implementasi asli diuji dengan berkas tes yang sama (`tests/Contracts/*ParityTest.php`, pola `->with(['fake', 'real'])`).

## Tes

| Folder | Isi | Basis |
|---|---|---|
| `tests/Arch` | Batas modul, aturan kontrak | Pest `arch()`, tanpa aplikasi |
| `tests/Contracts` | Kunci permukaan kontrak, kesetaraan Fake vs asli | Aplikasi; tes kesetaraan memakai database + transaksi |
| `tests/Smoke` | Platform (`/up`, migrasi diblokir), middleware, skenario Fake | Aplikasi, tanpa database |
| `tests/Features` | Tes fitur Modul 1 dan Modul 2 | PostgreSQL `ta_paperless_test`, transaksi per tes |

`tests/Pest.php` memasang `Tests\TestCase` untuk `Contracts`, `Smoke`, dan `Features/Modul1`, serta `DatabaseTransactions` untuk `Features/Modul1`; berkas tes di folder itu tidak memanggil `uses()` sendiri. Tes `Contracts` yang memakai database menambah `uses(DatabaseTransactions::class)` di berkasnya. `Features/Modul2` (Kelompok 5) masih memasang `uses()` per berkas sampai Kelompok 5 memindahkannya ke `Pest.php`.

Pemblokir migrasi (`App\Shared\Providers\SharedServiceProvider`) mengganti `migrate*`, `db:wipe`, dan `schema:dump` dengan `App\Shared\Console\BlockedSchemaCommand`, sehingga juga berlaku di tes (Laravel tidak memicu `CommandStarting` selama tes unit). Jangan memakai `RefreshDatabase`.

## Komponen Livewire 4

Livewire 4 punya namespace komponen (`Livewire::addNamespace`), dan `Modul1ServiceProvider` mendaftarkan satu namespace per fitur:

| Namespace | Kelas | View kelas |
|---|---|---|
| `modul1-<slug>` | `App\Modules\Modul1\Features\<Fitur>\Livewire\*` | `Features/<Fitur>/Views/livewire/*` |

Contoh untuk fitur `MasterData`:

```php
// app/Modules/Modul1/Features/MasterData/Livewire/PeriodIndex.php
namespace App\Modules\Modul1\Features\MasterData\Livewire;

use Livewire\Component;

final class PeriodIndex extends Component
{
    public function render()
    {
        return view('modul1-master-data::livewire.period-index');
    }
}
```

Dipakai di Blade: `<livewire:modul1-master-data::period-index />`.
Dipakai di route: `Route::livewire('/periode', 'modul1-master-data::period-index')->name('periode.index');`
(atau `Route::get('/periode', PeriodIndex::class)` dengan kelasnya langsung).

Aturan:

- Selalu sebut namespace fitur; jangan taruh komponen Modul 1 di `app/Livewire` bawaan.
- `render()` mengembalikan view dengan namespace `modul1-<slug>::` secara eksplisit.
- Komponen tidak memanggil Model fitur lain; ambil data lewat Service fitur sendiri atau kontrak.
