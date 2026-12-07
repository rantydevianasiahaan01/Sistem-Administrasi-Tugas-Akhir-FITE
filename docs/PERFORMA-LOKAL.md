# Mempercepat aplikasi di laptop (Windows)

Di server Linux, setiap halaman selesai dalam 60–150 ms. Kalau di laptop terasa berat saat pindah menu,
penyebabnya hampir selalu lingkungan PHP lokal, bukan kode aplikasi.

## Cara cepat (untuk semua anggota tim, tanpa mengubah php.ini)

```powershell
.\scripts\dev.ps1          # Docker + PostgreSQL + server cepat
# atau, bila PostgreSQL sudah jalan:
composer run serve
```

Server cepat (`scripts/serve.php`) menjalankan PHP dengan OPcache dan realpath cache aktif lewat parameter `-d`,
memakai aset hasil build (otomatis `npm install` / `npm run build` bila ada perubahan setelah `git pull`),
dan tidak menjalankan Vite dev server, `queue:listen`, maupun `pail` yang ikut memperlambat.
Gunakan `.\scripts\dev.ps1 -Vite` hanya saat sedang mengubah CSS/JS.

`.env.example` kini memakai `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync` untuk laptop.
Bila `.env` Anda dibuat sebelum ini, ubah tiga baris itu juga.

Langkah di bawah ini hanya perlu bila Anda tetap memakai `php artisan serve` atau server lain.

## 1. Nyalakan OPcache untuk `php artisan serve` (paling berpengaruh, 3–5× lebih cepat)

Tanpa OPcache, PHP membaca dan menerjemahkan ulang ±1.500 berkas Laravel di **setiap** permintaan.
`php artisan serve` memakai PHP mode CLI, yang OPcache-nya **mati** secara bawaan.

1. Cari `php.ini` yang dipakai: `php --ini` (baris *Loaded Configuration File*).
2. Buka berkas itu dengan Notepad, cari lalu ubah/tambahkan baris berikut (hapus tanda `;` di depannya):

   ```ini
   zend_extension=opcache
   opcache.enable=1
   opcache.enable_cli=1
   opcache.memory_consumption=256
   opcache.max_accelerated_files=20000
   opcache.validate_timestamps=1
   opcache.revalidate_freq=0
   realpath_cache_size=4096K
   realpath_cache_ttl=600
   ```

   `validate_timestamps=1` + `revalidate_freq=0` membuat perubahan kode tetap langsung terlihat.
3. Hentikan `php artisan serve` (Ctrl+C) lalu jalankan lagi. Cek: `php -i | findstr opcache.enable_cli` → harus `On`.

## 2. Sesi dan cache memakai berkas, bukan basis data (khusus `.env` lokal)

Dengan `SESSION_DRIVER=database` dan `CACHE_STORE=database`, setiap klik menambah 3–4 kueri ke PostgreSQL di Docker,
dan di Windows setiap kueri Docker bisa memakan beberapa milidetik. Untuk laptop sendiri cukup:

```dotenv
SESSION_DRIVER=file
CACHE_STORE=file
```

Lalu `php artisan optimize:clear`. (Jangan ubah `.env.example`; ini hanya untuk `.env` di laptop Anda. Setelah ini semua akun perlu masuk lagi sekali.)

## 3. Jalankan aset hasil build, bukan Vite dev server

Kalau tidak sedang mengubah CSS/JS, **jangan** biarkan `npm run dev` berjalan: halaman akan memuat puluhan modul
JS satu per satu dari Vite. Cukup sekali `npm run build`, hentikan `npm run dev`, lalu hapus berkas `public/hot` bila ada.

## 4. Autoload Composer yang dioptimalkan

```powershell
composer dump-autoload -o
```

## 5. (Opsional) Server lokal yang lebih kencang

`php artisan serve` hanya melayani **satu** permintaan pada satu waktu. Saat lonceng notifikasi memeriksa pesan baru
atau menu di-*prefetch*, klik Anda harus antre. Laragon atau Laravel Herd (gratis untuk Windows) memakai server sungguhan
dengan OPcache aktif dan bisa melayani beberapa permintaan sekaligus.

## Yang sudah dilakukan di kode

- Semua tautan internal pindah halaman tanpa memuat ulang seluruh halaman (Livewire navigate); menu sidebar dan tab
  ruang kelompok mulai mengambil halaman saat kursor diarahkan ke menu (*prefetch*).
- Indikator memuat: bilah kuning di atas (kontras dengan header biru), konten diredupkan, menu yang diklik langsung
  disorot, dan status untuk pembaca layar. Aksi tombol yang lebih dari 0,3 detik menampilkan bilah proses tipis.
- Menu "Kelompok TA" mahasiswa langsung ke ruang kelompok (tanpa *redirect* yang memaksa muat ulang penuh).
- Halaman Pemetaan Kelompok dari 75 menjadi 38 kueri (data kelompok dimuat sekaligus, konfigurasi prodi dibangun sekali per permintaan).
- Lencana menu disimpan di cache dengan kunci versi data (`App\Shared\Support\DataVersion`): pindah halaman tanpa
  perubahan data tidak menghitung ulang ±10 kueri lencana; setiap penulisan data membuat lencana dihitung ulang.
- Font Inter dibundel lewat npm (`@fontsource-variable/inter`), tidak lagi diambil dari fonts.bunny.net.
- Batas `throttle:web` dinaikkan dari 60 ke 240 permintaan per menit per pengguna (prefetch menu tidak memicu 429).
