# Alur Demo — Implementasi Kriptografi Modul 1 (Kelompok 4)

Pendamping presentasi untuk [ANALISIS-KRIPTOGRAFI.md](ANALISIS-KRIPTOGRAFI.md). Setiap langkah demo memperlihatkan satu mekanisme kriptografi **di aplikasi** lalu **di basis data**, supaya audiens melihat perbedaan antara yang tampil di layar dan yang benar-benar tersimpan.

- Perkiraan durasi: 15–20 menit
- Cakupan: Modul 1 (M00–M05)

---

## 1. Persiapan (sebelum presentasi)

### 1.1 Menjalankan aplikasi

```bash
cp .env.example .env          # bila belum ada
php artisan key:generate      # APP_KEY: kunci enkripsi utama
docker compose up -d          # PostgreSQL + aplikasi (migrasi dan seeder jalan otomatis)
```

Aplikasi terbuka di `http://localhost:8001`.

### 1.2 Akun demo

Semua akun lokal memakai kata sandi `password` (dibuat [DemoUserSeeder](../../database/seeders/DemoUserSeeder.php)).

| Peran | Username |
|---|---|
| BAAF | `baaf.demo` |
| Koordinator TA | `koordinator.demo` |
| Dosen | `dosen.demo` |
| Mahasiswa | `11322001` |

### 1.3 Siapkan dua jendela

1. **Browser** untuk aplikasi.
2. **Terminal** dengan `php artisan tinker` untuk melihat isi basis data.

### 1.4 Data yang perlu disiapkan

- Satu kelompok TA dengan LA mingguan dan dokumen yang sudah diunggah (agar ada catatan dan berkas untuk ditunjukkan).
- Berkas Excel impor pengguna berisi 3–5 baris (unduh templatenya dari **Kelola Akun → Template Impor**).

---

## 2. Peta Demo

| # | Babak | Mekanisme | Durasi |
|---|---|---|---|
| 1 | Login dan hashing kata sandi | bcrypt, rehash otomatis | 3 menit |
| 2 | Impor pengguna dan kredensial sekali-baca | CSPRNG, AES-256 | 3 menit |
| 3 | Enkripsi kolom catatan | AES-256-CBC + HMAC | 4 menit |
| 4 | Unduh berkas lewat signed URL | HMAC-SHA256, SHA-256 | 4 menit |
| 5 | Ganti kata sandi dan pencabutan sesi | bcrypt, sesi terenkripsi | 2 menit |
| 6 | Penutup: temuan dan rencana perbaikan | — | 2 menit |

---

## 3. Babak 1 — Login dan Hashing Kata Sandi

**Pesan utama:** server tidak pernah menyimpan kata sandi asli.

1. Buka `http://localhost:8001/login`, masuk sebagai `baaf.demo` / `password`.
2. Di tinker, tampilkan hash kata sandinya:

   ```php
   App\Models\User::where('username', 'baaf.demo')->value('password');
   // "$2y$12$..."
   ```

3. Jelaskan format hash:
   - `$2y$` = bcrypt
   - `12` = cost (2¹² putaran)
   - 22 karakter berikutnya = salt acak, sisanya = hash
4. Tunjukkan bahwa kata sandi yang sama menghasilkan hash berbeda karena salt:

   ```php
   Hash::make('password');
   Hash::make('password');   // hasil berbeda
   Hash::check('password', App\Models\User::where('username','baaf.demo')->value('password')); // true
   ```

5. **Login gagal:** keluar, lalu coba login dengan username yang tidak ada dan dengan kata sandi yang salah. Pesannya sama, yaitu "Username atau kata sandi salah."

   > Sorot di kode: [AccountAuthenticator.php:31-32](../../app/Modules/Modul1/Features/Auth/Services/AccountAuthenticator.php#L31-L32). Hash palsu tetap dihitung, jadi waktu respons tidak membocorkan username mana yang terdaftar.

6. **Rate limit:** salah login 6 kali dalam 1 menit. Percobaan keenam ditolak (5 percobaan per menit per username + IP).

---

## 4. Babak 2 — Impor Pengguna dan Kredensial Sekali-Baca

**Pesan utama:** kata sandi awal dibuat dengan pembangkit acak yang aman, disimpan terenkripsi, dan hanya bisa dilihat satu kali.

1. Sebagai `baaf.demo`, buka **Kelola Akun** (`/kelola-akun`) dan unggah berkas Excel impor.
2. Tinjau draf, lalu konfirmasi.
3. Tampilkan daftar kata sandi awal. Tunjukkan bentuknya: 10 karakter, tanpa karakter yang mirip seperti `0/O` dan `1/l/I`.

   > Sorot di kode: [PasswordGenerator.php](../../app/Modules/Modul1/Features/UserManagement/Services/PasswordGenerator.php) memakai `random_int` (CSPRNG) dan pengacakan Fisher–Yates.

4. **Sebelum** menampilkan, perlihatkan berkas terenkripsinya di tinker:

   ```php
   $id = App\Modules\Modul1\Features\UserManagement\Models\UserImport::latest('id')->value('id');
   Storage::disk('local')->get("user-imports/$id/credentials.enc");
   // "eyJpdiI6..." → tidak terbaca
   ```

5. Tampilkan atau unduh daftar itu dari aplikasi, lalu coba buka sekali lagi. Hasilnya ditolak (**410 Gone**), dan berkas `credentials.enc` sudah terhapus.
6. Di tinker, tunjukkan hash akun hasil impor yang memakai cost 10:

   ```php
   App\Models\User::latest('id')->value('password');   // "$2y$10$..."
   ```

   Login sekali dengan akun itu, ganti kata sandinya, lalu tampilkan lagi. Hash-nya kini `$2y$12$...`.

   > Ini keputusan [ADR 0003](../adr/0003-bcrypt-impor-pengguna.md): cost 10 agar 500 baris selesai di bawah 60 detik, dan aman karena pengguna wajib mengganti kata sandi saat login pertama.

---

## 5. Babak 3 — Enkripsi Kolom Catatan

**Pesan utama:** catatan bebas terbaca normal di aplikasi, tetapi tersimpan sebagai ciphertext di basis data.

1. Masuk sebagai `dosen.demo`. Buka LA mingguan kelompok (`/kelompok/{group}/la/{weeklyReport}`) dan tulis umpan balik, misalnya *"Perbaiki diagram alur di Bab 3"*.
2. Tunjukkan umpan balik itu tampil normal di layar.
3. Di tinker, baca **isi mentah** tabel tanpa melewati model:

   ```php
   DB::table('la_feedbacks')->latest('id')->value('content');
   // "eyJpdiI6IjR...","value":"...","mac":"..."
   ```

4. Uraikan isinya agar audiens melihat strukturnya:

   ```php
   json_decode(base64_decode(DB::table('la_feedbacks')->latest('id')->value('content')), true);
   // ['iv' => ..., 'value' => ..., 'mac' => ..., 'tag' => '']
   ```

   - `iv`: vektor inisialisasi acak, berbeda untuk setiap nilai
   - `value`: ciphertext AES-256-CBC
   - `mac`: HMAC-SHA256 untuk mendeteksi perubahan data

5. Baca lewat model, hasilnya kembali menjadi teks asli:

   ```php
   App\Modules\Modul1\Features\WeeklyReports\Models\LaFeedback::latest('id')->value('content');
   ```

6. Tunjukkan perintah migrasi untuk data lama:

   ```bash
   php artisan security:encrypt-columns --dry-run
   ```

   > Sorot di kode: [EncryptedText.php](../../app/Shared/Casts/EncryptedText.php). Daftar enam tabel yang dilindungi ada di konstanta `COLUMNS`.

---

## 6. Babak 4 — Unduh Berkas lewat Signed URL

**Pesan utama:** berkas tidak pernah bisa diakses langsung. Tautannya ditandatangani, berumur 5 menit, dan hak aksesnya diperiksa ulang.

1. Sebagai mahasiswa `11322001`, buka **Dokumen** kelompok dan klik unduh pada sebuah berkas.
2. Salin URL dari tab browser dan uraikan bagiannya:

   ```
   /file/12/unduh?expires=1765800000&signature=3f9a...
   ```

   - `expires`: batas waktu (5 menit)
   - `signature`: HMAC-SHA256 dari URL dengan `APP_KEY`

3. **Uji manipulasi:** ubah satu karakter di `signature` atau ganti `12` menjadi ID lain. Hasilnya **403**.
4. **Uji kedaluwarsa:** buka lagi URL yang sama setelah lebih dari 5 menit (siapkan URL lama sebelum presentasi). Hasilnya **403**.
5. **Uji URL bocor:** buka URL yang masih berlaku di jendela penyamaran, lalu login sebagai akun yang **bukan** anggota kelompok. Hasilnya **403**, karena hak akses diperiksa ulang.
6. **Integritas berkas:** tunjukkan checksum yang tersimpan, lalu hitung ulang dari berkas di disk:

   ```php
   $f = App\Modules\Modul1\Features\Files\Models\StoredFile::find(12);
   $f->checksum_sha256;
   hash_file('sha256', Storage::disk('local')->path($f->path));   // sama
   ```

   > Opsional: ubah berkas di disk (salinan demo saja), lalu unduh lagi. Aplikasi menolak dengan **409 "Berkas rusak (checksum tidak cocok)"**.

7. Tunjukkan header respons di DevTools → Network: `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`.

---

## 7. Babak 5 — Ganti Kata Sandi dan Pencabutan Sesi

**Pesan utama:** mengganti kata sandi langsung memutus sesi lain.

1. Login sebagai `dosen.demo` di dua browser berbeda (misalnya Chrome dan jendela penyamaran).
2. Di browser pertama, buka **Profil → Kata Sandi** (`/profil/kata-sandi`) dan ganti kata sandi.
3. Muat ulang browser kedua. Sesi sudah berakhir dan pengguna diarahkan ke halaman login.
4. Di tinker, tunjukkan isi sesi yang tersimpan:

   ```php
   DB::table('sessions')->latest('last_activity')->value('payload');
   ```

   > Di produksi `SESSION_ENCRYPT=true`, jadi isi ini juga terenkripsi. Di lokal nilainya `false`, jadi ini tempat yang tepat untuk menjelaskan perbedaan konfigurasi lokal dan produksi ([.env.production.example](../../.env.production.example)).

5. Kembalikan kata sandi `dosen.demo` ke `password` setelah demo, atau jalankan ulang `php artisan db:seed`.

---

## 8. Babak 6 — Penutup

Tampilkan ringkasan temuan dari [ANALISIS-KRIPTOGRAFI.md §5](ANALISIS-KRIPTOGRAFI.md#5-daftar-temuan):

| ID | Tingkat | Temuan |
|---|---|---|
| K-01 | Tinggi | Token API Sanctum tidak pernah kedaluwarsa |
| K-02 | Sedang | Berkas di disk tidak dienkripsi; SHA-256 tidak mencegah pemalsuan |
| K-03 | Sedang | Dekripsi gagal tidak tercatat; belum ada enkripsi ulang untuk rotasi kunci |
| K-04 | Sedang | `trustProxies` belum diatur; produksi memakai `php artisan serve` |

Kalimat penutup:

> Algoritmanya sudah tepat dan dipakai dengan benar. Pekerjaan berikutnya ada pada siklus hidup kunci dan token, serta kesiapan server produksi.

---

## 9. Rencana Cadangan

| Masalah saat demo | Solusi |
|---|---|
| Docker tidak jalan | `php artisan serve --port=8001` dengan PostgreSQL lokal |
| Tidak ada data LA atau dokumen | Jalankan seeder demo, atau tampilkan hasil tes [EnkripsiKolomTest.php](../../tests/Features/Modul1/Shared/EnkripsiKolomTest.php) |
| Akun terkunci karena rate limit | Tunggu 1 menit, atau jalankan `php artisan cache:clear` |
| Waktu sempit | Lewati Babak 2 dan 5; Babak 3 dan 4 paling kuat untuk ditunjukkan |
