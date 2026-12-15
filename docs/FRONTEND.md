# Panduan Frontend — Sistem Administrasi TA FITE

Dokumen ini untuk anggota tim yang mengubah **tampilan** Modul 1 (dan memakai komponen bersama dari Modul 2).
Pasangannya: [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md) (warna, tipografi, pola tata letak),
[COMPONENTS.md](COMPONENTS.md) (komponen siap pakai), [PAGES.md](PAGES.md) (peta halaman per peran),
dan [ARCHITECTURE.md](ARCHITECTURE.md) (struktur modul dan batas fitur). Sisi server: [BACKEND.md](BACKEND.md) dan [API.md](API.md).

## 1. Stack

| Lapisan | Teknologi | Keterangan |
|---|---|---|
| Halaman | Laravel 13 Blade + **Livewire 4** | Tidak ada SPA terpisah. Setiap halaman dirender server; interaksi lewat aksi Livewire (`wire:click`, `wire:model`). |
| Komponen UI dasar | **Flux 2.13 (gratis)** | Ikon (`<flux:icon.* />`), menu dropdown (`<flux:dropdown>`, `<flux:menu>`), beberapa input. |
| Komponen proyek | `resources/views/components/ui/*` (`<x-ui.* />`) | Tombol, tabel, kartu, badge, modal, unggah berkas, dll. Lihat COMPONENTS.md. |
| Gaya | **Tailwind CSS 4.3** | Token warna `fite-*` di `resources/css/app.css` (`@theme`). |
| Interaksi kecil | **Alpine.js** (dibawa Livewire, termasuk plugin `collapse` dan `persist`) | Panel lipat, tab, pemilih tema/warna. |
| Build aset | **Vite 7** | Masukan: `resources/css/app.css`, `resources/js/app.js`. |
| Pratinjau berkas | PDF.js (`public/vendor/pdfjs`), `docx-preview` (npm, dimuat saat dibutuhkan) | `resources/js/pratinjau-pdf.js`, `pratinjau-docx.js`. |

## 2. Menjalankan di laptop

```powershell
composer install
npm install
composer run serve        # server cepat; membangun CSS/JS otomatis bila ada perubahan
```

- `composer run serve` (bukan `php artisan serve`) memakai **mode cepat**: berkas PHP dan Blade tidak diperiksa ulang
  di setiap klik. **Setelah mengubah kode atau `git pull`, hentikan (Ctrl+C) lalu jalankan lagi.**
  Saat sedang mengubah tampilan terus-menerus: `composer run serve -- --pantau`.
- Vite dev server (`npm run dev`) hanya perlu untuk hot reload. Bila dihentikan paksa, berkas `public/hot` bisa
  tertinggal dan halaman tampil **tanpa CSS** (logo besar, teks polos). Hapus `public/hot`, lalu `npm run build`.
- Setelah aset berubah, tekan **Ctrl+Shift+R** di peramban.

## 3. Di mana kode tampilan berada

```
app/Modules/Modul1/Features/<Fitur>/
├─ Views/pages/*.blade.php        halaman penuh (dibungkus <x-layouts::app title="...">)
├─ Views/livewire/*.blade.php     tampilan komponen Livewire
├─ Livewire/*.php                 kelas komponen Livewire (state + aksi)
└─ routes/web.php                 URL halaman (bahasa Indonesia), nama route m1.*
resources/views/
├─ components/ui/                 komponen bersama <x-ui.*>
├─ components/modul1/             header, sidebar, bottom-nav, logo, ruang-kelompok, alur-validasi, kesiapan-maju, unduh-template
├─ layouts/app.blade.php, app/    kerangka halaman (header + sidebar + isi; app/sidebar.blade.php)
└─ partials/tema.blade.php        tema Terang/Gelap dan warna bilah atas (skrip di <head>)
resources/js/                     app.js memuat: navigasi, sesi, realtime, unggah-berkas, pratinjau-pdf/docx, lencana-menu, salin, konfirmasi
resources/css/app.css             token warna, font, gaya dasar, penyesuaian mode gelap
config/modul1.php                 menu sidebar per peran (label, ikon, route, anak menu)
```

Namespace view per fitur: `modul1-<slug-fitur>::...`, mis. `modul1-dashboard::beranda.index`.
Komponen Livewire dipanggil `<livewire:modul1-<slug>::<nama> />`.

## 4. Aturan yang wajib diikuti

1. **Bahasa.** Teks tampilan dan URL berbahasa Indonesia; nama kelas, metode, dan route berbahasa Inggris.
   Nama metode aksi Livewire diperiksa tes `tests/Arch/LivewireMethodNamesTest.php`.
2. **Pakai komponen, bukan menulis ulang.** Tabel memakai `<x-ui.table>`, tombol `<x-ui.button>`, status `<x-ui.badge-status>`.
   Kolom **No** sudah otomatis di `x-ui.table`.
3. **Warna lewat token** (`bg-fite-primary`, `text-fite-text-secondary`, `border-fite-border`), bukan heksadesimal di view.
   Kelas Tailwind baru baru berlaku setelah `npm run build`.
4. **Tampilan formal.** Untuk pemakaian institusi: kepala halaman `<x-ui.page-header>`, ringkasan angka netral,
   tabel; tanpa gradasi, hiasan latar, atau warna mencolok. Lihat pola di DESIGN-SYSTEM.md §4.
5. **Pindah halaman lewat `wire:navigate`.** `resources/js/navigasi.js` menjadikan semua tautan internal pindah tanpa
   muat ulang penuh. Tautan unduhan/pratinjau berkas diberi `download` atau `data-reload`.
6. **Jangan memakai `<button>` di dalam `<flux:menu>` untuk pilihan yang tidak menutup menu.** Flux menjadikan setiap
   tombol di menu sebagai *menuitem* yang menutup menu saat diklik. Pakai `<div role="radio" tabindex="0">`
   dengan `x-on:click.stop` dan `x-on:keydown.enter/space` (contoh: pilihan Tampilan di `app-header`).
7. **`@php` di Blade:** jangan mencampur bentuk satu baris `@php(...)` dan blok `@php ... @endphp` dalam satu berkas
   (kompilasi Blade bisa rusak). Pakai bentuk blok. Perhitungan yang panjang taruh di kelas Livewire/Service.
8. **Aksesibilitas.** Setiap kontrol punya label (`aria-label` untuk tombol ikon), status tidak hanya dibedakan warna
   (badge selalu berteks), fokus keyboard terlihat (`focus-visible:outline-*`).
9. **Modul 2 milik Kelompok 5.** Jangan mengubah berkas di `app/Modules/Modul2` dan `tests/Features/Modul2`.
   Halaman Modul 2 yang belum dibuat tampil sebagai **prototipe** (fitur `Prototypes`, label kuning "Prototipe").

## 5. Perilaku sisi peramban

| Berkas | Fungsi |
|---|---|
| `partials/tema.blade.php` | Tema Terang/Gelap (`localStorage['fite.tema']`), warna bilah atas (`localStorage['fite.warna-kepala']`: biru, merah, hitam, hijau, ungu). Dipasang sebelum halaman tampil agar tidak berkedip; dipasang ulang setelah `wire:navigate`. |
| `js/navigasi.js` | Pindah halaman via Livewire, bilah progres, konten diredupkan bila pemuatan lebih dari ±450 ms. |
| `js/sesi.js` | Peringatan sesi hampir habis, pesan Indonesia untuk HTTP 419, peringatan formulir belum disimpan. |
| `js/realtime.js` | Waktu relatif WIB (`<x-ui.waktu>`) dan notifikasi toast. |
| `js/unggah-berkas.js` | Pemeriksaan jenis dan ukuran berkas sebelum diunggah (Alpine `unggahBerkas`). |
| `js/lencana-menu.js` | Angka lencana sidebar (`data-lencana`) diambil ulang dari `/menu/lencana` setelah aksi Livewire. |
| `js/salin.js` | `window.salinTeks(teks)`: salin ke clipboard, dengan cadangan `execCommand('copy')` bila bukan konteks aman (mis. diakses lewat IP). |
| `js/konfirmasi.js` | Menyamakan lagi handler `wire:confirm` dengan atribut terbaru setelah Livewire memperbarui (morph) elemen. |
| Lonceng notifikasi | Polling Livewire 30 detik saat tab terlihat. |

## 6. Pengujian tampilan

- Uji fitur (Pest) memeriksa teks dan struktur HTML: `php artisan test tests/Features/Modul1`.
- Uji tampilan umum (tema, menu, header): `tests/Features/Modul1/Tampilan/TampilanTest.php`.
- Setelah mengubah tampilan, buka halamannya untuk keempat peran (akun demo di [PAGES.md](PAGES.md#akun-demo)) dan cek mode Gelap.
