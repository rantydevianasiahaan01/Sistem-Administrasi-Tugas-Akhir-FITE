# Build Plan — Sistem Administrasi TA Paperless FITE (Modul 2)

| Kolom | Isi |
|---|---|
| Versi | 0.3 (1 Desember 2026) |
| Status | **Draft**, perlu ditinjau PM dan Backend Kelompok 5 |
| Untuk | Kelompok 5 (pemilik Modul 2: M06–M12 + F00.9) |
| Dasar | Kondisi repo `main` (commit `3387c6a`) dan `chore/setup-modular-monolith` (commit `974f019`, memuat Fase 6 Kelompok 4), `Rancangan_Route_API_Modul1_Modul2_v3.md` (bagian 10–17), `Panduan_Inisialisasi_Repo_v4_30Nov.md`, `build-plan.md` dan `build-tracker.md` (Kelompok 4), `ERD.md`, `architect.md`, `project-overview-kel5.md` (peran anggota, story point) |
| Tujuan | (1) Mencatat posisi Modul 2 hari ini, (2) menandai bagian yang **sudah bisa dikerjakan** sekarang, (3) menyusun urutan pembangunan **50 fitur Modul 2** per sprint mengikuti serah-terima Modul 1 |

Catatan: nama tabel, status, dan nama fitur Modul 2 di dokumen ini masih **usulan** (Modul 2 belum punya SRS, Use Case, atau ERD). Tanggal sprint belum ditetapkan (Q-05), jadi sprint ditulis sebagai urutan, bukan tanggal.

Progres pengerjaan dicatat di [build-tracker-kel5.md](build-tracker-kel5.md).

## Legenda penanda

| Penanda | Arti |
|---|---|
| 🟢 **BISA SEKARANG** | Tidak bergantung pada apa pun dari Modul 1. Boleh langsung dikerjakan |
| 🟡 **SEBAGIAN** | Inti bisa dikerjakan sekarang; bagian yang menyentuh Modul 1 menunggu kontrak atau Fake |
| ⛔ **TERBLOKIR** | Menunggu kontrak, Fake, atau fitur Modul 1 tertentu (disebut di kolom "Menunggu") |
| ✅ | Selesai dan terverifikasi |
| ⬜ | Belum dikerjakan |

---

## 1. Ringkasan

- **Kode Modul 2 saat ini: nol.** Yang ada hanya `app/Modules/Modul2/Features/.gitkeep` dan interface `AssessmentStatusProvider` (dibuat Kelompok 4 karena dibutuhkan fallback).
- **Dari 50 fitur:** 🟢 15 bisa dimulai sekarang, 🟡 17 sebagian, ⛔ 18 terblokir (rincian di bagian 5.9).
- **Blocker terbesar:** kontrak publik Modul 1 (`contracts-v1.0.0`) belum dibuat (Fase 7 Kelompok 4 belum jalan), jadi belum ada interface `ReadinessService`, `GroupAccessGate`, dll. dan belum ada Fake. Skema database dan fitur Modul 1 juga belum ada.
- **Strategi:** kerjakan lebih dulu semua logika murni Modul 2 (state machine, hitung nilai, bentrok jadwal, hash, tanda tangan) bersama tesnya, lalu sambungkan ke kontrak Modul 1 begitu Fake rilis.
- **Jalur kritis Modul 2:** kerangka + provider → logika murni → *(menunggu `contracts-v1.0.0` + Fake)* → route dan Policy → *(menunggu Sprint 4–6 Modul 1)* → integrasi nyata → uji siklus penuh (T-7.5).

---

## 2. Kondisi saat ini

### 2.1 Aset yang sudah ada di repo

| Aset | Status | Catatan |
|---|---|---|
| `app/Modules/Modul2/Features/` | ✅ 8 fitur | Kerangka 8 fitur dibuat (K5-A2); belum ada kode |
| `scripts/new-feature.ps1 -Module Modul2 -Name <Fitur>` | ⬜ di `main` | Baru ada di `chore/setup-modular-monolith`. Mendukung Modul2 (`bindings.php`, `routes/`, folder tes), tetapi memakai `-Encoding utf8NoBOM` yang butuh PowerShell 7+ (lihat K5-A2) |
| `tests/Features/Modul2/` | ✅ | 8 folder tes per fitur (K5-A2) |
| `App\Contracts\Modul2\Assessment\AssessmentStatusProvider` | 🟡 | Interface ada, tapi tipe elemen larik masih `object`. Harus disamakan dengan Spesifikasi Kontrak §3.13 (`StageAssessmentStatus`) |
| `App\Shared\Fallbacks\NullAssessmentStatusProvider` | ✅ | Dipakai Modul 1 sampai K5 mendaftarkan provider asli |
| Middleware, alias `abilities`/`role`, rate limiter `uploads`/`verify`, render SQLSTATE 23505/23514 | ✅ | Sudah di `bootstrap/app.php` dan `AppServiceProvider` (Fase 4) |
| Pemblokir `migrate*` | ✅ | Migrasi dikelola Kelompok 4 lewat proyek `schema/` (Fase 10). K5 tidak membuat migrasi Laravel |
| `Modul2ServiceProvider` | ⬜ | Belum ada; di `bootstrap/providers.php` masih komentar (tugas K5) |

### 2.2 Yang belum tersedia dari Modul 1 (penyebab ⛔)

| Kebutuhan | Status di repo | Janji Kelompok 4 |
|---|---|---|
| Kontrak publik 15 interface + DTO (`App\Contracts\Modul1`) | ⬜ hanya `Common` (5 berkas) | Tag `contracts-v1.0.0` awal Sprint 4 |
| Fake + `SampleData` (kelompok id 1–4, `TAIF-1`…`TAIF-4`) | ⬜ | Bersamaan dengan tag kontrak |
| Tes Arch dan kunci permukaan kontrak | ⬜ (Fase 8) | Sebelum Sprint 4 |
| Skema database (users, prodi, periode, kelompok, tahap) | ⬜ (Fase 10) | Akhir Sprint 3 (disepakati bersama K5) |
| Auth + ability `modul2:*` | ⬜ | Sprint 4 |
| Configuration (tahap, timeline), Grouping + pembimbing | ⬜ | Sprint 4 |
| Files, Notifications, Announcements, dokumen wajib, bobot/rubrik, `ExaminerCandidateProvider`, `ExaminerAssignmentService`, seed skala nilai | ⬜ | Sprint 5 |
| `ReadinessService`, `ProgressReader` | ⬜ | Sprint 6 |

### 2.3 Dokumen yang belum ada (milik K5)

| Dokumen | Status | Dampak |
|---|---|---|
| SRS Modul 2 (FR/NFR) | ⬜ | Fitur dan aturan bisnis masih turunan dari Pembagian Modul |
| Use Case dan User Stories Modul 2 | ⬜ | — |
| ERD Modul 2 (tabel usulan) | ⬜ | Belum bisa dimigrasi (Q-08) |

---

## 3. Struktur fitur Modul 2 (usulan)

| Fitur (folder) | Modul | Cakupan ID | Route API v3 |
|---|---|---|---|
| `Submissions` | M06 | F06.1–F06.7 | bagian 10 |
| `Scheduling` | M07 | F07.1–F07.8 | bagian 11 |
| `Assessment` | M08 | F08.1–F08.9 | bagian 12 |
| `Signatures` | F00.9 | F00.9 | bagian 12 (`/signatures`, `/verify`) |
| `Revisions` | M09 | F09.1–F09.5 | bagian 13 |
| `FinalGrades` | M10 | F10.1–F10.6 | bagian 14 |
| `Graduation` | M11 | F11.1–F11.7 | bagian 15 |
| `Progress` | M12 | F12.1–F12.7 | bagian 16 |

`Signatures` dipisah dari `Assessment` supaya F00.9 yang masih bermasalah (Q-03) tidak menahan M08. Keputusan akhir pemisahan ada di tim K5.

Pola folder, perintah, dan batas modul sama dengan Modul 1: `app/Modules/Modul2/Features/<Fitur>/…`, memakai **hanya** `App\Contracts\Modul1`, dan tidak memakai `App\Modules\Modul1` (dipaksa tes Arch).

---

## 4. Tahap A — Setup Modul 2

| ID | Tugas | Penanda | Status | Catatan |
|---|---|---|---|---|
| K5-A1 | Baca Panduan v4 bagian 5–8 dan Route API v3 bagian 17; konfirmasi aturan batas modul | 🟢 | ⬜ | — |
| K5-A2 | Buat 8 fitur dengan `scripts/new-feature.ps1 -Module Modul2 -Name <Fitur>` | 🟢 | ✅ | Dibuat manual mengikuti struktur skrip (skrip belum di `main`, PowerShell 7 belum terpasang) |
| K5-A3 | Buat `App\Modules\Modul2\Modul2ServiceProvider` (muat `routes/{web,api,api.guest}.php`, view `modul2-<slug>`, `bindings.php`; prefix nama route `m2.` / `api.v1.m2.`; middleware `abilities:modul2:*`) | 🟢 | ⬜ | Contoh acuan: `Modul1ServiceProvider` (S-6.4 milik K4, belum ada; ikuti Panduan v4) |
| K5-A4 | Aktifkan `Modul2ServiceProvider` di `bootstrap/providers.php` (urutan: …Shared, Modul1, **Modul2**, Fallback) | 🟢 | ⬜ | Cek `php artisan route:list` tanpa error |
| K5-A5 | Buat `tests/Features/Modul2/<Fitur>` dan konfigurasi `Pest` untuk namespace Modul2 | 🟢 | ⬜ | `tests/Pest.php` dibuat K4 di Fase 8 |
| K5-A6 | Tetapkan `AssessmentStatusProvider` asli: samakan tanda tangan dan DTO `StageAssessmentStatus` dengan Spesifikasi Kontrak §3.13 | 🟡 | ⬜ | Bisa disiapkan sekarang; final setelah S-7.2 K4 |
| K5-A7 | Daftarkan `AssessmentStatusProvider` asli menggantikan Null fallback | ⛔ | ⬜ | Menunggu K5-A6 dan data nyata (Sprint 6) |
| K5-A8 | Daftarkan `FileAccessResolver` Modul 2 di `bindings.php` (tag `modul1.file_access`) untuk file revisi, artefak, berita acara | ⛔ | ⬜ | Menunggu `FileAccessResolver` (Files, Sprint 5) |
| K5-A9 | Ajukan draf ERD tabel Modul 2 ke K4 (usulan di Route API v3 §2.4); sepakati penamaan dan CHECK | 🟢 | ⬜ | Bagian dari Q-08. Migrasi ditulis di proyek `schema/` K4 |
| K5-A10 | Konfirmasi ke K4: Modul 2 **tidak** memakai spatie *teams* (label `ack:k5`) | 🟢 | ⬜ | ERD §730; diminta K4 sebelum Sprint 4 |
| K5-A11 | Tambah `CODEOWNERS` untuk `/app/Modules/Modul2/` dan `/app/Contracts/Modul2/` ke tim K5; pakai label `ack:k5` | ⛔ | ⬜ | Menunggu Q-13 (paket GitHub) dan S-12 K4 |

**Gerbang A:** 8 folder fitur, 8 `bindings.php`, `Modul2ServiceProvider` aktif, `php artisan route:list` tanpa error, `pint --test` lolos.

---

## 5. Pembangunan fitur Modul 2 (50 fitur)

Kolom "Mulai" menandai apa yang boleh dikerjakan **hari ini**. Kolom "Menunggu" menyebut kontrak atau fitur Modul 1 yang harus ada untuk bagian terblokir. Tingkat: **M** = Must, **S** = Should.

### 5.1 `Submissions` — M06 Pengajuan & approval seminar/sidang

| ID | Fitur | Tingkat | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|
| F06.1 | Pengajuan sidang oleh mahasiswa | M | 🟡 | Model, status, Form Request, state machine (`draft → pending_supervisor → pending_baaf → pending_coordinator → approved`) | `GroupAccessGate`, tabel kelompok |
| F06.2 | Gate kelayakan (siap maju + jendela waktu) | M | ⛔ | Bentuk respons `eligible` + `reasons[]` | `ReadinessService`, `TimelineWindowService` |
| F06.3 | Surat Pernyataan Siap Maju (Pembimbing Utama) | M | 🟡 | Form Request, validasi (`note` wajib bila `not_ready`, surat magang bila `online`) | `ReadinessService` (data), `FileStorageService` |
| F06.4 | Verifikasi berkas BAAF | M | 🟡 | Aturan `result`/`items[]`/`note`, transisi status | `DocumentReader` |
| F06.5 | Approval Koordinator sesuai rantai konfigurasi | M | 🟡 | Mesin langkah approval dari daftar `steps` | `ConfigurationReader::snapshotForGroup` |
| F06.6 | Tolak dan ajukan ulang (catatan wajib) | M | 🟢 | Aturan R5 (422 bila `note` kosong), `resubmit` kembali ke langkah pertama. **Logika + tes selesai** (`SubmissionWorkflow`) | Route/Policy: `Modul2ServiceProvider`, `GroupAccessGate`; penyimpanan: ERD |
| F06.7 | Riwayat dan daftar antrean | M | 🟡 | Query, filter `awaiting=me`, `status`, `stage_id` | Tabel kelompok/periode |

### 5.2 `Scheduling` — M07 Penjadwalan & penetapan penguji

| ID | Fitur | Tingkat | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|
| F07.1 | Penetapan Penguji 1/2 oleh Koordinator | M | ⛔ | Form Request (`examiner_1_id ≠ examiner_2_id`) | `ExaminerCandidateProvider`, `ExaminerAssignmentService` (Sprint 5), `GroupAccessGate` |
| F07.2 | Penyusunan jadwal sidang BAAF | M | 🟡 | Model, Form Request, aturan waktu/mode/ruangan | `RoomReader`, tabel `rooms` |
| F07.3 | Deteksi bentrok jadwal + `check-conflicts` | M | 🟢 | Algoritma bentrok (ruangan, dosen, waktu), format 409 + daftar | — |
| F07.4 | Publikasi jadwal + undangan in-app | M | ⛔ | Transisi `publish` | `NotificationService` (Sprint 5) |
| F07.5 | Ekspor SK Penguji (.xlsx) + PDF SK | M | ⛔ | Format ekspor | `AnnouncementService` (Sprint 5); keputusan Q-03/A6 |
| F07.6 | Ketersediaan dosen dan usulan slot | S | 🟢 | Model slot, algoritma saran slot tanpa bentrok | — |
| F07.7 | Jadwal ulang dan riwayat | S | 🟡 | Model riwayat, aturan `reason` wajib | Jadwal dasar (F07.2) |
| F07.8 | Laporan beban penguji | S | ⛔ | — | Data penguji dari Modul 1 |

### 5.3 `Assessment` — M08 Pelaksanaan sidang & penilaian

| ID | Fitur | Tingkat | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|
| F08.1 | Akses berkas sidang (penguji, pembimbing, KS) | M | ⛔ | — | `FileAccessService`, `DocumentReader` |
| F08.2 | Daftar hadir (hanya hari pelaksanaan) | M | 🟢 | Model, aturan hari-H, Form Request `attendees[]` | — |
| F08.3 | Lembar masukan penguji | M | 🟢 | Model `feedback_sheets`, poin + `is_mandatory_revision` | — |
| F08.4 | Lembar nilai rubrik (draf → submit) | M | 🟡 | Model, validasi skor 0–100, aturan nilai kosong = 422 | `ConfigurationReader` (komponen/bobot/porsi) |
| F08.5 | Rekap nilai otomatis per mahasiswa | M | 🟢 | Kalkulator nilai berbobot (komponen × porsi penilai) sebagai kelas murni + tes unit | Bobot nyata dari snapshot (data uji dulu) |
| F08.6 | Keputusan hasil sidang oleh Ketua Sidang | M | 🟡 | Draf → finalisasi (kunci), 409 bila lembar belum dikirim, daftar revisi terbentuk | Klasifikasi hasil dari `ConfigurationReader` |
| F08.7 | Nilai bimbingan oleh Pembimbing | M | 🟡 | Model, rubrik | `ConfigurationReader`, `GroupAccessGate` |
| F08.8 | Kunci nilai + hash SHA-256 + buka kunci | M | 🟢 | Hash saat submit, `integrity` valid/tidak, `unlock` + `reason` wajib, tes tamper | — |
| F08.9 | Sesi daring (tautan, rekaman) | S | 🟢 | Model dan Form Request | — |

### 5.4 `Signatures` — F00.9 Tanda tangan digital + QR

| ID | Fitur | Tingkat | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|
| F00.9 | Tanda tangan atas **data keputusan** + verifikasi QR publik | M | 🟡 | Pembuat kode verifikasi, pembentuk data QR, rute publik `GET /verify/{code}` (`throttle:verify`, tanpa data nilai), tes | Keputusan Q-03 (bentrok dengan "tanpa tanda tangan surat"); jenis tanda tangan (dosen Kriptografi); `GroupAccessGate` untuk otorisasi |

### 5.5 `Revisions` — M09 Revisi pasca sidang

| ID | Fitur | Tingkat | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|
| F09.1 | Daftar revisi dari keputusan final | M | 🟡 | Model `revisions`/`revision_items`, pembentukan dari `feedback_sheets` | F08.3, F08.6; `TimelineWindowService` (tenggat) |
| F09.2 | Unggah revisi mahasiswa | M | ⛔ | Form Request (`responses[]`, poin kosong = 422) | `FileStorageService` (Sprint 5) |
| F09.3 | Persetujuan penguji + pembimbing | M | 🟢 | Aturan: selesai bila semua penyetuju setuju; `request-changes` + `note` wajib | — |
| F09.4 | Pemantauan revisi terlambat | M | ⛔ | — | `TimelineWindowService` |
| F09.5 | Perpanjangan tenggat revisi | S | 🟢 | Model, `decide` + `note` | — |

### 5.6 `FinalGrades` — M10 Nilai akhir

| ID | Fitur | Tingkat | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|
| F10.1 | Nilai administrasi oleh Koordinator | M | 🟡 | Model, Form Request `items[]` | `ConfigurationReader` (rubrik) |
| F10.2 | Rekap nilai akhir per kelompok | M | 🟢 | Agregator nilai (sidang + bimbingan + administrasi) | Bobot nyata (data uji dulu) |
| F10.3 | Konversi huruf + klasifikasi lulus | M | 🟢 | Kelas murni berbasis skala (rentang tanpa tumpang tindih) | Skala nyata (seed S5) |
| F10.4 | Finalisasi dan publikasi nilai | M | 🟡 | Transisi `finalize` (409 + daftar bila belum lengkap) → `publish` | Tabel kelompok |
| F10.5 | Ekspor nilai (.xlsx) untuk BAA | M | 🟡 | Format ekspor | `PeriodReader` |
| F10.6 | Banding nilai | S | 🟢 | Model, `reason` wajib, `decide` + `note` | — |

### 5.7 `Graduation` — M11 Artefak akhir & kelulusan

| ID | Fitur | Tingkat | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|
| F11.1 | Unggah artefak akhir (checklist) | M | ⛔ | — | `ConfigurationReader::requiredDocumentsForStage`, `FileStorageService` |
| F11.2 | Persetujuan artefak oleh pembimbing | M | 🟢 | Transisi `approve`/`request-revision` (`note` wajib) | `GroupAccessGate` (otorisasi) |
| F11.3 | Verifikasi artefak oleh BAAF | M | 🟢 | Transisi `accept`/`reject` (`note` wajib), hanya setelah disetujui pembimbing | — |
| F11.4 | Surat kelulusan (unggah PDF bertanda tangan luar sistem) | M | ⛔ | Aturan syarat terpenuhi = 409 | `FileStorageService`; keputusan A6 |
| F11.5 | Status siap yudisium | M | 🟡 | Model `graduation_statuses`, aturan syarat | F10.4, F11.3 |
| F11.6 | Serah terima arsip per periode | S | ⛔ | — | `PeriodReader` |
| F11.7 | Repositori dan pencarian | S | 🟡 | Model dan query `?search=` | F11.3 |

### 5.8 `Progress` — M12 Dashboard, monitoring, laporan

| ID | Fitur | Tingkat | Mulai | Yang bisa dikerjakan sekarang | Menunggu |
|---|---|---|---|---|---|
| F12.1 | Progres mahasiswa | M | ⛔ | — | `ProgressReader` (S6), `AssessmentStatusProvider` |
| F12.2 | Progres dosen | M | ⛔ | — | `ProgressReader`, `GroupAccessGate` |
| F12.3 | Progres Koordinator per kelompok/tahap | M | ⛔ | — | `ProgressReader` |
| F12.4 | Ekspor rekap TA (202 bila besar) | M | ⛔ | Antrean ekspor | `ProgressReader` |
| F12.5 | Peringatan dini (scheduler) | S | ⛔ | — | `ProgressReader` |
| F12.6 | Statistik lintas periode | S | ⛔ | — | Data kelompok lintas periode |
| F12.7 | Kalender (bimbingan, sidang, tenggat) | S | ⛔ | — | Data bimbingan Modul 1 |

### 5.9 Rekap penanda

| Penanda | Jumlah fitur | Fitur |
|---|---|---|
| 🟢 **BISA SEKARANG** | 15 | F06.6, F07.3, F07.6, F08.2, F08.3, F08.5, F08.8, F08.9, F09.3, F09.5, F10.2, F10.3, F10.6, F11.2, F11.3 |
| 🟡 **SEBAGIAN** | 17 | F06.1, F06.3, F06.4, F06.5, F06.7, F07.2, F07.7, F08.4, F08.6, F08.7, F00.9, F09.1, F10.1, F10.4, F10.5, F11.5, F11.7 |
| ⛔ **TERBLOKIR** | 18 | F06.2, F07.1, F07.4, F07.5, F07.8, F08.1, F09.2, F09.4, F11.1, F11.4, F11.6, F12.1–F12.7 |

Total 50 (39 Must, 11 Should). Penanda 🟡 berarti inti logika/model/validasi bisa dikerjakan dengan data uji, sedangkan integrasi menunggu kontrak.

---

## 6. Urutan sprint (mengikuti serah-terima Modul 1)

Mengacu `build-plan.md` §7 (Dependensi dengan Kelompok 5). Tanggal sprint menunggu Q-05.

| Fase | Kerja Kelompok 5 | Prasyarat dari K4 | Penanda |
|---|---|---|---|
| **Sekarang (sebelum Sprint 4)** | Tahap A (K5-A1…A6, A9, A10); kalkulator nilai (F08.5, F10.2, F10.3); hash dan buka kunci nilai (F08.8); deteksi bentrok dan saran slot (F07.3, F07.6); state machine pengajuan (F06.1, F06.6); model dan aturan F08.2, F08.3, F08.9, F09.3, F09.5, F10.6, F11.2, F11.3; pembuat kode verifikasi F00.9; draf ERD | Tidak ada | 🟢 |
| **Awal Sprint 4** | Rewrite tes memakai Fake; route dan Policy memakai `GroupAccessGate` Fake; Livewire UI dengan `SampleData` (kelompok `TAIF-1`…`TAIF-4`) | Tag `contracts-v1.0.0` + Fake + `SampleData`; skema bersama | 🟡 |
| **Sprint 4** | F06.1, F06.5, F06.7; F07.2; F09.1; sambung `AssessmentStatusProvider` (bentuk) | Auth, ability `modul2:*`, Configuration (tahap/timeline), Grouping + pembimbing | 🟡 → 🟢 |
| **Sprint 5** | F07.1 (penguji), F07.4 (undangan), F07.5 (SK), F08.1, F08.4, F08.6, F08.7, F09.2, F11.1, F11.4; daftarkan `FileAccessResolver` | Files, Notifications, Announcements, dokumen wajib, bobot/rubrik, `ExaminerCandidateProvider`, `ExaminerAssignmentService`, seed skala nilai | ⛔ → 🟢 |
| **Sprint 6** | F06.2, F06.3 (data kesiapan), M12 (F12.1–F12.4), F09.4; `AssessmentStatusProvider` asli diserahkan ke K4 | `ReadinessService`, `ProgressReader` | ⛔ → 🟢 |
| **Backlog Should** | F07.6–F07.8, F08.9, F09.5, F10.6, F11.6, F11.7, F12.5–F12.7 | Fitur Must terkait selesai | ⛔ |
| **Sprint 7** | T-7.5 uji integrasi siklus penuh bersama K4 (pendaftaran → Surat Keterangan Lulus) | Modul 1 dan Modul 2 lengkap | ⛔ |

---

## 7. Pembagian kerja anggota

Sumber peran dan story point (SP): [project-overview-kel5.md](project-overview-kel5.md) bagian 2.1, 7, dan 13. Pembagian ini **usulan** dan perlu disetujui PM.

### 7.1 Peran

| Anggota | Peran | Tanggung jawab di build plan ini |
|---|---|---|
| Immanuel Parasian Lumbantobing | PM | Tanggal sprint (Q-05), paket GitHub (Q-13), koordinasi dengan K4 (K5-A10, K5-A11), memantau velocity dan pemotongan fitur ✂️, menyetujui pembagian ini |
| Wahyu Nainggolan | SA | Draf ERD Modul 2 (K5-A9, Q-08) bersama developer, keputusan F00.9 dan kunci privat (Q-03, T7), aturan bisnis yang masih terbuka (Ketua Sidang, Pembimbing 2, T1–T8) |
| Amanda Sitorus | UI/UX | Desain halaman Livewire tiap fitur (template #0066CC, font Inter, 360 px), konsistensi dengan Modul 1 |
| Manuel Santana Sirait | Developer | Pemilik kode M06, M07, M11, M12 (lihat 7.2) |
| Jose Simon Haris Purba | Developer | Pemilik kode M08 + F00.9, M09, M10 (lihat 7.2) |
| Anggi Silalahi | SQA | Skenario uji tiap fitur Must, cek DoD butir 7 (kasus 401/403/404/409/422), verifikasi F00.9 dan F08.8, uji integrasi T-7.5 |

### 7.2 Pembagian fitur antardeveloper

Dasar pembagian: alur pengajuan sampai kelulusan (M06 → M07 → M11) dan dashboard M12 dipegang satu orang; rantai penilaian (M08 → M09 → M10) dipegang orang lain karena saling bergantung (lembar masukan → daftar revisi, nilai sidang → nilai akhir).

| Developer | Sub-modul (folder) | Must (SP) | Should (SP) | Total SP |
|---|---|---|---|---|
| Manuel | M06 `Submissions`, M07 `Scheduling`, M11 `Graduation`, M12 `Progress` | 21 fitur (82) | 8 fitur (30) | 112 |
| Jose | M08 `Assessment`, F00.9 `Signatures`, M09 `Revisions`, M10 `FinalGrades` | 18 fitur (73) | 3 fitur (9) | 82 |
| **Jumlah** | | **39 (155)** | **11 (39)** | **194** |

Beban Must dibuat hampir seimbang. Selisih total berasal dari fitur Should, yang hanya dikerjakan bila semua Must selesai; sisa Should Manuel boleh dialihkan ke Jose.

**Fitur 🟢 yang bisa dimulai sekarang per developer:**

| Developer | Fitur 🟢 |
|---|---|
| Manuel | F06.6, F07.3, F07.6, F11.2, F11.3 |
| Jose | F08.2, F08.3, F08.5, F08.8, F08.9, F09.3, F09.5, F10.2, F10.3, F10.6 |

F08.8 dan F00.9 tidak boleh dipotong (project overview bagian 1), jadi Jose memulainya lebih dulu.

### 7.3 Tugas Tahap A

| ID | Penanggung jawab |
|---|---|
| K5-A1 | Manuel, Jose |
| K5-A2 | Manuel (✅) |
| K5-A3, K5-A4 | Manuel |
| K5-A5, K5-A6, K5-A7 | Jose |
| K5-A8 | Jose (file revisi, berita acara) dan Manuel (artefak) |
| K5-A9 | Wahyu, dibantu Manuel dan Jose |
| K5-A10, K5-A11 | Immanuel |

### 7.4 Aturan kerja sama

- Setiap PR ditinjau developer lain; PR yang mengubah aturan bisnis juga ditinjau Wahyu.
- Anggi menyiapkan skenario uji sebelum fitur Must dikerjakan, dan menandai fitur ✅ di tracker setelah diuji.
- Amanda menyerahkan desain halaman sebelum developer mengerjakan Livewire fitur tersebut.

---

## 8. Definition of Done per fitur Modul 2

Sebuah fitur dianggap selesai bila:

1. Route web (Livewire, URL Indonesia) **dan** API `/api/v1` ada sesuai Route API v3 bagian 10–16, keduanya memanggil Service yang sama; ability `modul2:*`.
2. Policy memakai `GroupAccessGate`; Koordinator dibatasi prodinya; BAAF lintas prodi.
3. Aturan "satu yang aktif" (mis. satu pengajuan aktif per kelompok per tahap) punya constraint DB dan menghasilkan 409/422, bukan 500.
4. Transisi status = aksi POST dengan pelaku, waktu, dan catatan tersimpan; catatan wajib kosong = 422 (R4, R5).
5. Data terkunci (nilai, keputusan) tidak bisa diubah (409); nilai hanya terbuka lewat `unlock` dengan alasan (R6).
6. Konfigurasi dibaca dari **snapshot kelompok**, bukan konfigurasi hidup (R11).
7. Tes Pest di `tests/Features/Modul2/<Fitur>` mencakup 401, 403 (lintas kelompok/prodi/peran), 404 (scoped binding), 409 (status terkunci, bentrok), 422 (catatan kosong); logika murni punya tes unit.
8. Tes Arch (tidak memakai `App\Modules\Modul1`), `pint --test`, dan CI hijau.
9. Teks UI bahasa Indonesia, tanggal WIB, nyaman di 360 px.

---

## 9. Alur kerja branch dan PR

- Satu PR per fitur per ID fitur (atau kelompok kecil). Nama branch: `feat/m2-<fitur>-<ringkas>`, `fix/m2-...`, `chore/...`.
- PR setup Tahap A dipecah: (1) kerangka 8 fitur, (2) `Modul2ServiceProvider`, (3) tes dasar.
- Kelompok 5 **tidak** mengubah `App\Contracts\Modul1`; perubahan kontrak diusulkan ke K4 (label `contract:additive` atau `ack:k5`).
- PR yang mengubah tabel bersama (users, peran, prodi, periode, kelompok, tahap) wajib label `ack:k4` dan dibahas bersama.
- Migrasi ditulis di proyek `schema/` K4; K5 tidak menjalankan `php artisan migrate`.

---

## 10. Pertanyaan terbuka

| ID | Pertanyaan | Memblokir | Siapa memutuskan |
|---|---|---|---|
| Q-03 | Nasib F00.9 (tanda tangan digital + QR) dan F00.8 (generator) yang bentrok dengan "sistem tanpa tanda tangan surat"; sudah konsultasi dosen Kriptografi? | `Signatures` | K4 + K5 + dosen Kriptografi |
| Q-08 | Kapan SRS/ERD Modul 2 tersedia; siapa menyetujui kontrak publik | Semua tabel Modul 2 | K5 |
| Q-06 | Data penguji disimpan di Modul 1 dan ditulis Modul 2 (arah rancangan v3) | F07.1 | K4 + K5 |
| — | Konfirmasi K5 tidak memakai spatie *teams* (`ack:k5`) | Skema peran bersama | K5 |
| — | F07.5 dan F11.4–F11.5: ekspor data + unggah PDF bertanda tangan luar sistem (bukan generate surat) | F07.5, F11.4, F11.5 | K4 + K5 + klien |
| — | Pembimbing 2 ikut mengesahkan Surat Siap Maju? | F06.3 | K5 + klien |
| — | Ketua Sidang selalu Penguji 1? | F08.6, F07.2 | K5 + klien |
| Q-05 | Tanggal Sprint 4–7 dan presentasi | Penjadwalan rencana ini | PM |
| Q-13 | Paket GitHub (CODEOWNERS/proteksi branch) | K5-A11 | PM |

---

## 11. Log

| Tanggal | Perubahan |
|---|---|
| 1 Des 2026 | Dokumen dibuat. Analisis awal: kode Modul 2 = 0; 15 fitur 🟢, 17 🟡, 18 ⛔ |
| 1 Des 2026 | Versi 0.2: aset `app/Modules/Modul2/Features/` ditambahkan ke `main`; `build-tracker-kel5.md` dibuat; `new-feature.ps1` belum ada di `main` dan butuh PowerShell 7+ |
| 1 Des 2026 | K5-A2 selesai: kerangka 8 fitur Modul 2 + folder tes (branch `chore/m2-kerangka-fitur`) |
| 1 Des 2026 | F06.6: logika tolak dan ajukan ulang selesai dengan tes (branch `feat/m2-submissions-tolak-ajukan-ulang`); status di tracker 🟡 |
