# Panduan Backend — Sistem Administrasi TA FITE

Pintu masuk untuk pengembang backend Modul 1 (Kelompok 4). Baca berurutan:

| Dokumen | Isi |
|---|---|
| **BACKEND.md** (ini) | Stack, cara menjalankan, alur permintaan, aturan menulis kode, daftar fitur |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Modular monolith, lapis fitur, aturan R1–R13, kontrak publik, kepemilikan tabel |
| [SCHEMA.md](SCHEMA.md) | Skema database dan migrasi Sequelize |
| [ERD.md](ERD.md) | ERD Modul 1 per bagian; [ERD-modul2.md](ERD-modul2.md) untuk Modul 2 |
| [API.md](API.md) | Autentikasi, format respons dan kesalahan, 128 endpoint `/api/v1` |
| [adr/](adr/) | Keputusan arsitektur (0001 modular monolith, 0002 kontrak publik, 0003 bcrypt impor) |
| [FRONTEND.md](FRONTEND.md) | Sisi tampilan (Blade, Livewire, komponen UI) |

## Stack

| Bagian | Versi / alat |
|---|---|
| Bahasa & framework | PHP 8.3+, Laravel 13 |
| Halaman web | Livewire 4 (komponen per fitur) + Fortify (login sesi) |
| API | `/api/v1`, Laravel Sanctum (token dan sesi SPA) |
| Hak akses | spatie/laravel-permission (satu peran global per akun) + Policy + `GroupAccessGate` |
| Database | PostgreSQL 17; skema dikelola migrasi **Sequelize** di `schema/` (`php artisan migrate` diblokir) |
| Spreadsheet | `App\Shared\Spreadsheet` (baca dan tulis .xlsx/.csv sendiri dengan ZipArchive) untuk impor akun dan timeline |
| Pengujian | Pest 4 (+ `arch()`), database `ta_paperless_test` |
| Format kode | Laravel Pint |

## Menjalankan

```powershell
composer run setup                                     # install, .env, key, build aset
cd schema; npm install; npm run db:migrate; npm run db:migrate:test; cd ..
php artisan db:seed                                    # data contoh TAIF-1..4 + akun demo (lokal saja)
composer run serve                                     # server lokal cepat, http://127.0.0.1:8000
composer test                                          # semua tes
```

Untuk tugas terjadwal di lokal: `php artisan schedule:work`. Antrean memakai driver `sync` di lokal, jadi tidak perlu worker.
Akun demo dan isi data contoh ada di [PAGES.md](PAGES.md#akun-demo). Mode cepat server lokal dijelaskan di [PERFORMA-LOKAL.md](PERFORMA-LOKAL.md).

## Letak kode

```
app/
├─ Contracts/Modul1/        kontrak publik untuk Modul 2 (v1.0.0, dikunci) + Fakes/SampleData
├─ Modules/Modul1/
│  ├─ Contracts/            kontrak internal antarfitur Modul 1 (mis. Workspace/RoomActor)
│  ├─ Features/<Fitur>/     19 fitur + Prototypes
│  └─ Modul1ServiceProvider.php   memuat route, view, Livewire, bindings tiap fitur
├─ Shared/                  middleware, Spreadsheet, Support (TanggalWib, ServerLokal), Navigation
└─ Models/User.php          satu-satunya model bersama
config/modul1.php           pengaturan Modul 1 (berkas, HTTPS, menu, akun demo)
routes/console.php          jadwal tugas
schema/migrations/          migrasi Sequelize (26 file)
tests/                      Arch, Contracts, Smoke, Features/Modul1, Features/Modul2
```

Isi satu folder fitur:

| Folder / berkas | Isi |
|---|---|
| `bindings.php` | Ikatan kontrak → implementasi, Policy, resolver hak unduh berkas, listener, route binding, perintah artisan |
| `Models/` | Model Eloquent untuk tabel milik fitur ini saja |
| `Services/` | Semua aturan bisnis. Dipanggil oleh Livewire **dan** controller API |
| `Livewire/` + `Views/` | Halaman web (lihat FRONTEND.md) |
| `Http/Controllers`, `Http/Requests`, `Http/Resources` | API: controller tipis, FormRequest untuk validasi, Resource untuk bentuk JSON |
| `Policies/` | Hak akses per model |
| `Console/` | Perintah artisan fitur |
| `routes/web.php`, `routes/api.php` | Route web (`m1.*`) dan API (`api.v1.m1.*`) |

Buat fitur baru dengan `scripts/new-feature.ps1 -Name NamaFitur` supaya kerangkanya seragam.

## Alur satu permintaan

```
Web : route m1.* → middleware (sesi, akun aktif, wajib ganti sandi) → komponen Livewire ─┐
API : route api.v1.m1.* → middleware (Sanctum, ability, throttle) → Controller + FormRequest ─┤
                                                                                          ▼
                                     Service fitur ── Policy / GroupAccessGate / RoomActor (hak akses)
                                          │         ── DB::transaction (bila menulis > 1 tabel)
                                          │         ── kontrak fitur lain (Files, Notifications, ...)
                                          ▼
                                     Model Eloquent ── PostgreSQL (constraint = penjaga terakhir)
                                          │
                                     NotificationService (ditulis setelah commit)
```

Contoh nyata: jadwal bimbingan. `GuidanceRoom::ajukanJadwal()` (Livewire) membentuk `RoomActor` dari pengguna dan kelompok,
lalu memanggil `ScheduleService::propose()`. Service memeriksa bahwa pemanggil anggota kelompok, ruang sudah tahap c, dosen
adalah Pembimbing 1/2, dan waktunya di masa depan. Setelah itu Service menyimpan `guidance_schedules` dan mengirim notifikasi
ke dosen. Bila aturan dilanggar, Service melempar `RuleViolationException`; Livewire menampilkannya sebagai pesan di halaman,
API mengembalikannya sebagai 409.

## Aturan menulis kode backend

1. **Aturan bisnis hanya di Service.** Controller dan komponen Livewire hanya mengumpulkan input, memanggil Service, dan
   menampilkan hasil. Satu aturan tidak boleh ditulis dua kali untuk web dan API (R7).
2. **Satu tabel satu pemilik.** Hanya fitur pemilik yang punya model Eloquent untuk tabelnya. Fitur lain membaca lewat
   kontrak yang mengembalikan DTO `final readonly` (R2, R10). Daftar pemilik ada di ARCHITECTURE.md.
3. **Antarfitur lewat kontrak.** Jangan `use` kelas dari `Features/<FiturLain>`; tes arsitektur akan gagal (R1).
   Kontrak di `app/Contracts/Modul1` dikunci v1.0.0 dan dipakai Kelompok 5; perubahannya mengikuti aturan di ARCHITECTURE.md.
4. **Tolak dengan alasan yang jelas.** Pelanggaran aturan bisnis dilempar sebagai
   `RuleViolationException::because([new Reason('kode_stabil', 'Pesan berbahasa Indonesia.')])` (HTTP 409).
   Kesalahan isian per kolom memakai `ValidationException::withMessages([...])` (HTTP 422).
   Tidak ditemukan atau di luar hak: `abort(404)` / Policy (403).
5. **Transaksi di orkestrator, notifikasi setelah commit.** Bungkus penulisan beberapa tabel dengan `DB::transaction`.
   `NotificationService` sudah menunda penulisan sampai commit (`DB::afterCommit`), jadi notifikasi tidak terkirim
   bila transaksi batal (R6).
6. **Hak akses dicek di server, dua lapis.** Peran lewat Policy/spatie; keanggotaan dan peran di kelompok (anggota,
   Pembimbing 1/2, Penguji, Koordinator prodi) lewat `GroupAccessGate` atau `RoomActor` (R8). Koordinator dan dosen hanya
   melihat data prodinya sendiri.
7. **Berkas lewat kontrak Files.** Simpan dengan `FileStorageService` (validasi jenis/ukuran, checksum SHA-256); hak unduh
   ditentukan `FileAccessResolver` milik fitur pemilik (R9). Jangan menulis ke disk langsung atau membuat URL publik.
8. **Database adalah penjaga terakhir.** Aturan "satu yang aktif" memakai indeks unik parsial, relasi memakai foreign key.
   Pelanggarannya diubah menjadi 409/422 di `bootstrap/app.php`, bukan 500. Tetap periksa aturan di Service supaya pesannya jelas.
9. **Skema hanya lewat Sequelize.** Tambah migrasi dengan `cd schema; npm run migration:new -- nama`, jalankan untuk
   `ta_paperless` dan `ta_paperless_test`. Folder `database/migrations` harus kosong; jangan memakai `RefreshDatabase` di tes.
10. **Penamaan.** Folder fitur PascalCase bahasa Inggris, kelas dan tabel bahasa Inggris, URL web dan teks antarmuka bahasa
    Indonesia. Nama method aksi Livewire tidak boleh memakai nama bawaan `$wire` (dijaga tes `LivewireMethodNamesTest`).
11. **Rahasia dan data sensitif.** Kata sandi bcrypt; isi sensitif memakai cast `encrypted` (contoh: `LaFeedback`, AES-256).
    Jangan menaruh data pribadi di URL atau log.
12. **Modul 2 milik Kelompok 5.** Jangan mengubah `app/Modules/Modul2` atau `tests/Features/Modul2`.

## Memo baca per request

`App\Shared\Support\RequestMemo` (scoped, satu per request) menyimpan hasil baca yang sering diulang dalam satu
halaman: hak akses kelompok (`GroupAccessGate`), periode dan prodi (`PeriodReader`), snapshot konfigurasi, dokumen
wajib, lencana menu, usulan judul aktif. `SharedServiceProvider` mengosongkan seluruh memo setiap ada query tulis atau
rollback, jadi data tidak pernah basi. Hasilnya (7 Des 2026): halaman daftar kelompok Koordinator turun dari 227 ke 24
query, ruang kelompok tab LA dari 154 ke 30.

Saat menambah pembaca baru:

1. Baca yang diulang dalam satu halaman → `$memo->remember('namespace.kunci', fn () => …)`.
2. Data per kelompok yang dipanggil di dalam loop daftar → `$memo->perGroup('namespace', $groupId, fn (array $ids) => peta id → nilai)`;
   `GroupReader::groupIdsInProgram()` menandai kelompok yang tampil sehingga semuanya dimuat dalam satu putaran query.
3. Jangan memo data yang ditulis lewat jalur selain koneksi database Laravel (mis. berkas di disk).

Di produksi: `CACHE_LIMITER_STORE=file` (atau `redis`) agar throttle tidak menulis ke tabel `cache` setiap request;
saat deploy jalankan `composer install --no-dev --optimize-autoloader`, `php artisan optimize`, dan aktifkan OPcache.

## Daftar fitur Modul 1

Lapis menentukan arah ketergantungan: fitur lapis atas boleh memakai kontrak lapis bawah, tidak sebaliknya.

| Fitur | Lapis | Tabel milik | API | Isi utama |
|---|---|---|---|---|
| Auth | L0 | sessions, personal_access_tokens, tabel spatie | 6 | Login sesi dan token, profil, ganti kata sandi |
| MasterData | L0 | study_programs, academic_periods, rooms | 13 | Prodi, periode akademik (aktif/nonaktif), ruangan |
| Files | L0 | files | 3 | Penyimpanan pusat, URL unduh bertanda tangan, pembersihan berkas yatim |
| Notifications | L0 | notifications | 4 | Notifikasi dalam aplikasi |
| UserManagement | L1 | users, user_imports, coordinator_account_holders | 13 | Akun oleh BAAF, impor Excel, reset sandi, pemegang akun Koordinator |
| Announcements | L1 | announcements, announcement_attachments, announcement_study_program | 9 | Pengumuman dengan lampiran, sasaran prodi/peran, sematan |
| Timeline | L1 | timeline_activities | 8 | Jadwal kegiatan periode, jendela waktu (mis. pendaftaran) |
| Grading | L1 | assessment_components, component_assessor_shares, grade_scales, result_classifications | 4 | Komponen penilaian, bobot, skala nilai |
| Configuration | L2 | program_configurations, stages, stage_approval_steps, required_documents, form_templates | 19 | Profil konfigurasi per prodi/periode, tahapan, dokumen wajib, template form, snapshot per kelompok |
| Registration | L2 | eligibility_requirements, ta_registrations, registration_requirement_items | 16 | Syarat kelayakan, pendaftaran, verifikasi Koordinator |
| Grouping | L3 | ta_groups, group_members, group_lecturers, group_change_requests, examiner_drafts | 14 | Kelompok, pembimbing, penetapan penguji, pengajuan perubahan |
| Titles | L4 | title_proposals, title_change_requests, topics | 9 | Usulan judul, topik dosen, perubahan judul |
| Guidance | L4 | guidance_schedules, minutes_of_meetings, mom_attendances, action_items, guidance_forms | — | Jadwal bimbingan, MoM, tindak lanjut, progres bimbingan valid. Formulir bimbingan sudah dihapus (13 Des 2026); tabel `guidance_forms` masih ada di skema tetapi tidak dipakai |
| WeeklyReports | L4 | weekly_activity_reports, la_feedbacks | — | Laporan Kegiatan mingguan, feedback terenkripsi, pengingat |
| Documents | L4 | document_submissions, document_reviews, similarity_checks | 8 | Unggah dokumen per tahap, review, Turnitin/GenAI |
| Readiness | L5 | — | — | Status siap maju untuk Modul 2 |
| Monitoring | L5 | — | — | Pemantauan bimbingan dan kelompok tidak aktif |
| Workspace | L5 | — | 2 | Ruang kelompok bertahap (a, b, c), `RoomActor` |
| Dashboard | L5 | — | 1 | Beranda per peran, lencana menu |

Tabel `google_calendar_tokens` sudah ada di skema, tetapi sinkronisasi Google Calendar (FR-M04-11, Should) belum dibangun.
Fitur bertanda "—" di kolom API saat ini hanya tersedia lewat web.

## Tugas terjadwal dan perintah artisan

| Perintah | Jadwal | Fitur |
|---|---|---|
| `files:prune-orphans` | setiap hari 02.00 | Files: hapus berkas di disk privat yang tidak tercatat |
| `la:send-reminders` | setiap jam | WeeklyReports: pengingat LA H-1 |
| `m2:revisions-check-deadlines` | setiap hari 07.00 WIB | Modul 2 (Kelompok 5) |

Di server, jalankan `php artisan schedule:run` setiap menit lewat cron.

## Pengaturan `.env` Modul 1

| Variabel | Bawaan | Arti |
|---|---|---|
| `MODUL1_CONTRACTS` | `auto` | `auto` = implementasi asli bila sudah terikat, Fake bila belum; `fake` = semua kontrak memakai Fake |
| `MODUL1_FILES_DISK` / `MODUL1_FILES_MAX_MB` | `local` / `10` | Disk berkas privat dan batas ukuran unggah |
| `MODUL1_REGISTRATION_EVIDENCE_MB` | `5` | Batas ukuran bukti syarat kelayakan |
| `MODUL1_REGISTRATION_ACTIVITY` | `Pendaftaran` | Nama kegiatan timeline yang membuka jendela pendaftaran; bila tidak ada, pendaftaran dianggap terbuka |
| `MODUL1_FORCE_HTTPS`, `MODUL1_HSTS_MAX_AGE`, `MODUL1_HSTS_INCLUDE_SUBDOMAINS` | `false`, `31536000`, `false` | Paksa HTTPS dan HSTS (nyalakan di produksi) |
| `MODUL1_IMPORT_BCRYPT_ROUNDS` | `10` | Biaya bcrypt saat impor akun massal (ADR 0003) |
| `MODUL1_PROTOTYPE_PAGES` | `true` | Tampilkan halaman prototipe Modul 2 |
| `MODUL1_DEFAULT_ROLE` | `mahasiswa` | Peran cadangan bila jenis akun belum bisa ditentukan |

Produksi: `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database` + `php artisan queue:work`.

### HTTPS di belakang reverse proxy (mixed content)

TLS diakhiri reverse proxy, sedangkan aplikasi menerima HTTP dari proxy. Bila header
`X-Forwarded-Proto` tidak sampai atau proxynya belum dipercaya (`TRUSTED_PROXIES` kosong), Laravel
menganggap permintaan berjalan di HTTP. Akibatnya `@vite`, `@fluxScripts`, Livewire, `asset()`, dan
`action` form menghasilkan URL `http://…`; browser memblokirnya sebagai **mixed content** saat halaman
dibuka lewat `https://…`.

`AppServiceProvider::boot()` memaksa skema URL menjadi `https` saat `APP_ENV=production` atau
`APP_URL` diawali `https://`, sehingga URL aset dan form tetap https meskipun proxy tidak meneruskan
skema. Checklist server:

| Pengaturan | Nilai | Catatan |
|---|---|---|
| `APP_URL` | `https://fite-ta.del.ac.id` | Tanpa garis miring di akhir |
| `TRUSTED_PROXIES` | IP/CIDR proxy, mis. `10.11.0.1` | Pakai `*` hanya bila port aplikasi tidak dapat dijangkau langsung |
| `SESSION_SECURE_COOKIE` | `true` | Cookie sesi hanya dikirim lewat HTTPS |
| `MODUL1_FORCE_HTTPS` | `true` hanya bila proxy mengirim `X-Forwarded-Proto` | Tanpa header itu redirect HTTP→HTTPS berputar terus meski `TRUSTED_PROXIES` sudah diisi |
| `CORS_ALLOWED_ORIGINS`, `SANCTUM_STATEFUL_DOMAINS` | domain https | Harus sama dengan `APP_URL` |

Idealnya reverse proxy juga meneruskan skema asli:

```nginx
proxy_set_header Host $host;
proxy_set_header X-Real-IP $remote_addr;
proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
proxy_set_header X-Forwarded-Proto $scheme;
```

Setelah mengubah `.env`: `php artisan optimize:clear` lalu mulai ulang kontainer/aplikasi
(`docker compose restart app`). Bila kode berubah, bangun ulang image (`docker compose up -d --build`).
Periksa dengan membuka **View Source** halaman login: tidak boleh ada
`http://fite-ta.del.ac.id/...`, dan `curl -sI https://fite-ta.del.ac.id/login` mengembalikan
`200`/`302` tanpa redirect berulang.

## Pengujian

| Folder | Isi |
|---|---|
| `tests/Arch` | Batas modul, aturan kontrak, nama aksi Livewire (tanpa database) |
| `tests/Contracts` | Kunci permukaan kontrak publik, kesetaraan Fake dan implementasi asli |
| `tests/Smoke` | Platform, middleware, pemblokir migrasi |
| `tests/Features/Modul1` | 44 file uji fitur, transaksi per tes di `ta_paperless_test` |

```powershell
composer test                                   # semua
php artisan test tests/Features/Modul1/Guidance # satu folder
php artisan test --filter=MoM                   # berdasarkan nama
vendor/bin/pint --dirty                         # rapikan format file yang berubah
```

Setiap perubahan aturan bisnis disertai tes di `tests/Features/Modul1/<Fitur>`. Tulis nama tes dalam bahasa Indonesia dan
sebut kode kebutuhan bila ada (mis. `FR-M04-13`), supaya kebutuhan bisa ditelusuri ke kode dan tes.
