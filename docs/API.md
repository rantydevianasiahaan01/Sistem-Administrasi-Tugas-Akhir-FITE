# REST API Modul 1 — Sistem Administrasi TA FITE

API JSON untuk klien selain halaman web (aplikasi seluler, sistem kampus lain, pengujian). Halaman web tidak
memakai API ini: Livewire memanggil Service yang sama secara langsung (aturan R7 di [ARCHITECTURE.md](ARCHITECTURE.md)).
Rancangan lengkap ada di [Rancangan_Route_API_Modul1_Modul2_v3.md](Rancangan_Route_API_Modul1_Modul2_v3.md);
daftar di bawah adalah yang **sudah terdaftar di kode**. Bila berbeda, yang berlaku `php artisan route:list --path=api/v1`.

## Ringkasan

| Hal | Nilai |
|---|---|
| Alamat dasar | `http://127.0.0.1:8000/api/v1` (lokal) |
| Format | JSON; kirim header `Accept: application/json` |
| Jumlah route | 129 (Modul 1), nama route `api.v1.m1.*` |
| Cakupan rancangan v3.1 | Sekitar 128 dari 179 endpoint Modul 1. Belum ada: bimbingan (jadwal, MoM), Laporan Kegiatan (LA), pemantauan, kesiapan maju; semuanya sudah bisa dipakai lewat web |
| Batas laju | API 60 permintaan/menit per pengguna; unggah berkas 20/menit; impor pengguna dan impor timeline 3/menit; login dan ganti kata sandi 5/menit |

## Autentikasi

Ada dua cara. Keduanya memakai akun yang sama dengan halaman web; username peka huruf besar/kecil (NIM berhuruf S kapital).

**1. Token (klien non-peramban).** Token tampil sekali; simpan di sisi klien.

```http
POST /api/v1/auth/tokens
Content-Type: application/json
Accept: application/json

{ "username": "11S22001", "password": "password", "device_name": "aplikasi-saya", "abilities": ["modul1:*"] }
```

Respons `201`: `{ "data": { "token": "1|...", "token_type": "Bearer", "name": "aplikasi-saya", "abilities": ["modul1:*"] } }`.
Kirim di setiap permintaan: `Authorization: Bearer 1|...`. Hapus token yang sedang dipakai dengan `DELETE /auth/tokens/current`.
Ability `modul1:*` membuka route Modul 1, `modul2:*` membuka route Modul 2.

**2. Sesi peramban (SPA di domain yang sama).** Ambil cookie CSRF dari `GET /sanctum/csrf-cookie`, lalu `POST /api/v1/auth/login`
dengan `username` dan `password`. Permintaan berikutnya memakai cookie sesi. Keluar dengan `POST /auth/logout`.

Setiap route kecuali login dan token melewati: `auth:sanctum` → akun aktif → ability `modul1:*` → wajib sudah ganti kata sandi
awal → batas laju. Hak per peran dan per kelompok diperiksa lagi di Policy dan Service.

## Bentuk respons

| Kasus | Status | Badan |
|---|---|---|
| Satu data | 200 | `{ "data": { ... } }` |
| Daftar berhalaman | 200 | `{ "data": [ ... ], "links": { ... }, "meta": { "current_page", "per_page", "total", ... } }` |
| Data dibuat | 201 | `{ "data": { ... } }` |
| Dihapus / tanpa isi | 204 | kosong |

## Kesalahan

| Status | Kapan | Badan |
|---|---|---|
| 401 | Tanpa token/sesi, atau akun nonaktif | `{ "message": "..." }` |
| 403 | Peran tidak berhak, bukan anggota/pembimbing kelompok, atau kata sandi awal belum diganti (`reasons[0].code = "password_change_required"`) | `{ "message": "...", "reasons": [...] }` |
| 404 | Data tidak ada atau di luar prodi pengguna | `{ "message": "..." }` |
| 409 | Aturan bisnis dilanggar (`RuleViolationException`), atau data bentrok/masih dipakai (constraint unik atau foreign key) | `{ "message": "...", "reasons": [{ "code": "...", "message": "...", "student_id": null }] }` |
| 422 | Validasi input gagal, atau constraint CHECK database | `{ "message": "...", "errors": { "kolom": ["pesan"] } }` |
| 429 | Melewati batas laju | `{ "message": "Too Many Attempts." }` |

Pesan kesalahan berbahasa Indonesia dan aman ditampilkan langsung ke pengguna. Kode di `reasons[].code` stabil dan bisa dipakai klien untuk logika.

## Berkas

Unggahan memakai `multipart/form-data`. Jenis dan ukuran diperiksa di server (bawaan maksimal 10 MB, bukti pendaftaran 5 MB).
Berkas tidak punya alamat publik: endpoint unduh mengembalikan URL bertanda tangan yang berlaku 5 menit, dan setiap berkas
menyimpan checksum SHA-256.

## Contoh singkat (PowerShell)

```powershell
$body = @{ username = '11S22001'; password = 'password'; device_name = 'uji'; abilities = @('modul1:*') } | ConvertTo-Json
$t = (Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/api/v1/auth/tokens -ContentType 'application/json' -Headers @{ Accept = 'application/json' } -Body $body).data.token
Invoke-RestMethod -Uri http://127.0.0.1:8000/api/v1/me/group -Headers @{ Authorization = "Bearer $t"; Accept = 'application/json' } | ConvertTo-Json -Depth 6
```

## Daftar endpoint per fitur

Path relatif terhadap `/api/v1`.

### Auth — login, token, profil (6)

| Metode | Path | Nama route |
| --- | --- | --- |
| POST | `/auth/login` | `api.v1.m1.auth.login` (tanpa login) |
| POST | `/auth/logout` | `api.v1.m1.auth.logout` |
| POST | `/auth/tokens` | `api.v1.m1.auth.tokens.store` (tanpa login) |
| DELETE | `/auth/tokens/current` | `api.v1.m1.auth.tokens.destroy` |
| GET | `/me` | `api.v1.m1.me` |
| PUT | `/me/password` | `api.v1.m1.me.password` |

### MasterData — prodi, periode, ruangan (13)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/academic-periods` | `api.v1.m1.academic-periods.index` |
| POST | `/academic-periods` | `api.v1.m1.academic-periods.store` |
| GET | `/academic-periods/{period}` | `api.v1.m1.academic-periods.show` |
| PUT | `/academic-periods/{period}` | `api.v1.m1.academic-periods.update` |
| DELETE | `/academic-periods/{period}` | `api.v1.m1.academic-periods.destroy` |
| POST | `/academic-periods/{period}/activate` | `api.v1.m1.academic-periods.activate` |
| POST | `/academic-periods/{period}/deactivate` | `api.v1.m1.academic-periods.deactivate` |
| GET | `/rooms` | `api.v1.m1.rooms.index` |
| POST | `/rooms` | `api.v1.m1.rooms.store` |
| PUT | `/rooms/{room}` | `api.v1.m1.rooms.update` |
| DELETE | `/rooms/{room}` | `api.v1.m1.rooms.destroy` |
| PATCH | `/rooms/{room}/status` | `api.v1.m1.rooms.status` |
| GET | `/study-programs` | `api.v1.m1.study-programs.index` |

### UserManagement — akun dan impor (13)

| Metode | Path | Nama route |
| --- | --- | --- |
| POST | `/admin/user-imports` | `api.v1.m1.admin.user-imports.store` |
| GET | `/admin/user-imports/template` | `api.v1.m1.admin.user-imports.template` |
| GET | `/admin/user-imports/{userImport}` | `api.v1.m1.admin.user-imports.show` |
| GET | `/admin/user-imports/{userImport}/credentials` | `api.v1.m1.admin.user-imports.credentials` |
| GET | `/admin/users` | `api.v1.m1.admin.users.index` |
| POST | `/admin/users` | `api.v1.m1.admin.users.store` |
| GET | `/admin/users/{user}` | `api.v1.m1.admin.users.show` |
| PUT | `/admin/users/{user}` | `api.v1.m1.admin.users.update` |
| GET | `/admin/users/{user}/coordinator-holders` | `api.v1.m1.admin.users.coordinator-holders.index` |
| POST | `/admin/users/{user}/coordinator-holders` | `api.v1.m1.admin.users.coordinator-holders.store` |
| POST | `/admin/users/{user}/password-reset` | `api.v1.m1.admin.users.password-reset` |
| PUT | `/admin/users/{user}/role` | `api.v1.m1.admin.users.role` |
| PATCH | `/admin/users/{user}/status` | `api.v1.m1.admin.users.status` |

### Files — berkas (3)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/files/{file}` | `api.v1.m1.files.show` |
| POST | `/files/{file}/download-url` | `api.v1.m1.files.download-url` |
| POST | `/files/{file}/preview-url` | `api.v1.m1.files.preview-url` |

### Notifications (4)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/notifications` | `api.v1.m1.notifications.index` |
| POST | `/notifications/read-all` | `api.v1.m1.notifications.read-all` |
| GET | `/notifications/unread-count` | `api.v1.m1.notifications.unread-count` |
| POST | `/notifications/{notification}/read` | `api.v1.m1.notifications.read` |

### Announcements — pengumuman (9)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/announcements` | `api.v1.m1.announcements.index` |
| POST | `/announcements` | `api.v1.m1.announcements.store` |
| GET | `/announcements/{announcement}` | `api.v1.m1.announcements.show` |
| PUT | `/announcements/{announcement}` | `api.v1.m1.announcements.update` |
| DELETE | `/announcements/{announcement}` | `api.v1.m1.announcements.destroy` |
| POST | `/announcements/{announcement}/attachments` | `api.v1.m1.announcements.attachments.store` |
| DELETE | `/announcements/{announcement}/attachments/{file}` | `api.v1.m1.announcements.attachments.destroy` |
| POST | `/announcements/{announcement}/pin` | `api.v1.m1.announcements.pin` |
| POST | `/announcements/{announcement}/publish` | `api.v1.m1.announcements.publish` |

### Timeline (8)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/config/study-programs/{studyProgram}/periods/{period}/timeline` | `api.v1.m1.timeline.show` |
| POST | `/config/study-programs/{studyProgram}/periods/{period}/timeline/activities` | `api.v1.m1.timeline.activities.store` |
| PUT | `/config/study-programs/{studyProgram}/periods/{period}/timeline/activities/{activity}` | `api.v1.m1.timeline.activities.update` |
| DELETE | `/config/study-programs/{studyProgram}/periods/{period}/timeline/activities/{activity}` | `api.v1.m1.timeline.activities.destroy` |
| POST | `/config/study-programs/{studyProgram}/periods/{period}/timeline/import` | `api.v1.m1.timeline.import` |
| GET | `/config/timeline-import-template` | `api.v1.m1.timeline.template` |
| GET | `/timeline` | `api.v1.m1.timeline.mine` |
| GET | `/timelines` | `api.v1.m1.timelines.index` |

### Configuration — konfigurasi prodi (19)

| Metode | Path | Nama route |
| --- | --- | --- |
| POST | `/config/study-programs/{studyProgram}/periods/{period}/copy-config` | `api.v1.m1.config.copy-config` |
| GET | `/config/study-programs/{studyProgram}/periods/{period}/form-templates` | `api.v1.m1.config.form-templates.index` |
| POST | `/config/study-programs/{studyProgram}/periods/{period}/form-templates` | `api.v1.m1.config.form-templates.store` |
| GET | `/config/study-programs/{studyProgram}/periods/{period}/required-documents` | `api.v1.m1.config.required-documents.period` |
| PUT | `/config/study-programs/{studyProgram}/periods/{period}/required-documents/{requiredDocument}` | `api.v1.m1.config.required-documents.update` |
| DELETE | `/config/study-programs/{studyProgram}/periods/{period}/required-documents/{requiredDocument}` | `api.v1.m1.config.required-documents.destroy` |
| GET | `/config/study-programs/{studyProgram}/periods/{period}/stages` | `api.v1.m1.config.stages.index` |
| POST | `/config/study-programs/{studyProgram}/periods/{period}/stages` | `api.v1.m1.config.stages.store` |
| PUT | `/config/study-programs/{studyProgram}/periods/{period}/stages/order` | `api.v1.m1.config.stages.reorder` |
| PUT | `/config/study-programs/{studyProgram}/periods/{period}/stages/{stage}` | `api.v1.m1.config.stages.update` |
| DELETE | `/config/study-programs/{studyProgram}/periods/{period}/stages/{stage}` | `api.v1.m1.config.stages.destroy` |
| PUT | `/config/study-programs/{studyProgram}/periods/{period}/stages/{stage}/approval-steps` | `api.v1.m1.config.stages.approval-steps` |
| GET | `/config/study-programs/{studyProgram}/periods/{period}/stages/{stage}/required-documents` | `api.v1.m1.config.required-documents.index` |
| POST | `/config/study-programs/{studyProgram}/periods/{period}/stages/{stage}/required-documents` | `api.v1.m1.config.required-documents.store` |
| PATCH | `/config/study-programs/{studyProgram}/periods/{period}/stages/{stage}/status` | `api.v1.m1.config.stages.status` |
| GET | `/config/study-programs/{studyProgram}/profile` | `api.v1.m1.config.profile.show` |
| PUT | `/config/study-programs/{studyProgram}/profile` | `api.v1.m1.config.profile.update` |
| GET | `/form-templates` | `api.v1.m1.form-templates.index` |
| POST | `/form-templates/{formTemplate}/download-url` | `api.v1.m1.form-templates.download-url` |

### Grading — komponen penilaian dan skala nilai (4)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/config/study-programs/{studyProgram}/periods/{period}/grade-scale` | `api.v1.m1.config.grade-scale.show` |
| PUT | `/config/study-programs/{studyProgram}/periods/{period}/grade-scale` | `api.v1.m1.config.grade-scale.update` |
| GET | `/config/study-programs/{studyProgram}/periods/{period}/stages/{stage}/assessment-components` | `api.v1.m1.config.assessment-components.index` |
| PUT | `/config/study-programs/{studyProgram}/periods/{period}/stages/{stage}/assessment-components` | `api.v1.m1.config.assessment-components.update` |

### Registration — pendaftaran dan kelayakan (16)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/config/study-programs/{studyProgram}/periods/{period}/eligibility-requirements` | `api.v1.m1.config.eligibility-requirements.index` |
| POST | `/config/study-programs/{studyProgram}/periods/{period}/eligibility-requirements` | `api.v1.m1.config.eligibility-requirements.store` |
| PUT | `/config/study-programs/{studyProgram}/periods/{period}/eligibility-requirements/{eligibilityRequirement}` | `api.v1.m1.config.eligibility-requirements.update` |
| DELETE | `/config/study-programs/{studyProgram}/periods/{period}/eligibility-requirements/{eligibilityRequirement}` | `api.v1.m1.config.eligibility-requirements.destroy` |
| PATCH | `/config/study-programs/{studyProgram}/periods/{period}/eligibility-requirements/{eligibilityRequirement}/status` | `api.v1.m1.config.eligibility-requirements.status` |
| GET | `/me/registration` | `api.v1.m1.me.registration` |
| GET | `/registrations` | `api.v1.m1.registrations.index` |
| POST | `/registrations` | `api.v1.m1.registrations.store` |
| GET | `/registrations/{registration}` | `api.v1.m1.registrations.show` |
| PUT | `/registrations/{registration}` | `api.v1.m1.registrations.update` |
| POST | `/registrations/{registration}/evidences` | `api.v1.m1.registrations.evidences.store` |
| DELETE | `/registrations/{registration}/evidences/{evidence}` | `api.v1.m1.registrations.evidences.destroy` |
| GET | `/registrations/{registration}/history` | `api.v1.m1.registrations.history` |
| POST | `/registrations/{registration}/resubmit` | `api.v1.m1.registrations.resubmit` |
| POST | `/registrations/{registration}/submit` | `api.v1.m1.registrations.submit` |
| POST | `/registrations/{registration}/verify` | `api.v1.m1.registrations.verify` |

### Grouping — kelompok, pembimbing, penguji (14)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/groups` | `api.v1.m1.groups.index` |
| POST | `/groups` | `api.v1.m1.groups.store` |
| GET | `/groups/available-students` | `api.v1.m1.groups.available-students` |
| GET | `/groups/next-name` | `api.v1.m1.groups.next-name` |
| GET | `/groups/{group}` | `api.v1.m1.groups.show` |
| PUT | `/groups/{group}` | `api.v1.m1.groups.update` |
| POST | `/groups/{group}/publish` | `api.v1.m1.groups.publish` (draf kelompok dipublikasikan ke anggota) |
| DELETE | `/groups/{group}` | `api.v1.m1.groups.destroy` |
| PUT | `/groups/{group}/supervisors` | `api.v1.m1.groups.supervisors.assign` |
| POST | `/groups/{group}/supervisors/publish` | `api.v1.m1.groups.supervisors.publish` |
| GET | `/lecturer/examined-groups` | `api.v1.m1.lecturer.examined-groups` |
| GET | `/lecturer/supervised-groups` | `api.v1.m1.lecturer.supervised-groups` |
| GET | `/supervisor-mappings` | `api.v1.m1.supervisor-mappings.index` |
| POST | `/supervisor-mappings/publish` | `api.v1.m1.supervisor-mappings.publish` |

### Titles — judul dan topik (9)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/groups/{group}/title-proposals` | `api.v1.m1.groups.title-proposals.index` |
| POST | `/groups/{group}/title-proposals` | `api.v1.m1.groups.title-proposals.store` |
| GET | `/supervisor-validations` | `api.v1.m1.supervisor-validations.index` |
| GET | `/title-proposals` | `api.v1.m1.title-proposals.index` |
| GET | `/title-proposals/{titleProposal}` | `api.v1.m1.title-proposals.show` |
| POST | `/title-proposals/{titleProposal}/approve-supervisor` | `api.v1.m1.title-proposals.approve-supervisor` |
| POST | `/title-proposals/{titleProposal}/claim` | `api.v1.m1.title-proposals.claim` |
| POST | `/title-proposals/{titleProposal}/decline` | `api.v1.m1.title-proposals.decline` |
| POST | `/title-proposals/{titleProposal}/reject-supervisor` | `api.v1.m1.title-proposals.reject-supervisor` |

### Documents — dokumen dan similarity (8)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/document-submissions/{documentSubmission}` | `api.v1.m1.document-submissions.show` |
| GET | `/document-submissions/{documentSubmission}/reviews` | `api.v1.m1.document-submissions.reviews.index` |
| POST | `/document-submissions/{documentSubmission}/reviews` | `api.v1.m1.document-submissions.reviews.store` |
| GET | `/groups/{group}/similarity-checks` | `api.v1.m1.groups.similarity-checks.index` |
| POST | `/groups/{group}/similarity-checks` | `api.v1.m1.groups.similarity-checks.store` |
| GET | `/groups/{group}/stages/{stage}/documents` | `api.v1.m1.groups.documents.index` |
| POST | `/groups/{group}/stages/{stage}/documents` | `api.v1.m1.groups.documents.store` |
| POST | `/similarity-checks/{similarityCheck}/validate` | `api.v1.m1.similarity-checks.validate` |

### Workspace — ruang kelompok (2)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/groups/{group}/workspace` | `api.v1.m1.groups.workspace` |
| GET | `/me/group` | `api.v1.m1.me.group` |

### Dashboard (1)

| Metode | Path | Nama route |
| --- | --- | --- |
| GET | `/dashboard` | `api.v1.m1.dashboard` |
