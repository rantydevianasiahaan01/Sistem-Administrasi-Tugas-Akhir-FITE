# Perubahan ERD Modul 1 v1.7 → v1.8 (PostgreSQL 17) — 30 November 2026

Basis: ERD v1.7 (29 Nov), Keputusan Struktur Repo Modul 1 (30 Nov) §8.4, SRS Revisi 30 Nov (FR-M00-02, FR-M00-15, FR-M03-13).
Tetap **54 tabel** dan **112 relasi** (kolom yang dihapus tidak punya FK). File drawDB v1.7 Part 1–4 digantikan v1.8 Part 1–4.

## Ringkasan perubahan

| Kode | Perubahan | Tabel | Alasan |
|---|---|---|---|
| Q1 | Kolom `active_team_id` dihapus | users | Ganti Peran dihapus (26 Nov); FR-M00-02 Rev30Nov: kolom tidak dibuat di migrasi |
| Q2 | Kolom `team_id` dihapus; PK menjadi `(role_id, model_type, model_id)` | roles, model_has_roles | spatie dipakai **tanpa mode teams** (satu peran global per akun). Selain itu, di PostgreSQL kolom anggota PRIMARY KEY otomatis NOT NULL, jadi PK lama dengan `team_id` kosong akan gagal diisi |
| Q3 | Kolom `team_id` dihapus; PK menjadi `(permission_id, model_type, model_id)` | model_has_permissions | Sama dengan Q2 |
| Q4 | Komentar kepemilikan penguji | group_lecturers | Dimiliki fitur `Grouping`; `examiner_1`/`examiner_2` ditulis Modul 2 hanya lewat `ExaminerAssignmentService`, `assigned_by` = akun Koordinator |
| Q5 | Komentar ability token | personal_access_tokens | `abilities` berisi `modul1:*` / `modul2:*`; tipe kolom tetap `text` |

Part 2 dan Part 3 hanya berganti kepala versi.

## Yang tetap (sudah sesuai keputusan 30 Nov)

- Penguji: indeks unik parsial `group_lecturers (ta_group_id, role) WHERE is_active` dan `(ta_group_id, lecturer_id) WHERE is_active` (BR-33, lapis kedua setelah HTTP 409 di layanan).
- Seluruh partial unique index, `UNIQUE NULLS NOT DISTINCT`, CHECK, FK komposit, dan 66 indeks FK dari v1.7.
- Kepemilikan 54 tabel per fitur (Keputusan Struktur Repo §3.3).

## Dampak ke migrasi Sequelize dan konfigurasi

1. Tabel `users`: jangan buat `active_team_id`.
2. Migrasi spatie: tulis tabel `roles`, `model_has_roles`, `model_has_permissions` versi **tanpa teams** (tanpa `team_id`, PK tiga kolom). `roles` tetap punya unique `(name, guard_name)`.
3. `config/permission.php`: `'teams' => false`.
4. Bila sudah ada migrasi lama dengan `team_id`, buat migrasi baru yang menghapus kolom dan mengganti PK (jangan edit migrasi yang sudah dijalankan di lingkungan bersama).

## Perlu konfirmasi

- Kelompok 5 tidak memakai spatie teams di Modul 2 (skema tabel spatie dipakai bersama; perubahan perlu label `ack:k5`, NFR-24).
- `docs/SCHEMA.md` dan rujukan "ERD v1.7" di SRS/Route API diganti ke v1.8 bila tim ingin seragam.
