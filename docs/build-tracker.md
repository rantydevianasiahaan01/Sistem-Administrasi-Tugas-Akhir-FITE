# Build Tracker — Modul 1

Acuan: [build-plan.md](build-plan.md). Diperbarui: 3 Desember 2026.

Status: ✅ selesai · 🟡 berjalan · ⬜ belum · ⛔ terblokir

## Ringkasan

| Bagian | Status | Catatan |
|---|---|---|
| Tahap A (setup Fase 5–12) | 🟡 | Fase 5–6 ✅; Fase 9 S-9.2 ✅ (belum di-commit); sisanya belum |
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

## Tahap A — Fase 9 S-9.2 (porting layout) ✅

Branch `feat/m1-fase9-porting-layout` (belum di-commit/PR). Sumber: commit `2750b27` (`feat/layout-modul1`, termuat di `origin/feat/profil-modul1`), struktur lama `backend/` (M4).

| Bagian | Asal (`backend/…`) | Tujuan | Catatan |
|---|---|---|---|
| Paket UI | `livewire/flux` | `composer.json` (`^2.13.1`) | Belum ada di `main`; semua komponen memakai Flux |
| Token desain FITE M1 | `resources/css/app.css` | `resources/css/app.css` | + `@source` untuk `app/Modules/**/*.blade.php` dan stub Flux |
| Komponen UI | `views/components/ui/*` (6) | `resources/views/components/ui/*` | button, alert, badge-status, empty-state, page-header, table |
| Komponen navigasi | `views/components/modul1/*` (4) | `resources/views/components/modul1/*` | app-header, sidebar-nav, bottom-nav, logo; + `public/images/logo-del.svg` |
| Layout | `layouts/app.blade.php`, `layouts/app/sidebar.blade.php`, `partials/head.blade.php` | `resources/views/layouts/…`, `resources/views/partials/head.blade.php` | Dipakai `<x-layouts::app>` |
| Penentu peran + menu | `App\Modul1\Support\{CurrentRole,Menu}` | `App\Shared\Navigation\{CurrentRole,Menu}` | Dipakai lintas fitur (layout). Peran dari `users.account_type` (`AccountType::roleName()`), bukan email |
| Menu per peran | `config/modul1.php` (lama) | `config/modul1.php` (`roles`, `menu`, `demo_accounts`, `default_role`) | Nama route `modul1.*` → `m1.*` |
| Beranda per peran | `views/modul1/beranda/*`, `App\Modul1\Support\BerandaDemo` | `Features/Dashboard/Views/{index,beranda/*}`, `Features/Dashboard/Services/BerandaDemo.php` | Data contoh; diganti data asli di M00-14 |
| Katalog komponen | `views/modul1/komponen.blade.php` | `Features/Dashboard/Views/komponen.blade.php` | Route `GET /komponen` (`m1.komponen`), hanya `APP_ENV=local` |
| Route | `routes/modul1.php` + `routes/web.php` | `Features/Dashboard/routes/web.php` | `GET /dashboard` → `m1.dashboard` (middleware `auth`) |
| Seeder demo | `database/seeders/Modul1/DemoPeranSeeder.php` | sama | Diubah ke `username` + `account_type` (tanpa email, BR-15). Belum dipanggil `DatabaseSeeder`; digabung di S-10.6 |

**Verifikasi (3 Des 2026):** `route:list` memuat `m1.dashboard` dan `m1.komponen`; Beranda dirender untuk 4 peran (mahasiswa → kartu Kelompok, dosen/koordinator/BAAF → Ringkasan, identitas header benar); `npm run build` lolos; `pint --test` lolos untuk berkas baru; `tests/Smoke` 10 lolos.

**Catatan / sisa:**
- Header: menu **Profil Saya** dan **Logout** redup sampai fitur Auth menyediakan route `m1.profil` dan `m1.logout`.
- `/dashboard` butuh login; route `login` belum ada (Auth M00-01), jadi akses tanpa sesi belum bisa diuji lewat browser.
- Bagian profil/ganti kata sandi/login dari `feat/profil-modul1` (commit `439ca4a`) **tidak** termasuk S-9.2; diporting ke `Features/Auth` bersama M00-01/-10/-15.
- `@fonts` di `partials/head` lama dihapus (bukan direktif bawaan); font Inter dimuat lewat `app.css`.
- `npm install` dijalankan karena `node_modules` belum ada; `public/build` tidak di-commit.
- Tutup `origin/feat/layout-modul1` setelah PR ini masuk.
- `pint --test` untuk seluruh repo masih gagal di 29 berkas lama (M13), bukan dari S-9.2.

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
| 3 Des 2026 | Fase 9 S-9.2 selesai di `feat/m1-fase9-porting-layout`: layout, komponen UI, Beranda contoh, `DemoPeranSeeder` diporting ke struktur baru; `livewire/flux` dipasang. M4 ditutup (menunggu PR) |
