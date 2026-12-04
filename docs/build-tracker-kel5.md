# Build Tracker — Modul 2 (Kelompok 5)

Acuan: [build-plan-kel5.md](build-plan-kel5.md). Diperbarui: 3 Desember 2026.

Status: ✅ selesai · 🟡 berjalan · ⬜ belum · ⛔ terblokir

Penanda (dari build plan): 🟢 bisa sekarang · 🟡 sebagian · ⛔ terblokir. Penanda menunjukkan **kesiapan**, kolom Status menunjukkan **progres**.

## Ringkasan

| Bagian | Status | Catatan |
|---|---|---|
| Aset `app/Modules/Modul2/Features/` | ✅ | 8 folder fitur (K5-A2) |
| Tahap A (setup Modul 2) | 🟡 | 3 / 11 (K5-A2, K5-A3, K5-A4 ✅) |
| M06 `Submissions` | 🟡 | 0 / 7 selesai; F06.6 🟡 (logika + tes, belum route/Policy) |
| M07 `Scheduling` | ⬜ | 0 / 8 |
| M08 `Assessment` | 🟡 | 0 / 9 selesai; F08.5, F08.6, F08.8 🟡 (logika + tes, belum route/Policy/model) |
| F00.9 `Signatures` | ⬜ | 0 / 1 |
| M09 `Revisions` | 🟡 | 0 / 5 selesai; F09.3 🟡 (logika + tes, belum route/Policy/model) |
| M10 `FinalGrades` | 🟡 | 0 / 6 selesai; F10.2, F10.3 🟡 (logika + tes, belum model/route) |
| M11 `Graduation` | ⬜ | 0 / 7 |
| M12 `Progress` | ⬜ | 0 / 7 |
| **Total fitur** | ⬜ | **0 / 50** |

## Aset dasar

| Aset | Status | Keterangan |
|---|---|---|
| `app/Modules/Modul2/Features/` | ✅ | Ditambahkan ke `main` lewat branch `docs/m2-build-tracker` (hanya `.gitkeep`) |
| `scripts/new-feature.ps1` | ✅ | Sudah ada di `main` (3 Des 2026; sebelumnya hanya di `chore/setup-modular-monolith`, commit `b0c4e02`, S-6.2). Kendala PowerShell 7 di bawah masih berlaku |

**Perbedaan branch (1 Des 2026):** `main` belum memuat hasil Fase 6 Kelompok 4 (`scripts/`, `app/Modules/Modul1/`), yang saat ini ada di `chore/setup-modular-monolith`.

**Lingkungan lokal (1 Des 2026):** `composer install` dan `.env` (dari `.env.example` + `key:generate`) sudah disiapkan, sehingga Pest dan Pint bisa dijalankan. `php artisan route:list` belum dicek karena `Modul2ServiceProvider` belum ada.

**Kendala untuk K5-A2:** `scripts/new-feature.ps1` memakai `Set-Content -Encoding utf8NoBOM`, yang hanya didukung PowerShell 7+. Perintah `pwsh` tidak ditemukan di mesin pengembangan ini (Windows PowerShell 5.1). Pasang PowerShell 7 sebelum menjalankan skrip, atau minta Kelompok 4 menyesuaikan skripnya. Di PowerShell 5.1 skrip diperkirakan gagal di tengah jalan dan meninggalkan folder fitur tanpa `bindings.php`.

## Pembaruan dari `main` (3 Des 2026, HEAD `4a40548`)

Dicatat dari hasil cek isi repo (tidak menjalankan Pest/Pint/`route:list`). Perbandingan dengan posisi 1 Des (`bf37bec`): 126 berkas berubah. Yang berdampak ke Modul 2:

| Yang sudah ada di `main` | Dampak ke Modul 2 |
|---|---|
| Kontrak publik Modul 1 lengkap (S-7.1, S-7.2, PR #28): 62 berkas, 12 grup (Announcements, Common, Configuration, Documents, Examiners, Files, Groups, MasterData, Notifications, Progress, Readiness, Timeline). Sudah ada `GroupAccessGate`, `ReadinessService`, `ProgressReader`, `DocumentReader`, `ExaminerCandidateProvider`, `ExaminerAssignmentService`, `FileStorageService`, `FileAccessService`, `AnnouncementService`, `RoomReader` | Blocker utama di build plan §2.2 sebagian besar terbuka: interface sudah bisa dipakai. Implementasi asli Modul 1 belum ada untuk sebagian besar (Fake yang dipakai) |
| 14 Fake + `SampleData` (S-7.3, PR #29), didaftarkan di `Modul1ContractFallbackProvider` sebagai singleton (`MODUL1_CONTRACTS=fake` memaksa Fake) | Kode Modul 2 bisa ditulis dan dites memakai Fake (kelompok `TAIF-1`…`TAIF-4`) |
| `AssessmentStatusProvider` kini mengembalikan `list<StageAssessmentStatus>`; ada `StageAssessmentStatus` dan `AssessmentPhase` | K5-A6 secara bentuk sudah terpenuhi di sisi K4; perlu diperiksa ulang oleh K5 terhadap Spesifikasi §3.13 sebelum dianggap ✅ |
| Fase 10: skema database 8 migrasi diverifikasi, seeder Laravel (`RoleSeeder`, `StudyProgramSeeder`, `DemoUserSeeder`, `ContractSampleSeeder`), `lang/id/validation.php` | Data uji untuk Modul 2 tersedia. Tabel Modul 2 tetap belum ada (belum ada ERD, K5-A9) |
| Auth Modul 1 (login, token API, profil, ganti kata sandi; M00-01, -02, -10, -15; PR #31), middleware `EnsureAccountIsActive` dan `EnsurePasswordIsChanged`, `CurrentRole`/`Menu` | Dasar autentikasi Sanctum untuk route Modul 2. Ability `modul2:*` belum diperiksa |
| UI dasar Modul 1 (layout, komponen `ui/*`, Beranda; Fase 9) | Bagian frontend, tidak dikerjakan backend K5 |
| `docs/build-plan.md` dan `docs/build-tracker.md` K4 diperbarui | Acuan status Modul 1 |

**Masih belum ada di `main` (dicek 3 Des 2026):** `Modul2ServiceProvider` (sekarang dibuat di lokal, lihat K5-A3), `tests/Pest.php`, tes Arch dan kunci kontrak (`tests/Arch`, `tests/Contracts` hanya `.gitkeep`), tag `contracts-v1.0.0`, `.github/CODEOWNERS`, workflow CI, tabel dan ERD Modul 2. Kode fitur Modul 2 tetap hanya F06.6.

**Dampak ke penanda build plan** (usulan, belum diubah di build plan): fitur 🟡/⛔ yang menunggu kontrak interface (F06.2, F06.3, F06.4, F07.1, F07.2, F07.4, F07.5, F09.2, F11.1, F12.1–F12.4) kini bisa dikerjakan dengan Fake; yang menunggu implementasi asli tetap menunggu Sprint 4–6 K4.

Branch Kelompok 5 yang ada di remote tetapi belum tercatat sebelumnya: `docs/m2-pembagian-kerja`, `docs/build-plan-kel5`, `chore/m2-kerangka-fitur-setup`. `chore/m2-kerangka-fitur` dan `feat/m2-submissions-tolak-ajukan-ulang` sudah masuk `main`.

## Tahap A — Setup Modul 2

**K5-A2 (selesai 1 Des 2026, branch `chore/m2-kerangka-fitur`):** 8 fitur dibuat: `Submissions`, `Scheduling`, `Assessment`, `Signatures`, `Revisions`, `FinalGrades`, `Graduation`, `Progress`. Setiap fitur berisi `Http/{Controllers,Requests,Resources}`, `Livewire`, `Models`, `Policies`, `Services`, `Data`, `Views`, `routes` (masing-masing `.gitkeep`) dan `bindings.php` (`bind`, `file_access` kosong), ditambah `tests/Features/Modul2/<Fitur>/`. Karena `scripts/new-feature.ps1` belum ada di `main` dan PowerShell 7 tidak terpasang, struktur dibuat manual mengikuti skrip tersebut; isi `bindings.php` identik dengan keluaran skrip (dibandingkan dengan `Modul1/Features/Auth/bindings.php`). Cek: 8 folder fitur, 8 `bindings.php` (`php -l` lolos), 8 folder tes. Belum dimuat aplikasi sampai `Modul2ServiceProvider` (K5-A3, K5-A4).

| ID | Tugas | Penanda | Status |
|---|---|---|---|
| K5-A1 | Baca Panduan v4 bagian 5–8 dan Route API v3 bagian 17 | 🟢 | ⬜ |
| K5-A2 | Buat 8 fitur dengan `scripts/new-feature.ps1` | 🟢 | ✅ |
| K5-A3 | Buat `Modul2ServiceProvider` | 🟢 | ✅ |
| K5-A4 | Aktifkan provider di `bootstrap/providers.php` | 🟢 | ✅ |

**K5-A3, K5-A4 (3 Des 2026, lokal, belum di-push):** `app/Modules/Modul2/Modul2ServiceProvider.php` meniru `Modul1ServiceProvider`: membaca `bindings.php` (`bind`, `file_access` dengan tag `modul1.file_access`, `policies`, `listeners`), view dan Livewire namespace `modul2-<slug>`, route web `m2.`, API `api.v1.m2.` dengan `abilities:modul2:*`, API tamu tanpa auth (untuk `/verify/{code}`). Diaktifkan di `bootstrap/providers.php` sebelum `Modul1ContractFallbackProvider`. Cek: `php -l` lolos; `php artisan route:list` tanpa error (68 route, belum ada route Modul 2 karena fitur belum punya `routes/*.php`); `pint --test` untuk `app/Modules/Modul2`, `bootstrap/providers.php`, `tests/Features/Modul2` lolos; `pest tests/Features/Modul2` 17 tes lolos (36 assertion) dengan 17 peringatan karena `.env` tidak ada di lokal. Catatan: `pint --test` seluruh repo gagal di 28 berkas milik K4 (kontrak Modul 1, fitur Modul 1, tes Modul 1), bukan berkas Modul 2.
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
| F08.5 | Rekap nilai otomatis | M | 🟢 | 🟡 |
| F08.6 | Keputusan hasil sidang | M | 🟡 | 🟡 |
| F08.7 | Nilai bimbingan | M | 🟡 | ⬜ |
| F08.8 | Kunci nilai, hash, buka kunci | M | 🟢 | 🟡 |
| F08.9 | Sesi daring | S | 🟢 | ⬜ |

**F08.6 (3 Des 2026, branch `feat/m2-assessment-minutes-decision`) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Enum status berita acara (`draft`, `submitted`, `confirmed`), outcome (`passed`, `failed`), tindak lanjut (`complete_stage`, `open_revisions`, `close_session_failed`) & DTO prasyarat/keputusan/konfirmasi | `Assessment/Data/MinutesStatus.php`, `MinutesOutcome.php`, `MinutesFollowUp.php`, `MinutesPrerequisites.php`, `ClassificationRule.php`, `StudentDecisionInput.php`, `StudentDecisionResult.php`, `MinutesSubmissionResult.php`, `MinutesEndorsementStatus.php` | ✅ |
| `assertPrerequisitesMet` (409), `suggestClassification` (< 57 Tidak Lulus), `submit` (versi baru, catatan wajib bila Tidak Lulus = 422, kunci hasil `carried_over` = 409, tolak bila `confirmed` = 409), `evaluateEndorsements` (konfirmasi 4 dosen) | `Assessment/Services/AssessmentMinutesService.php` | ✅ |
| Form Request pengisian berita acara & keputusan per mahasiswa | `Assessment/Http/Requests/SubmitAssessmentMinutesRequest.php` | ✅ |
| Tes: 16 kasus lolos termasuk pemetaan `FakeConfigurationReader` (`pest tests/Features/Modul2/Assessment`), Pint lolos | `tests/Features/Modul2/Assessment/AssessmentMinutesServiceTest.php` | ✅ |
| Model `assessment_minutes` & `assessment_results`, pembangkitan PDF berita acara, route & Policy Ketua Sidang | — | ⛔ menunggu migrasi `schema/` K4 dan F00.9 |

**F08.5 (3 Des 2026, branch `feat/m2-assessment-score-calculator`) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| DTO masukan/rincian butir rubrik, hasil per penilai, rekap komponen, dan nilai sementara kegiatan | `Assessment/Data/RubricItemScore.php`, `RubricItemBreakdown.php`, `AssessorScoreSheetResult.php`, `ComponentScoreRecap.php`, `ProvisionalStageScore.php` | ✅ |
| `calculateSheetScore`, `calculateComponent`, `calculateComponentFromConfig`, `calculateProvisionalScore` (tanpa pembulatan antara, penilai belum kirim → "Belum dinilai" bukan 0, 409 bobot/porsi tidak valid, 422 skor luar 0–100) | `Assessment/Services/ScoreCalculatorService.php` | ✅ |
| Tes: 18 kasus lolos termasuk S1IF NS/NB & `FakeConfigurationReader` (`pest tests/Features/Modul2/Assessment`), Pint lolos | `tests/Features/Modul2/Assessment/ScoreCalculatorServiceTest.php` | ✅ |
| Integrasi dengan `score_sheets`, `score_items`, dan tampilan penelusuran | — | ⛔ menunggu migrasi `schema/` K4 |

**F08.8 (3 Des 2026, branch `feat/m2-assessment-score-lock`) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Status kunci nilai (`draft`, `submitted`, `unlocked`) & status integritas (`valid`, `tampered`, `unlocked`) | `Assessment/Data/ScoreLockStatus.php`, `Assessment/Data/IntegrityStatus.php` | ✅ |
| DTO hasil kunci, buka kunci (dengan entri `decision_history`), dan hasil cek integritas | `Assessment/Data/ScoreLockRecord.php`, `ScoreUnlockRecord.php`, `IntegrityCheckResult.php` | ✅ |
| `computeHash` (SHA-256 kanonis), `lock` (409 bila sudah terkunci/kosong), `assertEditable` (409), `unlock` (422 bila `reason` kosong, 409 bila belum terkunci), `verify` (deteksi tamper) | `Assessment/Services/ScoreLockService.php` | ✅ |
| Form Request `reason` wajib (unlock) | `Assessment/Http/Requests/UnlockScoreRequest.php` | ✅ |
| Tes: 19 kasus lolos (`pest tests/Features/Modul2/Assessment`), Pint lolos | `tests/Features/Modul2/Assessment/ScoreLockServiceTest.php` | ✅ |
| Model + migrasi tabel `score_sheets`, `score_items`, `administration_scores` | — | ⛔ menunggu migrasi `schema/` K4 (ERD Modul 2 sudah ada) |
| Route web/API, Controller, Policy Koordinator TA (`GroupAccessGate` / `CoordinatorAccessResolver`), notifikasi penilai | — | ⛔ menunggu tabel Modul 2 dan keputusan `CoordinatorAccessResolver` |
| UI Livewire | — | ⬜ bagian frontend |

### F00.9 — `Signatures`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F00.9 | Tanda tangan digital dan verifikasi QR | M | 🟡 | ⬜ |

### M09 — `Revisions`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F09.1 | Daftar revisi dari keputusan final | M | 🟡 | ⬜ |
| F09.2 | Unggah revisi mahasiswa | M | ⛔ | ⛔ |
| F09.3 | Persetujuan penguji dan pembimbing | M | 🟢 | 🟡 |
| F09.4 | Pemantauan revisi terlambat | M | ⛔ | ⛔ |
| F09.5 | Perpanjangan tenggat revisi | S | 🟢 | ⬜ |

**F09.3 (3 Des 2026, branch `feat/m2-revisions-approval`) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Enum status revisi (`open`, `submitted`, `returned`, `completed`), keputusan (`approved`, `returned`) & DTO hasil persetujuan | `Revisions/Data/RevisionStatus.php`, `RevisionApprovalDecision.php`, `RevisionApprovalResult.php` | ✅ |
| `approve` (catatan opsional; selesai hanya bila 4 dosen setuju) & `requestChanges` (catatan wajib = 422, membuka putaran baru; tolak status non-`submitted`/peran invalid/keputusan ganda = 409) | `Revisions/Services/RevisionApprovalService.php` | ✅ |
| Form Request `ApproveRevisionRequest` dan `RequestRevisionChangesRequest` | `Revisions/Http/Requests/` | ✅ |
| Tes: 12 kasus lolos (`pest tests/Features/Modul2/Revisions`), Pint lolos | `tests/Features/Modul2/Revisions/RevisionApprovalServiceTest.php` | ✅ |
| Model `revisions` & `revision_approvals`, route web/API, Policy dosen panitia | — | ⛔ menunggu migrasi `schema/` K4 |

### M10 — `FinalGrades`

| ID | Fitur | Tingkat | Penanda | Status |
|---|---|---|---|---|
| F10.1 | Nilai administrasi | M | 🟡 | ⬜ |
| F10.2 | Rekap nilai akhir | M | 🟢 | 🟡 |
| F10.3 | Konversi huruf dan klasifikasi lulus | M | 🟢 | 🟡 |
| F10.4 | Finalisasi dan publikasi nilai | M | 🟡 | ⬜ |
| F10.5 | Ekspor nilai untuk BAA | M | 🟡 | ⬜ |
| F10.6 | Banding nilai | S | 🟢 | ⬜ |

**F10.2 (3 Des 2026, branch `feat/m2-finalgrades-recap-calculator`) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Enum fase (`ta_1`, `ta_2`) & DTO masukan/rincian komponen/rekap mahasiswa | `FinalGrades/Data/PhaseCode.php`, `FinalGradeComponentInput.php`, `FinalGradeComponentBreakdown.php`, `StudentPhaseGradeRecap.php` | ✅ |
| `calculatePhase`, `calculatePhaseFromSnapshot`, `calculateGroupPhase` (bobot dari konfigurasi tanpa pembulatan antara, penandaan komponen belum tersedia, integrasi `GradeConverterService`, 409 bobot/komponen tidak valid, 422 skor luar 0–100) | `FinalGrades/Services/FinalGradeCalculator.php` | ✅ |
| Tes: 13 kasus lolos termasuk rumus S1IF & `FakeConfigurationReader` (`pest tests/Features/Modul2/FinalGrades`), Pint lolos | `tests/Features/Modul2/FinalGrades/FinalGradeCalculatorTest.php` | ✅ |
| Penyimpanan `final_grades`, route web/API, Policy Koordinator | — | ⛔ menunggu migrasi `schema/` K4 |

**F10.3 (3 Des 2026, branch `feat/m2-finalgrades-grade-conversion`) — 🟡 logika selesai:**

| Bagian | Berkas | Status |
|---|---|---|
| Status penilaian (`assessed`, `unassessed` / "Belum dinilai") & DTO hasil konversi | `FinalGrades/Data/GradeConversionStatus.php`, `FinalGrades/Data/GradeConversionResult.php` | ✅ |
| `convert`, `convertFromSnapshot`, `validateScale` (tolak kosong/tumpang tindih/batas lulus invalid = 409), `displayScore` (pembulatan ke atas, `null` → belum dinilai bukan E, nilai luar 0–100 = 422) | `FinalGrades/Services/GradeConverterService.php` | ✅ |
| Tes: 23 kasus lolos termasuk skala S1IF & `FakeConfigurationReader` (`pest tests/Features/Modul2/FinalGrades`), Pint lolos | `tests/Features/Modul2/FinalGrades/GradeConverterServiceTest.php` | ✅ |
| Integrasi dengan `final_grades` dan skala prodi nyata | — | ⛔ menunggu migrasi `schema/` K4 dan seed skala nilai |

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
| 3 Des 2026 | Cek `main` (`4a40548`): kontrak publik Modul 1 + 14 Fake + `SampleData`, `StageAssessmentStatus`, skema/seeder (Fase 10), Auth Modul 1, `new-feature.ps1` sudah di `main`. Status fitur Modul 2 tidak berubah. Rinci di bagian "Pembaruan dari `main`" |
| 3 Des 2026 | K5-A3, K5-A4 ✅: `Modul2ServiceProvider` dibuat dan diaktifkan; `route:list` tanpa error, Pint (berkas Modul 2) dan 17 tes Modul 2 lolos |
| 3 Des 2026 | F08.8 🟡: logika kunci nilai SHA-256, verifikasi integritas (tamper), dan buka kunci beralasan + 19 tes lolos (branch `feat/m2-assessment-score-lock`); model, route, dan Policy menunggu migrasi tabel Modul 2 |
| 3 Des 2026 | F10.3 🟡: logika konversi angka ke huruf & klasifikasi lulus berbasis snapshot konfigurasi + 23 tes lolos (branch `feat/m2-finalgrades-grade-conversion`) |
| 3 Des 2026 | F10.2 🟡: logika rekap nilai akhir TA-I/TA-II berbasis bobot konfigurasi tanpa pembulatan antara + 13 tes lolos (branch `feat/m2-finalgrades-recap-calculator`) |
| 3 Des 2026 | F08.5 🟡: logika hitung nilai otomatis dari butir rubrik, porsi penilai, dan nilai sementara kegiatan + 18 tes lolos (branch `feat/m2-assessment-score-calculator`) |
| 3 Des 2026 | F08.6 🟡: logika keputusan hasil sidang, prasyarat berita acara, kunci hasil bawaan sesi sebelumnya, dan konfirmasi 4 dosen + 16 tes lolos (branch `feat/m2-assessment-minutes-decision`) |
| 3 Des 2026 | F09.3 🟡: logika persetujuan 4 dosen dan pengembalian revisi bercatatan wajib + 12 tes lolos (branch `feat/m2-revisions-approval`) |
