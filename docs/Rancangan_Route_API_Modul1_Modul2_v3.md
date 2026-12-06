---
title: "Rancangan Route API Modul 1 dan Modul 2 — TA Paperless FITE"
subtitle: "Sistem Administrasi Tugas Akhir Paperless FITE · Kelompok 4 (Tim A) dan Kelompok 5 (Tim B) · Versi 3.1"
date: "7 Desember 2026 (v3: 30 November 2026)"
---

> **Versi 3.1** menyelaraskan Bagian A (Modul 1) dengan implementasi di `main` sampai Sprint 6 (PR #31–#86): lihat bagian 1.1. Nama berkas tetap `..._v3.md` agar tautan dari dokumen lain tidak putus. Bila dokumen ini dan kode berbeda, daftar route yang berlaku adalah `php artisan route:list`. Bagian B (Modul 2) tidak diubah di versi ini; rujukan Kelompok 5 ada di `build-plan-kel5.md` dan `PRD_Modul_2_M06-M12_v2.md`.

# 1. Pendahuluan

Rancangan ini mencakup route seluruh sistem: Modul 1 (M00–M05, Kelompok 4) dan Modul 2 (M06–M12 + F00.9, Kelompok 5). Kedua modul berada dalam satu aplikasi Laravel 13 (modular monolith, pola `app/Modules/<Modul>/Features/<Fitur>`) dengan database PostgreSQL 17. Setiap fitur punya dua lapis route: halaman web Blade + Livewire, dan REST API `/api/v1` dengan Laravel Sanctum. Keduanya memanggil Service yang sama, sehingga aturan bisnis hanya ditulis satu kali.

**Dokumen acuan:** SRS Modul 1 FR & NFR Rev 26 Nov 2026 beserta Perubahan Rev 30 Nov 2026 (57 FR: 47 Must, 10 Should; 26 NFR), Use Case Specification/Scenario dan User Stories Modul 1 (Rev 26 Nov), ERD Modul 1 v1.7 PostgreSQL (54 tabel, Part 1–4; v3.1 memakai `ERD.md` v1.8.2), Keputusan Struktur Repo Modul 1 (30 Nov 2026), Perubahan Alur Penguji (27 Nov 2026), Pembagian Modul TA Paperless (final), serta Rancangan Route API v2 (26 Nov 2026).

**Lingkup:** 57 FR Modul 1 dan 50 fitur Modul 2 (39 Must, 11 Should). Modul 2 belum punya SRS, sehingga route Modul 2 diturunkan dari Pembagian Modul (M06–M12) dan keputusan tim. Nama tabel dan status Modul 2 di dokumen ini adalah **usulan** yang perlu disepakati Kelompok 5.

## 1.1 Perubahan dari versi 3 (v3.1, 7 Desember 2026)

Butir W1–W2 menutup M17, butir W3–W16 menutup M24 di `build-plan.md`. Semuanya mengikuti kode yang sudah diuji; tidak ada route yang dihapus dari rancangan fitur yang belum dibangun (Guidance, WeeklyReports, Readiness, Monitoring, Should).

| No | Perubahan | Dasar | Bagian |
|---|---|---|---|
| W1 | **Pemegang akun Koordinator** memakai `lecturer_id` + `started_at` (kolom ERD `coordinator_account_holders`), bukan `holder_name`/`holder_identifier`. Pemegang harus akun Dosen aktif dari prodi yang sama; pemegang lama ditutup `ended_at = started_at − 1 hari` | ERD v1.8.2 §2, PR #22 | 4.2 |
| W2 | **`PUT /admin/users/{user}/role`** tidak mengganti peran: `account_type` tetap sejak akun dibuat (ERD [D1]), jadi endpoint ini hanya menyamakan peran spatie dengan `account_type`. Peran lain = 422 "nonaktifkan lalu buat akun baru" | ERD v1.8.2 §2, PR #22 | 4.2 |
| W3 | `POST /admin/users`: `study_program_id` wajib untuk `mahasiswa`/`dosen`/`koordinator`, dilarang untuk `baaf`; username 3–30 karakter. `password-reset` menambah `identity_type` (`KTM`/`KTP`/`kartu_pegawai`). Impor menerima .xlsx atau .csv ≤ 5 MB; 202 tetapi masih diproses sinkron sampai worker antrean ada (M19) | PR #22, #48 | 4.2 |
| W4 | Unduhan dan pratinjau berkas di URL web berbahasa Indonesia **`/file/{file}/unduh`** dan **`/file/{file}/pratinjau`** (bukan `/files/{file}/download`/`preview`). URL selalu diambil dari **`POST /files/{file}/download-url`** atau endpoint baru **`POST /files/{file}/preview-url`** | PR #44 | 4.4, 9 |
| W5 | Pengumuman: `POST /announcements` selalu membuat **draf** (`published_at` NULL, ERD v1.8.2); isi dikirim sebagai `body`, sasaran sebagai `target_type` (`all`/`program`) + `study_program_ids[]`, ditambah `published_place` (bawaan `Sitoluama`) dan `is_pinned`. `GET /announcements?scope=mine` (KOOR/BAAF) memuat draf dan yang kedaluwarsa milik sendiri. Kategori dibatasi per pembuat; Koordinator selalu ke prodinya (Q-16) | PR #46 | 4.4 |
| W6 | `POST /auth/login` **tanpa** middleware `guest` (di API, `guest` mengalihkan 302 pengguna yang sudah login); login ulang mengganti sesi | PR #31 | 4.1 |
| W7 | Endpoint tambahan konfigurasi: `GET CP/required-documents` (semua dokumen wajib periode), `PATCH CP/stages/{stage}/status` (aktif/nonaktif tahap), `GET /timeline` (timeline periode aktif prodi pengguna; BAAF = semua prodi) | PR #47, #22 | 5 |
| W8 | Jendela pendaftaran TA dibaca dari kegiatan timeline yang namanya diawali "Pendaftaran" (konvensi sementara, Q-24); di luar jendela = 409. Ajukan ulang tidak dibatasi jendela | PR #50 | 6 |
| W9 | Hasil similarity yang **ditolak** Koordinator boleh dikirim ulang: baris yang sama diperbarui dan riwayat disimpan di `validation_history` (Q-26). Status tersimpan `pending`/`passed`/`failed`; body validasi tetap `result` = `pass`/`fail` | PR #86 | 9 |
| W10 | Penetapan penguji lewat `ExaminerAssignmentService` ditolak **409** bila pembimbing kelompok belum dipublikasikan (Fake tidak memeriksa ini) | PR #51 | 7.3, 17.1 |
| W11 | `GET /exports/supervisor-sk`: Koordinator memakai periode aktif prodinya; BAAF wajib `period_id`; 409 `no_published_groups` bila tidak ada kelompok siap; kelompok tanpa publikasi/P1/anggota dilewati dan dicatat di header `X-Skipped-Groups` | PR #86 | 7.3 |
| W12 | Komponen penilaian diikat per **fase** (`ta_1`/`ta_2`), bukan per tahap: route tetap `CP/stages/{stage}/assessment-components`, tetapi tahap dengan fase sama berbagi satu pohon (Q-27) | PR #86 | 5 |
| W13 | Halaman web yang berbeda: kelola akun satu halaman **`/kelola-akun`** (`akun.index`) + `/kelola-akun/template-impor` + `/kelola-akun/impor/{userImport}/kata-sandi`; `/` dan `/beranda` dialihkan ke **`/dashboard`** (`dashboard`); halaman baru `/pengumuman` (`announcements.index`), `/kelompok-saya` (`kelompok.index`), `/sk-pembimbing` (`dokumen-resmi.index`) + `/sk-pembimbing/unduh` (`supervisors.sk.download`), `/konfigurasi` dan halaman pemilih prodi/periode `/konfigurasi/{dokumen-wajib,syarat-kelayakan,penilaian,skala-nilai,template-form}`. Profil dan ubah kata sandi memakai controller + Blade (`PUT /profil/kata-sandi`), bukan komponen Livewire | PR #31–#86 | 4.6, 5, 7, 9 |
| W14 | Nama route menu Dosen: `m1.lecturer.supervised` (`/anak-bimbingan`) dan `m1.lecturer.examined` (`/anak-penguji`) | PR #51 | 7.3 |
| W15 | Ruang kelompok: BAAF bukan aktor (403). Filter `stage_id` di `GET /groups` belum berlaku karena kelompok tidak menyimpan tahap berjalan. Penolakan usulan judul oleh satu dosen langsung membuat usulan `rejected` | PR #34, #36, #39 | 7.1, 7.2 |
| W16 | Koreksi konvensi: spatie dipakai **tanpa teams** (ERD v1.8), jadi tidak ada "team = prodi"; DTO kontrak berada di namespace domain yang sama tanpa sub-folder `Data/` (Spesifikasi Kontrak §2.1); acuan skema menjadi ERD v1.8.2 | ERD v1.8, Spesifikasi Kontrak v1.0 | 2.2, 3.1, 3.3 |

## 1.2 Perubahan dari versi 2

| No | Perubahan | Dasar | Bagian |
|---|---|---|---|
| V1 | **Ganti Peran dihapus.** Middleware `active.role`, `GET /me/roles`, `PUT /me/active-role`, dan header `X-Active-Role` tidak ada lagi. Setiap akun punya satu peran global; akun Koordinator TA terpisah dari akun Dosen | SRS FR-M00-01/02 (26 Nov), Keputusan Repo §1 no. 7 | 2.3, 3.3, 4.1, 18 |
| V2 | **Ability token** `m1:*`/`m2:*` → `modul1:*`/`modul2:*`, middleware `abilities:modul1:*`. Prefix nama route `m1.`/`api.v1.m1.` tidak berubah | SRS FR-M00-15 (30 Nov) | 3.3, 4.1, 18 |
| V3 | **Struktur file** mengikuti `Features/<Fitur>/routes/{web,api,api.guest}.php`, dimuat `Modul1ServiceProvider`. Setiap kelompok route diberi kolom **fitur pemilik** (19 fitur) | Keputusan Repo §3, §7 | 3.1, 4–9 |
| V4 | **Kontrak publik vs internal.** Modul 2 hanya memakai `App\Contracts\Modul1`; kontrak internal `App\Modules\Modul1\Contracts` hanya antar fitur Modul 1 | SRS NFR-24 (30 Nov), Keputusan Repo R4 | 17 |
| V5 | **Alur penguji** dipertegas: Koordinator TA menginput penguji di Modul 2; dosen hanya melihat menu Anak penguji (tampil hanya bila ada penugasan aktif); ubah dari Modul 1 = 403 | SRS FR-M03-13 (30 Nov), Perubahan Alur Penguji | 7.3, 11 |
| V6 | **Akun Koordinator per prodi.** `PUT /admin/users/{user}/roles` diganti `PUT /admin/users/{user}/role` (satu peran); menambah peran Koordinator ke akun Dosen ditolak; pergantian pemegang akun dicatat di `coordinator_account_holders` | SRS FR-M00-03 AC8–AC9, ERD v1.7 | 4.2 |
| V7 | **PostgreSQL 17.** Pelanggaran partial unique index, `UNIQUE NULLS NOT DISTINCT`, CHECK, dan FK komposit dipetakan ke HTTP 409/422; username disimpan huruf kecil; ID notifikasi `uuid`; waktu `timestamptz` (UTC, tampil WIB) | ERD v1.7, SRS NFR-19 (30 Nov) | 3.4, 3.5 |
| V8 | **Hak unduh file** lewat `FileAccessResolver` yang didaftarkan tiap fitur pemilik `file_id` | Keputusan Repo R9 | 4.4 |
| V9 | **FR-M00-15** (REST API v1 + kontrak) masuk keterlacakan; total 57 FR | SRS Rev 26/30 Nov | 19.1 |
| V10 | Contoh kode diperbarui: namespace `App\Modules\Modul1\Features\<Fitur>`, Policy memakai `GroupAccessGate`, status MoM `pending` (bukan `pending_supervisor`) | Keputusan Repo R2, R8; ERD v1.7 | 18 |

## 1.3 Temuan analisis yang tetap berlaku

| No | Temuan | Dampak ke rancangan |
|---|---|---|
| A1 | REST API v1 + Sanctum dikunci tim; token memakai *ability* per modul + Policy (token tidak menggantikan peran) | `/api/v1` menjadi lapis resmi kedua modul |
| A2 | Nama resource dan status Modul 1 mengikuti ERD (mis. `guidance_schedules`, `document_submissions`, `eligibility_requirements`, `needs_fix`, `pending_lecturer`, `selected`) | Tabel 2.4 |
| A3 | Validasi Turnitin & GenAI oleh **Koordinator TA** (CHECK `validator_account_type = 'coordinator'` di ERD v1.7) | Pembimbing hanya melihat |
| A4 | Modul 2 belum punya SRS, Use Case, atau ERD | Route Modul 2 ditandai **usulan** |
| A5 | F00.9 (tanda tangan digital + QR) bentrok dengan keputusan "sistem tanpa tanda tangan surat" | Tanda tangan atas **data keputusan** + verifikasi QR publik |
| A6 | F07.5 dan F11.4–F11.5 ("generate/terbitkan surat") bentrok dengan "sistem tidak membuat surat" | Ekspor data + unggah PDF bertanda tangan luar sistem |
| A7 | Penguji ditulis Modul 2 hanya lewat `ExaminerAssignmentService` (BR-33) | Tidak ada tulis langsung ke `group_lecturers` |
| A8 | Bobot, rubrik, skala dibaca dari `ta_groups.config_snapshot` (BR-36) | Lewat `ConfigurationReader::snapshotForGroup` |
| A9 | Beranda milik Modul 1; dashboard Modul 2 berupa endpoint `/progress/*` | Ditampilkan sebagai kartu di Beranda |
| A10 | Tidak ada peran Kaprodi, register, Lupa Password, maupun email | Tidak ada route terkait; undangan berupa notifikasi in-app |

# 2. Analisis sistem

## 2.1 Alur end-to-end dan pemilik route

1. **Akun dan konfigurasi (M00–M01, Modul 1).** BAAF mengimpor akun dan mengelola akun Koordinator per prodi; Koordinator TA mengisi periode, tahapan, timeline, dokumen wajib, syarat, bobot, dan skala nilai.
2. **Pendaftaran (M02, Modul 1).** Mahasiswa mendaftar; Koordinator memverifikasi kelayakan.
3. **Kelompok dan pembimbing (M03, Modul 1).** Koordinator membentuk kelompok; kelompok mengajukan judul; dosen mengambil; Koordinator menetapkan dan memublikasikan pembimbing.
4. **Bimbingan (M04, Modul 1).** Jadwal, MoM, LA mingguan, feedback Koordinator, formulir bimbingan.
5. **Dokumen dan kesiapan (M05, Modul 1).** Dokumen per tahap, review pembimbing, Turnitin & GenAI divalidasi Koordinator, layanan kesiapan maju.
6. **Pengajuan seminar/sidang (M06, Modul 2).** Gate dari `ReadinessService` → Surat Pernyataan Siap Maju → verifikasi berkas BAAF → approval Koordinator sesuai rantai konfigurasi.
7. **Penguji dan jadwal (M07, Modul 2).** Koordinator TA memilih calon penguji (dari Modul 1) dan menginput Penguji 1/2 (disimpan lewat kontrak Modul 1); BAAF menyusun dan memublikasikan jadwal. Dosen melihat kelompoknya di menu Anak penguji (Modul 1).
8. **Pelaksanaan dan penilaian (M08, Modul 2).** Daftar hadir, lembar masukan, nilai rubrik, keputusan hasil, kunci nilai + hash, tanda tangan digital.
9. **Revisi (M09, Modul 2).** Daftar revisi, unggah revisi, persetujuan penguji dan pembimbing.
10. **Nilai akhir (M10, Modul 2).** Nilai administrasi, rekap, konversi huruf, finalisasi, publikasi, ekspor.
11. **Kelulusan (M11, Modul 2).** Artefak akhir, verifikasi BAAF, surat kelulusan, tanda siap yudisium.
12. **Pemantauan (M12, Modul 2).** Progres per peran, ekspor rekap, peringatan dini, statistik, kalender.

## 2.2 Aktor dan cakupan datanya

| Kode | Aktor | Sumber peran | Cakupan data | Modul |
|---|---|---|---|---|
| MHS | Mahasiswa | Peran global (impor BAAF) | Data miliknya dan kelompoknya | 1, 2 |
| DSN | Dosen | Peran global | Usulan judul prodinya | 1 |
| PBB | Pembimbing 1/2 | Akun Dosen, per kelompok (`group_lecturers`), aktif setelah dipublikasikan | Kelompok bimbingannya | 1, 2 |
| PBU | Pembimbing Utama (= Pembimbing 1) | Per kelompok | Penyetuju MoM/LA; pengisi Surat Siap Maju | 1, 2 |
| PGJ | Penguji 1/2 | Akun Dosen, per kelompok; ditetapkan Koordinator TA di Modul 2 | Judul, dokumen kerja, jadwal sidang (M1, baca); lembar masukan, nilai, revisi (M2) | 1, 2 |
| KS | Ketua Sidang | Per jadwal sidang (usulan: Penguji 1) | Keputusan hasil dan berita acara | 2 |
| KOOR | Koordinator TA | **Akun khusus per prodi** (terpisah dari akun Dosen), `users.study_program_id` wajib (tanpa spatie teams, v3.1) | Semua data prodinya | 1, 2 |
| BAAF | Biro Administrasi Akademik FITE | Peran global, team 0 | Akun, ruangan, pengumuman, verifikasi berkas, jadwal, kelulusan; lihat lintas prodi | 1, 2 |
| SYS | Sistem (scheduler/antrean) | — | Pengingat, perhitungan, deteksi bentrok | 1, 2 |

Orang yang sama boleh punya akun Dosen dan akun Koordinator dengan username berbeda. Untuk bertindak sebagai Koordinator, ia logout lalu login dengan akun Koordinator (UC-M00-01 A2).

## 2.3 Aturan bisnis yang menjadi aturan route

- **R1 — Satu akun satu peran global.** Akun Koordinator TA terpisah dari akun Dosen dan terikat satu prodi. Peran Pembimbing/Penguji melekat per kelompok (`group_lecturers`). Tidak ada pemilih peran. Akun Dosen yang membuka URL Koordinator = 403 (FR-M00-02 AC4).
- **R2 — Isolasi kelompok.** Data kelompok bersarang di `/groups/{group}/...` dengan scoped binding; akses lintas kelompok = 403/404 (NFR-26). Pemeriksaan keanggotaan lewat `GroupAccessGate`. Berlaku juga untuk data Modul 2.
- **R3 — Batas prodi.** Koordinator hanya mengubah data prodinya (`users.study_program_id` akun Koordinator); BAAF melihat lintas prodi.
- **R4 — Transisi status = aksi POST.** `POST /{resource}/{id}/{aksi}` untuk setujui, kembalikan, batalkan, verifikasi, publikasikan, finalisasi, kunci. Setiap aksi menyimpan pelaku, waktu, dan catatan (NFR-09).
- **R5 — Catatan wajib.** Menolak, mengembalikan, membatalkan, meminta revisi, dan membuka kunci nilai wajib membawa `note`/`reason`; kosong = 422 (BR-19).
- **R6 — Kunci setelah disetujui.** MoM, LA, dokumen, lembar nilai, dan keputusan yang sudah disetujui/dikirim tidak bisa diubah (409); khusus nilai, Koordinator dapat membuka kunci dengan alasan (F08.8).
- **R7 — Jendela timeline.** Aksi di luar jendela kegiatan = 409 beserta tanggal jendela (BR-38).
- **R8 — Unduhan lewat signed URL.** Signed URL 5 menit setelah hak unduh lolos lewat `FileAccessResolver` fitur pemilik file (BR-42).
- **R9 — Rahasia tampil sekali.** Kata sandi awal dan sementara hanya ditampilkan sekali; permintaan ulang = 410.
- **R10 — Satu objek aktif.** Ditegakkan constraint PostgreSQL 17 (NFR-19): satu periode aktif per prodi, satu akun Koordinator aktif per prodi, satu kelompok aktif per mahasiswa, satu usulan aktif per kelompok, satu pemegang per peran dosen, satu template aktif per jenis, satu LA per kelompok per minggu, satu pendaftaran aktif per periode, satu pengajuan aktif per kelompok per tahap (usulan Modul 2); pelanggaran = 409.
- **R11 — Snapshot konfigurasi.** Penilaian, bobot, skala, dan rantai approval Modul 2 membaca `config_snapshot` kelompok (BR-36).
- **R12 — Pembimbing ≠ penguji.** BR-33 ditegakkan dua lapis: `ExaminerAssignmentService` menolak 409, dan indeks unik `group_lecturers (ta_group_id, lecturer_id) WHERE is_active`.
- **R13 — Penguji hanya ditetapkan Koordinator TA** di Modul 2. Menu Anak penguji di Modul 1 baca saja; upaya mengubah = 403.

## 2.4 Resource, tabel, dan fitur pemilik

| Resource URL | Tabel (ERD v1.7) | Fitur pemilik |
|---|---|---|
| `auth`, `me` | `sessions`, `personal_access_tokens`, tabel spatie | M1 `Auth` |
| `admin/users`, `admin/user-imports`, `admin/users/{user}/coordinator-holders` | `users`, `user_imports`, `coordinator_account_holders` | M1 `UserManagement` |
| `study-programs`, `academic-periods`, `rooms` | `study_programs`, `academic_periods`, `rooms` | M1 `MasterData` |
| `files` | `files` | M1 `Files` |
| `notifications` | `notifications` (id `uuid`) | M1 `Notifications` |
| `announcements` | `announcements`, `announcement_attachments`, `announcement_study_program` | M1 `Announcements` |
| `C/profile`, `CP/stages`, `CP/required-documents`, `CP/form-templates`, `CP/copy-config`, `form-templates` | `program_configurations`, `stages`, `stage_approval_steps`, `required_documents`, `form_templates` | M1 `Configuration` |
| `CP/timeline`, `timelines`, `timeline` | `timeline_activities` | M1 `Timeline` |
| `CP/stages/{stage}/assessment-components`, `CP/grade-scale` | `assessment_components`, `component_assessor_shares`, `grade_scales`, `result_classifications` | M1 `Grading` |
| `CP/eligibility-requirements`, `registrations`, `me/registration` | `eligibility_requirements`, `ta_registrations`, `registration_requirement_items` | M1 `Registration` |
| `groups`, `supervisor-mappings`, `change-requests`, `lecturer/*`, `exports/supervisor-sk` | `ta_groups`, `group_members`, `group_lecturers`, `group_change_requests` | M1 `Grouping` |
| `topics`, `title-proposals`, `title-change-requests`, `supervisor-validations` | `topics`, `title_proposals`, `title_change_requests` | M1 `Titles` |
| `guidance-schedules`, `meeting-minutes`, `action-items`, `guidance-forms`, `integrations/google-calendar` | `guidance_schedules`, `minutes_of_meetings`, `mom_attendances`, `action_items`, `guidance_forms`, `google_calendar_tokens` | M1 `Guidance` |
| `weekly-reports`, `CP/weekly-report-settings` | `weekly_activity_reports`, `la_feedbacks` (pengaturan di `program_configurations`) | M1 `WeeklyReports` |
| `document-submissions`, `similarity-checks`, `groups/{group}/stages/{stage}/documents` | `document_submissions`, `document_reviews`, `similarity_checks` | M1 `Documents` |
| `groups/{group}/readiness` | — (komposisi) | M1 `Readiness` |
| `monitoring/inactive-groups`, `monitoring/weekly-reports/missing` | — (komposisi) | M1 `Monitoring` |
| `groups/{group}/workspace` | — (komposisi) | M1 `Workspace` |
| `dashboard` | — (komposisi) | M1 `Dashboard` |
| `assessment-submissions` | `assessment_submissions`, `submission_approvals`, `readiness_statements` *(usulan)* | M2 (M06) |
| `assessment-schedules`, `me/availabilities`, `groups/{group}/examiners` | `assessment_schedules`, `schedule_participants`, `lecturer_availabilities` *(usulan)*; penguji di `group_lecturers` lewat kontrak M1 | M2 (M07) |
| `attendance`, `feedback-sheets`, `score-sheets`, `decision`, `signatures`, `verify` | `assessment_attendances`, `feedback_sheets`, `score_sheets`, `score_items`, `assessment_decisions`, `digital_signatures` *(usulan)* | M2 (M08) |
| `revisions`, `extension-requests` | `revisions`, `revision_items`, `revision_approvals`, `revision_extensions` *(usulan)* | M2 (M09) |
| `final-grades`, `administration-scores`, `grade-appeals` | `final_grades`, `administration_scores`, `grade_appeals` *(usulan)* | M2 (M10) |
| `final-artifacts`, `graduation-letters`, `graduation`, `repository` | `final_artifacts`, `graduation_letters`, `graduation_statuses` *(usulan)* | M2 (M11) |
| `progress`, `reports`, `calendar` | dibaca dari M1 (lewat kontrak) + M2 | M2 (M12) |

Tabel infrastruktur Laravel (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`) dimiliki `App\Shared` dan tidak punya route.

# 3. Konvensi desain route (berlaku untuk kedua modul)

Semua endpoint API ada di bawah `/api/v1`, memakai nama resource bahasa Inggris (kebab-case, jamak), dan mengembalikan JSON. URL halaman web memakai bahasa Indonesia (NFR-15); nama route memakai bahasa Inggris. URL **tidak** diberi prefix modul; kepemilikan ditandai lewat letak file route dan prefix nama route (`m1.`/`m2.`).

## 3.1 Struktur file

```
app/
├─ Models/User.php                      kernel bersama
├─ Modules/
│  ├─ Modul1/
│  │  ├─ Modul1ServiceProvider.php      memuat route, view, bindings semua fitur
│  │  ├─ Contracts/<Domain>/            kontrak INTERNAL + DTO (tanpa sub-folder Data/)
│  │  └─ Features/<Fitur>/              19 fitur (Auth ... Dashboard)
│  │     ├─ bindings.php
│  │     ├─ Http/{Controllers,Requests,Resources}
│  │     ├─ Livewire/ Models/ Policies/ Services/ Data/ Views/
│  │     └─ routes/
│  │        ├─ web.php                  halaman Blade/Livewire
│  │        ├─ api.php                  /api/v1, auth:sanctum + abilities:modul1:*
│  │        └─ api.guest.php            hanya fitur Auth (login, token)
│  └─ Modul2/ (pola sama, Kelompok 5, ability modul2:*)
├─ Contracts/{Modul1,Modul2}/<Domain>/  kontrak PUBLIK + DTO (tanpa sub-folder Data/); Modul1/Fakes/ berisi Fake + SampleData
└─ Shared/                              middleware, ApiResponse, rule file
routes/web.php, routes/api.php          hanya route global (mis. health check)
```

File route fitur memakai **nama pendek** (mis. `meeting-minutes.approve`); prefix `m1.` (web) dan `api.v1.m1.` (API) ditambahkan provider.

## 3.2 Penamaan

| Unsur | Aturan | Contoh |
|---|---|---|
| Path API | `/api/v1/{resource}` jamak, kebab-case | `/api/v1/assessment-schedules/{assessmentSchedule}` |
| Data milik kelompok | Bersarang di kelompok (scoped binding) | `/api/v1/groups/{group}/meeting-minutes` |
| Data milik jadwal sidang | Bersarang di jadwal | `/api/v1/assessment-schedules/{assessmentSchedule}/score-sheets` |
| Transisi status | `POST /{resource}/{id}/{aksi}` | `POST /api/v1/meeting-minutes/{meetingMinute}/approve` |
| Konteks pengguna | Prefix `/me` | `GET /api/v1/me/group` |
| Fitur khusus BAAF (akun) | Prefix `/admin` | `POST /api/v1/admin/user-imports` |
| Konfigurasi | `C` = `/config/study-programs/{studyProgram}`, `CP` = `C/periods/{period}` | `CP/stages` |
| Ekspor | Prefix `/exports` | `GET /api/v1/exports/final-grades` |
| Pemantauan/laporan | Prefix `/monitoring`, `/reports` | `GET /api/v1/monitoring/inactive-groups` |
| Nama route API | `api.v1.m1.<resource>.<aksi>` / `api.v1.m2.<resource>.<aksi>` | `api.v1.m2.score-sheets.submit` |
| Nama route web | `m1.<area>.<halaman>` / `m2.<area>.<halaman>` | `m2.schedules.index` |
| View | Namespace `modul1-<slug-fitur>` | `modul1-weekly-reports::index` |

## 3.3 Middleware stack

| Lapisan | Web | API |
|---|---|---|
| Global | `web` (session, CSRF), `ForceHttps` + HSTS | `api`, `statefulApi()` (Sanctum SPA), `ForceHttps`, CORS dari env |
| Autentikasi | `auth` | `auth:sanctum` |
| Ability token | — | `abilities:modul1:*` (route Modul 1) / `abilities:modul2:*` (route Modul 2). Hanya membatasi personal access token; sesi SPA lolos otomatis |
| Peran global | `role:baaf`, `role:koordinator`, `role:mahasiswa`, `role:dosen` | sama |
| Otorisasi objek | `can:<ability>,<model>` + Policy (memakai `GroupAccessGate`) | sama |
| Rate limit | `throttle:web` 60/menit | `throttle:api` 60/menit |
| Khusus | `throttle:login`, `throttle:uploads`, `throttle:imports`, `throttle:verify`, `signed` untuk unduhan | sama |

Tidak ada middleware peran aktif. Koordinator dibatasi prodinya oleh Policy yang membandingkan `study_program_id` akun dengan prodi objek. spatie dipakai tanpa *teams* (ERD v1.8), jadi tidak ada team yang dipasang saat login (v3.1, W16). Setelah `auth`, stack Modul 1 menjalankan `EnsureAccountIsActive` (akun nonaktif: API 401 + token dicabut, web logout) dan `EnsurePasswordIsChanged` (`must_change_password`: web ke `/profil/kata-sandi`, API 403 `password_change_required`).

## 3.4 Format respons

Sukses tunggal: `{ "data": { ... } }`. Sukses daftar: `{ "data": [ ... ], "meta": { "current_page", "per_page", "total" }, "links": { ... } }`. Error: `{ "message": "...", "errors": { "field": ["..."] } }`. Penolakan gate/aturan status menambahkan `"reasons": [ { "code", "message", "student_id?" } ]`.

Daftar mendukung `?page=`, `?per_page=` (bawaan 15, maks. 100), `?filter[<kolom>]=`, `?sort=` (awalan `-` menurun), dan `?search=`. Waktu disimpan `timestamptz` (UTC) dan dikirim ISO 8601 dengan zona `+07:00` (WIB). Username diterima tanpa peka huruf besar/kecil dan disimpan huruf kecil.

## 3.5 Kode HTTP

| Kode | Dipakai saat |
|---|---|
| 200 | Baca, ubah, atau aksi transisi berhasil |
| 201 | Resource baru dibuat |
| 202 | Proses diterima dan berjalan di antrean (impor/ekspor besar) |
| 204 | Hapus berhasil, logout |
| 401 | Belum login atau token tidak sah |
| 403 | Tidak berhak (peran, kelompok, prodi, ability token, signed URL kedaluwarsa) |
| 404 | Resource tidak ada, atau bukan milik induk di URL (scoped binding) |
| 409 | Bentrok status: sudah ada yang aktif, terkunci, jendela tutup, gate gagal, bentrok jadwal, BR-33. Juga pelanggaran unique index PostgreSQL (SQLSTATE `23505`) yang lolos dari pemeriksaan Service |
| 410 | Rahasia sekali tampil sudah diambil |
| 419 | Token CSRF tidak ada atau kedaluwarsa |
| 422 | Validasi Form Request gagal, termasuk catatan wajib kosong. Pelanggaran CHECK constraint (SQLSTATE `23514`) dipetakan ke 422 |
| 429 | Melebihi rate limit; header `Retry-After` dikirim |

Pemetaan SQLSTATE dilakukan satu kali di exception handler `App\Shared`, sehingga constraint database tidak pernah menghasilkan 500.

# BAGIAN A — MODUL 1 (Kelompok 4)

Bagian 4–9 adalah route Modul 1. Path API ditulis tanpa prefix `/api/v1`. Semua endpoint memakai `auth:sanctum` + `abilities:modul1:*` + `throttle:api`, kecuali yang ditandai *guest*. Nama route ditulis tanpa prefix `m1.`/`api.v1.m1.`.

# 4. M00 — Core Platform, Akses & Keamanan

## 4.1 Autentikasi dan profil — fitur `Auth` (FR-M00-01, -02, -10, -15)

| HTTP | Endpoint | Aktor | Otorisasi / middleware | FR | Keterangan |
|---|---|---|---|---|---|
| GET | `/sanctum/csrf-cookie` | *guest* | bawaan Sanctum | M00-01 | Wajib sebelum login SPA; tanpa prefix `/api/v1` |
| POST | `/auth/login` | *guest* | `throttle:login` (`api.guest.php`; tanpa `guest`, v3.1 W6) | M00-01, M00-10 | Body `username`, `password`. Login sesi SPA, regenerasi ID sesi. 422 bila salah/nonaktif, atau bila asal permintaan bukan domain stateful (pakai `/auth/tokens`); 429 setelah 5 gagal/menit |
| POST | `/auth/tokens` | *guest* | `throttle:login` (`api.guest.php`) | M00-15 AC1 | Body `username`, `password`, `device_name`, `abilities[]` ⊆ {`modul1:*`, `modul2:*`}. Nilai lain = 422. Mengembalikan `token` sekali tampil |
| DELETE | `/auth/tokens/current` | Semua (token) | `auth:sanctum` | M00-15 | Cabut token yang sedang dipakai. 204 |
| POST | `/auth/logout` | Semua | `auth:sanctum` | M00-10 | Hapus sesi atau cabut token aktif. 204 |
| GET | `/me` | Semua | — | M00-01, M03-10 | Profil: nama, username, kelas, prodi, **peran global**, kelompok TA (MHS), `must_change_password`, `menus[]` sesuai peran (termasuk `examined_groups` hanya bila ada penugasan penguji aktif) |
| PUT | `/me/password` | Semua | `throttle:login` | M00-01 AC4–AC5, M00-10 | Body `current_password`, `password`, `password_confirmation`. Mengakhiri sesi dan token lain |
| GET | `/me/group` | MHS | — | M00-14, M03-11 | Kelompok TA milik mahasiswa; `data: null` bila belum dipetakan |

FR-M00-02 (RBAC per akun) tidak punya route sendiri: ditegakkan `role:*`, Policy, dan `GroupAccessGate`. Akun Dosen yang membuka route `role:koordinator` = 403 (AC4).

## 4.2 Kelola akun dan impor — fitur `UserManagement` (FR-M00-03)

Semua endpoint memakai `role:baaf` (lainnya 403, AC6).

| HTTP | Endpoint | Otorisasi | Keterangan |
|---|---|---|---|
| GET | `/admin/users` | `viewAny,User` | Filter `role`, `study_program_id`, `status`, `search` |
| POST | `/admin/users` | `create,User` | Body `name`, `username` (3–30 karakter: huruf kecil, angka, `.`, `_`, `-`), `role` (satu peran: `mahasiswa`/`dosen`/`koordinator`/`baaf`; menentukan `account_type`), `study_program_id` (wajib untuk `mahasiswa`/`dosen`/`koordinator`, dilarang untuk `baaf`), `class?` (hanya mahasiswa). Prodi sudah punya akun Koordinator aktif = 409 `coordinator_already_active` (AC9). Kata sandi awal tampil sekali |
| GET | `/admin/users/{user}` | `view,user` | Detail akun, peran, dan (untuk akun Koordinator) pemegang saat ini |
| PUT | `/admin/users/{user}` | `update,user` | Ubah nama, kelas, prodi |
| PATCH | `/admin/users/{user}/status` | `update,user` | Body `is_active`. Nonaktifkan, tidak menghapus. Mengaktifkan akun Koordinator saat prodi sudah punya yang aktif = 409 |
| PUT | `/admin/users/{user}/role` | `assignRole,user` | Body `role`. **v3.1 (W2):** `account_type` tidak dapat diubah setelah akun dibuat (ERD [D1]), jadi endpoint ini hanya **menyamakan peran spatie** dengan `account_type` akun (perbaikan data). `role` yang berbeda dari jenis akun = 422 "Peran akun tidak dapat diubah setelah akun dibuat. Nonaktifkan akun ini lalu buat akun baru dengan peran yang benar"; ke `koordinator` dari akun lain = 422 "Satu akun Koordinator aktif per prodi; buat akun terpisah" (AC9) |
| GET | `/admin/users/{user}/coordinator-holders` | `view,user` | Riwayat pemegang akun Koordinator (`coordinator_account_holders`): dosen pemegang (`lecturer_id` + nama), `started_at`, `ended_at`, `assigned_by` |
| POST | `/admin/users/{user}/coordinator-holders` | `update,user` | **v3.1 (W1):** Body `lecturer_id` (akun Dosen **aktif** dari prodi akun Koordinator; selain itu 422), `started_at` (`Y-m-d`; harus setelah `started_at` pemegang saat ini, selain itu 422). Pemegang lama ditutup `ended_at = started_at − 1 hari` dalam satu transaksi; dua pemegang aktif dicegah indeks unik parsial (409). Hanya untuk akun `coordinator` (lainnya 422). Dipakai saat Koordinator berganti tanpa membuat akun baru; alternatif AC8 (nonaktifkan akun lama + buat akun baru) tetap didukung |
| POST | `/admin/users/{user}/password-reset` | `resetPassword,user` | Body `identity_verified: true` (wajib, AC4 → 422) dan `identity_type` (`KTM`/`KTP`/`kartu_pegawai`, disimpan di `password_reset_identity`). Semua sesi akun diakhiri; kata sandi sementara tampil sekali (AC3) dan `must_change_password = true` |
| GET | `/admin/user-imports/template` | — | Template Excel (tanpa email; kolom kelas opsional; tanpa peran Koordinator) |
| POST | `/admin/user-imports` | `throttle:imports` | Multipart `file` (.xlsx atau .csv, ≤ 5 MB). 202 + ringkasan impor; 500 baris ≤ 60 detik (AC1). **v3.1:** masih diproses sinkron di dalam permintaan sampai worker `queue:work` dijalankan (M19); bentuk respons tidak berubah saat pindah ke antrean |
| GET | `/admin/user-imports/{import}` | pemilik impor | Ringkasan: dibuat, ditolak + nomor baris + alasan (AC2) |
| GET | `/admin/user-imports/{import}/credentials` | pemilik impor | Daftar kata sandi awal satu kali; berikutnya 410 (AC5) |

Akun Koordinator tidak dibuat lewat impor; dibuat seeder atau `POST /admin/users`. Kolom `coordinator_account_holders` sudah ditetapkan di ERD v1.8.2 (`coordinator_user_id`, `lecturer_id`, `started_at`, `ended_at`, `assigned_by`). **Masih perlu keputusan Kelompok 4:** endpoint pemegang dipakai di UI, atau cukup pola AC8 (build plan §8).

## 4.3 Master data — fitur `MasterData` (FR-M00-04)

| HTTP | Endpoint | Aktor | Keterangan |
|---|---|---|---|
| GET | `/study-programs` | Semua | Daftar prodi (ditambah lewat seeder) |
| GET | `/academic-periods` | KOOR, BAAF | Filter `study_program_id`, `status`. KOOR dibatasi prodinya |
| POST | `/academic-periods` | KOOR (prodinya) | `end_date > start_date` (CHECK → 422). Tanggal mulai menjadi acuan minggu ke-n |
| PUT | `/academic-periods/{period}` | KOOR (prodinya) | BAAF = 403 (AC4) |
| POST | `/academic-periods/{period}/activate` | KOOR (prodinya) | 409 bila prodi sudah punya periode aktif (AC3, partial unique index) |
| POST | `/academic-periods/{period}/deactivate` | KOOR (prodinya) | Pengganti hapus untuk data terpakai |
| DELETE | `/academic-periods/{period}` | KOOR (prodinya) | 409 bila sudah dipakai |
| GET, POST | `/rooms` | BAAF (KOOR lihat) | Data ruangan untuk penjadwalan Modul 2 |
| PUT, DELETE | `/rooms/{room}` | BAAF | DELETE 409 bila terpakai |
| PATCH | `/rooms/{room}/status` | BAAF | Aktif/nonaktif |

Kalender semester diisi sebagai kegiatan bertipe `info` di timeline (bagian 5).

## 4.4 File, notifikasi, dan pengumuman — fitur `Files`, `Notifications`, `Announcements` (FR-M00-05, -07, -08, -13)

| HTTP | Endpoint | Aktor | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|
| GET | `/files/{file}` | Pemilik hak | `FileAccessService::canView` | M00-05 | Metadata: pengunggah, tahap, versi aktif, waktu, `checksum_sha256` |
| POST | `/files/{file}/download-url` | Pemilik hak | `FileAccessService::canDownload` | M00-05 AC3 | `url` signed + `expires_at` (5 menit) |
| POST | `/files/{file}/preview-url` | Pemilik hak | `FileAccessService::canView` | M05-06 (Should) | **v3.1 (W4).** `url` signed ke halaman pratinjau + `expires_at` (5 menit) |
| GET | `/file/{file}/unduh` (web, bukan `/api/v1`) | Pemilik hak | web, `signed`, `auth` | M00-05 AC4 | **v3.1 (W4):** semula `/files/{file}/download`. Signature kedaluwarsa = 403; checksum SHA-256 diperiksa ulang. Butuh sesi web; klien token membuka URL dari `download-url` di sesi yang sudah login |
| GET | `/file/{file}/pratinjau` (web) | Pemilik hak | web, `signed`, `auth` | M05-06 (Should) | **v3.1 (W4):** semula `/files/{file}/preview`. `Content-Disposition: inline` untuk PDF |
| GET | `/notifications` | Semua | milik sendiri | M00-07 | Filter `unread=1`; `id` bertipe `uuid`; berisi `target_url` |
| GET | `/notifications/unread-count` | Semua | milik sendiri | M00-07 AC1 | Angka lonceng (polling 30 detik) |
| POST | `/notifications/{notification}/read` | Semua | `update,notification` | M00-07 AC2–AC3 | Milik orang lain = 403 |
| POST | `/notifications/read-all` | Semua | milik sendiri | M00-07 AC2 | — |
| GET | `/announcements` | Semua | sesuai target prodi | M00-13 | Hanya terbit dan belum lewat Exp. Date; disematkan di atas; filter `category`; 20 per halaman. **v3.1 (W5):** `?scope=mine` (KOOR, BAAF) = semua buatan sendiri termasuk draf dan yang kedaluwarsa |
| GET | `/announcements/{announcement}` | Semua | `view,announcement` | M00-13 AC4 | Di luar target = 403 (BAAF melihat semua prodi); draf dan yang kedaluwarsa hanya untuk pembuat, lainnya 404 |
| POST | `/announcements` | KOOR, BAAF | `create,Announcement` | M00-13 | **v3.1 (W5):** selalu membuat **draf** (`published_at` NULL). Body `category` (KOOR: `coordinator`/`info`; BAAF: `fite`/`baaf`/`info`), `title`, `body` (teks polos, disimpan di `content`), `target_type` (`all`/`program`) + `study_program_ids[]` (wajib bila `program`; Koordinator selalu prodinya), `expires_at`, `published_place` (bawaan `Sitoluama`), `is_pinned`. Draf boleh belum lengkap |
| PUT | `/announcements/{announcement}` | Pembuat | `update,announcement` | M00-13 | Pengumuman yang sudah terbit tetap harus lengkap (422) |
| DELETE | `/announcements/{announcement}` | Pembuat | `delete,announcement` | M00-13 | 204 |
| POST | `/announcements/{announcement}/publish` | Pembuat | `update,announcement` | M00-13 AC1–AC2 | 422 bila kolom wajib kosong atau Exp. Date lewat. Mengisi `published_at` dan mengirim notifikasi ke akun aktif di target (setelah commit) |
| POST | `/announcements/{announcement}/pin` | Pembuat | `update,announcement` | M00-13 AC3 | Body `pinned` |
| POST | `/announcements/{announcement}/attachments` | Pembuat | `update,announcement`, `throttle:uploads` | M00-08 | PDF ≤ 10 MB; mengganti lampiran lama. Dipakai untuk SK Pembimbing dan SK Penguji |
| DELETE | `/announcements/{announcement}/attachments/{file}` | Pembuat | `update,announcement` | M00-08 | 204 |

**Hak unduh.** `Files` tidak mengenal fitur lain. Setiap fitur yang menyimpan `file_id` (Registration, Guidance, WeeklyReports, Documents, Configuration, Announcements, Titles, dan Modul 2) mendaftarkan `FileAccessResolver` di `bindings.php` (tag `modul1.file_access`). `FileAccessService` menanyai resolver sampai satu mengenali file itu; tidak ada yang mengenali = 404.

Unggahan tidak punya endpoint umum; setiap file diunggah lewat endpoint fiturnya lalu dicatat oleh `FileStorageService`.

## 4.5 Beranda — fitur `Dashboard` (FR-M00-14)

| HTTP | Endpoint | Aktor | FR | Keterangan |
|---|---|---|---|---|
| GET | `/dashboard` | Semua | M00-14 | Pengumuman, timeline prodi, kartu sesuai peran akun (MHS: kelompok; DSN: "2 kelompok bimbingan · 3 kelompok uji"; KOOR: antrean; BAAF: ringkasan lintas prodi), kartu progres Modul 2 (`AssessmentStatusProvider`), pengingat ganti kata sandi |

## 4.6 Halaman web M00

| URL | Nama route | Komponen | Aktor | Fitur |
|---|---|---|---|---|
| `/login` | `login` (tanpa prefix `m1.`) | Blade (Fortify) | *guest* | Auth |
| `/dashboard` | `dashboard` | Halaman Beranda | Semua | Dashboard |
| `/` dan `/beranda` | — / `beranda` | Pengalihan ke `/dashboard` (v3.1) | Semua | Dashboard |
| `/profil` | `profile.show` | Controller + Blade (v3.1) | Semua | Auth |
| `/profil/kata-sandi` (GET, PUT) | `profile.password`, `profile.password.update` | Controller + Blade (v3.1); halaman wajib bila `must_change_password` | Semua | Auth |
| `/notifikasi` | `notifications.index` | `Livewire\Notifications\Index` | Semua | Notifications |
| `/pengumuman` | `announcements.index` | Daftar pengumuman (v3.1) | Semua | Announcements |
| `/pengumuman/{announcement}` | `announcements.show` | `Livewire\Announcements\Show` | Semua | Announcements |
| `/kelola/pengumuman` | `announcements.manage` | `Livewire\Announcements\Manage` | KOOR, BAAF | Announcements |
| `/kelola-akun` | `akun.index` | Satu halaman Livewire: daftar + filter, tambah/ubah, aktif/nonaktif, reset kata sandi, impor (v3.1; semula `/kelola/akun`, `/kelola/akun/{user}`, `/kelola/akun/impor`) | BAAF | UserManagement |
| `/kelola-akun/template-impor` | `akun.import-template` | Unduh template impor (v3.1) | BAAF | UserManagement |
| `/kelola-akun/impor/{userImport}/kata-sandi` | `akun.import-credentials` | Unduh kata sandi awal satu kali (v3.1) | BAAF | UserManagement |
| `/master/periode` | `master.periods` | `Livewire\Periods` | KOOR | MasterData |
| `/master/ruangan` | `master.rooms` | `Livewire\Rooms` | BAAF | MasterData |
| `/file/{file}/unduh` | `files.download` | Controller (`signed`) | Pemilik hak | Files |
| `/file/{file}/pratinjau` | `files.preview` | Controller (`signed`), v3.1 | Pemilik hak | Files |

Tidak ada dropdown peran di header. Halaman yang belum dibangun bisa tampil sebagai **prototipe** (fitur `Prototypes`, data contoh, `MODUL1_PROTOTYPE_PAGES`); prototipe hanya didaftarkan bila nama route-nya belum dipakai fitur asli, jadi halaman asli wajib memakai nama route yang sama dengan menu (`config/modul1.php`).

# 5. M01 — Konfigurasi Prodi & Periode — fitur `Configuration`, `Timeline`, `Grading`, `Registration`

Semua route berada di bawah `C` = `/config/study-programs/{studyProgram}`; Policy membandingkan `studyProgram` dengan prodi akun Koordinator (R3). Mengubah: hanya KOOR prodi itu. Melihat: KOOR prodi itu, BAAF, serta MHS/DSN untuk data yang mereka perlukan. `CP` = `C/periods/{period}`; binding `{period}` di-scope ke `{studyProgram}` (FK komposit `academic_periods(id, study_program_id)`).

| HTTP | Endpoint | Aktor | Fitur | FR | Keterangan |
|---|---|---|---|---|---|
| GET | `C/profile` | KOOR, BAAF | Configuration | M01-01 | Parameter prodi (batas anggota, minimum bimbingan, kuota, frekuensi LA, dll.) |
| PUT | `C/profile` | KOOR prodi | Configuration | M01-01 AC1, AC4 | Prodi lain = 403 |
| GET | `CP/stages` | KOOR, BAAF | Configuration | M01-02 | Tahap + fase + mode + rantai approval |
| POST | `CP/stages` | KOOR prodi | Configuration | M01-02 AC1 | `name`, `phase`, `mode` (`approval_chain`/`timeline_only`) |
| PUT | `CP/stages/{stage}` | KOOR prodi | Configuration | M01-02 AC3 | Nama ganda/kosong = 422 |
| DELETE | `CP/stages/{stage}` | KOOR prodi | Configuration | M01-02 | 409 bila dipakai kelompok |
| PATCH | `CP/stages/{stage}/status` | KOOR prodi | Configuration | M01-02 | **v3.1 (W7).** Body `is_active`; nonaktifkan tahap tanpa menghapus |
| PUT | `CP/stages/order` | KOOR prodi | Configuration | M01-02 | Body `stage_ids[]` |
| PUT | `CP/stages/{stage}/approval-steps` | KOOR prodi | Configuration | M01-02 AC2 | Body `steps[]` (`supervisor`, `coordinator`); tanpa Kaprodi |
| GET | `CP/timeline` | KOOR, BAAF, MHS/DSN prodinya | Timeline | M01-03 AC1, AC4 | Minggu 1–22 + kegiatan + jendela Normal/Tambahan |
| POST | `CP/timeline/activities` | KOOR prodi | Timeline | M01-03 | `name`, `activity_type` (`ta_activity`/`info`), `week_number`, `stage_id?`, `normal_open_at`, `normal_close_at`, `extra_open_at?`, `extra_close_at?` |
| PUT | `CP/timeline/activities/{activity}` | KOOR prodi | Timeline | M01-03 AC3 | Tutup < buka = 422 (juga CHECK DB) |
| DELETE | `CP/timeline/activities/{activity}` | KOOR prodi | Timeline | M01-03 | 204 |
| GET | `/config/timeline-import-template` | KOOR | Timeline | M01-03 | Template .xlsx/.csv |
| POST | `CP/timeline/import` | KOOR prodi | Timeline | M01-03 AC2–AC3 | `throttle:imports`. Ringkasan + baris ditolak |
| GET | `/timelines` | BAAF | Timeline | M01-03 AC4 | Timeline semua prodi periode aktif, baca saja |
| GET | `/timeline` | Semua | Timeline | M01-03 AC4 | **v3.1 (W7).** Timeline periode aktif prodi pengguna + `can_edit`; `data: null` bila prodi belum punya periode aktif; akun tanpa prodi (BAAF) = isi `/timelines` |
| GET | `CP/required-documents` | KOOR, BAAF, MHS, DSN prodinya | Configuration | M01-04 | **v3.1 (W7).** Semua dokumen wajib periode itu (semua tahap) |
| GET | `CP/stages/{stage}/required-documents` | KOOR, BAAF, MHS, DSN prodinya | Configuration | M01-04 | Checklist dokumen tahap |
| POST | `CP/stages/{stage}/required-documents` | KOOR prodi | Configuration | M01-04 AC1–AC3 | `name`, `allowed_formats`, `max_size_mb` (> 0), `scope` (`per_group`/`per_student`), `is_required`, `turnitin_limit`, `genai_limit` (0–100) |
| PUT, DELETE | `CP/required-documents/{requiredDocument}` | KOOR prodi | Configuration | M01-04 | DELETE 409 bila sudah ada unggahan |
| GET | `CP/eligibility-requirements` | KOOR, BAAF, MHS prodinya | Registration | M01-05 | Checklist syarat kelayakan |
| POST | `CP/eligibility-requirements` | KOOR prodi | Registration | M01-05 AC1, AC3 | `name`, `value_type` (`number`/`letter`/`file_only`), `min_value`, `alternatives?`, `requires_proof` |
| PUT, DELETE | `CP/eligibility-requirements/{eligibilityRequirement}` | KOOR prodi | Registration | M01-05 | — |
| PATCH | `CP/eligibility-requirements/{eligibilityRequirement}/status` | KOOR prodi | Registration | M01-05 AC2 | Nonaktifkan untuk periode itu |
| GET | `CP/stages/{stage}/assessment-components` | KOOR, BAAF | Grading | M01-06 | Komponen, bobot, porsi penilai, rubrik |
| PUT | `CP/stages/{stage}/assessment-components` | KOOR prodi | Grading | M01-06 AC1–AC2 | Simpan sekaligus; total ≠ 100% = 422 dengan selisih. **v3.1 (W12):** komponen diikat per fase tahap (`ta_1`/`ta_2`), jadi tahap dengan fase sama berbagi satu pohon (Q-27); hapus 409 bila periode sudah punya kelompok/nilai |
| GET | `CP/grade-scale` | KOOR, BAAF | Grading | M01-07 | Rentang huruf, minimum lulus, klasifikasi hasil |
| PUT | `CP/grade-scale` | KOOR prodi | Grading | M01-07 AC1–AC2 | Tumpang tindih/celah 0–100 = 422 |
| POST | `CP/copy-config` | KOOR prodi | Configuration | M01-08 (Should) | Body `source_period_id`, `overwrite`. 409 bila tujuan berisi dan `overwrite` false. Memanggil Timeline, Grading, Registration lewat kontrak internal dalam satu transaksi |
| GET | `CP/form-templates` | KOOR | Configuration | M04-10 | Template aktif per jenis (`mom`, `la`, `spm_sempro`) |
| POST | `CP/form-templates` | KOOR prodi | Configuration | M04-10 AC2–AC3 | Multipart `type` + `file` (DOC/DOCX ≤ 5 MB); versi baru menggantikan yang aktif (partial unique index) |
| GET, PUT | `CP/weekly-report-settings` | KOOR prodi | WeeklyReports | M04-15 (Should) | `deadline_day`, `deadline_time`, `reminder_hours_before` |

Perubahan konfigurasi tidak mengubah kelompok berjalan, karena kelompok menyimpan `config_snapshot` (BR-36).

## Halaman web M01

v3.1: halaman yang sudah ada adalah dokumen wajib, syarat kelayakan, penilaian, skala nilai, dan template form; masing-masing punya halaman pemilih prodi/periode tanpa parameter (`/konfigurasi/dokumen-wajib` → `config.required-documents.home`, begitu juga `syarat-kelayakan`, `penilaian`, `skala-nilai`, `template-form`), serta `/konfigurasi` (`konfigurasi.index`) sebagai pintu masuk. Profil dan tahapan masih lewat API; `/timeline` masih prototipe.

| URL | Nama route | Aktor |
|---|---|---|
| `/konfigurasi` | `konfigurasi.index` | KOOR (v3.1) |
| `/konfigurasi/{studyProgram}` | `config.profile` | KOOR |
| `/konfigurasi/{studyProgram}/{period}/tahapan` | `config.stages` | KOOR |
| `/konfigurasi/{studyProgram}/{period}/timeline` | `config.timeline` | KOOR |
| `/konfigurasi/{studyProgram}/{period}/dokumen-wajib` | `config.required-documents` | KOOR |
| `/konfigurasi/{studyProgram}/{period}/syarat-kelayakan` | `config.eligibility` | KOOR |
| `/konfigurasi/{studyProgram}/{period}/penilaian` | `config.assessment` | KOOR |
| `/konfigurasi/{studyProgram}/{period}/skala-nilai` | `config.grade-scale` | KOOR |
| `/konfigurasi/{studyProgram}/{period}/template-form` | `config.form-templates` | KOOR |
| `/timeline` | `timeline.show` | Semua (MHS/DSN: prodinya; BAAF: semua prodi) |

# 6. M02 — Pendaftaran & Kelayakan — fitur `Registration`

Status pendaftaran: `draft` → `pending` → `eligible` / `needs_fix` / `ineligible`; `needs_fix` → `pending` lewat ajukan ulang. Mahasiswa hanya mengakses pendaftarannya; Koordinator memutuskan; BAAF hanya melihat (FR-M02-03 AC4).

| HTTP | Endpoint | Aktor | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|
| GET | `/me/registration` | MHS | milik sendiri | M02-01, M02-04 | Pendaftaran periode aktif + checklist + status; `data: null` bila belum ada |
| POST | `/registrations` | MHS | `create,Registration` | M02-01 AC1–AC3 | Membuat draf. 409 bila jendela tutup (R7) atau sudah ada pendaftaran di periode itu (R10, unik `student_id, academic_period_id`; yang `ineligible` mendaftar lagi di periode berikutnya). **v3.1 (W8):** jendela dibaca dari kegiatan timeline yang namanya diawali "Pendaftaran" (Q-24) |
| PUT | `/registrations/{registration}` | MHS | `update,registration` (`draft`/`needs_fix`) | M02-01 AC2 | Simpan draf: nilai per item |
| POST | `/registrations/{registration}/evidences` | MHS | `update,registration`, `throttle:uploads` | M02-02 | Multipart `eligibility_requirement_id`, `value`, `selected_alternative?`, `file` |
| DELETE | `/registrations/{registration}/evidences/{evidence}` | MHS | `update,registration` | M02-02 | Hanya selama draf/perlu perbaikan |
| POST | `/registrations/{registration}/submit` | MHS | `submit,registration` | M02-01 AC1, M02-02 AC2 | 422 bila item wajib kosong; notifikasi ke Koordinator |
| POST | `/registrations/{registration}/resubmit` | MHS | `submit,registration` (`needs_fix`) | M02-04 AC1, AC3 | 422 bila item bertanda belum diganti. Tidak dibatasi jendela pendaftaran (v3.1, perlu konfirmasi Q-24) |
| GET | `/registrations/{registration}/history` | MHS, KOOR, BAAF | `view,registration` | M02-04 AC2 | Pengajuan dan keputusan beserta alasan |
| GET | `/registrations` | KOOR, BAAF | `viewAny,Registration` | M02-03 AC1 | Antrean. Filter `status`, `period_id`; KOOR dibatasi prodinya |
| GET | `/registrations/{registration}` | MHS (miliknya), KOOR, BAAF | `view,registration` | M02-03 AC1 | Item + bukti + nilai minimum |
| POST | `/registrations/{registration}/verify` | KOOR | `verify,registration` | M02-03 AC2–AC3 | Body `decision` (`eligible`/`needs_fix`/`ineligible`), `items[]` (`eligibility_requirement_id`, `check_result`, `needs_fix`), `reason` (wajib bila bukan `eligible`) |

## Halaman web M02

| URL | Nama route | Aktor |
|---|---|---|
| `/pendaftaran` | `registration.form` | MHS |
| `/pendaftaran/riwayat` | `registration.history` | MHS |
| `/verifikasi-kelayakan` | `registrations.queue` | KOOR, BAAF (lihat) |
| `/verifikasi-kelayakan/{registration}` | `registrations.show` | KOOR, BAAF (lihat) |

# 7. M03 — Topik, Kelompok & Pembimbing — fitur `Grouping`, `Titles`, `Workspace`

Alur: Koordinator membentuk kelompok → satu anggota mengajukan judul → dosen prodi mengambil atau menolak → Koordinator memvalidasi dan menetapkan Pembimbing 1/2 → Koordinator memublikasikan. Peran Pembimbing aktif setelah publikasi.

Status usulan judul: `pending_lecturer` → `selected` → `approved`; `pending_lecturer` → `rejected`; `selected` → `pending_lecturer` bila Koordinator menolak pilihan dosen.

## 7.1 Kelompok dan ruang kelompok — `Grouping`, `Workspace` (FR-M03-02, -10, -11)

| HTTP | Endpoint | Aktor | Fitur | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|---|
| GET | `/groups` | KOOR, BAAF | Grouping | `viewAny,Group` | M03-02 | Filter `period_id`, `stage_id`, `supervisor_id`; KOOR dibatasi prodinya. **v3.1 (W15):** `stage_id` belum berlaku (kelompok tidak menyimpan tahap berjalan sampai pengajuan per tahap Modul 2 ada) |
| GET | `/groups/next-name` | KOOR | Grouping | `create,Group` | M03-10 AC1 | Usulan nama berikutnya, mis. `TAIF-4` |
| GET | `/groups/available-students` | KOOR | Grouping | `create,Group` | M03-02 AC2 | Mahasiswa Layak tanpa kelompok (lewat `EligibilityStatusReader`; data seeder di S4) |
| POST | `/groups` | KOOR | Grouping | `create,Group` | M03-02 AC1–AC3, M03-10 AC2 | Body `name`, `member_ids[]`. 422 bila melebihi batas, belum Layak, atau nama salah; mahasiswa sudah berkelompok = 409 |
| GET | `/groups/{group}` | Anggota, PBB, KOOR, PGJ (terbatas) | Grouping | `view,group` | M03-11 AC4–AC5 | Anggota, judul (`current_title`), pembimbing, penguji, kode resmi |
| PUT | `/groups/{group}` | KOOR | Grouping | `update,group` | M03-02 | Sebelum pembimbing dipublikasikan |
| DELETE | `/groups/{group}` | KOOR | Grouping | `delete,group` | M03-02 | 409 bila sudah punya usulan atau bimbingan |
| GET | `/groups/{group}/workspace` | Anggota, PBB, KOOR, PGJ (terbatas) | Workspace | `view,group` | M03-11 AC1–AC2, AC5 | Ringkasan ruang kelompok + `features.*` terbuka dan alasan terkunci. Untuk PGJ hanya `title`, `documents`, `assessment_schedule`. BAAF bukan aktor = 403 (v3.1, W15) |

## 7.2 Topik dan usulan judul — `Titles` (FR-M03-01, -03, -08)

| HTTP | Endpoint | Aktor | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|
| GET | `/topics` | Semua prodi itu | `viewAny,Topic` | M03-01 (Should) | Hanya topik terverifikasi dan terbuka untuk MHS |
| POST | `/topics` | DSN | `create,Topic` | M03-01 | MHS = 403 |
| PUT | `/topics/{topic}` | DSN pembuat | `update,topic` | M03-01 | — |
| POST | `/topics/{topic}/verify` | KOOR | `verify,topic` | M03-01 AC1 | — |
| POST | `/topics/{topic}/close` | DSN pembuat, KOOR | `update,topic` | M03-01 AC2 | — |
| GET | `/groups/{group}/title-proposals` | Anggota, KOOR | `view,group` | M03-03 | Usulan aktif + riwayat |
| POST | `/groups/{group}/title-proposals` | Anggota | `createProposal,group` | M03-03 AC1–AC2 | Body `title`, `description`, `field`, `short_proposal_file?`. 409 bila sudah ada usulan aktif (partial unique index) |
| GET | `/title-proposals` | DSN | `viewAny,TitleProposal` | M03-03 | Status `pending_lecturer` di prodi dosen; hanya judul dan deskripsi (AC5) |
| GET | `/title-proposals/{titleProposal}` | Anggota, DSN prodi, KOOR | `view,titleProposal` | M03-03 AC5 | Field mengikuti peran |
| POST | `/title-proposals/{titleProposal}/claim` | DSN | `claim,titleProposal` | M03-03 AC3 | `SELECT ... FOR UPDATE`; 409 bila sudah diambil |
| POST | `/title-proposals/{titleProposal}/decline` | DSN | `claim,titleProposal` | M03-03 AC4 | Body `reason` wajib. **v3.1 (W15):** penolakan satu dosen langsung membuat usulan `rejected`; kelompok mengajukan usulan baru |
| POST | `/groups/{group}/title-change-requests` | Anggota | `view,group` | M03-08 (Should) | Body `new_title`, `reason` |
| POST | `/title-change-requests/{request}/approve` | PBB kelompok | `decide,request` | M03-08 AC1, AC3 | Judul lama ke riwayat; `GroupTitleWriter` memperbarui `ta_groups.current_title` |
| POST | `/title-change-requests/{request}/reject` | PBB kelompok | `decide,request` | M03-08 | Body `reason` wajib |

## 7.3 Pembimbing, Anak bimbingan, dan Anak penguji — `Titles`, `Grouping` (FR-M03-04, -06, -07, -09, -12, -13)

| HTTP | Endpoint | Aktor | Fitur | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|---|
| GET | `/supervisor-validations` | KOOR | Titles | `role:koordinator` | M03-04 | Antrean usulan `selected` di prodinya |
| POST | `/title-proposals/{titleProposal}/approve-supervisor` | KOOR | Titles → Grouping | `validate,titleProposal` | M03-04 AC1, AC3 | Dosen pengambil menjadi Pembimbing 1 (belum publik) lewat `SupervisorAssignmentService` dalam satu transaksi. Body `secondary_supervisor_id?`, `quota_override_reason?` |
| POST | `/title-proposals/{titleProposal}/reject-supervisor` | KOOR | Titles | `validate,titleProposal` | M03-04 AC2 | Body `note` wajib; kembali `pending_lecturer` |
| PUT | `/groups/{group}/supervisors` | KOOR | Grouping | `assignSupervisors,group` | M03-04 AC3, M03-06 | Body `primary_id`, `secondary_id?`, `quota_override_reason?`. 422 bila nonaktif/prodi lain; P1 = P2 = 409 (indeks unik) |
| POST | `/groups/{group}/supervisors/publish` | KOOR | Grouping | `publish,group` | M03-04 AC4 | Mengaktifkan peran pembimbing, notifikasi, membuka tahap (c) ruang kelompok |
| POST | `/supervisor-mappings/publish` | KOOR | Grouping | `role:koordinator` | M03-04 AC4 | Publikasi massal. Body `group_ids[]`; yang belum disetujui dilaporkan |
| GET | `/supervisor-mappings` | Semua prodi itu | Grouping | — | M03-04 | Pemetaan yang sudah dipublikasikan. Filter `period_id` |
| GET | `/lecturers/{lecturer}/supervision-load` | KOOR | Grouping | `role:koordinator` | M03-06 (Should) | Bimbingan aktif + kuota + `exceeds_quota` |
| GET | `/exports/supervisor-sk` | KOOR, BAAF | Grouping | `exportSk,Group` | M03-07 AC1–AC2 | .xlsx satu baris per mahasiswa (`?period_id=`). **v3.1 (W11):** KOOR memakai periode aktif prodinya (periode prodi lain = 403); BAAF wajib `period_id` (422); tidak ada kelompok siap = 409 `no_published_groups`; kelompok belum dipublikasikan/tanpa P1/tanpa anggota dilewati dan dicatat di header `X-Skipped-Groups` (belum masuk `Access-Control-Expose-Headers`) |
| POST | `/groups/{group}/change-requests` | Anggota, PBB | Grouping | `requestChange,group` | M03-09 (Should) | Body `type` (`supervisor`/`member`), `details`, `reason` |
| POST | `/change-requests/{changeRequest}/decide` | KOOR | Grouping | `decide,changeRequest` | M03-09 AC1, AC3 | Body `decision`, `note`. Riwayat tetap |
| GET | `/lecturer/supervised-groups` | DSN | Grouping | milik sendiri | M03-12 | Anak bimbingan: nama kelompok, anggota, judul, peran Pembimbing 1/2, status. Hanya yang dipublikasikan |
| GET | `/lecturer/examined-groups` | DSN | Grouping | milik sendiri | M03-13 (Should) | Anak penguji dari `group_lecturers` (`examiner_1`/`examiner_2`, `is_active`, ditulis Modul 2). Tanpa penugasan: `data: []` + pesan "Belum ada kelompok yang diuji" (AC5). **Baca saja** |

**Alur penguji (R13).** Koordinator TA menetapkan penguji di Modul 2 (bagian 11). Modul 1 hanya menyimpan (lewat kontrak) dan menampilkan. **v3.1 (W10):** `ExaminerAssignmentService::assign` ditolak 409 bila pembimbing kelompok belum dipublikasikan; `activeExaminingCount` menghitung lintas periode. Tidak ada route Modul 1 untuk menambah, mengubah, atau menghapus penguji; `POST`/`PUT`/`PATCH`/`DELETE` ke `/lecturer/examined-groups*` = 405 dan setiap upaya lewat route lain yang menyentuh penguji tanpa hak Koordinator = 403 (AC6). Menu Anak penguji di sidebar hanya tampil bila `GET /me` mengembalikan `menus` berisi `examined_groups` (minimal satu penugasan aktif).

Penerbitan SK Pembimbing memakai `POST /announcements` + lampiran PDF (bagian 4.4).

## Halaman web M03

| URL | Nama route | Aktor |
|---|---|---|
| `/kelompok` | `groups.index` | KOOR |
| `/kelompok/buat` | `groups.create` | KOOR |
| `/kelompok-saya` | `kelompok.index` | MHS (v3.1): dialihkan ke ruang kelompoknya, atau halaman "belum berkelompok" |
| `/kelompok/{group}` | `groups.workspace` | Anggota, PBB, KOOR, PGJ (terbatas) |
| `/kelompok/{group}/judul` | `groups.title` | Anggota, KOOR |
| `/usulan-judul` | `title-proposals.index` | DSN |
| `/penetapan-pembimbing` | `supervisors.validation` | KOOR |
| `/pemetaan-pembimbing` | `supervisors.mapping` | Semua prodi itu |
| `/anak-bimbingan` | `lecturer.supervised` | DSN |
| `/anak-penguji` | `lecturer.examined` | DSN (Should; menu tampil hanya bila ada penugasan aktif) |
| `/sk-pembimbing` | `dokumen-resmi.index` | KOOR, BAAF (v3.1): pratinjau data SK + tautan unduh dan Kelola Pengumuman |
| `/sk-pembimbing/unduh` | `supervisors.sk.download` | KOOR, BAAF (v3.1): .xlsx lewat sesi web (`?period_id=`) |
| `/topik` | `topics.index` | Semua (Should) |

# 8. M04 — Bimbingan, MoM & LA (Form Resmi) — fitur `Guidance`, `WeeklyReports`, `Monitoring`

Semua route M04 terbuka setelah pembimbing dipublikasikan; sebelumnya 403 "Pembimbing belum dipublikasikan". MoM dan LA: `pending` → `approved` (terkunci) / `returned` → `pending`; `approved` → `cancelled` oleh Koordinator dengan alasan. Hanya Pembimbing Utama yang dapat `approve`/`return`; Pembimbing Pendamping dan Koordinator hanya melihat.

## 8.1 Jadwal bimbingan — `Guidance` (FR-M04-01, -11)

| HTTP | Endpoint | Aktor | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|
| GET | `/groups/{group}/guidance-schedules` | Anggota, PBB, KOOR | `view,group` | M04-01 | Filter `status`, `from`, `to` |
| POST | `/groups/{group}/guidance-schedules` | Anggota | `proposeSchedule,group` | M04-01 AC1–AC2 | Body `lecturer_id`, `scheduled_at`, `mode`, `location_or_link`, `agenda`. Waktu lampau = 422 |
| POST | `/guidance-schedules/{guidanceSchedule}/confirm` | PBB kelompok | `respond,guidanceSchedule` | M04-01 AC1, AC3 | Notifikasi; sinkron Google Calendar bila terhubung |
| POST | `/guidance-schedules/{guidanceSchedule}/reject` | PBB kelompok | `respond,guidanceSchedule` | M04-01 | Body `reason` |
| POST | `/guidance-schedules/{guidanceSchedule}/reschedule` | PBB kelompok | `respond,guidanceSchedule` | M04-01 | Body `proposed_at` |
| POST | `/guidance-schedules/{guidanceSchedule}/accept-reschedule` | Anggota | `view,group` | M04-01 | Status menjadi terkonfirmasi |
| DELETE | `/guidance-schedules/{guidanceSchedule}` | Anggota pengaju | `cancel,guidanceSchedule` | M04-01 | Hanya sebelum dikonfirmasi |
| GET | `/integrations/google-calendar/connect` | MHS, PBB | web, OAuth | M04-11 (Should) | Token disimpan terenkripsi AES-256 (`google_calendar_tokens`) |
| GET | `/integrations/google-calendar/callback` | MHS, PBB | web, OAuth `state` | M04-11 | — |
| DELETE | `/integrations/google-calendar` | MHS, PBB | milik sendiri | M04-11 | Putuskan sambungan |

## 8.2 MoM per sesi — `Guidance` (FR-M04-02 s.d. -05)

| HTTP | Endpoint | Aktor | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|
| GET | `/groups/{group}/meeting-minutes` | Anggota, PBB, KOOR | `view,group` | M04-02 AC5 | Daftar + `#sekuens` + status |
| POST | `/groups/{group}/meeting-minutes` | Anggota | `submitMom,group`, `throttle:uploads` | M04-02 AC1–AC3 | Multipart `guidance_schedule_id`, `file`, `meeting_date`, `start_time`, `end_time` (> mulai), `place_mode`, `attendances[]`. 409 bila sesi belum dikonfirmasi atau sesi sudah punya MoM; tanggal masa depan atau > 7 hari lalu = 422. Respons memuat `sequence` |
| GET | `/meeting-minutes/{meetingMinute}` | Anggota, PBB, KOOR | `view,meetingMinute` | M04-02 AC5 | Detail + riwayat |
| POST | `/meeting-minutes/{meetingMinute}/file` | Anggota | `resubmit,meetingMinute` | M04-02 AC4, M04-03 AC5 | Unggah ulang bila `returned`; 409 bila `approved` |
| POST | `/meeting-minutes/{meetingMinute}/approve` | PBU | `approve,meetingMinute` | M04-03 AC1 | Mengunci; kehadiran dihitung bimbingan valid |
| POST | `/meeting-minutes/{meetingMinute}/return` | PBU | `approve,meetingMinute` | M04-03 AC2 | Body `note` wajib |
| POST | `/meeting-minutes/{meetingMinute}/cancel` | KOOR | `role:koordinator`, `cancel,meetingMinute` | M04-03 AC4 | Body `reason` wajib |
| GET | `/groups/{group}/action-items` | Anggota, PBB | `view,group` | M04-04 (Should) | Filter `status=open` |
| POST | `/meeting-minutes/{meetingMinute}/action-items` | Anggota | `update,meetingMinute` | M04-04 AC2 | Maks. 3 per MoM |
| PATCH | `/action-items/{actionItem}` | Anggota | `update,actionItem` | M04-04 AC1 | Body `status` (`open`/`done`) |
| GET | `/groups/{group}/guidance-progress` | Anggota, PBB, KOOR | `view,group` | M04-05 AC1–AC2 | Per mahasiswa: `valid_count`, `minimum` ("6 dari 8 bimbingan") |

## 8.3 Template form resmi — `Configuration` (FR-M04-10)

| HTTP | Endpoint | Aktor | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|
| GET | `/form-templates` | MHS, DSN, KOOR | prodi dan periode pengguna | M04-10 AC1, AC4 | Template aktif per jenis; `available: false` bila belum ada |
| POST | `/form-templates/{formTemplate}/download-url` | MHS, DSN, KOOR | `download,formTemplate` | M04-10 AC1 | Signed URL file DOCX asli |

Pengunggahan template: `CP/form-templates` (bagian 5).

## 8.4 LA mingguan dan feedback — `WeeklyReports`, `Monitoring` (FR-M04-06, -08, -12 s.d. -15)

| HTTP | Endpoint | Aktor | Fitur | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|---|
| GET | `/groups/{group}/weekly-reports` | Anggota, PBB, KOOR | WeeklyReports | `view,group` (PGJ = 403) | M04-14 AC1 | Filter `week`, `stage_id`; terbaru dulu; status, label Terlambat, feedback |
| GET | `/groups/{group}/weekly-reports/context` | Anggota | WeeklyReports | `view,group` | M04-12 | `?week=` → perioda tanggal, tenggat, MoM disetujui (lewat `MeetingMinuteReader`) |
| POST | `/groups/{group}/weekly-reports` | Anggota | WeeklyReports | `submitLa,group`, `throttle:uploads` | M04-12 AC1–AC4 | Multipart `week`, `file`. Lewat tenggat = diterima + `is_late`. 409 bila LA minggu itu sudah ada (kecuali `returned`/`cancelled`) |
| GET | `/weekly-reports/{weeklyReport}` | Anggota, PBB, KOOR | WeeklyReports | `view,weeklyReport` | M04-14 | Detail + keputusan + feedback |
| POST | `/weekly-reports/{weeklyReport}/file` | Anggota | WeeklyReports | `resubmit,weeklyReport` | M04-06 AC2, M04-14 AC2 | Unggah ulang bila `returned`/`cancelled`; 409 bila `approved` |
| POST | `/weekly-reports/{weeklyReport}/approve` | PBU | WeeklyReports | `approve,weeklyReport` | M04-06 AC1 | Mengunci LA |
| POST | `/weekly-reports/{weeklyReport}/return` | PBU | WeeklyReports | `approve,weeklyReport` | M04-06 AC2 | Body `note` wajib |
| POST | `/weekly-reports/{weeklyReport}/cancel` | KOOR | WeeklyReports | `role:koordinator`, `cancel,weeklyReport` | M04-06 AC4 | Body `reason` wajib |
| GET | `/weekly-reports/{weeklyReport}/feedback` | Anggota, PBB, KOOR | WeeklyReports | `view,weeklyReport` | M04-13 | Feedback didekripsi untuk yang berhak |
| POST | `/weekly-reports/{weeklyReport}/feedback` | KOOR | WeeklyReports | `role:koordinator`, `giveFeedback,weeklyReport` | M04-13 AC1–AC4 | Body `type` (`evaluation`/`direction`/`progress_note`), `body` (disanitasi, AES-256). Anggota/PBB = 403 |
| GET | `/monitoring/inactive-groups` | KOOR | Monitoring | `role:koordinator` | M04-08 AC1–AC3 | `?weeks=2&stage_id=&supervisor_id=` |
| GET | `/monitoring/weekly-reports/missing` | KOOR | Monitoring | `role:koordinator` | M04-15 AC2 (Should) | `?week=` |

Pengingat LA otomatis (FR-M04-15 AC1): scheduler `php artisan la:send-reminders` setiap jam.

## 8.5 Formulir bimbingan per fase — `Guidance` (FR-M04-07)

| HTTP | Endpoint | Aktor | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|
| GET | `/groups/{group}/guidance-forms` | Anggota, PBB, KOOR, BAAF | `view,group` | M04-07 AC2 | Memuat MoM tervalidasi sebagai rujukan |
| POST | `/groups/{group}/guidance-forms` | MHS | `submitGuidanceForm,group` | M04-07 AC1 | Multipart `phase`, `file`; per mahasiswa. Satu formulir per fase (`UNIQUE NULLS NOT DISTINCT`) → 409 |
| POST | `/guidance-forms/{guidanceForm}/approve` | KOOR | `validate,guidanceForm` | M04-07 AC1, AC4 | PBB = 403 |
| POST | `/guidance-forms/{guidanceForm}/request-revision` | KOOR | `validate,guidanceForm` | M04-07 AC3 | Body `note` wajib |

## Halaman web M04

| URL | Nama route | Aktor |
|---|---|---|
| `/kelompok/{group}/jadwal` | `groups.sessions` | Anggota, PBB |
| `/kelompok/{group}/mom` | `groups.moms` | Anggota, PBB, KOOR |
| `/kelompok/{group}/la` | `groups.weekly-reports` | Anggota, PBB, KOOR |
| `/kelompok/{group}/la/{weeklyReport}` | `groups.weekly-reports.show` | Anggota, PBB, KOOR |
| `/kelompok/{group}/template` | `groups.templates` | Anggota, PBB |
| `/kelompok/{group}/formulir-bimbingan` | `groups.guidance-forms` | Anggota, PBB, KOOR |
| `/pemantauan` | `monitoring.index` | KOOR |

# 9. M05 — Dokumen Kerja & Pemeriksaan — fitur `Documents`, `Readiness`

Item `per_group` cukup diunggah satu anggota, item `per_student` tiap anggota. Status: `not_uploaded` → `pending_review` → `approved` / `revision_needed` → `pending_review`. Validasi Turnitin & GenAI oleh Koordinator TA.

| HTTP | Endpoint | Aktor | Fitur | Otorisasi | FR | Keterangan |
|---|---|---|---|---|---|---|
| GET | `/groups/{group}/stages/{stage}/documents` | Anggota, PBB, KOOR, BAAF, PGJ (lihat) | Documents | `view,group` | M05-01 AC1–AC2 | Checklist + status per item + `window` |
| POST | `/groups/{group}/stages/{stage}/documents` | Anggota | Documents | `uploadDocument,group`, `throttle:uploads` | M05-01, M05-05 | Multipart `required_document_id`, `file`. 409 bila jendela tutup; tipe/ukuran/MIME salah = 422. Unggah ulang menggantikan file aktif (satu pengumpulan per item, `UNIQUE NULLS NOT DISTINCT`) |
| GET | `/document-submissions/{documentSubmission}` | Sesuai Tabel 3.1 SRS | Documents | `view,documentSubmission` | M05-01 | Metadata + review + `file_id` |
| GET | `/document-submissions/{documentSubmission}/reviews` | Anggota, PBB, KOOR | Documents | `view,documentSubmission` | M05-03 | Riwayat komentar dan keputusan |
| POST | `/document-submissions/{documentSubmission}/reviews` | PBB kelompok | Documents | `review,documentSubmission` | M05-03 AC1–AC4 | Body `decision` (`approved`/`revision_needed`), `comment` (wajib untuk `revision_needed`) |
| GET | `/groups/{group}/similarity-checks` | Anggota, PBB (lihat), KOOR | Documents | `view,group` | M05-04 | Hasil + `exceeds_limit` + status validasi |
| POST | `/groups/{group}/similarity-checks` | Anggota | Documents | `submitSimilarity,group` | M05-04 AC2–AC3 | Multipart `document_submission_id`, `turnitin_percent`, `turnitin_proof`, `genai_percent`, `genai_proof` (0–100). Di atas batas = tersimpan + peringatan. Satu hasil per dokumen → 409, **kecuali** hasil yang ditolak (`failed`): boleh dikirim ulang, baris yang sama diperbarui dan riwayat masuk `validation_history` (v3.1 W9, Q-26) |
| POST | `/similarity-checks/{similarityCheck}/validate` | KOOR | Documents | `role:koordinator`, `validate,similarityCheck` | M05-04 AC1, AC4 | Body `result` (`pass`/`fail`; disimpan sebagai status `passed`/`failed`), `note` (wajib untuk `fail`, juga CHECK DB). PBB = 403 (juga CHECK `validator_account_type`) |
| GET | `/groups/{group}/readiness` | Anggota, PBB, KOOR | Readiness | `view,group` | M05-08 | Tampilan `ReadinessService`: `siap_maju` + alasan per syarat dan per anggota |

Validasi file (FR-M05-05): rule `ValidUploadedFile` di `App\Shared` (MIME asli, ekstensi, ukuran dari konfigurasi, default 10 MB); nama internal `NIM_Tahap_Jenis_vN` oleh `FileStorageService`. Pratinjau (FR-M05-06): `POST /files/{file}/preview-url` → halaman web `/file/{file}/pratinjau` (v3.1, W4). Dokumen yang sudah disetujui terkunci; belum ada aksi "batalkan persetujuan" (Q-26). Checklist membuat baris `not_uploaded` saat pertama dibaca agar `id` pengumpulan stabil.

## Halaman web M05

| URL | Nama route | Aktor |
|---|---|---|
| `/kelompok/{group}/dokumen` | `groups.documents` | Anggota, PBB, KOOR, PGJ (lihat) |
| `/kelompok/{group}/dokumen/{documentSubmission}` | `groups.documents.show` | Sesuai Tabel 3.1 SRS |
| `/kelompok/{group}/similarity` | `groups.similarity` | Anggota, PBB (lihat), KOOR |
| `/kelompok/{group}/kesiapan` | `groups.readiness` | Anggota, PBB, KOOR |

# BAGIAN B — MODUL 2 (Kelompok 5)

Bagian 10–16 adalah usulan route Modul 2. Konvensi sama dengan bagian 3; route berada di `app/Modules/Modul2/Features/<Fitur>/routes/` dan memakai `auth:sanctum` + `abilities:modul2:*` + `throttle:api`. Modul 2 mengakses data Modul 1 **hanya** lewat kontrak publik `App\Contracts\Modul1` (bagian 17). Kolom "Fitur" merujuk ID Pembagian Modul.

# 10. M06 — Pengajuan & Approval Seminar/Sidang

Satu resource `assessment-submissions` untuk empat kegiatan asesmen (dibedakan `stage_id`). Usulan status: `draft` → `pending_supervisor` → `pending_baaf` → `pending_coordinator` (bila `approval_chain`) → `approved`; setiap langkah dapat → `rejected` dengan catatan, lalu `resubmitted`. Rantai dari `stage_approval_steps` pada snapshot (R11).

| HTTP | Endpoint | Aktor | Otorisasi | Fitur | Keterangan |
|---|---|---|---|---|---|
| GET | `/groups/{group}/assessment-submissions` | Anggota, PBB, KOOR, BAAF | `GroupAccessGate` | F06.7 | Riwayat per tahap |
| GET | `/groups/{group}/assessment-eligibility` | Anggota, PBB, KOOR | `GroupAccessGate` | F06.2 | `?stage_id=`. `ReadinessService` + `TimelineWindowService`. `eligible` + `reasons[]` |
| POST | `/groups/{group}/assessment-submissions` | Anggota | `submitAssessment,group` | F06.1, F06.2 | Body `stage_id`, `notes?`. Gate ulang di server; gagal/jendela tutup/sudah aktif = 409 |
| GET | `/assessment-submissions/{assessmentSubmission}` | Anggota, PBB, KOOR, BAAF | `view,assessmentSubmission` | F06.7 | Detail + langkah approval |
| GET | `/assessment-submissions` | PBB, BAAF, KOOR | `viewAny,AssessmentSubmission` | F06.7 | Filter `awaiting=me`, `status`, `stage_id`, `period_id` |
| GET | `/assessment-submissions/{assessmentSubmission}/readiness-data` | PBB kelompok | `fillReadiness,assessmentSubmission` | F06.3 | Data Surat Siap Maju dari `ReadinessService` |
| POST | `/assessment-submissions/{assessmentSubmission}/readiness-statement` | PBU | `fillReadiness,assessmentSubmission` | F06.3 | Body `checklist`, `execution_mode`, `decision` (`ready`/`not_ready`), `note` (wajib bila `not_ready`), `file?`, `internship_letter_file_id?` (wajib bila `online`) |
| POST | `/assessment-submissions/{assessmentSubmission}/readiness-statement/endorse` | Pembimbing 2 | `endorseReadiness,assessmentSubmission` | F06.3 | Bila kelompok punya Pembimbing 2 (perlu konfirmasi) |
| POST | `/assessment-submissions/{assessmentSubmission}/verify-documents` | BAAF | `verifyDocuments,assessmentSubmission` | F06.4 | Body `result`, `items[]`, `note` (wajib bila `incomplete`) |
| POST | `/assessment-submissions/{assessmentSubmission}/approve` | KOOR | `approve,assessmentSubmission` | F06.5 | Hanya bila langkah berjalan = `coordinator` |
| POST | `/assessment-submissions/{assessmentSubmission}/reject` | Pemegang langkah berjalan | `decideCurrentStep,assessmentSubmission` | F06.6 | Body `note` wajib |
| POST | `/assessment-submissions/{assessmentSubmission}/resubmit` | Anggota | `resubmit,assessmentSubmission` | F06.6 | Gate ulang; kembali ke langkah pertama |
| DELETE | `/assessment-submissions/{assessmentSubmission}` | Anggota | `cancel,assessmentSubmission` | F06.7 | Selama `draft`/`pending_supervisor` |

### Halaman web M06

| URL | Nama route | Aktor |
|---|---|---|
| `/kelompok/{group}/pengajuan-sidang` | `m2.submissions.group` | Anggota, PBB, KOOR |
| `/pengajuan-sidang` | `m2.submissions.queue` | PBB, BAAF, KOOR |
| `/pengajuan-sidang/{assessmentSubmission}` | `m2.submissions.show` | Anggota, PBB, BAAF, KOOR |
| `/pengajuan-sidang/{assessmentSubmission}/siap-maju` | `m2.submissions.readiness` | PBB |

# 11. M07 — Penjadwalan & Penetapan Penguji

**Alur penguji (urutan pelaku).** (1) Koordinator TA sudah memublikasikan pemetaan pembimbing (Modul 1). (2) Koordinator TA membuka penetapan penguji kelompok di Modul 2. (3) Modul 2 meminta calon penguji lewat `ExaminerCandidateProvider`. (4) Modul 1 mengembalikan dosen aktif prodi tanpa Pembimbing 1/2 kelompok itu + jumlah kelompok yang sedang diuji. (5) Koordinator TA memilih Penguji 1 dan 2. (6) Modul 2 menyimpan lewat `ExaminerAssignmentService` (`group_lecturers`, `assigned_by` = akun Koordinator; BR-33 = 409). (7) Dosen melihat kelompoknya di menu Anak penguji (Modul 1, baca saja).

| HTTP | Endpoint | Aktor | Otorisasi | Fitur | Keterangan |
|---|---|---|---|---|---|
| GET | `/groups/{group}/examiner-candidates` | KOOR prodi | `role:koordinator`, `assignExaminers,group` | F07.1 | Dari `ExaminerCandidateProvider` (UC-M03-21). 409 bila pembimbing belum dipublikasikan |
| PUT | `/groups/{group}/examiners` | KOOR prodi | `role:koordinator`, `assignExaminers,group` | F07.1 | Body `examiner_1_id`, `examiner_2_id`. Lewat `ExaminerAssignmentService`; pembimbing atau dosen sama untuk dua peran = 409. Penugasan lama dinonaktifkan (`is_active = false`), bukan dihapus. Notifikasi ke dosen |
| GET | `/groups/{group}/examiners` | KOOR, BAAF, PBB, PGJ | `GroupAccessGate` | F07.1 | Penguji aktif + riwayat penetapan |
| GET | `/assessment-schedules` | Semua (sesuai peran) | `viewAny,AssessmentSchedule` | F07.2, F07.4 | Filter `from`, `to`, `room_id`, `lecturer_id`, `stage_id`, `status` |
| POST | `/assessment-schedules` | BAAF | `create,AssessmentSchedule` | F07.2, F07.3 | Body `assessment_submission_id`, `date`, `start_time`, `end_time`, `mode`, `room_id?`, `meeting_url?`, `chair_id`. Bentrok = 409 + daftar. 409 bila penguji belum ditetapkan |
| POST | `/assessment-schedules/check-conflicts` | BAAF | `create,AssessmentSchedule` | F07.3 | Uji tanpa menyimpan |
| GET | `/assessment-schedules/{assessmentSchedule}` | Peserta, KOOR, BAAF | `view,assessmentSchedule` | F07.4 | Detail + peserta |
| PUT | `/assessment-schedules/{assessmentSchedule}` | BAAF | `update,assessmentSchedule` | F07.2 | Sebelum dipublikasikan |
| POST | `/assessment-schedules/{assessmentSchedule}/publish` | BAAF | `publish,assessmentSchedule` | F07.4 | Undangan in-app lewat `NotificationService` |
| POST | `/assessment-schedules/{assessmentSchedule}/reschedule` | BAAF | `update,assessmentSchedule` | F07.7 (Should) | Body jadwal baru + `reason` |
| GET | `/assessment-schedules/{assessmentSchedule}/history` | BAAF, KOOR | `view,assessmentSchedule` | F07.7 (Should) | — |
| GET | `/exports/examiner-sk` | KOOR, BAAF | `exportSk,AssessmentSchedule` | F07.5 | .xlsx; PDF SK lewat `AnnouncementService` (pengumuman berlampiran) |
| GET, PUT | `/me/availabilities` | PBB, PGJ | milik sendiri | F07.6 (Should) | Slot ketersediaan |
| GET | `/assessment-schedules/suggestions` | BAAF | `create,AssessmentSchedule` | F07.6 (Should) | Usulan slot tanpa bentrok |
| GET | `/reports/examiner-load` | KOOR | `role:koordinator` | F07.8 (Should) | Jumlah kelompok diuji per dosen |

### Halaman web M07

| URL | Nama route | Aktor |
|---|---|---|
| `/penetapan-penguji` | `m2.examiners.index` | KOOR |
| `/kelompok/{group}/penguji` | `m2.examiners.assign` | KOOR |
| `/jadwal-sidang` | `m2.schedules.index` | Semua (sesuai peran) |
| `/jadwal-sidang/buat` | `m2.schedules.create` | BAAF |
| `/jadwal-sidang/{assessmentSchedule}` | `m2.schedules.show` | Peserta, KOOR, BAAF |
| `/ketersediaan` | `m2.availability` | PBB, PGJ (Should) |

# 12. M08 — Pelaksanaan Sidang, Penilaian & Keamanan Dokumen

Data pelaksanaan bersarang di jadwal sidang. Komponen, porsi penilai, dan skala dari snapshot (R11). Lembar nilai yang dikirim dikunci + hash SHA-256 (F08.8).

| HTTP | Endpoint | Aktor | Otorisasi | Fitur | Keterangan |
|---|---|---|---|---|---|
| GET | `/assessment-schedules/{assessmentSchedule}/documents` | PGJ, PBB, KS | `viewDocuments,assessmentSchedule` | F08.1 | Berkas dari Modul 1 lewat `FileAccessService` + signed URL; setelah jadwal dipublikasikan |
| GET | `/assessment-schedules/{assessmentSchedule}/attendance` | BAAF, PGJ, KS | `view,assessmentSchedule` | F08.2 | — |
| PUT | `/assessment-schedules/{assessmentSchedule}/attendance` | BAAF, KS | `recordAttendance,assessmentSchedule` | F08.2 | Body `attendees[]`; hanya pada hari pelaksanaan |
| GET | `/assessment-schedules/{assessmentSchedule}/feedback-sheets` | PGJ, PBB, KOOR | `view,assessmentSchedule` | F08.3 | — |
| PUT | `/assessment-schedules/{assessmentSchedule}/feedback-sheets/{student}` | PGJ | `writeFeedback,assessmentSchedule` | F08.3 | Body `points[]` (`description`, `is_mandatory_revision`) |
| GET | `/assessment-schedules/{assessmentSchedule}/score-sheets` | PGJ, PBB, KS, KOOR | `view,assessmentSchedule` | F08.4 | Penilai hanya melihat lembarnya; KS/KOOR semua |
| PUT | `/assessment-schedules/{assessmentSchedule}/score-sheets/{student}` | PGJ, PBB (sesuai `assessor_role`) | `score,assessmentSchedule` | F08.4 | Body `items[]` (`assessment_component_id`, `score` 0–100). Draf |
| POST | `/score-sheets/{scoreSheet}/submit` | Penilai pemilik | `submit,scoreSheet` | F08.4, F08.8 | Kunci + `hash_sha256`; nilai kosong = 422 |
| POST | `/score-sheets/{scoreSheet}/unlock` | KOOR | `unlock,scoreSheet` | F08.8 | Body `reason` wajib |
| GET | `/score-sheets/{scoreSheet}/integrity` | KS, KOOR | `view,scoreSheet` | F08.8 | `valid: true/false` |
| GET | `/assessment-schedules/{assessmentSchedule}/results` | PGJ, PBB, KS, KOOR | `view,assessmentSchedule` | F08.5 | Nilai otomatis per mahasiswa |
| PUT | `/assessment-schedules/{assessmentSchedule}/decision` | KS | `decide,assessmentSchedule` | F08.6 | Draf: `result_classification_id`, `notes` |
| POST | `/assessment-schedules/{assessmentSchedule}/decision/finalize` | KS | `decide,assessmentSchedule` | F08.6 | Kunci; membentuk daftar revisi; status untuk `AssessmentStatusProvider`. 409 bila lembar belum dikirim |
| POST | `/assessment-schedules/{assessmentSchedule}/minutes-file` | KS, BAAF | `decide,assessmentSchedule` | F08.6 | PDF berita acara bertanda tangan |
| PUT | `/groups/{group}/supervision-scores/{student}` | PBB kelompok | `scoreSupervision,group` | F08.7 | Rubrik dari snapshot |
| POST | `/signatures` | PBB, PGJ, KS, KOOR | `sign,<objek>` | F00.9 | Body `signable_type` (`score_sheet`/`assessment_decision`/`final_grade`), `signable_id`. Mengembalikan `verification_code` + data QR |
| GET | `/signatures/{signature}` | Penanda tangan, KOOR | `view,signature` | F00.9 | — |
| GET | `/verify/{verificationCode}` | *guest* (publik) | `throttle:verify` (`api.guest.php` Modul 2) | F00.9 | Valid/tidak, penanda tangan, waktu, jenis; tanpa data nilai |
| PUT | `/assessment-schedules/{assessmentSchedule}/online-session` | BAAF | `update,assessmentSchedule` | F08.9 (Should) | `meeting_url`, `recording_url` |

### Halaman web M08

| URL | Nama route | Aktor |
|---|---|---|
| `/jadwal-sidang/{assessmentSchedule}/berkas` | `m2.sessions.documents` | PGJ, PBB, KS |
| `/jadwal-sidang/{assessmentSchedule}/hadir` | `m2.sessions.attendance` | BAAF, KS |
| `/jadwal-sidang/{assessmentSchedule}/masukan` | `m2.sessions.feedback` | PGJ |
| `/jadwal-sidang/{assessmentSchedule}/nilai` | `m2.sessions.scores` | PGJ, PBB, KS |
| `/jadwal-sidang/{assessmentSchedule}/keputusan` | `m2.sessions.decision` | KS |
| `/kelompok/{group}/nilai-bimbingan` | `m2.supervision-scores` | PBB |
| `/verifikasi/{verificationCode}` | `m2.verify` | Publik |

# 13. M09 — Revisi Pasca Sidang

Daftar revisi dibentuk saat keputusan difinalisasi (F09.1). Satu `revision` per mahasiswa per jadwal; penguji dan pembimbing menyetujui. Tenggat dari `TimelineWindowService`.

| HTTP | Endpoint | Aktor | Otorisasi | Fitur | Keterangan |
|---|---|---|---|---|---|
| GET | `/groups/{group}/revisions` | Anggota, PBB, PGJ, KOOR | `GroupAccessGate` | F09.1 | Poin revisi + status per penyetuju + tenggat |
| GET | `/revisions/{revision}` | Mahasiswa pemilik, PBB, PGJ, KOOR | `view,revision` | F09.1 | — |
| POST | `/revisions/{revision}/submissions` | Mahasiswa pemilik | `submit,revision`, `throttle:uploads` | F09.2 | Multipart `file` + `responses[]`; poin kosong = 422 |
| POST | `/revisions/{revision}/approve` | PGJ, PBB terkait | `approve,revision` | F09.3 | Selesai bila semua setuju |
| POST | `/revisions/{revision}/request-changes` | PGJ, PBB terkait | `approve,revision` | F09.3 | Body `note` wajib |
| GET | `/monitoring/revisions/overdue` | KOOR | `role:koordinator` | F09.4 | Eskalasi |
| POST | `/revisions/{revision}/extension-requests` | Mahasiswa pemilik | `submit,revision` | F09.5 (Should) | `requested_deadline`, `reason` |
| POST | `/extension-requests/{extensionRequest}/decide` | KOOR | `decide,extensionRequest` | F09.5 (Should) | `decision`, `note` |

### Halaman web M09

| URL | Nama route | Aktor |
|---|---|---|
| `/kelompok/{group}/revisi` | `m2.revisions.group` | Anggota, PBB, PGJ, KOOR |
| `/revisi/{revision}` | `m2.revisions.show` | Mahasiswa, PBB, PGJ, KOOR |
| `/pemantauan/revisi` | `m2.revisions.overdue` | KOOR |

# 14. M10 — Nilai Akhir

| HTTP | Endpoint | Aktor | Otorisasi | Fitur | Keterangan |
|---|---|---|---|---|---|
| GET | `/groups/{group}/administration-scores` | KOOR | `scoreAdministration,group` | F10.1 | Rubrik dari snapshot |
| PUT | `/groups/{group}/administration-scores/{student}` | KOOR | `scoreAdministration,group` | F10.1 | `items[]` |
| GET | `/final-grades` | KOOR, BAAF | `viewAny,FinalGrade` | F10.2, F10.3 | Filter `period_id`, `stage_phase`, `group_id`; angka, huruf, kelengkapan |
| GET | `/final-grades/{finalGrade}` | KOOR, MHS pemilik (setelah publik) | `view,finalGrade` | F10.2 | Rincian |
| POST | `/final-grades/finalize` | KOOR | `role:koordinator` | F10.4 | Komponen belum lengkap = 409 + daftar |
| POST | `/final-grades/publish` | KOOR | `role:koordinator` | F10.4 | Hanya `finalized` |
| GET | `/me/final-grades` | MHS | milik sendiri | F10.4 | — |
| GET | `/exports/final-grades` | KOOR, BAAF | `export,FinalGrade` | F10.5 | .xlsx untuk BAA |
| POST | `/final-grades/{finalGrade}/appeals` | MHS pemilik | `appeal,finalGrade` | F10.6 (Should) | `reason` wajib |
| POST | `/grade-appeals/{gradeAppeal}/decide` | KOOR | `decide,gradeAppeal` | F10.6 (Should) | `decision`, `note` |

### Halaman web M10

| URL | Nama route | Aktor |
|---|---|---|
| `/nilai-akhir` | `m2.final-grades.index` | KOOR, BAAF |
| `/kelompok/{group}/nilai-administrasi` | `m2.administration-scores` | KOOR |
| `/nilai-saya` | `m2.final-grades.mine` | MHS |

# 15. M11 — Artefak Akhir & Kelulusan

Checklist artefak akhir dari `ConfigurationReader::requiredDocumentsForStage`. Surat kelulusan tidak dibuat sistem; BAAF mengunggah PDF bertanda tangan luar sistem.

| HTTP | Endpoint | Aktor | Otorisasi | Fitur | Keterangan |
|---|---|---|---|---|---|
| GET | `/groups/{group}/final-artifacts` | Anggota, PBB, BAAF, KOOR | `GroupAccessGate` | F11.1 | Checklist + status |
| POST | `/groups/{group}/final-artifacts` | Anggota | `uploadArtifact,group`, `throttle:uploads` | F11.1 | `required_document_id`, `file`; lewat `FileStorageService` |
| POST | `/final-artifacts/{finalArtifact}/approve` | PBB kelompok | `approve,finalArtifact` | F11.2 | — |
| POST | `/final-artifacts/{finalArtifact}/request-revision` | PBB kelompok | `approve,finalArtifact` | F11.2 | `note` wajib |
| POST | `/final-artifacts/{finalArtifact}/accept` | BAAF | `verify,finalArtifact` | F11.3 | Setelah disetujui pembimbing |
| POST | `/final-artifacts/{finalArtifact}/reject` | BAAF | `verify,finalArtifact` | F11.3 | `note` wajib |
| GET | `/graduation` | BAAF, KOOR | `viewAny,GraduationStatus` | F11.4, F11.5 | Status per mahasiswa |
| POST | `/students/{student}/graduation-letters` | BAAF | `issueLetter,student` | F11.4, F11.5 | `type` (`completion`/`graduation`), `file` PDF ≤ 10 MB. Syarat belum terpenuhi = 409 |
| GET | `/me/graduation-letters` | MHS | milik sendiri | F11.4, F11.5 | Unduh lewat signed URL |
| POST | `/students/{student}/yudisium-ready` | BAAF | `issueLetter,student` | F11.5 | — |
| POST | `/archives/handover` | BAAF | `role:baaf` | F11.6 (Should) | `period_id` |
| GET | `/repository` | Semua | — | F11.7 (Should) | `?search=` |

### Halaman web M11

| URL | Nama route | Aktor |
|---|---|---|
| `/kelompok/{group}/artefak-akhir` | `m2.artifacts.group` | Anggota, PBB, BAAF, KOOR |
| `/kelulusan` | `m2.graduation.index` | BAAF, KOOR |
| `/kelulusan-saya` | `m2.graduation.mine` | MHS |
| `/repositori` | `m2.repository` | Semua (Should) |

# 16. M12 — Dashboard, Monitoring & Laporan

Beranda milik Modul 1 (`GET /dashboard`). Modul 2 menyediakan data progres per peran.

| HTTP | Endpoint | Aktor | Otorisasi | Fitur | Keterangan |
|---|---|---|---|---|---|
| GET | `/progress/student` | MHS | milik sendiri | F12.1 | Timeline pribadi, langkah berikutnya, status tahap |
| GET | `/progress/lecturer` | DSN | milik sendiri | F12.2 | Kelompok bimbingan dan ujian, approval menunggu |
| GET | `/progress/coordinator` | KOOR | `role:koordinator` | F12.3 | Per kelompok dan tahap |
| GET | `/exports/ta-recap` | KOOR, BAAF | `exportRecap` | F12.4 | `?period_id=&type=`; besar = 202 |
| GET | `/monitoring/early-warnings` | KOOR | `role:koordinator` | F12.5 (Should) | Dihitung scheduler |
| GET | `/reports/statistics` | KOOR | `role:koordinator` | F12.6 (Should) | Lintas periode |
| GET | `/calendar` | Semua | sesuai peran | F12.7 (Should) | Bimbingan (M1), sidang, tenggat |

### Halaman web M12

| URL | Nama route | Aktor |
|---|---|---|
| `/progres` | `m2.progress` | Semua |
| `/laporan` | `m2.reports` | KOOR, BAAF |
| `/kalender` | `m2.calendar` | Semua (Should) |

# BAGIAN C — INTEGRASI, KEAMANAN, DAN KETERLACAKAN

# 17. Integrasi Modul 1 ↔ Modul 2

Modul 2 tidak memanggil API Modul 1 lewat HTTP. Route Modul 2 memanggil kontrak publik `App\Contracts\Modul1` (interface + DTO `readonly`, tanpa Eloquent), sehingga satu permintaan tidak melewati dua lapis autentikasi. REST API dipakai klien luar (SPA, Postman, demo). Modul 2 tidak membaca atau menulis tabel Modul 1 secara langsung dan tidak memakai `App\Modules\Modul1` (dipaksa tes Arch). Perubahan kontrak publik perlu label `ack:k5`.

## 17.1 Kontrak publik (dipakai Modul 2)

| Kontrak | Disediakan fitur | Dipakai route Modul 2 | Fungsi |
|---|---|---|---|
| `ReadinessService` | Readiness | `assessment-eligibility`, `POST assessment-submissions`, `readiness-data` | `siap_maju` + 6 syarat per anggota (FR-M05-08) |
| `TimelineWindowService` | Timeline | Pengajuan sidang, tenggat revisi | Jendela Normal/Tambahan (BR-38) |
| `ConfigurationReader` (`snapshotForGroup`, `requiredDocumentsForStage`) | Configuration | M06 rantai approval, M08 rubrik/bobot, M10 skala, M11 artefak | Konfigurasi beku (BR-36) |
| `GroupAccessGate` | Grouping | Semua route `/groups/{group}/...` dan Policy Modul 2 | Anggota, pembimbing (`isPrimarySupervisor`), penguji, Koordinator prodi |
| `ExaminerCandidateProvider` | Grouping | `GET /groups/{group}/examiner-candidates` | Calon penguji tanpa pembimbing (UC-M03-21) |
| `ExaminerAssignmentService` | Grouping | `PUT /groups/{group}/examiners` | Menulis `group_lecturers` peran penguji; BR-33. v3.1: 409 bila pembimbing belum dipublikasikan |
| `FileStorageService`, `FileAccessService` | Files | Semua unggah/unduh Modul 2 | Validasi, penamaan, signed URL 5 menit. Modul 2 mendaftarkan `FileAccessResolver`-nya sendiri |
| `NotificationService` | Notifications | Undangan sidang, keputusan, tenggat | Notifikasi in-app |
| `AnnouncementService` | Announcements | SK Penguji, berita acara | Pengumuman berlampiran PDF |
| `PeriodReader` *(usulan)* | MasterData | Filter periode M06–M12 | Periode aktif dan prodi |

Arah sebaliknya: `App\Contracts\Modul2\AssessmentStatusProvider` (disediakan Kelompok 5) dibaca `Dashboard` dan `Workspace` Modul 1.

## 17.2 Kontrak internal Modul 1 (tidak boleh dipakai Modul 2)

| Kontrak (`App\Modules\Modul1\Contracts`) | Disediakan | Dipakai oleh |
|---|---|---|
| `FileAccessResolver` | Files (antarmuka) | Diimplementasi tiap fitur pemilik `file_id` |
| `GradingConfigReader` | Grading | Configuration (snapshot) |
| `EligibilityStatusReader` | Registration | Grouping |
| `GroupReader` | Grouping | Titles, Guidance, WeeklyReports, Documents, Readiness, Monitoring, Workspace, Dashboard |
| `SupervisorAssignmentService`, `GroupTitleWriter` | Grouping | Titles |
| `TitleProposalReader` | Titles | Workspace |
| `GuidanceProgressReader` | Guidance | Readiness, Monitoring, Workspace |
| `MeetingMinuteReader` | Guidance | WeeklyReports, Workspace |
| `WeeklyReportReader` | WeeklyReports | Monitoring, Workspace |
| `DocumentStatusReader`, `SimilarityResultReader` | Documents | Readiness, Workspace |
| `FormTemplateReader` | Configuration | Workspace |
| `TimelineReader` | Timeline | Dashboard |

Daftar kontrak publik dibekukan sebelum Sprint 5. `ExaminerCandidateProvider` dan `ExaminerAssignmentService` wajib siap Sprint 5 walau menu Anak penguji masih Should.

# 18. Keamanan, otorisasi, dan contoh implementasi

## 18.1 Urutan pemeriksaan permintaan

1. `ForceHttps` mengalihkan ke HTTPS dan mengirim HSTS (FR-M00-11 AC2).
2. `auth` / `auth:sanctum` memastikan pengguna login dan akun aktif; web dialihkan ke `/login`, API 401.
3. `abilities:modul1:*` / `abilities:modul2:*` memastikan personal access token boleh memakai modul itu (403 bila tidak); sesi SPA lolos.
4. `throttle:*` membatasi laju; lewat batas = 429.
5. `role:*` menyaring peran global akun (BAAF, Koordinator, Dosen, Mahasiswa).
6. Route model binding + `scopeBindings()` memastikan resource anak milik `{group}` di URL.
7. `can:` / `$this->authorize()` menjalankan Policy (anggota, Pembimbing Utama, prodi) lewat `GroupAccessGate`.
8. Form Request memvalidasi input, termasuk catatan wajib dan aturan file; gagal = 422.
9. Service menjalankan aturan status dalam transaksi yang dipegang pemanggil (NFR-19); bentrok = 409. Constraint PostgreSQL menjadi lapis terakhir (SQLSTATE `23505` → 409, `23514` → 422).
10. JSON Resource / Livewire mengembalikan hanya field yang boleh dilihat peran itu.

## 18.2 Rate limiter

| Nama | Batas | Kunci | Dipakai di |
|---|---|---|---|
| `login` | 5 per menit, blokir 60 detik | `lower(username)` + IP | `/login`, `/auth/login`, `/auth/tokens`, `/me/password` |
| `api` | 60 per menit | ID pengguna (IP bila tamu) | Semua `/api/v1` |
| `web` | 60 per menit | ID pengguna | Route web dan aksi Livewire |
| `uploads` | 20 per menit | ID pengguna | Endpoint multipart |
| `imports` | 3 per menit | ID pengguna | `/admin/user-imports`, `CP/timeline/import` |
| `verify` | 30 per menit | IP | `/verify/{verificationCode}` |

## 18.3 Contoh: alias middleware dan rate limiter

```php
// bootstrap/app.php
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    apiPrefix: 'api/v1',
)
->withMiddleware(function (Middleware $middleware) {
    $middleware->statefulApi(); // cookie Sanctum untuk SPA satu domain
    $middleware->alias([
        'abilities' => CheckAbilities::class,
        'ability'   => CheckForAnyAbility::class,
        'role'      => \Spatie\Permission\Middleware\RoleMiddleware::class,
    ]);
})

// app/Providers/AppServiceProvider.php
RateLimiter::for('login', fn (Request $r) =>
    Limit::perMinute(5)->by(Str::lower((string) $r->input('username')).'|'.$r->ip()));
RateLimiter::for('api', fn (Request $r) =>
    Limit::perMinute(60)->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('uploads', fn (Request $r) =>
    Limit::perMinute(20)->by($r->user()->id));
```

Route fitur dimuat `Modul1ServiceProvider` (Keputusan Repo §7.4): `web.php` dengan `['web']` + nama `m1.`; `api.guest.php` dengan `['api']`; `api.php` dengan `['api', 'auth:sanctum', 'abilities:modul1:*', 'throttle:api']`, prefix `api/v1`, nama `api.v1.m1.`. Tidak ada alias `active.role`.

## 18.4 Contoh: route fitur `Guidance` (MoM)

```php
<?php
// app/Modules/Modul1/Features/Guidance/routes/api.php
// Middleware, prefix api/v1, dan nama api.v1.m1. dipasang Modul1ServiceProvider.

declare(strict_types=1);

use App\Modules\Modul1\Features\Guidance\Http\Controllers\MeetingMinuteController;
use Illuminate\Support\Facades\Route;

Route::prefix('groups/{group}')->scopeBindings()->group(function () {
    Route::get('meeting-minutes', [MeetingMinuteController::class, 'index'])
        ->can('view', 'group')->name('meeting-minutes.index');
    Route::post('meeting-minutes', [MeetingMinuteController::class, 'store'])
        ->middleware('throttle:uploads')
        ->can('submitMom', 'group')->name('meeting-minutes.store');
});

Route::controller(MeetingMinuteController::class)
    ->prefix('meeting-minutes/{meetingMinute}')->name('meeting-minutes.')
    ->group(function () {
        Route::get('/', 'show')->can('view', 'meetingMinute')->name('show');
        Route::post('approve', 'approve')->can('approve', 'meetingMinute')->name('approve');
        Route::post('return', 'return')->can('approve', 'meetingMinute')->name('return');
        Route::post('cancel', 'cancel')
            ->middleware('role:koordinator')
            ->can('cancel', 'meetingMinute')->name('cancel');
    });
```

Route LA ada di `Features/WeeklyReports/routes/api.php` dengan pola yang sama. Parameter `{group}` di-binding ke model `TaGroup` milik `Grouping` melalui resolver yang didaftarkan `Grouping` (`Route::bind('group', ...)` mengembalikan DTO/ID terverifikasi), sehingga fitur `Guidance` tidak memakai model fitur lain (R2).

## 18.5 Contoh: Policy Pembimbing Utama

```php
<?php
// app/Modules/Modul1/Features/Guidance/Policies/MeetingMinutePolicy.php

declare(strict_types=1);

namespace App\Modules\Modul1\Features\Guidance\Policies;

use App\Contracts\Modul1\Grouping\GroupAccessGate;
use App\Models\User;
use App\Modules\Modul1\Features\Guidance\Models\MeetingMinute;
use App\Modules\Modul1\Features\Guidance\Data\MomStatus;

final class MeetingMinutePolicy
{
    public function __construct(private GroupAccessGate $groups) {}

    public function approve(User $user, MeetingMinute $mom): bool
    {
        return $mom->status === MomStatus::Pending
            && $this->groups->supervisorsPublished($mom->ta_group_id)
            && $this->groups->isPrimarySupervisor($mom->ta_group_id, $user->id); // hanya Pembimbing 1
    }

    public function cancel(User $user, MeetingMinute $mom): bool
    {
        return $mom->status === MomStatus::Approved
            && $user->hasRole('koordinator')
            && $this->groups->isCoordinatorOf($mom->ta_group_id, $user->id); // prodi akun = prodi kelompok
    }
}
```

Controller API dan komponen Livewire sama-sama memanggil `MeetingMinuteService::approve($mom, $user)`. Nama metode `GroupAccessGate` di atas adalah usulan dan dibekukan bersama daftar kontrak publik.

## 18.6 Uji yang wajib ada per route

| Jenis uji (Pest) | Contoh | Kode yang diharapkan |
|---|---|---|
| Tanpa login | `GET /api/v1/me` tanpa sesi/token | 401 |
| Ability token | Token hanya `modul2:*` memanggil `GET /api/v1/me/group` | 403 |
| Ability token | Token `modul1:*` memanggil route Modul 1 | 200 |
| Sesi SPA | Sesi web (tanpa token) memanggil route Modul 1 | lolos ability |
| Ability tidak dikenal | `POST /auth/tokens` dengan `abilities: ["admin"]` | 422 |
| Akun Dosen ke halaman Koordinator | Akun Dosen (orang yang juga punya akun Koordinator) `GET /api/v1/supervisor-validations` | 403 |
| Lintas kelompok | Pembimbing TAIF-1 membuka `/groups/{TAIF-2}/meeting-minutes` | 403 |
| Scoped binding | `/groups/{TAIF-1}/...` dengan ID MoM milik TAIF-2 | 404 |
| Lintas prodi | Koordinator S1IF `PUT /config/study-programs/{S1TE}/profile` | 403 |
| Peran salah | Pembimbing Pendamping `POST /meeting-minutes/{id}/approve` | 403 |
| Akun Koordinator ganda | `POST /admin/users` Koordinator kedua aktif untuk S1IF | 409 |
| Peran Koordinator ke akun Dosen | `PUT /admin/users/{dosen}/role` dengan `koordinator` | 422 |
| Catatan kosong | `POST /weekly-reports/{id}/return` tanpa `note` | 422 |
| Status terkunci | Unggah ulang MoM `approved` | 409 |
| Constraint DB | Dua aktivasi periode bersamaan untuk satu prodi | 409 (bukan 500) |
| Rate limit | Login gagal ke-6 dalam 1 menit | 429 |
| CSRF | Form web tanpa token | 419 |
| Anak penguji baca saja | Dosen penguji `DELETE /api/v1/lecturer/examined-groups/{group}` | 405/403 |
| Anak penguji kosong | Dosen tanpa penugasan `GET /lecturer/examined-groups` | 200, `data: []` |
| Gate pengajuan (M2) | `POST /groups/{id}/assessment-submissions` saat bimbingan 6 dari 8 | 409 + `reasons[]` |
| BR-33 (M2) | `PUT /groups/{TAIF-1}/examiners` dengan Pembimbing 1 TAIF-1 | 409 |
| Penetap penguji (M2) | Akun Dosen `PUT /groups/{id}/examiners` | 403 |
| Penilai salah (M2) | Penguji 2 mengubah lembar nilai Penguji 1 | 403 |
| Nilai terkunci (M2) | `PUT .../score-sheets/{student}` setelah `submit` | 409 |
| Verifikasi publik (M2) | `GET /verify/{kode-acak}` | 404 tanpa data |
| Batas modul (Arch) | `App\Modules\Modul2` memakai `App\Modules\Modul1` | tes Arch gagal |

# 19. Keterlacakan dan poin konfirmasi

## 19.1 Keterlacakan FR Modul 1 → route (57 FR)

| FR | Prioritas | Sprint | Fitur | Route / mekanisme utama |
|---|---|---|---|---|
| FR-M00-01 | Must | S4 | Auth | `POST /auth/login`, `POST /auth/logout`, `GET /me`, `PUT /me/password` |
| FR-M00-02 | Must | S4 | Auth | RBAC per akun (spatie, satu peran global), `role:*`, Policy/`GroupAccessGate` |
| FR-M00-03 | Must | S4 | UserManagement | `/admin/users*`, `PUT /admin/users/{user}/role`, `/admin/users/{user}/coordinator-holders`, `/admin/user-imports*`, `password-reset` |
| FR-M00-04 | Must | S4 | MasterData | `/academic-periods*`, `/rooms*` |
| FR-M00-05 | Must | S5 | Files | `POST /files/{file}/download-url`, web `GET /file/{file}/unduh` (signed, v3.1), `FileAccessResolver` |
| FR-M00-07 | Must | S5 | Notifications | `/notifications*` |
| FR-M00-08 | Must | S5 | Announcements | `POST /announcements/{announcement}/attachments` |
| FR-M00-10 | Must | S4 | Auth | `throttle:login`, regenerasi sesi, `PUT /me/password` |
| FR-M00-11 | Must | S6 | Shared | `ForceHttps` + HSTS, encrypted cast (tanpa route) |
| FR-M00-12 | Must | S4 | Shared | Stack middleware 3.3 dan urutan 18.1 |
| FR-M00-13 | Must | S5 | Announcements | `/announcements*`, `publish`, `pin` |
| FR-M00-14 | Must | S4 | Dashboard | `GET /dashboard`, `GET /me/group` |
| FR-M00-15 | Must | S4 | Auth | `POST /auth/tokens` (`modul1:*`/`modul2:*`), `abilities:modul1:*`, kontrak publik bagian 17.1 |
| FR-M01-01 | Must | S4 | Configuration | `GET/PUT C/profile` |
| FR-M01-02 | Must | S4 | Configuration | `CP/stages*`, `PUT CP/stages/{stage}/approval-steps` |
| FR-M01-03 | Must | S4 | Timeline | `CP/timeline*`, `POST CP/timeline/import`, `GET /timelines` |
| FR-M01-04 | Must | S5 | Configuration | `CP/stages/{stage}/required-documents`, `CP/required-documents/{requiredDocument}` |
| FR-M01-05 | Must | S5 | Registration | `CP/eligibility-requirements*` |
| FR-M01-06 | Must | S5 | Grading | `GET/PUT CP/stages/{stage}/assessment-components` |
| FR-M01-07 | Must | S6 | Grading | `GET/PUT CP/grade-scale` |
| FR-M01-08 | Should | – | Configuration | `POST CP/copy-config` |
| FR-M02-01 | Must | S5 | Registration | `GET /me/registration`, `POST /registrations`, `POST .../submit` |
| FR-M02-02 | Must | S5 | Registration | `POST /registrations/{registration}/evidences` |
| FR-M02-03 | Must | S5 | Registration | `GET /registrations`, `POST /registrations/{registration}/verify` |
| FR-M02-04 | Must | S5 | Registration | `POST .../resubmit`, `GET .../history` |
| FR-M03-01 | Should | – | Titles | `/topics*`, `POST /topics/{topic}/verify` |
| FR-M03-02 | Must | S4 | Grouping | `/groups*`, `GET /groups/available-students` |
| FR-M03-03 | Must | S4 | Titles | `POST /groups/{group}/title-proposals`, `GET /title-proposals`, `claim`, `decline` |
| FR-M03-04 | Must | S4 | Titles + Grouping | `approve-supervisor`, `reject-supervisor`, `PUT /groups/{group}/supervisors`, `publish` |
| FR-M03-06 | Should | – | Grouping | `GET /lecturers/{lecturer}/supervision-load`, `quota_override_reason` |
| FR-M03-07 | Must | S6 | Grouping | `GET /exports/supervisor-sk` + pengumuman berlampiran |
| FR-M03-08 | Should | – | Titles | `/title-change-requests*` |
| FR-M03-09 | Should | – | Grouping | `/groups/{group}/change-requests`, `/change-requests/{changeRequest}/decide` |
| FR-M03-10 | Must | S4 | Grouping | `GET /groups/next-name`, validasi nama di `POST /groups` |
| FR-M03-11 | Must | S4/S5 | Workspace | `GET /groups/{group}/workspace`, scoped binding |
| FR-M03-12 | Must | S5 | Grouping | `GET /lecturer/supervised-groups` |
| FR-M03-13 | Should | – (kontrak S5) | Grouping | `GET /lecturer/examined-groups` (baca saja), `menus.examined_groups` di `GET /me`; kontrak `ExaminerCandidateProvider`, `ExaminerAssignmentService` |
| FR-M04-01 | Must | S5 | Guidance | `/groups/{group}/guidance-schedules`, `confirm`, `reject`, `reschedule` |
| FR-M04-02 | Must | S5 | Guidance | `POST /groups/{group}/meeting-minutes`, `POST .../file` |
| FR-M04-03 | Must | S5 | Guidance | `POST /meeting-minutes/{meetingMinute}/approve`, `return`, `cancel` |
| FR-M04-04 | Should | – | Guidance | `/meeting-minutes/{meetingMinute}/action-items`, `PATCH /action-items/{actionItem}` |
| FR-M04-05 | Must | S6 | Guidance | `GET /groups/{group}/guidance-progress` |
| FR-M04-06 | Must | S6 | WeeklyReports | `POST /weekly-reports/{weeklyReport}/approve`, `return`, `cancel` |
| FR-M04-07 | Must | S6 | Guidance | `/groups/{group}/guidance-forms`, `approve`, `request-revision` |
| FR-M04-08 | Must | S6 | Monitoring | `GET /monitoring/inactive-groups` |
| FR-M04-10 | Must | S5 | Configuration | `GET /form-templates`, `download-url`, `POST CP/form-templates` |
| FR-M04-11 | Should | – | Guidance | `/integrations/google-calendar/*` |
| FR-M04-12 | Must | S5 | WeeklyReports | `POST /groups/{group}/weekly-reports`, `GET .../context` |
| FR-M04-13 | Must | S5 | WeeklyReports | `GET/POST /weekly-reports/{weeklyReport}/feedback` |
| FR-M04-14 | Must | S6 | WeeklyReports | `GET /groups/{group}/weekly-reports` |
| FR-M04-15 | Should | – | WeeklyReports + Monitoring | `CP/weekly-report-settings`, `GET /monitoring/weekly-reports/missing`, scheduler |
| FR-M05-01 | Must | S6 | Documents | `GET/POST /groups/{group}/stages/{stage}/documents` |
| FR-M05-03 | Must | S6 | Documents | `GET/POST /document-submissions/{documentSubmission}/reviews` |
| FR-M05-04 | Must | S6 | Documents | `/groups/{group}/similarity-checks`, `POST /similarity-checks/{similarityCheck}/validate` |
| FR-M05-05 | Must | S5 | Files + Shared | Rule `ValidUploadedFile` (tanpa route) |
| FR-M05-06 | Should | – | Files | `POST /files/{file}/preview-url`, web `GET /file/{file}/pratinjau` (v3.1) |
| FR-M05-08 | Must | S6 | Readiness | `GET /groups/{group}/readiness`; kontrak `ReadinessService` |

Rekap: 57 FR (47 Must, 10 Should), semuanya punya route atau mekanisme pengganti.

## 19.2 Keterlacakan fitur Modul 2 → route

| Fitur | Prioritas | Sprint | Route / mekanisme utama |
|---|---|---|---|
| F06.1 | Must | S4 | `POST /groups/{group}/assessment-submissions` |
| F06.2 | Must | S4 | `GET /groups/{group}/assessment-eligibility` + gate server |
| F06.3 | Must | S4 | `readiness-data`, `readiness-statement`, `readiness-statement/endorse` |
| F06.4 | Must | S4 | `POST .../verify-documents` |
| F06.5 | Must | S4 | `POST .../approve` |
| F06.6 | Must | S4 | `POST .../reject`, `POST .../resubmit` |
| F06.7 | Must | S4 | `GET /assessment-submissions`, `GET /assessment-submissions/{assessmentSubmission}` |
| F07.1 | Must | S5 | `GET /groups/{group}/examiner-candidates`, `PUT/GET /groups/{group}/examiners` |
| F07.2 | Must | S4 | `POST/PUT /assessment-schedules` |
| F07.3 | Must | S4 | `POST /assessment-schedules/check-conflicts` + 409 |
| F07.4 | Must | S4 | `POST .../publish` |
| F07.5 | Must | S6 | `GET /exports/examiner-sk` + pengumuman berlampiran |
| F07.6 | Should | – | `/me/availabilities`, `GET /assessment-schedules/suggestions` |
| F07.7 | Should | – | `POST .../reschedule`, `GET .../history` |
| F07.8 | Should | – | `GET /reports/examiner-load` |
| F00.9 | Must | S5 | `POST /signatures`, `GET /signatures/{signature}`, `GET /verify/{verificationCode}` |
| F08.1 | Must | S5 | `GET .../documents` |
| F08.2 | Must | S5 | `GET/PUT .../attendance` |
| F08.3 | Must | S5 | `GET .../feedback-sheets`, `PUT .../feedback-sheets/{student}` |
| F08.4 | Must | S5 | `GET/PUT .../score-sheets`, `POST /score-sheets/{scoreSheet}/submit` |
| F08.5 | Must | S5 | `GET .../results` |
| F08.6 | Must | S5 | `PUT .../decision`, `POST .../decision/finalize`, `POST .../minutes-file` |
| F08.7 | Must | S5 | `PUT /groups/{group}/supervision-scores/{student}` |
| F08.8 | Must | S6 | `submit` (hash), `unlock`, `integrity` |
| F08.9 | Should | – | `PUT .../online-session` |
| F09.1 | Must | S5 | Dibentuk saat `decision/finalize`; `GET /groups/{group}/revisions` |
| F09.2 | Must | S5 | `POST /revisions/{revision}/submissions` |
| F09.3 | Must | S6 | `approve`, `request-changes` |
| F09.4 | Must | S6 | Scheduler + `GET /monitoring/revisions/overdue` |
| F09.5 | Should | – | `extension-requests`, `decide` |
| F10.1 | Must | S6 | `GET/PUT /groups/{group}/administration-scores` |
| F10.2 | Must | S6 | `GET /final-grades` |
| F10.3 | Must | S6 | Kolom huruf di `GET /final-grades` |
| F10.4 | Must | S6 | `finalize`, `publish`, `GET /me/final-grades` |
| F10.5 | Must | S6 | `GET /exports/final-grades` |
| F10.6 | Should | – | `appeals`, `grade-appeals/{gradeAppeal}/decide` |
| F11.1 | Must | S6 | `GET/POST /groups/{group}/final-artifacts` |
| F11.2 | Must | S6 | `approve`, `request-revision` |
| F11.3 | Must | S6 | `accept`, `reject` |
| F11.4 | Must | S6 | `POST /students/{student}/graduation-letters` (`completion`) |
| F11.5 | Must | S6 | `graduation-letters` (`graduation`), `yudisium-ready` |
| F11.6 | Should | – | `POST /archives/handover` |
| F11.7 | Should | – | `GET /repository` |
| F12.1 | Must | S4 | `GET /progress/student` |
| F12.2 | Must | S4 | `GET /progress/lecturer` |
| F12.3 | Must | S4 | `GET /progress/coordinator` |
| F12.4 | Must | S6 | `GET /exports/ta-recap` |
| F12.5 | Should | – | `GET /monitoring/early-warnings` |
| F12.6 | Should | – | `GET /reports/statistics` |
| F12.7 | Should | – | `GET /calendar` |

## 19.3 Poin konfirmasi

**Selesai (30 Nov 2026)**

- ☑ Ability token `modul1:*` / `modul2:*` (disetujui Kelompok 5).
- ☑ Pola `app/Modules/<Modul>/Features/<Fitur>` dan PostgreSQL 17 (disetujui Kelompok 5).
- ☑ Ganti Peran dihapus; akun Koordinator per prodi.
- ☑ Penguji disimpan Modul 1, ditulis Modul 2 lewat `ExaminerAssignmentService`; dosen hanya melihat.
- ☑ Menu Anak penguji tampil hanya bila ada penugasan aktif (Keputusan Repo §4 no. 4).

**Kelompok 5 (Modul 2)**

- ☐ Daftar kontrak publik (17.1) dan nama metodenya, dibekukan sebelum Sprint 5; termasuk `PeriodReader` dan metode `GroupAccessGate`.
- ☐ Prefix nama route `api.v1.m1.*` / `api.v1.m2.*`.
- ☐ Aturan ability untuk akun service Modul 2 (bila ada).
- ☐ Nama tabel, status, dan resource Modul 2 (semua bertanda *usulan*).
- ☐ F00.9: tanda tangan atas data keputusan + verifikasi QR publik (juga dosen Kriptografi).
- ☐ F07.5, F11.4, F11.5: ekspor data + PDF bertanda tangan luar sistem.
- ☐ Ketua Sidang (usulan Penguji 1, `chair_id` per jadwal).
- ☐ Pembimbing 2 wajib ikut menyetujui Surat Siap Maju atau tidak.
- ☐ Urutan: pembimbing harus dipublikasikan sebelum penguji ditetapkan. v3.1: sudah ditegakkan di kontrak (`ExaminerAssignmentService` → 409); Kelompok 5 perlu mengonfirmasi perilaku ini (dicatat di `CHANGELOG-kontrak.md`).
- ☐ Bentuk `AssessmentStatusProvider`.

**Kelompok 4 (Modul 1)**

- ☐ Endpoint `coordinator-holders` dipakai, atau cukup pola AC8 (nonaktifkan + buat akun baru). Bentuk body sudah ditetapkan di v3.1 (W1).
- ☑ `users.active_team_id` tidak ada (ERD v1.8, migrasi Sequelize; dicatat di ERD v1.8.2).
- ☐ Impor pengguna memakai antrean (202 + polling); worker `queue:work` di Docker Compose. v3.1: respons sudah 202, pemrosesan masih sinkron (M19).
- ☑ Bahasa URL halaman web bahasa Indonesia (dipakai di semua halaman Modul 1, termasuk `/file/{file}/unduh`).
- ☐ v3.1: jendela pendaftaran berdasarkan nama kegiatan "Pendaftaran…" (Q-24); similarity ditolak boleh dikirim ulang (Q-26); komponen penilaian per fase (Q-27).
- ☐ Koordinator TA dapat membuka ruang semua kelompok prodinya (asumsi FR-M03-11).
- ☐ Pengelola template form: hanya Koordinator TA, atau BAAF juga (FR-M04-10).
- ☐ Tenggat default LA (Jumat 23.59 WIB vs 7 hari setelah minggu berakhir).
- ☐ Binding `{group}` lintas fitur (18.4) dicoba bersama tes Arch.

**Bersama**

- ☐ Dosen PABWE menyetujui struktur API v1.
- ☐ Paket GitHub organisasi mendukung CODEOWNERS dan proteksi branch untuk repo private.

**Belum diverifikasi:** contoh kode bagian 18 belum dijalankan; pendaftaran alias `abilities` di Laravel 13 dan pemetaan SQLSTATE perlu dicoba di repo.
