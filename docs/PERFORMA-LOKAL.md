# Mempercepat aplikasi di laptop (Windows)

Di server Linux, setiap halaman selesai dalam 60–150 ms. Kalau di laptop terasa berat saat pindah menu,
penyebabnya hampir selalu lingkungan PHP lokal, bukan kode aplikasi.

## Cara cepat (untuk semua anggota tim, tanpa mengubah php.ini)

```powershell
.\scripts\dev.ps1          # PostgreSQL (Windows atau Docker) + server cepat
# atau, bila PostgreSQL sudah jalan:
composer run serve
```

Server cepat (`scripts/serve.php`):

- menjalankan PHP dengan OPcache, realpath cache, dan Xdebug mati lewat parameter `-d` (`App\Shared\Support\ServerLokal`);
- mengoptimalkan autoloader Composer, memakai aset hasil build (otomatis `npm install` / `npm run build` bila ada
  perubahan setelah `git pull`), dan tidak menjalankan Vite dev server, `queue:listen`, maupun `pail`;
- **mencatat waktu setiap klik di terminal**, misalnya:

  ```
    09:04:01  pindah /kelompok/5          82 ms  ·  20 kueri 16 ms
  ```

  Hijau < 400 ms, kuning < 1 detik, merah ≥ 1 detik. Bila ada baris kuning/merah, kirim tangkapan layar terminal
  itu ke tim: angka ini menunjukkan apakah yang lambat server/basis data atau peramban. Waktu yang sama juga
  ada di DevTools → Network → (permintaan) → Timing → *Server Timing*.

**Mode cepat (bawaan sejak 9 Des 2026).** `composer run serve`:

- OPcache tidak memeriksa ulang ~1.100 berkas PHP di setiap klik, dan tanggal berkas Blade tidak diperiksa
  (`opcache.validate_timestamps=0`, `view.check_cache_timestamps=false`). Satu perpindahan halaman turun dari
  ±1.350 menjadi ±470 pemeriksaan berkas; di Windows setiap pemeriksaan ikut dipindai antivirus.
  **Akibatnya: setelah mengubah kode atau `git pull`, hentikan server (Ctrl+C) lalu jalankan lagi.**
  Bila sedang mengubah kode terus-menerus: `composer run serve -- --pantau`.
- Bila `.env` masih `SESSION_DRIVER=database` / `CACHE_STORE=database` / `QUEUE_CONNECTION=database`, server lokal
  otomatis memakai `file` / `file` / `sync` (tanpa mengubah `.env`), sehingga tidak ada lagi tulisan ke tabel
  `sessions` dan `cache` di setiap klik. Pakai `-- --env-asli` untuk mematikannya.
- `FITE_LOG_KUERI=1` sebelum `composer run serve` mencetak setiap kueri di bawah baris waktu (mencari kueri lambat).
- CSS dan JavaScript dikirim terkompresi gzip oleh server lokal (sejak 11 Des 2026), seperti server produksi:
  `app.css` ±290 KB menjadi ±43 KB, `livewire.js` ±600 KB menjadi ±130 KB. Total unduhan satu halaman turun dari
  ±1,3 MB menjadi ±0,4 MB dan CSS tidak lagi memblokir tampilan (Lighthouse *render-blocking* ±1,3 detik → ±0,1 detik).

**Mode demo (presentasi dan uji Lighthouse).** `composer run serve:demo` sama dengan `composer run serve`, ditambah
`APP_DEBUG=false` tanpa mengubah `.env`. Livewire dan Flux lalu memakai berkas JS versi kecil (`livewire.min.js`
±260 KB, bukan `livewire.js` ±600 KB), dan pesan error rinci tidak ditampilkan. Pakai saat seminar dan saat mengukur
Lighthouse; saat mengembangkan tetap `composer run serve` agar pesan error terlihat.

**Mengukur dengan Lighthouse.** Skor Performance sangat dipengaruhi CPU laptop dan ekstensi peramban. Agar hasilnya
bisa dibandingkan: jalankan `composer run serve:demo`, buka halaman di jendela Incognito (tanpa ekstensi), tutup tab
lain, pilih mode *Desktop* untuk aplikasi kantor seperti ini, lalu ukur dua sampai tiga kali dan ambil nilai tengahnya.
Sisa waktu yang terukur sebagian besar adalah Livewire menyalakan halaman di peramban (*Total Blocking Time*), yang di
server produksi sama besarnya.

`php artisan serve` (dan `composer run dev`) kini memakai pengaturan OPcache yang sama
(`App\Shared\Console\ServeCommand`), jadi tidak perlu lagi mengubah `php.ini`.

Di server lokal (`php -S`), koneksi PostgreSQL dipakai ulang antarklik (`PDO::ATTR_PERSISTENT`, lihat
`config/database.php`). PostgreSQL di Windows membuat proses baru untuk setiap koneksi, jadi ini menghemat
puluhan milidetik per klik. Bila ingin mematikannya: `DB_PERSISTENT=false` di `.env`.

`.env.example` memakai `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync` untuk laptop.
Bila `.env` Anda dibuat sebelum ini, ubah tiga baris itu juga.

## 1. Bila masih lambat: periksa antivirus

Windows Defender memindai setiap berkas PHP yang dibaca. Bila baris di terminal masih kuning/merah padahal
"kueri"-nya kecil, Anda (bukan skrip) bisa menambahkan folder proyek ke *Exclusions* di Windows Security →
Virus & threat protection → Manage settings. Lakukan hanya untuk folder proyek ini dan hanya bila Anda paham risikonya.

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

Sudah otomatis di `composer run serve`. Untuk server lain: `composer dump-autoload -o`.

## 5. (Opsional) Server lokal yang lebih kencang

`php artisan serve` hanya melayani **satu** permintaan pada satu waktu. Saat lonceng notifikasi memeriksa pesan baru
atau menu di-*prefetch*, klik Anda harus antre. Laragon atau Laravel Herd (gratis untuk Windows) memakai server sungguhan
dengan OPcache aktif dan bisa melayani beberapa permintaan sekaligus.

## Yang sudah dilakukan di kode

- Semua tautan internal pindah halaman tanpa memuat ulang seluruh halaman (Livewire navigate). Halaman mulai diambil
  saat tombol mouse ditekan. *Prefetch* saat kursor sekadar lewat di atas menu **dihapus** (8 Des 2026): server
  lokal hanya melayani satu permintaan sekaligus, sehingga menu yang terlewati kursor membuat klik sebenarnya antre,
  dan menu yang masih di bawah kursor setelah pindah halaman memicu satu permintaan sia-sia.
- Indikator memuat: bilah kuning di atas (kontras dengan header biru), menu yang diklik langsung disorot, status untuk
  pembaca layar; konten baru diredupkan tipis bila pindah halaman lebih dari 0,45 detik. Aksi tombol yang lebih dari
  0,3 detik menampilkan bilah proses tipis.
- Menu "Kelompok TA" mahasiswa langsung ke ruang kelompok (tanpa *redirect* yang memaksa muat ulang penuh).
- Halaman Pemetaan Kelompok dari 75 menjadi 38 kueri (data kelompok dimuat sekaligus, konfigurasi prodi dibangun sekali per permintaan).
- Lencana menu disimpan di cache dengan kunci versi data (`App\Shared\Support\DataVersion`): pindah halaman tanpa
  perubahan data tidak menghitung ulang ±10 kueri lencana; setiap penulisan data membuat lencana dihitung ulang.
- Font Inter dibundel lewat npm (`@fontsource-variable/inter`), tidak lagi diambil dari fonts.bunny.net.
- Batas `throttle:web` dinaikkan dari 60 ke 240 permintaan per menit per pengguna (prefetch menu tidak memicu 429).
