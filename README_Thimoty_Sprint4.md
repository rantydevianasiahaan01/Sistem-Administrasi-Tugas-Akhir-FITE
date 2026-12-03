# Paket Backend Sprint 4 — Thimoty Geraldino Sianipar (Modul 1, Kelompok 4)

Paket ini mengikuti struktur repo (Panduan Inisialisasi Repo v4, architect.md). Salin foldernya ke root repo di branch kerja masing-masing tugas, lalu buka PR seperti biasa.

Acuan yang dipakai: ERD v1.8.1 PostgreSQL, Spesifikasi Kontrak Publik v1.0, Rancangan Route API v3, dan SRS Rev 30 Nov.

## Isi per tugas

| Tugas | Folder / berkas utama | Uji |
|---|---|---|
| **T4-12** Skema 54 tabel (Sequelize) | `schema/` (8 migrasi, `lib/helpers.js`, `config/config.js`, `.sequelizerc`, `package.json`) | `schema/tests/constraints.sql` — 24 uji constraint, semua PASS di PostgreSQL 16 |
| **T4-31** Kelola Akun BAAF + Reset kata sandi | `app/Modules/Modul1/Features/UserManagement/` (UserAccountService, Policy, Controller, Request) | `tests/Features/Modul1/UserManagement/KelolaAkunTest.php` |
| **T4-32** Impor pengguna Excel | UserManagement: `UserImportService`, `Jobs/ProcessUserImport`, `UserImportController`; `app/Shared/Spreadsheet/` | `tests/Features/Modul1/UserManagement/ImporPenggunaTest.php` (termasuk 500 baris, grup `slow`) |
| **T4-34** Profil konfigurasi, tahapan, rantai approval, ConfigurationReader | `app/Modules/Modul1/Features/Configuration/` | `tests/Features/Modul1/Configuration/KonfigurasiProdiTest.php` |
| **T4-35** Timeline periode + TimelineWindowService | `app/Modules/Modul1/Features/Timeline/` | `tests/Features/Modul1/Timeline/TimelinePeriodeTest.php` |
| **T4-37** Verifikasi kelayakan Koordinator | `app/Modules/Modul1/Features/Registration/` | `tests/Features/Modul1/Registration/VerifikasiKelayakanTest.php` |

Berkas bersama:
- `app/Contracts/Modul1/**` — salinan Kontrak v1.0. Bila sudah ada di repo, pakai yang di repo.
- `app/Modules/Modul1/Contracts/**` — kontrak internal baru:
  - `GroupConfigSource` (Grouping → Configuration/Timeline)
  - `StageDirectory` (Configuration → Timeline)
  - `ConfigurationSnapshotBuilder` (Configuration → Grouping)
  - `EligibilityStatusReader` (Registration → Grouping)
  - `SessionTerminator` (Auth → UserManagement)
  - `GradingConfigReader` (Grading → Configuration)
- `app/Models/User.php`, `app/Models/AccountType.php`.
- `app/Modules/Modul1/Modul1ServiceProvider.php` — menambah kunci `policies` dan `listeners` di `bindings.php`.

## Berkas tim yang ikut diubah (sudah digabung dengan versi `main` d6a1772)

- `app/Models/User.php` — tambah cast `account_type` (enum `AccountType`), mutator username huruf kecil, `isBaaf()`, `isCoordinator()`, `isCoordinatorOf()`.
- `app/Modules/Modul1/Modul1ServiceProvider.php` — tambah kunci `policies` dan `listeners` di `bindings.php`; perilaku lain tidak berubah.
- `bindings.php` fitur Auth, MasterData, Grouping (sebelumnya kosong) — mengikat `SessionTerminator`, `PeriodReader`, `GroupConfigSource` ke implementasi di folder `Services/` fitur itu. Pemilik fitur silakan meninjau di PR.
- `bindings.php` fitur Configuration, Timeline, Registration, UserManagement — diisi.
- `bootstrap/app.php` — SQLSTATE 23503 → 409.
- `config/modul1.php` — kunci `import_bcrypt_rounds`.
- `database/factories/UserFactory.php` — di `main` masih ada penanda konflik merge (`<<<<<<<`), sehingga PHP gagal parse. Konflik diselesaikan dengan versi yang memakai `account_type` dan state `lecturer()`, `coordinator()`, `baaf()`.
- `NotificationService` belum punya implementasi/Fake di `main`; verifikasi kelayakan tetap berjalan dan notifikasi dilewati sampai fitur Notifications mengikatnya.

## Keputusan yang perlu diketahui tim

- **Seeder yang mengisi `id` eksplisit** harus memanggil `SELECT setval(pg_get_serial_sequence('<tabel>','id'), (SELECT max(id) FROM <tabel>))` sesudahnya. Kolom identity tidak ikut maju, jadi insert berikutnya akan gagal di `*_pkey`.
- **Bcrypt impor = 10 rounds.** Akun manual tetap ≥ 12. Dengan 12 rounds, 500 baris melewati 60 detik (AC1); NFR-25 membolehkan ≥ 10.
- **`account_type` tidak dapat diubah** (ERD [D1]). `PUT /admin/users/{user}/role` hanya menyinkronkan role spatie; mengganti jenis akun mengembalikan 422. Untuk berganti jenis, buat akun baru.
- **Pemegang akun Koordinator** memakai kolom ERD (`lecturer_id`, `started_at`), bukan `holder_name` seperti di Route API v3. Route API perlu disesuaikan.
- **File kredensial impor** disimpan terenkripsi di `storage/app/private/user-imports/{id}/credentials.enc` dan hanya dapat diunduh sekali (unduhan kedua → 410). Kolom `credentials_file_id` belum dipakai.
- **Excel tanpa paket composer.** `App\Shared\Spreadsheet\SpreadsheetReader/Writer` membaca dan menulis .xlsx/.csv. Bila tim memilih PhpSpreadsheet, cukup ganti kedua kelas ini.
- **Timeline bukan bagian snapshot.** Perubahannya tidak menaikkan versi konfigurasi dan langsung berlaku untuk semua kelompok periode itu. Kegiatan TA tanpa tanggal otomatis memakai jendela Normal = minggunya (Senin–Minggu WIB).
- **`GET C/profile`** menerima `period_id` opsional; bawaannya periode aktif.
- **Tambahan constraint di luar ERD**, perlu dicatat di ERD berikutnya:
  - `users_username_lowercase_check`
  - alasan wajib di `ta_registrations` untuk needs_fix/ineligible
  - catatan wajib di `similarity_checks`
  - komentar wajib di `document_reviews`
  - CHECK ≥ 0/≥ 1 pada version, order, dan week

## Status verifikasi (jujur)

- **Migrasi T4-12** dijalankan dan diuji pada PostgreSQL 16 lokal: 54 tabel, 24 uji constraint PASS. Repo memakai PostgreSQL 17; tidak ada fitur khusus 17 yang dipakai.
- **`schema/` belum ada di `main`.** Paket ini yang menambahkannya (T4-12). Basis data uji: `ta_paperless_test` (dibuat `docker/postgres/init`).
- **Kode Laravel** baru dicek sintaksnya (`php -l`, semua OK). Paket ini dibuat tanpa vendor Laravel, sehingga **uji Pest belum dijalankan**. Jalankan di repo:

  ```bash
  cd schema && copy .env.example .env && npm install && npx sequelize-cli db:migrate --env test && cd ..
  php artisan test --filter=Modul1 --exclude-group=slow
  php artisan test --group=slow   # impor 500 baris
  ```

  Perbaiki yang gagal sebelum menandai tugas "Done".
- `SpreadsheetReader`/`Writer`, `WeekCalendar`, dan parser tanggal impor timeline sudah diuji mandiri dengan PHP CLI.
