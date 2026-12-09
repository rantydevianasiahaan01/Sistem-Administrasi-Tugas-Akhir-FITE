# Build Tracker — Modul 2 (Kelompok 5)

Acuan: [build-plan-kel5.md](build-plan-kel5.md) (v1.1). Diperbarui: 5 Desember 2026.

Status: ✅ selesai · 🟡 berjalan · ⬜ belum · ⛔ terblokir

Penanda (dari build plan): 🟢 bisa sekarang · 🟡 sebagian · ⛔ terblokir. Penanda menunjukkan **kesiapan**, kolom Status menunjukkan **progres**.

## Ringkasan

| Bagian | Status | Catatan |
|---|---|---|
| Aset `app/Modules/Modul2/Features/` | ✅ | 7 folder aktif (folder `Signatures` perlu dihapus karena F00.9 dibuang di v2.0) |
| Tahap A (setup Modul 2) | 🟡 | 4 / 11 selesai (K5-A2, K5-A3, K5-A4, K5-A9 ✅; migrasi v2.1 `017` + uji constraint lolos di `ta_paperless_test`) |
| M06 `Submissions` | 🟡 | 0 / 6 selesai; `F06.5` (dulu F06.6) 🟡 (logika + 17 tes, perlu hapus langkah BAAF) |
| M07 `Scheduling` | ⬜ | 0 / 4 |
| M08 `Assessment` | 🟡 | 0 / 9 selesai; `F08.1`–`F08.9` 🟡 (halaman Ruang Ujian, Kunci Nilai, Daftar Hadir BAAF; tes v2.1 lolos); `F08.1` dikerjakan Manuel (PR #88) |
| M09 `Revisions` | 🟡 | 0 / 4 selesai; `F09.1`–`F09.4` 🟡 (logika, halaman, dan penjadwal pengingat/eskalasi; tes v2.1 lolos) |
| M10 `FinalGrades` | 🟡 | 0 / 6 selesai; `F10.1`–`F10.5` 🟡 (halaman Nilai Akhir Koordinator: nilai administrasi, rekap, nilai huruf, finalisasi, publikasi; halaman Nilai mahasiswa, ekspor Excel); `F10.6` belum |
| M11 `Graduation` | ⬜ | 0 / 5 |
| M12 `Progress` | 🟡 | 0 / 6 selesai; `F12.1` 🟡 (Dashboard Mahasiswa), `F12.3` + `F12.5` 🟡 (Dashboard Koordinator dengan peringatan dini), `F12.4` 🟡 (ekspor rekap TA & jadwal BAAF), `F12.6` 🟡 (Monitoring & Statistik); `F12.2` dibuat Manuel |
| **Total fitur** | 🟡 | **0 / 40 selesai · 19 fitur 🟡 (F06.5, F08.1, F08.2, F08.3, F08.4, F08.5, F08.6, F08.7, F08.8, F08.9, F09.1, F09.2, F09.3, F09.4, F10.1, F10.2, F10.3, F10.4, F10.5)** |

## Dampak revisi spesifikasi v2.0 (4 Des 2026)

Perubahan v2.1 (5 Des 2026, mengikuti desain Figma): 41 fitur (35 Must, 6 Should, 144 SP) setelah F09.5 dihapus; F08.2, F08.3, F08.6, F09.2, F09.4 berubah; ERD v2.1 memuat 28 tabel + 4 view.

Perubahan v2.2 (9 Des 2026): F08.10 dihapus dari lingkup; 40 fitur (35 Must, 5 Should, 141 SP). Kode dan tabel `online_sessions` dipertahankan karena tampilan tautan Zoom masih memakainya.

Spesifikasi Modul 2 resmi diperbarui dari 50 fitur (194 SP) menjadi **42 fitur (35 Must, 7 Should, 147 SP)** berdasarkan Pembagian Modul baru, PRD v2.0, ERD v2.0 (26 tabel + 4 view), SRS v3.0, dan Product Backlog (PB-B01–PB-B67).

- **10 fitur dihapus:** `F06.4` lama (verifikasi BAAF), `F07.1` lama (penetapan penguji → Modul 1), `F07.3` lama (deteksi bentrok), `F07.5` lama (SK Penguji), `F07.6` lama (ketersediaan dosen), `F07.8` lama (beban penguji → Modul 1), `F00.9` (`Signatures` tanda tangan digital & QR), `F11.3` lama (verifikasi artefak BAAF), `F11.6` lama (serah terima arsip), `F12.7` (kalender).
- **2 fitur baru:** `F07.1` (penyusunan jadwal hari & jam oleh Koordinator, 3 SP, Must) dan `F08.8` (penilaian proses pengujian dengan rubrik konfigurasi, 3 SP, Must).

### Dampak terhadap kode yang sudah ada di `main`

| Fitur (ID baru) | Berkas terkait | Dampak revisi v2.0 | Tindakan |
|---|---|---|---|
| `F06.5` *(dulu F06.6)* | `Submissions/Services/SubmissionWorkflow.php`, `ApprovalStep.php` | Langkah verifikasi BAAF dihapus; alur M06 tetap `Pembimbing → Koordinator` | Hapus kasus `Baaf` dari `ApprovalStep` & `defaultChain()` |
| `F08.6` | `Assessment/Services/AssessmentMinutesService.php`, `Assessment/Data/*` | Disederhanakan menjadi 3 kategori (`passed_without_revision`, `passed_with_revision`, `failed_retake`) oleh Ketua Sidang saja (tanpa saran otomatis & tanpa konfirmasi 4 dosen) | ✅ Selesai 4 Des 2026 (branch `fix/m2-assessment-berita-acara`) |
| `F08.9` *(dulu F08.8)* | `Assessment/Services/ScoreLockService.php`, `ScoreLockStatus.php` | Hash SHA-256 dihapus; ERD v2.0 memakai status `locked` + tabel `score_unlocks` | ✅ Selesai 4 Des 2026 (branch `fix/m2-assessment-kunci-nilai`) |
| `F09.3` | `Revisions/Data/RevisionStatus.php`, `RevisionApprovalService.php` | ERD v2.0 memakai enum `in_progress`, `returned`, `completed` | ✅ Selesai 5 Des 2026 (branch `fix/m2-revisions-status`) |
| `F08.5`, `F10.2`, `F10.3` | `ScoreCalculatorService`, `FinalGradeCalculator`, `GradeConverterService` | Selaras penuh dengan v2.0 (`F10.2` sudah fleksibel untuk komponen baru `examination` F08.8) | Tidak perlu ubah logika inti |
| Folder `Signatures` | `app/Modules/Modul2/Features/Signatures`, `tests/Features/Modul2/Signatures` | F00.9 dihapus dari cakupan | Hapus folder kerangka kosong |

## Aset dasar

| Aset | Status | Keterangan |
|---|---|---|
| `app/Modules/Modul2/Features/` | ✅ | 7 folder aktif (`Signatures` perlu dibersihkan) |
| `Modul2ServiceProvider` | ✅ | Aktif di `bootstrap/providers.php` (PR #32, masuk `main`) |
| `scripts/new-feature.ps1` | ✅ | Sudah di `main`; butuh PowerShell 7+ karena `-Encoding utf8NoBOM` |
| Kontrak publik Modul 1 + 14 Fake + `SampleData` | ✅ | Masuk `main` (PR #28, PR #29); `MODUL1_CONTRACTS=fake` aktif |
| Skema & seeder Modul 1 (Fase 10) + Auth Modul 1 | ✅ | Masuk `main` (PR #31); migrasi tabel Modul 2 menunggu serah-terima ERD v2.0 ke `schema/` K4 |

## Tahap A — Setup Modul 2

| ID | Tugas | Penanda | Status |
|---|---|---|---|
| K5-A1 | Baca Panduan v4 bagian 5–8 dan Route API v3 bagian 17 | 🟢 | ⬜ |
| K5-A2 | Buat kerangka folder fitur Modul 2 + folder tes | 🟢 | ✅ |
| K5-A3 | Buat `Modul2ServiceProvider` | 🟢 | ✅ |
| K5-A4 | Aktifkan provider di `bootstrap/providers.php` | 🟢 | ✅ |
| K5-A5 | Folder tes dan konfigurasi Pest Modul 2 | 🟢 | ⬜ |
| K5-A6 | Verifikasi `AssessmentStatusProvider` terhadap Spesifikasi Kontrak §3.13 | 🟡 | ⬜ |
| K5-A7 | Daftarkan `AssessmentStatusProvider` asli | ⛔ | ⛔ |
| K5-A8 | Daftarkan `FileAccessResolver` Modul 2 | ⛔ | ⛔ |
| K5-A9 | Serahkan ERD Modul 2 (`ERD-modul2.dbml`, kini v2.1: 28 tabel + 4 view) ke Kelompok 4 | 🟢 | ✅ |
| K5-A10 | Konfirmasi tidak memakai spatie *teams* | 🟢 | ⬜ |
| K5-A11 | `CODEOWNERS` Modul 2 | ⛔ | ⛔ |

## Fitur Modul 2 (40 fitur)

### M06 — `Submissions` (6 Must, 0 Should, 22 SP)

| ID | Fitur | Tingkat | SP | Penanda | Status |
|---|---|---|---|---|---|
| F06.1 | Pengajuan seminar/sidang sesuai tahap aktif | M | 5 | 🟡 | ⬜ |
| F06.2 | Gate otomatis dari API F05.9 | M | 5 | 🟡 | ⬜ |
| F06.3 | Persetujuan Layak/Siap Maju oleh pembimbing | M | 3 | 🟡 | ⬜ |
| F06.4 | Approval Koordinator *(dulu F06.5)* | M | 3 | 🟡 | ⬜ |
| F06.5 | Penolakan dengan catatan & pengajuan ulang *(dulu F06.6)* | M | 3 | 🟢 | 🟡 |
| F06.6 | Pelacakan status pengajuan *(dulu F06.7)* | M | 3 | 🟡 | ⬜ |

**F06.5 *(dulu F06.6)* (1 Des 2026, masuk `main`) — 🟡 logika selesai (perlu penyesuaian v2.0):**

| Bagian | Berkas | Status |
|---|---|---|
| Status pengajuan, langkah approval, riwayat perpindahan, `SubmissionWorkflow` (`reject`/`resubmit`), Form Request, 17 tes Pest | `Submissions/Data/*`, `Submissions/Services/SubmissionWorkflow.php`, `Submissions/Http/Requests/*`, `tests/Features/Modul2/Submissions/SubmissionWorkflowTest.php` | ✅ |
| Penyesuaian v2.0: hapus langkah `Baaf` (alur tetap `Pembimbing → Koordinator`) | `Submissions/Data/ApprovalStep.php`, `SubmissionWorkflow.php` | ⬜ |
| Model `assessment_submissions` & `submission_approvals`, route, Policy, gate ulang F06.2 | — | ⛔ menunggu migrasi `schema/` K4 |

### M07 — `Scheduling` (3 Must, 1 Should, 12 SP)

| ID | Fitur | Tingkat | SP | Penanda | Status |
|---|---|---|---|---|---|
| F07.1 | Penyusunan jadwal (hari dan jam) oleh Koordinator *(BARU)* | M | 3 | 🟢 | ⬜ |
| F07.2 | Penetapan ruangan dan tautan daring | M | 3 | 🟡 | ⬜ |
| F07.3 | Publikasi ruangan, tautan zoom, & undangan jadwal *(dulu F07.4)* | M | 3 | 🟡 | ⬜ |
| F07.4 | Penjadwalan ulang dengan alasan dan riwayat *(dulu F07.7)* | S | 3 | 🟢 | ⬜ |

### M08 — `Assessment` (9 Must, 0 Should, 32 SP)

| ID | Fitur | Tingkat | SP | Penanda | Status |
|---|---|---|---|---|---|
| F08.1 | Akses berkas sidang | M | 2 | 🟡 | 🟡 |
| F08.2 | Daftar hadir (unggah dari templat) | M | 3 | 🟢 | 🟡 |
| F08.3 | Lembar masukan per kelompok + file feedback | M | 3 | 🟢 | 🟡 |
| F08.4 | Form penilaian berbasis rubrik | M | 5 | 🟡 | 🟡 |
| F08.5 | Hitung nilai otomatis | M | 5 | 🟢 | 🟡 |
| F08.6 | Berita acara dan keputusan hasil (unggah + konfirmasi dosen) | M | 5 | 🟢 | 🟡 |
| F08.7 | Penilaian proses pembimbingan | M | 3 | 🟡 | 🟡 |
| F08.8 | Penilaian proses pengujian *(BARU)* | M | 3 | 🟢 | 🟡 |
| F08.9 | Kunci nilai & buka kunci oleh Koordinator *(dulu F08.8)* | M | 3 | 🟢 | 🟡 |

**F08.5 (3 Des 2026, PR #40 masuk `main`) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| DTO butir rubrik/hasil penilai/komponen/nilai sementara, `ScoreCalculatorService`, 18 tes Pest | `Assessment/Data/*`, `Assessment/Services/ScoreCalculatorService.php`, `tests/Features/Modul2/Assessment/ScoreCalculatorServiceTest.php` | ✅ |
| Integrasi dengan `score_sheets`, `score_items` | `Assessment/Services/ScoreRecapWorkspace.php` | ✅ 6 Des 2026 (PR #83), lihat baris F08.5 di atas |

**F08.6 (5 Des 2026, PR #64 masuk `main`) — 🟡 logika v2.1 selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Enum `AssessmentOutcome`, `MinutesConfirmerRole`, DTO `MinutesSubmission`, `MinutesConfirmation`, `MinutesConfirmationOutcome`, `AssessmentDecision`, `AssessmentMinutesService::submit()/confirm()`, `SubmitAssessmentMinutesRequest`, 9 tes Pest (41 assertion) | `Assessment/Data/*`, `Assessment/Services/AssessmentMinutesService.php`, `Assessment/Http/Requests/SubmitAssessmentMinutesRequest.php`, `tests/Features/Modul2/Assessment/AssessmentMinutesServiceTest.php` | ✅ |
| Model terpasang; tab Keputusan & berita acara pada Ruang Ujian `/ruang-ujian/{jadwal}?tab=keputusan` (prasyarat daftar hadir + 4 lembar feedback, unduh templat, unggah PDF/JPG/PNG + pilih hasil dengan nomor otomatis, unggah ulang = versi baru, tabel konfirmasi, tombol konfirmasi; konfirmasi terakhir menetapkan `assessment_results`) sesuai Figma 107:461, 108:533, 118:993, 118:2957, 120:2377; resolver `MinutesFileAccess`; 13 tes Pest | `Assessment/Livewire/ExamRoomPage.php`, `Assessment/Services/ExamRoomWorkspace.php`, `Assessment/Services/MinutesFileAccess.php`, `Assessment/Views/livewire/partials/tab-keputusan.blade.php`, `tests/Features/Modul2/Assessment/ExamRoomMinutesTest.php` | ✅ |
| Efek lanjutan keputusan: status ke Modul 1, templat Word resmi | — | ⬜ buka revisi (F09.1) & notifikasi sudah;  templat `Template_Berita_Acara.pdf` masih placeholder (BR-25) |

**F08.8 + F08.4 (6 Des 2026) — 🟡 form rubrik penguji (fullstack):**

Desain Figma menyatukan keduanya pada satu kartu "Form penilaian rubrik" di tab Pelaksanaan & penilaian untuk Sidang TA-I/TA-II (M08 › `119:1331`, `120:1862`, `120:2583`). Form pembimbing (F08.7) menyusul pada PR berikutnya.

| Bagian | Berkas | Status |
|---|---|---|
| Kolom `score_items.evidence` (Fakta/bukti pengamatan) | `schema/migrations/20261206000018-m08-fakta-butir-nilai.js` | ✅ (migrasi dev + test dijalankan) |
| `ExamScoreWorkspace`: rubrik dari komponen anak konfigurasi prodi, nilai 0–100 + fakta wajib per butir per mahasiswa, hitung lewat `ScoreCalculatorService`, kirim = kunci (`ScoreLockService`, tanpa hash sesuai PRD v2.1), satu transaksi, lembar terkunci ditolak | `Assessment/Services/ExamScoreWorkspace.php` | ✅ |
| Kartu form rubrik (`form-rubrik.blade.php`), total nilai sidang langsung, "Isi contoh (demo)", `?demo=reset` | `Assessment/Views/livewire/partials/form-rubrik.blade.php`, `Assessment/Livewire/ExamRoomPage.php` | 🟡 teks hash SHA-256 di Figma diganti sesuai PRD |
| 9 tes Pest (`ExamRoomScoreTest`), seeder demo butir A/B1/B2/C | `tests/Features/Modul2/Assessment/ExamRoomScoreTest.php`, `database/seeders/Modul2ExamRoomDemoSeeder.php` | ✅ |
| **F08.7 (6 Des 2026):** pembimbing mengisi dua bagian pada kartu yang sama, NS (porsi pembimbing) dan NB (Nilai Bimbingan: komponen penanggung jawab pembimbing), satu kirim mengunci keduanya (`score_sheets.component` = `defense` dan `supervision`); kartu "Data proses pembimbingan dari Modul 1" (bimbingan valid dari MoM disetujui yang dihadiri, LA MoM dari `guidance_forms`); 5 tes tambahan | `Assessment/Services/ExamScoreWorkspace.php`, `Assessment/Views/livewire/partials/data-bimbingan.blade.php`, `form-rubrik.blade.php` | 🟡 data bimbingan dibaca langsung dari tabel M04 (pembaca kontrak Modul 1 belum ada) |
| **F08.5 (6 Des 2026):** kartu "Rekap nilai sementara (informasi bagi panitia)" pada tab Keputusan & berita acara (Figma `114:639`, `114:868`): status nilai terkunci tiap dosen, NS (porsi pembimbing + penguji), NB (rata-rata pembimbing), dan nilai sementara berbobot; dosen yang belum kirim tampil "Belum dinilai" bukan 0; berita acara dikirim setelah semua nilai terkunci; 4 tes | `Assessment/Services/ScoreRecapWorkspace.php` (memakai `ScoreCalculatorService`), `partials/tab-keputusan.blade.php`, `tests/Features/Modul2/Assessment/ExamRoomRecapTest.php` | 🟡 porsi "supervisor" pada konfigurasi dianggap per pembimbing |
| **F08.9 (6 Des 2026):** halaman Koordinator TA `/kunci-nilai` (Figma `121:1835`, `121:2020`): daftar nilai terkunci per penilai (tahap, penilai, nama, status, waktu kunci), dialog buka kunci dengan alasan wajib; buka kunci membuka semua lembar penilai pada jadwal itu, mencatat `score_unlocks` + `decision_history`, memberi tahu penilai; penilai melihat nilai lamanya terisi untuk diperbaiki lalu kirim ulang; berita acara tertahan selama ada nilai dibuka; ditolak bila bukan Koordinator prodi atau sidang sudah ditutup keputusan; menu "Kunci Nilai" di sidebar Koordinator; 7 tes | `Assessment/Services/ScoreUnlockWorkspace.php` (memakai `ScoreLockService`), `Assessment/Livewire/ScoreLockPage.php`, `Assessment/routes/web.php`, `config/modul1.php` | 🟡 kolom Hash dan teks SHA-256 di Figma dihilangkan sesuai PRD v2.1; kolom Tahap memuat kode kelompok |
| Butir rubrik dikonfigurasi lewat M01 | — | ⬜ |

**F08.2 (5 Des 2026, PR #65 masuk `main`) — 🟡 logika v2.1 selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| DTO `AttendanceSheet`, `AttendanceSheetService::upload()/latest()`, `UploadAttendanceSheetRequest` (PDF/JPG/PNG maks 10 MB), 4 tes Pest (16 assertion) | `Assessment/Data/AttendanceSheet.php`, `Assessment/Services/AttendanceSheetService.php`, `Assessment/Http/Requests/UploadAttendanceSheetRequest.php`, `tests/Features/Modul2/Assessment/AttendanceSheetServiceTest.php` | ✅ |
| Model `attendance_sheets` terpasang; halaman Ruang Ujian tab Daftar hadir `/ruang-ujian/{jadwal}` (unduh templat, unggah, unggah ulang, tinjau; dosen lain melihat kiriman terbaru) sesuai Figma 106:450, 106:595, 118:2596; resolver hak berkas `AttendanceFileAccess`; 13 tes Pest | `Assessment/Livewire/ExamRoomPage.php`, `Assessment/Services/ExamRoomWorkspace.php`, `Assessment/Services/AttendanceFileAccess.php`, `Assessment/Views/`, `tests/Features/Modul2/Assessment/ExamRoomPageTest.php` | ✅ |
| Templat daftar hadir resmi (Word dari tim) | Templat resmi Word per tahap (`public/templates/modul2/02__DaH-*.docx`, dipetakan `TemplateDokumenAsesmen`) | ✅ 9 Des 2026 templat resmi prodi terpasang untuk 4 tahap (BR-25); Policy khusus belum (otorisasi di komponen) |

**F08.3 (5 Des 2026, PR #66 masuk `main`) — 🟡 logika v2.1 selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Enum `FeedbackSheetStatus`, DTO `FeedbackSheet`, `FeedbackSheetService::saveDraft()/submit()/latestSubmittedPerLecturer()`, `SubmitFeedbackSheetRequest` (PDF/DOCX maks 10 MB), 6 tes Pest (20 assertion) | `Assessment/Data/FeedbackSheet*.php`, `Assessment/Services/FeedbackSheetService.php`, `Assessment/Http/Requests/SubmitFeedbackSheetRequest.php`, `tests/Features/Modul2/Assessment/FeedbackSheetServiceTest.php` | ✅ |
| Model `feedback_sheets` terpasang; tab Pelaksanaan & masukan pada Ruang Ujian `/ruang-ujian/{jadwal}?tab=pelaksanaan` (unduh templat, unggah PDF/DOCX, unggah ulang = versi baru, tabel kiriman dosen lain) sesuai Figma 106:736, 117:941, 118:2712, 120:2171; resolver hak berkas `FeedbackFileAccess` (dosen, mahasiswa kelompok, BAAF); 9 tes Pest | `Assessment/Livewire/ExamRoomPage.php`, `Assessment/Services/ExamRoomWorkspace.php`, `Assessment/Services/FeedbackFileAccess.php`, `Assessment/Views/livewire/partials/tab-feedback.blade.php`, `tests/Features/Modul2/Assessment/ExamRoomFeedbackTest.php` | ✅ |
| Templat lembar feedback resmi (Word dari tim) | Templat resmi Word per tahap (`03__Feedback-Pembimbing-*.docx`, `04__Feedback-Penguji-*.docx`; satu berkas penguji memuat lembar Ketua dan Anggota) | ✅ 9 Des 2026 templat resmi terpasang untuk 4 tahap (BR-25); isi masukan berupa teks belum ada di halaman (hanya berkas, sesuai Figma) |

**F08.9 *(dulu F08.8)* (3 Des 2026, PR #35 masuk `main`) — 🟡 logika selesai (perlu penyesuaian v2.0):**

| Bagian | Berkas | Status |
|---|---|---|
| DTO & `ScoreLockService`, `UnlockScoreRequest`, 14 tes Pest (AC-F08.9-01 s.d. -04) | `Assessment/Data/ScoreLock*.php`, `Assessment/Data/ScoreUnlockRecord.php`, `Assessment/Services/ScoreLockService.php`, `Assessment/Http/Requests/UnlockScoreRequest.php`, `tests/Features/Modul2/Assessment/ScoreLockServiceTest.php` | ✅ |
| Penyesuaian v2.0 (4 Des 2026): hash SHA-256 & `Integrity*` dihapus, status `submitted` → `locked`, parameter payload/`acting_as`/`grant_id` dihapus, entri riwayat `{at, by, action, note, from, to}` sesuai ERD | `ScoreLockService.php`, `ScoreLockStatus.php`, `ScoreLockRecord.php`, `ScoreUnlockRecord.php` | ✅ |
| Pembatasan "hanya Koordinator TA" (AC-F08.9-05) | `Assessment/Services/ScoreUnlockWorkspace.php`, `Assessment/Livewire/ScoreLockPage.php` | 🟡 dicek langsung lewat `isCoordinatorOf`; kelas Policy terpisah belum dibuat |
| Model `score_sheets`/`score_unlocks`, route `/kunci-nilai`, halaman Kunci Nilai Koordinator (6 Des 2026, PR #84) | `Assessment/Models/*`, `Assessment/routes/web.php`, `Assessment/Livewire/ScoreLockPage.php` | ✅ lihat rincian pada bagian F08.8 + F08.4 |

**F08.1 (7 Des 2026, PR #88, dikerjakan Manuel) — 🟡:**

| Bagian | Berkas | Status |
|---|---|---|
| Tab "Berkas sidang" pada Ruang Ujian (pratinjau read-only berkas pengajuan untuk pembimbing dan penguji, penghitung pratinjau, jejak audit), resolver hak akses `SubmissionFileAccess`, 5 tes Pest (AC-F08.1-01, -02) | `Assessment/Services/ExamDefenseFilesService.php`, `Assessment/Views/livewire/partials/tab-berkas.blade.php`, `Submissions/Services/SubmissionFileAccess.php`, `tests/Features/Modul2/Assessment/ExamRoomDefenseFilesTest.php` | ✅ |
| AC-F08.1-03 (9 Des 2026, branch `fix/m2-berkas-sidang-kunci-jadwal`): tab Berkas sidang terkunci dan pratinjau ditolak selama jadwal belum berstatus `published`; 2 tes fake + 1 tes PostgreSQL (`ExamRoomBerkasJadwalTest`) | `Assessment/Services/ExamDefenseFilesService.php` (`scheduleOpen`), `Assessment/Services/ExamRoomWorkspace.php`, `Assessment/Views/livewire/partials/tab-berkas.blade.php`, `tests/Features/Modul2/Assessment/ExamRoomBerkasJadwalTest.php` | ✅ |

**F08.10 — dihapus dari lingkup (PRD v2.2, 9 Des 2026); kode berikut dari 8 Des 2026 (branch `feat/m2-assessment-sidang-daring`) dipertahankan karena bagian lain bergantung padanya:**

| Bagian | Berkas | Status |
|---|---|---|
| Aturan tautan rekaman (`OnlineSessionService::prepareRecording()`: URL http/https valid, maks 500, hanya setelah tanggal pelaksanaan, hanya untuk jadwal bertautan Zoom), 11 tes Pest (AC-F08.10-02, -03) | `Assessment/Services/OnlineSessionService.php`, `tests/Features/Modul2/Assessment/OnlineSessionServiceTest.php` | ✅ |
| Halaman BAAF `/daftar-hadir` (Figma M08 › 121:2260): jadwal terbit, kiriman daftar hadir terakhir + Pratinjau; bagian "Pelaksanaan daring" menampilkan tautan Zoom dan mengelola tautan rekaman (`online_sessions`), notifikasi ke mahasiswa, pembimbing, dan penguji | `Assessment/Livewire/AttendanceOverviewPage.php`, `Assessment/Services/OnlineSessionWorkspace.php`, `Assessment/Views/livewire/attendance-overview-page.blade.php` | ✅ 🟡 bagian "Pelaksanaan daring" belum ada frame Figma |
| Tampilan bagi pihak terkait (AC-F08.10-01): kartu "Sidang daring" pada Ruang Ujian dosen dan halaman `/sidang-daring/{jadwal}` untuk mahasiswa, pembimbing, penguji, Koordinator prodi, dan BAAF; 10 tes Pest pada PostgreSQL | `Assessment/Livewire/OnlineSessionPage.php`, `Assessment/Views/livewire/online-session-page.blade.php`, `Assessment/Views/livewire/partials/tautan-daring.blade.php`, `Assessment/Livewire/ExamRoomPage.php`, `tests/Features/Modul2/Assessment/OnlineSessionPagesTest.php` | ✅ 🟡 halaman `/sidang-daring` belum ada frame Figma |
| Pengisian dan pembaruan tautan Zoom oleh BAAF: mengikuti desain, berada di menu "Ruang & Tautan Zoom" (F07.2, Manuel; Figma M07 › 97:1285), bukan di F08.10. Tautan dibaca dari `assessment_schedules.meeting_url` | — | ⛔ menunggu F07.2 |
| Tautan masuk ke `/daftar-hadir` dari "Ruang & Tautan Zoom" dan ke `/sidang-daring/{jadwal}` dari halaman Jadwal mahasiswa (keduanya halaman F07, masih prototipe); `/daftar-hadir` tidak punya menu sidebar sesuai desain | — | ⬜ |

### M09 — `Revisions` (4 Must, 0 Should, 16 SP)

| ID | Fitur | Tingkat | SP | Penanda | Status |
|---|---|---|---|---|---|
| F09.1 | Daftar revisi wajib otomatis dari file feedback | M | 3 | 🟡 | 🟡 |
| F09.2 | Unggah dokumen revisi disertai tanggapan per lembar | M | 3 | 🟡 | 🟡 |
| F09.3 | Approval revisi oleh penguji dan pembimbing | M | 5 | 🟢 | 🟡 |
| F09.4 | Tenggat oleh Ketua Sidang, pengingat, & eskalasi | M | 5 | 🟡 | 🟡 |

**F09.1 (5 Des 2026, PR #67 masuk `main`) — 🟡 logika v2.1 selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| DTO `RevisionRecord`, `RevisionListService::openFromDecision()/activeFeedbackSheets()`, 4 tes Pest (13 assertion) | `Revisions/Data/RevisionRecord.php`, `Revisions/Services/RevisionListService.php`, `tests/Features/Modul2/Revisions/RevisionListServiceTest.php` | ✅ |
| Pemicu otomatis dari F08.6: konfirmasi terakhir berita acara "Lulus Dengan Perbaikan" membuat `revisions` (status berjalan, tenggat kosong) dari lembar feedback terkirim, idempoten, notifikasi ke mahasiswa & Ketua Sidang; tab Revisi pada Ruang Ujian `/ruang-ujian/{jadwal}?tab=revisi`; 7 tes Pest (`RevisionOpenFromDecisionTest`) | `Revisions/Services/RevisionWorkspace.php`, `Assessment/Livewire/ExamRoomPage.php`, `Assessment/Views/livewire/partials/tab-revisi.blade.php` | 🟡 tampilan tab Revisi belum ada frame Figma |

**F09.3 (3 Des 2026, PR #43) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Enum & DTO revisi, `RevisionApprovalService`, Form Request (`ApproveRevisionRequest`, `RequestRevisionChangesRequest`), 13 tes Pest | `Revisions/Data/*`, `Revisions/Services/RevisionApprovalService.php`, `Revisions/Http/Requests/*`, `tests/Features/Modul2/Revisions/RevisionApprovalServiceTest.php` | ✅ |
| Halaman dosen `/persetujuan-revisi` (daftar menunggu dan riwayat, tinjau berkas dan tanggapan, setujui atau kembalikan dengan catatan), penyimpanan `revision_approvals`, tanda jumlah pada sidebar dosen, 7 tes Pest pada PostgreSQL (branch `feat/m2-revisions-persetujuan-dosen`; belum ada frame Figma, mengikuti pola halaman Persetujuan Pembimbing 1) | `Revisions/Livewire/LecturerRevisionApprovalPage.php`, `Revisions/Views/livewire/lecturer-revision-approval-page.blade.php`, `tests/Features/Modul2/Revisions/LecturerRevisionApprovalPageTest.php` | ✅ |
| Policy terpisah, notifikasi ke mahasiswa saat dikembalikan | — | ⬜ |

**F09.2 (6 Des 2026, branch `feat/m2-revisions-unggah-tanggapan`) — 🟡 logika v2.1 selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| DTO `RevisionResponse`/`RevisionSubmissionRecord`/`RevisionSubmissionResult`, `RevisionSubmissionService::submit()`, `SubmitRevisionRequest` (PDF maks 10 MB), 12 tes Pest (AC-F09.2-01 s.d. -05) | `Revisions/Data/*`, `Revisions/Services/RevisionSubmissionService.php`, `Revisions/Http/Requests/SubmitRevisionRequest.php`, `tests/Features/Modul2/Revisions/RevisionSubmissionServiceTest.php` | ✅ |
| Halaman mahasiswa `/revisi` sesuai Figma, route, tanda pada menu Revisi (PR #71) | `Revisions/Livewire/StudentRevisionPage.php`, `Revisions/Views/*` | ✅ |
| Penyimpanan ke PostgreSQL lewat model Eloquent (kiriman, tanggapan, berkas via `FileStorageService`), pembaca data `RevisionWorkspace`, seeder data contoh `Modul2RevisionDemoSeeder`, 10 tes Pest pada PostgreSQL (branch `feat/m2-revisions-simpan-database`) | `Revisions/Services/RevisionWorkspace.php`, `database/seeders/Modul2RevisionDemoSeeder.php`, `tests/Features/Modul2/Revisions/StudentRevisionPageTest.php` | ✅ |
| Policy mahasiswa terpisah, pembukaan berkas PDF (`FileAccessResolver`, K5-A8), pembentukan revisi otomatis dari F08.6 (F09.1) | — | ⬜ |

**F09.4 (5 Des 2026, branch `feat/m2-revisions-tenggat-eskalasi`) — 🟡 logika v2.1 selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Enum `RevisionNotificationType`/`Status`, DTO `RevisionNotificationRecord`/`RevisionDueDateResult`/`DeadlineEvaluationResult`, `RevisionDeadlineService::setDueDate()/evaluate()/recordNotificationAttempt()`, `SetRevisionDueDateRequest`, 10 tes Pest (37 assertion) | `Revisions/Data/*`, `Revisions/Services/RevisionDeadlineService.php`, `Revisions/Http/Requests/SetRevisionDueDateRequest.php`, `tests/Features/Modul2/Revisions/RevisionDeadlineServiceTest.php` | ✅ |
| Penetapan dan perubahan tenggat oleh Ketua Sidang pada halaman dosen `/persetujuan-revisi` (kartu Tenggat revisi, kolom Tenggat di daftar), tersimpan ke `revisions` beserta riwayat, notifikasi ke mahasiswa lewat `NotificationService`, 3 tes Pest pada PostgreSQL (branch `feat/m2-revisions-tenggat-ketua-sidang`) | `Revisions/Livewire/LecturerRevisionApprovalPage.php`, `Revisions/Views/livewire/lecturer-revision-approval-page.blade.php`, `tests/Features/Modul2/Revisions/LecturerRevisionApprovalPageTest.php` | ✅ |
| Pemeriksaan harian tenggat (6 Des 2026, branch `feat/m2-revisions-pengingat-eskalasi`): `RevisionDeadlineRunner` membaca revisi berjalan dari PostgreSQL, mengirim pengingat ke mahasiswa dan eskalasi ke Ketua Sidang lewat `NotificationService`, mencatat ke `revision_notifications` (gagal dicatat `failed` lalu dicoba lagi, yang terkirim tidak ganda); perintah `m2:revisions-check-deadlines` dijadwalkan harian 07:00 WIB; halaman `/persetujuan-revisi` memuat tanda "Lewat tenggat" dan kartu riwayat pengingat/eskalasi; 9 tes Pest (AC-F09.4-02 s.d. -05, -08) | `Revisions/Services/RevisionDeadlineRunner.php`, `Revisions/Console/CheckRevisionDeadlines.php`, `Revisions/bindings.php`, `routes/console.php`, `Revisions/Services/RevisionWorkspace.php`, `tests/Features/Modul2/Revisions/RevisionDeadlineRunnerTest.php` | ✅ 🟡 tampilan riwayat belum ada frame Figma |
| Policy Ketua Sidang terpisah (otorisasi masih lewat peran lembar masukan), notifikasi kegagalan ke admin | — | ⬜ |

### M10 — `FinalGrades` (5 Must, 1 Should, 19 SP)

| ID | Fitur | Tingkat | SP | Penanda | Status |
|---|---|---|---|---|---|
| F10.1 | Input nilai administrasi oleh Koordinator | M | 3 | 🟢 | 🟡 |
| F10.2 | Rekap nilai akhir TA-I dan TA-II sesuai bobot prodi | M | 5 | 🟢 | 🟡 |
| F10.3 | Konversi angka ke huruf sesuai skala prodi | M | 2 | 🟢 | 🟡 |
| F10.4 | Finalisasi dan publikasi nilai | M | 3 | 🟢 | 🟡 |
| F10.5 | Ekspor nilai ke Excel (khusus Koordinator) | M | 3 | 🟢 | 🟡 |
| F10.6 | Pengajuan sanggahan nilai | S | 3 | 🟢 | ⬜ |

**F10.1 (7 Des 2026, branch `feat/m2-finalgrades-nilai-administrasi`) — 🟡 logika + halaman selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Aturan input (`AdministrationScoreService::prepare()`: skor 0–100 wajib per mahasiswa, catatan maks 500, ditolak bila kegiatan terakhir belum selesai, rubrik belum dikonfigurasi, atau nilai akhir sudah difinalisasi), DTO `AdministrationScoreEntry`, 11 tes Pest (AC-F10.1-01 s.d. -03) | `FinalGrades/Services/AdministrationScoreService.php`, `FinalGrades/Data/AdministrationScoreEntry.php`, `tests/Features/Modul2/FinalGrades/AdministrationScoreServiceTest.php` | ✅ |
| Halaman Koordinator `/nilai-akhir` (daftar kelompok, kemajuan asesmen, status nilai; Figma M10 › 142:64) dan `/nilai-akhir/{kode}` (kemajuan kelompok, form nilai administrasi TA-I & TA-II, komponen sidang NS/NB dari F08.5; Figma 143:76, 143:400), tersimpan ke `administration_scores`, 13 tes Pest pada PostgreSQL. Menggantikan dua halaman prototipe Kelompok 4 | `FinalGrades/Services/FinalGradeWorkspace.php`, `FinalGrades/Livewire/FinalGradeIndexPage.php`, `FinalGrades/Livewire/FinalGradeGroupPage.php`, `FinalGrades/Views/*`, `FinalGrades/routes/web.php`, `tests/Features/Modul2/FinalGrades/FinalGradePagesTest.php` | ✅ |
| Kolom `administration_scores.note` (kolom "Catatan alasan" pada desain) | `schema/migrations/20261207000019-m10-catatan-nilai-administrasi.js`, `docs/ERD-modul2.md` | ✅ perlu `bun run db:migrate` |
| Data contoh: komponen administrasi (bobot 15) + keputusan contoh Sidang TA-II, dan seeder pembatalnya | `database/seeders/Modul2FinalGradeDemoSeeder.php`, `database/seeders/Modul2FinalGradeDemoResetSeeder.php` | ✅ |
| Beda dari desain, mengikuti PRD/ERD: nilai tidak dikunci saat disimpan (dapat diubah sampai finalisasi, AC-F10.1-03), sehingga tombol berbunyi "Simpan nilai administrasi" dan ada tautan "Ubah" | — | 🟡 perlu konfirmasi tim |
| Kartu "3 · Finalisasi & publikasi" baru kerangka (F10.4; kartu 2 sudah terisi lewat F10.2/F10.3); lencana menu "Nilai Akhir" (`FinalGradeWorkspace::readyCount()` sudah tersedia untuk `MenuBadgeCounter` Kelompok 4); Policy terpisah | — | ⬜ |

**F10.2 (3 Des 2026, PR #38 masuk `main`) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Enum fase & DTO komponen, `FinalGradeCalculator`, 13 tes Pest (mendukung komponen baru `examination` F08.8) | `FinalGrades/Data/*`, `FinalGrades/Services/FinalGradeCalculator.php`, `tests/Features/Modul2/FinalGrades/FinalGradeCalculatorTest.php` | ✅ |
| Rekap pada halaman `/nilai-akhir/{kode}` (7 Des 2026, branch `feat/m2-finalgrades-rekap-nilai-huruf`): kartu "2 · Rekap nilai akhir & nilai huruf" (Figma M10 › 143:755) menghitung nilai akhir per fase dari komponen berbobot konfigurasi prodi (komponen penguji = NS, pembimbing = NB, Koordinator = nilai administrasi), menyebut komponen yang kurang (AC-F10.2-02), rincian asal angka lewat "Telusuri", dan menyimpan draf ke `final_grades` setiap nilai administrasi disimpan; status daftar "Siap difinalisasi"; 6 tes Pest pada PostgreSQL | `FinalGrades/Services/FinalGradeWorkspace.php` (`gradeRecap()`, `syncDraftGrades()`), `FinalGrades/Livewire/FinalGradeGroupPage.php`, `FinalGrades/Views/livewire/final-grade-group-page.blade.php`, `tests/Features/Modul2/FinalGrades/FinalGradeRecapTest.php` | ✅ 🟡 rincian "Telusuri" belum ada frame Figma |
| Policy Koordinator terpisah; komponen proses pengujian (`examination`) belum ada di konfigurasi prodi | — | ⬜ |

**F10.3 (3 Des 2026, PR #37 masuk `main`) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Status penilaian & DTO konversi, `GradeConverterService`, 23 tes Pest | `FinalGrades/Data/*`, `FinalGrades/Services/GradeConverterService.php`, `tests/Features/Modul2/FinalGrades/GradeConverterServiceTest.php` | ✅ |
| Integrasi (7 Des 2026, satu PR dengan F10.2): skala dibaca dari `grade_scales` prodi dan periode kelompok, huruf tampil di kolom "Huruf" dan tersimpan di `final_grades.letter`; perubahan skala langsung berlaku (AC-F10.3-02) | `FinalGrades/Services/FinalGradeWorkspace.php`, `tests/Features/Modul2/FinalGrades/FinalGradeRecapTest.php` | ✅ |

**F10.4 (8 Des 2026, branch `feat/m2-finalgrades-finalisasi-publikasi`) — 🟡 logika + halaman selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Aturan (`FinalGradePublicationService`: finalisasi ditolak dengan menyebut semua syarat yang kurang; publikasi hanya untuk nilai yang sudah difinalisasi), 6 tes Pest (AC-F10.4-01, -03) | `FinalGrades/Services/FinalGradePublicationService.php`, `tests/Features/Modul2/FinalGrades/FinalGradePublicationServiceTest.php` | ✅ |
| Kartu "3 · Finalisasi & publikasi" pada `/nilai-akhir/{kode}` (Figma M10 › 143:1111, 143:1429, 143:2098, 143:2485): dialog konfirmasi, `final_grades` draf → `finalized` → `published` beserta riwayat, angka dan grade dibekukan setelah finalisasi, nilai administrasi terkunci, notifikasi ke mahasiswa saat publikasi; status daftar "Difinalisasi" dan "Dipublikasikan" | `FinalGrades/Services/FinalGradeWorkspace.php` (`finalize()`, `publish()`), `FinalGrades/Livewire/FinalGradeGroupPage.php`, `FinalGrades/Views/livewire/final-grade-group-page.blade.php` | ✅ |
| Halaman mahasiswa `/nilai-saya` (Figma 143:3077, 143:3190): "Menu terkunci" sampai nilai dipublikasikan, lalu nilai akhir dan grade tiap fase beserta batas lulus (AC-F10.4-02); menggantikan halaman prototipe Kelompok 4; 7 tes Pest pada PostgreSQL | `FinalGrades/Livewire/StudentFinalGradePage.php`, `FinalGrades/Views/livewire/student-final-grade-page.blade.php`, `tests/Features/Modul2/FinalGrades/FinalGradePublicationTest.php` | ✅ |
| Tidak mengikuti desain, sesuai PRD/ERD v2.1: hash integritas, rekap nilai PDF, tanda tangan digital dengan PIN, dan kartu "Integritas nilai" mahasiswa | — | ✅ keputusan tim 5 Des 2026 |
| Fase yang punya komponen nilai tetapi tidak punya kegiatan sidang pada konfigurasi prodi tidak direkap (diberi keterangan), sehingga fase lain tetap dapat difinalisasi | `FinalGrades/Services/FinalGradeWorkspace.php` (`gradeRecap()`) | 🟡 perlu konfirmasi tim |
| Tombol "Ekspor Excel untuk BAA" (F10.5); ikon gembok pada menu "Nilai" mahasiswa sebelum publikasi (menu milik Kelompok 4); pembatalan finalisasi; Policy terpisah | — | ⬜ |

**F10.5 (8 Des 2026, branch `feat/m2-finalgrades-ekspor-excel`) — 🟡 logika + halaman selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| `FinalGradeExportService`: berkas `.xlsx` (OpenSpout) berisi nilai final (difinalisasi/dipublikasikan) prodi dan periode — NIM, nama, kelompok, judul, nilai tampil, grade, dan nilai asli TA-I/TA-II, status; tercatat di `report_exports` (`final_grades`) | `FinalGrades/Services/FinalGradeExportService.php` | ✅ |
| Unduhan `GET /nilai-akhir/ekspor?periode=` (`m2.final-grades.export`) khusus Koordinator TA prodi; selain itu 403, periode prodi lain 404 (AC-F10.5-02); tanpa nilai final kembali dengan keterangan data kosong (AC-F10.5-03) | `FinalGrades/Http/Controllers/FinalGradeExportController.php`, `FinalGrades/routes/web.php` | ✅ |
| Pintu masuk: kartu "Nilai akhir" + pilihan periode nyata di halaman Ekspor Rekap & Nilai (Figma K17, halaman prototipe Kelompok 4; kartu Rekap TA dan Jadwal tetap prototipe F12.4), dan tombol "Ekspor Excel untuk BAA" di kartu Finalisasi (Figma M10 › 143:1429); 5 tes Pest (berkas dibaca ulang) | `app/Modules/Modul1/Features/Prototypes/Views/pages/m2-koor-ekspor.blade.php`, `FinalGrades/Views/livewire/final-grade-group-page.blade.php`, `tests/Features/Modul2/FinalGrades/FinalGradeExportTest.php` | ✅ 🟡 perlu kabar ke Kelompok 4 |
| Berkas tidak disimpan ke `files` (langsung diunduh, `report_exports.file_id` kosong); riwayat ekspor belum ditampilkan | — | ⬜ |

### M11 — `Graduation` (4 Must, 1 Should, 14 SP)

| ID | Fitur | Tingkat | SP | Penanda | Status |
|---|---|---|---|---|---|
| F11.1 | Checklist artefak akhir | M | 3 | 🟡 | ⬜ |
| F11.2 | Persetujuan artefak oleh pembimbing | M | 2 | 🟢 | ⬜ |
| F11.3 | Terbitkan STMS (PDF bernomor via F00.8) *(dulu F11.4)* | M | 3 | 🟡 | ⬜ |
| F11.4 | Terbitkan SKL & tandai siap yudisium *(dulu F11.5)* | M | 3 | 🟡 | ⬜ |
| F11.5 | Repositori judul dan abstrak TA *(dulu F11.7)* | S | 3 | 🟡 | ⬜ |

### M12 — `Progress` (4 Must, 2 Should, 26 SP)

| ID | Fitur | Tingkat | SP | Penanda | Status |
|---|---|---|---|---|---|
| F12.1 | Dashboard mahasiswa | M | 5 | 🟡 | 🟡 |
| F12.2 | Dashboard dosen | M | 5 | 🟡 | ⬜ |
| F12.3 | Dashboard Koordinator | M | 5 | 🟡 | 🟡 |
| F12.4 | Ekspor Excel rekap TA & SK tanpa kolom nilai *(kandidat Should)* | M | 3 | 🟡 | 🟡 |
| F12.5 | Peringatan dini kelompok tertinggal | S | 3 | ⛔ | 🟡 |
| F12.6 | Statistik lintas prodi dan periode | S | 5 | ⛔ | 🟡 |

## Log

| Tanggal | Perubahan |
|---|---|
| 1 Des 2026 | Tracker dibuat; K5-A2 selesai; F06.6 (lama) 🟡 (17 tes lolos) |
| 3 Des 2026 | Kontrak Modul 1 + 14 Fake + `SampleData` + Fase 10 + Auth masuk `main`; K5-A3 & K5-A4 ✅ (`Modul2ServiceProvider`); F08.8 (lama), F10.3, F10.2, F08.5, F08.6, F09.3 🟡 (total 118 tes, 393 assertion lolos) |
| 4 Des 2026 | Tracker diselaraskan ke spesifikasi Modul 2 v2.0 / SRS v3.0: **42 fitur** (35 Must, 7 Should; 147 SP), 10 fitur dihapus termasuk `F00.9 Signatures`, 2 fitur baru (`F07.1`, `F08.8`), ID lama dipetakan ulang (`F06.6→F06.5`, `F08.8→F08.9`), dan dampak terhadap kode yang sudah ada dicatat |
| 4 Des 2026 | `F08.9` diselaraskan ke v2.0: tanpa hash, status `locked`, 14 tes lolos (branch `fix/m2-assessment-kunci-nilai`) |
| 4 Des 2026 | `F08.6` diselaraskan ke v2.0: 3 kategori keputusan oleh Ketua Sidang, satu keputusan per jadwal, 14 tes lolos (branch `fix/m2-assessment-berita-acara`) |
| 5 Des 2026 | Migrasi `schema/` M06–M09 masuk `main` (PR #55, #57; disetujui K4). `F09.3` diselaraskan ke v2.0: status `in_progress`/`returned`/`completed`, keputusan hanya bila ada kiriman, 13 tes lolos (branch `fix/m2-revisions-status`) |
| 5 Des 2026 | Migrasi `schema/` M10–M12 masuk `main` (PR #59, #60) |
| 5 Des 2026 | PRD & ERD v2.1, build plan v1.1: mengikuti desain Figma (daftar hadir, berita acara, tenggat dan tanggapan revisi), F09.5 dihapus; 41 fitur, 144 SP |
| 6 Des 2026 | Model Eloquent M08–M10 terpasang (17 model: 9 `Assessment`, 5 `Revisions`, 3 `FinalGrades`) dengan relasi, cast enum, dan tes kesesuaian terhadap skema PostgreSQL; belum dipakai layanan (branch `feat/m2-model-eloquent-m08-m10`) |
| 5 Des 2026 | Migrasi penyesuaian ERD v2.1 (`20261205000017`, PR #62) & pembaruan `schema/tests/constraints.sql` lolos di `ta_paperless_test` (semua uji Modul 2 PASS) |
| 5 Des 2026 | Logika v2.1 selesai 🟡: `F08.6` berita acara & konfirmasi dosen (PR #64, 9 tes), `F08.2` daftar hadir berversi (PR #65, 4 tes), `F08.3` lembar masukan berversi (PR #66, 6 tes), `F09.1` daftar revisi wajib otomatis (PR #67, 4 tes), dan `F09.4` tenggat revisi, pengingat, & eskalasi (10 tes) |
| 6 Des 2026 | `F09.2` 🟡: logika unggah revisi dan tanggapan per lembar masukan selesai; 166 tes Modul 2 lolos |
| 6 Des 2026 | `F09.2` 🟡: halaman mahasiswa `/revisi` sesuai Figma dengan data contoh; 175 tes Modul 2 lolos |
| 6 Des 2026 | `F09.2` 🟡: halaman `/revisi` kini membaca dan menyimpan ke PostgreSQL (kiriman, tanggapan, berkas); data awal dari `Modul2RevisionDemoSeeder`; 195 tes Modul 2 lolos |
| 6 Des 2026 | `F09.3` 🟡: halaman dosen `/persetujuan-revisi` (setujui atau kembalikan) tersimpan ke PostgreSQL; 202 tes Modul 2 lolos |
| 6 Des 2026 | `F09.4` 🟡: Ketua Sidang dapat menetapkan dan mengubah tenggat revisi dari halaman dosen; 205 tes Modul 2 lolos |
| 7 Des 2026 | Pustaka `openspout/openspout` ^5.15 ditambahkan untuk ekspor Excel `F10.5` (dapat dipakai juga untuk `F12.4`); butuh PHP 8.4+ dan ekstensi `zip` |
| 7 Des 2026 | `F10.1` 🟡: halaman Nilai Akhir Koordinator (daftar kelompok + input nilai administrasi TA-I/TA-II dengan catatan) tersimpan ke PostgreSQL; kolom `administration_scores.note`; 307 tes Modul 2 lolos |
| 7 Des 2026 | `F10.2` + `F10.3` 🟡: rekap nilai akhir per fase dan nilai huruf pada halaman Nilai Akhir, rincian "Telusuri", draf tersimpan di `final_grades` |
| 8 Des 2026 | `F08.10` 🟡: halaman Daftar Hadir BAAF, tautan rekaman sidang daring, dan tampilan tautan Zoom + rekaman bagi pihak terkait; `F08.1` dicatat 🟡 (kerja Manuel, PR #88); 335 tes Modul 2 lolos |
| 9 Des 2026 | `F08.10` dihapus dari lingkup (PRD v2.2, build plan v1.2): 40 fitur, 141 SP; kode dan tabel `online_sessions` tetap |
| 8 Des 2026 | `F10.4` 🟡: finalisasi dan publikasi nilai akhir oleh Koordinator, halaman Nilai mahasiswa `/nilai-saya`; 348 tes Modul 2 lolos |
| 8 Des 2026 | `F10.5` 🟡: ekspor Excel nilai akhir final per periode untuk Koordinator (halaman Ekspor dan halaman Nilai Akhir); 358 tes Modul 2 lolos |
| 6 Des 2026 | `F08.2` 🟡: halaman Ruang Ujian dosen tab Daftar hadir `/ruang-ujian/{jadwal}` tersimpan ke PostgreSQL; data contoh dari `Modul2ExamRoomDemoSeeder`; 218 tes Modul 2 lolos |
| 6 Des 2026 | `F08.3` 🟡: tab Pelaksanaan & masukan pada Ruang Ujian, lembar feedback dosen tersimpan ke PostgreSQL berversi; 227 tes Modul 2 lolos |
| 6 Des 2026 | `F08.6` 🟡: tab Keputusan & berita acara pada Ruang Ujian, berita acara berversi dan konfirmasi dosen tersimpan ke PostgreSQL; 240 tes Modul 2 lolos |
| 6 Des 2026 | `F09.1` 🟡: revisi dibuka otomatis dari keputusan "Lulus Dengan Perbaikan" + tab Revisi pada Ruang Ujian; 247 tes Modul 2 lolos |
| 6 Des 2026 | `F08.4` + `F08.8` 🟡: form penilaian rubrik penguji (nilai + fakta per butir per mahasiswa, kirim & kunci) pada Ruang Ujian Sidang TA-I/TA-II; kolom `score_items.evidence` ditambahkan di schema |
| 6 Des 2026 | `F08.7` 🟡: form rubrik pembimbing (NS + NB) dan kartu data proses pembimbingan dari Modul 1 pada Ruang Ujian Sidang TA-I/TA-II |
| 6 Des 2026 | `F08.5` 🟡: rekap nilai sementara (NS, NB, nilai sementara) dari lembar nilai terkunci pada tab Keputusan & berita acara |
| 6 Des 2026 | `F08.9` 🟡: halaman Kunci Nilai Koordinator TA, buka kunci dengan alasan dan jejak audit, penilai dapat kirim ulang |
| 6 Des 2026 | `F09.4` 🟡: pemeriksaan harian tenggat revisi (pengingat ke mahasiswa, eskalasi ke Ketua Sidang, catatan `revision_notifications`, coba ulang bila gagal) + tanda "Lewat tenggat"; 279 tes Modul 2 lolos |
| 8 Des 2026 | Perbaikan `F08.4`/`F08.7`: total nilai pada form rubrik tidak dihitung ulang saat satu nilai diubah (Livewire 4 memerlukan `wire:model.live.blur`); 13 tes rubrik lolos |
| 9 Des 2026 | `F08.4` AC-F08.4-04: tombol "Simpan sebagai draf" pada form rubrik (`ExamScoreWorkspace::saveDraft`, `ExamRoomPage::simpanDraf`); draf boleh belum lengkap, tidak terkunci, dimuat kembali saat halaman dibuka; 4 tes baru, 143 tes Assessment lolos |
| 9 Des 2026 | `F08.1` AC-F08.1-01: tab Berkas sidang kini membaca checklist dokumen dan bukti similarity dari `DocumentReader` Modul 1 (lewat `SubmissionService::documentRows`) ditambah berkas yang diunggah mahasiswa saat pengajuan; daftar 7 berkas tetap dihapus; berkas yang belum diunggah ditandai dan tidak ikut hitungan pratinjau; kartu Jadwal Dosen (M07) masih memakai angka 7 sebagai perkiraan |
| 9 Des 2026 | `F12.4`: halaman Ekspor Rekap & Jadwal BAAF asli di `/ekspor` (Figma B11) menggantikan prototipe; Excel rekap TA (kelompok, judul, anggota, pembimbing, penguji, tahap, status) dan jadwal asesmen terbit (tanggal, waktu, ruang, tautan Zoom, dosen) per prodi atau semua prodi FITE dan periode, tanpa kolom nilai; jenis selain rekap/jadwal dan pengguna selain BAAF ditolak; data kosong diberi keterangan; tercatat di `report_exports` (`ta_recap_sk`); Koordinator tetap melihat Ekspor Rekap & Nilai (K17); 5 tes baru |
| 9 Des 2026 | `F12.6`: halaman Monitoring & Statistik Koordinator asli di `/laporan` (Figma K16) menggantikan prototipe; lintas prodi per periode (kelompok, terjadwal/selesai, lulus, perlu perhatian: revisi lewat tenggat atau belum ada Pembimbing 1) dan lintas periode per prodi (kelompok, lulus tepat waktu = SKL terbit paling lambat akhir periode, persentase; periode berjalan ditandai); filter periode dan prodi; keterangan data kosong; hanya angka agregat; 4 tes baru |
| 9 Des 2026 | `F12.1`: Dashboard Mahasiswa (lanjutan `StudentDashboardService` buatan Manuel) kini memakai timeline pribadi dari jendela kegiatan Modul 1 (bukan data contoh), tiga notifikasi terbaru, banner "lulus dan siap yudisium" bila SKL terbit, dan pesan bila data Modul 1 tidak tersedia (AC-F12.1-04); nilai tidak tampil di dashboard (AC-F12.1-03); 5 tes baru |
| 9 Des 2026 | `F12.3` + `F12.5`: Dashboard Koordinator TA asli di `/ringkasan-asesmen` (Figma K11) menggantikan prototipe; progres bimbingan dari `ProgressReader` Modul 1, status tahap dari pengajuan asesmen, penanda (belum ada pembimbing, kurang bimbingan, revisi lewat tenggat), saringan "Perlu perhatian", data tersimpan saat API Modul 1 gagal, tombol Kirim pengingat ke anggota + Pembimbing 1; pemeriksaan berkala terjadwal (AC-F12.5-01) dan tabel `early_warnings` belum dipakai; 5 tes baru |
