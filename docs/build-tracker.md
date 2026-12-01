# Build Tracker — Modul 1

Acuan: [build-plan.md](build-plan.md). Diperbarui: 1 Desember 2026.

Status: ✅ selesai · 🟡 berjalan · ⬜ belum · ⛔ terblokir

## Ringkasan

| Bagian | Status | Catatan |
|---|---|---|
| Tahap A (setup Fase 5–12) | 🟡 | Fase 5 ✅; Fase 6 🟡 (S-6.1–S-6.3 selesai); Fase 7–12 belum |
| 4.2 Sprint 4 | ⬜ | — |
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

## Tahap A — Fase 6 (kerangka 19 fitur) 🟡

| ID | Tugas | Status |
|---|---|---|
| S-6.1 | Folder dasar | ✅ |
| S-6.2 | `scripts/new-feature.ps1` | ✅ |
| S-6.3 | Buat 19 fitur | ✅ |
| S-6.4 | `Modul1ServiceProvider` | ⬜ |
| S-6.5 | Bersihkan `routes/api.php` dan `routes/web.php` | ⬜ |
| S-6.6 | Cek pola komponen Livewire 4 | ⬜ |

**S-6.1:** dibuat `app/Modules/Modul1/{Features,Contracts}`, `app/Modules/Modul2/Features`, `tests/{Arch,Contracts,Smoke,Features}`, `scripts/`, `docs/adr/`, `.github/workflows/`. Setiap folder berisi `.gitkeep` agar terlacak Git. `.gitkeep` di `scripts/`, `docs/adr/`, dan `.github/workflows/` boleh dihapus setelah folder itu berisi berkas asli. Gerbang 6 belum bisa dicek sampai S-6.3 dan S-6.4 selesai.

**S-6.2:** `scripts/new-feature.ps1 -Module <Modul1|Modul2> -Name <PascalCase>` membuat `Http/{Controllers,Requests,Resources}`, `Livewire`, `Models`, `Policies`, `Services`, `Data`, `Views`, `routes` (masing-masing dengan `.gitkeep`), `bindings.php` (`bind`, `file_access` kosong), dan `tests/Features/<Modul>/<Fitur>`. Menolak nama fitur yang sudah ada. Berkas disimpan CRLF (`.gitattributes`: `*.ps1 eol=crlf`).

**S-6.3 (diverifikasi 1 Des 2026, branch `chore/fase6-features`):** 19 fitur dibuat urut lapis — L0 Auth, MasterData, Files, Notifications · L1 UserManagement, Announcements, Timeline, Grading · L2 Configuration, Registration · L3 Grouping · L4 Titles, Guidance, Documents, WeeklyReports · L5 Readiness, Monitoring, Workspace, Dashboard. Cek: 19 folder fitur, 19 `bindings.php` (`php -l` lolos), 19 folder tes. Belum dimuat aplikasi sampai `Modul1ServiceProvider` (S-6.4) dibuat.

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
| 1 Des 2026 | S-6.1 selesai (folder dasar Fase 6) |
| 1 Des 2026 | S-6.2 dan S-6.3 selesai di branch `chore/fase6-features` (skrip pembuat fitur + 19 fitur Modul 1) |
