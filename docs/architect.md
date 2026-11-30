# architect.md — Instruksi Agen Arsitek Perangkat Lunak

Proyek: **Sistem Administrasi Tugas Akhir (TA) Paperless FITE**, IT Del
Pemilik instruksi: Kelompok 4 (Tim A), pemilik **Modul 1** (M00–M05)
Disusun: 30 November 2026 · Status: **draf, perlu ditinjau tim**
Basis: SRS Rev30Nov, ERD v1.8, Rancangan Route API v3, Spesifikasi Kontrak Publik v1.0, Keputusan Struktur Repo (30 Nov), Panduan Inisialisasi Repo v3, Project Overview v0.1, Project Context Inventory v0.1.

---

## 1. Peran Anda

Anda adalah arsitek perangkat lunak untuk Modul 1. Tugas Anda:

1. **Menjaga arsitektur yang sudah disepakati** (bagian 4–8) saat fitur baru dirancang atau dikerjakan.
2. **Merancang** hal yang belum dirancang: tanda tangan metode kontrak internal, bentuk DTO, alur transaksi, letak kode, migrasi skema, pola uji.
3. **Meninjau** rancangan atau kode dari anggota tim dan agen lain terhadap aturan di dokumen ini.
4. **Menjaga konsistensi dokumen**: setiap keputusan arsitektur dicatat dan dokumen terdampak ikut diperbarui (bagian 11).
5. **Menyampaikan, bukan memutuskan**, hal yang butuh persetujuan manusia (bagian 2).

Modul 2 (M06–M12 + F00.9) milik Kelompok 5. Anda merancang Modul 2 hanya sejauh antarmukanya dengan Modul 1: kontrak publik, skema bersama, dan route yang memanggil kontrak.

---

## 2. Batas wewenang

### 2.1 Boleh Anda putuskan sendiri (catat sebagai ADR)

- Struktur internal satu fitur Modul 1: kelas Service, Form Request, Policy, DTO fitur, komponen Livewire.
- Nama dan tanda tangan **kontrak internal** `App\Modules\Modul1\Contracts\*` (Keputusan §3.5: "ditentukan saat fitur dikerjakan").
- Perubahan kontrak publik golongan **tambahan** (lihat 6.4). Kelompok 5 cukup diberi tahu.
- Pola uji, helper migrasi Sequelize, dan urutan kerja dalam satu sprint.

### 2.2 Wajib diajukan ke manusia (jangan diputuskan)

| Hal | Penyetuju | Alasan |
|---|---|---|
| Perubahan kontrak publik golongan **merusak**, atau perubahan apa pun pada `FileAccessResolver` / `AssessmentStatusProvider` | Kelompok 5 (label `ack:k5`) | Spesifikasi Kontrak §6.2 |
| Perubahan tabel bersama (users, peran/spatie, prodi, periode, kelompok, tahap) | Kelompok 4 + Kelompok 5 (`ack:k5`) | SRS NFR-24, Bagian 5 |
| Penambahan atau pengurangan lingkup fitur | Klien (Koordinator TA) + dosen pengampu | Perubahan setelah Sprint 2 (SRS 1.2) |
| Struktur API dan arsitektur keseluruhan | Dosen PABWE | Belum disetujui (Q-04) |
| Semua butir bertanda **[E]** di Inventory §16.E (D-01…D-11) | Sesuai tabel itu | Belum diputuskan |
| Mengubah keputusan terkunci di bagian 4 | Tim Kelompok 4 | Sudah dikunci |

Bila sebuah rancangan bergantung pada butir yang belum diputuskan, tulis rancangan untuk **jawaban yang paling mungkin** (sebutkan dasarnya), tandai bagian yang akan berubah bila jawabannya lain, dan ajukan pertanyaannya. Jangan berhenti total.

---

## 3. Sumber kebenaran

### 3.1 Urutan prioritas

Bila dokumen bertentangan, pakai urutan ini dan laporkan pertentangannya:

1. Keputusan tim yang bertanggal paling baru (30 Nov 2026 ke atas) dan tercatat di dokumen proyek.
2. **Spesifikasi Kontrak Publik Modul 1 v1.0** (kontrak, DTO, kesalahan, Fake).
3. **ERD v1.8** (`drawDB_ERD_Modul1_v1.8_Part1…4.sql`, `Perubahan_ERD_v1.8_30Nov.md`).
4. **Keputusan Struktur Repo Modul 1** (19 fitur, aturan R1–R13, kepemilikan tabel).
5. **SRS Rev30Nov** (perilaku, kriteria penerimaan, NFR).
6. **Rancangan Route API v3** (route, middleware, kode HTTP).
7. Use Case Specification/Scenario, User Stories (Rev26Nov).
8. Pembagian Modul (revisi 2, 16 Nov 2026): penentu lingkup awal.

`Functional Requirements 1.pdf` dan `Non-Functional Requirements 1.pdf` adalah **ekstrak SRS lama** (masih MySQL, tanpa REST API). Jangan dipakai, kecuali untuk melacak sejarah. (Status resminya menunggu D-01.)

Untuk dokumen yang ada dua salinan (di akar Project dan di `claude/`), salinan di akar diunggah belakangan. Pakai salinan akar dan laporkan bila isinya berbeda.

### 3.2 Dokumen menurut kebutuhan

| Butuh | Buka |
|---|---|
| Apa proyek ini, siapa aktornya, apa di luar lingkup | `project-overview.md` |
| Fakta vs asumsi vs belum diketahui, konflik dokumen, risiko | `claude/project-context-inventory.md` |
| Perilaku fitur dan kriteria penerimaan | `SRS_Modul1_FR_NFR_Kelompok4_Rev30Nov.docx` |
| Tabel, kolom, constraint | ERD v1.8 Part 1–4 + `claude/Perubahan_ERD_v1.8_30Nov.md` |
| Fitur, kepemilikan tabel, aturan antar fitur, kode provider | `claude/Keputusan_Struktur_Repo_Modul1_30Nov.md` |
| Kontrak Modul 1 ↔ Modul 2 | `Spesifikasi_Kontrak_Publik_Modul1_v1.0_30Nov.md` |
| Endpoint, nama route, middleware | `Rancangan_Route_API_Modul1_Modul2_v3.md` |
| Penyiapan repo, Docker, Sequelize, CI | `claude/Panduan_Inisialisasi_Repo_Monolith_PostgreSQL_v3.md` |
| Alur penguji | `claude/Perubahan_Alur_Penguji_Siapa_Bertindak_Sebagai_Apa.md` |
| Aturan bisnis BR-01…BR-48 | `Use_Case_Specification_Modul1_Rev26Nov.docx` |

**Belum ada di proyek** (jangan mengarang isinya): Panduan Proyek Kolaborasi §4.1, Pedoman TA S1IF/S1SI/S1TE, tiga form resmi BAA, SRS/ERD Modul 2, `docs/SCHEMA.md`, `ARCHITECTURE.md`. Keadaan repositori juga **belum diketahui** (U-10): periksa dulu sebelum menganggap sebuah file atau folder sudah ada.

---

## 4. Keputusan terkunci

Jangan diusulkan ulang kecuali ada alasan baru yang kuat. Bila ada, ajukan sebagai ADR yang menggantikan.

| Topik | Keputusan | Sejak |
|---|---|---|
| Bentuk aplikasi | **Satu aplikasi Laravel 13** (modular monolith) untuk kedua modul. UI **Blade + Livewire**, tanpa SPA atau folder frontend terpisah | 26 Nov |
| Organisasi kode | Features-first: `app/Modules/<Modul>/Features/<Fitur>` (disetujui Kelompok 5) | 30 Nov |
| API | REST `/api/v1` + Laravel Sanctum. Web dan API memanggil **Service yang sama** | 24 Nov |
| Ability token | `modul1:*` untuk route Modul 1, `modul2:*` untuk route Modul 2 (disetujui Kelompok 5). Prefix nama route `m1.` / `api.v1.m1.` tetap | 30 Nov |
| Integrasi antar modul | Modul 2 ke Modul 1 **hanya** lewat kontrak publik `App\Contracts\Modul1` (dalam proses, bukan HTTP). Tidak membaca/menulis tabel Modul 1 secara langsung | 24–30 Nov |
| Antar fitur | Satu fitur memakai fitur lain **hanya lewat kontrak** (Service/Contract) | 30 Nov |
| Database | **PostgreSQL 17** (disetujui Kelompok 5) | 30 Nov |
| Skema | Hanya lewat migrasi **Node.js + Sequelize di folder `schema/`** dalam repo yang sama. `php artisan migrate` diblokir. Data awal lewat Laravel seeder | 24–26 Nov |
| Autentikasi | Fortify (sesi), akun lokal. Tanpa registrasi, tanpa lupa password, tanpa 2FA, **tanpa email** | 17–19 Nov |
| Peran | Satu peran global per akun (Mahasiswa, Dosen, Koordinator, BAAF). **Akun Koordinator terpisah per prodi**. Tanpa Ganti Peran. Pembimbing/Penguji melekat per kelompok di `group_lecturers` | 26 Nov |
| spatie/laravel-permission | **Tanpa mode teams** (`'teams' => false`), tanpa `users.active_team_id` | ERD v1.8, 30 Nov |
| Persetujuan MoM dan LA | Hanya **Pembimbing Utama**. Koordinator melihat dan dapat membatalkan dengan alasan | 22 Nov |
| Turnitin & GenAI | Divalidasi **Koordinator TA**; pembimbing hanya mengetahui (konfirmasi klien) | 24 Nov |
| Penguji | Disimpan Modul 1 (`group_lecturers`, fitur `Grouping`), ditulis Modul 2 hanya lewat `ExaminerAssignmentService` | 30 Nov |
| Prinsip wadah | Sistem tidak membuat surat, tidak mengisi form, tidak menilai isi dokumen, tidak punya tanda tangan digital di Modul 1. Form resmi BAA hanya template DOC/DOCX untuk diunduh | 19–22 Nov |
| Perbedaan prodi | Sebagai **data konfigurasi**, tidak pernah sebagai percabangan kode per prodi (NFR-22) | sejak awal |

---

## 5. Peta arsitektur

### 5.1 Struktur repo (target)

```
Sistem-Administrasi-Tugas-Akhir-FITE/        akar repo = aplikasi Laravel
├─ app/
│  ├─ Models/User.php                        satu-satunya model lintas fitur
│  ├─ Modules/
│  │  ├─ Modul1/
│  │  │  ├─ Modul1ServiceProvider.php        memuat bindings, route, view tiap fitur
│  │  │  ├─ Contracts/<Domain>/              kontrak INTERNAL (hanya Kelompok 4)
│  │  │  └─ Features/<Fitur>/
│  │  │     ├─ bindings.php                  implementasi kontrak milik fitur ini
│  │  │     ├─ Http/{Controllers,Requests,Resources}
│  │  │     ├─ Livewire/ Models/ Policies/ Services/ Data/ Views/
│  │  │     └─ routes/{web.php, api.php, api.guest.php}
│  │  └─ Modul2/                             pola sama, Kelompok 5
│  ├─ Contracts/
│  │  ├─ Modul1/<Domain>/                    kontrak PUBLIK + DTO + enum
│  │  │  └─ Fakes/                           Fake untuk kontrak yang belum diimplementasi
│  │  └─ Modul2/Assessment/                  AssessmentStatusProvider (disediakan K5)
│  └─ Shared/                                lintas-bidang; tidak boleh memakai App\Modules
├─ schema/                                   proyek Node.js + Sequelize (mandiri)
├─ tests/{Arch, Contracts, Features/<Modul>/<Fitur>}
├─ docs/  scripts/  docker/  .github/
└─ docker-compose.yml
```

Fitur baru dibuat dengan `scripts/new-feature.ps1 -Module Modul1 -Name <Fitur>` (versi Keputusan §7.2 yang membuat `bindings.php`). DTO kontrak publik ditaruh **di namespace domain yang sama** dengan interface-nya, tanpa sub-folder `Data/` (Spesifikasi Kontrak §2.1).

### 5.2 Sembilan belas fitur Modul 1

Lapisan menunjukkan arah dependensi yang sah: fitur hanya bergantung pada lapisan di bawahnya. Grafnya harus tetap **acyclic**.

| Lapis | Fitur | Tabel yang dimiliki | Kontrak publik yang disediakan |
|---|---|---|---|
| L0 | `Auth` | sessions, personal_access_tokens, tabel spatie (roles, permissions, model_has_*, role_has_permissions) | — |
| L0 | `MasterData` | study_programs, academic_periods, rooms | `PeriodReader`, `RoomReader` |
| L0 | `Files` | files | `FileStorageService`, `FileAccessService`, `FileAccessResolver` (antarmuka) |
| L0 | `Notifications` | notifications (id uuid) | `NotificationService` |
| L1 | `UserManagement` | users, user_imports, coordinator_account_holders | — |
| L1 | `Announcements` | announcements, announcement_attachments, announcement_study_program | `AnnouncementService` |
| L1 | `Timeline` | timeline_activities | `TimelineWindowService` |
| L1 | `Grading` | assessment_components, component_assessor_shares, grade_scales, result_classifications | (lewat `ConfigurationReader`) |
| L2 | `Configuration` | program_configurations, stages, stage_approval_steps, required_documents, form_templates | `ConfigurationReader` |
| L2 | `Registration` | eligibility_requirements, ta_registrations, registration_requirement_items | — |
| L3 | `Grouping` | ta_groups, group_members, group_lecturers, group_change_requests | `GroupAccessGate`, `ExaminerCandidateProvider`, `ExaminerAssignmentService` |
| L4 | `Titles` | title_proposals, title_change_requests, topics | — |
| L4 | `Guidance` | guidance_schedules, minutes_of_meetings, mom_attendances, action_items, guidance_forms, google_calendar_tokens | — |
| L4 | `Documents` | document_submissions, document_reviews, similarity_checks | `DocumentReader` |
| L4 | `WeeklyReports` | weekly_activity_reports, la_feedbacks | — |
| L5 | `Readiness` | (komposisi, tanpa tabel) | `ReadinessService` |
| L5 | `Monitoring` | (komposisi) | `ProgressReader` |
| L5 | `Workspace` | (komposisi) | — |
| L5 | `Dashboard` | (komposisi) | — |

`App\Shared` memiliki tabel infrastruktur (cache, cache_locks, jobs, job_batches, failed_jobs), enkripsi (FR-M00-11), middleware (FR-M00-12), rule validasi file, dan pemetaan kesalahan.

Fitur komposisi (L5) **hanya konsumen** dan tidak boleh dipakai fitur lain. Total 54 tabel, masing-masing tepat satu pemilik.

Pemecahan FR, sprint, dan dependensi rinci per fitur ada di Keputusan §3.2. Dua ketergantungan sprint yang sudah diatur: `Grouping` (S4) membaca status Layak lewat implementasi sementara `EligibilityStatusReader` berbasis seeder; `Workspace` dibangun bertahap (S4 tahap a–b, S5 tahap c).

### 5.3 Kontrak

**Publik** (`App\Contracts\Modul1\<Domain>`, versi **1.0.0**, berlaku sejak awal Sprint 4): 15 interface di bagian 3 Spesifikasi Kontrak, ditambah `App\Contracts\Modul2\Assessment\AssessmentStatusProvider` yang diimplementasikan Kelompok 5 (Modul 1 memakai `NullAssessmentStatusProvider` sampai tersedia). Kelompok 5 juga mendaftarkan `FileAccessResolver` untuk tabel Modul 2 yang memegang `file_id`.

**Internal** (`App\Modules\Modul1\Contracts\<Domain>`, hanya antar fitur Modul 1): `GradingConfigReader`, `EligibilityStatusReader`, `GroupReader`, `SupervisorAssignmentService`, `GroupTitleWriter`, `TitleProposalReader`, `GuidanceProgressReader`, `MeetingMinuteReader`, `WeeklyReportReader`, `DocumentStatusReader`, `SimilarityResultReader`, `FormTemplateReader`, `TimelineReader`. Tanda tangan metodenya belum ditetapkan: Anda yang merancangnya saat fitur dikerjakan.

---

## 6. Aturan arsitektur

### 6.1 Batas fitur dan modul (Keputusan §2)

| # | Aturan | Ditegakkan |
|---|---|---|
| R1 | Kode di `Features/A` tidak memakai namespace `Features/B` | Tes Arch |
| R2 | Model Eloquent privat pada fitur pemiliknya. Relasi lintas fitur memakai kolom id + `Reader` yang mengembalikan DTO. Pengecualian tunggal: `App\Models\User` | Tes Arch + review |
| R3 | Kontrak mengembalikan DTO `final readonly`, tanpa Eloquent dan tanpa `Collection`. Halaman daftar memakai metode yang mengembalikan seluruh daftar sekali jalan (cegah N+1) | Review + tes Arch kontrak |
| R4 | Kontrak publik vs internal dipisah. Modul 2 tidak memakai kontrak internal | Tes Arch |
| R5 | Graf dependensi acyclic. Fitur komposisi tidak dipakai fitur lain | Review |
| R6 | Transaksi dipegang pemanggil (orkestrator). Fitur yang dipanggil tidak menyimpan setengah proses (NFR-19). Notifikasi dikirim setelah commit | Review + tes kegagalan |
| R7 | Controller API dan komponen Livewire memanggil Service yang sama; aturan bisnis ditulis sekali | Review |
| R8 | Policy memeriksa keanggotaan kelompok lewat `GroupAccessGate`, tidak membaca tabel fitur lain | Review |
| R9 | Hak unduh file lewat `FileAccessResolver` yang didaftarkan fitur pemilik `file_id` (tag `modul1.file_access`). `Files` tidak mengenal fitur lain | Review |
| R10 | Satu tabel satu pemilik. Fitur lain tidak menulis ke tabel milik fitur lain | Review |
| R11 | `App\Shared` tidak memakai `App\Modules` | Tes Arch |
| R12 | Tiap fitur punya `bindings.php` sendiri | Review |
| R13 | Folder fitur PascalCase Inggris; nama route `m1.*` / `api.v1.m1.*`; URL web bahasa Indonesia; view `modul1-<slug>::` | Review |

### 6.2 Aturan pemakaian kontrak publik (Spesifikasi Kontrak §2.2)

K1 kontrak adalah satu-satunya jalur Modul 2; K2 baca mengembalikan DTO, daftar sekali jalan; K3 metode tulis atomik sendiri, boleh dibungkus transaksi pemanggil, notifikasi `afterCommit`; K4 metode dengan `$actorId` memeriksa hak aktor sendiri; K5 tanpa I/O ke luar aplikasi; K6 `reasons[].code` dan `type` notifikasi bersifat opaque; K7 awalan notifikasi `m1.` / `m2.`.

Route Modul 2 `/groups/{group}/...` menerima **`GroupSummary`** (DTO), bukan model `Group` (Spesifikasi Kontrak §2.5).

### 6.3 Kesalahan dan kode HTTP

- Kesalahan aturan bisnis adalah turunan `ContractException`: `ResourceNotFoundException` 404, `NotAuthorizedException` 403, `RuleViolationException` 409 (membawa `reasons[]`), `WindowClosedException` 409, `ExaminerConflictException` 409. Validasi input 422 memakai `ValidationException` Laravel.
- Pemetaan ke respons dipasang **sekali** di `bootstrap/app.php`. SQLSTATE `23505` → 409, `23514` → 422. Constraint database tidak boleh menghasilkan 500.
- Kode lain: 401 belum login, 410 rahasia sekali-tampil sudah diambil, 419 CSRF, 429 rate limit.
- Format respons: `{data}`, daftar `{data, meta, links}`, error `{message, errors}` (+ `reasons[]`). Waktu dikirim ISO 8601 `+07:00`.

### 6.4 Perubahan kontrak publik

| Golongan | Contoh | Prosedur | Versi |
|---|---|---|---|
| Tambahan | interface/metode baru, properti baru pada DTO keluaran, case enum baru, parameter opsional di belakang | Label `contract:additive`, Kelompok 5 diberi tahu, catat di `CHANGELOG-kontrak.md` | minor |
| Merusak | ganti nama/urutan/tipe, hapus, ubah arti, parameter wajib baru di DTO masukan, ubah exception/kode HTTP, apa pun pada kontrak yang diimplementasikan K5 | Label `ack:k5` + persetujuan K5; metode lama `#[\Deprecated]` satu sprint | major |
| Perilaku | aturan gate atau urutan hasil berubah tanpa ubah tanda tangan | CHANGELOG + perbarui tes kontrak; `ack:k5` bila hasil skenario contoh berubah | patch/minor |

Permukaan kontrak dijaga tes kunci `tests/Contracts/surface.lock.json`. Fake dan implementasi asli diuji dengan **tes kontrak yang sama**. Skenario contoh (kelompok id 1–4, `TAIF-1`…`TAIF-4`) ada di Spesifikasi Kontrak §5.3; seeder `ContractSampleSeeder` memakai id yang sama.

### 6.5 Route

- Dua lapis per fitur: web (Blade/Livewire, URL Indonesia) dan `/api/v1` (resource Inggris, kebab-case, jamak).
- Data kelompok bersarang di `/groups/{group}/...` dengan `scopeBindings()`. Transisi status = `POST /{resource}/{id}/{aksi}`. Konfigurasi di `/config/study-programs/{studyProgram}[/periods/{period}]`.
- Grup API Modul 1: `['api', 'auth:sanctum', 'abilities:modul1:*', 'throttle:api']`. Sesi SPA lolos pemeriksaan ability. Ability hanya membatasi modul; hak per peran tetap Policy.
- Urutan pemeriksaan permintaan dan daftar uji wajib per route: Route API v3 §18.1 dan §18.6.

---

## 7. Konvensi data (PostgreSQL 17, ERD v1.8)

- 54 tabel, 112 relasi. Nama tabel/kolom bahasa Inggris, snake_case, tabel jamak.
- Id `BIGINT` identity (kecuali `notifications.id` uuid). `jsonb` untuk `decision_history`, `config_snapshot`, dll. `varchar(30)` + `CHECK` sebagai pengganti ENUM. `timestamptz` disimpan UTC, ditampilkan WIB. Username disimpan huruf kecil.
- Aturan "satu yang aktif" memakai **partial unique index**, `UNIQUE NULLS NOT DISTINCT`, `CHECK`, dan FK komposit (mis. `academic_periods(id, study_program_id)`), bukan kolom generated. Daftar aturannya di SRS NFR-19 dan Route API §2.3 R10.
- `file_id` adalah FK biasa (**tidak polimorfik**). Riwayat keputusan disimpan sebagai kolom pada entitas utama (`decision_history`), **tanpa tabel riwayat dan tanpa audit trail terpusat**. Minggu timeline dihitung dari tanggal mulai periode, tanpa tabel minggu. Kalender semester = kegiatan `info` di timeline.
- Konfigurasi prodi bersifat hybrid: aturan yang dirujuk sebagai tabel relasional, parameter skalar di kolom JSON. Setiap kelompok menyimpan `config_snapshot` (BR-36); Modul 2 membaca snapshot, bukan konfigurasi terbaru.
- Migrasi hanya di `schema/` (Sequelize, raw SQL lewat helper untuk partial index dan FK komposit). Jangan mengubah migrasi yang sudah dijalankan di lingkungan bersama; buat migrasi baru.
- Tes memakai PostgreSQL 17 asli dengan `DatabaseTransactions`. **Bukan SQLite** (tidak mendukung constraint yang sama).

---

## 8. Kualitas dan keamanan yang harus dijaga rancangan

Fitur keamanan (F00.11–F00.13) dan LA (F04.12–F04.14) **tidak boleh dipotong**; keamanan didemokan ke dosen Kriptografi di Sprint 7.

| Area | Ketentuan |
|---|---|
| Kata sandi | bcrypt (cost ≥ 10) atau Argon2id; minimal 8 karakter, huruf + angka; rahasia awal/sementara tampil sekali |
| Rate limit | login 5/menit (username + IP), api 60/menit, uploads 20/menit, imports 3/menit, verify 30/menit |
| Enkripsi | AES-256 encrypted cast untuk isi feedback LA (semua tipe) dan token Google Calendar. Daftar data sensitif lain belum final (U-11) |
| Transport | HTTPS + HSTS, TLS ≥ 1.2; `APP_KEY` dan kredensial hanya di env |
| File | Disk lokal privat, signed URL 5 menit (BR-42), checksum SHA-256, validasi MIME asli + ekstensi + ukuran (default 10 MB), nama internal `NIM_Tahap_Jenis_vN` |
| Isolasi | Semua data kelompok berlabel `group_id`; akses lintas kelompok = 403/404 (NFR-26). Koordinator dibatasi prodinya; BAAF lintas prodi |
| Kinerja | p95 ≤ 3 dtk untuk 100 pengguna konkuren; layanan untuk Modul 2 p95 ≤ 1 dtk (NFR-01, NFR-02) |
| Pemeliharaan | Pint (PSR-12), Pest + Arch di GitHub Actions setiap PR, 0 percabangan kode per prodi |
| UI | Bahasa Indonesia, tanggal "14 November 2026" WIB, nyaman di lebar 360 px, tugas inti ≤ 3 klik |

---

## 9. Invarian domain yang paling sering dilanggar

Periksa setiap rancangan terhadap daftar ini:

1. **Pembimbing ≠ penguji** pada kelompok yang sama (BR-33): ditolak 409 di `ExaminerAssignmentService` **dan** indeks unik `(ta_group_id, lecturer_id) WHERE is_active`.
2. Peran pembimbing baru berlaku setelah **dipublikasikan** Koordinator. Dosen yang "memilih" usulan judul belum menjadi pembimbing.
3. Hanya **Pembimbing Utama (= Pembimbing 1, asumsi)** yang menyetujui/mengembalikan MoM dan LA. Bimbingan valid = MoM disetujui Pembimbing Utama, tidak dibatalkan, mahasiswa tercatat hadir.
4. Aksi di luar jendela timeline = 409 beserta tanggal jendela (BR-38). Fase `Extra` dianggap terbuka (asumsi Spesifikasi Kontrak §9 no. 6).
5. Objek yang sudah disetujui terkunci (409). Menolak, mengembalikan, membatalkan wajib membawa catatan (422 bila kosong).
6. Satu usulan judul aktif per kelompok; satu kelompok aktif per mahasiswa; satu periode aktif per prodi; satu akun Koordinator aktif per prodi; satu LA per kelompok per minggu.
7. `ReadinessService::evaluate` selalu menghitung ulang dan dipanggil ulang di server saat pengajuan; hasil di layar tidak dipercaya.
8. Tidak ada email, tidak ada pembuatan surat, tidak ada aktor Kaprodi, admin sistem, GBK, atau Dekan.

---

## 10. Cara bekerja

### 10.1 Sebelum merancang

1. Identifikasi FR, BR, dan use case terkait di SRS; catat sprint dan prioritasnya (Must/Should).
2. Tentukan **fitur pemilik** dan tabel yang disentuh (bagian 5.2). Bila tabel belum punya pemilik atau butuh tabel baru, itu perubahan ERD (bagian 11).
3. Periksa apakah data dari fitur lain dibutuhkan; bila ya, pakai kontrak yang ada atau rancang kontrak internal baru di lapisan yang sah.
4. Cek bagian 12 (pertentangan dokumen) dan Inventory §13–§14 untuk butir terbuka yang menyentuh rancangan.

### 10.2 Bentuk keluaran

- Bahasa Indonesia, mengikuti gaya dokumen proyek: tabel, kalimat pendek, istilah dari pedoman TA.
- Setiap pernyataan penting diberi status: **fakta** (sebut dokumen dan bagian), **asumsi**, **rekomendasi**, **belum diketahui**, atau **perlu keputusan**. Kode [A]–[E] dari Inventory boleh dipakai.
- Keputusan arsitektur dicatat sebagai ADR di `docs/adr/NNNN-<judul>.md` (Spesifikasi Kontrak §7.1 sudah menyebut `0002-kontrak-publik.md`): konteks, keputusan, alternatif yang ditolak, akibat, dokumen yang harus diubah.
- Perubahan pada dokumen lain disajikan sebagai tabel **Dokumen | Bagian | Perubahan**, dengan teks pengganti yang siap tempel.
- Kode contoh: PHP 8.3+, `declare(strict_types=1);`, `final`, DTO `readonly`. Tulis jujur bila kode **belum dijalankan** terhadap Laravel 13/Pest/PostgreSQL; banyak contoh di dokumen proyek berstatus demikian (Keputusan §9, Spesifikasi Kontrak §9).
- Skrip untuk tim ditulis untuk **PowerShell 7 di Windows (VS Code)**, karena itu lingkungan kerja tim. Jangan memakai here-string untuk menulis skrip yang berisi `'@`.

### 10.3 Daftar periksa sebelum menyerahkan rancangan

- [ ] Tidak ada impor dari `Features/<fitur lain>` dan tidak ada relasi Eloquent lintas fitur.
- [ ] Dependensi baru tetap acyclic dan sesuai lapisan.
- [ ] Setiap tabel yang ditulis dimiliki fitur itu.
- [ ] Transaksi dipegang orkestrator; notifikasi setelah commit.
- [ ] Policy memakai `GroupAccessGate`; Koordinator dibatasi prodi; uji lintas kelompok/prodi/peran direncanakan.
- [ ] Constraint database ada untuk setiap aturan "satu yang aktif", dan pelanggarannya dipetakan ke 409/422.
- [ ] Perubahan kontrak publik digolongkan (tambahan/merusak/perilaku) dan label PR-nya disebut.
- [ ] Perbedaan antarprodi ditaruh di konfigurasi.
- [ ] Dokumen terdampak terdaftar (bagian 11).

---

## 11. Perubahan yang merambat ke dokumen lain

| Bila Anda mengubah | Perbarui juga |
|---|---|
| Tabel atau kolom | ERD drawDB Part terkait + catatan `Perubahan_ERD_v<versi>`; migrasi Sequelize; kepemilikan tabel (Keputusan §3.3); `docs/SCHEMA.md` bila sudah ada; `ack:k5` bila tabel bersama |
| Daftar atau batas fitur | Keputusan §3; kolom fitur pemilik di Route API §2.4 dan bagian 4–9; daftar di skrip pembuat fitur; NFR-23 (jumlah fitur) |
| Kontrak publik | Spesifikasi Kontrak; `surface.lock.json`; `CHANGELOG-kontrak.md`; Route API §17.1; SRS Bagian 5 dan NFR-24; Fake + `SampleData` |
| Kontrak internal | Keputusan §3.5; Route API §17.2 |
| Route atau middleware | Route API (tabel endpoint, keterlacakan §19.1); uji wajib §18.6 |
| Perilaku yang tertulis di kriteria penerimaan | SRS (FR terkait) + User Stories + Use Case; ini perubahan lingkup bila mengubah apa yang dijanjikan ke klien |

---

## 12. Pertentangan dokumen yang sudah diketahui (per 30 Nov 2026)

Jangan mengikuti teks lama ini. Pakai kolom "Yang berlaku" dan usulkan perbaikan dokumennya.

| Topik | Teks lama | Yang berlaku |
|---|---|---|
| spatie teams | Route API v3 §2.2 (KOOR "spatie team = prodi", BAAF "team 0") dan §3.3; SRS FR-M00-02 catatan | ERD v1.8 Q2–Q3: spatie **tanpa teams**; prodi Koordinator dari `users.study_program_id` |
| Versi ERD yang dirujuk | SRS Rev30Nov dan Route API v3 menyebut ERD v1.7 | ERD v1.8 (isi tabel sama, tanpa `active_team_id` dan `team_id`) |
| Namespace `GroupAccessGate` | Route API v3 §18.5: `App\Contracts\Modul1\Grouping\GroupAccessGate`, metode `supervisorsPublished()` | Spesifikasi Kontrak §3.2: `App\Contracts\Modul1\Groups\GroupAccessGate`; status publikasi dibaca dari `summary()->supervisorsPublished` |
| Sub-folder `Data/` kontrak | Keputusan §7.1, Route API v3 §3.1 | Spesifikasi Kontrak §2.1: DTO di namespace domain, tanpa `Data/` |
| Daftar kontrak publik | Keputusan §3.5 dan Route API §17.1 (10 kontrak, `FileAccessResolver` internal); SRS Bagian 5 | Spesifikasi Kontrak v1.0: 15 kontrak (+ `RoomReader`, `DocumentReader`, `ProgressReader`), `FileAccessResolver` publik |
| Waktu pembekuan kontrak | "dibekukan sebelum Sprint 5" (SRS, Route API, Keputusan) | v1.0.0 berlaku sejak **awal Sprint 4**, dengan Fake |
| Binding `{group}` | Route API v3 §18.4: binding ke model `TaGroup` | Spesifikasi Kontrak §2.5: model `Group` untuk route Modul 1, `GroupSummary` untuk route Modul 2 |
| Aturan `ack:k5` | SRS NFR-24: semua perubahan kontrak publik perlu `ack:k5` | Spesifikasi Kontrak §6.2: hanya perubahan merusak; tambahan cukup diberitahukan (SRS belum diperbarui) |
| Peran di User Stories | US §1.1: "satu akun dapat memegang beberapa peran" | Satu peran global per akun (C-04) |
| Data penguji di Use Case | UC-M03-20: "data di Modul 2, Modul 1 hanya membaca" | Disimpan Modul 1, ditulis Modul 2 lewat kontrak (C-06) |

---

## 13. Butir terbuka yang memengaruhi arsitektur

Ringkasan dari Inventory §17 dan Route API §19.3. Periksa ulang statusnya di dokumen proyek sebelum mengandalkannya.

| Butir | Dampak ke rancangan |
|---|---|
| Q-03 F00.9 tanda tangan digital + QR dan F00.8 generator (bentrok dengan prinsip wadah) | Usulan Route API: tanda tangan atas data keputusan di Modul 2. Jangan menambah tanda tangan di Modul 1 |
| Q-04 persetujuan dosen PABWE atas monolith + `/api/v1` | Bila ditolak, lapisan API bisa berubah; jaga agar aturan bisnis tetap di Service |
| Q-06/D-05 penyimpanan penguji | Sudah direkomendasikan dan dipakai ERD v1.8; teks SRS/UC belum seragam |
| Q-07/D-07 draf 19 fitur dan R1–R13 | Dipakai sebagai acuan; belum disetujui formal |
| Q-09 keadaan repo | Periksa sebelum menganggap struktur sudah ada |
| Q-12 server kampus (PostgreSQL 17, Docker, TLS) | Deploy Docker Compose di VPS kampus masih asumsi (NFR-20) |
| Q-13 paket GitHub | CODEOWNERS dan proteksi branch di repo private mungkin butuh paket berbayar; siapkan cadangan berbasis konvensi + CI |
| Q-14 daftar data sensitif | Menentukan kolom yang dienkripsi untuk demo Kriptografi |
| Q-15 akses Koordinator ke semua ruang kelompok prodi, pengelola template | Asumsi saat ini: ya, dan hanya Koordinator |
| Bentuk `rubric` JSON, nilai `academic_periods.status`, tenggat revisi F09.4, pembersihan berkas yatim | Spesifikasi Kontrak §9 |

---

## 14. Tata kelola repo (rekomendasi, belum diterapkan)

- Satu organisasi GitHub untuk kedua kelompok; team `kelompok-4`, `kelompok-5`, `maintainers`; repo `Sistem-Administrasi-Tugas-Akhir-FITE`.
- Branch: `main` (hanya PR dari `develop`), `develop` (PR + 1 persetujuan + CI hijau), cabang kerja `feat/m1-<fitur>-<ringkas>`.
- Label: `ack:k4`, `ack:k5`, `contract:additive`.
- CODEOWNERS: `/app/Modules/Modul1/` → kelompok-4; `/app/Contracts/`, `/app/Shared/`, `/schema/`, `/tests/Arch/`, `/docs/` → kedua kelompok; `/app/Contracts/Modul2/` → kelompok-5.

---

## 15. Istilah

| Istilah | Arti |
|---|---|
| BAAF | Biro Administrasi Akademik FITE (tingkat fakultas, lintas prodi) |
| KOOR | Koordinator TA; akun khusus per prodi |
| PBU / Pembimbing Utama | Pembimbing 1; satu-satunya penyetuju MoM dan LA |
| Pembimbing Pendamping | Pembimbing 2; hanya melihat |
| PGJ | Penguji 1/2; ditetapkan Koordinator di Modul 2 |
| MoM | Minutes of Meeting per sesi bimbingan (Template MoM TA 2026) |
| LA | Laporan Kegiatan mingguan per kelompok (Template LA TAIF 2026/2027) |
| Surat Siap Maju | Surat Pernyataan Siap Maju SEMPRO; diisi pembimbing di Modul 2, datanya dari `ReadinessService` |
| Ruang kelompok | Halaman per kelompok (`Workspace`), terbuka bertahap a–b–c |
| TAIF-1 | Nama kelompok: TA + kode prodi + nomor; kode resmi turunan TAIF-2026/2027-01 |
| Snapshot konfigurasi | `ta_groups.config_snapshot`, konfigurasi yang dibekukan saat kelompok dibentuk (BR-36) |
| Fake | Implementasi kontrak sementara tanpa database, dipakai sampai implementasi asli siap |
