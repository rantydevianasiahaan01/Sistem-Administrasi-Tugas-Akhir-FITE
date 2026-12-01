# Build Tracker — Modul 2 (Kelompok 5)

Acuan: [build-plan-kel5.md](build-plan-kel5.md). Diperbarui: 1 Desember 2026.

Status: ✅ selesai · 🟡 berjalan · ⬜ belum · ⛔ terblokir

Penanda (dari build plan): 🟢 bisa sekarang · 🟡 sebagian · ⛔ terblokir. Penanda menunjukkan **kesiapan**, kolom Status menunjukkan **progres**.

## Ringkasan

| Bagian | Status | Catatan |
|---|---|---|
| Aset `app/Modules/Modul2/Features/` | ✅ | 8 folder fitur (K5-A2) |
| Tahap A (setup Modul 2) | 🟡 | 1 / 11 (K5-A2 ✅) |
| M06 `Submissions` | 🟡 | 0 / 7 selesai; F06.6 🟡 (logika + tes, belum route/Policy) |
| M07 `Scheduling` | ⬜ | 0 / 8 |
| M08 `Assessment` | ⬜ | 0 / 9 |
| F00.9 `Signatures` | ⬜ | 0 / 1 |
| M09 `Revisions` | ⬜ | 0 / 5 |
| M10 `FinalGrades` | ⬜ | 0 / 6 |
| M11 `Graduation` | ⬜ | 0 / 7 |
| M12 `Progress` | ⬜ | 0 / 7 |
| **Total fitur** | ⬜ | **0 / 50** |

## Aset dasar

| Aset | Status | Keterangan |
|---|---|---|
| `app/Modules/Modul2/Features/` | ✅ | Ditambahkan ke `main` lewat branch `docs/m2-build-tracker` (hanya `.gitkeep`) |
| `scripts/new-feature.ps1` | ⬜ | Belum ada di `main`; sudah ada di `chore/setup-modular-monolith` (commit `b0c4e02`, S-6.2). Lihat kendala di bawah |

**Perbedaan branch (1 Des 2026):** `main` belum memuat hasil Fase 6 Kelompok 4 (`scripts/`, `app/Modules/Modul1/`), yang saat ini ada di `chore/setup-modular-monolith`.

**Lingkungan lokal (1 Des 2026):** `composer install` dan `.env` (dari `.env.example` + `key:generate`) sudah disiapkan, sehingga Pest dan Pint bisa dijalankan. `php artisan route:list` belum dicek karena `Modul2ServiceProvider` belum ada.

**Kendala untuk K5-A2:** `scripts/new-feature.ps1` memakai `Set-Content -Encoding utf8NoBOM`, yang hanya didukung PowerShell 7+. Perintah `pwsh` tidak ditemukan di mesin pengembangan ini (Windows PowerShell 5.1). Pasang PowerShell 7 sebelum menjalankan skrip, atau minta Kelompok 4 menyesuaikan skripnya. Di PowerShell 5.1 skrip diperkirakan gagal di tengah jalan dan meninggalkan folder fitur tanpa `bindings.php`.

## Tahap A — Setup Modul 2

**K5-A2 (selesai 1 Des 2026, branch `chore/m2-kerangka-fitur`):** 8 fitur dibuat: `Submissions`, `Scheduling`, `Assessment`, `Signatures`, `Revisions`, `FinalGrades`, `Graduation`, `Progress`. Setiap fitur berisi `Http/{Controllers,Requests,Resources}`, `Livewire`, `Models`, `Policies`, `Services`, `Data`, `Views`, `routes` (masing-masing `.gitkeep`) dan `bindings.php` (`bind`, `file_access` kosong), ditambah `tests/Features/Modul2/<Fitur>/`. Karena `scripts/new-feature.ps1` belum ada di `main` dan PowerShell 7 tidak terpasang, struktur dibuat manual mengikuti skrip tersebut; isi `bindings.php` identik dengan keluaran skrip (dibandingkan dengan `Modul1/Features/Auth/bindings.php`). Cek: 8 folder fitur, 8 `bindings.php` (`php -l` lolos), 8 folder tes. Belum dimuat aplikasi sampai `Modul2ServiceProvider` (K5-A3, K5-A4).

| ID | Tugas | Penanda | Status |
|---|---|---|---|
| K5-A1 | Baca Panduan v4 bagian 5–8 dan Route API v3 bagian 17 | 🟢 | ⬜ |
| K5-A2 | Buat 8 fitur dengan `scripts/new-feature.ps1` | 🟢 | ✅ |
| K5-A3 | Buat `Modul2ServiceProvider` | 🟢 | ⬜ |
| K5-A4 | Aktifkan provider di `bootstrap/providers.php` | 🟢 | ⬜ |
| K5-A5 | Folder tes dan konfigurasi Pest Modul 2 | 🟢 | ⬜ |
| K5-A6 | Samakan `AssessmentStatusProvider` dengan Spesifikasi Kontrak §3.13 | 🟡 | ⬜ |
| K5-A7 | Daftarkan `AssessmentStatusProvider` asli | ⛔ | ⛔ |
| K5-A8 | Daftarkan `FileAccessResolver` Modul 2 | ⛔ | ⛔ |
| K5-A9 | Draf ERD tabel Modul 2 ke Kelompok 4 | 🟢 | ⬜ |
| K5-A10 | Konfirmasi tidak memakai spatie *teams* | 🟢 | ⬜ |
| K5-A11 | `CODEOWNERS` Modul 2 | ⛔ | ⛔ |

## Fitur Modul 2

### M06 — `Submissions`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F06.1 | Pengajuan sidang oleh mahasiswa | M | 🟡 | ⬜ |
| F06.2 | Gate kelayakan | M | ⛔ | ⛔ |
| F06.3 | Surat Pernyataan Siap Maju | M | 🟡 | ⬜ |
| F06.4 | Verifikasi berkas BAAF | M | 🟡 | ⬜ |
| F06.5 | Approval Koordinator | M | 🟡 | ⬜ |
| F06.6 | Tolak dan ajukan ulang | M | 🟢 | 🟡 |
| F06.7 | Riwayat dan daftar antrean | M | 🟡 | ⬜ |

**F06.6 (1 Des 2026, branch `feat/m2-submissions-tolak-ajukan-ulang`) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Status pengajuan + label Indonesia | `Submissions/Data/SubmissionStatus.php` | ✅ |
| Langkah rantai approval + rantai bawaan | `Submissions/Data/ApprovalStep.php` | ✅ |
| Riwayat perpindahan (dari, ke, langkah, catatan) | `Submissions/Data/SubmissionTransition.php` | ✅ |
| `reject` (catatan kosong = 422, bukan langkah berjalan = 409) dan `resubmit` (hanya dari `rejected`, kembali ke langkah pertama rantai) | `Submissions/Services/SubmissionWorkflow.php` | ✅ |
| Form Request `note` wajib (reject) dan opsional (resubmit) | `Submissions/Http/Requests/` | ✅ |
| Tes: 17 kasus lolos (`pest tests/Features/Modul2/Submissions`), Pint lolos | `tests/Features/Modul2/Submissions/SubmissionWorkflowTest.php` | ✅ |
| Model + tabel `assessment_submissions`, `submission_approvals` (simpan pelaku dan waktu) | — | ⛔ menunggu ERD (K5-A9) dan skema K4 |
| Route web/API, Controller, Policy `decideCurrentStep`/`resubmit` | — | ⛔ menunggu `Modul2ServiceProvider` (K5-A3/A4) dan `GroupAccessGate` |
| Gate ulang saat `resubmit` | — | ⛔ menunggu F06.2 (`ReadinessService`) |
| Rantai dari snapshot konfigurasi | — | ⛔ menunggu `ConfigurationReader`; sementara rantai bawaan atau parameter |
| UI Livewire | — | ⬜ menunggu desain |

### M07 — `Scheduling`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F07.1 | Penetapan Penguji 1/2 | M | ⛔ | ⛔ |
| F07.2 | Penyusunan jadwal sidang | M | 🟡 | ⬜ |
| F07.3 | Deteksi bentrok jadwal | M | 🟢 | ⬜ |
| F07.4 | Publikasi jadwal dan undangan | M | ⛔ | ⛔ |
| F07.5 | Ekspor SK Penguji | M | ⛔ | ⛔ |
| F07.6 | Ketersediaan dosen dan usulan slot | S | 🟢 | ⬜ |
| F07.7 | Jadwal ulang dan riwayat | S | 🟡 | ⬜ |
| F07.8 | Laporan beban penguji | S | ⛔ | ⛔ |

### M08 — `Assessment`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F08.1 | Akses berkas sidang | M | ⛔ | ⛔ |
| F08.2 | Daftar hadir | M | 🟢 | ⬜ |
| F08.3 | Lembar masukan penguji | M | 🟢 | ⬜ |
| F08.4 | Lembar nilai rubrik | M | 🟡 | ⬜ |
| F08.5 | Rekap nilai otomatis | M | 🟢 | ⬜ |
| F08.6 | Keputusan hasil sidang | M | 🟡 | ⬜ |
| F08.7 | Nilai bimbingan | M | 🟡 | ⬜ |
| F08.8 | Kunci nilai, hash, buka kunci | M | 🟢 | ⬜ |
| F08.9 | Sesi daring | S | 🟢 | ⬜ |

### F00.9 — `Signatures`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F00.9 | Tanda tangan digital dan verifikasi QR | M | 🟡 | ⬜ |

### M09 — `Revisions`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F09.1 | Daftar revisi dari keputusan final | M | 🟡 | ⬜ |
| F09.2 | Unggah revisi mahasiswa | M | ⛔ | ⛔ |
| F09.3 | Persetujuan penguji dan pembimbing | M | 🟢 | ⬜ |
| F09.4 | Pemantauan revisi terlambat | M | ⛔ | ⛔ |
| F09.5 | Perpanjangan tenggat revisi | S | 🟢 | ⬜ |

### M10 — `FinalGrades`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F10.1 | Nilai administrasi | M | 🟡 | ⬜ |
| F10.2 | Rekap nilai akhir | M | 🟢 | ⬜ |
| F10.3 | Konversi huruf dan klasifikasi lulus | M | 🟢 | ⬜ |
| F10.4 | Finalisasi dan publikasi nilai | M | 🟡 | ⬜ |
| F10.5 | Ekspor nilai untuk BAA | M | 🟡 | ⬜ |
| F10.6 | Banding nilai | S | 🟢 | ⬜ |

### M11 — `Graduation`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F11.1 | Unggah artefak akhir | M | ⛔ | ⛔ |
| F11.2 | Persetujuan artefak oleh pembimbing | M | 🟢 | ⬜ |
| F11.3 | Verifikasi artefak oleh BAAF | M | 🟢 | ⬜ |
| F11.4 | Surat kelulusan | M | ⛔ | ⛔ |
| F11.5 | Status siap yudisium | M | 🟡 | ⬜ |
| F11.6 | Serah terima arsip per periode | S | ⛔ | ⛔ |
| F11.7 | Repositori dan pencarian | S | 🟡 | ⬜ |

### M12 — `Progress`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F12.1 | Progres mahasiswa | M | ⛔ | ⛔ |
| F12.2 | Progres dosen | M | ⛔ | ⛔ |
| F12.3 | Progres Koordinator | M | ⛔ | ⛔ |
| F12.4 | Ekspor rekap TA | M | ⛔ | ⛔ |
| F12.5 | Peringatan dini | S | ⛔ | ⛔ |
| F12.6 | Statistik lintas periode | S | ⛔ | ⛔ |
| F12.7 | Kalender | S | ⛔ | ⛔ |

## Log

| Tanggal | Perubahan |
|---|---|
| 1 Des 2026 | Tracker dibuat. Aset `app/Modules/Modul2/Features/` ditambahkan di branch `docs/m2-build-tracker` dengan target `main` |
| 1 Des 2026 | K5-A2 selesai di branch `chore/m2-kerangka-fitur`: 8 fitur Modul 2 dan 8 folder tes dibuat (manual, mengikuti `new-feature.ps1`) |
| 1 Des 2026 | F06.6 🟡: logika tolak dan ajukan ulang + 17 tes lolos (branch `feat/m2-submissions-tolak-ajukan-ulang`); route, Policy, dan penyimpanan menunggu prasyarat |
