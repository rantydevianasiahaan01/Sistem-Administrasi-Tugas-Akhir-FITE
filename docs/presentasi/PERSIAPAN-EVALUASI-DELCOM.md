# Persiapan Evaluasi Kontribusi Delcom: Sistem Administrasi TA Paperless FITE

Jawaban atas 10 pertanyaan evaluasi. Angka dan versi di bawah diambil langsung dari repo (`composer.lock`, `node_modules`, `Dockerfile`, `docker-compose.yml`, `git log`) dan dari uji di aplikasi lokal pada **16 Desember 2026**.

---

## 1. Cek Lighthouse (1 halaman acak)

**Halaman yang diuji:** `/login` (halaman pertama yang dibuka semua aktor)
**Alat:** Lighthouse 13.8.0, Chrome headless, profil *mobile* (bawaan Lighthouse), server lokal `http://localhost:8000`

| Kategori | Skor |
|---|---|
| Performance | **100** |
| Accessibility | **100** |
| Best Practices | **100** |
| SEO | **92** |

| Metrik | Nilai |
|---|---|
| First Contentful Paint | 0,8 dtk |
| Largest Contentful Paint | 0,8 dtk |
| Total Blocking Time | 0 ms |
| Cumulative Layout Shift | 0,001 |
| Speed Index | 1,3 dtk |

**Catatan:**
- SEO 92 karena halaman belum punya `<meta name="description">`. Perbaikannya cukup satu baris di layout.
- Target di SRS (NFR-17, Should): Accessibility ≥ 90 di 10 halaman utama. Halaman login sudah memenuhinya.
- Skor Performance sangat bergantung pada CPU laptop dan ekstensi browser. Saat demo, jalankan `composer run serve:demo` (APP_DEBUG=false, JS Livewire/Flux versi *minified*) dan buka Lighthouse di jendela Incognito. Lihat `docs/PERFORMA-LOKAL.md`.
- **Kalau dosen memilih halaman setelah login** (mis. Beranda): login dulu di Chrome, buka DevTools → tab Lighthouse → *Analyze page load*. Lighthouse memakai sesi browser yang sedang login.

---

## 2. Use Case Diagram vs implementasi (login sebagai 1 aktor acak)

Berkas `Use_Case_Diagram_Modul1_Rev26Nov.drawio` tidak ada di repo. Use case-nya dicocokkan dengan **SRS Modul 1** (`docs/ref/SRS Modul1_FR NFR Kelompok4_Rev30Nov.md`) yang memakai ID use case yang sama.

**Aktor yang diuji:** Dosen (akun demo `dosen.demo` / `password`)

| Use case di SRS (aktor Dosen) | Menu yang muncul setelah login | Sesuai? |
|---|---|---|
| UC-M00-01 Login → Beranda sesuai peran (FR-M00-01 AC1) | Login berhasil, diarahkan ke `/dashboard` (Beranda Dosen) | Ya |
| Klaim/tolak usulan judul kelompok (FR-M03-04) | **Usulan Judul** | Ya |
| Lihat Anak bimbingan (FR-M03-12) | **Kelompok Bimbingan**, **Seminar & Sidang → Anak Bimbingan** | Ya |
| Pembimbing Utama menyetujui/mengembalikan MoM dan LA, me-review dokumen (M04, M05) | Dari halaman Kelompok Bimbingan (ruang kelompok) | Ya |
| Lihat Anak penguji, baca saja (FR-M03-13) | **Seminar & Sidang → Anak Penguji** | Ya |
| Mengusulkan topik (Should) | **Topik TA** | Ya |
| Lihat pengumuman (FR-M00-13) | **Pengumuman** | Ya |
| Modul 2: persetujuan pengajuan seminar/sidang, jadwal | **Seminar & Sidang → Persetujuan, Jadwal, Ringkasan Asesmen** | Ya |

**Batas akses juga dicek** (FR-M00-02 AC4: Dosen membuka halaman peran lain → HTTP 403):

| URL dibuka sebagai Dosen | Milik peran | Hasil |
|---|---|---|
| `/usulan-judul` | Dosen | 200 (boleh) |
| `/kelola-akun` | BAAF | **403** |
| `/validasi-mom` | Koordinator TA | **403** |

Kesimpulan: menu dan hak akses aktor Dosen sesuai use case. Untuk aktor lain, pakai akun demo berikut (hanya dibuat bila `APP_ENV=local`):

| Aktor | Username | Kata sandi |
|---|---|---|
| Mahasiswa | `11322001` | `password` |
| Dosen | `dosen.demo` | `password` |
| Koordinator TA | `koordinator.demo` | `password` |
| BAAF | `baaf.demo` | `password` |

Untuk mahasiswa yang sudah punya kelompok dan pembimbing: `php artisan db:seed --class=UjiAlurModul1Seeder` → `11S26100` / `password`.

---

## 3. ERD/CDM vs model Laravel (2 sampel acak)

Skema dibuat lewat migrasi **Sequelize** di `schema/migrations` (bukan `php artisan migrate`), lalu dipakai oleh model Eloquent di tiap fitur. ERD ada di `docs/ERD.md` (Modul 1) dan `docs/ERD-modul2.md` (Modul 2).

### Sampel 1: `academic_periods` (periode akademik)

| Kolom ERD (`docs/ERD.md`) | Migrasi (`20261127000001-m00-platform-akun-master.js`) | Model `MasterData/Models/AcademicPeriod.php` |
|---|---|---|
| `id` bigserial PK | `id` | `@property int $id` |
| `study_program_id` FK | `bigint NOT NULL REFERENCES study_programs` | `$fillable`, cast `integer`, relasi `studyProgram()` (BelongsTo) |
| `name` varchar | `varchar(20) NOT NULL` | `$fillable` |
| `semester` varchar | CHECK `odd`/`even` | `$fillable` |
| `start_date` date | `date NOT NULL` | cast `immutable_date` |
| `end_date` date | `date NOT NULL`, CHECK `end_date > start_date` | cast `immutable_date` |
| `status` varchar | default `draft`, CHECK `draft`/`active`/`inactive` | default `draft`, cast ke enum `PeriodStatus` (Draft, Active, Inactive) |

Hasil: **sesuai.** Aturan "satu periode aktif per prodi" dijaga di database dengan indeks unik parsial `academic_periods_one_active_per_program ... WHERE status = 'active'`.

### Sampel 2: `ta_groups` (kelompok TA)

| Kolom ERD | Migrasi (`20261127000004-m02-m03-pendaftaran-kelompok.js`) | Model `Grouping/Models/Group.php` |
|---|---|---|
| `id` PK | `id` | `$id` |
| `study_program_id` FK | `REFERENCES study_programs` | `$fillable`, cast `integer` |
| `academic_period_id` FK | FK komposit `(academic_period_id, study_program_id)` ke `academic_periods` | `$fillable`, cast `integer` |
| `name` varchar | `varchar(20)`, unik per prodi + periode | `$fillable` |
| `sequence_number` int | CHECK `>= 1`, unik per prodi + periode | cast `integer` |
| `official_code` varchar | `varchar(40) NOT NULL` | `$fillable` |
| `current_title` varchar | `varchar(255) NULL` | `$fillable` |
| `room_stage` varchar | default `a`, CHECK `a`/`b`/`c` | default `a` |
| `config_version` int | `int NOT NULL` | cast `integer` |
| `config_snapshot` jsonb | `jsonb NOT NULL` | cast `array`, dibaca lewat `parameter()` |
| `is_published` boolean | default `false` | default `false`, cast `boolean` |
| `published_at` timestamptz | `NULL` | cast `immutable_datetime` |
| `created_by` FK | `REFERENCES users` | cast `integer` |
| *(tidak ada di diagram)* | `group_published_at` (migrasi `20261212000029-m03-draf-kelompok`) | cast `immutable_datetime`, `isDraft()` |

Hasil: **sesuai**, dengan satu selisih: kolom `group_published_at` (fitur kelompok Draf, 12 Des 2026) sudah ada di migrasi dan model, dan tercatat di `docs/SCHEMA.md`, tetapi **belum digambar di diagram `docs/ERD.md`**. Kalau ditanya, jawab jujur: kolom ditambah lewat migrasi baru, diagram ERD belum diperbarui.

Relasi di model: `members()` / `activeMembers()` ke `group_members`, `lecturers()` / `activeLecturers()` ke `group_lecturers` (HasMany, kunci `ta_group_id`).

---

## 4. Role di aplikasi dan perannya

Setiap akun punya **satu peran global** (kolom `users.account_type`, enum `App\Models\AccountType`, peran Spatie Permission). Tidak ada fitur ganti peran.

| Role | Peran |
|---|---|
| **Mahasiswa** | Mendaftar TA dan mengunggah bukti syarat, mengusulkan judul, mengunggah MoM bimbingan, LA mingguan, dokumen, bukti Turnitin/GenAI; mengajukan seminar/sidang, mengunggah revisi dan artefak akhir; melihat nilai dan surat kelulusan |
| **Dosen** | Mengklaim/menolak usulan judul, mengusulkan topik, melihat kelompok bimbingan dan kelompok yang diuji, menyetujui pengajuan seminar/sidang |
| **Koordinator TA** (akun khusus per prodi, terpisah dari akun Dosen) | Mengatur periode dan konfigurasi prodi (tahapan, dokumen wajib, komponen penilaian, skala nilai), memverifikasi pendaftaran, membentuk dan mempublikasikan kelompok, memvalidasi dan mempublikasikan pembimbing, menetapkan penguji, memvalidasi MoM/LA/dokumen/Turnitin, memantau kelompok, menjadwalkan seminar/sidang, mengunci nilai, laporan |
| **BAAF** (Biro Administrasi Akademik FITE) | Mengelola akun (impor Excel, reset kata sandi setelah verifikasi identitas), ruangan, pengumuman; verifikasi artefak akhir dan penerbitan surat kelulusan; ruang & tautan Zoom; ekspor |

**Peran per kelompok** (melekat pada akun Dosen, tabel `group_lecturers`): Pembimbing 1 (Utama), Pembimbing 2 (Pendamping), Penguji 1, Penguji 2. Hanya **Pembimbing Utama** yang menyetujui MoM dan LA. Satu dosen tidak boleh memegang dua peran di kelompok yang sama (BR-33, dijaga indeks unik).

Ada juga tipe akun `service` (akun layanan tanpa peran, untuk token API).

---

## 5. Fitur dan masalah yang diselesaikan

**Masalah utama:** administrasi TA di FITE masih memakai kertas, eCourse, dan Google Drive. Persetujuan (pendaftaran, pembimbing, MoM, LA, Turnitin) tidak punya jejak tanpa tanda tangan basah, Koordinator sulit memantau progres mingguan kelompok, dan aturan tiap prodi (S1IF, S1SI, S1TE) berbeda.

### Modul 1 (Kelompok 4): dari akun sampai siap seminar/sidang

| Sub-modul | Fitur | Masalah yang diselesaikan |
|---|---|---|
| M00 Platform & keamanan | Login akun lokal, profil, ganti kata sandi, kelola akun + impor Excel, master data (periode, ruangan), penyimpanan berkas privat, notifikasi in-app, pengumuman, Beranda, REST API v1 | Satu pintu masuk yang aman; BAAF tidak perlu membuat akun satu per satu; berkas TA tidak tersebar di Drive |
| M01 Konfigurasi prodi | Profil konfigurasi per prodi (tahapan, sub-tahap, jadwal, dokumen wajib + batas Turnitin/GenAI, syarat kelayakan, komponen & bobot penilaian, skala nilai), dibekukan (*snapshot*) per kelompok | Tiga prodi dengan aturan berbeda cukup satu aplikasi, tanpa kode khusus per prodi; aturan baru tidak mengubah kelompok yang sudah berjalan |
| M02 Pendaftaran & kelayakan | Pendaftaran TA dengan draf, unggah bukti syarat, verifikasi Koordinator, ajukan ulang | Syarat pendaftaran tercatat dan bisa diverifikasi tanpa formulir kertas |
| M03 Topik, kelompok & pembimbing | Pemetaan kelompok oleh Koordinator, usulan judul, klaim judul oleh dosen, validasi & publikasi pembimbing, ekspor data SK, ruang kelompok bertahap, Anak bimbingan / Anak penguji, pengajuan perubahan | Penetapan pembimbing transparan dan tercatat |
| M04 Bimbingan, MoM & LA | Jadwal bimbingan, unggah MoM (form resmi BAA) disetujui Pembimbing Utama, hitung bimbingan valid, LA mingguan, feedback & validasi Koordinator, pemantauan kelompok tidak aktif, unduh template resmi | Koordinator bisa memantau progres mingguan (permintaan langsung klien); bukti bimbingan tidak hilang |
| M05 Dokumen & pemeriksaan | Unggah dokumen per tahap, review pembimbing, validasi Turnitin & GenAI oleh Koordinator, pratinjau PDF/DOCX, status **kesiapan maju** | Satu status "siap maju" yang jelas sebagai serah terima ke Modul 2 |

### Modul 2 (Kelompok 5): dari seminar/sidang sampai lulus

| Sub-modul | Fitur | Masalah yang diselesaikan |
|---|---|---|
| M06 Pengajuan | Pengajuan seminar/sidang + approval pembimbing & Koordinator | Pengajuan dan syaratnya dicek otomatis |
| M07 Penjadwalan | Jadwal, ruang, tautan Zoom, penguji | Bentrok jadwal/ruang bisa dicegah |
| M08 Penilaian | Ruang ujian, lembar nilai, berita acara, kehadiran | Nilai dan berita acara tercatat digital |
| M09 Revisi | Unggah revisi, tanggapan, persetujuan penguji | Revisi pasca-sidang bisa dilacak |
| M10 Nilai akhir | Rekap dan kunci nilai | Nilai akhir dihitung dari bobot yang dikonfigurasi |
| M11 Kelulusan | Artefak akhir, verifikasi BAAF, Surat Keterangan Lulus | Proses kelulusan tanpa kertas |
| M12 Pemantauan | Dashboard, statistik, peringatan dini, ekspor | Koordinator melihat kondisi semua kelompok |

---

## 6. Arsitektur dan struktur folder

**Arsitektur:** satu aplikasi Laravel berbentuk **Modular Monolith, features-first** (ADR 0001). Dua kelompok bekerja di satu repo; Modul 2 hanya boleh memakai Modul 1 lewat **kontrak publik** (interface + DTO) di `app/Contracts/Modul1`, tidak boleh memanggil model atau fitur Modul 1 secara langsung. Aturan ini dijaga otomatis oleh tes arsitektur (`tests/Arch`).

Halaman web dirender di server (Blade + Livewire), dan ada **REST API `/api/v1`** (token Sanctum) yang memanggil Service yang sama.

```
app/
├─ Contracts/
│  ├─ Modul1/<Domain>/      kontrak publik Modul 1 (15 interface, DTO, enum) + Fakes
│  └─ Modul2/Assessment/    kontrak dari Modul 2 ke Modul 1
├─ Modules/
│  ├─ Modul1/
│  │  ├─ Contracts/         kontrak internal antarfitur Modul 1
│  │  └─ Features/<Fitur>/  Auth, MasterData, Files, Notifications, UserManagement,
│  │                        Announcements, Timeline, Grading, Configuration, Registration,
│  │                        Grouping, Titles, Guidance, WeeklyReports, Documents,
│  │                        Readiness, Monitoring, Workspace, Dashboard (+ Prototypes)
│  └─ Modul2/Features/      Submissions, Scheduling, Assessment, Revisions,
│                           FinalGrades, Graduation, Progress, Signatures
├─ Shared/                  kode bersama tanpa pengetahuan modul (middleware, enkripsi,
│                           spreadsheet, navigasi, validasi berkas)
└─ Models/User.php          satu-satunya model bersama
resources/views, css, js    layout, komponen Blade, Tailwind, JS kecil (pratinjau, unggah)
routes/                     web.php, api.php (route fitur dimuat otomatis dari tiap fitur)
schema/                     migrasi database (Sequelize, Node.js)
database/seeders/           data awal: prodi, peran, akun demo
tests/                      Arch, Contracts, Smoke, Features (Pest)
docker/, Dockerfile         container aplikasi + PostgreSQL
```

**Isi satu fitur** (contoh `Features/Grouping/`) dan lapisannya:

| Lapisan | Folder | Tugas |
|---|---|---|
| Route | `routes/web.php`, `routes/api.php` | URL web (`m1.*`) dan API (`api/v1`, `auth:sanctum`) |
| Presentasi web | `Livewire/`, `Views/` | Komponen halaman + Blade |
| Presentasi API | `Http/Controllers`, `Http/Requests` (validasi), `Http/Resources` (format JSON) | Endpoint REST |
| Otorisasi | `Policies/` | Siapa boleh melakukan apa |
| Logika bisnis | `Services/` | Aturan bisnis, transaksi; dipanggil oleh Livewire **dan** Controller API |
| Data | `Models/` (Eloquent), `Data/` (DTO, enum) | Akses tabel milik fitur |
| Pendaftaran | `bindings.php` | Mengikat kontrak ke implementasi, policy, listener |

Alurnya: **Route → Livewire/Controller → Request (validasi) → Policy → Service → Model → PostgreSQL**.

**Lapis antarfitur Modul 1** (fitur lapis atas boleh memakai lapis bawah, tidak sebaliknya):
L0 Auth, MasterData, Files, Notifications → L1 UserManagement, Announcements, Timeline, Grading → L2 Configuration, Registration → L3 Grouping → L4 Titles, Guidance, WeeklyReports, Documents → L5 Readiness, Monitoring, Workspace, Dashboard.

Aturan penting: satu tabel hanya punya satu fitur pemilik (R10), antarfitur hanya lewat kontrak (R1), transaksi dipegang Service dan notifikasi dikirim setelah *commit* (R6). Detail di `docs/ARCHITECTURE.md` dan `docs/adr/`.

---

## 7. Framework dan versinya

**Backend**

| Paket | Versi terpasang |
|---|---|
| Laravel Framework | **13.44.1** |
| Laravel Fortify (login, sesi) | 1.44.0 |
| Laravel Sanctum (token API) | 4.5.0 |
| Spatie Laravel Permission (peran) | 8.5.1 |
| OpenSpout (impor/ekspor Excel) | 5.15.4 |
| Pest (pengujian) | 4.7.8 |

**Frontend** (dirender di server, bukan SPA)

| Paket | Versi terpasang |
|---|---|
| Livewire | **4.4.10** (sudah membawa Alpine.js) |
| Flux UI (komponen Livewire) | 2.13.1 |
| Blade | bawaan Laravel 13 |
| Tailwind CSS | **4.3.5** |
| Vite (build aset) | 7.3.8 |

**Migrasi skema:** Sequelize 6 + sequelize-cli (Node.js) di folder `schema/`.

---

## 8. Database

**PostgreSQL 17** (image Docker `postgres:17`, koneksi `DB_CONNECTION=pgsql`).

- Database aplikasi `ta_fite`, database tes `ta_fite_test`.
- Skema diubah hanya lewat migrasi Sequelize; `php artisan migrate` sengaja diblokir.
- Integritas dijaga di database: FK, CHECK, indeks unik parsial (mis. satu periode aktif per prodi), FK komposit agar data tidak lintas prodi (ADR 0008).
- Kolom catatan sensitif dienkripsi AES (cast `EncryptedText`, ADR 0006).
- Riwayat: awalnya MySQL, diganti ke PostgreSQL pada Sprint 4.

---

## 9. Bahasa pemrograman dan versinya

| Bahasa | Versi | Dipakai untuk |
|---|---|---|
| **PHP** | syarat `^8.3` (composer.json); Docker & tim memakai **8.4** | Backend Laravel, Livewire |
| **JavaScript** | Node.js **22** (Docker) | Vite, JS kecil di `resources/js`, migrasi Sequelize |
| **SQL** (PostgreSQL) | 17 | DDL di migrasi, CHECK, indeks |
| HTML (Blade) + CSS (Tailwind) | — | Tampilan |

---

## 10. Kontribusi dalam pengembangan kode

**Ya.** Kontribusi Kifran Hutasoit (peran tim: Frontend, Kelompok 4) tercatat di riwayat Git repo bersama:

| Ukuran | Nilai |
|---|---|
| Commit (tanpa merge) | **147** dari 361 commit seluruh tim (±41%), terbanyak di repo |
| Baris kode | +48.163 / −13.231 (termasuk tes dan dokumen) |
| Rentang | 3–16 Desember 2026 |

**Area yang dikerjakan** (dihitung dari berkas yang diubah):

- **Tampilan (Blade/Livewire)** hampir di semua fitur Modul 1: Beranda tiap peran, ruang kelompok (tab Ringkasan, Usulan Judul, Bimbingan & MoM, LA Mingguan, Dokumen) mengikuti prototipe Figma/HTML v6, header, menu, notifikasi, tema terang/gelap dan pilihan warna bilah atas.
- **Fitur Modul 1** (backend + tampilan): Grouping (kelompok Draf lalu dipublikasikan, penetapan penguji), Configuration (Konfigurasi Prodi 4 tab, sub-tahap, syarat per tahap, jendela Tambahan), Guidance & WeeklyReports (validasi berjenjang MoM/LA oleh Koordinator, LA mingguan bernomor), Documents (dokumen wajib + template, pratinjau DOCX, validasi dokumen), Titles, Readiness (kesiapan maju per tahap), UserManagement (impor akun, hapus permanen akun tanpa riwayat).
- **Keamanan:** tindak lanjut temuan analisis kriptografi K-01 s.d. K-09 (`fix(keamanan)`, 15 Des 2026).
- **Performa:** server lokal cepat dengan OPcache dan kompresi CSS/JS, mode demo untuk Lighthouse (`scripts/serve.php`, `docs/PERFORMA-LOKAL.md`).
- **Deploy:** Docker (aplikasi + PostgreSQL), migrasi otomatis saat container mulai, perbaikan HTTPS di belakang reverse proxy.
- **Tes:** 192 kali perubahan berkas di `tests/` (Pest). Repo kini punya 101 berkas tes, ±1.095 kasus uji.

Cara menunjukkan bukti saat ditanya:

```powershell
git shortlog -sn --no-merges            # jumlah commit per anggota
git log --author="Kifran" --oneline     # daftar commit
```

Atau buka tab **Insights → Contributors** di GitHub.
