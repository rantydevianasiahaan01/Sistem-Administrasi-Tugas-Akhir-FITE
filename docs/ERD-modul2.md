# ERD Modul 2 — Sistem Administrasi TA Paperless FITE (Kelompok 5)

> **Versi:** 2.1 (5 Desember 2026) · **DBMS:** PostgreSQL 17 · **Status:** draf untuk ditinjau Kelompok 4
> **Sumber:** Pembagian Modul TA — Modul 2 (baru), Product Backlog Modul 2 Kelompok 5 (baru), User Story v2.0, Use Case Diagram v2.0, Use Case Scenario v2.0, Class Diagram Modul 2 v2.0
> **Cakupan:** 28 tabel, 4 view, 80 relasi FK, merujuk 11 tabel Modul 1
> **Pasangan file:** `ERD-modul2.dbml` (dibuat dari spesifikasi yang sama; dapat dibuka di dbdiagram.io)

## Perubahan v2.1 (penyelarasan dengan desain Figma)

Mengikuti [PRD Modul 2 v2.1](PRD_Modul_2_M06-M12_v2.md). Migrasi di `schema/` masih mengikuti v2.0 sampai migrasi penyesuaian dibuat.

| Tabel | Perubahan | Fitur |
|---|---|---|
| `attendance_records` → `attendance_sheets` | Diganti: kehadiran tidak lagi satu baris per peserta, melainkan unggahan pindaian templat yang berversi | F08.2 |
| `minutes_submissions` | Baru: berita acara berversi beserta nomor manual dan keputusan yang dipilih Ketua Sidang | F08.6 |
| `minutes_confirmations` | Baru: konfirmasi Pembimbing 2 dan penguji atas satu versi berita acara | F08.6 |
| `assessment_results` | Dibuat setelah konfirmasi lengkap; tambah `minutes_submission_id`, hapus `minutes_file_id`, `minutes_number` wajib | F08.6 |
| `feedback_sheets` | Tambah `version`; unggah ulang menjadi baris baru | F08.3 |
| `revisions` | `due_date` boleh kosong sampai ditetapkan; tambah `due_set_by`, `due_set_at` | F09.4 |
| `revision_submissions` | `note` menjadi opsional; kolom `response` dihapus | F09.2 |
| `revision_responses` | Baru: tanggapan mahasiswa per lembar masukan | F09.2 |
| `revision_extensions` | Dihapus bersama F09.5 | — |

Templat daftar hadir, lembar masukan, dan berita acara belum punya tabel; tempat penyimpanannya masih dibahas (bagian 8).

## Perubahan v2.0 (pembagian modul baru)

Versi 1.1 disusun dari SRS rev7 dan prototipe v7 (32 tabel). Versi 2.0 diturunkan dari Class Diagram Modul 2 v2.0 dan mengikuti 42 fitur pembagian modul baru. Setiap tabel kini menyebut kelas asalnya (bagian 2.1) dan setiap atribut kelas punya kolom tujuan (diverifikasi otomatis, bagian 9).

**Tabel yang dihapus**

| Tabel v1.1 | Alasan |
|---|---|
| `assessment_sessions` | Riwayat sesi dan sesi ulang (F06.8 v7) tidak ada di pembagian modul baru; pengajuan ulang setelah Tidak Lulus Dengan Seminar Ulang memakai baris baru assessment_submissions (attempt_no). |
| `submission_file_marks` | Penandaan per berkas tidak ada di backlog dan scenario baru; penolakan cukup dengan catatan (F06.5). |
| `schedule_participants` | Hanya dipakai untuk mencegah bentrok jadwal; deteksi bentrok dihapus. Peserta dibaca dari group_lecturers. |
| `attendance_sheets, attendance_entries` | Diganti attendance_records (satu baris per peserta) sesuai kelas DaftarHadir; formulir berversi tidak ada di acuan baru. |
| `feedback_points` | Masukan berbentuk isi dan file feedback per dosen per kelompok; poin wajib revisi tidak lagi dipakai. |
| `assessment_minutes` | Digabung ke assessment_results (kelas HasilAsesmen): satu keputusan dan satu berita acara per jadwal oleh Ketua Sidang, tanpa konfirmasi empat dosen. |
| `official_documents, document_endorsements, signing_keys` | Tanda tangan digital dan verifikasi QR (F00.9) dihapus. PDF bernomor dibuat generator Modul 1 (F00.8); nomor dan file disimpan di assessment_results dan graduation_letters. |
| `revision_items, revision_sheet_responses` | Tanggapan tidak lagi per poin atau per lembar; cukup catatan dan tanggapan pada revision_submissions. |
| `graduation_statuses` | Digabung ke graduation_letters (is_yudisium_ready pada SKL). |
| `archive_handovers` | Arsip dan penyerahan ke Perpustakaan/BAA (F11.6 lama) dihapus. |
| `coordinator_access_grants (usulan Modul 1)` | Hak akses Koordinator v7 tidak tercantum di pembagian modul baru; menjadi keputusan terbuka Kelompok 4 + 5. |

**Kolom yang dihapus**

| Kolom v1.1 | Alasan |
|---|---|
| `score_sheets.hash_sha256, administration_scores.hash_sha256, final_grades.hash_sha256` | Hash integritas nilai dihapus; kunci nilai memakai status locked dan riwayat score_unlocks. |
| `final_grades.recap_document_id` | Rekap Nilai bertanda tangan digital dihapus. |
| `score_items.fact` | Kolom Fakta tidak ada di backlog, scenario, maupun class diagram baru. |
| `assessment_schedules.session_no, mode` | Sesi jadwal dari konfigurasi diganti jam (start_time); mode digantikan aturan ruangan atau tautan. |
| `assessment_submissions.study_program_id, current_step, rejected_step` | Langkah BAAF dihapus dan pengajuan ulang kembali melalui alur approval dari awal; prodi dibaca dari ta_groups. |
| `submission_approvals.is_effective` | Keputusan setuju lama tidak dibawa; alur approval diulang dari awal. |
| `assessment_results.provisional_score, suggested_classification_id, carried_over` | Saran keputusan otomatis dan pembawaan hasil antarsesi tidak ada di acuan baru. |
| `final_artifacts.baaf_note, baaf_decided_by, baaf_decided_at` | Verifikasi artefak oleh BAAF dihapus. |
| `decision_history.acting_as, grant_id` | Hak akses Koordinator v7 tidak dipakai. |

**Tabel baru**

| Tabel | Kelas | Fitur | Keterangan |
|---|---|---|---|
| `submission_files` | PengajuanAsesmen (atribut berkas) | UC-01, UC-11 | Berkas yang diunggah mahasiswa pada pengajuan (normalisasi atribut berkas). |
| `submission_gate_checks` | HasilGate | UC-02 | Hasil gate otomatis dari API kesiapan maju Modul 1 (F05.9), satu baris per pemeriksaan sehingga gate ulang tercatat. |
| `attendance_records` | DaftarHadir | UC-12 | Kehadiran setiap peserta sidang (mahasiswa, pembimbing, penguji) yang dicatat Ketua Sidang (Pembimbing 1). |
| `score_unlocks` | RiwayatBukaKunci | UC-19 | Pembukaan kunci nilai oleh Koordinator TA beserta alasan wajib. |
| `online_sessions` | SidangDaring | UC-20 (dihapus) | Tautan rapat dan rekaman sidang daring. Fitur F08.10 dihapus dari lingkup (PRD v2.2, 9 Des 2026); tabel dipertahankan karena tampilan tautan Zoom masih memakainya. |
| `revision_notifications` | NotifikasiTenggat | UC-24 | Pengingat tenggat ke mahasiswa dan eskalasi ke Ketua Sidang yang dikirim penjadwal waktu lewat layanan notifikasi Modul 1 (F00.7). |
| `revision_extensions` | PerpanjanganTenggat | UC-25 (Should) | Pengajuan perpanjangan tenggat revisi oleh mahasiswa yang diputus Ketua Sidang (F09.5, Should). |
| `grade_appeals` | SanggahanNilai | UC-31 (Should) | Sanggahan mahasiswa atas nilai yang dipublikasikan dan keputusan Koordinator (F10.6, Should). |
| `graduation_letters` | SuratKelulusan | UC-34, UC-35 | STMS dan SKL per mahasiswa yang diterbitkan BAAF sebagai PDF bernomor (F00.8 Modul 1). |

**Tabel yang tetap, dengan perubahan penting**

| Tabel | Perubahan |
|---|---|
| `assessment_submissions` | Status mengikuti alur Gate → Pembimbing → Koordinator (tanpa BAAF); `attempt_no` untuk pengajuan ulang setelah Tidak Lulus Dengan Seminar Ulang; satu pengajuan hidup per kelompok per kegiatan |
| `submission_approvals` | Langkah hanya `supervisor` dan `coordinator`; `step_order` dari kelas LangkahApproval |
| `assessment_schedules` | Koordinator mengisi tanggal dan jam; BAAF mengisi ruangan atau tautan lalu mempublikasikan; status `drafted → venue_set → published`; constraint bentrok ruangan dihapus |
| `schedule_changes` | Pelaku penjadwalan ulang adalah BAAF (Should) |
| `feedback_sheets` | Satu lembar per dosen per kelompok dengan `feedback_file_id`; tanpa versi dan poin |
| `score_sheets` | Komponen baru `examination` (penilaian proses pengujian, F08.8); kunci dengan status `locked`, tanpa hash |
| `assessment_results` | Satu keputusan per jadwal oleh Ketua Sidang dengan tiga kategori; nomor dan file berita acara disimpan di sini |
| `revisions` | Dibentuk dari `assessment_results` Lulus Dengan Perbaikan; tenggat dari timeline; eskalasi tercatat di `revision_notifications` |
| `revision_submissions` | Catatan dan tanggapan wajib, berversi |
| `administration_scores` | Per komponen rubrik administrasi dari konfigurasi; dapat diubah sampai finalisasi |
| `final_grades` | Kolom rincian `examination_score` ditambah; tanpa hash dan rekap bertanda tangan |
| `final_artifacts` | Per mahasiswa per item checklist; hanya persetujuan pembimbing |
| `repository_entries` | Untuk pengguna yang login (bukan publik) |
| `report_exports` | Jenis `ta_recap_sk` (BAAF, tanpa nilai) dan `final_grades` (Koordinator) |
| `early_warnings` | Jenis `behind_timeline`, `low_guidance` (sesuai F12.5) |

## 1. Konvensi

| Aspek | Ketentuan |
|---|---|
| DBMS | PostgreSQL 17. |
| Penamaan | Tabel dan kolom bahasa Inggris, snake_case; nama tabel jamak. Nama kelas dan atribut Class Diagram (bahasa Indonesia) dipetakan di bagian 2.1. |
| Kunci | `id bigint GENERATED ALWAYS AS IDENTITY`; FK biasa (tidak polimorfik). |
| Status/enum | `varchar` + CHECK, bukan tipe ENUM. Pemetaan ke enumerasi Class Diagram di bagian 2.2. |
| Waktu | `timestamptz` disimpan UTC, ditampilkan WIB; `created_at` dan `updated_at` di setiap tabel. |
| Riwayat | Riwayat utama memakai tabel eksplisit (`submission_approvals`, `submission_gate_checks`, `schedule_changes`, `score_unlocks`, `minutes_confirmations`, `revision_approvals`, `revision_notifications`). Entitas utama juga punya `decision_history jsonb` untuk audit (BR-23). |
| Berkas dan PDF | `file_id` merujuk tabel `files` Modul 1. PDF bernomor (STMS, SKL) dibuat generator Modul 1 (F00.8); Modul 2 menyimpan nomor dan `file_id`. |
| Satu yang aktif | Partial unique index dan CHECK; pelanggaran dipetakan ke HTTP 409 (23505) dan 422 (23514). |
| Aturan lintas tabel | Aturan yang melibatkan lebih dari satu tabel (mis. STMS hanya untuk Sidang TA-II minimal Lulus Dengan Perbaikan) dijaga Service dan diuji Pest; ditandai "layanan" di bagian 5. |
| Migrasi | Ditulis bersama Kelompok 4 di proyek skema bersama. DDL dan DBML hanya referensi. |
| Akses Modul 1 | Modul 2 tidak membaca/menulis tabel Modul 1 langsung; memakai kontrak `App\Contracts\Modul1`. FK ke tabel Modul 1 hanya menjaga integritas. |

## 2. Tabel per fitur

| Fitur | Sub-modul | Tabel | View |
|---|---|---|---|
| `Submissions` | M06 Pengajuan dan Approval Seminar/Sidang | `assessment_submissions`, `submission_files`, `submission_gate_checks`, `submission_approvals` | — |
| `Scheduling` | M07 Penjadwalan dan Penetapan Penguji | `assessment_schedules`, `schedule_changes` | — |
| `Assessment` | M08 Pelaksanaan Sidang, Penilaian, dan Keamanan Dokumen | `attendance_sheets`, `feedback_sheets`, `score_sheets`, `score_items`, `score_unlocks`, `minutes_submissions`, `minutes_confirmations`, `assessment_results`, `online_sessions` | — |
| `Revisions` | M09 Revisi Pasca Sidang | `revisions`, `revision_submissions`, `revision_responses`, `revision_approvals`, `revision_notifications` | — |
| `FinalGrades` | M10 Nilai Akhir | `administration_scores`, `final_grades`, `grade_appeals` | — |
| `Graduation` | M11 Artefak Akhir dan Kelulusan | `final_artifacts`, `graduation_letters`, `repository_entries` | — |
| `Progress` | M12 Dashboard, Monitoring, dan Laporan | `report_exports`, `early_warnings` | `v_student_dashboard`, `v_lecturer_dashboard`, `v_coordinator_progress`, `v_ta_statistics` |

### 2.1 Pemetaan Class Diagram v2.0 ke tabel

| Kelas | Sub-modul | Tabel/view | Use case |
|---|---|---|---|
| PengajuanAsesmen | M06 | `assessment_submissions` | UC-01, UC-05, UC-06 |
| PengajuanAsesmen (atribut berkas) | M06 | `submission_files` | UC-01, UC-11 |
| HasilGate | M06 | `submission_gate_checks` | UC-02 |
| LangkahApproval | M06 | `submission_approvals` | UC-03, UC-04, UC-05 |
| Jadwal | M07 | `assessment_schedules` | UC-07, UC-08, UC-09 |
| RiwayatJadwal | M07 | `schedule_changes` | UC-10 (Should) |
| DaftarHadir | M08 | `attendance_sheets` | UC-12 |
| LembarMasukan | M08 | `feedback_sheets` | UC-13 |
| Penilaian | M08 | `score_sheets` | UC-14, UC-15, UC-17, UC-18, UC-19 |
| DetailNilai | M08 | `score_items` | UC-14, UC-17, UC-18 |
| RiwayatBukaKunci | M08 | `score_unlocks` | UC-19 |
| HasilAsesmen | M08 | `assessment_results` | UC-16 |
| BeritaAcara (tambahan v2.1) | M08 | `minutes_submissions` | UC-16 |
| KonfirmasiBeritaAcara (tambahan v2.1) | M08 | `minutes_confirmations` | UC-16 |
| SidangDaring | M08 | `online_sessions` | UC-20 (dihapus) |
| DaftarRevisi | M09 | `revisions` | UC-21, UC-24 |
| DokumenRevisi | M09 | `revision_submissions` | UC-22 |
| TanggapanRevisi (tambahan v2.1) | M09 | `revision_responses` | UC-22 |
| PersetujuanRevisi | M09 | `revision_approvals` | UC-23 |
| NotifikasiTenggat | M09 | `revision_notifications` | UC-24 |
| NilaiAdministrasi | M10 | `administration_scores` | UC-26 |
| NilaiAkhir | M10 | `final_grades` | UC-27, UC-28, UC-29, UC-30 |
| SanggahanNilai | M10 | `grade_appeals` | UC-31 (Should) |
| ArtefakAkhir | M11 | `final_artifacts` | UC-32, UC-33 |
| SuratKelulusan | M11 | `graduation_letters` | UC-34, UC-35 |
| RepositoriTA | M11 | `repository_entries` | UC-36 (Should) |
| EksporRekap | M12 | `report_exports` | UC-40, UC-30 |
| PeringatanDini | M12 | `early_warnings` | UC-41 (Should) |
| DashboardMahasiswa | M12 | `v_student_dashboard` (view) | UC-37 |
| DashboardDosen | M12 | `v_lecturer_dashboard` (view) | UC-38 |
| DashboardKoordinator | M12 | `v_coordinator_progress` (view) | UC-39 |
| StatistikTA | M12 | `v_ta_statistics` (view) | UC-42 (Should) |

**Kelas Modul 1 yang dirujuk**

| Kelas | Tabel Modul 1 |
|---|---|
| Pengguna | `users` |
| KelompokTA | `ta_groups` |
| TahapAsesmen | `stages` |
| PembimbingKelompok, DewanPenguji | `group_lecturers` |
| KonfigurasiRubrik | `assessment_components` |
| SkalaNilai | `grade_scales` |
| ItemChecklistArtefak | `required_documents` |

Tabel Modul 1 pendukung tanpa kelas: `study_programs`, `academic_periods`, `rooms`, `files`. Dewan penguji (kelas DewanPenguji, atribut `id_dewan` pada Jadwal) dibaca dari `group_lecturers` dengan peran `examiner_1`/`examiner_2`, sehingga `assessment_schedules` tidak menyimpan FK dewan.

### 2.2 Pemetaan enumerasi

| Enumerasi (Class Diagram) | Kolom | Nilai kelas → nilai kolom | Catatan |
|---|---|---|---|
| StatusPengajuan | `assessment_submissions.status` | DIAJUKAN → `submitted`; LOLOS_GATE → `gate_passed`; DISETUJUI_PEMBIMBING → `supervisor_approved`; SIAP_DIJADWALKAN → `ready_to_schedule`; DITOLAK → `rejected` | Status lanjutan ERD: gate_failed (gate tidak lolos, pengajuan tidak diteruskan), scheduled, completed, retake_required (Tidak Lulus Dengan Seminar Ulang). |
| KeputusanApproval | `submission_approvals.decision, revision_approvals.decision` | DISETUJUI → `approved`; DITOLAK → `rejected` / returned (revisi dikembalikan) | — |
| StatusJadwal | `assessment_schedules.status` | DISUSUN → `drafted`; RUANGAN_DITETAPKAN → `venue_set`; TERBIT → `published` | — |
| JenisPenilaian | `score_sheets.component, assessment_components.type` | SIDANG → `defense`; PEMBIMBINGAN → `supervision`; PENGUJIAN → `examination`; ADMINISTRASI → `administration` (disimpan di administration_scores) | — |
| KeputusanHasil | `assessment_results.outcome` | LULUS_TANPA_PERBAIKAN → `passed_without_revision`; LULUS_DENGAN_PERBAIKAN → `passed_with_revision`; TIDAK_LULUS_SEMINAR_ULANG → `failed_retake` | — |
| StatusRevisi | `revisions.status` | BERJALAN → `in_progress`; DIKEMBALIKAN → `returned`; SELESAI → `completed` | — |
| StatusArtefak | `final_artifacts.status` | DIUNGGAH → `uploaded`; DISETUJUI → `approved`; DIKEMBALIKAN → `returned` | — |
| JenisSurat | `graduation_letters.type` | STMS → `stms`; SKL → `skl` | — |

## 3. Diagram per domain

Tabel Modul 1 hanya digambar sebagai ujung relasi. Diagram lengkap (dengan tabel Modul 1) ada di `ERD-modul2.dbml`.

### M06 Pengajuan dan Approval Seminar/Sidang

```mermaid
erDiagram
    ta_groups ||--o{ assessment_submissions : "ta_group_id"
    stages ||--o{ assessment_submissions : "stage_id"
    users ||--o{ assessment_submissions : "submitted_by"
    assessment_submissions ||--o{ submission_files : "assessment_submission_id"
    files ||--o{ submission_files : "file_id"
    users ||--o{ submission_files : "uploaded_by"
    assessment_submissions ||--o{ submission_gate_checks : "assessment_submission_id"
    assessment_submissions ||--o{ submission_approvals : "assessment_submission_id"
    users ||--o{ submission_approvals : "decided_by"
    assessment_submissions {
        bigint id PK
        bigint ta_group_id FK
        bigint stage_id FK
        smallint attempt_no
        smallint cycle
        varchar status
        bigint submitted_by FK
        timestamptz submitted_at
        timestamptz completed_at
        jsonb decision_history
    }
    submission_files {
        bigint id PK
        bigint assessment_submission_id FK
        smallint cycle
        bigint file_id FK
        varchar label
        bigint uploaded_by FK
        timestamptz uploaded_at
    }
    submission_gate_checks {
        bigint id PK
        bigint assessment_submission_id FK
        smallint cycle
        boolean documents_complete
        boolean similarity_passed
        boolean guidance_sufficient
        boolean passed
        varchar source
        jsonb missing_requirements
        timestamptz checked_at
    }
    submission_approvals {
        bigint id PK
        bigint assessment_submission_id FK
        smallint cycle
        varchar step
        smallint step_order
        varchar decision
        text note
        bigint decided_by FK
        timestamptz decided_at
    }
```

### M07 Penjadwalan dan Penetapan Penguji

```mermaid
erDiagram
    assessment_submissions ||--o| assessment_schedules : "assessment_submission_id"
    users ||--o{ assessment_schedules : "time_set_by"
    rooms |o--o{ assessment_schedules : "room_id"
    users |o--o{ assessment_schedules : "venue_set_by"
    users |o--o{ assessment_schedules : "published_by"
    assessment_schedules ||--o{ schedule_changes : "assessment_schedule_id"
    users ||--o{ schedule_changes : "changed_by"
    assessment_schedules {
        bigint id PK
        bigint assessment_submission_id FK
        date exam_date
        time start_time
        time end_time
        bigint time_set_by FK
        timestamptz time_set_at
        bigint room_id FK
        varchar meeting_url
        bigint venue_set_by FK
        timestamptz venue_set_at
        varchar status
        bigint published_by FK
        timestamptz published_at
        jsonb decision_history
    }
    schedule_changes {
        bigint id PK
        bigint assessment_schedule_id FK
        jsonb previous_value
        jsonb new_value
        text reason
        bigint changed_by FK
        timestamptz changed_at
    }
```

### M08 Pelaksanaan Sidang, Penilaian, dan Keamanan Dokumen

```mermaid
erDiagram
    assessment_schedules ||--o{ attendance_sheets : "assessment_schedule_id"
    files ||--o{ attendance_sheets : "file_id"
    users ||--o{ attendance_sheets : "uploaded_by"
    assessment_schedules ||--o{ feedback_sheets : "assessment_schedule_id"
    ta_groups ||--o{ feedback_sheets : "ta_group_id"
    users ||--o{ feedback_sheets : "lecturer_id"
    files |o--o{ feedback_sheets : "feedback_file_id"
    assessment_schedules ||--o{ score_sheets : "assessment_schedule_id"
    users ||--o{ score_sheets : "student_id"
    users ||--o{ score_sheets : "assessor_id"
    score_sheets ||--o{ score_items : "score_sheet_id"
    assessment_components ||--o{ score_items : "assessment_component_id"
    score_sheets ||--o{ score_unlocks : "score_sheet_id"
    users ||--o{ score_unlocks : "unlocked_by"
    assessment_schedules ||--o| assessment_results : "assessment_schedule_id"
    assessment_schedules ||--o{ minutes_submissions : "assessment_schedule_id"
    files ||--o{ minutes_submissions : "file_id"
    users ||--o{ minutes_submissions : "submitted_by"
    minutes_submissions ||--o{ minutes_confirmations : "minutes_submission_id"
    users ||--o{ minutes_confirmations : "lecturer_id"
    minutes_submissions ||--o| assessment_results : "minutes_submission_id"
    users ||--o{ assessment_results : "decided_by"
    assessment_schedules ||--o| online_sessions : "assessment_schedule_id"
    users ||--o{ online_sessions : "updated_by"
    attendance_sheets {
        bigint id PK
        bigint assessment_schedule_id FK
        smallint version
        bigint file_id FK
        bigint uploaded_by FK
        timestamptz uploaded_at
    }
    feedback_sheets {
        bigint id PK
        bigint assessment_schedule_id FK
        bigint ta_group_id FK
        bigint lecturer_id FK
        varchar lecturer_role
        text content
        bigint feedback_file_id FK
        smallint version
        varchar status
        timestamptz submitted_at
    }
    score_sheets {
        bigint id PK
        bigint assessment_schedule_id FK
        bigint student_id FK
        bigint assessor_id FK
        varchar assessor_role
        varchar component
        numeric total_score
        varchar status
        timestamptz submitted_at
        jsonb decision_history
    }
    score_items {
        bigint id PK
        bigint score_sheet_id FK
        bigint assessment_component_id FK
        numeric score
    }
    score_unlocks {
        bigint id PK
        bigint score_sheet_id FK
        bigint unlocked_by FK
        text reason
        timestamptz unlocked_at
    }
    minutes_submissions {
        bigint id PK
        bigint assessment_schedule_id FK
        smallint version
        varchar minutes_number
        varchar outcome
        bigint file_id FK
        bigint submitted_by FK
        timestamptz submitted_at
    }
    minutes_confirmations {
        bigint id PK
        bigint minutes_submission_id FK
        bigint lecturer_id FK
        varchar lecturer_role
        timestamptz confirmed_at
    }
    assessment_results {
        bigint id PK
        bigint assessment_schedule_id FK
        bigint minutes_submission_id FK
        varchar outcome
        varchar minutes_number
        bigint decided_by FK
        timestamptz decided_at
        timestamptz status_sent_at
    }
    online_sessions {
        bigint id PK
        bigint assessment_schedule_id FK
        varchar meeting_url
        varchar recording_url
        bigint updated_by FK
    }
```

### M09 Revisi Pasca Sidang

```mermaid
erDiagram
    assessment_results ||--o| revisions : "assessment_result_id"
    ta_groups ||--o{ revisions : "ta_group_id"
    revisions ||--o{ revision_submissions : "revision_id"
    files ||--o{ revision_submissions : "file_id"
    users ||--o{ revision_submissions : "submitted_by"
    revision_submissions ||--o{ revision_approvals : "revision_submission_id"
    users ||--o{ revision_approvals : "lecturer_id"
    revisions ||--o{ revision_notifications : "revision_id"
    users ||--o{ revision_notifications : "recipient_id"
    revision_submissions ||--o{ revision_responses : "revision_submission_id"
    feedback_sheets ||--o{ revision_responses : "feedback_sheet_id"
    users |o--o{ revisions : "due_set_by"
    revisions {
        bigint id PK
        bigint assessment_result_id FK
        bigint ta_group_id FK
        date due_date
        bigint due_set_by FK
        timestamptz due_set_at
        varchar status
        timestamptz completed_at
        jsonb decision_history
    }
    revision_submissions {
        bigint id PK
        bigint revision_id FK
        smallint version
        bigint file_id FK
        text note
        bigint submitted_by FK
        timestamptz submitted_at
    }
    revision_approvals {
        bigint id PK
        bigint revision_submission_id FK
        bigint lecturer_id FK
        varchar lecturer_role
        varchar decision
        text note
        timestamptz decided_at
    }
    revision_notifications {
        bigint id PK
        bigint revision_id FK
        varchar type
        bigint recipient_id FK
        varchar status
        timestamptz sent_at
    }
    revision_responses {
        bigint id PK
        bigint revision_submission_id FK
        bigint feedback_sheet_id FK
        text response
    }
```

### M10 Nilai Akhir

```mermaid
erDiagram
    ta_groups ||--o{ administration_scores : "ta_group_id"
    users ||--o{ administration_scores : "student_id"
    assessment_components ||--o{ administration_scores : "assessment_component_id"
    users ||--o{ administration_scores : "entered_by"
    ta_groups ||--o{ final_grades : "ta_group_id"
    users ||--o{ final_grades : "student_id"
    academic_periods ||--o{ final_grades : "academic_period_id"
    users |o--o{ final_grades : "finalized_by"
    final_grades ||--o{ grade_appeals : "final_grade_id"
    users ||--o{ grade_appeals : "submitted_by"
    users |o--o{ grade_appeals : "decided_by"
    administration_scores {
        bigint id PK
        bigint ta_group_id FK
        bigint student_id FK
        varchar phase
        bigint assessment_component_id FK
        numeric score
        varchar note
        bigint entered_by FK
    }
    final_grades {
        bigint id PK
        bigint ta_group_id FK
        bigint student_id FK
        bigint academic_period_id FK
        varchar phase
        numeric defense_score
        numeric supervision_score
        numeric examination_score
        numeric administration_score
        numeric final_score
        varchar letter
        varchar status
        bigint finalized_by FK
        timestamptz finalized_at
        timestamptz published_at
        jsonb decision_history
    }
    grade_appeals {
        bigint id PK
        bigint final_grade_id FK
        bigint submitted_by FK
        text reason
        varchar status
        text decision_note
        bigint decided_by FK
        timestamptz decided_at
    }
```

### M11 Artefak Akhir dan Kelulusan

```mermaid
erDiagram
    ta_groups ||--o{ final_artifacts : "ta_group_id"
    users ||--o{ final_artifacts : "student_id"
    required_documents ||--o{ final_artifacts : "required_document_id"
    files |o--o{ final_artifacts : "file_id"
    users |o--o{ final_artifacts : "reviewed_by"
    ta_groups ||--o{ graduation_letters : "ta_group_id"
    users ||--o{ graduation_letters : "student_id"
    files ||--o{ graduation_letters : "file_id"
    assessment_results |o--o{ graduation_letters : "assessment_result_id"
    final_grades |o--o{ graduation_letters : "final_grade_id"
    users ||--o{ graduation_letters : "issued_by"
    ta_groups ||--o| repository_entries : "ta_group_id"
    final_artifacts {
        bigint id PK
        bigint ta_group_id FK
        bigint student_id FK
        bigint required_document_id FK
        bigint file_id FK
        varchar link_url
        smallint round
        varchar status
        text note
        bigint reviewed_by FK
        timestamptz reviewed_at
        timestamptz uploaded_at
        jsonb decision_history
    }
    graduation_letters {
        bigint id PK
        bigint ta_group_id FK
        bigint student_id FK
        varchar type
        varchar letter_number
        bigint file_id FK
        bigint assessment_result_id FK
        bigint final_grade_id FK
        boolean is_yudisium_ready
        bigint issued_by FK
        date issued_on
    }
    repository_entries {
        bigint id PK
        bigint ta_group_id FK
        varchar title
        text abstract
        smallint year
        boolean is_published
    }
```

### M12 Dashboard, Monitoring, dan Laporan

```mermaid
erDiagram
    users ||--o{ report_exports : "requested_by"
    academic_periods |o--o{ report_exports : "academic_period_id"
    study_programs |o--o{ report_exports : "study_program_id"
    files |o--o{ report_exports : "file_id"
    ta_groups ||--o{ early_warnings : "ta_group_id"
    report_exports {
        bigint id PK
        bigint requested_by FK
        varchar type
        bigint academic_period_id FK
        bigint study_program_id FK
        bigint file_id FK
        varchar status
        timestamptz finished_at
    }
    early_warnings {
        bigint id PK
        bigint ta_group_id FK
        varchar type
        text message
        timestamptz detected_at
        timestamptz resolved_at
    }
```

## 4. Kamus data

### `assessment_submissions`

Fitur `Submissions` (M06) · Kelas **PengajuanAsesmen** · UC-01, UC-05, UC-06. Pengajuan seminar/sidang satu kelompok untuk satu kegiatan asesmen tahap aktif. Pengajuan ulang setelah ditolak memakai baris yang sama (cycle bertambah); pengajuan ulang setelah keputusan Tidak Lulus Dengan Seminar Ulang membuat baris baru (attempt_no bertambah).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `stage_id` | bigint | tidak | FK→stages(id); kegiatan asesmen |
| `attempt_no` | smallint | tidak | Percobaan ke-n untuk kegiatan yang sama; mulai 1 |
| `cycle` | smallint | tidak | Siklus pengajuan; bertambah setiap pengajuan ulang setelah ditolak; mulai 1 |
| `status` | varchar(30) | tidak | CHECK: submitted, gate_failed, gate_passed, supervisor_approved, ready_to_schedule, rejected, scheduled, completed, retake_required |
| `submitted_by` | bigint | tidak | FK→users(id); mahasiswa pengaju |
| `submitted_at` | timestamptz | tidak | Waktu kirim siklus terakhir |
| `completed_at` | timestamptz | ya | Waktu kegiatan selesai |
| `decision_history` | jsonb | tidak | Riwayat aksi [{at, by, action, note, from, to}]; default '[]' (BR-23) |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id, stage_id, attempt_no)`
- `UNIQUE (ta_group_id, stage_id) WHERE status <> 'retake_required'  -- satu pengajuan hidup per kelompok per kegiatan (BR-02)`
- `CHECK (attempt_no >= 1 AND cycle >= 1)`
- `CHECK (status <> 'completed' OR completed_at IS NOT NULL)`
- `CHECK (num_nulls(due_date, due_set_by, due_set_at) IN (0, 3))`
- `(status)`
- `(stage_id)`

### `submission_files`

Fitur `Submissions` (M06) · Kelas **PengajuanAsesmen (atribut berkas)** · UC-01, UC-11. Berkas yang diunggah mahasiswa pada pengajuan (normalisasi atribut berkas). Berkas siklus lama tetap tersimpan; berkas ini yang dibuka pembimbing dan penguji (F08.1).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_submission_id` | bigint | tidak | FK→assessment_submissions(id) ON DELETE CASCADE |
| `cycle` | smallint | tidak | Siklus saat diunggah |
| `file_id` | bigint | tidak | FK→files(id) |
| `label` | varchar(150) | tidak | Jenis berkas (mis. proposal, laporan) |
| `uploaded_by` | bigint | tidak | FK→users(id) |
| `uploaded_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_submission_id, cycle, file_id)`

### `submission_gate_checks`

Fitur `Submissions` (M06) · Kelas **HasilGate** · UC-02. Hasil gate otomatis dari API kesiapan maju Modul 1 (F05.9), satu baris per pemeriksaan sehingga gate ulang tercatat.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_submission_id` | bigint | tidak | FK→assessment_submissions(id) ON DELETE CASCADE |
| `cycle` | smallint | tidak | Siklus yang diperiksa |
| `documents_complete` | boolean | tidak | Dokumen lengkap |
| `similarity_passed` | boolean | tidak | Hasil similarity lolos |
| `guidance_sufficient` | boolean | tidak | Jumlah bimbingan cukup |
| `passed` | boolean | tidak | Lolos bila ketiga syarat true |
| `source` | varchar(10) | tidak | CHECK: api, mock |
| `missing_requirements` | jsonb | tidak | Daftar syarat yang kurang; default '[]' |
| `checked_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `CHECK (passed = (documents_complete AND similarity_passed AND guidance_sufficient))`
- `UNIQUE (assessment_submission_id, cycle)`

### `submission_approvals`

Fitur `Submissions` (M06) · Kelas **LangkahApproval** · UC-03, UC-04, UC-05. Keputusan setiap langkah alur approval asesmen TA (Dosen Pembimbing lalu Koordinator TA) per siklus. Tidak ada langkah BAAF.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_submission_id` | bigint | tidak | FK→assessment_submissions(id) ON DELETE CASCADE |
| `cycle` | smallint | tidak | Siklus saat keputusan dibuat |
| `step` | varchar(20) | tidak | CHECK: supervisor, coordinator |
| `step_order` | smallint | tidak | 1 = pembimbing, 2 = Koordinator |
| `decision` | varchar(20) | tidak | CHECK: approved, rejected |
| `note` | text | ya | Wajib bila rejected (BR-05) |
| `decided_by` | bigint | tidak | FK→users(id); pembimbing kelompok atau Koordinator prodi |
| `decided_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_submission_id, cycle, step)`
- `CHECK ((step = 'supervisor' AND step_order = 1) OR (step = 'coordinator' AND step_order = 2))`
- `CHECK (decision = 'approved' OR length(btrim(coalesce(note, ''))) > 0)`
- `(decided_by)`

### `assessment_schedules`

Fitur `Scheduling` (M07) · Kelas **Jadwal** · UC-07, UC-08, UC-09. Jadwal satu pengajuan: hari (tanggal) dan jam disusun Koordinator TA; ruangan atau tautan daring ditetapkan BAAF; lalu BAAF mempublikasikan. Dewan penguji dibaca dari group_lecturers (Modul 1).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_submission_id` | bigint | tidak | FK→assessment_submissions(id); UNIQUE |
| `exam_date` | date | tidak | Tanggal pelaksanaan; nama hari diturunkan dari tanggal |
| `start_time` | time | tidak | Jam mulai |
| `end_time` | time | ya | Jam selesai (opsional) |
| `time_set_by` | bigint | tidak | FK→users(id); Koordinator TA |
| `time_set_at` | timestamptz | tidak |  |
| `room_id` | bigint | ya | FK→rooms(id); ruangan |
| `meeting_url` | varchar(500) | ya | Tautan daring |
| `venue_set_by` | bigint | ya | FK→users(id); BAAF |
| `venue_set_at` | timestamptz | ya |  |
| `status` | varchar(30) | tidak | CHECK: drafted, venue_set, published |
| `published_by` | bigint | ya | FK→users(id); BAAF |
| `published_at` | timestamptz | ya | Waktu terbit dan undangan dikirim |
| `decision_history` | jsonb | tidak | Riwayat aksi [{at, by, action, note, from, to}]; default '[]' (BR-23) |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_submission_id)`
- `CHECK (end_time IS NULL OR end_time > start_time)`
- `CHECK (status = 'drafted' OR (room_id IS NOT NULL OR meeting_url IS NOT NULL))  -- ruangan atau tautan wajib (BR-07)`
- `CHECK (status = 'drafted' OR venue_set_by IS NOT NULL)`
- `CHECK (status <> 'published' OR (published_by IS NOT NULL AND published_at IS NOT NULL))`
- `(exam_date)`
- `(status)`

### `schedule_changes`

Fitur `Scheduling` (M07) · Kelas **RiwayatJadwal** · UC-10 (Should). Riwayat penjadwalan ulang oleh BAAF: nilai lama, nilai baru, dan alasan (F07.4, Should).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) ON DELETE CASCADE |
| `previous_value` | jsonb | tidak | {exam_date, start_time, end_time, room_id, meeting_url} |
| `new_value` | jsonb | tidak | {exam_date, start_time, end_time, room_id, meeting_url} |
| `reason` | text | tidak | Alasan wajib |
| `changed_by` | bigint | tidak | FK→users(id); BAAF |
| `changed_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `CHECK (length(btrim(reason)) > 0)`
- `(assessment_schedule_id)`

### `attendance_sheets`

Fitur `Assessment` (M08) · Kelas **DaftarHadir** · UC-12. Pindaian daftar hadir yang diisi dari templat dan diunggah Ketua Sidang (Pembimbing 1). Unggah ulang menjadi versi baru; dosen kelompok melihat versi terbaru.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) ON DELETE CASCADE |
| `version` | smallint | tidak | Versi ke-n, mulai 1 |
| `file_id` | bigint | tidak | FK→files(id); PDF, JPG, atau PNG maksimal 10 MB |
| `uploaded_by` | bigint | tidak | FK→users(id); Ketua Sidang (Pembimbing 1) |
| `uploaded_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id, version)`
- `CHECK (version >= 1)`

### `feedback_sheets`

Fitur `Assessment` (M08) · Kelas **LembarMasukan** · UC-13. Lembar masukan satu dosen (pembimbing atau penguji) untuk kelompok pada satu jadwal, beserta file feedback yang menjadi sumber daftar revisi (F09.1). Unggah ulang menjadi versi baru.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `lecturer_id` | bigint | tidak | FK→users(id) |
| `lecturer_role` | varchar(30) | tidak | CHECK: supervisor_1, supervisor_2, examiner_1, examiner_2 |
| `content` | text | ya | Isi masukan |
| `feedback_file_id` | bigint | ya | FK→files(id); file feedback PDF atau DOCX |
| `version` | smallint | tidak | Versi ke-n, mulai 1 |
| `status` | varchar(20) | tidak | CHECK: draft, submitted |
| `submitted_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id, lecturer_id, version)`
- `CHECK (version >= 1)`
- `CHECK (status = 'draft' OR submitted_at IS NOT NULL)`
- `CHECK (status = 'draft' OR content IS NOT NULL OR feedback_file_id IS NOT NULL)`

### `score_sheets`

Fitur `Assessment` (M08) · Kelas **Penilaian** · UC-14, UC-15, UC-17, UC-18, UC-19. Nilai satu penilai untuk satu mahasiswa: rubrik sidang (F08.4), proses pembimbingan (F08.7), atau proses pengujian (F08.8). Terkunci saat dikirim (F08.9); tanpa hash.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) |
| `student_id` | bigint | tidak | FK→users(id) |
| `assessor_id` | bigint | tidak | FK→users(id) |
| `assessor_role` | varchar(30) | tidak | CHECK: supervisor_1, supervisor_2, examiner_1, examiner_2 |
| `component` | varchar(20) | tidak | CHECK: defense (SIDANG), supervision (PEMBIMBINGAN), examination (PENGUJIAN) |
| `total_score` | numeric(6,3) | ya | Dihitung sistem dari score_items dan bobot konfigurasi (F08.5) |
| `status` | varchar(20) | tidak | CHECK: draft, locked, unlocked |
| `submitted_at` | timestamptz | ya | Waktu kirim terakhir |
| `decision_history` | jsonb | tidak | Riwayat aksi [{at, by, action, note, from, to}]; default '[]' (BR-23) |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id, student_id, assessor_id, component)`
- `CHECK (status = 'draft' OR submitted_at IS NOT NULL)`
- `CHECK (component <> 'supervision' OR assessor_role IN ('supervisor_1','supervisor_2'))`
- `CHECK (component <> 'examination' OR assessor_role IN ('examiner_1','examiner_2'))`
- `(assessor_id, status)`

### `score_items`

Fitur `Assessment` (M08) · Kelas **DetailNilai** · UC-14, UC-17, UC-18. Skor per komponen rubrik dari konfigurasi prodi (assessment_components).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `score_sheet_id` | bigint | tidak | FK→score_sheets(id) ON DELETE CASCADE |
| `assessment_component_id` | bigint | tidak | FK→assessment_components(id) |
| `score` | numeric(5,2) | ya | Boleh kosong selama draf; rentang divalidasi terhadap min_score–max_score rubrik |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (score_sheet_id, assessment_component_id)`
- `CHECK (score IS NULL OR score >= 0)`

### `score_unlocks`

Fitur `Assessment` (M08) · Kelas **RiwayatBukaKunci** · UC-19. Pembukaan kunci nilai oleh Koordinator TA beserta alasan wajib.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `score_sheet_id` | bigint | tidak | FK→score_sheets(id) ON DELETE CASCADE |
| `unlocked_by` | bigint | tidak | FK→users(id); Koordinator TA |
| `reason` | text | tidak | Alasan wajib |
| `unlocked_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `CHECK (length(btrim(reason)) > 0)`
- `(score_sheet_id)`

### `minutes_submissions`

Fitur `Assessment` (M08) · Kelas **BeritaAcara** · UC-16. Berita acara yang diunggah Ketua Sidang beserta nomor dan keputusan yang dipilih. Unggah ulang menjadi versi baru dan hanya diperbolehkan sebelum konfirmasi lengkap; konfirmasi versi lama tidak berlaku.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) |
| `version` | smallint | tidak | Versi ke-n, mulai 1 |
| `minutes_number` | varchar(80) | tidak | Nomor berita acara, diisi manual |
| `outcome` | varchar(40) | tidak | CHECK: passed_without_revision, passed_with_revision, failed_retake |
| `file_id` | bigint | tidak | FK→files(id); PDF maksimal 10 MB |
| `submitted_by` | bigint | tidak | FK→users(id); Ketua Sidang (Pembimbing 1) |
| `submitted_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id, version)`
- `CHECK (version >= 1)`
- `CHECK (length(btrim(minutes_number)) > 0)`

### `minutes_confirmations`

Fitur `Assessment` (M08) · Kelas **KonfirmasiBeritaAcara** · UC-16. Konfirmasi Pembimbing 2 dan para penguji atas satu versi berita acara. Tidak ada penolakan di sistem.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `minutes_submission_id` | bigint | tidak | FK→minutes_submissions(id) ON DELETE CASCADE |
| `lecturer_id` | bigint | tidak | FK→users(id) |
| `lecturer_role` | varchar(30) | tidak | CHECK: supervisor_2, examiner_1, examiner_2 |
| `confirmed_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (minutes_submission_id, lecturer_id)`

### `assessment_results`

Fitur `Assessment` (M08) · Kelas **HasilAsesmen** · UC-16. Hasil resmi satu jadwal, dibuat saat versi terbaru berita acara sudah dikonfirmasi seluruh dosen. Status hasil dibaca Modul 1 tanpa nilai (PB-B55).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id); UNIQUE |
| `minutes_submission_id` | bigint | tidak | FK→minutes_submissions(id); UNIQUE; versi yang dikonfirmasi lengkap |
| `outcome` | varchar(40) | tidak | CHECK: passed_without_revision, passed_with_revision, failed_retake |
| `minutes_number` | varchar(80) | tidak | Nomor berita acara; UNIQUE |
| `decided_by` | bigint | tidak | FK→users(id); Ketua Sidang (Pembimbing 1) |
| `decided_at` | timestamptz | tidak | Waktu konfirmasi lengkap |
| `status_sent_at` | timestamptz | ya | Waktu status hasil dikirim ke Modul 1 |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id)`
- `UNIQUE (minutes_submission_id)`
- `UNIQUE (minutes_number)`
- `(outcome)`

### `online_sessions`

Fitur `Assessment` (M08) · Kelas **SidangDaring** · UC-20 (dihapus). Tautan rapat dan rekaman sidang daring. Fitur F08.10 dihapus dari lingkup (PRD v2.2, 9 Des 2026); tabel dipertahankan karena tampilan tautan Zoom masih memakainya.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id); UNIQUE |
| `meeting_url` | varchar(500) | tidak | Tautan rapat |
| `recording_url` | varchar(500) | ya | Tautan rekaman, diisi setelah sidang |
| `updated_by` | bigint | tidak | FK→users(id); BAAF |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id)`

### `revisions`

Fitur `Revisions` (M09) · Kelas **DaftarRevisi** · UC-21, UC-24. Daftar revisi wajib kelompok setelah keputusan Lulus Dengan Perbaikan. Isinya adalah file feedback pada feedback_sheets jadwal yang sama. Tenggat ditetapkan dan dapat diubah Ketua Sidang; riwayat perubahannya di decision_history.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_result_id` | bigint | tidak | FK→assessment_results(id); UNIQUE |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `due_date` | date | ya | Kosong sampai ditetapkan; tidak lebih awal dari tanggal pelaksanaan (layanan) |
| `due_set_by` | bigint | ya | FK→users(id); Ketua Sidang (Pembimbing 1) |
| `due_set_at` | timestamptz | ya | Waktu tenggat terakhir ditetapkan |
| `status` | varchar(20) | tidak | CHECK: in_progress, returned, completed |
| `completed_at` | timestamptz | ya |  |
| `decision_history` | jsonb | tidak | Riwayat aksi [{at, by, action, note, from, to}]; default '[]' (BR-23) |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_result_id)`
- `CHECK (status <> 'completed' OR completed_at IS NOT NULL)`
- `(status, due_date)`

### `revision_submissions`

Fitur `Revisions` (M09) · Kelas **DokumenRevisi** · UC-22. Dokumen revisi berversi beserta catatan umum opsional; tanggapan per lembar masukan ada di revision_responses. Versi lama tetap tersimpan.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `revision_id` | bigint | tidak | FK→revisions(id) ON DELETE CASCADE |
| `version` | smallint | tidak | Versi ke-n, mulai 1 |
| `file_id` | bigint | tidak | FK→files(id); PDF maksimal 10 MB |
| `note` | text | ya | Catatan umum mahasiswa (opsional) |
| `submitted_by` | bigint | tidak | FK→users(id) |
| `submitted_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (revision_id, version)`

### `revision_responses`

Fitur `Revisions` (M09) · Kelas **TanggapanRevisi** · UC-22. Tanggapan mahasiswa untuk setiap lembar masukan pada satu versi dokumen revisi.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `revision_submission_id` | bigint | tidak | FK→revision_submissions(id) ON DELETE CASCADE |
| `feedback_sheet_id` | bigint | tidak | FK→feedback_sheets(id); versi lembar yang ditanggapi |
| `response` | text | tidak | Tanggapan wajib |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (revision_submission_id, feedback_sheet_id)`
- `CHECK (length(btrim(response)) > 0)`

### `revision_approvals`

Fitur `Revisions` (M09) · Kelas **PersetujuanRevisi** · UC-23. Keputusan setiap penguji dan pembimbing atas satu versi dokumen revisi (pengganti Formulir Revisi/Perbaikan).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `revision_submission_id` | bigint | tidak | FK→revision_submissions(id) ON DELETE CASCADE |
| `lecturer_id` | bigint | tidak | FK→users(id) |
| `lecturer_role` | varchar(30) | tidak | CHECK: supervisor_1, supervisor_2, examiner_1, examiner_2 |
| `decision` | varchar(20) | tidak | CHECK: approved, returned |
| `note` | text | ya | Wajib bila returned |
| `decided_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (revision_submission_id, lecturer_id)`
- `CHECK (decision = 'approved' OR length(btrim(coalesce(note, ''))) > 0)`

### `revision_notifications`

Fitur `Revisions` (M09) · Kelas **NotifikasiTenggat** · UC-24. Pengingat tenggat ke mahasiswa dan eskalasi ke Ketua Sidang yang dikirim penjadwal waktu lewat layanan notifikasi Modul 1 (F00.7).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `revision_id` | bigint | tidak | FK→revisions(id) ON DELETE CASCADE |
| `type` | varchar(20) | tidak | CHECK: reminder, escalation |
| `recipient_id` | bigint | tidak | FK→users(id); mahasiswa (reminder) atau Ketua Sidang (escalation) |
| `status` | varchar(20) | tidak | CHECK: sent, failed; failed dicoba lagi pada pemeriksaan berikutnya |
| `sent_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (revision_id, type, recipient_id) WHERE status = 'sent'  -- tidak mengirim ganda`
- `(status)`

### `administration_scores`

Fitur `FinalGrades` (M10) · Kelas **NilaiAdministrasi** · UC-26. Nilai administrasi per mahasiswa per fase per komponen rubrik administrasi, diinput Koordinator TA. Dapat diubah sampai nilai akhir difinalisasi.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `student_id` | bigint | tidak | FK→users(id) |
| `phase` | varchar(10) | tidak | CHECK: ta_1, ta_2 |
| `assessment_component_id` | bigint | tidak | FK→assessment_components(id); komponen rubrik administrasi |
| `score` | numeric(5,2) | tidak | Divalidasi terhadap rentang rubrik |
| `note` | varchar(500) | ya | Catatan alasan (opsional) dari Koordinator TA, mengikuti desain Figma M10 (migrasi `019`, 7 Des 2026) |
| `entered_by` | bigint | tidak | FK→users(id); Koordinator TA |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (student_id, phase, assessment_component_id)`
- `CHECK (score >= 0)`

### `final_grades`

Fitur `FinalGrades` (M10) · Kelas **NilaiAkhir** · UC-27, UC-28, UC-29, UC-30. Rekap nilai akhir fase TA-I atau TA-II sesuai bobot konfigurasi prodi, huruf dari grade_scales, finalisasi dan publikasi oleh Koordinator. Tanpa hash.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `student_id` | bigint | tidak | FK→users(id) |
| `academic_period_id` | bigint | tidak | FK→academic_periods(id) |
| `phase` | varchar(10) | tidak | CHECK: ta_1, ta_2 |
| `defense_score` | numeric(6,3) | ya | Rincian: komponen sidang |
| `supervision_score` | numeric(6,3) | ya | Rincian: komponen pembimbingan |
| `examination_score` | numeric(6,3) | ya | Rincian: komponen pengujian (baru, F08.8) |
| `administration_score` | numeric(6,3) | ya | Rincian: komponen administrasi |
| `final_score` | numeric(6,3) | ya | Nilai akhir angka |
| `letter` | varchar(2) | ya | Huruf dari grade_scales prodi |
| `status` | varchar(20) | tidak | CHECK: draft, finalized, published |
| `finalized_by` | bigint | ya | FK→users(id); Koordinator TA |
| `finalized_at` | timestamptz | ya |  |
| `published_at` | timestamptz | ya |  |
| `decision_history` | jsonb | tidak | Riwayat aksi [{at, by, action, note, from, to}]; default '[]' (BR-23) |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (student_id, phase)`
- `CHECK (status = 'draft' OR (final_score IS NOT NULL AND letter IS NOT NULL AND finalized_at IS NOT NULL))`
- `CHECK (status <> 'published' OR published_at IS NOT NULL)`
- `(academic_period_id, status)`

### `grade_appeals`

Fitur `FinalGrades` (M10) · Kelas **SanggahanNilai** · UC-31 (Should). Sanggahan mahasiswa atas nilai yang dipublikasikan dan keputusan Koordinator (F10.6, Should).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `final_grade_id` | bigint | tidak | FK→final_grades(id) |
| `submitted_by` | bigint | tidak | FK→users(id); mahasiswa |
| `reason` | text | tidak | Alasan wajib |
| `status` | varchar(20) | tidak | CHECK: pending, accepted, rejected |
| `decision_note` | text | ya | Catatan Koordinator |
| `decided_by` | bigint | ya | FK→users(id); Koordinator TA |
| `decided_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `CHECK (length(btrim(reason)) > 0)`
- `CHECK (status = 'pending' OR (decided_by IS NOT NULL AND length(btrim(coalesce(decision_note, ''))) > 0))`

### `final_artifacts`

Fitur `Graduation` (M11) · Kelas **ArtefakAkhir** · UC-32, UC-33. Artefak akhir per item checklist prodi yang diunggah mahasiswa dan disetujui atau dikembalikan pembimbing. Tidak ada verifikasi BAAF.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `student_id` | bigint | tidak | FK→users(id) |
| `required_document_id` | bigint | tidak | FK→required_documents(id); item checklist |
| `file_id` | bigint | ya | FK→files(id) |
| `link_url` | varchar(500) | ya | Untuk item berupa tautan |
| `round` | smallint | tidak | Putaran unggah; mulai 1 |
| `status` | varchar(20) | tidak | CHECK: uploaded, approved, returned |
| `note` | text | ya | Catatan pembimbing; wajib bila returned |
| `reviewed_by` | bigint | ya | FK→users(id); pembimbing |
| `reviewed_at` | timestamptz | ya |  |
| `uploaded_at` | timestamptz | tidak |  |
| `decision_history` | jsonb | tidak | Riwayat aksi [{at, by, action, note, from, to}]; default '[]' (BR-23) |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (student_id, required_document_id)`
- `CHECK (file_id IS NOT NULL OR link_url IS NOT NULL)`
- `CHECK (status <> 'returned' OR length(btrim(coalesce(note, ''))) > 0)`
- `CHECK (status = 'uploaded' OR reviewed_by IS NOT NULL)`
- `(status)`

### `graduation_letters`

Fitur `Graduation` (M11) · Kelas **SuratKelulusan** · UC-34, UC-35. STMS dan SKL per mahasiswa yang diterbitkan BAAF sebagai PDF bernomor (F00.8 Modul 1). SKL sekaligus menandai siap yudisium.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `student_id` | bigint | tidak | FK→users(id) |
| `type` | varchar(10) | tidak | CHECK: stms, skl |
| `letter_number` | varchar(80) | tidak | Nomor surat; UNIQUE |
| `file_id` | bigint | tidak | FK→files(id); PDF surat |
| `assessment_result_id` | bigint | ya | FK→assessment_results(id); syarat STMS (Sidang TA-II minimal Lulus Dengan Perbaikan) |
| `final_grade_id` | bigint | ya | FK→final_grades(id); syarat SKL (nilai final dipublikasikan) |
| `is_yudisium_ready` | boolean | tidak | Default false; true hanya untuk SKL |
| `issued_by` | bigint | tidak | FK→users(id); BAAF |
| `issued_on` | date | tidak | Tanggal terbit |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (student_id, type)`
- `UNIQUE (letter_number)`
- `CHECK (type <> 'stms' OR assessment_result_id IS NOT NULL)`
- `CHECK (type <> 'skl' OR final_grade_id IS NOT NULL)`
- `CHECK (NOT is_yudisium_ready OR type = 'skl')`

### `repository_entries`

Fitur `Graduation` (M11) · Kelas **RepositoriTA** · UC-36 (Should). Judul dan abstrak TA yang dapat dicari pengguna yang login (F11.5, Should); tanpa data nilai.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id); UNIQUE |
| `title` | varchar(300) | tidak |  |
| `abstract` | text | tidak |  |
| `year` | smallint | tidak |  |
| `is_published` | boolean | tidak | Default false |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id)`
- `GIN (to_tsvector('simple', title || ' ' || abstract))  -- pencarian`

### `report_exports`

Fitur `Progress` (M12) · Kelas **EksporRekap** · UC-40, UC-30. Log ekspor Excel: rekap TA dan SK oleh BAAF tanpa kolom nilai (F12.4) dan ekspor nilai oleh Koordinator (F10.5). Hak per jenis dijaga Policy.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `requested_by` | bigint | tidak | FK→users(id) |
| `type` | varchar(20) | tidak | CHECK: ta_recap_sk (BAAF), final_grades (Koordinator) |
| `academic_period_id` | bigint | ya | FK→academic_periods(id); filter periode |
| `study_program_id` | bigint | ya | FK→study_programs(id); filter prodi |
| `file_id` | bigint | ya | FK→files(id); hasil .xlsx |
| `status` | varchar(20) | tidak | CHECK: queued, done, failed |
| `finished_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `(requested_by, created_at)`

### `early_warnings`

Fitur `Progress` (M12) · Kelas **PeringatanDini** · UC-41 (Should). Peringatan dini kelompok tertinggal timeline atau kurang bimbingan, dihitung penjadwal waktu (F12.5, Should).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `type` | varchar(30) | tidak | CHECK: behind_timeline, low_guidance |
| `message` | text | tidak |  |
| `detected_at` | timestamptz | tidak |  |
| `resolved_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id, type) WHERE resolved_at IS NULL  -- satu peringatan aktif per jenis`

### View dashboard dan statistik (M12)

Kelas «view» pada Class Diagram tidak menyimpan data sendiri; diwujudkan sebagai view basis data (atau query Service) di atas tabel Modul 2 dan data Modul 1 lewat kontrak.

| View | Kelas | Use case | Isi | Sumber |
|---|---|---|---|---|
| `v_student_dashboard` | DashboardMahasiswa | UC-37 | Per mahasiswa: kegiatan dan status pengajuan, jadwal terbit, langkah berikutnya, dan nilai hanya bila final_grades.status = 'published'. | assessment_submissions, assessment_schedules, assessment_results, revisions, final_grades, graduation_letters |
| `v_lecturer_dashboard` | DashboardDosen | UC-38 | Per dosen: kelompok bimbingan dan kelompok yang diuji (terpisah per peran dari group_lecturers), approval menunggu, jadwal terdekat. | group_lecturers, assessment_submissions, submission_approvals, assessment_schedules, revision_submissions |
| `v_coordinator_progress` | DashboardKoordinator | UC-39 | Per kelompok dan tahap untuk prodi Koordinator: status terakhir dan penanda terlambat (data timeline dan bimbingan dari API Modul 1). | ta_groups, assessment_submissions, assessment_schedules, revisions, early_warnings |
| `v_ta_statistics` | StatistikTA | UC-42 (Should) | Agregat jumlah kelompok, kelulusan, dan keterlambatan per prodi dan periode. | ta_groups, assessment_results, graduation_letters, early_warnings |

## 5. Aturan integritas

| Aturan | Implementasi | Rujukan |
|---|---|---|
| Satu pengajuan hidup per kelompok per kegiatan | `assessment_submissions` UNIQUE (ta_group_id, stage_id) WHERE status <> 'retake_required' | BR-02, F06.1 |
| Pengajuan ulang setelah Tidak Lulus Dengan Seminar Ulang | Baris baru dengan `attempt_no` + 1; baris lama berstatus `retake_required` (layanan) | BR-13, F08.6 |
| Gate tiga syarat | `submission_gate_checks` CHECK passed = dokumen ∧ similarity ∧ bimbingan; satu hasil per siklus | BR-03, F06.2 |
| Alur approval tanpa BAAF | `submission_approvals.step` CHECK hanya supervisor, coordinator; urutan tetap | BR-04, F06.3, F06.4 |
| Penolakan wajib bercatatan | CHECK pada `submission_approvals`, `revision_approvals`, `final_artifacts` | BR-05, F06.5, F09.3, F11.2 |
| Jadwal satu per pengajuan | `assessment_schedules` UNIQUE (assessment_submission_id) | BR-06 |
| Ruangan atau tautan wajib sebelum publikasi | CHECK status <> 'drafted' → room_id atau meeting_url terisi; published butuh published_by dan published_at | BR-07, F07.2, F07.3 |
| Jadwal hanya setelah approval Koordinator dan dewan penguji tersedia | Layanan memeriksa status `ready_to_schedule` dan data dewan dari Modul 1 | BR-06, F07.1 |
| Penjadwalan ulang beralasan | `schedule_changes` CHECK reason tidak kosong | F07.4 |
| Daftar hadir dan berita acara hanya Ketua Sidang | `uploaded_by`/`submitted_by` harus Pembimbing 1 kelompok (Policy, layanan) | BR-09, F08.2, F08.6 |
| Lembar masukan per dosen per kelompok | `feedback_sheets` UNIQUE (assessment_schedule_id, lecturer_id, version) | BR-10, F08.3 |
| Rubrik pembimbingan hanya pembimbing; rubrik pengujian hanya penguji | CHECK pada `score_sheets.component` dan `assessor_role` | F08.7, F08.8 |
| Skor sesuai rentang rubrik | CHECK score ≥ 0; batas atas dari `assessment_components.max_score` (layanan) | BR-11, F08.4, F10.1 |
| Nilai terkunci setelah dikirim | `score_sheets.status` locked; pembukaan hanya lewat `score_unlocks` dengan alasan tidak kosong oleh Koordinator (Policy) | BR-14, F08.9 |
| Tiga kategori keputusan | `assessment_results.outcome` CHECK tiga nilai | BR-13, F08.6 |
| Nomor berita acara unik | `assessment_results` UNIQUE (minutes_number); layanan menolak nomor yang dipakai jadwal lain | BR-26 |
| Berita acara berlaku setelah dikonfirmasi lengkap | `minutes_confirmations` UNIQUE (minutes_submission_id, lecturer_id); layanan membuat `assessment_results` setelah semua dosen mengonfirmasi dan menolak unggah ulang sesudahnya | BR-26, F08.6 |
| Daftar revisi hanya untuk Lulus Dengan Perbaikan | `revisions` UNIQUE (assessment_result_id); layanan menolak bila outcome bukan passed_with_revision | BR-13, F09.1 |
| Revisi berversi dengan tanggapan per lembar | `revision_submissions` UNIQUE (revision_id, version); `revision_responses` UNIQUE (revision_submission_id, feedback_sheet_id); layanan memeriksa semua lembar ditanggapi | BR-15, F09.2 |
| Tenggat ditetapkan Ketua Sidang | `revisions` due_date, due_set_by, due_set_at terisi bersama; tanggal minimal dan pelaku diperiksa layanan | BR-16, F09.4 |
| Revisi selesai bila semua penguji dan pembimbing setuju | `revision_approvals` UNIQUE (revision_submission_id, lecturer_id); layanan memeriksa semua dosen kelompok approved | BR-15, F09.3 |
| Pengingat dan eskalasi tidak ganda | `revision_notifications` UNIQUE (revision_id, type, recipient_id) WHERE status = 'sent' | BR-16, F09.4 |
| Nilai akhir satu per fase | `final_grades` UNIQUE (student_id, phase); finalized butuh nilai, huruf, waktu | BR-17, F10.2, F10.4 |
| Finalisasi hanya bila semua nilai terkunci dan nilai administrasi terisi | Layanan memeriksa `score_sheets.status` dan `administration_scores` | BR-17, F10.4 |
| BAAF tidak melihat nilai | Policy menolak akses BAAF ke `score_sheets`, `administration_scores`, `final_grades`, dan `report_exports` jenis final_grades | BR-18, F10.5, F12.4 |
| Artefak hanya disetujui pembimbing | `final_artifacts.status` tanpa langkah BAAF; reviewed_by wajib setelah ditinjau | BR-19, F11.2 |
| Syarat STMS | `graduation_letters` CHECK stms butuh assessment_result_id; layanan memeriksa Sidang TA-II dan outcome ≠ failed_retake | BR-20, F11.3 |
| Syarat SKL dan siap yudisium | CHECK skl butuh final_grade_id; is_yudisium_ready hanya untuk skl; layanan memeriksa artefak disetujui dan nilai published | BR-21, F11.4 |
| Satu surat per jenis per mahasiswa | `graduation_letters` UNIQUE (student_id, type), UNIQUE (letter_number) | F11.3, F11.4 |
| Satu peringatan aktif per jenis | `early_warnings` UNIQUE (ta_group_id, type) WHERE resolved_at IS NULL | F12.5 |

## 6. Status

| Kolom | Transisi |
|---|---|
| `assessment_submissions.status` | submitted → gate_failed (kirim ulang → submitted) atau gate_passed → supervisor_approved → ready_to_schedule → scheduled → completed; rejected dari langkah pembimbing atau Koordinator (pengajuan ulang → submitted, cycle + 1); scheduled → retake_required bila keputusan Tidak Lulus Dengan Seminar Ulang |
| `assessment_schedules.status` | drafted (Koordinator) → venue_set (BAAF) → published (BAAF) |
| `score_sheets.status` | draft → locked (dikirim) → unlocked (Koordinator, beralasan) → locked |
| `revisions.status` | in_progress → returned (ada dosen mengembalikan) → in_progress (versi baru) … → completed |
| `minutes_submissions` (tanpa kolom status) | menunggu konfirmasi → lengkap (terbentuk `assessment_results`) atau diganti versi baru |
| `final_grades.status` | draft → finalized → published |
| `grade_appeals.status` | pending → accepted/rejected (Koordinator) |
| `final_artifacts.status` | uploaded → approved/returned (pembimbing); returned → uploaded (round + 1) |
| `report_exports.status` | queued → done/failed |

## 7. Integrasi dengan Modul 1

| Kontrak | Data |
|---|---|
| `ReadinessService` (API F05.9) | Mengisi `submission_gate_checks` (source api atau mock) |
| `ConfigurationReader` | `assessment_components` (rubrik sidang, pembimbingan, pengujian, administrasi), `grade_scales`, `required_documents` |
| `GroupAccessGate`, `ExaminerAssignmentReader` | `group_lecturers`: Pembimbing 1 (Ketua Sidang), Pembimbing 2, penguji; dipakai Policy dan jadwal |
| `TimelineReader` (API F01.3) | Tahap aktif dan keterlambatan |
| `RoomReader` | `rooms` untuk `assessment_schedules.room_id` |
| `FileStorageService`, `PdfGenerator` (F00.8) | `files` untuk berkas pengajuan, daftar hadir, berita acara, file feedback, revisi, artefak, STMS, SKL, ekspor; PDF bernomor hanya STMS dan SKL |
| `NotificationService` (F00.7) | Undangan jadwal, permintaan konfirmasi berita acara, penetapan tenggat, pengingat dan eskalasi revisi, notifikasi BAAF setelah artefak disetujui |
| `AssessmentStatusProvider` (disediakan Kelompok 5) | `assessment_submissions.status` + `assessment_results.outcome` per kegiatan, tanpa data nilai (PB-B55) |

## 8. Yang perlu disepakati

| Hal | Usulan ERD v2.1 | Pemutus |
|---|---|---|
| Tempat penyimpanan templat | Menambah jenis pada `form_templates` Modul 1 (saat ini hanya `mom`, `la`, `spm_sempro`); alternatif tabel milik Modul 2 | Kelompok 4 + 5 |
| Lembar masukan dan revisi pada TA-I/TA-II | Struktur tabel mendukung keempat kegiatan; berlaku atau tidaknya diatur layanan | Tim Kelompok 5 |
| Nama dan struktur tabel Modul 1 yang dirujuk | Mengikuti nama ERD v1.1 (`users`, `ta_groups`, `stages`, `group_lecturers`, `assessment_components`, `grade_scales`, `required_documents`, `rooms`, `files`, `study_programs`, `academic_periods`) | Kelompok 4 |
| Jenis rubrik `examination` di konfigurasi | `assessment_components.type` perlu nilai baru untuk penilaian proses pengujian (F08.8) beserta bobotnya | Kelompok 4 + Koordinator TA |
| Keputusan hasil per kelompok atau per mahasiswa | Mengikuti Class Diagram: satu keputusan per jadwal (kelompok). Bila keputusan berbeda per anggota, tambah tabel anak per mahasiswa | Klien + Koordinator |
| Artefak per mahasiswa atau per kelompok | Mengikuti Class Diagram: per mahasiswa (`student_id`). Bila artefak dikumpulkan per kelompok, ganti UNIQUE menjadi (ta_group_id, required_document_id) | Koordinator TA |
| Penjadwalan ulang oleh BAAF | `schedule_changes` menyimpan tanggal, jam, ruangan, dan tautan; perlu dipastikan apakah BAAF boleh mengubah tanggal dan jam | Klien + Koordinator |
| Arti "SK" pada ekspor F12.4 | `report_exports.type = 'ta_recap_sk'`; isi kolom menunggu kepastian arti SK | Klien |
| Hak akses Koordinator (v7) | Tidak dibuat di Modul 2; bila diperlukan, tabel berada di Modul 1 | Kelompok 4 + 5 |
| Kolom terenkripsi | Usulan encrypted cast untuk kolom berisi data pribadi bila ada (cakupan Kripto perlu dikonfirmasi) | Dosen Kriptografi |

## 9. Verifikasi

Pemeriksaan v2.1 (5 Desember 2026), dengan skrip atas berkas DBML dan Markdown:

- 39 tabel (28 Modul 2 + 11 Modul 1)
- 87 Ref (80 FK Modul 2 + 7 antartabel Modul 1) merujuk tabel dan kolom yang ada
- setiap tabel Modul 2 punya diagram mermaid dan kamus data dengan kolom yang sama dengan DBML

Pemetaan kelas dan atribut ke Class Diagram diverifikasi pada v2.0. Tiga kelas tambahan v2.1 (BeritaAcara, KonfirmasiBeritaAcara, TanggapanRevisi) dan penghapusan PerpanjanganTenggat belum tercermin di Class Diagram.

## 10. Riwayat Perubahan

| Versi | Tanggal | Perubahan |
|---|---|---|
| 1.0 | 3 Des 2026 | Versi awal dari SRS rev6 dan ERD v1.8 repo |
| 1.1 | 3 Des 2026 | Prototipe v7: sesi ulang, formulir isian berversi, berita acara, respon per lembar, hak akses Koordinator (32 tabel) |
| 2.0 | 4 Des 2026 | Disesuaikan dengan pembagian modul baru dan Class Diagram v2.0: 26 tabel + 4 view; 15 tabel lama dihapus atau digabung, 9 tabel baru; tanda tangan digital, hash, sesi ulang, bentrok jadwal, verifikasi BAAF, dan arsip dikeluarkan; komponen penilaian proses pengujian ditambahkan; disertai file DBML |
| 2.1 | 5 Des 2026 | Mengikuti PRD v2.1: daftar hadir sebagai unggahan berversi, berita acara beserta konfirmasi dosen, tanggapan revisi per lembar masukan, tenggat ditetapkan Ketua Sidang; `revision_extensions` dihapus; 28 tabel + 4 view, 80 FK |
