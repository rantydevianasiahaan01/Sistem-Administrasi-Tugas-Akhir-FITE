# Analisis Implementasi Kriptografi — Modul 1 (Kelompok 4)

Sistem Administrasi Tugas Akhir FITE

- Tanggal: 15 Desember 2026
- Cakupan: **Modul 1 (M00–M05), milik Kelompok 4**, termasuk platform dan keamanan bersama yang menjadi tanggung jawab Modul 1 (`app/Modules/Modul1`, `app/Shared`, `app/Models/User.php`, `config/`, `bootstrap/app.php`, berkas Docker). Modul 2 (Kelompok 5) **tidak** dianalisis.
- Basis kode: cabang `main` (Laravel 13, PHP 8.3, Sanctum 4, Fortify 1, PostgreSQL 17)
- Sudut pandang: arsitektur perangkat lunak dan keamanan
- **Pembaruan 15 Desember 2026:** temuan K-01 sampai K-09 sudah ditindaklanjuti. Status tiap temuan ada di [§5](#5-daftar-temuan) dan langkah operasionalnya di [§6](#6-rekomendasi-arsitektural). Uraian di §1–§4 menggambarkan kondisi **sebelum** perbaikan; catatan yang sudah ditangani diberi tanda ✅.

---

## 1. Ringkasan

Sistem tidak membuat algoritma kriptografi sendiri. Semua primitif kriptografi memakai pustaka bawaan Laravel dan PHP, dan itu keputusan yang tepat. Penerapannya umumnya benar: bcrypt dengan rehash otomatis, perbandingan waktu-konstan, AES-256 dengan MAC, URL bertanda tangan yang berumur pendek, dan checksum SHA-256 untuk berkas.

Kelemahan utama bukan pada algoritma, tetapi pada **operasional dan cakupan**:

1. Token API Sanctum **tidak pernah kedaluwarsa**.
2. `APP_KEY` adalah **satu-satunya kunci** untuk enkripsi kolom, sesi, cookie, URL bertanda tangan, dan berkas kredensial, tetapi belum ada prosedur rotasi yang lengkap.
3. Berkas TA di disk **tidak dienkripsi**, dan checksum SHA-256 hanya mendeteksi kerusakan, bukan pemalsuan.
4. Topologi TLS produksi belum ada di repo, dan `TrustProxies` belum diatur.

| Penilaian | Hasil awal | Setelah perbaikan (15 Des 2026) |
|---|---|---|
| Pemilihan algoritma | Baik | Baik |
| Ketepatan penerapan | Baik, dengan beberapa catatan | Baik |
| Manajemen kunci | Perlu perbaikan | Baik: rotasi `APP_KEY` lengkap (`--rekey`), kunci HMAC berkas terpisah |
| Cakupan data yang dilindungi | Sebagian | Sebagian: berkas kini berintegritas HMAC; enkripsi disk tetap tugas server |
| Kesiapan produksi (TLS, token) | Perlu perbaikan | Kode siap (`trustProxies`, token kedaluwarsa); server produksi masih perlu Nginx/PHP-FPM |

---

## 2. Peta Kriptografi dalam Sistem

```mermaid
flowchart LR
    subgraph Klien
        B[Browser / SPA]
        K[Klien API non-SPA]
    end

    subgraph Transport
        TLS[HTTPS + HSTS<br/>ForceHttps]
    end

    subgraph Aplikasi Laravel
        AUTH[AccountAuthenticator<br/>bcrypt cost 12]
        TOK[Sanctum token<br/>SHA-256 di DB]
        SES[Sesi + cookie<br/>AES-256-CBC + HMAC]
        SIG[Signed URL<br/>HMAC-SHA256, 5 menit]
        ENC[EncryptedText cast<br/>AES-256-CBC + HMAC]
        CHK[Checksum berkas<br/>SHA-256]
        PWG[PasswordGenerator<br/>random_int CSPRNG]
    end

    KEY[(APP_KEY<br/>+ APP_PREVIOUS_KEYS)]
    DB[(PostgreSQL)]
    DISK[(storage/app/private)]

    B --> TLS --> SES
    K --> TLS --> TOK
    AUTH --> DB
    TOK --> DB
    ENC --> DB
    CHK --> DB
    CHK --> DISK
    SIG --> DISK

    KEY -. kunci .-> SES
    KEY -. kunci .-> SIG
    KEY -. kunci .-> ENC
    KEY -. kunci .-> CRED[credentials.enc<br/>impor pengguna]
    CRED --> DISK
```

Pengamatan arsitektural: **semua kerahasiaan simetris bergantung pada satu kunci, `APP_KEY`.** Bila kunci ini bocor, penyerang bisa membaca kolom terenkripsi dan berkas kredensial, memalsukan URL unduh, dan memalsukan cookie. Bila kunci ini hilang, semua data terenkripsi tidak dapat dibaca lagi.

---

## 3. Inventaris Komponen

| # | Kebutuhan | Primitif | Lokasi utama | Acuan |
|---|---|---|---|---|
| 1 | Penyimpanan kata sandi | bcrypt (cost 12; 10 untuk impor massal) | [User.php](../app/Models/User.php), [AccountAuthenticator.php](../app/Modules/Modul1/Features/Auth/Services/AccountAuthenticator.php), [UserImportService.php](../app/Modules/Modul1/Features/UserManagement/Services/UserImportService.php) | NFR-25, [ADR 0003](adr/0003-bcrypt-impor-pengguna.md) |
| 2 | Kata sandi awal acak | `random_int` (CSPRNG) + Fisher–Yates | [PasswordGenerator.php](../app/Modules/Modul1/Features/UserManagement/Services/PasswordGenerator.php) | FR-M00-03 |
| 3 | Enkripsi kolom catatan | AES-256-CBC + HMAC-SHA256 (`Crypt`) | [EncryptedText.php](../app/Shared/Casts/EncryptedText.php), [EncryptColumns.php](../app/Shared/Console/EncryptColumns.php) | FR-M00-11 AC1 |
| 4 | Kredensial impor sekali-baca | AES-256-CBC + HMAC (`Crypt`) | [UserImportService.php:131](../app/Modules/Modul1/Features/UserManagement/Services/UserImportService.php#L131) | FR-M00-03 AC5 |
| 5 | Token API | Token acak, disimpan sebagai SHA-256 (Sanctum) | [TokenController.php](../app/Modules/Modul1/Features/Auth/Http/Controllers/TokenController.php), [config/sanctum.php](../config/sanctum.php) | FR-M00-15 |
| 6 | Sesi dan cookie | AES-256-CBC + HMAC, serialisasi JSON | [config/session.php](../config/session.php), [.env.production.example](../.env.production.example) | S-10.5 |
| 7 | URL unduh/pratinjau | HMAC-SHA256 (`URL::temporarySignedRoute`), 5 menit | [DatabaseFileAccessService.php](../app/Modules/Modul1/Features/Files/Services/DatabaseFileAccessService.php), [Files/routes/web.php](../app/Modules/Modul1/Features/Files/routes/web.php) | BR-42 |
| 8 | Integritas berkas | SHA-256 + `hash_equals` | [DatabaseFileStorageService.php](../app/Modules/Modul1/Features/Files/Services/DatabaseFileStorageService.php), [FileDisk.php](../app/Modules/Modul1/Features/Files/Services/FileDisk.php) | AS-05 |
| 9 | Transport | Pengalihan HTTPS (308) + HSTS 1 tahun | [ForceHttps.php](../app/Shared/Http/Middleware/ForceHttps.php), [config/modul1.php](../config/modul1.php) | FR-M00-11 AC2, FR-M00-12 |

---

## 4. Analisis per Komponen

### 4.1 Hashing kata sandi (bcrypt)

**Cara kerja**

- Model `User` memakai cast `'password' => 'hashed'`, jadi kata sandi teks biasa otomatis di-hash saat disimpan ([UserAccountService.php:66](../app/Modules/Modul1/Features/UserManagement/Services/UserAccountService.php#L66)).
- Cost bawaan 12 (`BCRYPT_ROUNDS=12`). Impor massal memakai cost 10 agar 500 baris selesai di bawah 60 detik ([ADR 0003](adr/0003-bcrypt-impor-pengguna.md)).
- Saat login, `Hash::needsRehash()` menaikkan hash lama (cost 10) ke cost 12 secara otomatis ([AccountAuthenticator.php:42-44](../app/Modules/Modul1/Features/Auth/Services/AccountAuthenticator.php#L42-L44)).

**Hal yang baik**

- **Perlindungan dari enumerasi username lewat waktu.** Bila username tidak ada, sistem tetap menjalankan `Hash::check` terhadap hash palsu ber-cost 12, sehingga waktu respons tetap sama ([AccountAuthenticator.php:31-32](../app/Modules/Modul1/Features/Auth/Services/AccountAuthenticator.php#L31-L32)).
- Status akun nonaktif baru diungkap **setelah** kata sandi terbukti benar.
- Ganti kata sandi memeriksa kata sandi lama, menolak kata sandi yang sama, lalu mengakhiri sesi dan token lain ([PasswordChanger.php](../app/Modules/Modul1/Features/Auth/Services/PasswordChanger.php)).
- Akun hasil impor wajib mengganti kata sandi saat login pertama, jadi hash cost 10 hanya berumur pendek.

**Catatan**

- Akun impor yang belum pernah login punya hash cost 10, sedangkan hash palsu ber-cost 12. Selisih waktunya bisa membedakan "username ada (hasil impor)" dari "username tidak ada". Risikonya kecil karena hanya berlaku sampai login pertama (K-07). ✅ Ditangani, lihat §5.
- bcrypt hanya memproses 72 byte pertama dari kata sandi. Kebijakan saat ini (minimal 8, huruf dan angka) tidak membatasi panjang maksimum. Ini tidak berbahaya dalam praktik, tetapi perlu diketahui.

### 4.2 Pembangkit kata sandi awal

[PasswordGenerator.php](../app/Modules/Modul1/Features/UserManagement/Services/PasswordGenerator.php) memakai `random_int`, yaitu CSPRNG, dan pengacakan Fisher–Yates yang benar.

- Alfabet 55 karakter (tanpa 0/O, 1/l/I), panjang 10, dengan minimal satu huruf dan satu angka. Entropinya kira-kira **57 bit**, cukup untuk kata sandi sementara yang wajib diganti.
- `Str::random(8)` di [AssessmentComponents.php](../app/Modules/Modul1/Features/Grading/Livewire/AssessmentComponents.php) dan [GradeScale.php](../app/Modules/Modul1/Features/Grading/Livewire/GradeScale.php) hanya dipakai sebagai kunci baris UI, bukan untuk keamanan.

### 4.3 Enkripsi kolom catatan (FR-M00-11)

**Cara kerja**

Cast [EncryptedText](../app/Shared/Casts/EncryptedText.php) membungkus `Crypt::encryptString` dan `Crypt::decryptString`. Laravel memakai AES-256-CBC dengan IV acak untuk setiap nilai dan HMAC-SHA256 atas IV dan ciphertext (encrypt-then-MAC). Skema ini aman bila kunci terjaga.

Kolom yang dilindungi:

| Tabel | Kolom |
|---|---|
| `la_feedbacks` | `content` |
| `mom_feedbacks` | `content` |
| `weekly_activity_reports` | `return_note`, `cancel_reason` |
| `minutes_of_meetings` | `return_note`, `cancel_reason` |
| `document_reviews` | `comment` |
| `similarity_checks` | `note` |

Perintah `php artisan security:encrypt-columns [--dry-run]` mengenkripsi baris lama secara bertahap (per 500 baris) dan aman dijalankan berulang.

**Hal yang baik**

- Migrasi bertahap: baris lama teks biasa tetap terbaca, lalu terenkripsi saat disimpan ulang atau lewat perintah.
- Tes [EnkripsiKolomTest.php](../tests/Features/Modul1/Shared/EnkripsiKolomTest.php) memastikan setiap kolom di `COLUMNS` benar-benar memakai cast di modelnya, sehingga daftar dan model tidak bisa berbeda tanpa ketahuan.

**Catatan**

- **Dekripsi yang gagal tidak terdeteksi.** Bila `DecryptException` terjadi (kunci salah, MAC rusak, atau data diubah), cast mengembalikan ciphertext mentah ke layar **tanpa log** ([EncryptedText.php:46-50](../app/Shared/Casts/EncryptedText.php#L46-L50)). Ini menyembunyikan dua kejadian penting: rotasi kunci yang salah dan manipulasi data (K-03). ✅ Ditangani, lihat §5.
- **Rotasi kunci belum lengkap.** `config/app.php` sudah membaca `APP_PREVIOUS_KEYS`, jadi data lama tetap bisa dibaca setelah kunci diganti. Namun `security:encrypt-columns` melewati nilai yang sudah terenkripsi, sehingga tidak ada cara untuk mengenkripsi ulang data dengan kunci baru dan akhirnya membuang kunci lama. ✅ Ditangani (K-03), lihat §5.
- **Cakupan terbatas.** Hanya catatan bebas yang dienkripsi. Isi MoM, isi LA, nilai, dan berkas dokumen TA tetap teks biasa di basis data atau disk. Ini sesuai dengan bunyi FR-M00-11 AC1, tetapi perlu disampaikan agar tidak dianggap "semua data terenkripsi".
- Kolom terenkripsi tidak bisa dicari atau diurutkan dengan SQL. Saat ini tidak ada fitur yang membutuhkannya.

### 4.4 Kredensial impor sekali-baca

[UserImportService.php](../app/Modules/Modul1/Features/UserManagement/Services/UserImportService.php) menyimpan daftar kata sandi awal sebagai `user-imports/{id}/credentials.enc`, dienkripsi dengan `Crypt`. Berkas dibuka **tepat satu kali** di dalam transaksi dengan `lockForUpdate`, lalu dihapus. Permintaan kedua mendapat 410 Gone. Desainnya baik: berkas sumber Excel juga dihapus di blok `finally`.

**Catatan:** bila BAAF tidak pernah mengunduh atau menampilkan daftar itu, `credentials.enc` tetap tersimpan selamanya. Kolom `credentials_purged_at` ada, tetapi hanya diisi saat berkas dibaca. Belum ada pembersihan berbasis waktu (K-05). ✅ Ditangani, lihat §5.

### 4.5 Token API (Sanctum)

- Token dibuat oleh `createToken`. Sanctum menyimpan **SHA-256 dari token** di `personal_access_tokens`, bukan token aslinya, dan token hanya ditampilkan satu kali ([TokenController.php:30-37](../app/Modules/Modul1/Features/Auth/Http/Controllers/TokenController.php#L30-L37)).
- Ability `modul1:*` dan `modul2:*` membatasi cakupan token per modul.
- Token dicabut saat logout, saat ganti kata sandi, saat reset oleh BAAF, dan saat akun dinonaktifkan ([DatabaseSessionTerminator.php](../app/Modules/Modul1/Features/Auth/Services/DatabaseSessionTerminator.php)).

**Catatan**

- **`'expiration' => null`** ([config/sanctum.php:53](../config/sanctum.php#L53)). Token yang bocor (misalnya dari log klien atau skrip) berlaku selamanya sampai dicabut manual (K-01). ✅ Ditangani, lihat §5.
- `token_prefix` kosong. Dengan prefiks (misalnya `sita_`), token yang tidak sengaja di-commit ke GitHub bisa terdeteksi oleh secret scanning. ✅ Ditangani (K-01): bawaan `sita_`.

### 4.6 Sesi dan cookie

Konfigurasi produksi ([.env.production.example](../.env.production.example)) sudah sesuai praktik baik:

| Pengaturan | Nilai produksi | Dampak |
|---|---|---|
| `SESSION_DRIVER` | `database` | Sesi bisa diakhiri dari server |
| `SESSION_ENCRYPT` | `true` | Isi sesi di DB terenkripsi |
| `SESSION_SECURE_COOKIE` | `true` | Cookie hanya dikirim lewat HTTPS |
| `SESSION_HTTP_ONLY` | `true` | Cookie tidak terbaca JavaScript |
| `SESSION_SAME_SITE` | `lax` | Mengurangi CSRF lintas situs |
| `serialization` | `json` | Menutup serangan "gadget chain" PHP bila `APP_KEY` bocor |

Sesi diperbarui setelah login (`session()->regenerate()`), dan saat logout sesi dibatalkan serta token CSRF diganti ([SessionController.php](../app/Modules/Modul1/Features/Auth/Http/Controllers/SessionController.php)). Ini mencegah session fixation.

### 4.7 URL bertanda tangan (BR-42)

[DatabaseFileAccessService::sign](../app/Modules/Modul1/Features/Files/Services/DatabaseFileAccessService.php#L100-L108) membuat URL dengan HMAC-SHA256 berbasis `APP_KEY`, berlaku 5 menit. Route dilindungi middleware `auth` dan `signed`.

Desain ini sangat baik karena memakai **dua lapis**:

1. Tanda tangan membuktikan URL dibuat oleh server dan belum kedaluwarsa.
2. Hak akses **diperiksa ulang** untuk pengguna yang membuka URL ([FileDownloadController.php:36](../app/Modules/Modul1/Features/Files/Http/Controllers/FileDownloadController.php#L36)). Jadi URL yang bocor tidak bisa dipakai akun lain.

Respons juga mengirim `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`.

### 4.8 Integritas berkas (SHA-256)

Checksum dihitung saat unggah ([DatabaseFileStorageService.php:94](../app/Modules/Modul1/Features/Files/Services/DatabaseFileStorageService.php#L94)) dan diperiksa ulang secara streaming saat unduh dengan perbandingan waktu-konstan `hash_equals` ([FileDisk.php:47-58](../app/Modules/Modul1/Features/Files/Services/FileDisk.php#L47-L58)). Bila tidak cocok, sistem mengembalikan 409 dan mencatat log. Path fisik memakai UUID, jadi nama berkas tidak bisa ditebak.

**Catatan**

- **SHA-256 tanpa kunci hanya mendeteksi kerusakan, bukan pemalsuan.** Checksum disimpan di basis data yang sama. Penyerang yang bisa menulis ke disk dan basis data bisa mengganti berkas lalu menghitung ulang checksum. Untuk bukti keaslian dibutuhkan HMAC dengan kunci terpisah atau tanda tangan digital (K-02). ✅ Ditangani, lihat §5.
- **Berkas tidak dienkripsi di disk.** Dokumen TA, hasil Turnitin, dan pindaian surat tersimpan apa adanya di `storage/app/private`. ⏳ Masih tugas server (K-02).
### 4.9 Transport (HTTPS dan HSTS)

[ForceHttps](../app/Shared/Http/Middleware/ForceHttps.php) mengalihkan HTTP ke HTTPS dengan kode 308 (metode dan body tetap) dan mengirim `Strict-Transport-Security: max-age=31536000`. Middleware ini aktif di produksi lewat `MODUL1_FORCE_HTTPS=true`.

**Catatan**

- Repo tidak berisi terminator TLS. Kontainer menjalankan `php artisan serve` lewat HTTP biasa ([Dockerfile](../Dockerfile), [docker-compose.yml](../docker-compose.yml)). Jadi TLS pasti diakhiri di reverse proxy di luar repo.
- `bootstrap/app.php` **belum memanggil `trustProxies`**. Di belakang proxy yang mengakhiri TLS, `$request->secure()` bernilai `false`. Akibatnya `ForceHttps` bisa mengalihkan terus-menerus, dan URL bertanda tangan bisa dibuat dengan skema `http` (K-04). ✅ Ditangani, lihat §5.
- `php artisan serve` adalah server pengembangan dan tidak disarankan untuk produksi.
- Koneksi basis data memakai `DB_SSLMODE=prefer` ([config/database.php:99](../config/database.php#L99)). Ini aman selama PostgreSQL berada di jaringan Docker yang sama, tetapi rentan downgrade bila basis data dipindah ke host lain. PostgreSQL pada `docker-compose.yml` hanya dapat diakses dari dalam `sdi_network` (10.11.0.0/16) dan tidak mempublikasikan port ke host.

### 4.10 Tanda tangan pada LA mingguan

"TTD Pembimbing" pada LA mingguan (M04) adalah **berkas hasil pindaian** yang diunggah Pembimbing 1 saat menyetujui LA ([migrasi m04-la-ttd-pembimbing](../schema/migrations/20261212000050-m04-la-ttd-pembimbing.js)). Kolom `signed_file_id` menyimpan berkas itu, sedangkan berkas asli mahasiswa tetap di `file_id`.

Ini bukan tanda tangan kriptografis. Keaslian persetujuan dijamin oleh **kontrol akses** (hanya Pembimbing 1 yang bisa menyetujui) dan jejak data, bukan oleh kriptografi. Untuk kebutuhan akademik saat ini hal ini wajar. Bila nanti dibutuhkan bukti yang tidak bisa disangkal, opsi yang tersedia adalah tanda tangan PDF (PAdES) atau HMAC atas berkas dengan kunci terpisah.

---

## 5. Daftar Temuan

Skala: **Tinggi** = perlu ditangani sebelum produksi; **Sedang** = perlu dijadwalkan; **Rendah** = perbaikan kecil; **Info** = untuk diketahui.

| ID | Tingkat | Temuan | Rekomendasi | Status (15 Des 2026) |
|---|---|---|---|---|
| K-01 | **Tinggi** | Token Sanctum tidak pernah kedaluwarsa (`expiration => null`) | Atur `expiration` (mis. 7 hari), jadwalkan `sanctum:prune-expired`, isi `SANCTUM_TOKEN_PREFIX` | ✅ **Selesai.** `SANCTUM_EXPIRATION` bawaan 10080 menit (7 hari) di [config/sanctum.php](../config/sanctum.php); token dibuat dengan `expires_at` dan respons `POST /auth/tokens` memuat `expires_at` ([TokenController.php](../app/Modules/Modul1/Features/Auth/Http/Controllers/TokenController.php)); prefiks bawaan `sita_`; `sanctum:prune-expired --hours=24` dijadwalkan harian ([routes/console.php](../routes/console.php)) |
| K-02 | Sedang | Berkas TA tidak dienkripsi di disk; SHA-256 tanpa kunci tidak mencegah pemalsuan | Enkripsi volume (LUKS) di server; pertimbangkan HMAC-SHA256 dengan kunci terpisah untuk checksum | ✅ **Selesai di aplikasi.** Kolom baru `files.checksum_hmac` ([migrasi](../schema/migrations/20261215000010-m00-checksum-hmac-berkas.js)), HMAC-SHA256 dengan kunci `MODUL1_FILE_HMAC_KEY` yang terpisah dari `APP_KEY`, dihitung saat unggah dan diperiksa saat unduh ([FileDisk.php](../app/Modules/Modul1/Features/Files/Services/FileDisk.php)); perintah `files:sign-checksums` untuk berkas lama; `MODUL1_FILE_REQUIRE_HMAC=true` menolak berkas tanpa HMAC. ⏳ Enkripsi volume (LUKS) tetap tugas administrator server |
| K-03 | Sedang | `EncryptedText` diam-diam mengembalikan ciphertext saat dekripsi gagal; tidak ada perintah enkripsi ulang untuk rotasi kunci | Catat `Log::warning` saat `DecryptException`; tambah opsi `--rekey` pada `security:encrypt-columns`; tulis prosedur rotasi `APP_KEY` | ✅ **Selesai.** `Log::warning` tanpa isi nilai ([EncryptedText.php](../app/Shared/Casts/EncryptedText.php)); `security:encrypt-columns --rekey` mengenkripsi ulang semua nilai dan gagal (exit 1) bila ada nilai yang tak terbaca ([EncryptColumns.php](../app/Shared/Console/EncryptColumns.php)); prosedur di §6.1 |
| K-04 | Sedang | `trustProxies` belum diatur; produksi memakai `php artisan serve` | Tambah `$middleware->trustProxies(at: [...])`; pakai Nginx + PHP-FPM atau FrankenPHP; uji alur HTTPS dari ujung ke ujung | 🟡 **Sebagian.** `trustProxies` dibaca dari `TRUSTED_PROXIES` ([bootstrap/app.php](../bootstrap/app.php)); bawaan kosong sehingga header `X-Forwarded-*` tidak dipercaya tanpa sengaja. ⏳ Mengganti `php artisan serve` dengan Nginx + PHP-FPM dan uji HTTPS ujung ke ujung masih harus dilakukan di infrastruktur |
| K-05 | Rendah | `credentials.enc` yang tidak pernah diunduh tidak pernah dihapus | Tambah tugas terjadwal yang menghapus berkas berumur lebih dari 24–72 jam | ✅ **Selesai.** `users:purge-import-credentials` dijadwalkan per jam, batas `MODUL1_IMPORT_CREDENTIALS_TTL_HOURS` (bawaan 72); mengisi `credentials_purged_at`, unduhan sesudahnya 410 ([PurgeImportCredentials.php](../app/Modules/Modul1/Features/UserManagement/Console/PurgeImportCredentials.php)) |
| K-06 | Rendah | Batas login hanya per (username + IP); serangan dari banyak IP ke satu akun tidak terbatasi | Tambah limit per username (mis. 20/jam) di `FortifyServiceProvider` | ✅ **Selesai.** Limiter `login` kini dua lapis: 5/menit per username + IP dan 20/jam per akun (`MODUL1_LOGIN_ATTEMPTS_PER_ACCOUNT_HOUR`); untuk ganti kata sandi kuncinya id pengguna ([FortifyServiceProvider.php](../app/Providers/FortifyServiceProvider.php)) |
| K-07 | Rendah | Selisih waktu hash cost 10 vs hash palsu cost 12 membuka enumerasi akun impor | Terima risiko (hanya sampai login pertama), atau samakan cost hash palsu dengan cost impor | ✅ **Risiko diterima.** Menyamakan cost hash palsu ke 10 justru membuka selisih waktu bagi semua akun biasa (cost 12). Celah hanya ada sampai login pertama akun impor, dan batas per akun K-06 ikut membatasi percobaan |
| K-08 | Info | `DB_SSLMODE=prefer` dan port 5432 dibuka ke host | Pakai `verify-full` bila DB terpisah; hapus pemetaan port di produksi | ✅ **Selesai.** PostgreSQL di [docker-compose.yml](../docker-compose.yml) hanya `expose` port 5432 di dalam `sdi_network` (10.11.0.0/16) tanpa pemetaan ke host; `DB_SSLROOTCERT` didukung untuk `verify-full` ([config/database.php](../config/database.php)); panduan ada di [.env.production.example](../.env.production.example) |
| K-09 | Info | Belum ada tes untuk dekripsi gagal, rotasi kunci, dan kedaluwarsa token | Tambah tes di `tests/Features/Modul1/Shared` | ✅ **Selesai.** [KriptografiTest.php](../tests/Features/Modul1/Shared/KriptografiTest.php) (9 tes): token kedaluwarsa dan berprefiks, jadwal pembersihan token, log dekripsi gagal, `--rekey`, pembersihan `credentials.enc`, batas login per akun, dan HMAC berkas |

---

## 6. Rekomendasi Arsitektural

### 6.1 Perlakukan `APP_KEY` sebagai aset paling kritis

`APP_KEY` adalah akar kepercayaan untuk lima mekanisme sekaligus. Diusulkan:

1. **Pembuatan:** hanya dengan `php artisan key:generate` di server produksi, tidak pernah disalin dari lingkungan pengembangan.
2. **Penyimpanan:** di luar repo dan di luar image Docker (secret manager atau berkas `.env` dengan izin `600`).
3. **Cadangan:** simpan terpisah dari cadangan basis data. Cadangan DB tanpa kunci tidak bisa membaca catatan terenkripsi, dan kunci tanpa cadangan DB tidak berguna.
4. **Rotasi** (perintahnya tersedia sejak perbaikan K-03):
   1. Cadangkan basis data dan `.env` yang sekarang.
   2. Pindahkan nilai `APP_KEY` lama ke `APP_PREVIOUS_KEYS` (beberapa kunci dipisahkan koma).
   3. Buat kunci baru dengan `php artisan key:generate --show`, lalu isi ke `APP_KEY`.
   4. Jalankan `php artisan config:clear`, lalu `php artisan security:encrypt-columns --rekey --dry-run` untuk melihat jumlahnya.
   5. Jalankan `php artisan security:encrypt-columns --rekey`. Bila keluar dengan galat, ada nilai yang tidak terbaca oleh kunci mana pun: periksa daftar id yang dicetak dan **jangan** hapus kunci lama.
   6. Bila berhasil, kosongkan `APP_PREVIOUS_KEYS`. Semua sesi dan URL bertanda tangan lama otomatis tidak berlaku, jadi pengguna perlu login ulang.
   7. Pantau log untuk `Dekripsi kolom terenkripsi gagal`. Peringatan ini menandakan kunci yang salah atau data yang diubah.

### 6.2 Pisahkan kunci menurut tujuan (jangka menengah)

Untuk integritas berkas (K-02) atau tanda tangan berkas LA (§4.10), gunakan kunci **terpisah** dari `APP_KEY`, misalnya `FILE_HMAC_KEY` atau pasangan kunci untuk tanda tangan. Kebocoran satu kunci tidak akan merusak mekanisme lain.

✅ Sudah diterapkan untuk integritas berkas sebagai `MODUL1_FILE_HMAC_KEY`. Langkah mengaktifkannya di server yang sudah berisi berkas:

1. Buat kunci: `php -r "echo bin2hex(random_bytes(32));"`, isi ke `MODUL1_FILE_HMAC_KEY`, lalu simpan cadangannya terpisah dari `APP_KEY` dan cadangan basis data.
2. Jalankan `php artisan files:sign-checksums`. Berkas yang SHA-256-nya sudah tidak cocok dilaporkan dan tidak ditandatangani.
3. Setelah semua berkas punya HMAC, set `MODUL1_FILE_REQUIRE_HMAC=true`.
4. Bila kunci HMAC diganti: isi kunci baru, lalu jalankan `php artisan files:sign-checksums --all`.

### 6.3 Urutan pengerjaan

| Prioritas | Pekerjaan | Status (15 Des 2026) |
|---|---|---|
| 1 | K-01 kedaluwarsa token + prefiks | ✅ Selesai |
| 2 | K-04 `trustProxies` + server produksi | 🟡 `trustProxies` selesai; ⏳ Nginx + PHP-FPM dan uji HTTPS ujung ke ujung |
| 3 | K-03 log dekripsi gagal + `--rekey` + prosedur rotasi | ✅ Selesai |
| 4 | K-05, K-06 | ✅ Selesai |
| 5 | K-02 enkripsi volume / HMAC berkas | ✅ HMAC berkas selesai; ⏳ enkripsi volume (LUKS) di server |
| 6 | K-07, K-08, K-09 | ✅ K-07 risiko diterima, K-08 dan K-09 selesai |

Variabel lingkungan baru (semua punya nilai bawaan yang aman; contoh lengkap di [.env.production.example](../.env.production.example)):

| Variabel | Bawaan | Temuan |
|---|---|---|
| `SANCTUM_EXPIRATION` | `10080` (menit) | K-01 |
| `SANCTUM_TOKEN_PREFIX` | `sita_` | K-01 |
| `APP_PREVIOUS_KEYS` | kosong | K-03 |
| `TRUSTED_PROXIES` | kosong | K-04 |
| `MODUL1_FILE_HMAC_KEY` | kosong (HMAC tidak dihitung) | K-02 |
| `MODUL1_FILE_REQUIRE_HMAC` | `false` | K-02 |
| `MODUL1_IMPORT_CREDENTIALS_TTL_HOURS` | `72` | K-05 |
| `MODUL1_LOGIN_ATTEMPTS_PER_ACCOUNT_HOUR` | `20` | K-06 |
| `DB_SSLROOTCERT` | kosong | K-08 |

---

## 7. Kesimpulan

Fondasi kriptografi proyek ini **benar dan konservatif**. Tim memakai primitif yang sudah teruji (bcrypt, AES-256 + HMAC, HMAC-SHA256, SHA-256, CSPRNG) melalui API Laravel, bukan membuat sendiri. Beberapa detail menunjukkan pemahaman yang matang: hash palsu untuk mencegah enumerasi, `hash_equals`, sesi berserialisasi JSON, URL bertanda tangan dengan pemeriksaan hak ulang, dan kredensial sekali-baca.

Pekerjaan yang tersisa ada di **siklus hidup kunci dan token, cakupan perlindungan data di disk, dan kesiapan topologi produksi**. Satu temuan perlu ditangani sebelum produksi (K-01), dan tiga temuan tingkat sedang sebaiknya dijadwalkan pada sprint berikutnya.

**Pembaruan 15 Desember 2026.** Semua temuan sudah ditindaklanjuti di kode. Temuan tingkat tinggi (K-01) dan dua temuan tingkat sedang (K-02 bagian aplikasi, K-03) selesai, begitu juga semua temuan rendah dan info; K-07 diterima sebagai risiko dengan alasan tertulis. Yang tersisa adalah pekerjaan **infrastruktur**, bukan kode: menjalankan aplikasi di belakang Nginx + PHP-FPM dan menguji HTTPS dari ujung ke ujung (K-04), serta mengenkripsi volume penyimpanan berkas (K-02).
