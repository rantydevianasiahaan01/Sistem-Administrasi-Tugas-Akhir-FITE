# ERD Modul 2 — Sistem Administrasi TA Paperless FITE (Kelompok 5)

> **Versi:** 1.1 (3 Desember 2026) · **DBMS:** PostgreSQL 17 · **Status:** draf untuk ditinjau Kelompok 4 (K5-A9)
> **Sumber:** SRS Modul 2 rev7 v2.3, Prototipe Interaktif Terintegrasi Modul 1 + Modul 2 v7
> **Cakupan:** 32 tabel, 93 relasi FK, merujuk 12 tabel Modul 1

## Perubahan v1.1 (prototipe v6 → v7)

| Perubahan | Tabel |
|---|---|
| Riwayat sesi dan sesi ulang setelah Tidak Lulus (semua kegiatan asesmen) | baru `assessment_sessions`; `assessment_submissions` kini per sesi (`assessment_session_id`), status `follow_up` → `failed` |
| Daftar hadir diisi di sistem (bukan unggah), berversi | `assessment_attendances` diganti `attendance_sheets` + `attendance_entries` |
| Lembar feedback per kelompok dari 4 dosen (Penguji 1, Penguji 2, Pembimbing 1, Pembimbing 2), berversi | `feedback_sheets` direvisi (tanpa `student_id`, `assessor_role` 4 nilai, `version`, `is_current`, `general_note`) |
| Berita acara diisi di sistem oleh Ketua Sidang (Pembimbing 1), berversi; hasil lulus dibawa ke sesi ulang | baru `assessment_minutes`; `assessment_results` kini per versi berita acara + `carried_over` |
| Respon mahasiswa per lembar feedback | baru `revision_sheet_responses` |
| Rantai approval tanpa langkah BAAF untuk S1IF (dapat diaktifkan per prodi) | catatan pada `assessment_submissions`, `submission_approvals` |
| Hak akses Koordinator TA dapat diberikan ke Dosen/Admin SDI/BAA | usulan tabel Modul 1 `coordinator_access_grants` (perlu persetujuan K4); `decision_history` mencatat `acting_as`/`grant_id` |
| Kalender F12.7 ditunda | tidak ada tabel |

## 1. Konvensi

| Aspek | Ketentuan |
|---|---|
| DBMS | PostgreSQL 17 (keputusan repo, 30 November 2026). |
| Penamaan | Tabel dan kolom bahasa Inggris, snake_case; nama tabel jamak. |
| Kunci | id bigint GENERATED ALWAYS AS IDENTITY; FK biasa (tidak polimorfik). |
| Status/enum | varchar(30) + CHECK, bukan tipe ENUM. |
| Waktu | timestamptz disimpan UTC, ditampilkan WIB; created_at/updated_at di setiap tabel. |
| Riwayat | Kolom decision_history jsonb pada entitas utama; tidak ada tabel audit terpusat. Entri memuat acting_as dan grant_id bila aksi Koordinator dilakukan lewat hak akses (v7). |
| Versi isian (v7) | Formulir yang diisi di sistem (daftar hadir, lembar feedback, berita acara) disimpan sebagai baris berversi + is_current; versi lama tidak dihapus. PDF dibangkitkan dari data, bukan diunggah. |
| Sesi (v7) | Setiap kegiatan asesmen per kelompok terdiri atas satu atau lebih sesi (assessment_sessions). Sesi gagal tetap tersimpan; sesi ulang dibuka Koordinator TA. |
| Berkas | file_id merujuk tabel files milik Modul 1 (fitur Files); unduh lewat FileAccessResolver Modul 2. |
| Satu yang aktif | Partial unique index dan CHECK; pelanggaran dipetakan ke HTTP 409 (23505) dan 422 (23514). |
| Migrasi | Ditulis Kelompok 4 di proyek schema/ (Node.js + Sequelize). DDL di lampiran hanya referensi. |
| Akses Modul 1 | Modul 2 tidak membaca/menulis tabel Modul 1 langsung; memakai kontrak App\Contracts\Modul1. FK ke tabel Modul 1 hanya menjaga integritas. |

## 2. Tabel per fitur

| Fitur | Sub-modul | Tabel |
|---|---|---|
| `Submissions` | M06 | `assessment_sessions`, `assessment_submissions`, `submission_approvals`, `submission_file_marks` |
| `Scheduling` | M07 | `assessment_schedules`, `schedule_participants`, `schedule_changes` |
| `Assessment` | M08 | `attendance_sheets`, `attendance_entries`, `feedback_sheets`, `feedback_points`, `score_sheets`, `score_items`, `assessment_minutes`, `assessment_results` |
| `Signatures` | F00.9 | `official_documents`, `document_endorsements`, `signing_keys` |
| `Revisions` | M09 | `revisions`, `revision_items`, `revision_sheet_responses`, `revision_submissions`, `revision_approvals` |
| `FinalGrades` | M10 | `administration_scores`, `final_grades` |
| `Graduation` | M11 | `final_artifacts`, `graduation_statuses`, `archive_handovers`, `repository_entries` |
| `Progress` | M12 | `early_warnings`, `report_exports` |
| `AccessGrants` | M01* | `coordinator_access_grants` |

## 3. Diagram per domain

### M06 Pengajuan & Sesi

```mermaid
erDiagram
    ta_groups ||--o{ assessment_sessions : "ta_group_id"
    ta_groups ||--o{ assessment_sessions : "study_program_id"
    stages ||--o{ assessment_sessions : "stage_id"
    assessment_sessions ||--o{ assessment_sessions : "previous_session_id"
    ta_groups ||--o{ assessment_submissions : "ta_group_id"
    ta_groups ||--o{ assessment_submissions : "study_program_id"
    stages ||--o{ assessment_submissions : "stage_id"
    assessment_sessions ||--o{ assessment_submissions : "assessment_session_id"
    assessment_submissions ||--o{ submission_approvals : "assessment_submission_id"
    submission_approvals ||--o{ submission_file_marks : "submission_approval_id"
    files ||--o{ submission_file_marks : "file_id"
    assessment_sessions {
        bigint id PK
        bigint ta_group_id FK
        bigint study_program_id FK
        bigint stage_id FK
        smallint session_no
        varchar status
        bigint previous_session_id FK
        bigint opened_by FK
        timestamptz opened_at
        text reopen_note
        timestamptz closed_at
        jsonb decision_history
    }
    assessment_submissions {
        bigint id PK
        bigint ta_group_id FK
        bigint study_program_id FK
        bigint stage_id FK
        bigint assessment_session_id FK
        smallint cycle
        varchar status
        varchar current_step
        varchar rejected_step
        bigint submitted_by FK
        timestamptz submitted_at
        timestamptz approved_at
        timestamptz completed_at
        jsonb decision_history
    }
    submission_approvals {
        bigint id PK
        bigint assessment_submission_id FK
        varchar step
        smallint cycle
        varchar decision
        text note
        bigint decided_by FK
        timestamptz decided_at
        boolean is_effective
    }
    submission_file_marks {
        bigint id PK
        bigint submission_approval_id FK
        bigint file_id FK
        varchar mark
        text note
    }
```

### M07 Penjadwalan

```mermaid
erDiagram
    rooms ||--o{ assessment_schedules : "room_id"
    assessment_schedules ||--o{ schedule_participants : "assessment_schedule_id"
    assessment_schedules ||--o{ schedule_changes : "assessment_schedule_id"
    assessment_schedules {
        bigint id PK
        bigint assessment_submission_id FK
        date exam_date
        smallint session_no
        time start_time
        time end_time
        varchar mode
        bigint room_id FK
        varchar meeting_url
        varchar status
        bigint time_set_by FK
        timestamptz time_set_at
        bigint venue_set_by FK
        timestamptz published_at
        jsonb decision_history
    }
    schedule_participants {
        bigint id PK
        bigint assessment_schedule_id FK
        bigint user_id FK
        varchar participant_role
        date exam_date
        smallint session_no
        boolean is_active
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

### M08 Pelaksanaan & Penilaian

```mermaid
erDiagram
    attendance_sheets ||--o{ attendance_entries : "attendance_sheet_id"
    feedback_sheets ||--o{ feedback_points : "feedback_sheet_id"
    score_sheets ||--o{ score_items : "score_sheet_id"
    assessment_components ||--o{ score_items : "assessment_component_id"
    assessment_minutes ||--o{ assessment_results : "assessment_minutes_id"
    result_classifications ||--o{ assessment_results : "suggested_classification_id"
    result_classifications ||--o{ assessment_results : "result_classification_id"
    assessment_results ||--o{ assessment_results : "carried_from_result_id"
    attendance_sheets {
        bigint id PK
        bigint assessment_schedule_id FK
        smallint version
        boolean is_current
        time started_at
        time ended_at
        text note
        bigint recorded_by FK
        timestamptz recorded_at
        bigint official_document_id FK
    }
    attendance_entries {
        bigint id PK
        bigint attendance_sheet_id FK
        bigint user_id FK
        varchar participant_role
        varchar status
    }
    feedback_sheets {
        bigint id PK
        bigint assessment_schedule_id FK
        bigint assessor_id FK
        varchar assessor_role
        smallint version
        boolean is_current
        text general_note
        varchar status
        timestamptz submitted_at
    }
    feedback_points {
        bigint id PK
        bigint feedback_sheet_id FK
        varchar section
        text content
        boolean is_mandatory_revision
        smallint sort_order
    }
    score_sheets {
        bigint id PK
        bigint assessment_schedule_id FK
        bigint student_id FK
        bigint assessor_id FK
        varchar assessor_role
        varchar component
        varchar status
        numeric total_score
        char hash_sha256
        timestamptz submitted_at
        bigint unlocked_by FK
        timestamptz unlocked_at
        text unlock_reason
        jsonb decision_history
    }
    score_items {
        bigint id PK
        bigint score_sheet_id FK
        bigint assessment_component_id FK
        numeric score
        text fact
    }
    assessment_minutes {
        bigint id PK
        bigint assessment_schedule_id FK
        smallint version
        boolean is_current
        text notes
        varchar status
        varchar outcome
        bigint decided_by FK
        timestamptz decided_at
        bigint official_document_id FK
        jsonb decision_history
    }
    assessment_results {
        bigint id PK
        bigint assessment_minutes_id FK
        bigint student_id FK
        numeric provisional_score
        bigint suggested_classification_id FK
        bigint result_classification_id FK
        boolean is_passed
        boolean carried_over
        bigint carried_from_result_id FK
    }
```

### F00.9 Dokumen Resmi

```mermaid
erDiagram
    ta_groups ||--o{ official_documents : "ta_group_id"
    files ||--o{ official_documents : "file_id"
    files ||--o{ official_documents : "scan_file_id"
    official_documents ||--o{ document_endorsements : "official_document_id"
    signing_keys ||--o{ document_endorsements : "signing_key_id"
    official_documents {
        bigint id PK
        varchar type
        varchar document_number
        varchar verification_code
        bigint ta_group_id FK
        bigint student_id FK
        bigint assessment_schedule_id FK
        varchar validation_mode
        char content_hash
        bigint file_id FK
        bigint scan_file_id FK
        varchar status
        bigint issued_by FK
        timestamptz issued_at
    }
    document_endorsements {
        bigint id PK
        bigint official_document_id FK
        bigint signer_id FK
        varchar signer_role
        varchar method
        text signature
        bigint signing_key_id FK
        timestamptz signed_at
    }
    signing_keys {
        bigint id PK
        bigint user_id FK
        varchar algorithm
        text public_key
        text private_key_encrypted
        char fingerprint
        boolean is_active
        timestamptz revoked_at
    }
```

### M09 Revisi

```mermaid
erDiagram
    revisions ||--o{ revision_items : "revision_id"
    revision_submissions ||--o{ revision_sheet_responses : "revision_submission_id"
    revisions ||--o{ revision_submissions : "revision_id"
    files ||--o{ revision_submissions : "file_id"
    revision_submissions ||--o{ revision_approvals : "revision_submission_id"
    revisions {
        bigint id PK
        bigint assessment_schedule_id FK
        varchar status
        timestamptz due_at
        smallint round
        timestamptz reminded_at
        timestamptz escalated_at
        timestamptz completed_at
        jsonb decision_history
    }
    revision_items {
        bigint id PK
        bigint revision_id FK
        bigint feedback_point_id FK
        text response
        bigint responded_by FK
        timestamptz responded_at
    }
    revision_submissions {
        bigint id PK
        bigint revision_id FK
        smallint round
        bigint file_id FK
        bigint submitted_by FK
        timestamptz submitted_at
    }
    revision_sheet_responses {
        bigint id PK
        bigint revision_submission_id FK
        bigint feedback_sheet_id FK
        text response
        text note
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
```

### M10 Nilai Akhir

```mermaid
erDiagram
    ta_groups ||--o{ administration_scores : "ta_group_id"
    ta_groups ||--o{ final_grades : "ta_group_id"
    academic_periods ||--o{ final_grades : "academic_period_id"
    administration_scores {
        bigint id PK
        bigint ta_group_id FK
        bigint student_id FK
        varchar phase
        numeric score
        text note
        bigint entered_by FK
        char hash_sha256
        timestamptz locked_at
        timestamptz unlocked_at
        text unlock_reason
        jsonb decision_history
    }
    final_grades {
        bigint id PK
        bigint ta_group_id FK
        bigint student_id FK
        bigint academic_period_id FK
        varchar phase
        numeric defense_score
        numeric supervision_score
        numeric administration_score
        numeric final_score
        varchar letter
        numeric grade_point
        boolean is_passed
        varchar status
        char hash_sha256
        bigint finalized_by FK
        timestamptz finalized_at
        timestamptz published_at
        bigint recap_document_id FK
        jsonb decision_history
    }
```

### M11 Kelulusan

```mermaid
erDiagram
    ta_groups ||--o{ final_artifacts : "ta_group_id"
    required_documents ||--o{ final_artifacts : "required_document_id"
    files ||--o{ final_artifacts : "file_id"
    ta_groups ||--o{ graduation_statuses : "ta_group_id"
    ta_groups ||--o{ archive_handovers : "ta_group_id"
    ta_groups ||--o{ repository_entries : "ta_group_id"
    final_artifacts {
        bigint id PK
        bigint ta_group_id FK
        bigint required_document_id FK
        bigint file_id FK
        varchar link_url
        smallint round
        varchar status
        text supervisor_note
        bigint supervisor_decided_by FK
        timestamptz supervisor_decided_at
        text baaf_note
        bigint baaf_decided_by FK
        timestamptz baaf_decided_at
        timestamptz submitted_at
        jsonb decision_history
    }
    graduation_statuses {
        bigint id PK
        bigint ta_group_id FK
        bigint student_id FK
        bigint completion_letter_id FK
        bigint graduation_letter_id FK
        boolean is_yudisium_ready
        timestamptz ready_at
        bigint set_by FK
    }
    archive_handovers {
        bigint id PK
        bigint ta_group_id FK
        varchar recipient
        bigint handed_over_by FK
        timestamptz handed_over_at
        text note
    }
    repository_entries {
        bigint id PK
        bigint ta_group_id FK
        varchar title
        text abstract_id
        text abstract_en
        varchar keywords
        boolean is_published
        timestamptz published_at
    }
```

### M12 Monitoring

```mermaid
erDiagram
    ta_groups ||--o{ early_warnings : "ta_group_id"
    files ||--o{ report_exports : "file_id"
    early_warnings {
        bigint id PK
        bigint ta_group_id FK
        varchar type
        text message
        timestamptz detected_at
        timestamptz resolved_at
    }
    report_exports {
        bigint id PK
        bigint requested_by FK
        varchar type
        jsonb filters
        varchar status
        bigint file_id FK
        timestamptz finished_at
    }
```

### Usulan Modul 1 (v7)

```mermaid
erDiagram
    study_programs ||--o{ coordinator_access_grants : "study_program_id"
    coordinator_access_grants {
        bigint id PK
        bigint user_id FK
        bigint study_program_id FK
        date valid_from
        date valid_until
        text note
        bigint granted_by FK
        timestamptz granted_at
        bigint revoked_by FK
        timestamptz revoked_at
        text revoke_reason
    }
```

## 4. Kamus data

### `assessment_sessions`

Fitur `Submissions` (M06). v7: sesi satu kegiatan asesmen untuk satu kelompok. Sesi 1 dibuat saat pengajuan pertama; bila berita acara memuat keputusan Tidak Lulus, sesi ditutup berstatus failed dan Koordinator TA membuka sesi baru (session_no + 1). Sesi gagal tidak dihapus sehingga riwayat lengkap.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `study_program_id` | bigint | tidak | FK komposit (ta_group_id, study_program_id)→ta_groups(id, study_program_id) |
| `stage_id` | bigint | tidak | FK→stages(id); kegiatan asesmen |
| `session_no` | smallint | tidak | Nomor sesi, mulai 1 |
| `status` | varchar(30) | tidak | CHECK: active, passed, failed, cancelled |
| `previous_session_id` | bigint | ya | FK→assessment_sessions(id); sesi gagal yang digantikan; UNIQUE |
| `opened_by` | bigint | ya | FK→users(id); Koordinator TA (atau pemegang hak akses) yang membuka sesi ulang; null untuk sesi 1 |
| `opened_at` | timestamptz | tidak | Default now() |
| `reopen_note` | text | ya | Catatan Koordinator saat membuka sesi ulang; wajib bila session_no > 1 |
| `closed_at` | timestamptz | ya | Waktu sesi selesai (passed/failed/cancelled) |
| `decision_history` | jsonb | tidak | Riwayat keputusan [{at, by, acting_as, grant_id, action, note, from, to}]; acting_as/grant_id terisi bila aksi Koordinator dilakukan lewat hak akses; default '[]' |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id, stage_id, session_no)`
- `UNIQUE (previous_session_id)`
- `CHECK (session_no >= 1)`
- `CHECK (session_no = 1 OR (previous_session_id IS NOT NULL AND opened_by IS NOT NULL AND length(btrim(coalesce(reopen_note, ''))) > 0))`
- `CHECK ((status = 'active') = (closed_at IS NULL))`
- `UNIQUE (ta_group_id, stage_id) WHERE status = 'active'  -- satu sesi aktif per kelompok per kegiatan`
- `(stage_id, status)`

### `assessment_submissions`

Fitur `Submissions` (M06). Pengajuan seminar/sidang satu kelompok untuk satu sesi kegiatan asesmen. Satu baris per sesi; pengajuan ulang setelah ditolak memakai baris yang sama dengan siklus bertambah, sedangkan sesi ulang setelah Tidak Lulus membuat baris baru.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `study_program_id` | bigint | tidak | FK komposit (ta_group_id, study_program_id)→ta_groups(id, study_program_id) |
| `stage_id` | bigint | tidak | FK→stages(id); kegiatan asesmen (salinan dari sesi) |
| `assessment_session_id` | bigint | tidak | FK→assessment_sessions(id); UNIQUE |
| `cycle` | smallint | tidak | Siklus pengajuan dalam sesi, mulai 1; bertambah setiap pengajuan ulang setelah ditolak |
| `status` | varchar(30) | tidak | CHECK: pending_supervisor, pending_baaf, pending_coordinator, rejected, awaiting_time, awaiting_venue, scheduled, in_revision, completed, failed; pending_baaf hanya bila konfigurasi prodi memuat langkah BAAF (S1IF v6/v7: tidak) |
| `current_step` | varchar(30) | ya | CHECK: supervisor, baaf, coordinator; langkah yang sedang menunggu keputusan |
| `rejected_step` | varchar(30) | ya | Langkah yang terakhir menolak; pengajuan ulang kembali ke langkah ini (BR-04) |
| `submitted_by` | bigint | tidak | FK→users(id); anggota kelompok yang mengajukan |
| `submitted_at` | timestamptz | tidak | Waktu pengajuan siklus terakhir |
| `approved_at` | timestamptz | ya | Waktu approval Koordinator |
| `completed_at` | timestamptz | ya | Waktu kegiatan selesai (revisi disetujui semua dosen) |
| `decision_history` | jsonb | tidak | Riwayat keputusan [{at, by, acting_as, grant_id, action, note, from, to}]; acting_as/grant_id terisi bila aksi Koordinator dilakukan lewat hak akses; default '[]' |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_session_id)`
- `CHECK (cycle >= 1)`
- `CHECK ((status IN ('pending_supervisor','pending_baaf','pending_coordinator')) = (current_step IS NOT NULL))`
- `CHECK (status <> 'rejected' OR rejected_step IS NOT NULL)`
- `(status, current_step)`
- `(stage_id)`

### `submission_approvals`

Fitur `Submissions` (M06). Keputusan setiap langkah rantai approval per siklus. S1IF (v6/v7): Pembimbing 1 → Koordinator TA; langkah BAAF dapat diaktifkan per prodi lewat konfigurasi.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_submission_id` | bigint | tidak | FK→assessment_submissions(id) ON DELETE CASCADE |
| `step` | varchar(30) | tidak | CHECK: supervisor, baaf, coordinator |
| `cycle` | smallint | tidak | Siklus pengajuan saat keputusan dibuat |
| `decision` | varchar(30) | tidak | CHECK: approved, rejected |
| `note` | text | ya | Catatan; wajib bila rejected (BR-04) |
| `decided_by` | bigint | tidak | FK→users(id) |
| `decided_at` | timestamptz | tidak |  |
| `is_effective` | boolean | tidak | true = keputusan setuju tetap berlaku saat pengajuan ulang; default true |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_submission_id, step, cycle)`
- `CHECK (decision = 'approved' OR length(btrim(coalesce(note, ''))) > 0)`
- `(decided_by)`

### `submission_file_marks`

Fitur `Submissions` (M06). Penandaan per berkas pada keputusan langkah (sesuai/perlu diperbaiki), dasar unggah ulang berkas yang ditandai.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `submission_approval_id` | bigint | tidak | FK→submission_approvals(id) ON DELETE CASCADE |
| `file_id` | bigint | tidak | FK→files(id); berkas yang diperiksa |
| `mark` | varchar(30) | tidak | CHECK: ok, needs_fix |
| `note` | text | ya | Catatan untuk berkas; wajib bila needs_fix |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (submission_approval_id, file_id)`
- `CHECK (mark = 'ok' OR length(btrim(coalesce(note, ''))) > 0)`

### `assessment_schedules`

Fitur `Scheduling` (M07). Jadwal satu pengajuan: tanggal dan sesi ditetapkan Koordinator; ruang dan/atau tautan Zoom ditetapkan BAAF, lalu jadwal terbit.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_submission_id` | bigint | tidak | FK→assessment_submissions(id); UNIQUE |
| `exam_date` | date | tidak | Tanggal pelaksanaan |
| `session_no` | smallint | tidak | Nomor sesi dari konfigurasi prodi (S1IF: 1–4) |
| `start_time` | time | tidak | Jam mulai sesi |
| `end_time` | time | tidak | Jam selesai sesi |
| `mode` | varchar(30) | ya | CHECK: offline, online, hybrid; diisi BAAF |
| `room_id` | bigint | ya | FK→rooms(id); wajib bila offline/hybrid |
| `meeting_url` | varchar(500) | ya | Tautan Zoom; wajib bila online/hybrid |
| `status` | varchar(30) | tidak | CHECK: awaiting_venue, published |
| `time_set_by` | bigint | tidak | FK→users(id); akun Koordinator |
| `time_set_at` | timestamptz | tidak |  |
| `venue_set_by` | bigint | ya | FK→users(id); akun BAAF |
| `published_at` | timestamptz | ya | Waktu terbit dan undangan terkirim |
| `decision_history` | jsonb | tidak | Riwayat keputusan [{at, by, acting_as, grant_id, action, note, from, to}]; acting_as/grant_id terisi bila aksi Koordinator dilakukan lewat hak akses; default '[]' |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_submission_id)`
- `CHECK (end_time > start_time)`
- `CHECK (status = 'awaiting_venue' OR (mode IS NOT NULL AND published_at IS NOT NULL))`
- `CHECK (mode IS NULL OR mode = 'online' OR room_id IS NOT NULL)`
- `CHECK (mode IS NULL OR mode = 'offline' OR meeting_url IS NOT NULL)`
- `UNIQUE (room_id, exam_date, session_no) WHERE room_id IS NOT NULL  -- satu ruang satu sesi`
- `(exam_date, session_no)`

### `schedule_participants`

Fitur `Scheduling` (M07). Peserta jadwal (mahasiswa anggota, pembimbing, penguji). Tanggal dan sesi disalin agar bentrok dosen/mahasiswa dapat dicegah oleh constraint.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) ON DELETE CASCADE |
| `user_id` | bigint | tidak | FK→users(id) |
| `participant_role` | varchar(30) | tidak | CHECK: student, supervisor_1, supervisor_2, examiner_1, examiner_2 |
| `exam_date` | date | tidak | Salinan assessment_schedules.exam_date |
| `session_no` | smallint | tidak | Salinan assessment_schedules.session_no |
| `is_active` | boolean | tidak | false bila jadwal dipindah; default true |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id, user_id)`
- `UNIQUE (user_id, exam_date, session_no) WHERE is_active  -- bentrok dosen/mahasiswa (F07.2)`

### `schedule_changes`

Fitur `Scheduling` (M07). Riwayat penjadwalan ulang (Should, F07.4): nilai lama, nilai baru, alasan.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) ON DELETE CASCADE |
| `previous_value` | jsonb | tidak | {exam_date, session_no, room_id, meeting_url} |
| `new_value` | jsonb | tidak | {exam_date, session_no, room_id, meeting_url} |
| `reason` | text | tidak | Alasan wajib |
| `changed_by` | bigint | tidak | FK→users(id) |
| `changed_at` | timestamptz | tidak |  |

Constraint dan indeks:

- `CHECK (length(btrim(reason)) > 0)`
- `(assessment_schedule_id)`

### `attendance_sheets`

Fitur `Assessment` (M08). v7: formulir daftar hadir yang diisi Ketua Sidang (Pembimbing 1) di sistem. Setiap simpan membuat versi baru; versi terakhir is_current. PDF dibangkitkan dari data ke official_documents (type attendance).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) ON DELETE CASCADE |
| `version` | smallint | tidak | Versi isian, mulai 1 |
| `is_current` | boolean | tidak | Versi yang berlaku; default true |
| `started_at` | time | tidak | Jam mulai aktual |
| `ended_at` | time | tidak | Jam selesai aktual |
| `note` | text | ya | Catatan (mis. penguji hadir via Zoom) |
| `recorded_by` | bigint | tidak | FK→users(id); Ketua Sidang (Pembimbing 1) |
| `recorded_at` | timestamptz | tidak |  |
| `official_document_id` | bigint | ya | FK→official_documents(id); PDF daftar hadir dari data |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id, version)`
- `CHECK (ended_at > started_at)`
- `CHECK (version >= 1)`
- `UNIQUE (assessment_schedule_id) WHERE is_current  -- satu versi berlaku`

### `attendance_entries`

Fitur `Assessment` (M08). v7: baris kehadiran per peserta (mahasiswa dan empat dosen panitia) pada satu versi daftar hadir.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `attendance_sheet_id` | bigint | tidak | FK→attendance_sheets(id) ON DELETE CASCADE |
| `user_id` | bigint | tidak | FK→users(id) |
| `participant_role` | varchar(30) | tidak | CHECK: student, supervisor_1, supervisor_2, examiner_1, examiner_2 |
| `status` | varchar(30) | tidak | CHECK: present, excused, absent |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (attendance_sheet_id, user_id)`

### `feedback_sheets`

Fitur `Assessment` (M08). v7: lembar feedback satu dosen panitia (Penguji 1, Penguji 2, Pembimbing 1, Pembimbing 2) untuk kelompok pada satu jadwal, diisi di sistem. Setiap kirim ulang membuat versi baru; versi terakhir is_current. PDF dibangkitkan dari data.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) |
| `assessor_id` | bigint | tidak | FK→users(id) |
| `assessor_role` | varchar(30) | tidak | CHECK: supervisor_1, supervisor_2, examiner_1, examiner_2 |
| `version` | smallint | tidak | Versi kiriman, mulai 1 |
| `is_current` | boolean | tidak | Versi yang berlaku; default true |
| `general_note` | text | ya | Catatan umum untuk kelompok |
| `status` | varchar(30) | tidak | CHECK: draft, submitted |
| `submitted_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id, assessor_role, version)`
- `CHECK (status = 'draft' OR submitted_at IS NOT NULL)`
- `UNIQUE (assessment_schedule_id, assessor_role) WHERE is_current  -- satu versi berlaku per dosen`
- `(assessor_id)`

### `feedback_points`

Fitur `Assessment` (M08). Poin masukan (bab/bagian, isi, wajib revisi) pada satu versi lembar feedback; poin wajib revisi versi berlaku menjadi item revisi (F09.1).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `feedback_sheet_id` | bigint | tidak | FK→feedback_sheets(id) ON DELETE CASCADE |
| `section` | varchar(150) | ya | Bagian dokumen (bab/halaman) |
| `content` | text | tidak | Isi masukan |
| `is_mandatory_revision` | boolean | tidak | default false |
| `sort_order` | smallint | tidak | Urutan tampil |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `CHECK (length(btrim(content)) > 0)`
- `(feedback_sheet_id, sort_order)`

### `score_sheets`

Fitur `Assessment` (M08). Lembar nilai satu penilai untuk satu mahasiswa: rubrik sidang (NS) atau rubrik bimbingan (NB). Terkunci dengan hash SHA-256 saat dikirim (F08.8).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) |
| `student_id` | bigint | tidak | FK→users(id) |
| `assessor_id` | bigint | tidak | FK→users(id) |
| `assessor_role` | varchar(30) | tidak | CHECK: supervisor_1, supervisor_2, examiner_1, examiner_2 |
| `component` | varchar(30) | tidak | CHECK: defense (NS), supervision (NB) |
| `status` | varchar(30) | tidak | CHECK: draft, submitted, unlocked |
| `total_score` | numeric(6,3) | ya | Jumlah berbobot butir, dihitung sistem |
| `hash_sha256` | char(64) | ya | Hash isi nilai + fakta saat dikunci |
| `submitted_at` | timestamptz | ya |  |
| `unlocked_by` | bigint | ya | FK→users(id); Koordinator |
| `unlocked_at` | timestamptz | ya |  |
| `unlock_reason` | text | ya | Wajib bila dibuka (BR-09) |
| `decision_history` | jsonb | tidak | Riwayat keputusan [{at, by, acting_as, grant_id, action, note, from, to}]; acting_as/grant_id terisi bila aksi Koordinator dilakukan lewat hak akses; default '[]' |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id, student_id, assessor_role, component)`
- `CHECK (status <> 'submitted' OR (hash_sha256 IS NOT NULL AND submitted_at IS NOT NULL))`
- `CHECK (status <> 'unlocked' OR length(btrim(coalesce(unlock_reason, ''))) > 0)`
- `CHECK (component = 'defense' OR assessor_role IN ('supervisor_1','supervisor_2'))`
- `(assessor_id, status)`

### `score_items`

Fitur `Assessment` (M08). Nilai dan fakta per butir rubrik (butir dari assessment_components pada snapshot kelompok).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `score_sheet_id` | bigint | tidak | FK→score_sheets(id) ON DELETE CASCADE |
| `assessment_component_id` | bigint | tidak | FK→assessment_components(id); butir rubrik |
| `score` | numeric(5,2) | ya | 0–100; boleh kosong selama draf |
| `fact` | text | ya | Fakta/bukti pengamatan; wajib saat dikirim |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (score_sheet_id, assessment_component_id)`
- `CHECK (score IS NULL OR score BETWEEN 0 AND 100)`

### `assessment_minutes`

Fitur `Assessment` (M08). v7: formulir berita acara yang diisi Ketua Sidang (Pembimbing 1) di sistem: keputusan per mahasiswa + catatan. Setiap kirim ulang membuat versi baru. PDF berita acara dibangkitkan dari data lalu dikonfirmasi empat dosen (document_endorsements).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id) |
| `version` | smallint | tidak | Versi isian, mulai 1 |
| `is_current` | boolean | tidak | Versi yang berlaku; default true |
| `notes` | text | ya | Catatan/perbaikan; wajib bila ada keputusan Tidak Lulus (dijaga layanan) |
| `status` | varchar(30) | tidak | CHECK: draft, submitted, confirmed |
| `outcome` | varchar(30) | ya | CHECK: passed, failed; failed bila ada anggota Tidak Lulus → sesi ditutup failed |
| `decided_by` | bigint | tidak | FK→users(id); Ketua Sidang (Pembimbing 1) |
| `decided_at` | timestamptz | ya |  |
| `official_document_id` | bigint | ya | FK→official_documents(id); PDF berita acara |
| `decision_history` | jsonb | tidak | Riwayat keputusan [{at, by, acting_as, grant_id, action, note, from, to}]; acting_as/grant_id terisi bila aksi Koordinator dilakukan lewat hak akses; default '[]' |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id, version)`
- `CHECK (status = 'draft' OR (decided_at IS NOT NULL AND outcome IS NOT NULL))`
- `UNIQUE (assessment_schedule_id) WHERE is_current  -- satu versi berlaku`

### `assessment_results`

Fitur `Assessment` (M08). Keputusan hasil per mahasiswa pada satu versi berita acara, beserta nilai sementara. Pada sesi ulang, anggota yang sudah lulus di sesi sebelumnya dibawa (carried_over) dan tidak dapat diubah.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_minutes_id` | bigint | tidak | FK→assessment_minutes(id) ON DELETE CASCADE |
| `student_id` | bigint | tidak | FK→users(id) |
| `provisional_score` | numeric(6,3) | ya | NS sementara; null untuk Seminar Proposal/Seminar Hasil |
| `suggested_classification_id` | bigint | ya | FK→result_classifications(id); saran sistem |
| `result_classification_id` | bigint | tidak | FK→result_classifications(id); keputusan Ketua Sidang |
| `is_passed` | boolean | tidak | Turunan dari kategori keputusan (lulus/tidak) |
| `carried_over` | boolean | tidak | true = hasil dibawa dari sesi sebelumnya; default false |
| `carried_from_result_id` | bigint | ya | FK→assessment_results(id); hasil asal di sesi sebelumnya |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_minutes_id, student_id)`
- `CHECK (NOT carried_over OR carried_from_result_id IS NOT NULL)`
- `(student_id)`

### `official_documents`

Fitur `Signatures` (F00.9). Dokumen resmi Modul 2: berita acara, daftar hadir, lembar feedback, rekap nilai akhir, STMS, SKL. Bernomor (berita acara menyertakan nomor sesi, mis. /S2), berkode verifikasi, dengan hash isi. PDF dibangkitkan dari data isian.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `type` | varchar(30) | tidak | CHECK: minutes, attendance, feedback, grade_recap, completion_letter, graduation_letter |
| `document_number` | varchar(80) | tidak | Nomor dokumen; UNIQUE |
| `verification_code` | varchar(40) | tidak | Kode di QR; UNIQUE |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `student_id` | bigint | ya | FK→users(id); untuk dokumen per mahasiswa (STMS, SKL) |
| `assessment_schedule_id` | bigint | ya | FK→assessment_schedules(id); untuk berita acara, daftar hadir, dan lembar feedback |
| `validation_mode` | varchar(30) | tidak | CHECK: digital_signature, confirmation, scan, none |
| `content_hash` | char(64) | tidak | SHA-256 isi dokumen |
| `file_id` | bigint | ya | FK→files(id); PDF buatan sistem |
| `scan_file_id` | bigint | ya | FK→files(id); pindaian SKL bertanda tangan Prodi |
| `status` | varchar(30) | tidak | CHECK: draft, pending_endorsement, valid, revoked |
| `issued_by` | bigint | ya | FK→users(id) |
| `issued_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (document_number)`
- `UNIQUE (verification_code)`
- `CHECK (type <> 'graduation_letter' OR status <> 'valid' OR scan_file_id IS NOT NULL)`
- `CHECK (validation_mode <> 'scan' OR type = 'graduation_letter')`
- `(ta_group_id, type)`

### `document_endorsements`

Fitur `Signatures` (F00.9). Pengesahan dokumen: tanda tangan digital (Rekap Nilai oleh Koordinator, STMS oleh BAAF) atau konfirmasi (berita acara oleh Pembimbing 2, Penguji 1, Penguji 2; Ketua Sidang otomatis saat mengirim).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `official_document_id` | bigint | tidak | FK→official_documents(id) ON DELETE CASCADE |
| `signer_id` | bigint | tidak | FK→users(id) |
| `signer_role` | varchar(30) | tidak | CHECK: coordinator, baaf, supervisor_1, supervisor_2, examiner_1, examiner_2 |
| `method` | varchar(30) | tidak | CHECK: digital_signature, confirmation |
| `signature` | text | ya | Tanda tangan (base64) atas content_hash |
| `signing_key_id` | bigint | ya | FK→signing_keys(id) |
| `signed_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (official_document_id, signer_id)`
- `CHECK (method = 'confirmation' OR (signature IS NOT NULL AND signing_key_id IS NOT NULL))`

### `signing_keys`

Fitur `Signatures` (F00.9). Pasangan kunci penanda tangan (akun Koordinator per prodi, akun BAAF). Kunci privat disimpan terenkripsi AES-256 (encrypted cast).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `user_id` | bigint | tidak | FK→users(id) |
| `algorithm` | varchar(30) | tidak | Misalnya RSA-2048-SHA256 atau Ed25519 |
| `public_key` | text | tidak | PEM |
| `private_key_encrypted` | text | tidak | PEM terenkripsi (encrypted cast); keputusan T7 masih terbuka |
| `fingerprint` | char(64) | tidak | SHA-256 kunci publik; UNIQUE |
| `is_active` | boolean | tidak | default true |
| `revoked_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (fingerprint)`
- `UNIQUE (user_id) WHERE is_active  -- satu kunci aktif per akun`

### `revisions`

Fitur `Revisions` (M09). Revisi pasca seminar/sidang untuk satu jadwal (satu dokumen revisi per kelompok).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `assessment_schedule_id` | bigint | tidak | FK→assessment_schedules(id); UNIQUE |
| `status` | varchar(30) | tidak | CHECK: open, submitted, returned, completed |
| `due_at` | timestamptz | tidak | Tenggat dari Ketua Sidang (Pembimbing 1) |
| `round` | smallint | tidak | Putaran pengiriman; default 0 |
| `reminded_at` | timestamptz | ya | Pengingat H-1 terkirim |
| `escalated_at` | timestamptz | ya | Eskalasi ke Koordinator saat lewat tenggat |
| `completed_at` | timestamptz | ya |  |
| `decision_history` | jsonb | tidak | Riwayat keputusan [{at, by, acting_as, grant_id, action, note, from, to}]; acting_as/grant_id terisi bila aksi Koordinator dilakukan lewat hak akses; default '[]' |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (assessment_schedule_id)`
- `CHECK (status <> 'completed' OR completed_at IS NOT NULL)`
- `(status, due_at)`

### `revision_items`

Fitur `Revisions` (M09). Item revisi yang dibentuk otomatis dari poin masukan bertanda revisi wajib, beserta tanggapan mahasiswa.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `revision_id` | bigint | tidak | FK→revisions(id) ON DELETE CASCADE |
| `feedback_point_id` | bigint | tidak | FK→feedback_points(id); UNIQUE |
| `response` | text | ya | Tanggapan mahasiswa; wajib sebelum kirim |
| `responded_by` | bigint | ya | FK→users(id) |
| `responded_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (feedback_point_id)`
- `(revision_id)`

### `revision_sheet_responses`

Fitur `Revisions` (M09). v6/v7: respon dan catatan mahasiswa untuk setiap lembar feedback dosen (empat lembar) pada satu putaran revisi.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `revision_submission_id` | bigint | tidak | FK→revision_submissions(id) ON DELETE CASCADE |
| `feedback_sheet_id` | bigint | tidak | FK→feedback_sheets(id); versi lembar yang direspons |
| `response` | text | tidak | Respon mahasiswa |
| `note` | text | ya | Catatan tambahan |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (revision_submission_id, feedback_sheet_id)`
- `CHECK (length(btrim(response)) > 0)`

### `revision_submissions`

Fitur `Revisions` (M09). Versi dokumen revisi yang dikirim mahasiswa per putaran.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `revision_id` | bigint | tidak | FK→revisions(id) ON DELETE CASCADE |
| `round` | smallint | tidak | Putaran ke-n |
| `file_id` | bigint | tidak | FK→files(id) |
| `submitted_by` | bigint | tidak | FK→users(id) |
| `submitted_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (revision_id, round)`

### `revision_approvals`

Fitur `Revisions` (M09). Keputusan Penguji 1, Penguji 2, Pembimbing 1, Pembimbing 2 atas satu versi revisi.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `revision_submission_id` | bigint | tidak | FK→revision_submissions(id) ON DELETE CASCADE |
| `lecturer_id` | bigint | tidak | FK→users(id) |
| `lecturer_role` | varchar(30) | tidak | CHECK: supervisor_1, supervisor_2, examiner_1, examiner_2 |
| `decision` | varchar(30) | tidak | CHECK: approved, returned |
| `note` | text | ya | Wajib bila returned |
| `decided_at` | timestamptz | tidak |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (revision_submission_id, lecturer_role)`
- `CHECK (decision = 'approved' OR length(btrim(coalesce(note, ''))) > 0)`

### `administration_scores`

Fitur `FinalGrades` (M10). Nilai administrasi (NAD) 0–100 per mahasiswa per fase, diinput Koordinator dan dikunci dengan hash.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `student_id` | bigint | tidak | FK→users(id) |
| `phase` | varchar(30) | tidak | CHECK: ta_1, ta_2 |
| `score` | numeric(5,2) | tidak | 0–100 |
| `note` | text | ya |  |
| `entered_by` | bigint | tidak | FK→users(id); Koordinator |
| `hash_sha256` | char(64) | tidak | Hash saat disimpan dan dikunci |
| `locked_at` | timestamptz | tidak |  |
| `unlocked_at` | timestamptz | ya |  |
| `unlock_reason` | text | ya |  |
| `decision_history` | jsonb | tidak | Riwayat keputusan [{at, by, acting_as, grant_id, action, note, from, to}]; acting_as/grant_id terisi bila aksi Koordinator dilakukan lewat hak akses; default '[]' |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id, student_id, phase)`
- `CHECK (score BETWEEN 0 AND 100)`

### `final_grades`

Fitur `FinalGrades` (M10). Nilai akhir fase: NA = 0,40·NS + 0,45·NB + 0,15·NAD tanpa pembulatan antara, huruf dari grade_scales.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `student_id` | bigint | tidak | FK→users(id) |
| `academic_period_id` | bigint | tidak | FK→academic_periods(id) |
| `phase` | varchar(30) | tidak | CHECK: ta_1, ta_2 |
| `defense_score` | numeric(6,3) | ya | NS |
| `supervision_score` | numeric(6,3) | ya | NB |
| `administration_score` | numeric(6,3) | ya | NAD |
| `final_score` | numeric(6,3) | ya | NA |
| `letter` | varchar(2) | ya | A, AB, B, BC, C, D, E |
| `grade_point` | numeric(3,2) | ya |  |
| `is_passed` | boolean | ya | true bila huruf ≥ batas lulus (S1IF: BC/57) |
| `status` | varchar(30) | tidak | CHECK: draft, finalized, published |
| `hash_sha256` | char(64) | ya | Hash saat difinalisasi |
| `finalized_by` | bigint | ya | FK→users(id); Koordinator |
| `finalized_at` | timestamptz | ya |  |
| `published_at` | timestamptz | ya |  |
| `recap_document_id` | bigint | ya | FK→official_documents(id); Rekap Nilai Akhir bertanda tangan |
| `decision_history` | jsonb | tidak | Riwayat keputusan [{at, by, acting_as, grant_id, action, note, from, to}]; acting_as/grant_id terisi bila aksi Koordinator dilakukan lewat hak akses; default '[]' |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id, student_id, phase)`
- `CHECK (status = 'draft' OR (final_score IS NOT NULL AND letter IS NOT NULL AND hash_sha256 IS NOT NULL))`
- `CHECK (status <> 'published' OR published_at IS NOT NULL)`
- `(academic_period_id, status)`

### `final_artifacts`

Fitur `Graduation` (M11). Artefak akhir per item checklist (dari required_documents tahap artefak): disetujui Pembimbing 1 lalu diverifikasi BAAF.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `required_document_id` | bigint | tidak | FK→required_documents(id); item checklist |
| `file_id` | bigint | ya | FK→files(id) |
| `link_url` | varchar(500) | ya | Untuk item berupa tautan (video demo) |
| `round` | smallint | tidak | Putaran unggah; default 1 |
| `status` | varchar(30) | tidak | CHECK: draft, submitted, supervisor_returned, supervisor_approved, baaf_returned, accepted |
| `supervisor_note` | text | ya |  |
| `supervisor_decided_by` | bigint | ya | FK→users(id) |
| `supervisor_decided_at` | timestamptz | ya |  |
| `baaf_note` | text | ya |  |
| `baaf_decided_by` | bigint | ya | FK→users(id) |
| `baaf_decided_at` | timestamptz | ya |  |
| `submitted_at` | timestamptz | ya |  |
| `decision_history` | jsonb | tidak | Riwayat keputusan [{at, by, acting_as, grant_id, action, note, from, to}]; acting_as/grant_id terisi bila aksi Koordinator dilakukan lewat hak akses; default '[]' |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id, required_document_id)`
- `CHECK (file_id IS NOT NULL OR link_url IS NOT NULL OR status = 'draft')`
- `CHECK (status <> 'supervisor_returned' OR length(btrim(coalesce(supervisor_note, ''))) > 0)`
- `CHECK (status <> 'baaf_returned' OR length(btrim(coalesce(baaf_note, ''))) > 0)`
- `(status)`

### `graduation_statuses`

Fitur `Graduation` (M11). Status kelulusan per mahasiswa: STMS, SKL, dan tanda siap yudisium.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `student_id` | bigint | tidak | FK→users(id) |
| `completion_letter_id` | bigint | ya | FK→official_documents(id); STMS |
| `graduation_letter_id` | bigint | ya | FK→official_documents(id); SKL |
| `is_yudisium_ready` | boolean | tidak | default false |
| `ready_at` | timestamptz | ya |  |
| `set_by` | bigint | ya | FK→users(id); BAAF |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id, student_id)`
- `CHECK (NOT is_yudisium_ready OR (graduation_letter_id IS NOT NULL AND ready_at IS NOT NULL))`

### `archive_handovers`

Fitur `Graduation` (M11). Penyerahan arsip digital kelompok ke Perpustakaan/BAA (Should, F11.6).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id); UNIQUE |
| `recipient` | varchar(30) | tidak | CHECK: library, baa |
| `handed_over_by` | bigint | tidak | FK→users(id); BAAF |
| `handed_over_at` | timestamptz | tidak |  |
| `note` | text | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id)`

### `repository_entries`

Fitur `Graduation` (M11). Repositori judul dan abstrak TA yang dapat dibuka publik (Should, F11.7).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id); UNIQUE |
| `title` | varchar(300) | tidak | Judul akhir |
| `abstract_id` | text | tidak | Abstrak Bahasa Indonesia |
| `abstract_en` | text | ya | Abstrak Bahasa Inggris |
| `keywords` | varchar(300) | ya |  |
| `is_published` | boolean | tidak | default false |
| `published_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id)`
- `GIN (to_tsvector('simple', title || ' ' || abstract_id))  -- pencarian`

### `coordinator_access_grants`

Fitur `AccessGrants` (M01*). USULAN v7 untuk Modul 1 (perlu persetujuan Kelompok 4): BAAF memberikan hak akses Koordinator TA satu prodi kepada akun Dosen, Admin SDI, atau BAA untuk rentang tanggal tertentu. Peran global akun tidak berubah; middleware menambahkan kemampuan modul2:coordinator selama hak akses aktif.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `user_id` | bigint | tidak | FK→users(id); penerima (peran Dosen/Admin SDI/BAA) |
| `study_program_id` | bigint | tidak | FK→study_programs(id); lingkup prodi |
| `valid_from` | date | tidak | Mulai berlaku |
| `valid_until` | date | tidak | Akhir berlaku |
| `note` | text | ya | Dasar pemberian (mis. SK Dekan) |
| `granted_by` | bigint | tidak | FK→users(id); akun BAAF |
| `granted_at` | timestamptz | tidak |  |
| `revoked_by` | bigint | ya | FK→users(id) |
| `revoked_at` | timestamptz | ya |  |
| `revoke_reason` | text | ya | Wajib bila dicabut |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `CHECK (valid_until >= valid_from)`
- `CHECK (revoked_at IS NULL OR length(btrim(coalesce(revoke_reason, ''))) > 0)`
- `UNIQUE (user_id, study_program_id) WHERE revoked_at IS NULL  -- satu hak akses aktif per akun per prodi`
- `(study_program_id, valid_from, valid_until)`

### `early_warnings`

Fitur `Progress` (M12). Peringatan dini kelompok tertinggal (Should, F12.5), dihitung scheduler.

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `ta_group_id` | bigint | tidak | FK→ta_groups(id) |
| `type` | varchar(30) | tidak | CHECK: behind_timeline, low_guidance, revision_overdue |
| `message` | text | tidak |  |
| `detected_at` | timestamptz | tidak |  |
| `resolved_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `UNIQUE (ta_group_id, type) WHERE resolved_at IS NULL  -- satu peringatan aktif per jenis`

### `report_exports`

Fitur `Progress` (M12). Antrean ekspor Excel (rekap TA, jadwal, nilai). Ekspor besar diproses antrean (HTTP 202).

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint | tidak | PK |
| `requested_by` | bigint | tidak | FK→users(id) |
| `type` | varchar(30) | tidak | CHECK: ta_recap, schedules, final_grades |
| `filters` | jsonb | tidak | {study_program_id, academic_period_id, stage_id} |
| `status` | varchar(30) | tidak | CHECK: queued, processing, done, failed |
| `file_id` | bigint | ya | FK→files(id); hasil .xlsx |
| `finished_at` | timestamptz | ya |  |
| `created_at` | timestamptz | tidak | Default now() |
| `updated_at` | timestamptz | tidak | Default now() |

Constraint dan indeks:

- `(requested_by, created_at)`

## 5. Aturan integritas

| Aturan | Implementasi | Rujukan |
|---|---|---|
| Satu sesi aktif per kelompok per kegiatan | assessment_sessions UNIQUE (ta_group_id, stage_id) WHERE status = 'active'; nomor sesi unik per kelompok per kegiatan | F06.8 |
| Sesi ulang bercatatan dan berantai | CHECK: session_no > 1 butuh previous_session_id, opened_by, reopen_note; UNIQUE previous_session_id | F06.8, BR-04 |
| Satu pengajuan per sesi | assessment_submissions UNIQUE (assessment_session_id); pengajuan ulang setelah ditolak menaikkan cycle | BR-01, BR-04 |
| Kelompok dan prodi konsisten | FK komposit (ta_group_id, study_program_id) → ta_groups (id, study_program_id); Koordinator hanya prodinya | BR-07 |
| Penolakan wajib bercatatan | CHECK pada submission_approvals, submission_file_marks, revision_approvals, final_artifacts | BR-04 |
| Pengajuan ulang kembali ke langkah yang menolak | assessment_submissions.rejected_step; keputusan setuju lama tetap berlaku (is_effective) | BR-04 |
| Jadwal satu per pengajuan | assessment_schedules UNIQUE (assessment_submission_id) | BR-05 |
| Tidak ada bentrok ruang | UNIQUE (room_id, exam_date, session_no) WHERE room_id IS NOT NULL | F07.2 |
| Tidak ada bentrok dosen/mahasiswa | schedule_participants UNIQUE (user_id, exam_date, session_no) WHERE is_active | F07.2 |
| Jadwal terbit lengkap | CHECK: published butuh mode; offline/hybrid butuh room_id; online/hybrid butuh meeting_url | F07.3 |
| Penguji tidak mengisi rubrik bimbingan | CHECK score_sheets: component = 'supervision' hanya supervisor_1/2 | BR-08 |
| Nilai terkunci dengan hash | CHECK: status submitted butuh hash_sha256; unlocked butuh unlock_reason | BR-09, F08.8 |
| Skor 0–100 | CHECK pada score_items dan administration_scores | F08.4, F10.1 |
| Satu versi berlaku per formulir | UNIQUE ... WHERE is_current pada attendance_sheets, feedback_sheets (per assessor_role), assessment_minutes | F08.1, F08.2, F08.6 |
| Satu keputusan per mahasiswa per versi berita acara | assessment_results UNIQUE (assessment_minutes_id, student_id) | BR-16 |
| Hasil lulus dibawa ke sesi ulang | assessment_results.carried_over butuh carried_from_result_id; layanan menolak perubahan baris carried_over | F06.8 |
| Hak akses Koordinator terbatas waktu (usulan) | coordinator_access_grants: valid_until >= valid_from; satu hak aktif per akun per prodi; pencabutan wajib beralasan | v7, BR-07 |
| Item revisi dari poin wajib | revision_items UNIQUE (feedback_point_id) | F09.1 |
| Persetujuan revisi empat dosen | revision_approvals UNIQUE (revision_submission_id, lecturer_role); selesai bila empat approved (layanan) | BR-11 |
| Nilai akhir satu per fase | final_grades UNIQUE (ta_group_id, student_id, phase); finalized butuh NA, huruf, hash | BR-12 |
| Dokumen resmi unik dan dapat diverifikasi | official_documents UNIQUE document_number, verification_code; content_hash SHA-256 | BR-10, F00.9 |
| Tanda tangan digital lengkap | document_endorsements: digital_signature butuh signature + signing_key_id | F00.9 |
| SKL dari pindaian | official_documents: graduation_letter berstatus valid butuh scan_file_id | BR-14 |
| Satu kunci aktif per penanda tangan | signing_keys UNIQUE (user_id) WHERE is_active | T7 |
| Siap yudisium | graduation_statuses: is_yudisium_ready butuh graduation_letter_id | BR-14 |

## 6. Status

| Kolom | Transisi |
|---|---|
| `assessment_sessions.status` | active → passed, failed (berita acara memuat Tidak Lulus), atau cancelled; failed → sesi baru active (Koordinator) |
| `assessment_submissions.status` | pending_supervisor → (pending_baaf bila dikonfigurasi) → pending_coordinator → awaiting_time → awaiting_venue → scheduled → in_revision → completed; rejected (kembali ke rejected_step); failed bila berita acara memuat Tidak Lulus |
| `assessment_schedules.status` | awaiting_venue → published |
| `score_sheets.status` | draft → submitted (terkunci, hash) → unlocked → submitted |
| `assessment_minutes.status` | draft → submitted (Ketua Sidang/Pembimbing 1) → confirmed (dikonfirmasi Pembimbing 2, Penguji 1, Penguji 2); kirim ulang = versi baru |
| `revisions.status` | open → submitted → returned/submitted … → completed |
| `final_grades.status` | draft → finalized (hash + Rekap Nilai bertanda tangan) → published |
| `final_artifacts.status` | draft → submitted → supervisor_returned/supervisor_approved → baaf_returned/accepted |
| `official_documents.status` | draft → pending_endorsement → valid; revoked |

## 7. Integrasi dengan Modul 1

| Kontrak | Sumber data Modul 2 |
|---|---|
| AssessmentStatusProvider (dibaca Dashboard & Workspace Modul 1) | assessment_sessions (sesi aktif, riwayat) + assessment_submissions (status, completed_at) + assessment_results |
| FileAccessResolver Modul 2 (tag modul1.file_access) | submission_file_marks, revision_submissions, final_artifacts, official_documents, report_exports |
| CoordinatorAccessResolver (usulan v7, Modul 1) | coordinator_access_grants: daftar prodi yang dapat dikelola akun selain peran Koordinator; dipakai middleware ability modul2:coordinator |
| ExaminerAssignmentService (ditulis Modul 1) | Penguji tetap di group_lecturers; Modul 2 menyalin peserta ke schedule_participants saat jadwal dibuat |

## 8. Yang perlu disepakati dengan Kelompok 4

- Persetujuan nama tabel dan kepemilikan per fitur Modul 2 (bagian 2), lalu dicatat di Keputusan Struktur Repo dan `docs/ERD.md`.
- Indeks UNIQUE `ta_groups (id, study_program_id)` untuk FK komposit (sudah dipakai ERD v1.8 pada tabel lain).
- **v7:** tabel `coordinator_access_grants` milik Modul 1 (fitur Accounts) atau cukup dicatat di Modul 2; usulan kami: Modul 1, karena BAAF mengelola akun di sana dan middleware Sanctum membaca kemampuan dari sana.
- **v7:** peran global baru `Admin SDI` dan `BAA` pada seeder akun Modul 1 (spatie, tanpa teams).
- **v7:** kegiatan yang gagal tetap memakai `stages` yang sama; nomor sesi tidak memengaruhi konfigurasi prodi.
- Penetapan penguji: prototipe menaruh halaman di Modul 1 (UC-M03-21), Route API v3 menaruhnya di Modul 2. Penyimpanan tetap `group_lecturers`.
- Dokumen resmi buatan sistem (STMS, Rekap Nilai, PDF daftar hadir/feedback/berita acara) dan tanda tangan digital (Q-03) perlu keputusan bersama dosen Kriptografi.
- Kategori keputusan (`result_classifications`) perlu atribut penanda lulus dan urutan agar saran keputusan, status sesi gagal, dan syarat STMS tidak bergantung pada teks label (T2).
- Konfigurasi sesi jadwal (S1IF: 4 sesi) dan ada/tidaknya langkah BAAF pada rantai approval disimpan di `program_configurations.parameters`.

> DDL referensi: `ERD-modul2-referensi.sql` (bukan migrasi; migrasi ditulis di `schema/`).
