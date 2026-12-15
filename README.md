# Sistem Administrasi Tugas Akhir FITE (TA Paperless)

Aplikasi web untuk administrasi Tugas Akhir di Fakultas Informatika dan Teknik Elektro (FITE): pendaftaran, kelompok dan pembimbing, bimbingan, dokumen, penilaian, hingga kelulusan, tanpa kertas.

Satu aplikasi Laravel 13 (*modular monolith, features-first*) dikerjakan dua kelompok:

| Modul | Pemilik | Isi | Kode |
|---|---|---|---|
| Modul 1 | Kelompok 4 | Akun, master data, konfigurasi prodi, pendaftaran, kelompok dan pembimbing, bimbingan, laporan mingguan, dokumen, kesiapan, pemantauan | `app/Modules/Modul1/` |
| Modul 2 | Kelompok 5 | Pengajuan asesmen, penjadwalan, penilaian, revisi, nilai akhir, kelulusan | `app/Modules/Modul2/` |

Modul 2 memakai Modul 1 **hanya** lewat kontrak publik di `app/Contracts/Modul1/`.

## Prasyarat

| Alat | Versi |
|---|---|
| PHP | 8.3 atau lebih baru (tim memakai 8.4), ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `zip`, `fileinfo` |
| Composer | 2.x |
| Node.js | 22 atau lebih baru (untuk Vite dan `schema/`) |
| Docker Desktop | Untuk PostgreSQL 17 (`docker-compose.yml`) |
| Git | — |

## Menjalankan pertama kali

Cara tercepat, cukup Docker (tanpa memasang PHP/Composer/Node di mesin):

```powershell
Copy-Item .env.example .env                # APP_ENV=local, akun demo aktif
docker compose up -d --build               # PostgreSQL 17 + aplikasi di http://localhost:8001
```

Kontainer aplikasi menjalankan migrasi skema Sequelize dan seeder dasar secara otomatis
sebelum server siap (`docker/app-entrypoint.sh`), sehingga database baru tidak lagi
mengembalikan HTTP 500 `relation "sessions" does not exist`. Ubah `DB_MIGRATE=false` atau
`DB_SEED=false` pada `docker-compose.yml` bila tidak ingin keduanya berjalan setiap kontainer mulai.
Untuk mengulang dari database kosong: `docker compose down -v && docker compose up -d --build`.

Buka `http://localhost:8001`. Akun demo dibuat `DemoUserSeeder` hanya bila `APP_ENV=local`
(lihat `config/modul1.php`, kunci `demo_accounts`); kata sandinya `password`. Di luar
`local/testing`, isi `SEED_BAAF_PASSWORD` agar akun BAAF awal tetap dibuat.

### Menjalankan di mesin tanpa Docker untuk aplikasi

Jalankan dari akar repo (PowerShell):

```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d ta-fite-pg   # PostgreSQL 17: ta_fite + ta_fite_test (port 5432 hanya localhost)
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
Copy-Item schema\.env.example schema\.env
cd schema; npm install; npm run db:migrate; npm run db:migrate:test; cd ..
php artisan db:seed                        # prodi, peran, akun demo, data contoh kontrak
.\scripts\dev.ps1                          # Docker + PostgreSQL + server cepat (OPcache)
```

`scripts\dev.ps1` memakai PostgreSQL yang sudah berjalan (termasuk yang dipasang langsung di Windows tanpa Docker); bila belum berjalan, skrip menyalakan Docker Desktop dan kontainer PostgreSQL, lalu menjalankan server lokal cepat (`composer run serve` → `scripts/serve.php`: OPcache aktif tanpa mengubah `php.ini`, aset hasil build yang otomatis dibangun ulang bila berubah). Sedang mengubah CSS/JS dan butuh muat ulang otomatis? Pakai `.\scripts\dev.ps1 -Vite` (mode lama, lebih lambat). Pakai `.\scripts\dev.ps1 -Test` untuk menjalankan tes (Pint + Pest) setelah database siap. Tips kecepatan di laptop: `docs/PERFORMA-LOKAL.md`.

**Jalan pintas uji alur Modul 1** (lokal): `php artisan db:seed --class=UjiAlurModul1Seeder` membuat mahasiswa `11S26100` / `password` yang sudah Layak, berkelompok, punya judul dari topik dosen, pembimbing dipublikasikan, dan 1 MoM disetujui, sehingga uji coba bisa dilanjutkan dari LA mingguan.

## Pekerjaan sehari-hari

| Tugas | Perintah |
|---|---|
| Membuat fitur baru | `.\scripts\new-feature.ps1 -Module Modul1 -Name NamaFitur` |
| Membuat migrasi | `cd schema; npm run migration:new -- nama-migrasi`, lalu `npm run db:migrate` dan `npm run db:migrate:test` |
| Menjalankan semua tes | `vendor\bin\pest` (tes `slow` dilewati dengan `--exclude-group=slow`) |
| Tes per bagian | `vendor\bin\pest --testsuite=Arch` (juga `Contracts`, `Smoke`, `Features`) |
| Gaya kode | `vendor\bin\pint --test` (perbaiki dengan `vendor\bin\pint`) |
| Memperbarui kunci kontrak | `$env:UPDATE_CONTRACT_LOCK='1'; vendor\bin\pest tests\Contracts; Remove-Item Env:UPDATE_CONTRACT_LOCK` |
| Pengaturan GitHub (admin, sekali) | `.\scripts\github-setup.ps1` (lihat), lalu `-Apply` untuk label + default branch, `-TagContracts` untuk tag `contracts-v1.0.0` |

## Aturan penting

- **`php artisan migrate` diblokir.** Skema hanya diubah lewat migrasi Sequelize di `schema/`. Folder `database/migrations` harus tetap kosong.
- **Satu fitur tidak memakai fitur lain secara langsung.** Antarfitur Modul 1 lewat kontrak internal (`app/Modules/Modul1/Contracts`); Modul 2 hanya lewat `App\Contracts\Modul1`. Dijaga tes Arch (`tests/Arch`).
- **Kontrak publik dikunci.** Perubahan tanda tangan di `app/Contracts` membuat `tests/Contracts` gagal sampai `surface.lock.json` diperbarui di PR yang sama dan dicatat di `CHANGELOG-kontrak.md`.
- **Satu tabel satu pemilik.** Fitur hanya menulis tabel miliknya.
- Kerjakan di branch `feat/m1-<fitur>-<ringkas>`, `fix/m1-...`, atau `chore/...`, lalu buka PR (template di `.github/pull_request_template.md`).

## Dokumen

| Dokumen | Isi |
|---|---|
| [docs/BACKEND.md](docs/BACKEND.md) | Panduan backend: alur permintaan, aturan menulis Service, daftar fitur, `.env`, tes |
| [docs/API.md](docs/API.md) | REST API `/api/v1`: autentikasi, format respons dan kesalahan, daftar endpoint |
| [docs/FRONTEND.md](docs/FRONTEND.md) | Panduan frontend; turunannya DESIGN-SYSTEM.md, COMPONENTS.md, PAGES.md |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Struktur fitur, lapisan, aturan R1–R13, Livewire |
| [docs/SCHEMA.md](docs/SCHEMA.md) | Database, konvensi, migrasi, indeks unik parsial |
| [docs/ERD.md](docs/ERD.md), [docs/ERD-modul2.md](docs/ERD-modul2.md) | Diagram tabel Modul 1 dan Modul 2 (`ERD-modul2.dbml` untuk dbdiagram.io) |
| [docs/BACKUP.md](docs/BACKUP.md) | Cadangan dan pemulihan database serta berkas |
| [docs/PERFORMA-LOKAL.md](docs/PERFORMA-LOKAL.md) | Mempercepat aplikasi di laptop Windows |
| [docs/PRD_Modul_2_M06-M12_v2.md](docs/PRD_Modul_2_M06-M12_v2.md) | Kebutuhan produk Modul 2 (Kelompok 5) |
| [docs/adr/](docs/adr/) | Keputusan arsitektur |
| [CHANGELOG-kontrak.md](CHANGELOG-kontrak.md) | Riwayat versi kontrak publik Modul 1 |
| [docs/architect.md](docs/architect.md) | Rancangan arsitektur lengkap |
| [docs/Rancangan_Route_API_Modul1_Modul2_v3.md](docs/Rancangan_Route_API_Modul1_Modul2_v3.md) | Rancangan route API dan halaman web |
| [docs/ref/](docs/ref/) | Spesifikasi Kontrak Publik v1.0, Perubahan ERD v1.8, SRS Modul 1 |
| [docs/build-plan.md](docs/build-plan.md), [docs/build-tracker.md](docs/build-tracker.md) | Rencana dan catatan pembangunan Modul 1 |
| [docs/build-plan-kel5.md](docs/build-plan-kel5.md), [docs/build-tracker-kel5.md](docs/build-tracker-kel5.md) | Rencana dan catatan Modul 2 |
