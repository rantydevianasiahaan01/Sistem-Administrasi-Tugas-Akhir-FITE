# ERD — Sistem Administrasi TA Paperless FITE (Modul 1)

> **Versi:** v1.8.2 (7 Desember 2026) · **DBMS:** PostgreSQL 17
> **Sumber:** migrasi `schema/migrations/20261127000001…08` (ERD v1.8.1) dan `20261204000009` (draf pengumuman); sebelumnya `drawDB_ERD_Modul1_v1.8_Part1–4.sql`, `ref/Perubahan_ERD_v1.8_30Nov.md`
> **Cakupan:** 54 tabel, 112 FK (10 di antaranya komposit). Dicocokkan dengan `ta_paperless_test` pada 7 Desember 2026

Dokumen ini merangkum skema basis data Modul 1 dalam bentuk diagram Mermaid per domain, plus catatan aturan integritas dan daftar nilai kolom. Diagram memakai tipe kolom yang disederhanakan (`varchar`, `bigint`, dst.) dan tidak menampilkan `created_at`/`updated_at` (ada di hampir semua tabel, boleh NULL). Bila dokumen ini dan migrasi berbeda, **migrasi yang berlaku**; ringkasan migrasi ada di [SCHEMA.md](SCHEMA.md). Tabel Modul 2 (Kelompok 5) ada di [ERD-modul2.md](ERD-modul2.md).

---

## Daftar Isi

1. [Ringkasan Domain](#1-ringkasan-domain)
2. [Master Data, Pengguna & Peran](#2-master-data-pengguna--peran)
3. [Pendaftaran & Kelompok TA](#3-pendaftaran--kelompok-ta)
4. [Konfigurasi Prodi, Tahapan & Penilaian](#4-konfigurasi-prodi-tahapan--penilaian)
5. [Bimbingan (Jadwal, MoM, LA, Form)](#5-bimbingan)
6. [Dokumen & Cek Similaritas](#6-dokumen--cek-similaritas)
7. [Pengumuman, Notifikasi & Impor Pengguna](#7-pengumuman-notifikasi--impor-pengguna)
8. [Tabel Bawaan Laravel, spatie & Sanctum](#8-tabel-bawaan-laravel-spatie--sanctum)
9. [Aturan Integritas Penting](#9-aturan-integritas-penting)
10. [Daftar Nilai Kolom (CHECK)](#10-daftar-nilai-kolom-check)
11. [Riwayat Perubahan](#11-riwayat-perubahan)

---

## 1. Ringkasan Domain

| Domain | Tabel |
|---|---|
| Master data | `study_programs`, `academic_periods`, `rooms` |
| Pengguna & peran | `users`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `coordinator_account_holders` |
| Pendaftaran | `ta_registrations`, `registration_requirement_items`, `eligibility_requirements` |
| Kelompok & judul | `ta_groups`, `group_members`, `group_lecturers`, `title_proposals`, `topics`, `title_change_requests`, `group_change_requests` |
| Konfigurasi prodi | `program_configurations`, `stages`, `stage_approval_steps`, `required_documents`, `timeline_activities`, `form_templates` |
| Penilaian | `assessment_components`, `component_assessor_shares`, `grade_scales`, `result_classifications` |
| Bimbingan | `guidance_schedules`, `minutes_of_meetings`, `mom_attendances`, `action_items`, `weekly_activity_reports`, `la_feedbacks`, `guidance_forms`, `google_calendar_tokens` |
| Dokumen | `files`, `document_submissions`, `document_reviews`, `similarity_checks` |
| Informasi | `announcements`, `announcement_attachments`, `announcement_study_program`, `notifications` |
| Administrasi | `user_imports` |
| Infrastruktur | `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens` |

---

## 2. Master Data, Pengguna & Peran

```mermaid
erDiagram
    study_programs ||--o{ academic_periods : "memiliki"
    study_programs ||--o{ users : "prodi pengguna"
    users ||--o{ users : "password_reset_by"
    roles ||--o{ model_has_roles : ""
    users ||--o{ model_has_roles : "model_id"
    users ||--o{ coordinator_account_holders : "coordinator_user_id"
    users ||--o{ coordinator_account_holders : "lecturer_id"
    users ||--o{ coordinator_account_holders : "assigned_by"

    study_programs {
        bigserial id PK
        varchar code UK
        varchar name
        boolean is_active
        timestamptz created_at
        timestamptz updated_at
    }
    academic_periods {
        bigserial id PK
        bigint study_program_id FK
        varchar name
        varchar semester
        date start_date
        date end_date
        varchar status
    }
    rooms {
        bigserial id PK
        varchar name UK
        varchar location
        int capacity
        boolean is_active
    }
    users {
        bigserial id PK
        varchar username
        varchar name
        varchar account_type
        varchar password
        bigint study_program_id FK "nullable"
        varchar class
        boolean is_active
        boolean must_change_password
        bigint password_reset_by FK
        timestamptz password_reset_at
        varchar password_reset_identity
        varchar remember_token
    }
    roles {
        bigserial id PK
        varchar name
        varchar guard_name
    }
    model_has_roles {
        bigint role_id PK,FK
        varchar model_type PK
        bigint model_id PK,FK
    }
    coordinator_account_holders {
        bigserial id PK
        bigint coordinator_user_id FK
        bigint lecturer_id FK
        date started_at
        date ended_at
        bigint assigned_by FK
    }
```

Catatan:
- **Satu peran global per akun** — spatie dipakai tanpa mode *teams* (`roles.team_id`, `model_has_roles.team_id`, `users.active_team_id` dihapus di v1.8).
- `users` tidak punya kolom `email` (login dengan `username`). `username` wajib huruf kecil (`users_username_lowercase_check`) dan unik tanpa memandang huruf (`lower(username)`).
- `users.account_type` = `student`, `lecturer`, `coordinator`, `baaf`, `service` (enum `AccountType`). Nilainya tidak berubah setelah akun dibuat; pindah peran berarti membuat akun baru. Akun `coordinator` wajib punya `study_program_id`, dan tiap prodi hanya boleh punya satu akun Koordinator aktif.
- `coordinator_account_holders` mencatat dosen mana yang memegang akun Koordinator pada rentang waktu tertentu (akun Koordinator bersifat jabatan, bukan personal). Satu pemegang aktif (`ended_at IS NULL`) per akun; `ended_at ≥ started_at`.
- `academic_periods.status` = `draft`/`active`/`inactive`, satu periode `active` per prodi; `semester` = `odd`/`even`; `end_date > start_date`; unik `(study_program_id, name, semester)`.

---

## 3. Pendaftaran & Kelompok TA

```mermaid
erDiagram
    users ||--o{ ta_registrations : "student_id / decided_by"
    academic_periods ||--o{ ta_registrations : ""
    ta_registrations ||--o{ registration_requirement_items : ""
    eligibility_requirements ||--o{ registration_requirement_items : ""
    files ||--o{ registration_requirement_items : "proof_file_id"

    study_programs ||--o{ ta_groups : ""
    academic_periods ||--o{ ta_groups : ""
    users ||--o{ ta_groups : "created_by"
    ta_groups ||--o{ group_members : ""
    users ||--o{ group_members : "student_id"
    ta_registrations ||--o{ group_members : ""

    ta_groups ||--o{ title_proposals : ""
    files ||--o{ title_proposals : "short_proposal_file_id"
    users ||--o{ title_proposals : "submitted/selected/validated_by"

    ta_groups ||--o{ group_lecturers : ""
    users ||--o{ group_lecturers : "lecturer_id / assigned_by"
    title_proposals ||--o{ group_lecturers : "source_proposal_id"

    users ||--o{ topics : "lecturer_id / verified_by"
    study_programs ||--o{ topics : ""

    ta_groups ||--o{ title_change_requests : ""
    ta_groups ||--o{ group_change_requests : ""
    users ||--o{ title_change_requests : "requested_by / decided_by"
    users ||--o{ group_change_requests : "requester_id / decided_by"

    ta_registrations {
        bigserial id PK
        bigint student_id FK
        bigint academic_period_id FK
        varchar status
        timestamptz submitted_at
        bigint decided_by FK
        timestamptz decided_at
        text decision_reason
        jsonb decision_history
    }
    registration_requirement_items {
        bigserial id PK
        bigint ta_registration_id FK
        bigint eligibility_requirement_id FK
        varchar selected_alternative
        varchar value
        bigint proof_file_id FK
        varchar check_result
        boolean needs_fix
    }
    ta_groups {
        bigserial id PK
        bigint study_program_id FK
        bigint academic_period_id FK
        varchar name
        int sequence_number
        varchar official_code
        varchar current_title
        varchar room_stage
        int config_version
        jsonb config_snapshot
        boolean is_published
        timestamptz published_at
        bigint created_by FK
    }
    group_members {
        bigserial id PK
        bigint ta_group_id FK
        bigint student_id FK
        bigint ta_registration_id FK
        boolean is_active
        timestamptz joined_at
        timestamptz left_at
    }
    title_proposals {
        bigserial id PK
        bigint ta_group_id FK
        varchar title
        text description
        varchar field
        bigint short_proposal_file_id FK
        varchar status
        bigint submitted_by FK
        timestamptz submitted_at
        bigint selected_by FK
        timestamptz selected_at
        text rejection_reason
        bigint validated_by FK
        timestamptz validated_at
        text validation_note
    }
    group_lecturers {
        bigserial id PK
        bigint ta_group_id FK
        bigint lecturer_id FK
        varchar role "supervisor_1 / supervisor_2 / examiner_1 / examiner_2"
        bigint source_proposal_id FK
        bigint assigned_by FK
        timestamptz assigned_at
        boolean is_active
        timestamptz revoked_at
        text quota_override_reason
    }
    topics {
        bigserial id PK
        bigint lecturer_id FK
        bigint study_program_id FK
        varchar title
        text description
        varchar field
        varchar status
        bigint verified_by FK
        timestamptz verified_at
        text note
    }
    title_change_requests {
        bigserial id PK
        bigint ta_group_id FK
        bigint requested_by FK
        varchar old_title
        varchar new_title
        text new_scope
        text reason
        varchar status
        bigint decided_by FK
        timestamptz decided_at
        text note
    }
    group_change_requests {
        bigserial id PK
        bigint ta_group_id FK
        bigint requester_id FK
        varchar type
        jsonb proposal
        text reason
        varchar status
        bigint decided_by FK
        timestamptz decided_at
        text note
    }
```

Catatan:
- `ta_groups.(academic_period_id, study_program_id)` → FK komposit ke `academic_periods.(id, study_program_id)` agar periode dan prodi kelompok selalu konsisten.
- `ta_groups.config_snapshot` + `config_version` membekukan konfigurasi prodi saat kelompok dibuat, sehingga perubahan konfigurasi tidak merusak kelompok yang sedang berjalan.
- `group_lecturers` dimiliki fitur **Grouping** (Modul 1). Peran: `supervisor_1` (Pembimbing Utama), `supervisor_2` (Pembimbing Pendamping), `examiner_1`, `examiner_2`. Baris `examiner_1`/`examiner_2` ditulis Modul 2 **hanya** lewat kontrak `ExaminerAssignmentService` dengan `assigned_by` = akun Koordinator.
- `ta_registrations.status` = `draft`/`pending`/`eligible`/`needs_fix`/`ineligible`; `decision_reason` wajib bila `needs_fix` atau `ineligible`. Satu pendaftaran per mahasiswa per periode.
- `ta_groups`: `sequence_number ≥ 1`, unik per prodi-periode (dasar nama `TAIF-n`), nama juga unik per prodi-periode; `room_stage` = `a`/`b`/`c` (tahap ruang kelompok, FR-M03-11).
- `title_proposals`: satu usulan aktif (`pending_lecturer`/`selected`/`approved`) per kelompok.

---

## 4. Konfigurasi Prodi, Tahapan & Penilaian

```mermaid
erDiagram
    academic_periods ||--o{ program_configurations : ""
    academic_periods ||--o{ stages : ""
    stages ||--o{ stage_approval_steps : ""
    stages ||--o{ required_documents : ""
    academic_periods ||--o{ timeline_activities : ""
    stages |o--o{ timeline_activities : "stage_id (opsional)"
    academic_periods ||--o{ eligibility_requirements : ""
    academic_periods ||--o{ assessment_components : ""
    assessment_components |o--o{ assessment_components : "parent_id"
    assessment_components ||--o{ component_assessor_shares : ""
    academic_periods ||--o{ grade_scales : ""
    academic_periods ||--o{ result_classifications : ""
    academic_periods ||--o{ form_templates : ""
    files ||--o{ form_templates : "file_id"
    users ||--o{ form_templates : "uploaded_by"

    program_configurations {
        bigserial id PK
        bigint study_program_id FK
        bigint academic_period_id FK
        jsonb parameters
        int version
    }
    stages {
        bigserial id PK
        bigint study_program_id FK
        bigint academic_period_id FK
        varchar name
        int order
        varchar phase
        varchar mode
        boolean is_active
    }
    stage_approval_steps {
        bigserial id PK
        bigint stage_id FK
        int step_order
        varchar approver_role
    }
    required_documents {
        bigserial id PK
        bigint stage_id FK
        varchar name
        varchar allowed_formats
        int max_size_mb
        varchar scope
        boolean is_required
        decimal turnitin_limit
        decimal genai_limit
        boolean is_active
    }
    timeline_activities {
        bigserial id PK
        bigint academic_period_id FK
        bigint stage_id FK
        varchar activity_type
        varchar name
        int week_number
        timestamptz normal_open_at
        timestamptz normal_close_at
        timestamptz extra_open_at
        timestamptz extra_close_at
    }
    eligibility_requirements {
        bigserial id PK
        bigint study_program_id FK
        bigint academic_period_id FK
        varchar name
        varchar value_type
        varchar min_value
        jsonb alternatives
        boolean requires_proof
        boolean is_active
    }
    assessment_components {
        bigserial id PK
        bigint study_program_id FK
        bigint academic_period_id FK
        varchar phase
        bigint parent_id FK
        varchar name
        decimal weight
        varchar responsible_role
        jsonb rubric
    }
    component_assessor_shares {
        bigserial id PK
        bigint assessment_component_id FK
        varchar assessor_role
        decimal share
    }
    grade_scales {
        bigserial id PK
        bigint study_program_id FK
        bigint academic_period_id FK
        varchar letter
        decimal grade_point
        decimal min_score
        decimal max_score
        boolean is_min_pass
        boolean is_max_extra_window
    }
    result_classifications {
        bigserial id PK
        bigint study_program_id FK
        bigint academic_period_id FK
        varchar name
        text description
        int order
    }
    form_templates {
        bigserial id PK
        bigint study_program_id FK
        bigint academic_period_id FK
        varchar type
        bigint file_id FK
        boolean is_active
        bigint uploaded_by FK
        timestamptz uploaded_at
    }
```

Catatan:
- Semua tabel konfigurasi per prodi-per periode memakai FK komposit `(academic_period_id, study_program_id)` → `academic_periods`.
- `assessment_components` berbentuk pohon (self-reference `parent_id`) untuk komponen dan sub-komponen nilai.

---

## 5. Bimbingan

```mermaid
erDiagram
    ta_groups ||--o{ guidance_schedules : ""
    users ||--o{ guidance_schedules : "requested_by / lecturer_id"
    guidance_schedules ||--o| minutes_of_meetings : "1 jadwal = maks 1 MoM"
    ta_groups ||--o{ minutes_of_meetings : ""
    files ||--o{ minutes_of_meetings : "file_id"
    minutes_of_meetings ||--o{ mom_attendances : ""
    users ||--o{ mom_attendances : ""
    minutes_of_meetings ||--o{ action_items : "mom_id"
    minutes_of_meetings |o--o{ action_items : "completed_in_mom_id"
    ta_groups ||--o{ weekly_activity_reports : ""
    files ||--o{ weekly_activity_reports : ""
    weekly_activity_reports ||--o{ la_feedbacks : ""
    users ||--o{ la_feedbacks : "coordinator_id"
    ta_groups ||--o{ guidance_forms : ""
    files ||--o{ guidance_forms : ""
    users ||--o| google_calendar_tokens : ""

    guidance_schedules {
        bigserial id PK
        bigint ta_group_id FK
        bigint requested_by FK
        bigint lecturer_id FK
        timestamptz scheduled_at
        varchar mode
        varchar location_or_link
        text agenda
        varchar status
        timestamptz proposed_at
        text reject_reason
        timestamptz confirmed_at
        varchar google_event_id
    }
    minutes_of_meetings {
        bigserial id PK
        bigint ta_group_id FK
        bigint guidance_schedule_id FK,UK
        int week_number
        int sequence_number
        date meeting_date
        time start_time
        time end_time
        varchar place_mode
        bigint file_id FK
        varchar status
        bigint submitted_by FK
        bigint approved_by FK
        timestamptz approved_at
        text return_note
        bigint cancelled_by FK
        text cancel_reason
    }
    mom_attendances {
        bigserial id PK
        bigint mom_id FK
        bigint user_id FK
        varchar participant_type
        varchar attendance_status
    }
    action_items {
        bigserial id PK
        bigint mom_id FK
        varchar description
        varchar status
        timestamptz completed_at
        bigint completed_in_mom_id FK
    }
    weekly_activity_reports {
        bigserial id PK
        bigint ta_group_id FK
        int week_number
        date period_start
        date period_end
        bigint file_id FK
        varchar status
        boolean is_late
        bigint submitted_by FK
        timestamptz submitted_at
        bigint approved_by FK
        timestamptz approved_at
        text return_note
        bigint cancelled_by FK
        text cancel_reason
    }
    la_feedbacks {
        bigserial id PK
        bigint weekly_activity_report_id FK
        bigint coordinator_id FK
        varchar type
        text content
    }
    guidance_forms {
        bigserial id PK
        bigint ta_group_id FK
        bigint student_id FK
        varchar phase
        bigint file_id FK
        varchar status
        bigint validated_by FK
        timestamptz validated_at
        text revision_note
    }
    google_calendar_tokens {
        bigserial id PK
        bigint user_id FK,UK
        text access_token
        text refresh_token
        timestamptz expires_at
    }
```

---

## 6. Dokumen & Cek Similaritas

```mermaid
erDiagram
    users ||--o{ files : "uploaded_by"
    ta_groups |o--o{ files : ""
    stages |o--o{ files : ""
    ta_groups ||--o{ document_submissions : ""
    required_documents ||--o{ document_submissions : ""
    users |o--o{ document_submissions : "student_id"
    files |o--o{ document_submissions : ""
    document_submissions ||--o{ document_reviews : ""
    users ||--o{ document_reviews : "reviewer_id"
    document_submissions ||--o| similarity_checks : ""
    ta_groups ||--o{ similarity_checks : ""
    stages ||--o{ similarity_checks : ""
    files ||--o{ similarity_checks : "turnitin/genai proof"
    users |o--o{ similarity_checks : "validated_by"

    files {
        bigserial id PK
        varchar original_name
        varchar stored_name
        varchar path
        varchar mime_type
        bigint size
        char checksum_sha256
        int version
        boolean is_active
        bigint uploaded_by FK
        bigint ta_group_id FK
        bigint stage_id FK
        timestamptz uploaded_at
    }
    document_submissions {
        bigserial id PK
        bigint ta_group_id FK
        bigint required_document_id FK
        bigint student_id FK "null jika dokumen kelompok"
        bigint file_id FK
        varchar status
    }
    document_reviews {
        bigserial id PK
        bigint document_submission_id FK
        bigint reviewer_id FK
        varchar decision
        text comment
        timestamptz reviewed_at
    }
    similarity_checks {
        bigserial id PK
        bigint ta_group_id FK
        bigint study_program_id FK
        bigint stage_id FK
        bigint document_submission_id FK,UK
        decimal turnitin_percent
        bigint turnitin_proof_file_id FK
        decimal genai_percent
        bigint genai_proof_file_id FK
        varchar status
        boolean turnitin_passed
        boolean genai_passed
        bigint validated_by FK
        varchar validator_account_type
        timestamptz validated_at
        text note
        jsonb validation_history
        timestamptz supervisor_notified_at
    }
```

Catatan:
- `files` adalah penyimpanan berkas terpusat yang dirujuk oleh semua tabel lain (versi + checksum SHA-256).
- `similarity_checks` memakai FK komposit ke `ta_groups.(id, study_program_id)` dan ke `users.(id, account_type, study_program_id)` agar validator berasal dari prodi yang sama dan tipe akunnya tercatat; `validator_account_type` hanya boleh `coordinator`. `note` wajib bila `status = failed`; persentase 0–100.
- `document_submissions` unik `(ta_group_id, required_document_id, student_id) NULLS NOT DISTINCT` (dokumen kelompok punya `student_id` NULL). `document_reviews.comment` wajib bila `decision = revision_needed`.
- `files.checksum_sha256` harus 64 karakter heksadesimal huruf kecil; `size ≥ 0`.

---

## 7. Pengumuman, Notifikasi & Impor Pengguna

```mermaid
erDiagram
    users ||--o{ announcements : "created_by"
    announcements ||--o{ announcement_attachments : ""
    files ||--o{ announcement_attachments : ""
    announcements ||--o{ announcement_study_program : ""
    study_programs ||--o{ announcement_study_program : ""
    users ||--o{ notifications : "notifiable_id"
    users ||--o{ user_imports : "imported_by"
    files |o--o{ user_imports : "credentials_file_id"

    announcements {
        bigserial id PK
        varchar category
        varchar title
        text content
        varchar target_type
        boolean is_pinned
        date expires_at
        varchar published_place
        timestamptz published_at "NULL = draf (v1.8.2)"
        bigint created_by FK
    }
    announcement_attachments {
        bigserial id PK
        bigint announcement_id FK
        bigint file_id FK
        boolean is_active
        timestamptz uploaded_at
        timestamptz replaced_at
    }
    announcement_study_program {
        bigint announcement_id PK,FK
        bigint study_program_id PK,FK
    }
    notifications {
        uuid id PK
        varchar type
        varchar notifiable_type
        bigint notifiable_id FK
        jsonb data
        timestamptz read_at
    }
    user_imports {
        bigserial id PK
        bigint imported_by FK
        varchar file_name
        int total_rows
        int success_count
        int failed_count
        jsonb failed_rows
        varchar status
        bigint credentials_file_id FK
        timestamptz credentials_downloaded_at
        timestamptz credentials_purged_at
    }
```

Catatan:
- File kredensial hasil impor pengguna dicatat waktu unduh dan waktu pemusnahannya (`credentials_purged_at`) agar password awal tidak tersimpan lebih lama dari perlu.
- `announcements.published_at` boleh NULL sejak v1.8.2 (migrasi `20261204000009`): NULL berarti draf. Daftar pengumuman terbit memakai indeks parsial `announcements_published_listing_index (is_pinned DESC, published_at DESC) WHERE published_at IS NOT NULL`.

---

## 8. Tabel Bawaan Laravel, spatie & Sanctum

```mermaid
erDiagram
    users ||--o{ personal_access_tokens : "tokenable_id"
    permissions ||--o{ model_has_permissions : ""
    permissions ||--o{ role_has_permissions : ""
    roles ||--o{ role_has_permissions : ""

    personal_access_tokens {
        bigserial id PK
        varchar tokenable_type
        bigint tokenable_id FK
        text name
        varchar token UK
        text abilities "modul1:* / modul2:*"
        timestamptz last_used_at
        timestamptz expires_at
    }
    permissions {
        bigserial id PK
        varchar name
        varchar guard_name
    }
    model_has_permissions {
        bigint permission_id PK,FK
        varchar model_type PK
        bigint model_id PK
    }
    role_has_permissions {
        bigint permission_id PK,FK
        bigint role_id PK,FK
    }
```

Tabel infrastruktur tanpa relasi: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` (struktur standar Laravel).

---

## 9. Aturan Integritas Penting

| Aturan | Implementasi |
|---|---|
| BR-33 — satu penguji per peran per kelompok, dosen tidak merangkap | Indeks unik parsial `group_lecturers (ta_group_id, role) WHERE is_active` dan `(ta_group_id, lecturer_id) WHERE is_active`; lapis pertama di layanan → **HTTP 409** |
| Konsistensi prodi–periode | FK komposit `(academic_period_id, study_program_id)` → `academic_periods` di semua tabel konfigurasi dan `ta_groups` |
| Satu MoM per jadwal bimbingan | `minutes_of_meetings.guidance_schedule_id` UNIQUE |
| Satu cek similaritas per submisi | `similarity_checks.document_submission_id` UNIQUE |
| Satu token kalender per pengguna | `google_calendar_tokens.user_id` UNIQUE |
| Peran pengguna | Satu peran global per akun (spatie `'teams' => false`) |
| Satu yang aktif | Indeks unik parsial: periode `active` per prodi, akun Koordinator aktif per prodi, pemegang aktif per akun Koordinator, template form aktif per jenis, kelompok aktif per mahasiswa, usulan judul aktif per kelompok, dan dua indeks BR-33 di atas |
| Satu baris per kombinasi | `UNIQUE NULLS NOT DISTINCT` di `document_submissions` dan `guidance_forms (ta_group_id, phase, student_id)`; unik biasa antara lain `weekly_activity_reports (ta_group_id, week_number)`, `minutes_of_meetings (ta_group_id, week_number, sequence_number)`, `ta_registrations (student_id, academic_period_id)` |
| Alasan/catatan wajib (v1.8.1) | `ta_registrations.decision_reason` (needs_fix/ineligible), `document_reviews.comment` (revision_needed), `similarity_checks.note` (failed) |
| Rentang nilai (v1.8.1) | Persentase dan bobot 0–100 (`required_documents` batas Turnitin/GenAI, `similarity_checks`, `assessment_components.weight`, `component_assessor_shares.share`, `grade_scales` dengan `min_score ≤ max_score`); urutan/versi ≥ 1 (`stages.order`, `stage_approval_steps.step_order`, `program_configurations.version`, `ta_groups.sequence_number`); `week_number ≥ 0`; `rooms.capacity > 0`, `required_documents.max_size_mb > 0`; jendela waktu tutup ≥ buka |

Pelanggaran di aplikasi dipetakan oleh `bootstrap/app.php`: SQLSTATE `23505` (unik) dan `23503` (FK) → **409**, `23514` (CHECK) → **422**.

> **Catatan drawDB:** file SQL Part 1–4 khusus untuk impor ke drawDB; FK komposit dipecah per kolom supaya setiap garis relasi tergambar. Jangan dipakai sebagai DDL migrasi. File itu belum memuat perubahan v1.8.1 dan v1.8.2.

---

## 10. Daftar Nilai Kolom (CHECK)

Semua kolom berikut bertipe `varchar` dengan `CHECK (kolom IN (...))`.

| Tabel.kolom | Nilai |
|---|---|
| `users.account_type` | `student`, `lecturer`, `coordinator`, `baaf`, `service` |
| `academic_periods.semester` / `.status` | `odd`, `even` / `draft`, `active`, `inactive` |
| `stages.phase`, `assessment_components.phase`, `guidance_forms.phase` | `ta_1`, `ta_2` |
| `stages.mode` | `approval_chain`, `timeline_only` |
| `stage_approval_steps.approver_role` | `supervisor`, `coordinator` |
| `required_documents.scope` | `per_group`, `per_student` |
| `timeline_activities.activity_type` | `ta_activity`, `info` |
| `eligibility_requirements.value_type` | `number`, `letter`, `file_only` |
| `assessment_components.responsible_role`, `component_assessor_shares.assessor_role` | `supervisor`, `examiner_1`, `examiner_2`, `coordinator` |
| `form_templates.type` | `mom`, `la`, `spm_sempro` |
| `ta_registrations.status` | `draft`, `pending`, `eligible`, `needs_fix`, `ineligible` |
| `registration_requirement_items.check_result` | `met`, `not_met` |
| `ta_groups.room_stage` | `a`, `b`, `c` |
| `group_lecturers.role` | `supervisor_1`, `supervisor_2`, `examiner_1`, `examiner_2` |
| `title_proposals.status` | `pending_lecturer`, `selected`, `rejected`, `approved` |
| `topics.status` | `pending`, `verified`, `rejected`, `closed` |
| `title_change_requests.status`, `group_change_requests.status` | `pending`, `approved`, `rejected` |
| `group_change_requests.type` | `supervisor_change`, `member_change` |
| `guidance_schedules.mode` / `.status` | `online`, `offline` / `pending`, `confirmed`, `rejected`, `rescheduled` |
| `minutes_of_meetings.status`, `weekly_activity_reports.status` | `pending`, `approved`, `returned`, `cancelled` |
| `mom_attendances.participant_type` / `.attendance_status` | `member`, `lecturer` / `present`, `excused`, `absent` |
| `action_items.status` | `open`, `done` |
| `la_feedbacks.type` | `evaluation`, `direction`, `progress_note` |
| `guidance_forms.status` | `pending`, `approved`, `revision_requested` |
| `document_submissions.status` | `not_uploaded`, `pending_review`, `approved`, `revision_needed` |
| `document_reviews.decision` | `approved`, `revision_needed` |
| `similarity_checks.status` | `pending`, `passed`, `failed` |
| `announcements.category` / `.target_type` | `fite`, `baaf`, `coordinator`, `info` / `all`, `program` |
| `user_imports.status` | `queued`, `done`, `failed` |

---

## 11. Riwayat Perubahan

### v1.8.1 → v1.8.2 (4 Desember 2026, migrasi `20261204000009`)

| Perubahan | Tabel |
|---|---|
| `published_at` boleh NULL (NULL = draf pengumuman, FR-M00-08) + indeks parsial daftar terbit | `announcements` |

### v1.8 → v1.8.1 (27 November 2026, migrasi `20261127000001…08`)

Tidak ada tabel atau kolom baru; v1.8.1 menambahkan constraint yang belum tertulis di v1.8 dan menetapkan daftar nilai (bagian 10).

| Perubahan | Tabel |
|---|---|
| Username huruf kecil (`users_username_lowercase_check`) dan unik `lower(username)` | `users` |
| Daftar `account_type` ditetapkan; akun `coordinator` wajib punya prodi; satu Koordinator aktif per prodi | `users` |
| `status` periode `draft`/`active`/`inactive`, `semester` `odd`/`even`, `end_date > start_date` | `academic_periods` |
| Alasan wajib untuk keputusan `needs_fix`/`ineligible` | `ta_registrations` |
| Komentar wajib untuk keputusan `revision_needed` | `document_reviews` |
| Catatan wajib untuk hasil `failed`; validator hanya `coordinator` | `similarity_checks` |
| Daftar nilai `role` ditetapkan `supervisor_1`/`supervisor_2`/`examiner_1`/`examiner_2` (diagram v1.8 menulis `supervisor`) | `group_lecturers` |
| CHECK rentang 0–100, ≥ 0, ≥ 1, > 0, dan jendela waktu (lihat bagian 9) | konfigurasi, penilaian, file, bimbingan |

### v1.7 → v1.8 (30 November 2026)

| Kode | Perubahan | Tabel |
|---|---|---|
| Q1 | Hapus `active_team_id` (fitur Ganti Peran dihapus, FR-M00-02) | `users` |
| Q2 | Hapus `team_id`; PK menjadi `(role_id, model_type, model_id)` | `roles`, `model_has_roles` |
| Q3 | Hapus `team_id`; PK menjadi `(permission_id, model_type, model_id)` | `model_has_permissions` |
| Q4 | Kepemilikan penguji lewat `ExaminerAssignmentService` | `group_lecturers` |
| Q5 | `abilities` berisi `modul1:*` / `modul2:*` | `personal_access_tokens` |

**Perlu konfirmasi:** Kelompok 5 tidak memakai spatie *teams* di Modul 2 (tabel spatie dipakai bersama; perubahan perlu label `ack:k5`, NFR-24).
