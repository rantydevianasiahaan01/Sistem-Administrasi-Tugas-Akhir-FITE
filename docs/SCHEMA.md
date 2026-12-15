# Skema Database

PostgreSQL 17 (kontainer `ta-paperless-pg`, `docker-compose.yml`). Dua database: `ta_paperless` (pengembangan) dan `ta_paperless_test` (tes; dibuat oleh `docker/postgres/init/01-create-test-db.sql`).

Acuan kolom: `docs/ERD.md` (v1.8.2: migrasi 01–08 = ERD v1.8.1, ditambah migrasi 09; termasuk daftar nilai CHECK) dan `docs/ERD-modul2.md` (Modul 2). Migrasi adalah sumber kebenaran bila ada selisih.

## Skema hanya lewat `schema/`

- Semua tabel dibuat oleh migrasi **Sequelize** di `schema/migrations/`. Laravel tidak menjalankan migrasi.
- `php artisan migrate`, `migrate:*`, `db:wipe`, dan `schema:dump` **diblokir** oleh `App\Shared\Providers\SharedServiceProvider` (juga bila dipanggil dari kode). Folder `database/migrations` harus kosong (dicek `tests/Smoke/PlatformTest.php` dan CI).
- Riwayat migrasi yang sudah jalan dicatat di tabel `sequelize_meta`.
- Migrasi yang sudah dijalankan di lingkungan bersama **tidak boleh diubah**; buat migrasi baru.
- Tabel bersama Modul 1 dan Modul 2, atau tabel milik kelompok lain: PR berlabel `ack:k5` / `ack:k4`.

## Menjalankan

```powershell
Copy-Item schema\.env.example schema\.env   # sekali; nama variabel sama dengan .env Laravel
cd schema
npm install
npm run db:migrate          # ta_paperless
npm run db:migrate:test     # ta_paperless_test
npm run db:migrate:status
npm run migration:new -- nama-migrasi
npm run db:migrate:undo     # satu langkah mundur (hanya di lokal)
cd ..
```

`.\scripts\dev.ps1 -Migrate` menyalakan Docker + PostgreSQL lalu menjalankan kedua migrasi.

### Produksi (server)

Sebelum migrasi: **buat cadangan** (`scripts/backup.sh`, lihat [BACKUP.md](BACKUP.md)) dan pastikan `.env`
server berisi `DB_*` yang benar. Migrasi hanya menambah/mengubah objek dan aman dijalankan berulang;
riwayatnya dicatat di `sequelize_meta`, jadi migrasi yang sudah jalan tidak diulang.

Dengan Docker Compose (kontainer `app` sudah memuat Node + dependensi `schema/`):

```bash
# cek status tanpa mengubah apa pun
docker compose exec app npm --prefix schema run db:migrate:status
# jalankan migrasi yang belum jalan + seeder dasar (idempoten)
docker compose exec app npm --prefix schema run db:migrate
docker compose exec app php artisan db:seed --force
```

Tanpa Docker (Node.js dan dependensi `schema/` tersedia di server):

```bash
php artisan config:clear
npm --prefix schema run db:migrate
php artisan db:seed --force          # hanya bila akun/prodi dasar belum ada
php artisan optimize
```

`schema/config/config.js` membaca `schema/.env` bila ada; bila tidak, ia memakai `.env` Laravel di akar
repo. Alternatif lain: `set -a; . ./.env; set +a` sebelum perintah npm. Setelah migrasi, muat ulang
konfigurasi: `php artisan config:clear` (atau `php artisan optimize:clear`).

Uji constraint manual: `schema/tests/constraints.sql` (jalankan dengan `psql` ke `ta_paperless_test`).

## Konvensi

| Hal | Cara |
|---|---|
| Id | `bigint GENERATED ... AS IDENTITY` (kecuali `notifications.id` uuid). Seeder yang mengisi id eksplisit wajib memanggil `setval(pg_get_serial_sequence(...))` (trait `Database\Seeders\Concerns\ResetsIdentitySequences`) |
| JSON | `jsonb` |
| Daftar nilai | `varchar(30)` + `CHECK (kolom IN (...))` (helper `inList` / `addCheckIn`) |
| Waktu | `timestamptz`, disimpan UTC; ditampilkan WIB lewat `App\Shared\Support\TanggalWib` |
| Uang/nilai | `decimal(p,s)` (mis. bobot `decimal(5,2)`) |
| Prodi + periode | FK komposit `(academic_period_id, study_program_id) → academic_periods (id, study_program_id)` |
| "Satu yang aktif" | indeks unik parsial (daftar di bawah); pelanggaran dipetakan ke 409 |
| Nama constraint | `<tabel>_<isi>_<jenis>` (mis. `group_lecturers_one_holder_per_role`) |
| Tanpa | `users.email`, `users.active_team_id`, kolom `team_id` spatie (ERD v1.8, spatie `teams=false`) |

Pelanggaran constraint dari PostgreSQL dipetakan di `bootstrap/app.php`: `23505` (unik) dan `23503` (FK, data masih dipakai) → 409, `23514` (CHECK) → 422.

## Migrasi

| Berkas | Tabel |
|---|---|
| `20261127000001-m00-platform-akun-master` | study_programs, rooms, academic_periods, users, coordinator_account_holders, roles, permissions, model_has_roles, model_has_permissions, role_has_permissions, personal_access_tokens, notifications |
| `20261127000002-m00-infrastruktur-laravel` | sessions, cache, cache_locks, jobs, job_batches, failed_jobs |
| `20261127000003-m01-konfigurasi` | program_configurations, stages, stage_approval_steps, required_documents, timeline_activities, eligibility_requirements, assessment_components, component_assessor_shares, grade_scales, result_classifications |
| `20261127000004-m02-m03-pendaftaran-kelompok` | ta_registrations, ta_groups |
| `20261127000005-m00-file-pengumuman-impor` | files, form_templates, user_imports, announcements, announcement_attachments, announcement_study_program |
| `20261127000006-m02-m03-detail` | registration_requirement_items, group_members, title_proposals, group_lecturers, topics, title_change_requests, group_change_requests |
| `20261127000007-m04-bimbingan` | guidance_schedules, minutes_of_meetings, mom_attendances, action_items, weekly_activity_reports, la_feedbacks, guidance_forms, google_calendar_tokens |
| `20261127000008-m05-dokumen` | document_submissions, document_reviews, similarity_checks |
| `20261204000009-m00-pengumuman-draf` | `announcements.published_at` boleh NULL (draf) |
| `20261204000010-m06-pengajuan-asesmen` | assessment_submissions, submission_files, submission_gate_checks, submission_approvals (Modul 2) |
| `20261204000011-m07-penjadwalan` | assessment_schedules, schedule_changes (Modul 2) |
| `20261205000012-m08-penilaian` | attendance_records, feedback_sheets, score_sheets, score_items, score_unlocks, assessment_results, online_sessions (Modul 2) |
| `20261205000013-m09-revisi` | revisions, revision_submissions, revision_approvals, revision_notifications, revision_extensions (Modul 2) |
| `20261205000014-m10-nilai-akhir` | administration_scores, final_grades, grade_appeals (Modul 2) |
| `20261205000015-m11-kelulusan` | final_artifacts, graduation_letters, repository_entries (Modul 2) |
| `20261205000016-m12-pemantauan` | report_exports, early_warnings (Modul 2) |
| `20261205000017-m08-m09-penyesuaian-erd-2-1` | ERD Modul 2 v2.1: attendance_records diganti attendance_sheets; baru minutes_submissions, minutes_confirmations, revision_responses; revision_extensions dihapus; kolom assessment_results, feedback_sheets, revisions, revision_submissions diubah (Modul 2) |
| `20261206000018-m08-fakta-butir-nilai` | `score_items.evidence` (kolom Fakta butir rubrik, Modul 2) |
| `20261207000019-m00-akun-peran-dosen-impor-draf` | `users.can_supervise`, `users.can_examine` (dihapus lagi di 020); `user_imports.preview_rows`, `created_accounts`, status `draft`/`cancelled` (impor dua langkah + riwayat) |
| `20261207000019-m10-catatan-nilai-administrasi` | `administration_scores.note` (catatan alasan nilai administrasi, Modul 2) |
| `20261207000020-m03-usulan-judul-topik-proposal` | `title_proposals.topic_id` (usulan yang mengambil topik dosen); menghapus `users.can_supervise` / `can_examine` (peran akun kembali Mahasiswa / Dosen / Koordinator TA) |
| `20261208000021-m01-template-lembar-bimbingan` | `form_templates.type` menerima `lembar_bimbingan` (template formulir/lembar bimbingan yang diunduh mahasiswa) |
| `20261209000022-m00-kategori-pengumuman-peran` | `announcements.category` menerima `mahasiswa` dan `dosen` (hanya tampil bagi peran itu) |
| `20261209000023-m00-username-huruf-besar` | `users.username` disimpan persis seperti didaftarkan (mis. `11S24028`); batasan huruf kecil dihapus, keunikan tetap tanpa beda huruf (`users_username_lower_unique`) |
| `20261209000024-m03-draf-penguji` | Tabel `examiner_drafts`: draf Penguji 1 & 2 per kelompok sebelum dipublikasikan (tanpa peran/notifikasi sampai publikasi) |
| `20261209000025-m00-nim-huruf-kapital` | Data: NIM mahasiswa diubah ke huruf kapital (mis. `11s24028` → `11S24028`) |
| `20261212000029-m03-draf-kelompok` | `ta_groups.group_published_at`: NULL = kelompok Draf (belum terlihat anggota) sampai Koordinator TA menekan Publikasikan; kelompok lama dianggap sudah dipublikasikan |

Per 7 Desember 2026: 82 tabel + `sequelize_meta` di kedua database.

## Indeks unik parsial ("satu yang aktif")

| Indeks | Aturan |
|---|---|
| `academic_periods_one_active_per_program` | Satu periode `active` per prodi |
| `users_one_active_coordinator_per_program` | Satu akun Koordinator aktif per prodi |
| `coordinator_holders_one_active_per_account` | Satu pemegang aktif (`ended_at IS NULL`) per akun Koordinator |
| `form_templates_one_active_per_type` | Satu template aktif per jenis per prodi-periode |
| `group_members_one_active_group_per_student` | Mahasiswa hanya di satu kelompok aktif |
| `title_proposals_one_active_per_group` | Satu usulan judul aktif (`pending_lecturer`/`selected`/`approved`) per kelompok |
| `group_lecturers_one_role_per_lecturer` | Satu dosen satu peran aktif per kelompok (BR-33) |
| `group_lecturers_one_holder_per_role` | Satu pemegang aktif per peran per kelompok |
| `assessment_submissions_live_unique` | Satu pengajuan hidup per kelompok per tahap (Modul 2) |
| `revision_notifications_sent_unique` | Notifikasi revisi terkirim tidak ganda (Modul 2) |
| `early_warnings_active_unique` | Satu peringatan dini aktif per jenis per kelompok (Modul 2) |

Selain itu: `document_submissions` memakai `UNIQUE NULLS NOT DISTINCT` (satu baris per dokumen wajib per kelompok/mahasiswa), dan `similarity_checks` punya dua FK komposit (validator harus Koordinator prodi kelompok).

## Driver Laravel

`.env.example` memakai `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` = `database` (tabel di migrasi `...02`). `phpunit.xml` memakai `array`/`array`/`sync` agar tes terisolasi. Tes fitur memakai PostgreSQL asli (`ta_paperless_test`) dan membungkus setiap tes dalam transaksi (`DatabaseTransactions`, dipasang `tests/Pest.php`); `RefreshDatabase` tidak dipakai karena memanggil `migrate:fresh` yang diblokir.
