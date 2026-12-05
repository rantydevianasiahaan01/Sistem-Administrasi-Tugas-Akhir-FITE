# Build Plan — Sistem Administrasi TA Paperless FITE (Modul 2)

| Kolom | Isi |
|---|---|
| Versi | 1.1 (5 Desember 2026) |
| Status | **Aktif**, diselaraskan dengan PRD & ERD Modul 2 v2.1 (5 Desember 2026); SRS v3.0 belum memuat perubahan v2.1 |
| Untuk | Kelompok 5 (pemilik Modul 2: M06–M12) |
| Dasar | `NEW-PEMBAGIAN_MODUL_TA_MODUL_2.pdf` (42 fitur, sebelum F09.5 dihapus), `PRD_Modul_2_M06-M12_v2.md`, `ERD-modul2.md` & `ERD-modul2.dbml` (28 tabel + 4 view), `SRS_Modul2_Kelompok_5_v3.pdf`, `Product_Backlog_Modul_2_Kelompok_5_Baru.csv` (PB-B01–PB-B67), `Use_Case_Diagram/Scenario`, `User_Story`, `Activity_Diagram`, `Class_Diagram` v2.0 (4 Des 2026), kondisi repo `main`, `Rancangan_Route_API_Modul1_Modul2_v3.md`, `Panduan_Inisialisasi_Repo_v4_30Nov.md`, `build-plan.md` & `build-tracker.md` (Kelompok 4), `project-overview-kel5.md` |
| Tujuan | (1) Mencatat posisi Modul 2 hari ini, (2) menandai bagian yang **sudah bisa dikerjakan** sekarang, (3) menyusun urutan pembangunan **41 fitur Modul 2 (144 SP)** per sprint mengikuti serah-terima Modul 1 |

Catatan: Tanggal kalender sprint masih menunggu ketetapan PM (Q-05), sehingga sprint ditulis sebagai urutan (S4–S7). Perubahan besar dari v0.3 (50 fitur / 194 SP) ke v1.0 (42 fitur / 147 SP) dirangkum di §1.1.

Progres pengerjaan dicatat di [build-tracker-kel5.md](build-tracker-kel5.md).

## Legenda penanda

| Penanda | Arti |
|---|---|
| 🟢 **BISA SEKARANG** | Logika murni tidak bergantung pada implementasi nyata Modul 1. Boleh langsung dikerjakan |
| 🟡 **SEBAGIAN** | Kontrak & Fake Modul 1 sudah tersedia sehingga logika/service/tes bisa dikerjakan sekarang; penyimpanan/integrasi nyata menunggu migrasi `schema/` K4 atau implementasi Modul 1 |
| ⛔ **TERBLOKIR** | Menunggu data nyata lintas periode atau fitur Modul 1 tertentu (disebut di kolom "Menunggu") |
| ✅ | Selesai dan terverifikasi |
| ⬜ | Belum dikerjakan |

---

## 1. Ringkasan

- **Cakupan Modul 2 (v2.1):** **41 fitur** (**35 Must = 124 SP**, **6 Should = 20 SP**, total **144 SP**), 7 sub-modul (`M06`–`M12`), UC-01–UC-42 tanpa UC-25, PB-B18–PB-B67 tanpa PB-B63.
- **Progres kode saat ini:** `Modul2ServiceProvider` aktif di `main`; **7 fitur** sudah memiliki logika murni + tes Pest lolos (`F06.5` [dulu F06.6], `F08.5`, `F08.6`, `F08.9` [dulu F08.8], `F09.3`, `F10.2`, `F10.3` — total 118 tes, 393 assertion). Tiga di antaranya (`F06.5`, `F08.6`, `F08.9`) perlu penyesuaian minor mengikuti penyederhanaan v2.0.
- **Dari 41 fitur:** 🟢 15 bisa langsung dikerjakan logikanya, 🟡 24 sebagian (kontrak & Fake sudah tersedia di `main`), ⛔ 2 terblokir (rincian di bagian 5.8).
- **Blocker utama saat ini:** migrasi penyesuaian ERD v2.1 (26 tabel v2.0 sudah di `main`, PR #55–#60), 4 view M12, dan implementasi nyata layanan Modul 1 (Sprint 4–6 K4).
- **Strategi:** buat migrasi penyesuaian v2.1, lalu teruskan logika, service, dan halaman Modul 2 di atas skema tersebut memakai Fake Modul 1; sambungkan integrasi nyata saat tersedia.
- **Jalur kritis Modul 2:** migrasi penyesuaian v2.1 → Model + Route + Policy memakai Fake → *(menunggu Sprint 4–6 Modul 1)* → integrasi nyata → uji siklus penuh (T-7.5).

### 1.1 Ringkasan perubahan cakupan

**v1.1 (5 Des 2026), mengikuti desain Figma:** F09.5 dihapus; daftar hadir (F08.2) menjadi unggahan dari templat; berita acara (F08.6) diunggah, bernomor manual, dan dikonfirmasi Pembimbing 2 serta penguji; templat feedback untuk Seminar Proposal dan Seminar Hasil (F08.3); tanggapan revisi per lembar masukan (F09.2); tenggat revisi ditetapkan Ketua Sidang (F09.4). Rincian di PRD §12.

**v0.3 → v1.0 (4 Des 2026):**

- **Dihapus (10 fitur dari baseline 50 fitur):**
  1. `F06.4` (lama) Verifikasi berkas oleh BAAF → alur approval M06 kini tetap: Gate F05.9 → Pembimbing → Koordinator.
  2. `F07.1` (lama) Penetapan dewan penguji oleh Koordinator → pindah ke Modul 1.
  3. `F07.3` (lama) Deteksi bentrok jadwal.
  4. `F07.5` (lama) Generate SK Penguji.
  5. `F07.6` (lama) Ketersediaan dosen & saran jadwal.
  6. `F07.8` (lama) Rekap beban penguji → pindah ke Modul 1.
  7. `F00.9` (`Signatures`) Tanda tangan digital & verifikasi QR → folder `Signatures` dihapus; dokumen bernomor memakai F00.8 (Berita Acara, STMS, SKL).
  8. `F11.3` (lama) Verifikasi artefak oleh BAAF → persetujuan Pembimbing langsung memicu notifikasi ke BAAF.
  9. `F11.6` (lama) Arsip digital & penyerahan ke Perpustakaan/BAA.
  10. `F12.7` Kalender TA terpadu.
- **Ditambahkan (2 fitur baru):**
  1. `F07.1` (UC-07, PB-B31, Must, 3 SP): Penyusunan jadwal (hari dan jam) oleh Koordinator.
  2. `F08.8` (UC-18, PB-B39, Must, 3 SP): Penilaian proses pengujian dengan rubrik dari konfigurasi (PGJ).
- **Penyederhanaan aturan bisnis utama:**
  - `F06.2`: gate otomatis hanya dari API F05.9 (dokumen lengkap, similarity lolos, bimbingan cukup), tanpa pemeriksaan jendela timeline.
  - `F08.6`: keputusan hasil disederhanakan menjadi 3 kategori (`Lulus Tanpa Perbaikan`, `Lulus Dengan Perbaikan`, `Tidak Lulus Dengan Seminar Ulang`), ditetapkan Ketua Sidang tanpa saran otomatis (v1.1: ditambah konfirmasi dosen).
  - `F08.9` (dulu `F08.8`): kunci nilai setelah dikirim & buka kunci oleh Koordinator dengan alasan **tanpa hash SHA-256** (tetap wajib tidak dipotong untuk demo keamanan PB-B59).
  - `F09.2`: unggah dokumen revisi disertai catatan dan tanggapan (bukan tanggapan per poin; v1.1: tanggapan per lembar masukan).
  - `F10.2`: rekap nilai akhir kini mencakup komponen proses pengujian (`examination`, F08.8).
  - `F10.5`: ekspor nilai Excel hanya untuk Koordinator (BAAF ditolak 403).

---

## 2. Kondisi saat ini

### 2.1 Aset yang sudah ada di repo (`main`)

| Aset | Status | Catatan |
|---|---|---|
| `app/Modules/Modul2/Features/` | ✅ | 7 folder aktif (folder `Signatures` perlu dihapus karena F00.9 dibuang di v2.0) |
| `Modul2ServiceProvider` & `bootstrap/providers.php` | ✅ | Aktif sebelum `Modul1ContractFallbackProvider` (K5-A3, K5-A4) |
| `scripts/new-feature.ps1` | ✅ | Sudah di `main`; butuh PowerShell 7+ karena `-Encoding utf8NoBOM` |
| `tests/Features/Modul2/` | ✅ | 118 tes, 393 assertion lolos (`Submissions`, `Assessment`, `Revisions`, `FinalGrades`) |
| Kontrak publik Modul 1 (`App\Contracts\Modul1`) | ✅ | 62 berkas, 12 grup + 14 Fake + `SampleData` (`TAIF-1`…`TAIF-4`) |
| `App\Contracts\Modul2\Assessment\AssessmentStatusProvider` | ✅ | Sudah mengembalikan `list<StageAssessmentStatus>`; fallback `NullAssessmentStatusProvider` aktif |
| Fase 10 K4: 8 migrasi Modul 1 + seeder + `lang/id/validation.php` | ✅ | Data uji tersedia; pemblokir `migrate*` aktif (migrasi lewat `schema/` K4) |
| Auth Modul 1 (Sanctum, profil, middleware akun aktif & ganti sandi) | ✅ | Dasar autentikasi untuk route Modul 2 |

### 2.2 Yang belum tersedia dari Modul 1

| Kebutuhan | Status di repo | Rencana Kelompok 4 |
|---|---|---|
| Migrasi tabel Modul 2 (28 tabel + 4 view dari ERD v2.1) | 🟡 | 26 tabel v2.0 sudah di `main`; migrasi penyesuaian v2.1 dan 4 view belum dibuat |
| Tes Arch, kunci permukaan kontrak, tag `contracts-v1.0.0`, CI workflow | ⬜ | Sebelum/awal Sprint 4 |
| Implementasi nyata Configuration (tahap, timeline), Grouping + pembimbing | ⬜ | Sprint 4 (sementara pakai Fake) |
| Implementasi nyata Files, Notifications, Announcements, dokumen wajib, bobot/rubrik, F00.8 PDF bernomor, seed skala nilai | ⬜ | Sprint 5 (sementara pakai Fake) |
| Implementasi nyata `ReadinessService` (F05.9), `ProgressReader` | ⬜ | Sprint 6 (sementara pakai Fake) |

### 2.3 Dokumen spesifikasi Modul 2 (milik K5)

| Dokumen | Status | Catatan |
|---|---|---|
| Pembagian Modul TA — Modul 2 (baru, 42 fitur) | ✅ | 4 Des 2026 |
| PRD Modul 2 v2.1 & Product Backlog (PB-B01–PB-B67) | ✅ | PRD 5 Des 2026; backlog belum mencatat penghapusan PB-B63 |
| SRS Modul 2 v3.0 | ✅ | 4 Des 2026 |
| ERD Modul 2 v2.1 (`ERD-modul2.md` & `ERD-modul2.dbml`) | ✅ | 28 tabel + 4 view, 80 FK, merujuk 11 tabel Modul 1 |
| Use Case Diagram & Scenario, User Story, Activity & Class Diagram v2.0 | ✅ | 4 Des 2026 |

---

## 3. Struktur fitur Modul 2 (7 folder)

| Fitur (folder) | Modul | Cakupan ID (v2.0) | Jumlah (M / S) | SP | Route API v3 |
|---|---|---|---|---|---|
| `Submissions` | M06 | F06.1–F06.6 | 6 (6 M, 0 S) | 22 | bagian 10 |
| `Scheduling` | M07 | F07.1–F07.4 | 4 (3 M, 1 S) | 12 | bagian 11 |
| `Assessment` | M08 | F08.1–F08.10 | 10 (9 M, 1 S) | 35 | bagian 12 |
| `Revisions` | M09 | F09.1–F09.4 | 4 (4 M, 0 S) | 16 | bagian 13 |
| `FinalGrades` | M10 | F10.1–F10.6 | 6 (5 M, 1 S) | 19 | bagian 14 |
| `Graduation` | M11 | F11.1–F11.5 | 5 (4 M, 1 S) | 14 | bagian 15 |
| `Progress` | M12 | F12.1–F12.6 | 6 (4 M, 2 S) | 26 | bagian 16 |
| **Total** | **M06–M12** | **41 fitur** | **41 (35 M, 6 S)** | **144** | |

Folder `Signatures` (dulu untuk F00.9) **dihapus** dari cakupan v2.0. Pola folder, perintah, dan batas modul tetap sama dengan Modul 1: `app/Modules/Modul2/Features/<Fitur>/…`, memakai **hanya** `App\Contracts\Modul1`, dan tidak memakai `App\Modules\Modul1` (dipaksa tes Arch).

---

## 4. Tahap A — Setup Modul 2

| ID | Tugas | Penanda | Status | Catatan |
|---|---|---|---|---|
| K5-A1 | Baca Panduan v4 bagian 5–8 dan Route API v3 bagian 17; konfirmasi aturan batas modul | 🟢 | ⬜ | — |
| K5-A2 | Buat kerangka folder fitur Modul 2 + folder tes | 🟢 | ✅ | Selesai 1 Des 2026; bersihkan folder `Signatures` karena F00.9 dihapus |
| K5-A3 | Buat `App\Modules\Modul2\Modul2ServiceProvider` | 🟢 | ✅ | Selesai 3 Des 2026 (PR #32, masuk `main`) |
| K5-A4 | Aktifkan `Modul2ServiceProvider` di `bootstrap/providers.php` | 🟢 | ✅ | Selesai 3 Des 2026 (PR #32, masuk `main`) |
| K5-A5 | Konfigurasi `Pest` untuk namespace Modul 2 | 🟢 | ⬜ | Menunggu `tests/Pest.php` dari K4 |
| K5-A6 | Verifikasi `AssessmentStatusProvider` & DTO `StageAssessmentStatus` terhadap Spesifikasi Kontrak §3.13 | 🟡 | ⬜ | Interface sudah diperbarui K4; perlu verifikasi K5 |
| K5-A7 | Daftarkan `AssessmentStatusProvider` asli menggantikan Null fallback | ⛔ | ⬜ | Menunggu data nyata (Sprint 6) |
| K5-A8 | Daftarkan `FileAccessResolver` Modul 2 di `bindings.php` (tag `modul1.file_access`) untuk file feedback, revisi, artefak, berita acara, STMS/SKL | ⛔ | ⬜ | Menunggu `FileAccessResolver` (Files, Sprint 5) |
| K5-A9 | Serahkan `ERD-modul2.dbml` v2.1 (28 tabel + 4 view) ke K4 untuk migrasi di proyek `schema/` | 🟢 | 🟡 | Migrasi 26 tabel v2.0 sudah di `main` (disetujui K4); menyusul migrasi penyesuaian v2.1 dan 4 view |
| K5-A10 | Konfirmasi ke K4: Modul 2 **tidak** memakai spatie *teams* (label `ack:k5`) | 🟢 | ⬜ | Diminta K4 sebelum Sprint 4 |
| K5-A11 | Tambah `CODEOWNERS` untuk `/app/Modules/Modul2/` dan `/app/Contracts/Modul2/` ke tim K5; pakai label `ack:k5` | ⛔ | ⬜ | Menunggu Q-13 dan S-12 K4 |

**Gerbang A:** 7 folder fitur aktif, `Modul2ServiceProvider` aktif, `php artisan route:list` tanpa error, `pint --test` lolos.

---

## 5. Pembangunan fitur Modul 2 (41 fitur)

Kolom "Mulai" menandai kesiapan **hari ini** (kontrak & Fake Modul 1 sudah tersedia di `main`). Tingkat: **M** = Must, **S** = Should. Sprint mengacu PRD v2.1 §9 (`S4`–`S6` untuk Must, `Should` setelah Must selesai).

### 5.1 `Submissions` — M06 Pengajuan & persetujuan seminar/sidang (6 M, 0 S, 22 SP)

| ID | UC / PB | Fitur | Tkt | SP | Sprint | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|---|---|---|
| F06.1 | UC-01 / PB-B18 | Pengajuan seminar/sidang sesuai tahap aktif (MHS) | M | 5 | S4 | 🟡 | State machine (`draft → pending_supervisor → pending_coordinator → approved`), Form Request, service dengan Fake | Migrasi `assessment_submissions` (`schema/` K4) |
| F06.2 | UC-02 / PB-B19 | Gate otomatis dari API F05.9 (dokumen lengkap, similarity lolos, bimbingan cukup; tanpa jendela timeline) | M | 5 | S4 | 🟡 | Integrasi `ReadinessService` Fake, respons `eligible` + `reasons[]` | Implementasi nyata F05.9 (K4 S6) |
| F06.3 | UC-03 / PB-B20 | Persetujuan Layak/Siap Maju oleh pembimbing (PBB) | M | 3 | S4 | 🟡 | Form Request, validasi persetujuan, service dengan Fake | Migrasi `submission_approvals`, data nyata `ReadinessService` |
| F06.4 | UC-04 / PB-B21 | Approval Koordinator (KOOR; dulu F06.5, tanpa langkah BAAF) | M | 3 | S4 | 🟡 | Transisi `pending_coordinator → approved`, validasi prodi | Migrasi tabel, Policy `GroupAccessGate` nyata |
| F06.5 | UC-05 / PB-B22 | Penolakan dengan catatan dan pengajuan ulang (PBB, KOOR; dulu F06.6) | M | 3 | S4 | 🟢 | **Logika + 17 tes ada** (`SubmissionWorkflow`); perlu penyesuaian hapus langkah BAAF | Migrasi tabel, integrasi gate ulang F06.2 |
| F06.6 | UC-06 / PB-B23 | Pelacakan status pengajuan (MHS, PBB, KOOR; dulu F06.7) | M | 3 | S4 | 🟡 | Query riwayat & filter `awaiting=me`, `status`, `stage_id` | Migrasi tabel & data kelompok nyata |

### 5.2 `Scheduling` — M07 Penjadwalan seminar/sidang (3 M, 1 S, 12 SP)

| ID | UC / PB | Fitur | Tkt | SP | Sprint | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|---|---|---|
| F07.1 | UC-07 / PB-B31 | Penyusunan jadwal (hari dan jam) oleh Koordinator (KOOR — **BARU**) | M | 3 | S5 *(CR→S4)* | 🟢 | Service, Form Request validasi tanggal/jam/pengajuan disetujui | Migrasi `assessment_schedules` (`schema/` K4) |
| F07.2 | UC-08 / PB-B24 | Penetapan ruangan dan tautan daring (BAAF) | M | 3 | S4 | 🟡 | Validasi mode luring/daring, integrasi `RoomReader` Fake | Migrasi `assessment_schedules`, data nyata `rooms` |
| F07.3 | UC-09 / PB-B25 | Publikasi ruangan, tautan zoom, dan undangan jadwal (BAAF; dulu F07.4) | M | 3 | S4 | 🟡 | Transisi `publish` + pemanggilan `NotificationService` Fake | Implementasi nyata `NotificationService` (K4 S5) |
| F07.4 | UC-10 / PB-B61 | Penjadwalan ulang dengan alasan dan riwayat (BAAF; dulu F07.7) | S | 3 | Should | 🟢 | Logika riwayat `schedule_reschedules`, `reason` wajib (422) | F07.1–F07.2, migrasi tabel |

### 5.3 `Assessment` — M08 Pelaksanaan sidang & penilaian (9 M, 1 S, 35 SP)

| ID | UC / PB | Fitur | Tkt | SP | Sprint | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|---|---|---|
| F08.1 | UC-11 / PB-B32 | Akses berkas sidang (PBB, PGJ) | M | 2 | S5 | 🟡 | Service & Policy memakai `FileAccessService` & `DocumentReader` Fake | Implementasi nyata Files (K4 S5) |
| F08.2 | UC-12 / PB-B33 | Daftar hadir: unduh templat, unggah pindaian oleh Pembimbing 1 / Ketua Sidang (PBB) | M | 3 | S5 | 🟢 | Service unggah berversi, Form Request berkas (PDF/JPG/PNG, 10 MB) | Migrasi `attendance_sheets`, berkas templat |
| F08.3 | UC-13 / PB-B34 | Lembar masukan per kelompok + unggah file feedback; templat untuk Sempro & Semhas (PGJ, PBB) | M | 3 | S5 | 🟢 | Service `feedback_sheets` berversi + validasi file (PDF/DOCX, 10 MB) | Migrasi penyesuaian, berkas templat, `FileStorageService` nyata |
| F08.4 | UC-14 / PB-B35 | Form penilaian berbasis rubrik (PGJ, PBB) | M | 5 | S5 | 🟡 | Validasi skor 0–100, draf → kirim, baca rubrik via `ConfigurationReader` Fake | Migrasi `score_sheets`/`score_items`, rubrik nyata |
| F08.5 | UC-15 / PB-B36 | Hitung nilai otomatis (Sistem) | M | 5 | S5 | 🟢 | **Logika + 18 tes selesai** (`ScoreCalculatorService`) | Migrasi tabel & integrasi `score_sheets` |
| F08.6 | UC-16 / PB-B37 | Berita acara diunggah Ketua Sidang & dikonfirmasi dosen; 3 kategori keputusan | M | 5 | S5 | 🟢 | `AssessmentMinutesService` ada; perlu dikerjakan ulang: unggah, nomor manual, konfirmasi, efek setelah lengkap | Migrasi `minutes_submissions`/`minutes_confirmations`, berkas templat |
| F08.7 | UC-17 / PB-B38 | Penilaian proses pembimbingan (PBB) | M | 3 | S5 | 🟡 | Service & Form Request rubrik bimbingan via `ConfigurationReader` Fake | Migrasi `guidance_scores`, rubrik nyata |
| F08.8 | UC-18 / PB-B39 | Penilaian proses pengujian dengan rubrik dari konfigurasi (PGJ — **BARU**) | M | 3 | S5 | 🟢 | Service & Form Request rubrik pengujian via `ConfigurationReader` Fake | Migrasi `examination_scores`, rubrik nyata |
| F08.9 | UC-19 / PB-B42 | Kunci nilai setelah dikirim & buka kunci oleh Koordinator dengan alasan (dulu F08.8; tanpa hash; **tidak boleh dipotong** untuk PB-B59) | M | 3 | S6 | 🟢 | **Logika + 19 tes ada** (`ScoreLockService`); perlu penyesuaian hapus hash & selaraskan ke status `locked` + `score_unlocks` | Migrasi `score_sheets`/`score_unlocks`, Policy Koordinator |
| F08.10 | UC-20 / PB-B62 | Dukungan sidang daring: tautan rapat & rekaman (BAAF; dulu F08.9) | S | 3 | Should | 🟢 | Service & Form Request tautan rapat/rekaman | Migrasi `online_session_records` |

### 5.4 `Revisions` — M09 Revisi pasca sidang (4 M, 0 S, 16 SP)

| ID | UC / PB | Fitur | Tkt | SP | Sprint | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|---|---|---|
| F09.1 | UC-21 / PB-B40 | Daftar revisi wajib otomatis dari file feedback (Sistem) | M | 3 | S5 | 🟡 | Pembentukan `revisions` dari hasil F08.6 yang sudah dikonfirmasi (`passed_with_revision`) & file feedback F08.3 | Migrasi `revisions`, `TimelineWindowService` nyata |
| F09.2 | UC-22 / PB-B41 | Unggah dokumen revisi disertai tanggapan per lembar masukan (MHS) | M | 3 | S5 | 🟡 | Service & Form Request dokumen PDF + tanggapan per lembar memakai `FileStorageService` Fake | Migrasi `revision_responses`, Files nyata (K4 S5) |
| F09.3 | UC-23 / PB-B43 | Approval revisi oleh penguji dan pembimbing (PGJ, PBB) | M | 5 | S6 | 🟢 | **Logika + 13 tes selesai** (`RevisionApprovalService`), sudah selaras dengan ERD | Migrasi `revisions`/`revision_approvals` |
| F09.4 | UC-24 / PB-B44 | Tenggat ditetapkan Ketua Sidang, pengingat, dan eskalasi (Sistem, PBB) | M | 5 | S6 | 🟡 | Penetapan tenggat beriwayat, cek keterlambatan, pengingat, eskalasi memakai `NotificationService` Fake | Migrasi penyesuaian `revisions`, Notifications nyata (K4 S5–S6) |

### 5.5 `FinalGrades` — M10 Nilai akhir (5 M, 1 S, 19 SP)

| ID | UC / PB | Fitur | Tkt | SP | Sprint | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|---|---|---|
| F10.1 | UC-26 / PB-B45 | Input nilai administrasi oleh Koordinator (KOOR) | M | 3 | S6 | 🟡 | Service & Form Request rubrik administrasi via `ConfigurationReader` Fake | Migrasi `administration_scores`, rubrik nyata |
| F10.2 | UC-27 / PB-B46 | Rekap nilai akhir TA-I dan TA-II sesuai bobot prodi (termasuk komponen `examination` F08.8) | M | 5 | S6 | 🟢 | **Logika + 13 tes selesai** (`FinalGradeCalculator` sudah fleksibel untuk komponen dari konfigurasi) | Migrasi `final_grades`, bobot nyata |
| F10.3 | UC-28 / PB-B47 | Konversi angka ke huruf sesuai skala prodi | M | 2 | S6 | 🟢 | **Logika + 23 tes selesai** (`GradeConverterService`) | Migrasi `final_grades`, seed skala nilai (K4 S5) |
| F10.4 | UC-29 / PB-B48 | Finalisasi dan publikasi nilai (KOOR; tanpa hash/tanda tangan) | M | 3 | S6 | 🟡 | Transisi `finalize` (409 bila komponen belum lengkap) → `publish` + notifikasi Fake | Migrasi `final_grades`, data kelompok nyata |
| F10.5 | UC-30 / PB-B49 | Ekspor nilai ke Excel (hanya KOOR; BAAF ditolak 403) | M | 3 | S6 | 🟡 | Format ekspor Excel & Policy khusus Koordinator | Migrasi `final_grades`, `PeriodReader` nyata |
| F10.6 | UC-31 / PB-B64 | Pengajuan sanggahan nilai (MHS, KOOR) | S | 3 | Should | 🟢 | Service pengajuan (`reason` wajib) & keputusan (`note` wajib) | Migrasi `grade_appeals` |

### 5.6 `Graduation` — M11 Artefak akhir & kelulusan (4 M, 1 S, 14 SP)

| ID | UC / PB | Fitur | Tkt | SP | Sprint | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|---|---|---|
| F11.1 | UC-32 / PB-B50 | Checklist artefak akhir (MHS) | M | 3 | S6 | 🟡 | Service & validasi checklist memakai `ConfigurationReader` & `FileStorageService` Fake | Migrasi `final_artifacts`, Files nyata |
| F11.2 | UC-33 / PB-B51 | Persetujuan artefak oleh pembimbing (PBB; langsung notifikasi BAAF, tanpa verifikasi BAAF) | M | 2 | S6 | 🟢 | Transisi `approve`/`request_revision` (`note` wajib) + notifikasi BAAF Fake | Migrasi `final_artifacts`, Policy pembimbing |
| F11.3 | UC-34 / PB-B52 | Terbitkan STMS (BAAF; dulu F11.4; PDF bernomor via F00.8) | M | 3 | S6 | 🟡 | Validasi prasyarat (409 bila belum lengkap) & generator STMS | Migrasi `graduation_documents`, F00.8 (K4 S5) |
| F11.4 | UC-35 / PB-B53 | Terbitkan SKL dan tandai siap yudisium (BAAF; dulu F11.5; syarat artefak disetujui PBB + nilai final dipublikasikan) | M | 3 | S6 | 🟡 | Validasi syarat F11.2 + F10.4, status `graduation_statuses` | Migrasi `graduation_statuses`, F00.8 (K4 S5) |
| F11.5 | UC-36 / PB-B65 | Repositori judul dan abstrak TA (Semua pengguna login; dulu F11.7) | S | 3 | Should | 🟡 | Query pencarian & filter prodi/periode | Migrasi `ta_repositories`, data lulus nyata |

### 5.7 `Progress` — M12 Dashboard, monitoring, laporan (4 M, 2 S, 26 SP)

| ID | UC / PB | Fitur | Tkt | SP | Sprint | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|---|---|---|
| F12.1 | UC-37 / PB-B26 | Dashboard mahasiswa (MHS) | M | 5 | S4 | 🟡 | Agregasi memakai `ProgressReader` Fake & `AssessmentStatusProvider` | Implementasi nyata `ProgressReader` (K4 S6) |
| F12.2 | UC-38 / PB-B27 | Dashboard dosen (PBB, PGJ) | M | 5 | S4 | 🟡 | Agregasi kelompok bimbingan/pengujian memakai `ProgressReader` & `GroupAccessGate` Fake | Implementasi nyata `ProgressReader` (K4 S6) |
| F12.3 | UC-39 / PB-B28 | Dashboard Koordinator (KOOR) | M | 5 | S4 | 🟡 | Rekap per kelompok/tahap prodi memakai `ProgressReader` Fake | Implementasi nyata `ProgressReader` (K4 S6) |
| F12.4 | UC-40 / PB-B54 | Ekspor Excel rekap TA & SK tanpa kolom nilai (BAAF; kandidat potong ke Should bila velocity rendah) | M | 3 | S6 | 🟡 | Format ekspor tanpa kolom nilai + antrean ekspor | Implementasi nyata `ProgressReader` |
| F12.5 | UC-41 / PB-B66 | Peringatan dini kelompok tertinggal (Sistem) | S | 3 | Should | ⛔ | — | Data nyata `ProgressReader` + scheduler + `NotificationService` |
| F12.6 | UC-42 / PB-B67 | Statistik lintas prodi dan periode (KOOR) | S | 5 | Should | ⛔ | — | Data kelompok & nilai nyata lintas periode |

### 5.8 Rekap penanda

| Penanda | Jumlah fitur | Fitur |
|---|---|---|
| 🟢 **BISA SEKARANG** | 15 | F06.5, F07.1, F07.4, F08.2, F08.3, F08.5, F08.6, F08.8, F08.9, F08.10, F09.3, F10.2, F10.3, F10.6, F11.2 |
| 🟡 **SEBAGIAN** | 24 | F06.1–F06.4, F06.6, F07.2–F07.3, F08.1, F08.4, F08.7, F09.1–F09.2, F09.4, F10.1, F10.4–F10.5, F11.1, F11.3–F11.5, F12.1–F12.4 |
| ⛔ **TERBLOKIR** | 2 | F12.5, F12.6 |

Total **41 fitur** (35 Must = 124 SP, 6 Should = 20 SP; total 144 SP). Penanda 🟡 berarti logika/service/tes bisa dikerjakan memakai Fake Modul 1 yang sudah ada di `main`, sedangkan Model/Route/integrasi nyata menunggu migrasi `schema/` K4 dan implementasi Modul 1.

---

## 6. Urutan sprint (mengikuti PRD v2.1 §9 & serah-terima Modul 1)

Mengacu PRD v2.0 §9 dan `build-plan.md` §7 K4. Tanggal kalender sprint menunggu Q-05.

| Fase | Kerja Kelompok 5 | Prasyarat dari K4 | Penanda |
|---|---|---|---|
| **Sekarang** | Migrasi penyesuaian v2.1 (K5-A9); sesuaikan `F06.5` ke v2.0 dan kerjakan ulang `F08.6` ke v2.1; lanjutkan logika murni + tes (F07.1, F08.2, F08.3, F08.8, F11.2, dst.); bersihkan folder `Signatures` | Tidak ada (kontrak & 14 Fake sudah di `main`) | 🟢 |
| **Sprint 4** | M06 penuh (`F06.1`–`F06.6`), M07 (`F07.1` [CR→S4], `F07.2`, `F07.3`), Dashboard M12 (`F12.1`–`F12.3`) memakai Fake lalu sambung implementasi S4 K4; bentuk `AssessmentStatusProvider` | Migrasi `schema/` Modul 2; Auth, Configuration (tahap/timeline), Grouping + pembimbing | 🟡 → 🟢 |
| **Sprint 5** | M08 (`F08.1`–`F08.8`), M09 awal (`F09.1`, `F09.2`); daftarkan `FileAccessResolver` (K5-A8) | Files, Notifications, Announcements, dokumen wajib, bobot/rubrik, F00.8 PDF bernomor, seed skala nilai | 🟡 → 🟢 |
| **Sprint 6** | `F08.9` (kunci & buka kunci nilai — wajib demo keamanan PB-B59), M09 lanjut (`F09.3`, `F09.4`), M10 penuh (`F10.1`–`F10.5`), M11 penuh (`F11.1`–`F11.4`), `F12.4` (kandidat potong ke Should bila velocity rendah); serahkan `AssessmentStatusProvider` asli (K5-A7) | `ReadinessService` (F05.9), `ProgressReader` | 🟡 → 🟢 |
| **Backlog Should** | `F07.4`, `F08.10`, `F10.6`, `F11.5`, `F12.5`, `F12.6` | Fitur Must terkait selesai | 🟡 / ⛔ |
| **Sprint 7** | T-7.5 uji integrasi siklus penuh bersama K4 (pendaftaran → STMS & SKL / siap yudisium) | Modul 1 dan Modul 2 lengkap | ⛔ |

---

## 7. Pembagian kerja anggota

Sumber peran: [project-overview-kel5.md](project-overview-kel5.md). Story point mengikuti `Product_Backlog_Modul_2_Kelompok_5_Baru.csv` (147 SP, dikurangi 3 SP PB-B63).

### 7.1 Peran

| Anggota | Peran | Tanggung jawab di build plan ini |
|---|---|---|
| Immanuel Parasian Lumbantobing | PM | Tanggal sprint (Q-05), paket GitHub (Q-13), koordinasi dengan K4 (K5-A10, K5-A11, CR F07.1 ke S4), memantau velocity dan pemotongan fitur (`F12.4` bila perlu) |
| Wahyu Nainggolan | SA | Serah-terima ERD Modul 2 v2.1 (K5-A9) ke K4, penutupan pertanyaan terbuka PRD §10 & SRS §4.2.3, tinjauan aturan bisnis |
| Amanda Sitorus | UI/UX | Desain halaman Livewire tiap fitur (template #0066CC, font Inter, 360 px), konsistensi dengan Modul 1 |
| Manuel Santana Sirait | Developer | Pemilik kode M06, M07, M11, M12 (lihat 7.2) |
| Jose Simon Haris Purba | Developer | Pemilik kode M08, M09, M10 (lihat 7.2) |
| Anggi Silalahi | SQA | Skenario uji tiap fitur Must, cek DoD butir 7 (kasus 401/403/404/409/422), verifikasi keamanan `F08.9` (PB-B59) & `F10.5`, uji integrasi T-7.5 |

### 7.2 Pembagian fitur antardeveloper (41 fitur / 144 SP)

| Developer | Sub-modul (folder) | Must (SP) | Should (SP) | Total (SP) |
|---|---|---|---|---|
| Manuel | M06 `Submissions`, M07 `Scheduling`, M11 `Graduation`, M12 `Progress` | 17 fitur (60) | 4 fitur (14) | **21 fitur (74 SP)** |
| Jose | M08 `Assessment`, M09 `Revisions`, M10 `FinalGrades` | 18 fitur (64) | 2 fitur (6) | **20 fitur (70 SP)** |
| **Jumlah** | | **35 (124)** | **6 (20)** | **41 (144 SP)** |

Beban Must seimbang; total Manuel 21 fitur / 74 SP dan Jose 20 fitur / 70 SP setelah F09.5 dihapus.

**Fitur 🟢 yang bisa dimulai sekarang per developer:**

| Developer | Fitur 🟢 |
|---|---|
| Manuel | F06.5 *(penyesuaian)*, F07.1, F07.4, F11.2 |
| Jose | F08.2, F08.3, F08.5 *(🟡 ada)*, F08.6 *(penyesuaian)*, F08.8, F08.9 *(penyesuaian)*, F08.10, F09.3 *(🟡 ada)*, F10.2 *(🟡 ada)*, F10.3 *(🟡 ada)*, F10.6 |

### 7.3 Tugas Tahap A

| ID | Penanggung jawab |
|---|---|
| K5-A1 | Manuel, Jose |
| K5-A2 | Manuel (✅; hapus folder `Signatures`) |
| K5-A3, K5-A4 | Jose (✅) |
| K5-A5, K5-A6, K5-A7 | Jose |
| K5-A8 | Jose (file feedback, revisi, berita acara) dan Manuel (artefak, STMS/SKL) |
| K5-A9 | Wahyu, dibantu Manuel dan Jose |
| K5-A10, K5-A11 | Immanuel |

### 7.4 Aturan kerja sama

- Setiap PR ditinjau developer lain; PR yang mengubah aturan bisnis juga ditinjau Wahyu.
- Anggi menyiapkan skenario uji sebelum fitur Must dikerjakan, dan menandai fitur ✅ di tracker setelah diuji.
- Amanda menyerahkan desain halaman sebelum developer mengerjakan Livewire fitur tersebut.

---

## 8. Definition of Done per fitur Modul 2

Sebuah fitur dianggap selesai bila:

1. Route web (Livewire, URL Indonesia) **dan** API `/api/v1` ada sesuai Route API v3 bagian 10–16 (diselaraskan dengan v2.0), keduanya memanggil Service yang sama; ability `modul2:*`.
2. Policy memakai `GroupAccessGate`; Koordinator dibatasi prodinya; BAAF lintas prodi (kecuali `F10.5` yang khusus Koordinator).
3. Aturan "satu yang aktif" (mis. satu pengajuan aktif per kelompok per tahap) punya constraint DB dan menghasilkan 409/422, bukan 500.
4. Transisi status = aksi POST dengan pelaku, waktu, dan catatan tersimpan; catatan wajib kosong = 422 (R4, R5).
5. Data terkunci (nilai, keputusan) tidak bisa diubah (409); nilai hanya terbuka lewat `unlock` oleh Koordinator dengan alasan wajib (R6, PB-B59).
6. Konfigurasi dibaca dari **snapshot kelompok**, bukan konfigurasi hidup (R11).
7. Tes Pest di `tests/Features/Modul2/<Fitur>` mencakup 401, 403 (lintas kelompok/prodi/peran), 404 (scoped binding), 409 (status terkunci, prasyarat belum terpenuhi), 422 (catatan/alasan kosong); logika murni punya tes unit.
8. Tes Arch (tidak memakai `App\Modules\Modul1`), `pint --test`, dan CI hijau.
9. Teks UI bahasa Indonesia, tanggal WIB, nyaman di 360 px.

---

## 9. Alur kerja branch dan PR

- Satu PR per fitur per ID fitur (atau kelompok kecil). Nama branch: `feat/m2-<fitur>-<ringkas>`, `fix/m2-...`, `chore/...`.
- Kelompok 5 **tidak** mengubah `App\Contracts\Modul1`; perubahan kontrak diusulkan ke K4 (label `contract:additive` atau `ack:k5`).
- PR yang mengubah tabel bersama (users, peran, prodi, periode, kelompok, tahap) wajib label `ack:k4` dan dibahas bersama.
- Migrasi ditulis di proyek `schema/` K4; K5 tidak menjalankan `php artisan migrate`.

---

## 10. Pertanyaan terbuka

| ID | Pertanyaan | Memblokir | Siapa memutuskan |
|---|---|---|---|
| K5-Q1 | Apakah CR pemindahan `F07.1` (susun jadwal hari/jam oleh Koordinator) dari S5 ke S4 disetujui agar M07 selesai satu blok di S4? | Penjadwalan M07 | PM + K5 |
| K5-Q2 | Kontrak integrasi generator PDF bernomor (F00.8) dari Modul 1 untuk STMS (`F11.3`), dan SKL (`F11.4`) | F11.3, F11.4 | K4 + K5 |
| K5-Q3 | Konfirmasi penamaan tabel ERD Modul 2 v2.1 (28 tabel + 4 view), termasuk tabel baru untuk migrasi penyesuaian | Semua model & migrasi Modul 2 | K4 + K5 |
| K5-Q4 | Tempat penyimpanan templat daftar hadir, lembar masukan, dan berita acara (usulan: jenis baru di `form_templates` Modul 1) | F08.2, F08.3, F08.6 | K4 + K5 |
| K5-Q5 | Apakah lembar masukan dan tahap revisi berlaku pada Sidang TA-I dan TA-II; penyerahan berkas Word templat | F08.2, F08.3, F08.6, M09 | K5 |
| — | Konfirmasi K5 tidak memakai spatie *teams* (`ack:k5`) | Skema peran bersama | K5 |
| Q-05 | Tanggal kalender Sprint 4–7 dan presentasi | Penjadwalan rencana ini | PM |
| Q-13 | Paket GitHub (CODEOWNERS/proteksi branch) | K5-A11 | PM |

---

## 11. Log

| Tanggal | Perubahan |
|---|---|
| 1 Des 2026 | Versi 0.1–0.3: dokumen dibuat (50 fitur / 194 SP), K5-A2 selesai, F06.6 (lama) mulai 🟡 |
| 3 Des 2026 | K5-A3, K5-A4 selesai (`Modul2ServiceProvider` aktif); logika + tes F08.8 (lama), F10.3, F10.2, F08.5, F08.6, F09.3 selesai 🟡 |
| 4 Des 2026 | **Versi 1.0:** diselaraskan penuh dengan paket spesifikasi Modul 2 v2.0 / SRS v3.0 (42 fitur: 35 Must, 7 Should; 147 SP; 7 folder fitur tanpa `Signatures`; 10 fitur dihapus, 2 fitur baru `F07.1` & `F08.8`; pembagian kerja Manuel 74 SP vs Jose 73 SP; penanda 🟢/🟡/⛔ diperbarui mengikuti ketersediaan kontrak & 14 Fake di `main`) |
| 5 Des 2026 | **Versi 1.1:** mengikuti PRD & ERD v2.1: F09.5 dihapus (41 fitur, 144 SP); F08.2, F08.3, F08.6, F09.2, F09.4 disesuaikan dengan desain; pertanyaan K5-Q4 dan K5-Q5 ditambahkan |
| 5 Des 2026 | Migrasi penyesuaian ERD v2.1 (`017`, PR #62) & uji constraint (PR #63) masuk `main`; logika v2.1 `F08.6` (PR #64), `F08.2` (PR #65), `F08.3` (PR #66), `F09.1` (PR #67), dan `F09.4` selesai 🟡 |
